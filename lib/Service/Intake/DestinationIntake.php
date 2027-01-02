<?php

/**
 * Portaliq Destination Intake
 *
 * One bound form, submitted into its destination or checked against it. The
 * intake controller and the embed controller both go through here, so a form
 * is judged and written the same way on every path.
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

use OCA\Portaliq\Kernel\LocalEndpoint;
use OCA\Portaliq\Kernel\Contracts\DestinationIntakeInterface;
use OCA\Portaliq\Service\Identity\PortalAccountLookup;
use OCA\Portaliq\Service\PortalSchemaReader;
use OCA\Portaliq\Kernel\DestinationRefusal;
use OCP\AppFramework\Http\JSONResponse;

/**
 * Submits a bound form into its destination, or checks the binding.
 *
 * @spec openspec/changes/archive/2026-12-07-submit-creates-the-case-directly/specs/portal-intake-form/spec.md
 */
class DestinationIntake implements DestinationIntakeInterface {
	/**
	 * The finding code for a binding that names no destination.
	 */
	public const NO_DESTINATION = 'destination-missing';

	/**
	 * The finding code for a destination that could not be checked.
	 */
	public const UNCHECKED = 'destination-unreachable';

	/**
	 * The finding code for a remote destination the administrator did not allow.
	 */
	public const REMOTE_NOT_ALLOWED = 'destination-remote-not-allowed';

	/**
	 * Constructor.
	 *
	 * @param DestinationSubmit  $submitter Calls OpenRegister's submit service and validator.
	 * @param DestinationMapping $mapping   Builds the binding's mapping.
	 * @param PortalSchemaReader $schemas   Reads the destination schema.
	 * @param SubmitFailureLog|null $failures Gives a failed submit its error code and log line.
	 * @param PortalAccountLookup|null $accounts Finds the resident's account.
	 * @param EndpointFormSubmit|null $endpointForm Submits a form to an app endpoint, local or an allowed remote.
	 */
	public function __construct(
		private readonly DestinationSubmit $submitter,
		private readonly DestinationMapping $mapping,
		private readonly PortalSchemaReader $schemas,
		private readonly ?SubmitFailureLog $failures = null,
		private readonly ?PortalAccountLookup $accounts = null,
		private readonly ?EndpointFormSubmit $endpointForm = null,
	) {
	}//end __construct()

	/**
	 * Submit the answers of a bound form into its destination.
	 *
	 * @param array<string, mixed> $binding        The binding.
	 * @param array<string, mixed> $render         What the binding renders to (its `fields`).
	 * @param array<string, mixed> $answers        The answers the portal's own checks accepted.
	 * @param string               $subjectRef     The signed-in subject, or '' when anonymous.
	 * @param array<string, mixed> $server         Values the server knows, carried where the destination declares them.
	 * @param string               $idempotencyKey The client's Idempotency-Key, or ''.
	 *
	 * @return array{ok: bool, status: int, answer: array<string, mixed>, message: string, errors: array<string, string>, code?: string}
	 *         `errors` holds a message per field for a 422; `code` names a submit
	 *         the destination did not answer (REQ-FGV-003).
	 *
	 * @spec openspec/changes/archive/2026-12-07-submit-creates-the-case-directly/specs/portal-intake-form/spec.md#requirement-the-case-is-created-in-the-request-and-the-citizen-gets-its-reference-at-once-req-pifo-005
	 * @spec openspec/changes/archive/2026-11-29-form-governance-availability-retention-and-routing/specs/portal-form-governance/spec.md#requirement-a-failed-submit-is-reported-and-can-be-sent-again-req-fgv-003
	 * @spec openspec/changes/archive/2026-11-29-form-governance-availability-retention-and-routing/specs/portal-form-governance/spec.md#requirement-each-form-names-where-its-submissions-go-req-fgv-002
	 * @spec openspec/specs/portal-intake-form/spec.md#requirement-a-closed-destination-is-written-as-portaliq-for-the-portals-organisation-req-pcd-001
	 */
	public function submit(
		array $binding,
		array $render,
		array $answers,
		string $subjectRef = '',
		array $server = [],
		string $idempotencyKey = '',
	): array {
		// A rule over the answers may send this submit elsewhere (REQ-FGV-002).
		$binding     = (new DestinationRules())->routed(binding: $binding, answers: $answers);
		$binding     = $this->withAccountValues(binding: $binding, subjectRef: $subjectRef);
		$destination = $this->mapping->destinationOf(binding: $binding);
		if ($destination === null) {
			return $this->noDestination(binding: $binding);
		}

		$schema   = $this->schemas->readSchema(slug: $destination['schema']);
		$gathered = $this->gatheredFor(form: ['binding' => $binding, 'render' => $render, 'answers' => $answers], schema: $schema);
		$context  = compact('binding', 'schema', 'subjectRef', 'server', 'destination', 'idempotencyKey');

		return $this->send(gathered: $gathered, context: $context);
	}//end submit()

	/**
	 * The failure of a form that names no destination.
	 *
	 * @param array<string, mixed> $binding The form binding.
	 *
	 * @return array{ok: bool, status: int, answer: array<string, mixed>, message: string, errors: array<string, string>, code?: string}
	 */
	private function noDestination(array $binding): array {
		return $this->failed(
			binding: $binding,
			result: ['ok' => false, 'status' => 503, 'answer' => [], 'message' => 'The form names no destination.', 'errors' => []]
		);
	}//end noDestination()

	/**
	 * Map the gathered answers onto the destination and submit them.
	 *
	 * @param array<string, mixed> $gathered The fields and answers a submit carries.
	 * @param array<string, mixed> $context  The `binding`, its `destination`, the destination `schema`, the
	 *                                       `subjectRef` and `server` facts and the request's `idempotencyKey`.
	 *
	 * @return array<string, mixed> The submit's answer.
	 */
	private function send(array $gathered, array $context): array {
		$mapping = $this->sendMapping(gathered: $gathered, context: $context);

		$result = $this->submitter->submit(
			destination: $context['destination'],
			mapping: $mapping,
			payload: $gathered['answers'],
			idempotencyKey: $context['idempotencyKey'],
			scope: (string)($context['binding']['portal'] ?? '') . '/' . (string)($context['binding']['route'] ?? '')
		);

		return $this->failed(binding: $context['binding'], result: $this->answerOf(result: $result, mapping: $mapping));
	}//end send()

	/**
	 * The mapping a submit sends the gathered fields through.
	 *
	 * @param array<string, mixed> $gathered The fields and answers a submit carries.
	 * @param array<string, mixed> $context  The `binding`, destination `schema`, `subjectRef` and `server` facts.
	 *
	 * @return array<string, mixed>
	 */
	private function sendMapping(array $gathered, array $context): array {
		return $this->mapping->mappingFor(
			binding: $context['binding'],
			fields: $gathered['fields'],
			schema: $context['schema'],
			subjectRef: $context['subjectRef'],
			server: $context['server']
		);
	}//end sendMapping()

	/**
	 * The fields and answers a submit carries: answers the destination has no
	 * place for become one summary (summaryAt), and a file bound for a file
	 * property travels as its data address.
	 *
	 * @param array{binding: array<string, mixed>, render: array<string, mixed>, answers: array<string, mixed>} $form The
	 *        binding, what it renders to (its `fields`) and the answers the portal's own checks accepted.
	 * @param array<string, mixed> $schema The destination schema.
	 *
	 * @return array{fields: array, answers: array}
	 *
	 * @spec openspec/specs/portal-intake-form/spec.md#requirement-a-closed-destination-is-written-as-portaliq-for-the-portals-organisation-req-pcd-001
	 */
	private function gatheredFor(array $form, array $schema): array {
		['binding' => $binding, 'render' => $render, 'answers' => $answers] = $form;
		$gathered = $this->mapping->gathered(binding: $binding, fields: (array)($render['fields'] ?? []), answers: $answers);
		return (new DestinationAnswerFit())->fitted(
			binding: $binding,
			fields: $gathered['fields'],
			answers: $gathered['answers'],
			properties: (array)($schema['properties'] ?? [])
		);
	}//end gatheredFor()

	/**
	 * The answer to the caller: what the destination said, with a message per
	 * refused field on a 422.
	 *
	 * @param array<string, mixed> $result  What the destination submit answered.
	 * @param array<string, mixed> $mapping The mapping the submit used.
	 *
	 * @return array{ok: bool, status: int, answer: array<string, mixed>, message: string, errors: array<string, string>}
	 *
	 * @spec openspec/changes/archive/2026-11-29-form-governance-availability-retention-and-routing/specs/portal-form-governance/spec.md#requirement-each-form-names-where-its-submissions-go-req-fgv-002
	 */
	private function answerOf(array $result, array $mapping): array {
		$errors = [];
		if ($result['ok'] === false && $result['status'] === 422) {
			$errors = $this->mapping->fieldErrors(findings: $result['findings'], mapping: $mapping);
		}

		return [
			'ok' => $result['ok'],
			'status' => $result['status'],
			'answer' => $result['answer'],
			'message' => $result['message'],
			'errors' => $errors,
		];
	}//end answerOf()

	/**
	 * The binding with the values its destination stamps from the signed-in account.
	 *
	 * @param array<string, mixed> $binding    The binding.
	 * @param string               $subjectRef The signed-in subject, or '' when anonymous.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/changes/archive/2026-12-03-binding-stamps-values-from-the-account/specs/portal-intake-form/spec.md
	 */
	private function withAccountValues(array $binding, string $subjectRef): array {
		if ($subjectRef === '' || $this->accounts === null || is_array($binding['destination']['fromAccount'] ?? null) === false) {
			return $binding;
		}

		return (new AccountStampedValues())->stamped(binding: $binding, account: $this->accounts->bySubjectRef(subjectRef: $subjectRef));
	}//end withAccountValues()

	/**
	 * A submit the destination did not answer gets its error code and log
	 * line; an accepted submit, a refused answer (422) and a form that cannot
	 * be sent (403, 404) pass unchanged.
	 *
	 * @param array<string, mixed> $binding The binding.
	 * @param array{ok: bool, status: int, answer: array, message: string, errors: array} $result  What the submit answered.
	 *
	 * @return array{ok: bool, status: int, answer: array<string, mixed>, message: string, errors: array<string, string>, code?: string}
	 *         The answer, with `code` on a failure.
	 *
	 * @spec openspec/changes/archive/2026-11-29-form-governance-availability-retention-and-routing/specs/portal-form-governance/spec.md#requirement-a-failed-submit-is-reported-and-can-be-sent-again-req-fgv-003
	 */
	private function failed(array $binding, array $result): array {
		if ($this->failures === null || $result['ok'] === true || in_array($result['status'], [403, 404, 422], true) === true) {
			return $result;
		}

		$result['code'] = $this->failures->record(binding: $binding, status: $result['status'], message: $result['message']);
		return $result;
	}//end failed()

	/**
	 * The answer to a submit that did not create the destination object.
	 *
	 * 422: the destination's message on each refused field; nothing was
	 * stored. 403/404: the form cannot be sent. Anything else, and no submit
	 * at all: the request did not arrive, the page keeps the answers and says
	 * to try again later. Nothing is queued (decision 181).
	 *
	 * @param array<string, mixed>|null $submitted What submit() answered, or null when there was no intake.
	 *
	 * @return array{body: array<string, mixed>, status: int}
	 *
	 * @spec openspec/changes/archive/2026-12-07-submit-creates-the-case-directly/specs/portal-intake-form/spec.md#requirement-a-submission-is-validated-against-its-destinations-schema-before-anything-is-stored-req-pifo-004
	 */
	public static function refusal(?array $submitted): array {
		return (new DestinationRefusal())->forSubmission(submitted: $submitted);
	}//end refusal()

	/**
	 * The findings that stop a binding from being published.
	 *
	 * A binding without a destination, and a destination that could not be
	 * checked, are findings too: an unchecked binding is not a valid one.
	 * A binding whose intake happens elsewhere (external) has nothing to check.
	 *
	 * @param array<string, mixed> $binding The binding.
	 * @param array<string, mixed> $render  What the binding renders to.
	 *
	 * @return array<int, array<string, mixed>> The findings; empty when the binding may be published.
	 *
	 * @spec openspec/changes/archive/2026-12-07-submit-creates-the-case-directly/specs/portal-intake-form/spec.md#requirement-a-form-binding-names-its-destination-and-is-valid-against-it-req-pifo-007
	 * @spec openspec/changes/archive/2026-11-29-form-governance-availability-retention-and-routing/specs/portal-form-governance/spec.md#requirement-each-form-names-where-its-submissions-go-req-fgv-002
	 */
	public function check(array $binding, array $render): array {
		if ((string)($render['kind'] ?? '') === PortalFormBindingResolver::KIND_EXTERNAL) {
			return [];
		}

		// Every destination a rule may route to must fit too (REQ-FGV-002).
		$rules    = (new DestinationRules())->alternatives(binding: $binding);
		$findings = array_merge($this->checkOne(binding: $binding, render: $render), $rules['findings']);
		foreach ($rules['bindings'] as $routed) {
			$findings = array_merge($findings, $this->checkOne(binding: $routed, render: $render));
		}

		return $findings;
	}//end check()

	/**
	 * Submit a form whose destination is an app endpoint, on this instance or
	 * an allowed remote; null when its destination is no endpoint.
	 *
	 * @param array<string, mixed> $action  The matched landing-page action.
	 * @param array<string, mixed> $answers The whitelisted answers.
	 *
	 * @return JSONResponse|null
	 *
	 * @spec openspec/changes/site-form-posts-to-an-allowed-remote-endpoint/specs/landing-page-provisioning/spec.md#requirement-a-site-form-may-post-to-an-allowed-remote-endpoint-req-lfe-004
	 */
	public function submitToEndpoint(array $action, array $answers): ?JSONResponse {
		if ($this->endpointForm?->isEndpointDestination(action: $action) !== true) {
			return null;
		}

		return $this->endpointForm->submit(action: $action, answers: $answers);
	}//end submitToEndpoint()

	/**
	 * The finding of an endpoint destination that names a remote instance the
	 * administrator did not allow; none for a local endpoint or an allowed one.
	 *
	 * @param array<string, mixed> $destination The endpoint destination.
	 *
	 * @return array<int, array{property: string, code: string, message: string}>
	 *
	 * @spec openspec/changes/site-form-posts-to-an-allowed-remote-endpoint/specs/landing-page-provisioning/spec.md#requirement-a-site-form-may-post-to-an-allowed-remote-endpoint-req-lfe-004
	 */
	private function remoteFindings(array $destination): array {
		if (array_key_exists('remote', $destination) === false) {
			return [];
		}

		$finding = 'Remote form destinations are not available on this instance.';
		if ($this->endpointForm !== null) {
			$finding = $this->endpointForm->remoteFinding(destination: $destination);
		}

		if ($finding === null) {
			return [];
		}

		return $this->single(code: self::REMOTE_NOT_ALLOWED, message: $finding);
	}//end remoteFindings()

	/**
	 * The findings of one destination of the binding: its own, or a rule's.
	 *
	 * @param array<string, mixed> $binding The binding, with the destination to check.
	 * @param array<string, mixed> $render  What the binding renders to.
	 *
	 * @return array<int, array<string, mixed>> The findings.
	 *
	 * @spec openspec/changes/archive/2026-12-07-submit-creates-the-case-directly/specs/portal-intake-form/spec.md#requirement-a-form-binding-names-its-destination-and-is-valid-against-it-req-pifo-007
	 * @spec openspec/specs/portal-intake-form/spec.md#requirement-a-binding-onto-a-closed-destination-is-checked-as-portal-system-req-pcd-003
	 * @spec openspec/changes/archive/2026-11-30-landing-form-posts-to-an-app-endpoint/specs/landing-page-provisioning/spec.md#requirement-an-endpoint-destination-is-checked-and-drained-as-such-req-lfe-003
	 * @spec openspec/changes/site-form-posts-to-an-allowed-remote-endpoint/specs/landing-page-provisioning/spec.md#requirement-a-site-form-may-post-to-an-allowed-remote-endpoint-req-lfe-004
	 */
	private function checkOne(array $binding, array $render): array {
		$destination = $this->mapping->destinationOf(binding: $binding);
		if ($destination === null && (new LocalEndpoint())->endpointOf(destination: ($binding['destination'] ?? null)) !== null) {
			// An app endpoint validates its own input; there is no schema here
			// to check the answers against (REQ-LFE-003). A remote one is only
			// checked against the administrator's allowlist (REQ-LFE-004).
			return $this->remoteFindings(destination: (array)$binding['destination']);
		}

		if ($destination === null) {
			return $this->single(code: self::NO_DESTINATION, message: 'This form does not say which register and schema its answers go to.');
		}

		$mapping = $this->checkMapping(form: ['binding' => $binding, 'render' => $render], destination: $destination);

		// Every portal submit reaches OpenRegister as an anonymous, unowned
		// write (DestinationSubmit), so the destination must take one, unless
		// it grants portaliq its create: then it is checked as portal-system.
		$findings = $this->submitter->findings(
			destination: $destination,
			mapping: $mapping,
			audience: $this->submitter->audienceFor(destination: $destination)
		);
		if ($findings === null) {
			return $this->single(
				code: self::UNCHECKED,
				message: sprintf('The destination %s/%s could not be checked. Is its app installed?', $destination['register'], $destination['schema'])
			);
		}

		return $findings;
	}//end checkOne()

	/**
	 * The mapping a check runs the destination against: the form's fields fitted to the destination schema.
	 *
	 * @param array{binding: array<string, mixed>, render: array<string, mixed>} $form The binding, with the
	 *        destination to check, and what it renders to.
	 * @param array<string, mixed> $destination The destination the binding names.
	 *
	 * @return array<string, mixed>
	 */
	private function checkMapping(array $form, array $destination): array {
		$schema = $this->schemas->readSchema(slug: $destination['schema']);
		$fitted = (new DestinationAnswerFit())->fitted(
			binding: $form['binding'],
			fields: $this->mapping->gathered(binding: $form['binding'], fields: (array)($form['render']['fields'] ?? []))['fields'],
			answers: [],
			properties: (array)($schema['properties'] ?? [])
		);
		return $this->mapping->mappingFor(
			binding: $form['binding'],
			fields: $fitted['fields'],
			schema: $schema,
			subjectRef: DestinationMapping::SUBJECT_PLACEHOLDER
		);
	}//end checkMapping()

	/**
	 * One finding that belongs to no property.
	 *
	 * @param string $code    The finding's code.
	 * @param string $message What it says.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function single(string $code, string $message): array {
		return [['property' => '', 'code' => $code, 'message' => $message]];
	}//end single()
}//end class
