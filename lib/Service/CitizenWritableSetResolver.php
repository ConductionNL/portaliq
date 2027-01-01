<?php

/**
 * Portaliq Citizen Writable Set Resolver
 *
 * Answers one question: on THIS case, in its current status, for THIS
 * audience, which fields may the citizen change, which are closed and why,
 * whether documents may be added, and what the case app calls the status in
 * public.
 *
 * The portal keeps no writable list. Every answer here is read from the case
 * type the case points at, narrowed by the action's own `fields` whitelist, so
 * a case type can never widen what the contribution already granted. That
 * narrowing is defence in depth, not the rule: the rule is that the field
 * carries its own flag (D16) and every reader asks the field.
 *
 * Everything fails closed. No declaration, no case type, a malformed flag or a
 * status the type does not list all resolve to "not writable, and here is the
 * sentence", never to an open field.
 *
 * @category Service
 * @package  OCA\Portaliq\Service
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
 * @spec openspec/specs/citizen-writes-on-their-own-case/spec.md
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service;

use OCA\Portaliq\Contribution\CaseFieldDisplayHints;
use OCA\Portaliq\Kernel\Contracts\CitizenWritableSetResolverInterface;
use OCA\Portaliq\Kernel\Contracts\CitizenWriteConfigNormaliserInterface;
use OCP\IL10N;

/**
 * Resolves the writable set, the amendment window and the public status label
 * for one case.
 *
 * @spec openspec/specs/citizen-writes-on-their-own-case/spec.md
 *
 * @SuppressWarnings(PHPMD.ExcessiveClassComplexity) The total is the sum of small private steps; each method stays under the method thresholds.
 */
class CitizenWritableSetResolver implements CitizenWritableSetResolverInterface {
	/**
	 * The property on the case type listing the fields a portal audience may
	 * change. Each entry IS the field's flag (D16).
	 */
	public const WRITABLE_PROPERTY = 'portalWritable';

	/**
	 * The property on the case type declaring the amendment window.
	 */
	public const WINDOW_PROPERTY = 'portalAmendmentWindow';

	/**
	 * The property on the case type declaring when documents may be added.
	 */
	public const DOCUMENTS_PROPERTY = 'portalDocumentWindow';

	/**
	 * The property on the case type carrying the public status vocabulary the
	 * portal renders unchanged.
	 */
	public const STATUS_LABELS_PROPERTY = 'portalStatusLabels';

	/**
	 * The case type property naming what the current status step offers next.
	 */
	public const STATUS_ACTIONS_PROPERTY = 'portalStatusActions';

	/**
	 * The property on the case type declaring whether an applicant may end
	 * their own request, until when, and onto which status.
	 *
	 * @spec openspec/specs/withdrawing-your-own-case/spec.md
	 */
	public const WITHDRAWAL_PROPERTY = 'portalWithdrawal';

	/**
	 * Constructor.
	 *
	 * @param CaseTypeReader $caseTypes Reads the case type the case points at.
	 * @param IL10N $l10n The sentence a closed field is shown with, when the
	 *                    case type supplies none of its own.
	 */
	public function __construct(
		private readonly CaseTypeReader $caseTypes,
		private readonly IL10N $l10n,
	) {
	}//end __construct()

	/**
	 * Resolve the whole writable set for one case.
	 *
	 * @param array<string, mixed> $action The matched `type: update` action,
	 *                                     carrying its sanitised `citizenWrite`
	 *                                     declaration and its `fields` whitelist.
	 * @param array<string, mixed> $case The citizen's own case row.
	 * @param string $audience The session's audience, e.g. `client`.
	 * @param string $closedField The closed marker the case's collection
	 *                            declares (`closedField`), or ''.
	 *
	 * @return array<string, mixed> The writable set: `fields`, `writable`,
	 *                              `window`, `documents`, `status` and
	 *                              `ended`.
	 *
	 * @spec openspec/specs/citizen-writes-on-their-own-case/spec.md
	 * @spec openspec/changes/archive/2026-10-07-citizen-case-ended-shows-only-its-state/specs/citizen-writes-on-their-own-case/spec.md#requirement-a-case-that-has-ended-offers-nothing-and-explains-nothing
	 * @spec openspec/changes/personal-data-left-untranslated/tasks.md#t03
	 */
	public function resolve(array $action, array $case, string $audience, string $closedField = ''): array {
		$set   = $this->resolveOpen(action: $action, case: $case, audience: $audience);
		$hints = ($action[CitizenWriteConfigNormaliserInterface::KEY]['fields'] ?? null);
		if ((new CaseRowMarker())->hasEnded(row: $case, closedField: $closedField) === false) {
			$set['fields'] = (new CaseFieldDisplayHints())->apply(fields: (array)($set['fields'] ?? []), hints: $hints);
			return array_merge($set, ['ended' => false]);
		}

		return $this->endedSet(set: $set, hints: $hints);
	}//end resolve()

	/**
	 * The set of a case that has ended: nothing writable, every window closed with one neutral sentence.
	 *
	 * @param array<string, mixed> $set   The set as the case type declares it.
	 * @param mixed                $hints The action's field display hints.
	 *
	 * @return array<string, mixed>
	 */
	private function endedSet(array $set, mixed $hints): array {
		// A withdrawn or closed case takes nothing more from the portal, and
		// the case type's sentences for a window that has closed ("is al in
		// behandeling, stuur ons een bericht") invite a resident to add to a
		// case that is over. Every window closes with one neutral sentence,
		// which a refused write answers with; the screen shows the case's
		// state instead (`ended`).
		$reason = $this->l10n->t('This case is not open for changes from the portal.');
		$closed = ['open' => false, 'reason' => $reason];

		return array_merge(
			$set,
			[
				'fields' => (new CaseFieldDisplayHints())->apply(fields: $this->closedFields(set: $set, reason: $reason), hints: $hints),
				'writable' => [],
				'window' => $closed,
				'documents' => $closed,
				'ended' => true,
			]
		);
	}//end endedSet()

	/**
	 * Every field of the set, not writable, with the given reason.
	 *
	 * @param array<string, mixed> $set    The set as the case type declares it.
	 * @param string               $reason The sentence a refused write answers with.
	 *
	 * @return array<string, array{writable: false, reason: string}>
	 */
	private function closedFields(array $set, string $reason): array {
		$fields = [];
		foreach (array_keys((array)($set['fields'] ?? [])) as $field) {
			$fields[$field] = ['writable' => false, 'reason' => $reason];
		}

		return $fields;
	}//end closedFields()

	/**
	 * The writable set as the case type declares it for the case's status.
	 *
	 * @param array<string, mixed> $action The matched `type: update` action.
	 * @param array<string, mixed> $case The citizen's own case row.
	 * @param string $audience The session's audience.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/specs/citizen-writes-on-their-own-case/spec.md
	 */
	private function resolveOpen(array $action, array $case, string $audience): array {
		$caseType = $this->actionCaseType(action: $action, caseRow: $case);
		if ($caseType === null) {
			return $this->closedSet(reason: $this->l10n->t('This case is not open for changes from the portal.'));
		}

		$status = $this->caseStatusOf(action: $action, caseRow: $case);

		$window = $this->window(caseType: $caseType, property: self::WINDOW_PROPERTY, status: $status);
		$documents = $this->window(caseType: $caseType, property: self::DOCUMENTS_PROPERTY, status: $status);
		$fields = $this->fields(
			caseType: $caseType,
			whitelist: $this->whitelist(action: $action),
			audience: $audience,
			status: $status,
			window: $window
		);

		return [
			'fields' => $fields,
			'writable' => $this->writableFieldsOf(fields: $fields),
			'window' => $window,
			'documents' => $documents,
			'status' => (new CaseStatusView())->status(caseType: $caseType, status: $status),
		];
	}//end resolveOpen()

	/**
	 * The names of the fields that may be written now.
	 *
	 * @param array<string, array<string, mixed>> $fields The field states.
	 *
	 * @return array<int, string>
	 */
	private function writableFieldsOf(array $fields): array {
		return array_keys(array_filter($fields, static fn (mixed $state): bool => ($state['writable'] ?? false) === true));
	}//end writableFieldsOf()

	/**
	 * Whether this case may be withdrawn right now, and onto what.
	 *
	 * The portal keeps no list of withdrawable case types: a type that says
	 * nothing offers nothing, and a window that has closed yields the reason
	 * rather than an action that would fail.
	 *
	 * @param array<string, mixed> $action The matched `type: update` action.
	 * @param array<string, mixed> $case The citizen's own case row.
	 * @param string $closedField The closed marker the case's collection
	 *                            declares (`closedField`), or ''.
	 *
	 * @return array<string, mixed> `declared`, `open`, `reason`,
	 *         `targetStatus` and `confirmText`.
	 *
	 * @spec openspec/specs/withdrawing-your-own-case/spec.md
	 * @spec openspec/changes/archive/2026-10-07-citizen-case-ended-shows-only-its-state/specs/citizen-writes-on-their-own-case/spec.md#requirement-a-case-that-has-ended-offers-nothing-and-explains-nothing
	 */
	public function withdrawal(array $action, array $case, string $closedField = ''): array {
		$closed = [
			'declared' => false,
			'open' => false,
			'reason' => $this->l10n->t('This request cannot be withdrawn from the portal.'),
			'targetStatus' => '',
			'confirmText' => '',
		];

		$declared = $this->declaredWithdrawal(action: $action, caseRow: $case);
		if ($declared === null) {
			return $closed;
		}

		return $this->withdrawalState(declared: $declared, ended: (new CaseRowMarker())->hasEnded(row: $case, closedField: $closedField));
	}//end withdrawal()

	/**
	 * The withdrawal the case's type declares, with the case's status and
	 * the withdrawal window for it; null when the action carries no citizen
	 * write declaration, the case type cannot be read or declares none.
	 *
	 * @param array<string, mixed> $action  The matched `type: update` action.
	 * @param array<string, mixed> $caseRow The citizen's own case row.
	 *
	 * @return array{status: string, targetStatus: string, confirmText: string, window: array<string, mixed>}|null
	 */
	private function declaredWithdrawal(array $action, array $caseRow): ?array {
		$caseType = $this->actionCaseType(action: $action, caseRow: $caseRow);
		if ($caseType === null) {
			return null;
		}

		$declared = $this->withdrawalDeclarationOf(caseType: $caseType);
		if ($declared === null) {
			return null;
		}

		$status = $this->caseStatusOf(action: $action, caseRow: $caseRow);
		return [
			'status' => $status,
			'targetStatus' => (string)$declared['targetStatus'],
			'confirmText' => (string)($declared['confirmText'] ?? ''),
			'window' => $this->window(caseType: $caseType, property: self::WITHDRAWAL_PROPERTY, status: $status),
		];
	}//end declaredWithdrawal()

	/**
	 * The case type's withdrawal declaration, or null when it declares none
	 * or names no status to land on.
	 *
	 * @param array<string, mixed> $caseType The case type.
	 *
	 * @return array<string, mixed>|null
	 */
	private function withdrawalDeclarationOf(array $caseType): ?array {
		$declared = ($caseType[self::WITHDRAWAL_PROPERTY] ?? null);
		if (is_array($declared) === false) {
			return null;
		}

		if ((string)($declared['targetStatus'] ?? '') === '') {
			// A declaration with nowhere to land is not a declaration: the
			// portal will not invent the status a withdrawal lands on.
			return null;
		}

		return $declared;
	}//end withdrawalDeclarationOf()

	/**
	 * Whether a declared withdrawal is open for the case now, and why not.
	 *
	 * @param array{status: string, targetStatus: string, confirmText: string, window: array<string, mixed>} $declared The declared withdrawal.
	 * @param bool $ended Whether the case's collection marks it closed.
	 *
	 * @return array<string, mixed> `declared`, `open`, `reason`, `targetStatus` and `confirmText`.
	 */
	private function withdrawalState(array $declared, bool $ended): array {
		$target = ['targetStatus' => $declared['targetStatus'], 'confirmText' => $declared['confirmText']];
		if ($declared['status'] === $declared['targetStatus']) {
			// Already withdrawn. Not an error yet, but never open again.
			return ['declared' => true, 'open' => false, 'reason' => $this->l10n->t('This request has already been withdrawn.')] + $target;
		}

		if ($ended === true) {
			// A closed case is not withdrawn: there is nothing left to stop.
			return ['declared' => true, 'open' => false, 'reason' => $this->l10n->t('This request cannot be withdrawn from the portal.')] + $target;
		}

		$window = $declared['window'];
		return ['declared' => true, 'open' => ($window['open'] === true), 'reason' => (string)$window['reason']] + $target;
	}//end withdrawalState()

	/**
	 * The case type the action's citizen write declaration names for the
	 * case, or null when the action carries no declaration or the type
	 * cannot be read.
	 *
	 * @param array<string, mixed> $action  The matched `type: update` action.
	 * @param array<string, mixed> $caseRow The citizen's own case row.
	 *
	 * @return array<string, mixed>|null
	 */
	private function actionCaseType(array $action, array $caseRow): ?array {
		$config = ($action[CitizenWriteConfigNormaliserInterface::KEY] ?? null);
		if (is_array($config) === false) {
			return null;
		}

		return $this->caseTypes->readCaseType(
			register: (string)$config['typeRegister'],
			schema: (string)$config['typeSchema'],
			id: (string)($caseRow[$config['typeField']] ?? '')
		);
	}//end actionCaseType()

	/**
	 * The case's status, read from the field the action's citizen write
	 * declaration names.
	 *
	 * @param array<string, mixed> $action  The matched action, carrying its declaration.
	 * @param array<string, mixed> $caseRow The citizen's own case row.
	 *
	 * @return string
	 */
	private function caseStatusOf(array $action, array $caseRow): string {
		$config = (array)$action[CitizenWriteConfigNormaliserInterface::KEY];
		return (string)($caseRow[$config['statusField']] ?? '');
	}//end caseStatusOf()

	/**
	 * Whether one field may be written right now, without rebuilding the whole
	 * set. The refusal path calls this, so the answer a write is judged by and
	 * the answer the citizen was shown come from the same code.
	 *
	 * @param array<string, mixed> $set A resolved set from `resolve()`.
	 * @param string $field The field a write names.
	 *
	 * @return bool
	 *
	 * @spec openspec/specs/citizen-writes-on-their-own-case/spec.md
	 */
	public function isWritable(array $set, string $field): bool {
		return in_array($field, (array)($set['writable'] ?? []), true);
	}//end isWritable()

	/**
	 * The action's own `fields` whitelist, as strings.
	 *
	 * @param array<string, mixed> $action The matched action.
	 *
	 * @return array<int, string>
	 */
	private function whitelist(array $action): array {
		$fields = ($action['fields'] ?? null);
		if (is_array($fields) === false) {
			return [];
		}

		return array_values(array_filter($fields, static fn ($field) => is_string($field) === true && $field !== ''));
	}//end whitelist()

	/**
	 * Resolve every declared field flag against this audience and status.
	 *
	 * @param array<string, mixed> $caseType The case type.
	 * @param array<int, string> $whitelist The action's `fields`.
	 * @param string $audience The session's audience.
	 * @param string $status The case's current status.
	 * @param array<string, mixed> $window The resolved amendment window.
	 *
	 * @return array<string, array<string, mixed>> Per field: writable, reason.
	 */
	private function fields(array $caseType, array $whitelist, string $audience, string $status, array $window): array {
		$declared = ($caseType[self::WRITABLE_PROPERTY] ?? null);
		$fields = [];
		if (is_array($declared) === false) {
			return $fields;
		}

		foreach ($declared as $entry) {
			$field = $this->whitelistedField(entry: $entry, whitelist: $whitelist);
			if ($field === null) {
				continue;
			}

			$fields[$field] = $this->fieldState(
				entry: $entry,
				audience: $audience,
				status: $status,
				window: $window
			);
		}//end foreach

		return $fields;
	}//end fields()

	/**
	 * The field a declared flag names, when the action's whitelist has it.
	 *
	 * @param mixed              $entry     The declared flag.
	 * @param array<int, string> $whitelist The action's `fields`.
	 *
	 * @return string|null
	 */
	private function whitelistedField(mixed $entry, array $whitelist): string|null {
		$field = null;
		if (is_array($entry) === true) {
			$field = ($entry['field'] ?? null);
		}

		if (is_string($field) === false || $field === '' || in_array($field, $whitelist, true) === false) {
			return null;
		}

		return $field;
	}//end whitelistedField()

	/**
	 * One field flag's state. A flag that does not name this audience is not a
	 * closed field, it is no flag at all, so it reads closed with the window's
	 * own sentence rather than a field-specific one.
	 *
	 * @param array<string, mixed> $entry The declared flag.
	 * @param string $audience The session's audience.
	 * @param string $status The case's current status.
	 * @param array<string, mixed> $window The resolved amendment window.
	 *
	 * @return array<string, mixed>
	 */
	private function fieldState(array $entry, string $audience, string $status, array $window): array {
		$audiences = ($entry['audiences'] ?? null);
		if (is_array($audiences) === false || in_array($audience, $audiences, true) === false) {
			return ['writable' => false, 'reason' => $this->reasonOf(entry: $entry, window: $window)];
		}

		// The window closes everything at once: an open field inside a closed
		// window would let an amendment land after the case type said it may not.
		if (($window['open'] ?? false) !== true) {
			return ['writable' => false, 'reason' => (string)($window['reason'] ?? '')];
		}

		$openStatuses = ($entry['openStatuses'] ?? null);
		if (is_array($openStatuses) === true && in_array($status, $openStatuses, true) === false) {
			return ['writable' => false, 'reason' => $this->reasonOf(entry: $entry, window: $window)];
		}

		return ['writable' => true, 'reason' => ''];
	}//end fieldState()

	/**
	 * The sentence a closed field is shown with: the field's own, else the
	 * window's, else the portal's fallback. Never a blank disabled control.
	 *
	 * @param array<string, mixed> $entry The declared flag.
	 * @param array<string, mixed> $window The resolved amendment window.
	 *
	 * @return string
	 */
	private function reasonOf(array $entry, array $window): string {
		$own = ($entry['closedReason'] ?? null);
		if (is_string($own) === true && $own !== '') {
			return $own;
		}

		$fromWindow = (string)($window['reason'] ?? '');
		if ($fromWindow !== '') {
			return $fromWindow;
		}

		return $this->l10n->t('This answer can no longer be changed.');
	}//end reasonOf()

	/**
	 * Resolve one declared window against the case's status. An absent or
	 * malformed declaration is a closed window.
	 *
	 * @param array<string, mixed> $caseType The case type.
	 * @param string $property The window property to read.
	 * @param string $status The case's current status.
	 *
	 * @return array<string, mixed> `open` and `reason`.
	 */
	private function window(array $caseType, string $property, string $status): array {
		$declared = ($caseType[$property] ?? null);
		if (is_array($declared) === false) {
			return ['open' => false, 'reason' => $this->l10n->t('This case is not open for changes from the portal.')];
		}

		$reason = ($declared['closedReason'] ?? null);
		if (is_string($reason) === false || $reason === '') {
			$reason = $this->l10n->t('This case is not open for changes from the portal.');
		}

		$openStatuses = ($declared['openStatuses'] ?? null);
		if (is_array($openStatuses) === false || in_array($status, $openStatuses, true) === false) {
			return ['open' => false, 'reason' => $reason];
		}

		return ['open' => true, 'reason' => ''];
	}//end window()

	/**
	 * The set a case with no reachable declaration resolves to: nothing
	 * writable, both windows closed, no status label invented.
	 *
	 * @param string $reason The sentence to show.
	 *
	 * @return array<string, mixed>
	 */
	private function closedSet(string $reason): array {
		return [
			'fields' => [],
			'writable' => [],
			'window' => ['open' => false, 'reason' => $reason],
			'documents' => ['open' => false, 'reason' => $reason],
			'status' => ['value' => '', 'label' => '', 'description' => '', 'action' => null, 'next' => null],
		];
	}//end closedSet()
}//end class
