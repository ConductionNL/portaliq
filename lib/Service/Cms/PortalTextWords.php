<?php

/**
 * Portaliq PortalTextWords
 *
 * The two text steps the portal's worded values share: a scalar cut to text,
 * and texts per language tag.
 *
 * SPDX-License-Identifier: EUPL-1.2
 * SPDX-FileCopyrightText: 2027 Conduction B.V.
 *
 * @category  Service
 * @package   OCA\Portaliq
 * @author    Conduction <info@conduction.nl>
 * @copyright 2027 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 * @link      https://portaliq.conduction.nl
 *
 * @spec openspec/changes/detail-field-words/specs/portal-contribution-contract/spec.md#requirement-a-detail-block-may-word-and-render-its-own-fields
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Cms;

/**
 * Normalises the text a portal wrote for a badge, a state or a field value.
 *
 * @spec openspec/changes/detail-field-words/specs/portal-contribution-contract/spec.md#requirement-a-detail-block-may-word-and-render-its-own-fields
 */
final class PortalTextWords {

	/**
	 * A scalar as trimmed text cut to a length; '' for anything else.
	 *
	 * @param mixed $value The value.
	 * @param int   $max   The longest text kept.
	 *
	 * @return string The text.
	 *
	 * @spec openspec/changes/detail-field-words/specs/portal-contribution-contract/spec.md#requirement-a-detail-block-may-word-and-render-its-own-fields
	 */
	public static function cut(mixed $value, int $max): string {
		if (is_scalar($value) === false || is_bool($value) === true) {
			return '';
		}

		return mb_substr(trim((string)$value), 0, $max);
	}//end cut()

	/**
	 * The texts per language tag ('en', 'en-GB'), keeping the well formed tags and the usable texts.
	 *
	 * @param array<mixed>           $texts The texts as written.
	 * @param callable(mixed):string $clean Turns one written text into usable text, '' for none.
	 *
	 * @return array<string, string> The texts by language tag.
	 *
	 * @spec openspec/changes/detail-field-words/specs/portal-contribution-contract/spec.md#requirement-a-detail-block-may-word-and-render-its-own-fields
	 */
	public static function byLanguage(array $texts, callable $clean): array {
		$out = [];
		foreach ($texts as $locale => $text) {
			$text = $clean($text);
			if (is_string($locale) === true && preg_match('/^[a-z]{2}(-[A-Za-z]{2})?$/', $locale) === 1 && $text !== '') {
				$out[$locale] = $text;
			}
		}

		return $out;
	}//end byLanguage()

	/**
	 * The first entries of a list of written values, as key and words, at most a maximum.
	 *
	 * @param array<mixed>                                                 $values The values as written, by value.
	 * @param int                                                          $max    The most entries kept.
	 * @param callable(mixed, mixed):(array{key: string, word: mixed}|null) $entry  One value's key and words, null to skip it.
	 *
	 * @return array<string, mixed> The words by key.
	 *
	 * @spec openspec/changes/detail-field-words/specs/portal-contribution-contract/spec.md#requirement-a-detail-block-may-word-and-render-its-own-fields
	 */
	public static function capped(array $values, int $max, callable $entry): array {
		$out = [];
		foreach ($values as $value => $stored) {
			$found = $entry($value, $stored);
			if ($found === null) {
				continue;
			}

			$out[$found['key']] = $found['word'];

			if (count($out) === $max) {
				break;
			}
		}

		return $out;
	}//end capped()
}//end class
