<?php

/**
 * Portaliq Portal Journey Runs
 *
 * A published OpenRegister journey run by a signed-in resident. The resident
 * holds a portal bearer, not a Nextcloud session, so the browser cannot call
 * OpenRegister's journey-run API itself. Portaliq calls OpenRegister's
 * JourneyRunService in process with the subject as the asserted owner
 * `portal:<subjectRef>`, as it does for a form's saved answers: the run and
 * what its steps write are that subject's, and only that subject finds the
 * run again. The subject comes from the bearer, never from the request.
 *
 * OpenRegister is resolved by name, so portaliq stays installable without
 * it: then every call answers 503.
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
 * @spec openspec/changes/leges-step-in-the-portal-journey/specs/portal-intake-payment/spec.md#requirement-a-portal-page-runs-a-published-journey-through-a-portal-session-proxy-req-ips-009
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Intake;

use InvalidArgumentException;
use OCA\OpenRegister\Service\Form\FormSubmitter;
use OCA\OpenRegister\Service\Object\DraftOwner;
use OCA\Portaliq\Kernel\Contracts\PortalJourneyRunsInterface;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * A journey run on the portal, as the signed-in subject.
 *
 * @spec openspec/changes/leges-step-in-the-portal-journey/specs/portal-intake-payment/spec.md#requirement-a-portal-page-runs-a-published-journey-through-a-portal-session-proxy-req-ips-009
 */
class PortalJourneyRuns implements PortalJourneyRunsInterface {

	/**
	 * OpenRegister's journey run service.
	 */
	private const RUN_SERVICE = 'OCA\\OpenRegister\\Service\\Form\\JourneyRunService';

	/**
	 * Constructor.
	 *
	 * @param ContainerInterface $container Resolves OpenRegister's run service.
	 * @param LoggerInterface    $logger    Records why a run could not be reached.
	 * @param JourneyWriteStamps $stamps    The binding a journey must be published by, and the stamps of its writes.
	 */
	public function __construct(
		private readonly ContainerInterface $container,
		private readonly LoggerInterface $logger,
		private readonly JourneyWriteStamps $stamps,
	) {
	}//end __construct()

	/**
	 * The published journey the resident may run, as CnJourney renders it.
	 *
	 * OpenRegister decides whether the journey is published and whether this
	 * subject may run it; its storage metadata is left out.
	 *
	 * @param string $journeyId  The journey object's uuid.
	 * @param string $subjectRef The signed-in subject.
	 *
	 * @return array{status: int, body: array<string, mixed>}
	 *
	 * @spec openspec/changes/leges-step-in-the-portal-journey/specs/portal-intake-payment/spec.md#requirement-a-portal-page-runs-a-published-journey-through-a-portal-session-proxy-req-ips-009
	 */
	public function journey(string $journeyId, string $subjectRef): array {
		return $this->run(
			journeyId: $journeyId,
			subjectRef: $subjectRef,
			call: static function (object $service, FormSubmitter $submitter) use ($journeyId): array {
				$definition = $service->resolve(journeyId: $journeyId, submitter: $submitter);
				$body       = [];
				if (is_object($definition) === true && is_array($definition->body ?? null) === true) {
					$body = $definition->body;
				}

				unset($body['@self']);
				$body['id'] = $journeyId;

				return ['journey' => $body];
			}
		);
	}//end journey()

	/**
	 * Answer a step as the signed-in subject; a writing step commits its writes.
	 *
	 * @param string               $journeyId      The journey object's uuid.
	 * @param string               $subjectRef     The signed-in subject.
	 * @param string               $stepId         The step answered.
	 * @param array<string, mixed> $answers        The answers in scope, by field name.
	 * @param string|null          $draftId        The run's draft the step leaves, or null.
	 * @param string|null          $idempotencyKey The commit's idempotency key, or null.
	 *
	 * @return array{status: int, body: array<string, mixed>}
	 *
	 * @spec openspec/changes/leges-step-in-the-portal-journey/specs/portal-intake-payment/spec.md#requirement-a-portal-page-runs-a-published-journey-through-a-portal-session-proxy-req-ips-009
	 */
	public function answer(string $journeyId, string $subjectRef, string $stepId, array $answers, ?string $draftId, ?string $idempotencyKey): array {
		$outcome = $this->run(
			journeyId: $journeyId,
			subjectRef: $subjectRef,
			draftId: $draftId,
			call: static fn (object $service, FormSubmitter $submitter): array => $service->answer(
				journeyId: $journeyId,
				stepId: $stepId,
				answers: $answers,
				submitter: self::withDraft(service: $service, submitter: $submitter, journeyId: $journeyId, stepId: $stepId, answers: $answers),
				idempotencyKey: $idempotencyKey
			)
		);

		$binding   = $this->stamps->bindingFor(journeyId: $journeyId);
		$committed = ($outcome['body']['committed'] ?? null);
		if ($outcome['status'] === 200 && $binding !== null && is_array($committed) === true) {
			// The session's subject and account values, over whatever the answers wrote.
			$this->stamps->stamp(binding: $binding, subjectRef: $subjectRef, committed: $committed);
		}

		return $outcome;
	}//end answer()

	/**
	 * Save the run part-way as the signed-in subject's draft. No token is
	 * minted: the run is the subject's, found again by the subject.
	 *
	 * @param string               $journeyId  The journey object's uuid.
	 * @param string               $subjectRef The signed-in subject.
	 * @param string               $stepId     The step reached.
	 * @param array<string, mixed> $answers    The answers in scope, by field name.
	 * @param string|null          $draftId    The run's draft saved into, or null.
	 *
	 * @return array{status: int, body: array<string, mixed>}
	 *
	 * @spec openspec/changes/leges-step-in-the-portal-journey/specs/portal-intake-payment/spec.md#requirement-a-portal-page-runs-a-published-journey-through-a-portal-session-proxy-req-ips-009
	 */
	public function save(string $journeyId, string $subjectRef, string $stepId, array $answers, ?string $draftId): array {
		return $this->run(
			journeyId: $journeyId,
			subjectRef: $subjectRef,
			draftId: $draftId,
			call: static fn (object $service, FormSubmitter $submitter): array => $service->save(
				journeyId: $journeyId,
				stepId: $stepId,
				answers: $answers,
				submitter: $submitter,
				token: null
			)
		);
	}//end save()

	/**
	 * Read back one of the signed-in subject's own saved runs; any other run is the one 404.
	 *
	 * @param string      $journeyId  The journey object's uuid.
	 * @param string      $subjectRef The signed-in subject.
	 * @param string|null $runId      The run, or null for the subject's newest.
	 *
	 * @return array{status: int, body: array<string, mixed>}
	 *
	 * @spec openspec/changes/leges-step-in-the-portal-journey/specs/portal-intake-payment/spec.md#requirement-a-portal-page-runs-a-published-journey-through-a-portal-session-proxy-req-ips-009
	 */
	public function resume(string $journeyId, string $subjectRef, ?string $runId): array {
		return $this->run(
			journeyId: $journeyId,
			subjectRef: $subjectRef,
			call: static fn (object $service, FormSubmitter $submitter): array => $service->resume(
				journeyId: $journeyId,
				runId: $runId,
				token: null,
				submitter: $submitter
			)
		);
	}//end resume()

	/**
	 * The submitter a step is answered with: with a draft of the subject's own
	 * when the step writes one object and the run has none yet.
	 *
	 * OpenRegister commits a write without a draft as the session user, and a
	 * resident is none, so that write is refused (403); a draft the subject
	 * saved leaves draft under its owner. CnJourney answers a writing first
	 * step without saving it, so the proxy saves it here first.
	 *
	 * @param object               $service   OpenRegister's run service.
	 * @param FormSubmitter        $submitter The subject's submitter.
	 * @param string               $journeyId The journey object's uuid.
	 * @param string               $stepId    The step answered.
	 * @param array<string, mixed> $answers   The answers in scope.
	 *
	 * @return FormSubmitter
	 *
	 * @spec openspec/changes/leges-step-in-the-portal-journey/specs/portal-intake-payment/spec.md#requirement-a-portal-page-runs-a-published-journey-through-a-portal-session-proxy-req-ips-009
	 */
	private static function withDraft(object $service, FormSubmitter $submitter, string $journeyId, string $stepId, array $answers): FormSubmitter {
		if ($submitter->draftId !== null || $submitter->owner === null) {
			return $submitter;
		}

		$definition = $service->resolve(journeyId: $journeyId, submitter: $submitter);
		$writes     = [];
		if (is_object($definition) === true && method_exists($definition, 'writesOf') === true) {
			$writes = (array)$definition->writesOf(stepId: $stepId);
		}

		if (count($writes) !== 1 || trim((string)($writes[0]['forEach'] ?? '')) !== '') {
			// No write, or several or repeating ones: a draft is one object.
			return $submitter;
		}

		$draft = $service->save(journeyId: $journeyId, stepId: $stepId, answers: $answers, submitter: $submitter, token: null);
		$id    = trim((string)($draft['id'] ?? ''));
		if ($id === '') {
			return $submitter;
		}

		return new FormSubmitter(draftId: $id, owner: $submitter->owner);
	}//end withDraft()

	/**
	 * Call the run service as the subject: its answer, its refusal, or 503.
	 *
	 * A journey no published form binding names answers the one 404.
	 *
	 * @param string      $journeyId  The journey object's uuid.
	 * @param string      $subjectRef The signed-in subject.
	 * @param callable    $call       The call, given the service and the submitter.
	 * @param string|null $draftId    The run's draft, or null.
	 *
	 * @return array{status: int, body: array<string, mixed>}
	 */
	private function run(string $journeyId, string $subjectRef, callable $call, ?string $draftId = null): array {
		if (trim($subjectRef) === '') {
			return ['status' => 401, 'body' => ['error' => 'unauthenticated']];
		}

		if ($this->stamps->bindingFor(journeyId: $journeyId) === null) {
			return ['status' => 404, 'body' => ['error' => 'not_found']];
		}

		$service   = $this->resolve();
		$submitter = $this->submitterFor(subjectRef: $subjectRef, draftId: $draftId);
		if ($service === null || $submitter === null) {
			return ['status' => 503, 'body' => ['error' => 'journeys_unavailable']];
		}

		try {
			$answer = $call($service, $submitter);
		} catch (Throwable $exception) {
			return $this->refusalOf(exception: $exception);
		}

		if (is_array($answer) === false) {
			$answer = [];
		}

		return ['status' => 200, 'body' => $answer];
	}//end run()

	/**
	 * The refusal a failed call means: OpenRegister's status and body, else 503.
	 *
	 * @param Throwable $exception What the run service threw.
	 *
	 * @return array{status: int, body: array<string, mixed>}
	 */
	private function refusalOf(Throwable $exception): array {
		$status = null;
		if (method_exists($exception, 'getStatus') === true) {
			$status = (int)$exception->getStatus();
		}

		if ($status === null || $status < 400 || $status > 599) {
			$this->logger->error('Portaliq: a journey run could not be reached', ['reason' => $exception->getMessage()]);
			return ['status' => 503, 'body' => ['error' => 'journeys_unavailable']];
		}

		$body = ['message' => $exception->getMessage(), 'findings' => []];
		if (method_exists($exception, 'toBody') === true) {
			$told = $exception->toBody();
			if (is_array($told) === true) {
				$body = $told;
			}
		}

		return ['status' => $status, 'body' => $body];
	}//end refusalOf()

	/**
	 * The subject as the run's asserted owner `portal:<subjectRef>`; null without OpenRegister or for an unusable reference.
	 *
	 * @param string      $subjectRef The signed-in subject.
	 * @param string|null $draftId    The run's draft, or null.
	 *
	 * @return FormSubmitter|null
	 *
	 * @SuppressWarnings(PHPMD.StaticAccess) DraftOwner has a private constructor;
	 *   portalSubject() is OpenRegister's one way to a portal owner.
	 */
	private function submitterFor(string $subjectRef, ?string $draftId): ?FormSubmitter {
		if (class_exists(FormSubmitter::class) === false || class_exists(DraftOwner::class) === false) {
			return null;
		}

		if ($draftId !== null && trim($draftId) === '') {
			$draftId = null;
		}

		try {
			return new FormSubmitter(draftId: $draftId, owner: DraftOwner::portalSubject(subjectRef: $subjectRef));
		} catch (InvalidArgumentException) {
			// Too long or a control character: not a reference an owner can carry.
			return null;
		}
	}//end submitterFor()

	/**
	 * OpenRegister's journey run service, or null when it is not there.
	 *
	 * @return object|null
	 */
	private function resolve(): ?object {
		try {
			$service = $this->container->get(self::RUN_SERVICE);
		} catch (Throwable) {
			return null;
		}

		if (is_object($service) === false) {
			return null;
		}

		return $service;
	}//end resolve()
}//end class
