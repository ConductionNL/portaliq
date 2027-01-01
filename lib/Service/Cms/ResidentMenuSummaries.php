<?php

/**
 * Portaliq Resident Menu Summaries
 *
 * The counted line a portal declares under a dropdown of the resident menu:
 * per counted item, named counts of its rows and a text per language.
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
 * @spec openspec/specs/site-resident-menu/spec.md#requirement-a-portal-may-draw-the-resident-menu-in-the-header-bar
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Cms;

/**
 * Keeps the resident menu's declared dropdown summaries in shape. Built by PortalResidentMenu.
 *
 * @spec openspec/specs/site-resident-menu/spec.md#requirement-a-portal-may-draw-the-resident-menu-in-the-header-bar
 */
final class ResidentMenuSummaries {

	/**
	 * The most items a portal may summarise.
	 */
	public const MAX_SUMMARISED = 10;

	/**
	 * A counted item's name: `app:page`.
	 */
	private const ITEM_NAME = '/^[a-z0-9][a-z0-9_-]{0,39}:[a-z0-9][a-z0-9_-]{0,79}$/i';

	/**
	 * The portal's summaries: per counted item (`app:page`, at most 10) the
	 * texts per language with `{count}` and named counts, and those counts as
	 * a `where` over the item's counted rows (at most 5). An item without a
	 * usable text is left out (board conduction/PtChrome: "3 open, 1 waiting
	 * for you" under the Tickets flyout).
	 *
	 * @param mixed $declared The portal's `summaries`.
	 *
	 * @return array<string, array{texts: array<string, array<string, string>|string>, counts?: array<string, array<string, array<int, string>>>}>
	 *
	 * @spec openspec/specs/site-resident-menu/spec.md#requirement-a-portal-may-draw-the-resident-menu-in-the-header-bar
	 */
	public function project(mixed $declared): array {
		if (is_array($declared) === false) {
			return [];
		}

		$out = [];
		foreach (array_slice($declared, 0, self::MAX_SUMMARISED, true) as $name => $summary) {
			$one = $this->summary(name: $name, summary: $summary);
			if ($one !== []) {
				$out[$name] = $one;
			}
		}

		return $out;
	}//end project()

	/**
	 * One summary in shape, or none when its key names no counted item or it
	 * has no usable text.
	 *
	 * @param int|string $name    The item's key.
	 * @param mixed      $summary The declared summary.
	 *
	 * @return array{texts?: array<string, array<string, string>|string>, counts?: array<string, array<string, array<int, string>>>}
	 */
	private function summary(int|string $name, mixed $summary): array {
		if (is_string($name) === false || preg_match(self::ITEM_NAME, $name) !== 1 || is_array($summary) === false) {
			return [];
		}

		$texts = $this->texts(declared: ($summary['texts'] ?? null));
		if ($texts === []) {
			return [];
		}

		return array_filter(
			['texts' => $texts, 'counts' => $this->counts(declared: ($summary['counts'] ?? null))],
			static fn (array $part): bool => $part !== []
		);
	}//end summary()

	/**
	 * The texts per language: a plain string, or `{one, other, by}` for a line
	 * whose wording follows a count (`one` when the count named by `by`,
	 * `count` by default, is 1, `other` otherwise). A plural text without both
	 * forms is left out.
	 *
	 * @param mixed $declared The summary's `texts`.
	 *
	 * @return array<string, array<string, string>|string>
	 */
	private function texts(mixed $declared): array {
		if (is_array($declared) === false) {
			return [];
		}

		$plain  = array_filter($declared, static fn (mixed $text): bool => is_array($text) === false);
		$plural = array_filter($declared, static fn (mixed $text): bool => is_array($text) === true);
		$kept   = (new ResidentMenuDescriptions())->project(declared: ['summary' => $plain])['summary'] ?? [];

		return $kept + $this->pluralTexts(declared: $plural);
	}//end texts()

	/**
	 * The plural texts per language code (`nl`, `en-GB`) that are in shape.
	 *
	 * @param array<mixed> $declared The declared `{one, other, by}` texts.
	 *
	 * @return array<string, array<string, string>>
	 */
	private function pluralTexts(array $declared): array {
		$out = [];
		foreach ($declared as $locale => $text) {
			$form = $this->pluralText(text: $text);
			if ($form !== [] && is_string($locale) === true && preg_match('/^[a-z]{2}(-[A-Za-z]{2})?$/', $locale) === 1) {
				$out[$locale] = $form;
			}
		}

		return $out;
	}//end pluralTexts()

	/**
	 * One plural text in shape: both forms non-empty, and the name of the count
	 * that decides (letters only, default `count`).
	 *
	 * @param array<mixed> $text The declared `{one, other, by}`.
	 *
	 * @return array<string, string>
	 */
	private function pluralText(array $text): array {
		$words = array_filter($text, 'is_string');
		$one   = trim($words['one'] ?? '');
		$other = trim($words['other'] ?? '');
		$by    = trim($words['by'] ?? 'count');
		if ($one === '' || $other === '' || preg_match('/^[A-Za-z]{1,40}$/', $by) !== 1) {
			return [];
		}

		return ['one' => $one, 'other' => $other, 'by' => $by];
	}//end pluralText()

	/**
	 * The named counts: a name of letters to a `where` over the counted rows;
	 * at most 5, a count without a usable `where` is left out.
	 *
	 * @param mixed $declared The summary's `counts`.
	 *
	 * @return array<string, array<string, array<int, string>>>
	 */
	private function counts(mixed $declared): array {
		if (is_array($declared) === false) {
			return [];
		}

		$badges = new ResidentMenuBadges();
		$out    = [];
		foreach (array_slice($declared, 0, 5, true) as $count => $where) {
			$kept = $badges->where(declared: $where);
			if ($this->isCountName(count: $count) === true && $kept !== []) {
				$out[$count] = $kept;
			}
		}

		return $out;
	}//end counts()

	/**
	 * Whether a key names a count: letters only, and not the reserved `count`.
	 *
	 * @param int|string $count The key.
	 *
	 * @return bool
	 */
	private function isCountName(int|string $count): bool {
		return is_string($count) === true && $count !== 'count' && preg_match('/^[A-Za-z]{1,40}$/', $count) === 1;
	}//end isCountName()
}//end class
