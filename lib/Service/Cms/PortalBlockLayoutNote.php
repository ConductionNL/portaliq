<?php

/**
 * Portaliq Portal Block Layout Note
 *
 * The note a form step of a portal's block layout may carry (board
 * conduction/PtCredentialRotate, "Wat er daarna gebeurt"): a title, a text and at
 * most eight lines, with the words per language. Anything else is left out.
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
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-lay-out-the-blocks-an-app-contributes
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Cms;

/**
 * Holds a step's note to a fixed shape.
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-lay-out-the-blocks-an-app-contributes
 */
class PortalBlockLayoutNote {
	/**
	 * A language key: `nl`, `en`, `en-GB`.
	 */
	private const LOCALE = '/^[a-z]{2}(-[A-Za-z]{2})?$/';

	/**
	 * The longest a title, text or line may be.
	 */
	private const TEXT_LENGTH = 240;

	/**
	 * The most lines a step's note may carry.
	 */
	private const NOTE_ITEMS = 8;

	/**
	 * A step's note, `{title, text, items}` and its words per language, as `['note' => ...]`.
	 *
	 * @param mixed $note The note as stored.
	 *
	 * @return array<string, array<string, mixed>> `['note' => ...]`, or empty without words.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-lay-out-the-blocks-an-app-contributes
	 */
	public function keep(mixed $note): array {
		if (is_array($note) === false) {
			return [];
		}

		$kept = $this->words(raw: $note);
		$per  = [];
		$all  = [];
		if (is_array($note['translations'] ?? null) === true) {
			$all = $note['translations'];
		}

		foreach ($all as $locale => $words) {
			$own = [];
			if (is_array($words) === true) {
				$own = $this->words(raw: $words);
			}

			if (is_string($locale) === true && preg_match(self::LOCALE, $locale) === 1 && $own !== []) {
				$per[$locale] = $own;
			}
		}

		if ($per !== []) {
			$kept['translations'] = $per;
		}

		if ($kept === []) {
			return [];
		}

		return ['note' => $kept];
	}//end keep()

	/**
	 * The words of one note: title, text and at most eight lines.
	 *
	 * @param array<mixed> $raw The note or its translation as stored.
	 *
	 * @return array<string, mixed> The words, empty when there are none.
	 */
	private function words(array $raw): array {
		$out = [];
		foreach (['title', 'text'] as $key) {
			$text = $this->text(value: ($raw[$key] ?? ''));
			if ($text !== '') {
				$out[$key] = $text;
			}
		}

		$lines = [];
		if (is_array($raw['items'] ?? null) === true) {
			$lines = $raw['items'];
		}

		$items = array_values(array_filter(array_map(fn (mixed $item): string => $this->text(value: $item), $lines)));
		if ($items !== []) {
			$out['items'] = array_slice($items, 0, self::NOTE_ITEMS);
		}

		return $out;
	}//end words()

	/**
	 * One text, trimmed and cut to length; empty for anything but a scalar.
	 *
	 * @param mixed $value The stored value.
	 *
	 * @return string The text.
	 */
	private function text(mixed $value): string {
		if (is_scalar($value) === false) {
			return '';
		}

		return mb_substr(trim((string) $value), 0, self::TEXT_LENGTH);
	}//end text()
}//end class
