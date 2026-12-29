<?php

/**
 * Portaliq Action Form Shape (site-multi-step-forms)
 *
 * The shape of the form an action draws, in one collaborator: which of its
 * fields the resident must fill in (RequiredFieldsNormaliser), how a field
 * asks its question (FieldWidgetNormaliser) and the steps the form runs in
 * with its draft and confirmation (FormStepsNormaliser).
 *
 * The three are one concern and they now arrive through one door, so
 * ActionConfigNormaliser keeps its dependencies countable: it had thirteen
 * and phpmd's CouplingBetweenObjects threshold is twelve.
 *
 * @category Contribution
 * @package  OCA\Portaliq\Contribution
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
 * @spec openspec/changes/archive/2026-11-29-site-multi-step-forms/specs/portal-contribution-contract/spec.md#requirement-a-create-or-endpoint-action-may-run-in-steps-with-a-review-a-draft-and-a-confirmation-req-smf-020
 */

declare(strict_types=1);

namespace OCA\Portaliq\Contribution;

use OCA\Portaliq\Service\Intake\VisibleWhenLocal;

/**
 * The form-shape pass of an action: required fields, field widgets, steps.
 *
 * @spec openspec/changes/archive/2026-11-29-site-multi-step-forms/specs/portal-contribution-contract/spec.md#requirement-a-create-or-endpoint-action-may-run-in-steps-with-a-review-a-draft-and-a-confirmation-req-smf-020
 */
class ActionFormShape {
	/**
	 * The input hints an action may declare on a field itself.
	 */
	private const FIELD_INPUTS = ['date', 'datetime', 'number', 'email'];

	/**
	 * Keep a field's `visibleWhen` when it is a local condition over the other
	 * answers, so a form shows the field only once that condition holds (a
	 * request type's own fields). A condition that asks a server, the clock or
	 * the installed apps is dropped and the field always shows.
	 *
	 * @param array<string, mixed> $entry  The entry built so far.
	 * @param array<string, mixed> $config The declared field config.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/changes/action-field-visible-when/specs/portal-contribution-contract/spec.md#requirement-an-action-field-may-show-only-when-another-answer-holds
	 */
	public function visibleWhen(array $entry, array $config): array {
		$condition = ($config['visibleWhen'] ?? null);
		if (is_array($condition) === false || $condition === []) {
			return $entry;
		}

		if ((new VisibleWhenLocal())->isDecidable(condition: $condition) === false) {
			return $entry;
		}

		$entry['visibleWhen'] = $condition;
		return $entry;
	}//end visibleWhen()

	/**
	 * Keep a field's `optionsFrom` when it is well formed: its options are a
	 * collection the subject reads (action-field-options-from-collection).
	 *
	 * @param array<string, mixed> $entry  The entry built so far.
	 * @param array<string, mixed> $config The declared field config.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/changes/action-field-options-from-collection/specs/portal-contribution-contract/spec.md#requirement-an-action-field-may-take-its-options-from-a-collection-the-subject-reads
	 */
	public function optionsFrom(array $entry, array $config): array {
		return (new OptionsFromDeclaration())->apply(entry: $entry, config: $config);
	}//end optionsFrom()

	/**
	 * Keep what a field takes from elsewhere: when it shows (`visibleWhen`)
	 * and where its options come from (`optionsFrom`).
	 *
	 * @param array<string, mixed> $entry  The entry built so far.
	 * @param array<string, mixed> $config The declared field config.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/changes/action-field-options-from-collection/specs/portal-contribution-contract/spec.md#requirement-an-action-field-may-take-its-options-from-a-collection-the-subject-reads
	 */
	public function dependsOnOthers(array $entry, array $config): array {
		$entry = $this->labelWhen(entry: $this->visibleWhen(entry: $entry, config: $config), config: $config);
		return $this->optionsFrom(entry: $entry, config: $config);
	}//end dependsOnOthers()

	/**
	 * Keep a field's `labelWhen`: labels that replace its own while another
	 * answer holds, first match first (a request type's own words).
	 *
	 * @param array<string, mixed> $entry  The entry built so far.
	 * @param array<string, mixed> $config The declared field config.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/changes/action-field-label-when/specs/portal-contribution-contract/spec.md#requirement-an-action-field-may-take-another-label-while-another-answer-holds
	 */
	private function labelWhen(array $entry, array $config): array {
		$kept = array_values(array_filter(array_map(
			fn (mixed $variant): ?array => $this->keptLabelVariant(variant: $variant),
			(array) ($config['labelWhen'] ?? [])
		)));
		if ($kept !== []) {
			$entry['labelWhen'] = $kept;
		}

		return $entry;
	}//end labelWhen()

	/**
	 * One `labelWhen` entry as kept: a non-empty label and a well-formed
	 * condition, or null.
	 *
	 * @param mixed $variant The declared entry.
	 *
	 * @return array{when: array<string, mixed>, label: string}|null
	 *
	 * @spec openspec/changes/action-field-label-when/specs/portal-contribution-contract/spec.md#requirement-an-action-field-may-take-another-label-while-another-answer-holds
	 */
	private function keptLabelVariant(mixed $variant): ?array {
		if (is_array($variant) === false || $this->isLabelCondition(condition: ($variant['when'] ?? null)) === false) {
			return null;
		}

		$label = $this->nonEmptyText(value: ($variant['label'] ?? null));
		if ($label === null) {
			return null;
		}

		return ['when' => $variant['when'], 'label' => $label];
	}//end keptLabelVariant()

	/**
	 * A string trimmed, or null when it is not a string or is blank.
	 *
	 * @param mixed $value The declared value.
	 *
	 * @return string|null
	 *
	 * @spec openspec/changes/action-field-label-when/specs/portal-contribution-contract/spec.md#requirement-an-action-field-may-take-another-label-while-another-answer-holds
	 */
	private function nonEmptyText(mixed $value): ?string {
		if (is_string($value) === false || trim($value) === '') {
			return null;
		}

		return trim($value);
	}//end nonEmptyText()

	/**
	 * Whether a label condition names a field and is `eq` with a string
	 * value or `in` with a list of strings.
	 *
	 * @param mixed $condition The declared condition.
	 *
	 * @return bool
	 *
	 * @spec openspec/changes/action-field-label-when/specs/portal-contribution-contract/spec.md#requirement-an-action-field-may-take-another-label-while-another-answer-holds
	 */
	private function isLabelCondition(mixed $condition): bool {
		if (is_array($condition) === false || in_array(($condition['field'] ?? null), [null, ''], true) === true) {
			return false;
		}

		return is_string($condition['field']) === true && $this->labelValueFits(op: ($condition['op'] ?? null), value: ($condition['value'] ?? null));
	}//end isLabelCondition()

	/**
	 * Whether a condition's value fits its op: a string for `eq`, a non-empty
	 * list of strings for `in`.
	 *
	 * @param mixed $op    The declared op.
	 * @param mixed $value The declared value.
	 *
	 * @return bool
	 *
	 * @spec openspec/changes/action-field-label-when/specs/portal-contribution-contract/spec.md#requirement-an-action-field-may-take-another-label-while-another-answer-holds
	 */
	private function labelValueFits(mixed $op, mixed $value): bool {
		return match ($op) {
			'eq' => is_string($value),
			'in' => is_array($value) === true && $value !== [] && array_filter($value, 'is_string') === $value,
			default => false,
		};
	}//end labelValueFits()

	/**
	 * The widget hint and the profile prefill source on ONE field config,
	 * copied from what the app declared.
	 *
	 * @param array<string, mixed> $entry The sanitised field config so far.
	 * @param array<string, mixed> $config The declared field config.
	 *
	 * @return array<string, mixed> The entry.
	 *
	 * @spec openspec/changes/archive/2026-11-29-site-multi-step-forms/specs/site-forms/spec.md#requirement-an-action-field-may-ask-for-choice-cards-or-named-days-req-smf-005
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-an-action-field-may-start-from-the-signed-in-residents-name-or-e-mail-address
	 */
	public function fieldWidget(array $entry, array $config): array {
		$entry = (new ProfilePrefillKey())->apply(entry: $entry, source: $config);

		return (new FieldWidgetNormaliser())->apply(entry: $entry, source: $config);
	}//end fieldWidget()

	/**
	 * The input hint ONE field config declares itself, kept when it is one the
	 * site knows. A create action gets its hint from the schema's format
	 * (SchemaInputHintNormaliser), which runs later and wins; an endpoint
	 * action writes no schema here, so its own declaration is the only place
	 * a date field can say it is a date.
	 *
	 * @param array<string, mixed> $entry  The sanitised field config so far.
	 * @param array<string, mixed> $config The declared field config.
	 *
	 * @return array<string, mixed> The entry.
	 *
	 * @spec openspec/specs/site-forms/spec.md#requirement-an-endpoint-action-may-declare-a-fields-input-req-eaf-001
	 */
	public function declaredInput(array $entry, array $config): array {
		if (in_array(($config['input'] ?? null), self::FIELD_INPUTS, true) === true) {
			$entry['input'] = $config['input'];
		}

		return $entry;
	}//end declaredInput()

	/**
	 * Mark the fields the resident must fill in: the action's own
	 * `requiredFields`, plus the schema's required fields on a create.
	 *
	 * @param array<string, mixed> $action The action, after its field configs.
	 * @param array<int, string> $whitelist The action's `fields`.
	 * @param array<int, string> $mandatory The schema's `required` set.
	 *
	 * @return array<string, mixed> The action.
	 *
	 * @spec openspec/changes/archive/2026-11-29-site-multi-step-forms/specs/portal-contribution-contract/spec.md#requirement-an-action-may-name-its-required-fields-req-smf-023
	 */
	public function requiredFields(array $action, array $whitelist, array $mandatory): array {
		return (new RequiredFieldsNormaliser())->apply(action: $action, whitelist: $whitelist, mandatory: $mandatory);
	}//end requiredFields()

	/**
	 * Drop a widget hint that does not fit its field, now that the options
	 * and the input hints are known.
	 *
	 * @param array<string, mixed> $action The action.
	 *
	 * @return array<string, mixed> The action.
	 *
	 * @spec openspec/changes/archive/2026-11-29-site-multi-step-forms/specs/site-forms/spec.md#requirement-an-action-field-may-ask-for-choice-cards-or-named-days-req-smf-005
	 */
	public function fitWidgets(array $action): array {
		return (new FieldWidgetNormaliser())->reconcile(action: $action);
	}//end fitWidgets()

	/**
	 * Keep the steps, the draft and the confirmation of a create action or of
	 * an endpoint action with `fields`.
	 *
	 * @param array<string, mixed> $action The action.
	 * @param array<int, string> $whitelist The action's `fields`.
	 *
	 * @return array<string, mixed> The action.
	 *
	 * @spec openspec/changes/archive/2026-11-29-site-multi-step-forms/specs/portal-contribution-contract/spec.md#requirement-a-create-or-endpoint-action-may-run-in-steps-with-a-review-a-draft-and-a-confirmation-req-smf-020
	 */
	public function flow(array $action, array $whitelist): array {
		// What a create does after it wrote its record (create-action-follow-up).
		$action = (new CreateFollowUpKeys())->normalise(action: $action);

		return (new FormStepsNormaliser())->applyToAction(action: $action, whitelist: $whitelist);
	}//end flow()

	/**
	 * Normalise the confirmation-mail keys and the row-action inputs of an
	 * action.
	 *
	 * @param array<string, mixed> $action The action.
	 * @param array<int, string> $whitelist The action's `fields`.
	 *
	 * @return array<string, mixed> The action.
	 *
	 * @spec openspec/changes/archive/2026-11-29-site-multi-step-forms/specs/portal-contribution-contract/spec.md#requirement-a-create-or-endpoint-action-may-run-in-steps-with-a-review-a-draft-and-a-confirmation-req-smf-020
	 */
	public function mailAndRowInputs(array $action, array $whitelist): array {
		$action = (new ConfirmationMailKeys())->normalise(action: $action, whitelist: $whitelist);

		return (new RowActionInputs())->normaliseAction(action: $action);
	}//end mailAndRowInputs()

	/**
	 * Normalise the life-domain keys of an action.
	 *
	 * @param array<string, mixed> $action The action.
	 *
	 * @return array<string, mixed> The action.
	 *
	 * @spec openspec/changes/archive/2026-11-29-site-multi-step-forms/specs/portal-contribution-contract/spec.md#requirement-a-create-or-endpoint-action-may-run-in-steps-with-a-review-a-draft-and-a-confirmation-req-smf-020
	 */
	public function themeTags(array $action): array {
		return (new ThemeTagKeys())->action(action: $action);
	}//end themeTags()
}//end class
