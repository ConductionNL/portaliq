<?php

/**
 * Portaliq Portal Record Head Badges
 *
 * The chips over the title of an open record (board conduction/PtTicket:
 * "In behandeling", "P2", "Pipelinq"): the record fields the head reads
 * (`badgeFields`, after `badgeField`), and the words the portal gives their
 * values (`badgeLabels`: per field, per value a label, or a label per
 * language). A value without a word is shown as it is. Also the fields
 * the head's lines write as a moment (`moments`: "9 december, 11:20"), a
 * list of names like `badgeFields`. Held to a fixed shape here.
 *
 * @category Service
 * @package  OCA\Portaliq\Service\Cms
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
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-record-head-may-show-several-chips-over-the-title
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Cms;

/**
 * Holds a record head's badge fields and their value words to a fixed shape.
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-record-head-may-show-several-chips-over-the-title
 */
class PortalRecordHeadBadges {

	/**
	 * At most this many badge fields besides `badgeField`.
	 */
	public const MAX_FIELDS = 4;

	/**
	 * At most this many worded values per field.
	 */
	public const MAX_VALUES = 20;

	/**
	 * The longest value or label kept.
	 */
	private const TEXT_LENGTH = 80;

	/**
	 * The badge fields and their words of one head, each when set.
	 *
	 * @param array<string, mixed> $head The head as the portal wrote it.
	 *
	 * @return array<string, mixed> `badgeFields`, `badgeLabels` and `moments`, each when it holds something.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-record-head-may-show-several-chips-over-the-title
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-record-head-may-write-a-field-as-a-moment
	 */
	public function project(array $head): array {
		$out    = [];
		$fields = $this->fields(fields: ($head['badgeFields'] ?? null));
		if ($fields !== []) {
			$out['badgeFields'] = $fields;
		}

		$labels = $this->labels(labels: ($head['badgeLabels'] ?? null));
		if ($labels !== []) {
			$out['badgeLabels'] = $labels;
		}

		$moments = $this->fields(fields: ($head['moments'] ?? null));
		if ($moments !== []) {
			$out['moments'] = $moments;
		}

		return $out;
	}//end project()

	/**
	 * The well-formed field names of a list, without repeats, at most MAX_FIELDS.
	 *
	 * @param mixed $fields The fields as written.
	 *
	 * @return array<int, string> The fields.
	 */
	private function fields(mixed $fields): array {
		if (is_array($fields) === false || array_is_list($fields) === false) {
			return [];
		}

		$out = [];
		foreach ($fields as $field) {
			if (is_string($field) === true && $this->isName(name: $field) === true && in_array($field, $out, true) === false) {
				$out[] = $field;
			}
		}

		return array_slice($out, 0, self::MAX_FIELDS);
	}//end fields()

	/**
	 * The words per field and value: `{field: {value: label|{lang: label}}}`.
	 *
	 * @param mixed $labels The labels as written.
	 *
	 * @return array<string, array<string, mixed>> The labels.
	 */
	private function labels(mixed $labels): array {
		if (is_array($labels) === false) {
			return [];
		}

		$out = [];
		foreach ($labels as $field => $values) {
			$worded = $this->wordedField(field: $field, values: $values);
			if ($worded !== []) {
				$out[$field] = $worded;
			}

			if (count($out) === (self::MAX_FIELDS + 1)) {
				break;
			}
		}

		return $out;
	}//end labels()

	/**
	 * The worded values of one label entry; empty when its field name or values are not well formed.
	 *
	 * @param mixed $field  The field as written.
	 * @param mixed $values The values as written.
	 *
	 * @return array<string, mixed> The worded values.
	 */
	private function wordedField(mixed $field, mixed $values): array {
		if (is_string($field) === false || is_array($values) === false || $this->isName(name: $field) === false) {
			return [];
		}

		return $this->values(values: $values);
	}//end wordedField()

	/**
	 * The worded values of one field, at most MAX_VALUES.
	 *
	 * @param array<mixed> $values The values as written.
	 *
	 * @return array<string, mixed> Per value its label, or its labels per language.
	 */
	private function values(array $values): array {
		return PortalTextWords::capped(
			values: $values,
			max: self::MAX_VALUES,
			entry: fn (mixed $value, mixed $label): ?array => $this->badgeEntry(value: $value, label: $label)
		);
	}//end values()

	/**
	 * One value's key and worded label, or null when it has no key or no label.
	 *
	 * @param mixed $value The value as written.
	 * @param mixed $label The label as written.
	 *
	 * @return array{key: string, word: string|array<string, string>}|null
	 */
	private function badgeEntry(mixed $value, mixed $label): ?array {
		$key  = $this->text(value: $value);
		$word = $this->word(label: $label);
		if ($key === '' || $word === null) {
			return null;
		}

		return ['key' => $key, 'word' => $word];
	}//end badgeEntry()

	/**
	 * One label: a text, or texts per language tag; null when nothing is left.
	 *
	 * @param mixed $label The label as written.
	 *
	 * @return string|array<string, string>|null The label.
	 */
	private function word(mixed $label): string|array|null {
		if (is_array($label) === false) {
			$text = $this->text(value: $label);
			if ($text === '') {
				return null;
			}

			return $text;
		}

		$out = $this->languageTexts(label: $label);
		if ($out === []) {
			return null;
		}

		return $out;
	}//end word()

	/**
	 * The texts of a label per language tag, keeping the well formed tags and the non-empty texts.
	 *
	 * @param array<mixed> $label The label per language as written.
	 *
	 * @return array<string, string> The texts by language tag.
	 */
	private function languageTexts(array $label): array {
		return PortalTextWords::byLanguage(texts: $label, clean: fn (mixed $text): string => $this->text(value: $text));
	}//end languageTexts()

	/**
	 * Whether a name is a field name.
	 *
	 * @param string $name The name.
	 *
	 * @return bool True for a name.
	 */
	private function isName(string $name): bool {
		return preg_match('/^[A-Za-z_][A-Za-z0-9_-]{0,79}$/', $name) === 1;
	}//end isName()

	/**
	 * A scalar as trimmed text of at most TEXT_LENGTH characters, else ''.
	 *
	 * @param mixed $value The value.
	 *
	 * @return string The text.
	 */
	private function text(mixed $value): string {
		return PortalTextWords::cut(value: $value, max: self::TEXT_LENGTH);
	}//end text()
}//end class
