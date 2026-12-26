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

		$block = [
			'hours'  => $hours,
			'outage' => $outage,
		];

		$translations = $this->translations(translations: ($support['translations'] ?? null));
		if ($translations !== []) {
			$block['translations'] = $translations;
		}

		return $block;
	}//end project()

	/**
	 * The words of each other language (`translations[locale]`), projected as
	 * the block itself: hours and the outage line, only the parts it names.
	 * A language without words, or a key that is not a language, is left out.
	 *
	 * @param mixed $translations The authored `translations`.
	 *
	 * @return array<string, array{hours?: string, outage?: array{text: string, href: string}}> The words per language.
	 *
	 * @spec openspec/changes/own-widgets-keep-heading-when-empty/specs/client-support-contract/spec.md#requirement-the-support-line-may-speak-each-language-of-the-site
	 */
	private function translations(mixed $translations): array {
		if (is_array($translations) === false) {
			return [];
		}

		$words = [];
		foreach ($translations as $locale => $block) {
			if (is_string($locale) === false
				|| preg_match('/^[a-z]{2}(-[A-Z]{2})?$/', $locale) !== 1
				|| is_array($block) === false
			) {
				continue;
			}

			$one    = [];
			$hours  = $this->text(value: ($block['hours'] ?? ''));
			$outage = $this->outage(outage: ($block['outage'] ?? null));
			if ($hours !== '') {
				$one['hours'] = $hours;
			}

			if ($outage !== null) {
				$one['outage'] = $outage;
			}

			if ($one !== []) {
				$words[$locale] = $one;
			}
		}//end foreach

		return $words;
	}//end translations()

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
