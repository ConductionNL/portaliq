<?php

/**
 * Portaliq Destination Submit
 *
 * Hands a form's answers to OpenRegister's FormSubmitService, which validates
 * them against the destination schema and creates the destination object in
 * the same request (decision 179). portaliq writes nothing of its own: no
 * queue entry, no intake object.
 *
 * @category Service
 * @package  OCA\Portaliq\Service\Intake
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @link https://conduction.nl
 *
 * @spec openspec/changes/archive/2026-12-07-submit-creates-the-case-directly/specs/portal-intake-form/spec.md
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Intake;

use OCA\OpenRegister\Db\SchemaMapper;
use OCA\OpenRegister\Service\Form\FormDestination;
use OCA\OpenRegister\Service\Form\FormDestinationValidator;
use OCA\OpenRegister\Service\Form\FormSubmission;
use OCA\OpenRegister\Service\Form\FormSubmitService;
use OCA\OpenRegister\Service\Form\FormSubmitter;
use OCA\Portaliq\Service\Tenancy\CannotActAsApp;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Submits into a destination, and checks a mapping against one.
 *
 * Both OpenRegister services are resolved by name, so portaliq stays
 * installable without OpenRegister: then a submit answers 503 ("try again
 * later") and a check answers null ("could not be checked"), never success.
 *
 * @spec openspec/changes/archive/2026-12-07-submit-creates-the-case-directly/specs/portal-intake-form/spec.md
 */
class DestinationSubmit {
	/**
	 * OpenRegister's submit service.
	 */
	private const SUBMIT_SERVICE = FormSubmitService::class;

	/**
	 * OpenRegister's build-time destination validator.
	 */
	private const VALIDATOR = FormDestinationValidator::class;

	/**
	 * OpenRegister's schema mapper, to hand the validator a schema entity.
	 */
	private const SCHEMA_MAPPER = SchemaMapper::class;

	/**
	 * Constructor.
	 *
	 * @param ContainerInterface          $container Resolves OpenRegister's services.
	 * @param LoggerInterface             $logger    Records why a destination could not be reached.
	 * @param ClosedDestinationWrite|null $closed    Writes into a destination that grants portaliq its create; null: every write is anonymous.
	 */
	public function __construct(
		private readonly ContainerInterface $container,
		private readonly LoggerInterface $logger,
		private readonly ?ClosedDestinationWrite $closed = null,
	) {
	}//end __construct()

	/**
	 * Submit answers into a destination.
	 *
	 * The subject is passed as null: a portal resident is not a Nextcloud
	 * user. Who it is reaches the object as a server-set value in the
	 * mapping's `fixed` block (DestinationMapping), which no answer can
	 * override, and the create runs under OpenRegister's RBAC as an
	 * unowned, anonymous write, never with RBAC switched off.
	 *
	 * A destination closed to the public whose schema grants portaliq its
	 * create is written for the portal's organisation with portaliq acting
	 * (ClosedDestinationWrite), still anonymous and under RBAC. When that
	 * cannot run, the answer is 403 and nothing is written.
	 *
	 * @param array{register: string, schema: string} $destination    The destination pair.
	 * @param array<string, mixed>                    $mapping        `fields` and `fixed`.
	 * @param array<string, mixed>                    $payload        The answers, by field name.
	 * @param string                                  $idempotencyKey The client's Idempotency-Key, or ''.
	 * @param string                                  $scope          What the key and upload tokens belong to:
	 *                                                                `<portal>/<route>`, so a closed destination is
	 *                                                                written for the organisation of that portal.
	 *
	 * @return array{ok: bool, status: int, answer: array<string, mixed>, message: string, findings: array<int, array<string, mixed>>}
	 *         On success `answer` holds reference, id, receivedAt and confirmation.
	 *         On a refusal `status` is 422, 403, 404 or 503 and `answer` is empty.
	 *
	 * @spec openspec/changes/archive/2026-12-07-submit-creates-the-case-directly/specs/portal-intake-form/spec.md#requirement-the-case-is-created-in-the-request-and-the-citizen-gets-its-reference-at-once-req-pifo-005
	 * @spec openspec/specs/portal-intake-form/spec.md#requirement-a-closed-destination-is-written-as-portaliq-for-the-portals-organisation-req-pcd-001
	 */
	public function submit(array $destination, array $mapping, array $payload, string $idempotencyKey = '', string $scope = ''): array {
		$service = $this->resolve(name: self::SUBMIT_SERVICE);
		if ($service === null) {
			return $this->refusal(status: 503, message: 'The destination cannot be reached.', findings: []);
		}

		$key = null;
		if ($idempotencyKey !== '') {
			$key = $idempotencyKey;
		}

		// One write: the destination pair with the binding's mapping.
		$write = static fn (): mixed => $service->submit(
			submission: new FormSubmission(
				writes: [array_merge($destination, ['mapping' => $mapping])],
				payload: $payload,
				submitter: new FormSubmitter(subject: null, scope: $scope)
			),
			idempotencyKey: $key
		);

		return $this->outcome(run: $this->runnerFor(destination: $destination, scope: $scope, write: $write), destination: $destination, scope: $scope);
	}//end submit()

	/**
	 * The write, wrapped to run for the portal organisation when the destination is closed.
	 *
	 * @param array<string, mixed> $destination The destination pair.
	 * @param string               $scope       The submitter's scope.
	 * @param callable             $write       The write.
	 *
	 * @return callable The write to run.
	 */
	private function runnerFor(array $destination, string $scope, callable $write): callable {
		if ($this->isClosed(destination: $destination) === true) {
			$portal = explode('/', $scope, 2)[0];
			return fn (): mixed => $this->closedWrite(portal: $portal, write: $write);
		}

		return $write;
	}//end runnerFor()

	/**
	 * Run the write and shape its answer, or the refusal it ended in.
	 *
	 * @param callable             $run         The write to run.
	 * @param array<string, mixed> $destination The destination pair.
	 * @param string               $scope       The submitter's scope.
	 *
	 * @return array<string, mixed> The submit outcome.
	 */
	private function outcome(callable $run, array $destination, string $scope): array {
		try {
			$answer = $run();
		} catch (CannotActAsApp $exception) {
			$this->logger->warning(
				'Portaliq: a submit onto a closed destination could not run for the portal organisation',
				['schema' => (string)($destination['schema'] ?? ''), 'scope' => $scope, 'reason' => $exception->getMessage()]
			);
			return $this->refusal(status: 403, message: 'This form cannot be sent.', findings: []);
		} catch (Throwable $exception) {
			return $this->refusalOf(exception: $exception, destination: $destination);
		}

		if (is_array($answer) === false) {
			return $this->refusal(status: 503, message: 'The destination gave no answer.', findings: []);
		}

		return ['ok' => true, 'status' => 201, 'answer' => $answer, 'message' => '', 'findings' => []];
	}//end outcome()


	/**
	 * Run a write into a closed destination with portaliq acting for the portal's organisation.
	 *
	 * @param string   $portal The portal slug.
	 * @param callable $write  The write.
	 *
	 * @return mixed What the write returns.
	 *
	 * @throws CannotActAsApp When the write cannot run for the organisation; nothing was written.
	 */
	private function closedWrite(string $portal, callable $write): mixed {
		if ($this->closed === null || $this->closed->available() === false) {
			throw new CannotActAsApp(message: 'OpenRegister cannot write for an organisation as an app.');
		}

		return $this->closed->run(portal: $portal, operation: $write);
	}//end closedWrite()

	/**
	 * Whether the destination is closed to the public and grants portaliq its create.
	 *
	 * Without the closed-destination writer nothing is closed: every write is
	 * the anonymous one, as before.
	 *
	 * @param array<string, mixed> $destination The destination pair.
	 *
	 * @return bool
	 *
	 * @spec openspec/specs/portal-intake-form/spec.md#requirement-only-a-destination-that-grants-portaliq-its-create-is-written-this-way-req-pcd-002
	 */
	private function isClosed(array $destination): bool {
		if ($this->closed === null) {
			return false;
		}

		return $this->closed->grants(schema: $this->schemaEntity(slug: (string)($destination['schema'] ?? '')));
	}//end isClosed()

	/**
	 * The validator audience a binding onto this destination is checked with.
	 *
	 * `portal-system` for a closed destination that grants portaliq its create
	 * while OpenRegister can write that way; `public` otherwise, so a binding
	 * the portal could not send is never published.
	 *
	 * @param array<string, mixed> $destination The destination pair.
	 *
	 * @return string
	 *
	 * @spec openspec/specs/portal-intake-form/spec.md#requirement-a-binding-onto-a-closed-destination-is-checked-as-portal-system-req-pcd-003
	 */
	public function audienceFor(array $destination): string {
		if ($this->isClosed(destination: $destination) === true && $this->closed?->available() === true) {
			return ClosedDestinationWrite::AUDIENCE;
		}

		return 'public';
	}//end audienceFor()

	/**
	 * Check a mapping against its destination schema, as OpenRegister judges it.
	 *
	 * @param array{register: string, schema: string} $destination The destination pair.
	 * @param array<string, mixed>                    $mapping     `fields` and `fixed`.
	 * @param string                                  $audience    `public` or `authenticated`.
	 *
	 * OpenRegister's validator takes the schema and the audience as one
	 * FormDestination; the older `schema:` and `options:` arguments are gone,
	 * and calling them threw "Unknown named parameter $schema", so no form
	 * binding could be published (found live, 25 Nov 2026).
	 *
	 * @return array<int, array<string, mixed>>|null The findings (empty when the mapping is
	 *         valid), or null when the destination or the validator could not be reached.
	 *
	 * @spec openspec/changes/archive/2026-12-07-submit-creates-the-case-directly/specs/portal-intake-form/spec.md#requirement-a-form-binding-names-its-destination-and-is-valid-against-it-req-pifo-007
	 * @spec openspec/changes/archive/2026-11-25-form-flow-repeating-groups-calculations-and-decisions/tasks.md
	 */
	public function findings(array $destination, array $mapping, string $audience): ?array {
		$validator = $this->resolve(name: self::VALIDATOR);
		$schema    = $this->schemaEntity(slug: (string)($destination['schema'] ?? ''));
		if ($validator === null || $schema === null) {
			return null;
		}

		try {
			$findings = $validator->validate(mapping: $mapping, destination: new FormDestination(schema: $schema, audience: $audience));
		} catch (Throwable $exception) {
			$this->logger->warning('Portaliq: a form binding could not be checked', ['reason' => $exception->getMessage()]);
			return null;
		}

		if (is_array($findings) === false) {
			return null;
		}

		return array_values(array_filter($findings, 'is_array'));
	}//end findings()

	/**
	 * The refusal a thrown submit means.
	 *
	 * OpenRegister's refusal carries its status and findings; anything else
	 * is an unreachable destination, 503, so the resident is told to try
	 * again later and keeps the answers.
	 *
	 * @param Throwable                               $exception   What the submit threw.
	 * @param array{register: string, schema: string} $destination The destination, for the log.
	 *
	 * @return array{ok: bool, status: int, answer: array<string, mixed>, message: string, findings: array<int, array<string, mixed>>}
	 *
	 * @spec openspec/changes/archive/2026-12-07-submit-creates-the-case-directly/specs/portal-intake-form/spec.md#requirement-a-submission-is-validated-against-its-destinations-schema-before-anything-is-stored-req-pifo-004
	 */
	public function refusalOf(Throwable $exception, array $destination): array {
		if (method_exists($exception, 'getStatus') === true && method_exists($exception, 'getFindings') === true) {
			$status   = (int)$exception->getStatus();
			$findings = (array)$exception->getFindings();
			if ($status >= 400 && $status <= 599) {
				return $this->refusal(status: $status, message: $exception->getMessage(), findings: array_values(array_filter($findings, 'is_array')));
			}
		}

		$this->logger->error(
			'Portaliq: a form submit could not reach its destination',
			['schema' => (string)($destination['schema'] ?? ''), 'reason' => $exception->getMessage()]
		);

		return $this->refusal(status: 503, message: 'The destination cannot be reached.', findings: []);
	}//end refusalOf()

	/**
	 * A refusal in the shape submit() answers.
	 *
	 * @param int                              $status   The status.
	 * @param string                           $message  The sentence.
	 * @param array<int, array<string, mixed>> $findings The findings.
	 *
	 * @return array{ok: bool, status: int, answer: array<string, mixed>, message: string, findings: array<int, array<string, mixed>>}
	 *
	 * @spec openspec/changes/archive/2026-12-07-submit-creates-the-case-directly/specs/portal-intake-form/spec.md#requirement-a-submission-is-validated-against-its-destinations-schema-before-anything-is-stored-req-pifo-004
	 */
	public function refusal(int $status, string $message, array $findings): array {
		return ['ok' => false, 'status' => $status, 'answer' => [], 'message' => $message, 'findings' => $findings];
	}//end refusal()

	/**
	 * The destination schema as OpenRegister's entity, or null.
	 *
	 * @param string $slug The schema slug.
	 *
	 * @return object|null
	 */
	private function schemaEntity(string $slug): ?object {
		$mapper = $this->resolve(name: self::SCHEMA_MAPPER);
		if ($mapper === null || $slug === '') {
			return null;
		}

		try {
			$matches = $mapper->findBySlug(slug: $slug, limit: 1, offset: 0, _rbac: false, _multitenancy: false);
		} catch (Throwable $exception) {
			$this->logger->warning('Portaliq: a destination schema could not be read', ['slug' => $slug, 'reason' => $exception->getMessage()]);
			return null;
		}

		if (is_array($matches) === false || isset($matches[0]) === false || is_object($matches[0]) === false) {
			return null;
		}

		return $matches[0];
	}//end schemaEntity()

	/**
	 * An OpenRegister service by name, or null when it is not there.
	 *
	 * @param string $name The class name.
	 *
	 * @return object|null
	 */
	private function resolve(string $name): ?object {
		try {
			$service = $this->container->get($name);
		} catch (Throwable) {
			return null;
		}

		if (is_object($service) === false) {
			return null;
		}

		return $service;
	}//end resolve()
}//end class
