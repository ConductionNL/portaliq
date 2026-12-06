<?php

/**
 * Portaliq Portal Organisation Card (example-site-mijn-kvk T03)
 *
 * The card "Je organisatie" a business portal places on the signed-in
 * overview: a heading, rows that each name one claim of the signed-in
 * company's account (`organisationName`, `kvkNumber`, ...) under a label,
 * and a note under the rows. Labels, heading and note may carry other
 * languages by language code. The values are never part of the portal: the
 * site fills them from the session's own claims, so the card says nothing
 * about another company.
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
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-show-the-signed-in-companys-facts-on-the-overview-req-exs-kvk-002
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Cms;

/**
 * Holds a portal's organisation card to a fixed shape.
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-show-the-signed-in-companys-facts-on-the-overview-req-exs-kvk-002
 */
class PortalOrganisationCard {

	/**
	 * At most this many rows.
	 */
	public const MAX_ROWS = 12;

	/**
	 * The longest heading or label, in characters.
	 */
	private const LABEL_LENGTH = 80;

	/**
	 * The longest note, in characters.
	 */
	private const NOTE_LENGTH = 300;

	/**
	 * The card, well formed: `{title, titles?, placement?, intro?, intros?, link?,
	 * rows: [{label, fact, labels?, change?}], note?, notes?}`, or [] when it has
	 * no title or no row. `placement: aside` puts the card in the overview's side
	 * column (overview-facts-check-and-aside); any other placement is left out,
	 * which keeps today's card under the overview. `link` and a row's `change`
	 * are `{label, labels?, route}` with a route of the site.
	 *
	 * @param mixed $card The portal's `organisationCard`.
	 *
	 * @return array<string, mixed> The card.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-show-the-signed-in-companys-facts-on-the-overview-req-exs-kvk-002
	 */
	public function project(mixed $card): array {
		if (is_array($card) === false) {
			return [];
		}

		$title = $this->text(value: ($card['title'] ?? ''), length: self::LABEL_LENGTH);
		$rows  = $this->rows(rows: ($card['rows'] ?? null));
		if ($title === '' || $rows === []) {
			return [];
		}

		$out    = ['title' => $title];
		$titles = $this->perLanguage(values: ($card['titles'] ?? null), length: self::LABEL_LENGTH);
		if ($titles !== []) {
			$out['titles'] = $titles;
		}

		if (($card['placement'] ?? '') === 'aside') {
			$out['placement'] = 'aside';
		}

		$intro = $this->text(value: ($card['intro'] ?? ''), length: self::NOTE_LENGTH);
		if ($intro !== '') {
			$out['intro'] = $intro;
		}

		$intros = $this->perLanguage(values: ($card['intros'] ?? null), length: self::NOTE_LENGTH);
		if ($intros !== []) {
			$out['intros'] = $intros;
		}

		$link = $this->link(link: ($card['link'] ?? null));
		if ($link !== []) {
			$out['link'] = $link;
		}

		$out['rows'] = $rows;
		$note        = $this->text(value: ($card['note'] ?? ''), length: self::NOTE_LENGTH);
		if ($note !== '') {
			$out['note'] = $note;
		}

		$notes = $this->perLanguage(values: ($card['notes'] ?? null), length: self::NOTE_LENGTH);
		if ($notes !== []) {
			$out['notes'] = $notes;
		}

		return $out;
	}//end project()

	/**
	 * The rows with a label and a claim name, at most {@see self::MAX_ROWS}.
	 *
	 * @param mixed $rows The card's `rows`.
	 *
	 * @return array<int, array<string, mixed>> The rows.
	 */
	private function rows(mixed $rows): array {
		if (is_array($rows) === false || array_is_list($rows) === false) {
			return [];
		}

		$out = [];
		foreach ($rows as $row) {
			if (is_array($row) === false) {
				continue;
			}

			$label = $this->text(value: ($row['label'] ?? ''), length: self::LABEL_LENGTH);
			$fact  = $this->text(value: ($row['fact'] ?? ''), length: 64);
			if ($label === '' || preg_match('/^[A-Za-z][A-Za-z0-9_]{0,63}$/', $fact) !== 1) {
				continue;
			}

			$one    = ['label' => $label, 'fact' => $fact];
			$labels = $this->perLanguage(values: ($row['labels'] ?? null), length: self::LABEL_LENGTH);
			if ($labels !== []) {
				$one['labels'] = $labels;
			}

			$change = $this->link(link: ($row['change'] ?? null));
			if ($change !== []) {
				$one['change'] = $change;
			}

			$out[] = $one;
			if (count($out) === self::MAX_ROWS) {
				break;
			}
		}//end foreach

		return $out;
	}//end rows()

	/**
	 * A link to a page of the site: `{label, labels?, route}`, or [] without a
	 * label or without a route that starts with a slash.
	 *
	 * @param mixed $link The link.
	 *
	 * @return array<string, mixed> The link.
	 */
	private function link(mixed $link): array {
		if (is_array($link) === false) {
			return [];
		}

		$label = $this->text(value: ($link['label'] ?? ''), length: self::LABEL_LENGTH);
		$route = $this->text(value: ($link['route'] ?? ''), length: 200);
		if ($label === '' || preg_match('#^/[^\s]*$#', $route) !== 1 || str_starts_with($route, '//') === true) {
			return [];
		}

		$out    = ['label' => $label, 'route' => $route];
		$labels = $this->perLanguage(values: ($link['labels'] ?? null), length: self::LABEL_LENGTH);
		if ($labels !== []) {
			$out['labels'] = $labels;
		}

		return $out;
	}//end link()

	/**
	 * Text per language: keys are language tags, values plain text.
	 *
	 * @param mixed $values The map.
	 * @param int   $length The longest value.
	 *
	 * @return array<string, string> The texts.
	 */
	private function perLanguage(mixed $values, int $length): array {
		if (is_array($values) === false) {
			return [];
		}

		$out = [];
		foreach ($values as $locale => $value) {
			$text = $this->text(value: $value, length: $length);
			if (is_string($locale) === true && preg_match('/^[a-z]{2}(-[A-Za-z]{2})?$/', $locale) === 1 && $text !== '') {
				$out[$locale] = $text;
			}
		}

		return $out;
	}//end perLanguage()

	/**
	 * A scalar as trimmed text of at most $length characters, else ''.
	 *
	 * @param mixed $value  The value.
	 * @param int   $length The longest text.
	 *
	 * @return string The text.
	 */
	private function text(mixed $value, int $length): string {
		if (is_scalar($value) === false) {
			return '';
		}

		return mb_substr(trim((string)$value), 0, $length);
	}//end text()
}//end class
