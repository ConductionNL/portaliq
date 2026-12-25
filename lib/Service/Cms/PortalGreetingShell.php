<?php

/**
 * The greeting, account label and details intro fields of a portal's shell.
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @category Service
 * @package  OCA\Portaliq\Service\Cms
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * @link https://conduction.nl
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-word-a-line-under-the-greeting-req-gl-002
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Cms;

/**
 * The words a portal sets around the overview's greeting and the sign-in button.
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-word-a-line-under-the-greeting-req-gl-002
 */
class PortalGreetingShell {

	/**
	 * The greeting's, account label's and details intro's fields.
	 *
	 * @param array<string, mixed> $portal The portal record.
	 *
	 * @return array<string, mixed> `accountLabel(s)`, `greetingLine(s)`, `detailsIntro(s)` and the greeting's styling flags.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-word-a-line-under-the-greeting-req-gl-002
	 */
	public function project(array $portal): array {
		return [
			'accountLabel'            => self::text(value: ($portal['accountLabel'] ?? '')),
			// That label in the site's other languages (board kvk/PtStart: "Inloggen", "Log in").
			'accountLabels'           => $this->lines(lines: ($portal['accountLabels'] ?? null)),
			// The line under the overview's greeting, with the company's claims as {placeholders}
			// (greeting-line-names-the-account); the site fills it from the session.
			'greetingLine'            => mb_substr(self::text(value: ($portal['greetingLine'] ?? '')), 0, 300),
			// That line in the site's other languages (greeting-line-in-the-page-language).
			'greetingLines'           => $this->lines(lines: ($portal['greetingLines'] ?? null)),
			// The sentence under the heading of My details, per language (board zuidwaard/PtAccount).
			'detailsIntro'            => mb_substr(self::text(value: ($portal['detailsIntro'] ?? '')), 0, 300),
			'detailsIntros'           => $this->lines(lines: ($portal['detailsIntros'] ?? null)),
			// How the greeting and its date are written (greeting-punctuation-and-date-case, board kvk/PtHome).
			'greetingComma'           => (($portal['greetingComma'] ?? true) !== false),
			'greetingDateCapitalised' => (($portal['greetingDateCapitalised'] ?? true) !== false),
			// Greet by the session's salutation and name the previous sign-in over it
			// (board rijkshuisstijl/PtOverview: 'Laatst ingelogd op ...', 'Welkom, mevrouw Van Dam').
			'greetingSalutation'      => (($portal['greetingSalutation'] ?? false) === true),
			'greetingDateLine'        => self::dateLine(portal: $portal),
			// The line's values in bold and the organisation button under it
			// (greeting-intro-and-organisation-chooser, board kvk/PtHome).
			'greetingLineStrong'      => self::placeholderNames(names: ($portal['greetingLineStrong'] ?? null)),
		];
	}//end project()

	/**
	 * The greeting line per language: keys are language tags (`en`, `en-GB`),
	 * values the line with its braces, at most 300 characters; anything else
	 * is left out.
	 *
	 * @param mixed $lines The portal's `greetingLines`.
	 *
	 * @return array<string, string>
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-the-greeting-line-and-the-menu-card-follow-the-page-language-req-gl-003
	 */
	public function lines(mixed $lines): array {
		if (is_array($lines) === false) {
			return [];
		}

		$out = [];
		foreach ($lines as $locale => $line) {
			$text = mb_substr(self::text(value: $line), 0, 300);
			if (self::isLanguageTag(locale: $locale) === true && $text !== '') {
				$out[$locale] = $text;
			}
		}

		return $out;
	}//end lines()

	/**
	 * Whether a key is a language tag such as `nl` or `en-GB`.
	 *
	 * @param mixed $locale The key.
	 *
	 * @return bool True for a tag.
	 */
	private static function isLanguageTag(mixed $locale): bool {
		return is_string($locale) === true && preg_match('/^[a-z]{2}(-[A-Za-z]{2})?$/', $locale) === 1;
	}//end isLanguageTag()

	/**
	 * The placeholder names a portal sets in bold in the greeting line: names
	 * as the line's braces take them, each once, at most ten.
	 *
	 * @param mixed $names The portal's `greetingLineStrong`.
	 *
	 * @return array<int, string>
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-set-values-in-the-greeting-line-in-bold
	 */
	private static function placeholderNames(mixed $names): array {
		if (is_array($names) === false) {
			return [];
		}

		$out = [];
		foreach ($names as $name) {
			if (is_string($name) === true && preg_match('/^[A-Za-z][A-Za-z0-9_]*$/', $name) === 1 && in_array($name, $out, true) === false) {
				$out[] = $name;
			}
		}

		return array_slice($out, 0, 10);
	}//end placeholderNames()

	/**
	 * Which line the greeting's date shows: the previous sign-in, or today.
	 *
	 * @param array<string, mixed> $portal The portal record.
	 *
	 * @return string `lastLogin` or `today`.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-word-a-line-under-the-greeting-req-gl-002
	 */
	private static function dateLine(array $portal): string {
		return match ($portal['greetingDateLine'] ?? '') {
			'lastLogin' => 'lastLogin',
			default     => 'today',
		};
	}//end dateLine()

	/**
	 * A scalar as trimmed text, anything else as ''.
	 *
	 * @param mixed $value The value.
	 *
	 * @return string
	 */
	private static function text(mixed $value): string {
		if (is_scalar($value) === false) {
			return '';
		}

		return trim((string)$value);
	}//end text()
}//end class
