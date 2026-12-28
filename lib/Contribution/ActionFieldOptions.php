<?php

/**
 * The options of action fields that take them from a collection the subject reads.
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @category  Contribution
 * @package   OCA\Portaliq\Contribution
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 * @link      https://conduction.nl
 *
 * @spec openspec/changes/action-field-options-from-collection/specs/portal-contribution-contract/spec.md#requirement-an-action-field-may-take-its-options-from-a-collection-the-subject-reads
 */

declare(strict_types=1);

namespace OCA\Portaliq\Contribution;

use Closure;

/**
 * Fills the served form and checks a submitted body for every action field
 * that declares `optionsFrom`. It reads no rows itself: the caller passes a
 * reader that answers the subject's scoped rows of `(app, collection)`, or
 * null when the subject is not offered that collection. Rows are read once
 * per collection per call.
 *
 * Fail-open to text, fail-closed on submit: a field whose collection is not
 * offered loses `optionsFrom` and stays free text; a submitted value outside
 * the offered options is refused.
 *
 * @spec openspec/changes/action-field-options-from-collection/specs/portal-contribution-contract/spec.md#requirement-an-action-field-may-take-its-options-from-a-collection-the-subject-reads
 */
class ActionFieldOptions {

	/**
	 * Rows read in this call, by `app/collection`; null when not offered.
	 *
	 * @var array<string, array<int|string, mixed>|null>
	 */
	private array $read = [];

	/**
	 * Constructor.
	 *
	 * @param Closure(string, string): (array<int|string, mixed>|null) $rowsOf   The subject's rows of (app, collection).
	 * @param OptionsFromResolver                                        $resolver Turns rows into options.
	 */
	public function __construct(
		private readonly Closure $rowsOf,
		private readonly OptionsFromResolver $resolver=new OptionsFromResolver(),
	) {
	}//end __construct()

	/**
	 * The aggregate with every `optionsFrom` field's options filled in:
	 * `options` for a plain field, `optionsByRow` for a dependent one.
	 *
	 * @param array<string, mixed> $aggregate The subject's aggregate.
	 *
	 * @return array<string, mixed> The aggregate.
	 *
	 * @spec openspec/changes/action-field-options-from-collection/specs/portal-contribution-contract/spec.md#requirement-an-action-field-may-take-its-options-from-a-collection-the-subject-reads
	 */
	public function fill(array $aggregate): array {
		foreach ((array) ($aggregate['contributions'] ?? []) as $index => $contribution) {
			if (is_array(value: $contribution) === true) {
				$aggregate['contributions'][$index] = $this->filledContribution(contribution: $contribution);
			}
		}

		return $aggregate;
	}//end fill()

	/**
	 * One action with its `optionsFrom` fields filled in.
	 *
	 * @param array<string, mixed> $action The action.
	 *
	 * @return array<string, mixed> The action.
	 *
	 * @spec openspec/changes/action-field-options-from-collection/specs/portal-contribution-contract/spec.md#requirement-an-action-field-may-take-its-options-from-a-collection-the-subject-reads
	 */
	public function fillAction(array $action): array {
		foreach ((array) ($action['fieldConfigs'] ?? []) as $field => $config) {
			if ($this->optionsFromOf(config: $config) !== null) {
				$action['fieldConfigs'][$field] = $this->filledField(config: $config);
			}
		}

		return $action;
	}//end fillAction()

	/**
	 * The first submitted field whose value the field does not offer, or
	 * null when every `optionsFrom` field is empty or offered. A field whose
	 * collection is not offered is free text and not checked.
	 *
	 * @param array<string, mixed> $action The authorised action.
	 * @param array<string, mixed> $body   The submitted body.
	 *
	 * @return string|null The refused field.
	 *
	 * @spec openspec/changes/action-field-options-from-collection/specs/portal-contribution-contract/spec.md#requirement-an-action-field-may-take-its-options-from-a-collection-the-subject-reads
	 */
	public function refusedField(array $action, array $body): ?string {
		foreach ($this->submittedFields(action: $action, body: $body) as $field => $optionsFrom) {
			$rows = $this->rows(optionsFrom: $optionsFrom);
			if ($rows === null) {
				continue;
			}

			$source = new OptionSource(optionsFrom: $optionsFrom, rows: $rows, chosen: $this->chosenRow(optionsFrom: $optionsFrom, body: $body));
			if ($this->resolver->offers(source: $source, value: $body[$field]) === false) {
				return (string) $field;
			}
		}

		return null;
	}//end refusedField()

	/**
	 * One contribution with the `optionsFrom` fields of its actions filled in.
	 *
	 * @param array<string, mixed> $contribution The contribution.
	 *
	 * @return array<string, mixed> The contribution.
	 */
	private function filledContribution(array $contribution): array {
		if (is_array(value: ($contribution['actions'] ?? null)) === false) {
			return $contribution;
		}

		foreach ($contribution['actions'] as $actionIndex => $action) {
			if (is_array(value: $action) === true) {
				$contribution['actions'][$actionIndex] = $this->fillAction(action: $action);
			}
		}

		return $contribution;
	}//end filledContribution()

	/**
	 * The `optionsFrom` of the action's fields that the body fills, by field.
	 *
	 * @param array<string, mixed> $action The authorised action.
	 * @param array<string, mixed> $body   The submitted body.
	 *
	 * @return array<int|string, array<string, mixed>> The declarations by field.
	 */
	private function submittedFields(array $action, array $body): array {
		$fields = [];
		foreach ((array) ($action['fieldConfigs'] ?? []) as $field => $config) {
			$optionsFrom = $this->optionsFromOf(config: $config);
			if ($optionsFrom !== null && in_array(needle: ($body[$field] ?? null), haystack: [null, ''], strict: true) === false) {
				$fields[$field] = $optionsFrom;
			}
		}

		return $fields;
	}//end submittedFields()

	/**
	 * A field config's `optionsFrom`, or null when it has none.
	 *
	 * @param mixed $config The field config.
	 *
	 * @return array<string, mixed>|null The declaration.
	 */
	private function optionsFromOf(mixed $config): ?array {
		if (is_array(value: $config) === false || is_array(value: ($config['optionsFrom'] ?? null)) === false) {
			return null;
		}

		return $config['optionsFrom'];
	}//end optionsFromOf()

	/**
	 * One field config with its options, or without `optionsFrom` when the
	 * collection is not offered.
	 *
	 * @param array<string, mixed> $config The field config with `optionsFrom`.
	 *
	 * @return array<string, mixed> The field config.
	 */
	private function filledField(array $config): array {
		$optionsFrom = $config['optionsFrom'];
		$rows        = $this->rows(optionsFrom: $optionsFrom);
		if ($rows === null) {
			unset($config['optionsFrom']);
			return $config;
		}

		$source = new OptionSource(optionsFrom: $optionsFrom, rows: $rows);
		if ($source->listField() !== '') {
			$config['optionsByRow'] = $this->resolver->optionsByRow(source: $source, language: '');
			return $config;
		}

		$config['options'] = $this->resolver->options(source: $source, language: '');
		return $config;
	}//end filledField()

	/**
	 * The row id the `dependsOn` field holds in the body, if any.
	 *
	 * @param array<string, mixed> $optionsFrom The declaration.
	 * @param array<string, mixed> $body        The submitted body.
	 *
	 * @return string|null The chosen row id.
	 */
	private function chosenRow(array $optionsFrom, array $body): ?string {
		$dependsOn = (string) ($optionsFrom['dependsOn'] ?? '');
		if ($dependsOn === '' || is_scalar(value: ($body[$dependsOn] ?? null)) === false) {
			return null;
		}

		return (string) $body[$dependsOn];
	}//end chosenRow()

	/**
	 * The subject's rows of the declared collection, read once.
	 *
	 * @param array<string, mixed> $optionsFrom The declaration.
	 *
	 * @return array<int|string, mixed>|null The rows, or null when not offered.
	 */
	private function rows(array $optionsFrom): ?array {
		$app        = (string) ($optionsFrom['app'] ?? '');
		$collection = (string) ($optionsFrom['collection'] ?? '');
		$key        = $app.'/'.$collection;
		if (array_key_exists(key: $key, array: $this->read) === false) {
			$this->read[$key] = ($this->rowsOf)($app, $collection);
		}

		return $this->read[$key];
	}//end rows()
}//end class
