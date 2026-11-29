<?php

/**
 * Portaliq Form Run Drafts
 *
 * "Save and continue later" for a bound form: the visible answers so far are
 * saved as a run of the journey the binding names (`journeyRef`), through
 * OpenRegister's JourneyRunService, so no case exists until the resident
 * submits. A signed-in resident's run is owned by `portal:<subjectRef>` and
 * found again by that subject; an anonymous visitor's run is owned by the
 * hash of a resume code OpenRegister mints once. Portaliq keeps no draft of
 * its own and no second credential: the code is OpenRegister's resume token.
 *
 * OpenRegister is resolved by name, so portaliq stays installable without
 * it: then nothing is saved (503) and nothing is found (null).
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
 * @spec openspec/changes/intake-conditional-questions-and-drafts/specs/portal-intake-form/spec.md#requirement-a-resident-can-save-and-continue-later-req-icq-005
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Intake;

use DateInterval;
use DateTimeImmutable;
use DateTimeInterface;
use InvalidArgumentException;
use OCA\OpenRegister\Service\Form\FormSubmitter;
use OCA\OpenRegister\Service\Object\DraftOwner;
use OCA\Portaliq\Kernel\Contracts\FormRunDraftsInterface;
use OCA\Portaliq\Service\PortalSchemaReader;
use OCP\AppFramework\Utility\ITimeFactory;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * A bound form's saved answers, as a journey run.
 *
 * @spec openspec/changes/intake-conditional-questions-and-drafts/specs/portal-intake-form/spec.md#requirement-a-resident-can-save-and-continue-later-req-icq-005
 */
class FormRunDrafts implements FormRunDraftsInterface {

	/**
	 * OpenRegister's journey run service.
	 */
	private const RUN_SERVICE = 'OCA\\OpenRegister\\Service\\Form\\JourneyRunService';

	/**
	 * How long a draft is kept when its destination schema says nothing:
	 * OpenRegister's DraftStatusPolicy::DEFAULT_LIFETIME_DAYS.
	 */
	private const DEFAULT_LIFETIME_DAYS = 30;

	/**
	 * Constructor.
	 *
	 * @param ContainerInterface $container   Resolves OpenRegister's run service.
	 * @param LoggerInterface    $logger      Records why a run could not be saved or read.
	 * @param PortalSchemaReader $schemas     Reads the destination's draft lifetime.
	 * @param ITimeFactory       $time        The moment of a save.
	 * @param VisibleWhenLocal   $visibleWhen Whether a field's condition shows it.
	 */
	public function __construct(
		private readonly ContainerInterface $container,
		private readonly LoggerInterface $logger,
		private readonly PortalSchemaReader $schemas,
		private readonly ITimeFactory $time,
		private readonly VisibleWhenLocal $visibleWhen = new VisibleWhenLocal(),
	) {
	}//end __construct()

	/**
	 * Whether the binding can keep a draft at all: it names its journey.
	 *
	 * @param array<string, mixed> $binding The form binding.
	 *
	 * @return bool
	 *
	 * @spec openspec/changes/intake-conditional-questions-and-drafts/specs/portal-intake-form/spec.md#requirement-a-resident-can-save-and-continue-later-req-icq-005
	 */
	public function offered(array $binding): bool {
		return self::journeyOf(binding: $binding) !== '';
	}//end offered()

	/**
	 * Save the visible answers so far as the binding's journey run.
	 *
	 * Only the answers to fields the form shows under their conditions are
	 * kept, and never a field the server fills. Saving writes the run's draft
	 * and nothing else: no case is created until the resident submits. A
	 * second save of the same subject, or with the same code, updates the run
	 * it saved before. The code is answered on the first anonymous save only.
	 *
	 * @param array<string, mixed> $binding    The form binding.
	 * @param array<string, mixed> $render     What the binding renders to.
	 * @param array<string, mixed> $answers    The answers so far, by field name.
	 * @param string               $subjectRef The signed-in subject, or '' for an anonymous visitor.
	 * @param string               $code       The anonymous visitor's resume code from an earlier save, or ''.
	 *
	 * @return array{ok: bool, status: int, error?: string, savedAt?: string, keptUntil?: string|null, code?: string}
	 *
	 * @spec openspec/changes/intake-conditional-questions-and-drafts/specs/portal-intake-form/spec.md#requirement-a-resident-can-save-and-continue-later-req-icq-005
	 */
	public function save(array $binding, array $render, array $answers, string $subjectRef, string $code = ''): array {
		$journey = self::journeyOf(binding: $binding);
		$service = $this->resolve();
		if ($journey === '') {
			return ['ok' => false, 'status' => 409, 'error' => 'drafts_not_offered'];
		}

		$submitter = $this->submitterFor(subjectRef: $subjectRef);
		if ($service === null || $submitter === null) {
			return ['ok' => false, 'status' => 503, 'error' => 'drafts_unavailable'];
		}

		$token = self::orNull(value: trim($code));
		if ($subjectRef !== '') {
			// A signed-in resident's run is theirs; a code plays no part.
			$token = null;
		}

		try {
			$step  = (string)($service->start(journeyId: $journey, submitter: $submitter)['step'] ?? '');
			$runId = $this->runIdOf(service: $service, journey: $journey, token: $token, submitter: $submitter);
			if ($runId === null) {
				// A code that opens no run never becomes a run's credential:
				// OpenRegister mints a fresh one for the new run.
				$token = null;
			}

			$saved = $service->save(
				journeyId: $journey,
				stepId: $step,
				answers: $this->visibleAnswers(render: $render, answers: $answers),
				submitter: new FormSubmitter(subject: null, scope: $journey, draftId: $runId, owner: $submitter->owner),
				token: $token
			);
		} catch (Throwable $exception) {
			return $this->refusalOf(exception: $exception);
		}

		$savedAt = $this->time->getDateTime();
		$outcome = [
			'ok' => true,
			'status' => 200,
			'savedAt' => $savedAt->format(DateTimeInterface::ATOM),
			'keptUntil' => $this->keptUntil(binding: $binding, savedAt: DateTimeImmutable::createFromInterface($savedAt)),
		];
		if (is_array($saved) === true && is_string($saved['token'] ?? null) === true && $saved['token'] !== '') {
			$outcome['code'] = $saved['token'];
		}

		return $outcome;
	}//end save()

	/**
	 * The signed-in subject's own draft of the binding, or null.
	 *
	 * @param array<string, mixed> $binding    The form binding.
	 * @param array<string, mixed> $render     What the binding renders to.
	 * @param string               $subjectRef The signed-in subject.
	 *
	 * @return array{answers: array<string, mixed>, savedAt: string, keptUntil: string|null}|null
	 *
	 * @spec openspec/changes/intake-conditional-questions-and-drafts/specs/portal-intake-form/spec.md#requirement-a-resident-can-save-and-continue-later-req-icq-005
	 */
	public function own(array $binding, array $render, string $subjectRef): ?array {
		if ($subjectRef === '') {
			return null;
		}

		return $this->resumed(binding: $binding, render: $render, subjectRef: $subjectRef, token: null);
	}//end own()

	/**
	 * The draft a resume code stands for, or null for every miss alike.
	 *
	 * A code of another run, a code of no run, a run of another form and an
	 * empty code all answer null, so the caller cannot tell them apart.
	 *
	 * @param array<string, mixed> $binding The form binding.
	 * @param array<string, mixed> $render  What the binding renders to.
	 * @param string               $code    The resume code.
	 *
	 * @return array{answers: array<string, mixed>, savedAt: string, keptUntil: string|null}|null
	 *
	 * @spec openspec/changes/intake-conditional-questions-and-drafts/specs/portal-intake-form/spec.md#requirement-a-resident-can-save-and-continue-later-req-icq-005
	 */
	public function resume(array $binding, array $render, string $code): ?array {
		$token = self::orNull(value: trim($code));
		if ($token === null) {
			return null;
		}

		return $this->resumed(binding: $binding, render: $render, subjectRef: '', token: $token);
	}//end resume()

	/**
	 * A run read back for the form: the visible answers and its dates, or null.
	 *
	 * @param array<string, mixed> $binding    The form binding.
	 * @param array<string, mixed> $render     What the binding renders to.
	 * @param string               $subjectRef The signed-in subject, or ''.
	 * @param string|null          $token      The resume code, or null.
	 *
	 * @return array{answers: array<string, mixed>, savedAt: string, keptUntil: string|null}|null
	 */
	private function resumed(array $binding, array $render, string $subjectRef, ?string $token): ?array {
		$journey   = self::journeyOf(binding: $binding);
		$service   = $this->resolve();
		$submitter = $this->submitterFor(subjectRef: $subjectRef);
		if ($journey === '' || $service === null || $submitter === null) {
			return null;
		}

		try {
			$run = $service->resume(journeyId: $journey, runId: null, token: $token, submitter: $submitter);
		} catch (Throwable $exception) {
			if (self::statusOf(exception: $exception) !== 404) {
				$this->logger->warning('Portaliq: a saved form could not be read', ['reason' => $exception->getMessage()]);
			}

			return null;
		}

		if (is_array($run) === false) {
			return null;
		}

		$savedAt = self::dateOf(value: $run['updatedAt'] ?? null) ?? DateTimeImmutable::createFromInterface($this->time->getDateTime());

		return [
			'answers' => $this->visibleAnswers(render: $render, answers: (array)($run['answers'] ?? [])),
			'savedAt' => $savedAt->format(DateTimeInterface::ATOM),
			'keptUntil' => $this->keptUntil(binding: $binding, savedAt: $savedAt),
		];
	}//end resumed()

	/**
	 * The run an earlier save of the same owner made, so a second save updates it; null for a first save.
	 *
	 * @param object        $service   The journey run service.
	 * @param string        $journey   The journey.
	 * @param string|null   $token     The anonymous visitor's code, or null.
	 * @param FormSubmitter $submitter The signed-in subject's or the anonymous submitter.
	 *
	 * @return string|null The run id.
	 */
	private function runIdOf(object $service, string $journey, ?string $token, FormSubmitter $submitter): ?string {
		if ($token === null && $submitter->owner === null) {
			return null;
		}

		try {
			$run = $service->resume(journeyId: $journey, runId: null, token: $token, submitter: $submitter);
		} catch (Throwable) {
			// No run yet, or a code of no run: the save starts one.
			return null;
		}

		$runId = '';
		if (is_array($run) === true) {
			$runId = (string)($run['run'] ?? '');
		}

		return self::orNull(value: $runId);
	}//end runIdOf()

	/**
	 * The answers to the fields the form shows, by their conditions; never a field the server fills.
	 *
	 * @param array<string, mixed> $render  What the binding renders to.
	 * @param array<string, mixed> $answers The answers, by field name.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/changes/intake-conditional-questions-and-drafts/specs/portal-intake-form/spec.md#requirement-a-resident-can-save-and-continue-later-req-icq-005
	 */
	public function visibleAnswers(array $render, array $answers): array {
		$kept = [];
		foreach ((array)($render['fields'] ?? []) as $field) {
			if (is_array($field) === false) {
				continue;
			}

			$name = (string)($field['name'] ?? '');
			if ($name === '' || array_key_exists($name, $answers) === false) {
				continue;
			}

			if (isset($field['calculate']) === true || ($field['computed'] ?? false) === true) {
				continue;
			}

			if ($this->visibleWhen->isVisible(condition: ($field['visibleWhen'] ?? null), answers: $answers) === true) {
				$kept[$name] = $answers[$name];
			}
		}

		return $kept;
	}//end visibleAnswers()

	/**
	 * Until when a draft saved at this moment is kept: the destination schema's
	 * `draftLifetimeDays` (30 when it says nothing), or null when it keeps drafts.
	 *
	 * @param array<string, mixed> $binding The form binding.
	 * @param DateTimeImmutable    $savedAt When the draft was last saved.
	 *
	 * @return string|null The date, `Y-m-d`.
	 *
	 * @spec openspec/changes/intake-conditional-questions-and-drafts/specs/portal-intake-form/spec.md#requirement-a-resident-can-save-and-continue-later-req-icq-005
	 */
	public function keptUntil(array $binding, DateTimeImmutable $savedAt): ?string {
		$slug   = (string)(((array)($binding['destination'] ?? []))['schema'] ?? '');
		$schema = $this->schemas->readSchema(slug: $slug) ?? [];
		$days   = (((array)($schema['configuration'] ?? []))['draftLifetimeDays'] ?? null);
		if ($days === null) {
			$days = self::DEFAULT_LIFETIME_DAYS;
		}

		if (is_int($days) === false || $days < 1) {
			return null;
		}

		return $savedAt->add(new DateInterval('P' . $days . 'D'))->format('Y-m-d');
	}//end keptUntil()

	/**
	 * The refusal a failed save means: OpenRegister's status, else 503.
	 *
	 * @param Throwable $exception What the run service threw.
	 *
	 * @return array{ok: bool, status: int, error: string}
	 */
	private function refusalOf(Throwable $exception): array {
		$status = self::statusOf(exception: $exception);
		if ($status === null) {
			$this->logger->error('Portaliq: a form could not be saved', ['reason' => $exception->getMessage()]);
			return ['ok' => false, 'status' => 503, 'error' => 'drafts_unavailable'];
		}

		return ['ok' => false, 'status' => $status, 'error' => 'draft_refused'];
	}//end refusalOf()

	/**
	 * OpenRegister's refusal status, or null for anything else.
	 *
	 * @param Throwable $exception What was thrown.
	 *
	 * @return int|null
	 */
	private static function statusOf(Throwable $exception): ?int {
		if (method_exists($exception, 'getStatus') === false) {
			return null;
		}

		$status = (int)$exception->getStatus();
		if ($status < 400 || $status > 599) {
			return null;
		}

		return $status;
	}//end statusOf()

	/**
	 * Who runs the journey: the signed-in subject as `portal:<subjectRef>`, or nobody; null without OpenRegister.
	 *
	 * @param string $subjectRef The signed-in subject, or ''.
	 *
	 * @return FormSubmitter|null
	 *
	 * @SuppressWarnings(PHPMD.StaticAccess) DraftOwner has a private constructor;
	 *   portalSubject() is OpenRegister's one way to a portal owner.
	 */
	private function submitterFor(string $subjectRef): ?FormSubmitter {
		if (class_exists(FormSubmitter::class) === false) {
			return null;
		}

		if ($subjectRef === '') {
			return new FormSubmitter();
		}

		if (class_exists(DraftOwner::class) === false) {
			return null;
		}

		try {
			return new FormSubmitter(owner: DraftOwner::portalSubject(subjectRef: $subjectRef));
		} catch (InvalidArgumentException) {
			// Too long or a control character: not a reference an owner can carry.
			return null;
		}
	}//end submitterFor()

	/**
	 * The journey the binding names, or ''.
	 *
	 * @param array<string, mixed> $binding The form binding.
	 *
	 * @return string
	 */
	private static function journeyOf(array $binding): string {
		return trim((string)($binding['journeyRef'] ?? ''));
	}//end journeyOf()

	/**
	 * A date OpenRegister wrote, or null.
	 *
	 * @param mixed $value The value.
	 *
	 * @return DateTimeImmutable|null
	 */
	private static function dateOf(mixed $value): ?DateTimeImmutable {
		if (is_string($value) === false || trim($value) === '') {
			return null;
		}

		try {
			return new DateTimeImmutable($value);
		} catch (Throwable) {
			return null;
		}
	}//end dateOf()

	/**
	 * A value, or null for ''.
	 *
	 * @param string $value The value.
	 *
	 * @return string|null
	 */
	private static function orNull(string $value): ?string {
		if ($value === '') {
			return null;
		}

		return $value;
	}//end orNull()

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
