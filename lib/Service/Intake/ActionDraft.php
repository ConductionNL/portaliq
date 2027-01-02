<?php

/**
 * Portaliq Action Draft
 *
 * A resident's saved answers of a create action are a draft of the object
 * that action creates: the destination object itself, in OpenRegister status
 * `draft` (decision 180), owned by `portal:<subjectRef>` (decision 195).
 * This class answers the questions the draft endpoints and the create path
 * share: which action, where it writes, what a draft holds, and whether a
 * draft is still within its retention (decision 201: the owning app's
 * retention, 30 days by default, counted from the draft's last change).
 *
 * Generic (decision 182): it reads the action's declaration only, never an
 * app, a case type or a procedure.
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
 * @spec openspec/changes/archive/2026-12-07-submit-creates-the-case-directly/specs/portal-intake-form/spec.md#requirement-a-saved-form-is-a-draft-of-its-destination-object-req-pifo-008
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Intake;

use OCA\Portaliq\Contribution\EndpointDraftSchema;
use DateTimeImmutable;
use OCA\Portaliq\Contribution\ActionScopeResolver;
use OCA\Portaliq\Kernel\Contracts\ActionDraftInterface;
use OCA\Portaliq\Kernel\Contracts\PortalContributionRegistryInterface;
use OCA\Portaliq\Contribution\FieldMap;
use OCA\Portaliq\Service\PortalObjectReader;
use OCA\Portaliq\Service\PortalObjectWriter;
use OCA\Portaliq\Service\PortalSessionService;
use Throwable;
use OCA\Portaliq\Kernel\Contracts\CreateBodyInterface;

/**
 * Resolves a create action's draft: its action, destination, body and retention.
 *
 * @spec openspec/changes/archive/2026-12-07-submit-creates-the-case-directly/specs/portal-intake-form/spec.md#requirement-a-saved-form-is-a-draft-of-its-destination-object-req-pifo-008
 *
 * @SuppressWarnings(PHPMD.StaticAccess) -- PortalSessionService::trustSatisfies, the one trust rule every portal path uses.
 * @SuppressWarnings(PHPMD.ExcessiveClassComplexity) -- The total is the sum of small private steps; each method stays under the method thresholds.
 */
class ActionDraft implements ActionDraftInterface {
	/**
	 * Retention when the action declares none (decision 201).
	 */
	public const DEFAULT_DAYS = 30;

	/**
	 * The shortest retention an action may declare.
	 */
	public const MIN_DAYS = 1;

	/**
	 * The longest retention an action may declare.
	 */
	public const MAX_DAYS = 90;

	/**
	 * Constructor.
	 *
	 * @param PortalContributionRegistryInterface $registry The subject's aggregate of actions.
	 * @param PortalObjectReader         $reader   Resolves the action's scope claim.
	 * @param PortalObjectWriter         $writer   Applies the create's ownership stamps.
	 * @param DestinationDraft           $drafts   Finds and discards drafts in OpenRegister.
	 * @param CreateBodyInterface $createBody The CreateBody helper.
	 */
	public function __construct(
		private readonly PortalContributionRegistryInterface $registry,
		private readonly PortalObjectReader $reader,
		private readonly PortalObjectWriter $writer,
		private readonly DestinationDraft $drafts,
		private readonly CreateBodyInterface $createBody,
	) {
	}//end __construct()

	/**
	 * The subject's create action with this id in this app, or null.
	 *
	 * @param array<string, mixed> $subject  The resolved subject.
	 * @param string               $appId    The contributing app.
	 * @param string               $actionId The action.
	 *
	 * @return array{action: array<string, mixed>, app: string}|null Null when the action is unknown,
	 *         is not a create with a register and schema, or asks more trust than the subject has.
	 *
	 * @spec openspec/changes/archive/2026-12-07-submit-creates-the-case-directly/specs/portal-intake-form/spec.md#requirement-a-saved-form-is-a-draft-of-its-destination-object-req-pifo-008
	 */
	public function actionFor(array $subject, string $appId, string $actionId): ?array {
		foreach (($this->registry->aggregateFor($subject)['contributions'] ?? []) as $contribution) {
			if (is_array($contribution) === false || ($contribution['app'] ?? '') !== $appId) {
				continue;
			}

			$found = $this->draftableAction(contribution: $contribution, subject: $subject, actionId: $actionId);
			if ($found !== null) {
				return ['action' => $found, 'app' => $appId];
			}
		}

		return null;
	}//end actionFor()

	/**
	 * The action of a contribution with this id that can keep a draft, or null.
	 *
	 * @param array<mixed>         $contribution One app's contribution.
	 * @param array<string, mixed> $subject      The resolved portal subject.
	 * @param string               $actionId     The action id.
	 *
	 * @return array<string, mixed>|null
	 */
	private function draftableAction(array $contribution, array $subject, string $actionId): ?array {
		foreach ((array)($contribution['actions'] ?? []) as $action) {
			if (is_array($action) === true && ($action['id'] ?? '') === $actionId && $this->isDraftable(action: $action, subject: $subject) === true) {
				return $action;
			}
		}

		return null;
	}//end draftableAction()

	/**
	 * The subject's live drafts, one per action that declares a draft and can
	 * keep one: its app, action, label, last save and expiry. A draft past its
	 * retention is discarded on the way, as existing() does (REQ-FSR-003).
	 *
	 * @param array<string, mixed> $subject The resolved portal subject.
	 *
	 * @return array<int, array{app: string, action: string, label: string, updatedAt: string, expiresAt: string, parts?: int, partsDone?: int}>
	 *
	 * @spec openspec/changes/archive/2026-11-24-form-save-and-resume-dialogs/specs/site-forms/spec.md#requirement-the-own-area-lists-unfinished-forms-req-fsr-003
	 */
	public function liveDrafts(array $subject): array {
		$subjectRef = (string)($subject['subjectRef'] ?? '');
		$live       = [];
		foreach (($this->registry->aggregateFor($subject)['contributions'] ?? []) as $contribution) {
			if (is_array($contribution) === false) {
				continue;
			}

			array_push($live, ...$this->liveDraftsOf(contribution: $contribution, subject: $subject, subjectRef: $subjectRef));
		}

		return $live;
	}//end liveDrafts()

	/**
	 * One contribution's live drafts, one per action that declares a draft and can keep one.
	 *
	 * @param array<string, mixed> $contribution The contribution.
	 * @param array<string, mixed> $subject      The resolved portal subject.
	 * @param string               $subjectRef   The subject's reference.
	 *
	 * @return array<int, array{app: string, action: string, label: string, updatedAt: string, expiresAt: string, parts?: int, partsDone?: int}>
	 *
	 * @spec openspec/changes/archive/2026-11-24-form-save-and-resume-dialogs/specs/site-forms/spec.md#requirement-the-own-area-lists-unfinished-forms-req-fsr-003
	 */
	private function liveDraftsOf(array $contribution, array $subject, string $subjectRef): array {
		$live  = [];
		$appId = (string)($contribution['app'] ?? '');
		foreach ((array)($contribution['actions'] ?? []) as $action) {
			if ($this->keepsDraft(action: $action, subject: $subject) === false) {
				continue;
			}

			$draft = $this->existing(action: $action, subjectRef: $subjectRef);
			if ($draft === null) {
				continue;
			}

			$live[] = $this->draftEntry(appId: $appId, action: $action, draft: $draft);
		}

		return $live;
	}//end liveDraftsOf()

	/**
	 * Whether an action declares a draft and can keep one for the subject.
	 *
	 * @param mixed                $action  The action.
	 * @param array<string, mixed> $subject The resolved portal subject.
	 *
	 * @return bool
	 *
	 * @spec openspec/changes/archive/2026-11-24-form-save-and-resume-dialogs/specs/site-forms/spec.md#requirement-the-own-area-lists-unfinished-forms-req-fsr-003
	 */
	private function keepsDraft(mixed $action, array $subject): bool {
		return is_array($action) === true
			&& is_array($action['draft'] ?? null) === true
			&& $this->isDraftable(action: $action, subject: $subject) === true;
	}//end keepsDraft()

	/**
	 * The listed entry of one live draft.
	 *
	 * @param string               $appId  The contributing app.
	 * @param array<string, mixed> $action The action.
	 * @param array<string, mixed> $draft  The live draft.
	 *
	 * @return array{app: string, action: string, label: string, updatedAt: string, expiresAt: string, parts?: int, partsDone?: int}
	 *
	 * @spec openspec/changes/archive/2026-11-24-form-save-and-resume-dialogs/specs/site-forms/spec.md#requirement-the-own-area-lists-unfinished-forms-req-fsr-003
	 */
	private function draftEntry(string $appId, array $action, array $draft): array {
		return [
			'app'       => $appId,
			'action'    => (string)($action['id'] ?? ''),
			'label'     => (string)($action['label'] ?? ''),
			'updatedAt' => (string)($draft['updatedAt'] ?? ''),
			'expiresAt' => (string)$draft['expiresAt'],
		] + $this->partsOf(action: $action, draft: $draft);
	}//end draftEntry()

	/**
	 * How far a draft of a form in parts got: `parts`, the steps that ask
	 * something, and `partsDone`, those holding at least one answer ("2 van 4
	 * onderdelen ingevuld", board frankendesk/PtOverview). Nothing for a form
	 * without steps.
	 *
	 * @param array<string, mixed> $action The create action.
	 * @param array<string, mixed> $draft  The draft.
	 *
	 * @return array{parts?: int, partsDone?: int}
	 *
	 * @spec openspec/specs/site-forms/spec.md#requirement-an-unfinished-form-says-how-far-it-got-req-fsr-006
	 */
	private function partsOf(array $action, array $draft): array {
		$answers = $this->answersOf(action: $action, draft: $draft);
		$parts   = 0;
		$done    = 0;
		foreach ((array)($action['steps'] ?? []) as $step) {
			if (is_array($step) === false || (array)($step['fields'] ?? []) === []) {
				continue;
			}

			$fields = (array)$step['fields'];

			$parts++;
			foreach ($fields as $field) {
				if (self::isAnswered(value: ($answers[(string)$field] ?? null)) === true) {
					$done++;
					break;
				}
			}
		}

		if ($parts === 0) {
			return [];
		}

		return ['parts' => $parts, 'partsDone' => $done];
	}//end partsOf()

	/**
	 * Whether an answer holds something: not null, not blank, not an empty list.
	 *
	 * @param mixed $value The answer.
	 *
	 * @return bool
	 */
	private static function isAnswered(mixed $value): bool {
		if (is_string($value) === true) {
			return trim($value) !== '';
		}

		if (is_array($value) === true) {
			return $value !== [];
		}

		return $value !== null;
	}//end isAnswered()

	/**
	 * Where the action's draft lives: the register and schema it creates in.
	 *
	 * @param array<string, mixed> $action The create action.
	 *
	 * @return array{register: string, schema: string}
	 *
	 * @spec openspec/changes/archive/2026-12-07-submit-creates-the-case-directly/specs/portal-intake-form/spec.md#requirement-a-saved-form-is-a-draft-of-its-destination-object-req-pifo-008
	 * @spec openspec/changes/endpoint-forward-draft-schema/tasks.md#T2
	 */
	public function destinationOf(array $action): array {
		// An endpoint action keeps its draft on the schema it declares (endpoint-forward-draft-schema).
		$elsewhere = (new EndpointDraftSchema())->destinationOf(action: $action);
		if ($elsewhere !== null) {
			return $elsewhere;
		}

		return ['register' => (string)($action['register'] ?? ''), 'schema' => (string)($action['schema'] ?? '')];
	}//end destinationOf()

	/**
	 * What a draft of the action holds: the declared, non-file answers, the
	 * action's defaults, and the same ownership stamps a create writes.
	 *
	 * @param array{action: array<string, mixed>, app: string} $match   The action and its app.
	 * @param array<string, mixed>                             $subject The resolved subject.
	 * @param array<string, mixed>                             $answers The answers sent.
	 *
	 * @return array<string, mixed>|null Null when the action's scope claim does not resolve.
	 *
	 * @spec openspec/changes/archive/2026-12-07-submit-creates-the-case-directly/specs/portal-intake-form/spec.md#requirement-a-saved-form-is-a-draft-of-its-destination-object-req-pifo-008
	 * @spec openspec/changes/endpoint-forward-draft-schema/tasks.md#T2
	 */
	public function bodyOf(array $match, array $subject, array $answers): ?array {
		$action = $match['action'];
		$stamp  = (new ActionScopeResolver(reader: $this->reader))->createStamp(action: $action, subject: $subject, appId: $match['app']);
		if ($stamp === null) {
			return null;
		}

		$kept = $this->keptAnswers(action: $action, answers: $answers);

		return $this->writer->stamp(
			schema: $this->destinationOf(action: $action)['schema'],
			scopeField: $this->draftScopeField(action: $action),
			subjectRef: $stamp,
			organisation: (string)($subject['organisation'] ?? ''),
			data: (new FieldMap())->apply(action: $action, body: $this->createBody->build(action: $action, whitelisted: $kept))
		);
	}//end bodyOf()

	/**
	 * The field a draft is stamped with: a create action's `scopeField`, or for
	 * an endpoint action that keeps its draft elsewhere the field it sends the
	 * subject in.
	 *
	 * @param array<string, mixed> $action The action.
	 *
	 * @return string
	 *
	 * @spec openspec/changes/endpoint-forward-draft-schema/tasks.md#T2
	 */
	private function draftScopeField(array $action): string {
		$elsewhere = new EndpointDraftSchema();
		if ($elsewhere->keepsDraftElsewhere(action: $action) === true) {
			return $elsewhere->scopeFieldOf(action: $action);
		}

		return (string)($action['scopeField'] ?? 'subjectRef');
	}//end draftScopeField()

	/**
	 * The declared, non-file answers that were sent, without the empty ones.
	 * An empty answer (null, or "" from a field the resident left blank) is a
	 * missing answer, which a draft may have (REQ-SMF-021), not a wrong kind:
	 * the destination would refuse "" as no date or no list. OpenRegister
	 * merges a draft's answers over the stored ones, so a blank sent later
	 * leaves an earlier answer in the draft.
	 *
	 * @param array<string, mixed> $action  The create action.
	 * @param array<string, mixed> $answers The answers sent.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/changes/archive/2026-12-07-submit-creates-the-case-directly/specs/portal-intake-form/spec.md#requirement-a-saved-form-is-a-draft-of-its-destination-object-req-pifo-008
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-draft-of-a-create-action-must-be-the-record-itself-in-status-draft-and-only-its-residents-req-smf-021
	 */
	private function keptAnswers(array $action, array $answers): array {
		$kept = [];
		foreach ((new ActionAnswerFields())->forAction(action: $action) as $field) {
			if (array_key_exists($field, $answers) === false || $answers[$field] === null || $answers[$field] === '') {
				continue;
			}

			$kept[$field] = $answers[$field];
		}

		return $kept;
	}//end keptAnswers()

	/**
	 * The subject's live draft of the action, or null. An expired one is discarded and reads as none.
	 *
	 * @param array<string, mixed>   $action     The create action.
	 * @param string                 $subjectRef The signed-in subject.
	 * @param DateTimeImmutable|null $now        The moment, for tests.
	 *
	 * @return array<string, mixed>|null `{id, status, data, updatedAt}`.
	 *
	 * @spec openspec/changes/archive/2026-12-07-submit-creates-the-case-directly/specs/portal-intake-form/spec.md#requirement-a-saved-form-is-a-draft-of-its-destination-object-req-pifo-008
	 */
	public function existing(array $action, string $subjectRef, ?DateTimeImmutable $now = null): ?array {
		$destination = $this->destinationOf(action: $action);
		$draft       = $this->drafts->findDraft(destination: $destination, subjectRef: $subjectRef, match: $this->matchOf(action: $action));
		if ($draft === null) {
			return null;
		}

		$expiresAt = $this->expiresAt(action: $action, updatedAt: (string)($draft['updatedAt'] ?? ''));
		if ($expiresAt === null || $expiresAt <= ($now ?? new DateTimeImmutable())) {
			// Retention on read (decision 201): past it, the draft is gone for the resident.
			$this->drafts->discardDraft(destination: $destination, subjectRef: $subjectRef, draftId: (string)$draft['id']);
			return null;
		}

		$draft['expiresAt'] = $expiresAt->format(DATE_ATOM);
		return $draft;
	}//end existing()

	/**
	 * The answers of a draft as the form shows them: only the action's own fields.
	 *
	 * @param array<string, mixed> $action The create action.
	 * @param array<string, mixed> $draft  The draft.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/changes/archive/2026-12-07-submit-creates-the-case-directly/specs/portal-intake-form/spec.md#requirement-a-saved-form-is-a-draft-of-its-destination-object-req-pifo-008
	 */
	public function answersOf(array $action, array $draft): array {
		$data    = (new FieldMap())->reverse(action: $action, data: (array)($draft['data'] ?? []));
		$answers = [];
		foreach ((new ActionAnswerFields())->forAction(action: $action) as $field) {
			if (array_key_exists($field, $data) === true) {
				$answers[$field] = $data[$field];
			}
		}

		return $answers;
	}//end answersOf()

	/**
	 * The action's retention in days: its `draft.retentionDays` within 1 to 90, else 30.
	 *
	 * @param array<string, mixed> $action The create action.
	 *
	 * @return int Days.
	 *
	 * @spec openspec/changes/archive/2026-12-07-submit-creates-the-case-directly/specs/portal-intake-form/spec.md#requirement-a-saved-form-is-a-draft-of-its-destination-object-req-pifo-008
	 */
	public function retentionDays(array $action): int {
		$days = ($action['draft']['retentionDays'] ?? null);
		if (is_int($days) === false || $days < 1) {
			return self::DEFAULT_DAYS;
		}

		return min(self::MAX_DAYS, max(self::MIN_DAYS, $days));
	}//end retentionDays()

	/**
	 * When a draft last changed at `$updatedAt` expires, or null when the moment is unreadable.
	 *
	 * @param array<string, mixed> $action    The create action.
	 * @param string               $updatedAt The draft's last change, ISO 8601.
	 *
	 * @return DateTimeImmutable|null
	 *
	 * @spec openspec/changes/archive/2026-12-07-submit-creates-the-case-directly/specs/portal-intake-form/spec.md#requirement-a-saved-form-is-a-draft-of-its-destination-object-req-pifo-008
	 */
	public function expiresAt(array $action, string $updatedAt): ?DateTimeImmutable {
		if ($updatedAt === '') {
			return null;
		}

		try {
			$expiry = (new DateTimeImmutable($updatedAt))->modify('+' . $this->retentionDays(action: $action) . ' days');
		} catch (Throwable) {
			return null;
		}

		// PHP 8.4: modify() throws on a bad modifier instead of returning false.
		return $expiry;
	}//end expiresAt()

	/**
	 * The values a draft of this action must hold to be this action's: its scalar defaults.
	 *
	 * Two create actions may write one schema; their defaults (a case type)
	 * tell their drafts apart.
	 *
	 * @param array<string, mixed> $action The create action.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/changes/archive/2026-12-07-submit-creates-the-case-directly/specs/portal-intake-form/spec.md#requirement-a-saved-form-is-a-draft-of-its-destination-object-req-pifo-008
	 */
	public function matchOf(array $action): array {
		$match = [];
		foreach ((array)($action['defaults'] ?? []) as $key => $value) {
			if (is_string($key) === true && $key !== '' && is_scalar($value) === true) {
				$match[$key] = $value;
			}
		}

		return $match;
	}//end matchOf()

	/**
	 * Whether the action can hold a draft for this subject.
	 *
	 * @param array<string, mixed> $action  The action.
	 * @param array<string, mixed> $subject The subject.
	 *
	 * @return bool
	 *
	 * @spec openspec/changes/endpoint-forward-draft-schema/tasks.md#T2
	 */
	private function isDraftable(array $action, array $subject): bool {
		$destination = $this->destinationOf(action: $action);
		$kind        = (($action['type'] ?? '') === 'create' || (new EndpointDraftSchema())->keepsDraftElsewhere(action: $action) === true);

		return $kind === true
			&& $destination['register'] !== ''
			&& $destination['schema'] !== ''
			&& PortalSessionService::trustSatisfies(($subject['trust'] ?? ''), ($action['minTrust'] ?? null)) === true;
	}//end isDraftable()
}//end class
