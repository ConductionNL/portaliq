<?php

/**
 * The public projection of a portal's support hours and outage line.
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
 * @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md#requirement-the-client-knows-when-support-answers-and-how-to-report-an-outage-req-csp-005
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Cms;

/**
 * Projects the portal's authored support hours and outage line onto named
 * keys. Nothing is invented: a portal that configures neither serves null.
 *
 * @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md#requirement-the-client-knows-when-support-answers-and-how-to-report-an-outage-req-csp-005
 */
class PortalSupport {

	/**
	 * The support block, or null when the portal names neither part.
	 *
	 * @param mixed $support The authored `support`: `{hours, outage: {text, href?}, translations?}`.
	 *
	 * @return array{hours: string, outage: array{text: string, href: string}|null, translations?: array<string, array<string, mixed>>}|null The block.
	 *
	 * @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md#requirement-the-client-knows-when-support-answers-and-how-to-report-an-outage-req-csp-005
	 */
	public function project(mixed $support): ?array {
		if (is_array($support) === false) {
			return null;
		}

		$hours  = $this->text(value: ($support['hours'] ?? ''));
		$outage = $this->outage(outage: ($support['outage'] ?? null));
		if ($hours === '' && $outage === null) {
			return null;
		}

		return $this->withTranslations(
			block: ['hours' => $hours, 'outage' => $outage],
			translations: ($support['translations'] ?? null)
		);
	}//end project()

	/**
	 * The block with the words of each other language under `translations`,
	 * only when at least one language names words.
	 *
	 * @param array<string, mixed> $block        The projected block.
	 * @param mixed                $translations The authored `translations`.
	 *
	 * @return array<string, mixed> The block.
	 *
	 * @spec openspec/changes/own-widgets-keep-heading-when-empty/specs/client-support-contract/spec.md#requirement-the-support-line-may-speak-each-language-of-the-site
	 */
	private function withTranslations(array $block, mixed $translations): array {
		$words = [];
		if (is_array($translations) === true) {
			foreach ($translations as $locale => $given) {
				$one = $this->languageWords(locale: $locale, given: $given);
				if ($one !== []) {
					$words[$locale] = $one;
				}
			}
		}

		if ($words !== []) {
			$block['translations'] = $words;
		}

		return $block;
	}//end withTranslations()

	/**
	 * The words of one other language, projected as the block itself: hours
	 * and the outage line, only the parts it names. Empty for a key that is
	 * not a language or a language without words.
	 *
	 * @param int|string $locale The language code.
	 * @param mixed      $given  The authored words of that language.
	 *
	 * @return array{hours?: string, outage?: array{text: string, href?: string}} The words.
	 */
	private function languageWords(int|string $locale, mixed $given): array {
		if ($this->isLanguage(locale: $locale) === false || is_array($given) === false) {
			return [];
		}

		$words = [
			'hours'  => $this->text(value: ($given['hours'] ?? '')),
			'outage' => $this->languageOutage(outage: ($given['outage'] ?? null)),
		];

		return array_filter($words, static fn ($part): bool => $part !== '' && $part !== null);
	}//end languageWords()

	/**
	 * Whether a `translations` key is a language code, such as en or en-GB.
	 *
	 * @param int|string $locale The key.
	 *
	 * @return bool True for a language code.
	 */
	private function isLanguage(int|string $locale): bool {
		return is_string($locale) === true && preg_match('/^[a-z]{2}(-[A-Z]{2})?$/', $locale) === 1;
	}//end isLanguage()

	/**
	 * The outage line of another language. Without its own destination it
	 * leaves `href` out, so the site's own stays (supportInLanguage merges it).
	 *
	 * @param mixed $outage The authored line of that language.
	 *
	 * @return array{text: string, href?: string}|null The line, null without words.
	 */
	private function languageOutage(mixed $outage): ?array {
		$line = $this->outage(outage: $outage);
		if ($line !== null && $line['href'] === '') {
			unset($line['href']);
		}

		return $line;
	}//end languageOutage()

	/**
	 * The outage line: its words, and a destination only when a visitor can follow it.
	 *
	 * @param mixed $outage The authored line.
	 *
	 * @return array{text: string, href: string}|null The line, null without words.
	 */
	private function outage(mixed $outage): ?array {
		$line = [];
		if (is_array($outage) === true) {
			$line = $outage;
		}

		$text = $this->text(value: ($line['text'] ?? ''));
		if ($text === '') {
			return null;
		}

		return [
			'text' => $text,
			'href' => $this->followable(href: $this->text(value: ($line['href'] ?? ''))),
		];
	}//end outage()

	/**
	 * The destination when a visitor can follow it, else an empty string.
	 *
	 * @param string $href The authored destination.
	 *
	 * @return string The destination.
	 */
	private function followable(string $href): string {
		if (preg_match('#^(tel:|mailto:|https://|/)#', $href) === 1) {
			return $href;
		}

		return '';
	}//end followable()

	/**
	 * A trimmed scalar, else an empty string.
	 *
	 * @param mixed $value The value.
	 *
	 * @return string The text.
	 */
	private function text(mixed $value): string {
		if (is_scalar($value) === true) {
			return trim((string)$value);
		}

		return '';
	}//end text()
}//end class
