<?php

/**
 * Portaliq Portal Details Cards (details-cards-from-the-portal)
 *
 * The cards a portal words itself at the end of My details, such as "Je
 * gegevens en privacy" (board zuidwaard/PtAccount): a heading, rows of a
 * title and a muted line, each optionally opening a page of the site, and a
 * closing line that may carry one link inline at `{link}`. `translations`
 * gives the words in another language, by language code. A card without a
 * heading is left out, as is a row without a title and any route that is not
 * an in-site path, so nothing a record holds reaches a visitor as it came.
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
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-word-its-own-cards-at-the-end-of-my-details
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Cms;

/**
 * Holds a portal's details cards to a fixed shape.
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-word-its-own-cards-at-the-end-of-my-details
 */
class PortalDetailsCards {

	/**
	 * The shared text fields.
	 *
	 * @var PortalSiteText
	 */
	private readonly PortalSiteText $siteText;

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->siteText = new PortalSiteText();
	}//end __construct()

	/**
	 * At most this many cards end My details.
	 */
	public const MAX_CARDS = 3;

	/**
	 * At most this many rows stand in one card.
	 */
	public const MAX_ROWS = 6;

	/**
	 * The row action that asks for everything the portal holds as one zip.
	 *
	 * @var string
	 *
	 * @spec openspec/changes/archive/2026-12-05-download-everything-we-hold/tasks.md#2
	 */
	public const ACTION_EXPORT_ALL = 'exportAll';

	/**
	 * The cards, well formed: `[{title, rows, text, link?, translations?}]`.
	 *
	 * @param mixed $cards The portal's `detailsCards`.
	 *
	 * @return array<int, array<string, mixed>> The cards, at most {@see self::MAX_CARDS}.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-word-its-own-cards-at-the-end-of-my-details
	 */
	public function project(mixed $cards): array {
		if (is_array($cards) === false || array_is_list($cards) === false) {
			return [];
		}

		$out = [];
		foreach ($cards as $card) {
			$one = $this->card(card: $card);
			if ($one !== null) {
				$out[] = $one;
			}

			if (count($out) === self::MAX_CARDS) {
				break;
			}
		}

		return $out;
	}//end project()

	/**
	 * One card, or null without a heading.
	 *
	 * @param mixed $card One entry.
	 *
	 * @return array<string, mixed>|null The card.
	 */
	private function card(mixed $card): ?array {
		if (is_array($card) === false) {
			return null;
		}

		$words = $this->words(words: $card, routes: true);
		if ($words['title'] === '') {
			return null;
		}

		$words = array_merge($words, $this->cardLink(card: $card));

		$translations = $this->translations(translations: ($card['translations'] ?? null));
		if ($translations !== []) {
			$words['translations'] = $translations;
		}

		return $words;
	}//end card()

	/**
	 * A card's link as `{link: {label, route}}`, or [] without both a route and a label.
	 *
	 * @param array<mixed> $card The card as stored.
	 *
	 * @return array<string, array<string, string>> The link, or none.
	 */
	private function cardLink(array $card): array {
		$link = ($card['link'] ?? null);
		if (is_array($link) === false) {
			$link = [];
		}

		$route = $this->route(value: ($link['route'] ?? ''));
		$label = $this->siteText->text(value: ($link['label'] ?? ''), length: 80);
		if ($route === '' || $label === '') {
			return [];
		}

		return ['link' => ['label' => $label, 'route' => $route]];
	}//end cardLink()

	/**
	 * A card's words: heading, rows and closing line.
	 *
	 * @param array<mixed> $words  The card or one of its translations.
	 * @param bool         $routes Whether rows keep their route (the card itself, not a translation).
	 *
	 * @return array{title: string, rows: array<int, array<string, string>>, text: string} The words.
	 */
	private function words(array $words, bool $routes): array {
		$rows = [];
		if (is_array($words['rows'] ?? null) === true && array_is_list($words['rows']) === true) {
			foreach ($words['rows'] as $row) {
				$one = $this->row(row: $row, routes: $routes);
				if ($one !== null) {
					$rows[] = $one;
				}

				if (count($rows) === self::MAX_ROWS) {
					break;
				}
			}
		}

		return [
			'title' => $this->siteText->text(value: ($words['title'] ?? ''), length: 80),
			'rows'  => $rows,
			'text'  => $this->siteText->text(value: ($words['text'] ?? ''), length: 400),
		];
	}//end words()

	/**
	 * One row, or null without a title.
	 *
	 * @param mixed $row    One row.
	 * @param bool  $routes Whether the row keeps its route.
	 *
	 * @return array<string, string>|null The row.
	 */
	private function row(mixed $row, bool $routes): ?array {
		if (is_array($row) === false) {
			return null;
		}

		$title = $this->siteText->text(value: ($row['title'] ?? ''), length: 80);
		if ($title === '') {
			return null;
		}

		$one = ['title' => $title, 'meta' => $this->siteText->text(value: ($row['meta'] ?? ''), length: 200)];
		if ($routes === true) {
			$route = $this->route(value: ($row['route'] ?? ''));
			if ($route !== '') {
				$one['route'] = $route;
			}

			// The portal's GDPR action on the row (download-everything-we-hold):
			// the one action a row may carry, kept only by its exact name.
			if (($row['action'] ?? null) === self::ACTION_EXPORT_ALL) {
				$one['action'] = self::ACTION_EXPORT_ALL;
			}
		}

		return $one;
	}//end row()

	/**
	 * The words per language: heading, rows (title and line, by position) and
	 * closing line, plus the link's label.
	 *
	 * @param mixed $translations The card's `translations`.
	 *
	 * @return array<string, array<string, mixed>> The translations.
	 */
	private function translations(mixed $translations): array {
		if (is_array($translations) === false) {
			return [];
		}

		$out = [];
		foreach ($translations as $locale => $words) {
			if (is_string($locale) === false
				|| preg_match('/^[a-z]{2}(-[A-Za-z]{2})?$/', $locale) !== 1
				|| is_array($words) === false
			) {
				continue;
			}

			$one = $this->translation(words: $words);
			if ($one !== []) {
				$out[$locale] = $one;
			}
		}

		return $out;
	}//end translations()

	/**
	 * One language's words, or [] when it words nothing.
	 *
	 * @param array<mixed> $words The words in that language.
	 *
	 * @return array<string, mixed> The words.
	 */
	private function translation(array $words): array {
		$one   = $this->words(words: $words, routes: false);
		$label = $this->siteText->text(value: ($words['label'] ?? ''), length: 80);
		if ($label !== '') {
			$one['label'] = $label;
		}

		if ($one['title'] === '' && $one['rows'] === [] && $one['text'] === '' && $label === '') {
			return [];
		}

		return $one;
	}//end translation()

	/**
	 * An in-site path (one leading slash), else ''.
	 *
	 * @param mixed $value The authored route.
	 *
	 * @return string The route.
	 */
	private function route(mixed $value): string {
		$route = $this->siteText->text(value: $value, length: 200);
		if (preg_match('#^/(?!/)[^\s]*$#', $route) !== 1) {
			return '';
		}

		return $route;
	}//end route()
}//end class
