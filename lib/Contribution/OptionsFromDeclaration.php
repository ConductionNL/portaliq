<?php

/**
 * Portaliq Options From Declaration (action-field-options-from-collection)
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
 * @spec openspec/changes/action-field-options-from-collection/specs/portal-contribution-contract/spec.md#requirement-an-action-field-may-take-its-options-from-a-collection-the-subject-reads
 */

declare(strict_types=1);

namespace OCA\Portaliq\Contribution;

/**
 * Keeps a field config's `optionsFrom` when it is well formed: an app, a
 * collection and the row fields its options take their value and label
 * from; optionally a list field on the row a `dependsOn` field has chosen,
 * and extra options after the rows. A malformed declaration is dropped and
 * the field stays as it was declared without it.
 *
 * @spec openspec/changes/action-field-options-from-collection/specs/portal-contribution-contract/spec.md#requirement-an-action-field-may-take-its-options-from-a-collection-the-subject-reads
 */
class OptionsFromDeclaration {
	/**
	 * The text keys every declaration names.
	 */
	private const NAMES = ['app', 'collection', 'value', 'label'];

	/**
	 * The text keys of a list on the chosen row; both or neither.
	 */
	private const LIST_NAMES = ['list', 'dependsOn'];

	/**
	 * The entry with the sanitised `optionsFrom` of the declared config, if any.
	 *
	 * @param array<string, mixed> $entry  The sanitised field config so far.
	 * @param array<string, mixed> $config The declared field config.
	 *
	 * @return array<string, mixed> The entry.
	 *
	 * @spec openspec/changes/action-field-options-from-collection/specs/portal-contribution-contract/spec.md#requirement-an-action-field-may-take-its-options-from-a-collection-the-subject-reads
	 */
	public function apply(array $entry, array $config): array {
		$declared = ($config['optionsFrom'] ?? null);
		if (is_array($declared) === false) {
			return $entry;
		}

		$source = $this->texts(declared: $declared, keys: self::NAMES);
		$list   = $this->texts(declared: $declared, keys: self::LIST_NAMES);
		if ($source === null || ($list === null && $this->namesAny(declared: $declared) === true)) {
			return $entry;
		}

		$extra = $this->extras(declared: ($declared['extra'] ?? null));
		if ($extra === null) {
			return $entry;
		}

		$kept = $source + ($list ?? []);
		if ($extra !== []) {
			$kept['extra'] = $extra;
		}

		$entry['optionsFrom'] = $kept;
		return $entry;
	}//end apply()

	/**
	 * The named keys as trimmed non-empty text, or null when one is missing.
	 *
	 * @param array<string, mixed> $declared The declaration.
	 * @param array<int, string>   $keys     The keys.
	 *
	 * @return array<string, string>|null The texts.
	 */
	private function texts(array $declared, array $keys): ?array {
		$texts = [];
		foreach ($keys as $key) {
			$value = ($declared[$key] ?? null);
			if (is_string($value) === false || trim($value) === '') {
				return null;
			}

			$texts[$key] = trim($value);
		}

		return $texts;
	}//end texts()

	/**
	 * Whether the declaration names a list or a field it depends on.
	 *
	 * @param array<string, mixed> $declared The declaration.
	 *
	 * @return bool True when either key is present.
	 */
	private function namesAny(array $declared): bool {
		return array_key_exists('list', $declared) === true || array_key_exists('dependsOn', $declared) === true;
	}//end namesAny()

	/**
	 * The extra options, each `{value, label, labels?}`; null when malformed.
	 *
	 * @param mixed $declared The declared `extra`.
	 *
	 * @return array<int, array<string, mixed>>|null The options.
	 */
	private function extras(mixed $declared): ?array {
		if ($declared === null) {
			return [];
		}

		if (is_array($declared) === false || array_is_list($declared) === false) {
			return null;
		}

		$extras = [];
		foreach ($declared as $option) {
			if (is_array($option) === false) {
				return null;
			}

			$texts = $this->texts(declared: $option, keys: ['value', 'label']);
			if ($texts === null) {
				return null;
			}

			$labels = $this->labels(declared: ($option['labels'] ?? null));
			if ($labels !== []) {
				$texts['labels'] = $labels;
			}

			$extras[] = $texts;
		}

		return $extras;
	}//end extras()

	/**
	 * An option's label per language: text values only.
	 *
	 * @param mixed $declared The declared `labels`.
	 *
	 * @return array<string, string> The labels.
	 */
	private function labels(mixed $declared): array {
		if (is_array($declared) === false) {
			return [];
		}

		$labels = [];
		foreach ($declared as $language => $label) {
			if (is_string($language) === true && is_string($label) === true && trim($label) !== '') {
				$labels[$language] = trim($label);
			}
		}

		return $labels;
	}//end labels()
}//end class
