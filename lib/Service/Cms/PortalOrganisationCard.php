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
	 * The shared text and link fields.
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

		$title = $this->siteText->text(value: ($card['title'] ?? ''), length: self::LABEL_LENGTH);
		$rows  = $this->rows(rows: ($card['rows'] ?? null));
		if ($title === '' || $rows === []) {
			return [];
		}

		return $this->parts(card: $card, rows: $rows);
	}//end project()

	/**
	 * The card's parts that are set, in the order the site has always read.
	 *
	 * @param array<string, mixed>             $card The portal's `organisationCard`.
	 * @param array<int, array<string, mixed>> $rows The card's rows.
	 *
	 * @return array<string, mixed>
	 */
	private function parts(array $card, array $rows): array {
		// Only the parts that are set, in the order the site has always read.
		return array_filter(
			[
				...$this->headParts(card: $card),
				'link'  => $this->siteText->link(link: ($card['link'] ?? null)),
				'rows'  => $rows,
				'note'  => $this->siteText->text(value: ($card['note'] ?? ''), length: self::NOTE_LENGTH),
				'notes' => $this->siteText->perLanguage(values: ($card['notes'] ?? null), length: self::NOTE_LENGTH),
			],
			fn (mixed $part): bool => $part !== '' && $part !== []
		);
	}//end parts()

	/**
	 * The card's head: its titles, placement and intros, unfiltered.
	 *
	 * @param array<string, mixed> $card The portal's `organisationCard`.
	 *
	 * @return array<string, mixed>
	 */
	private function headParts(array $card): array {
		return [
			'title'     => $this->siteText->text(value: ($card['title'] ?? ''), length: self::LABEL_LENGTH),
			'titles'    => $this->siteText->perLanguage(values: ($card['titles'] ?? null), length: self::LABEL_LENGTH),
			'placement' => $this->placement(card: $card),
			'intro'     => $this->siteText->text(value: ($card['intro'] ?? ''), length: self::NOTE_LENGTH),
			'intros'    => $this->siteText->perLanguage(values: ($card['intros'] ?? null), length: self::NOTE_LENGTH),
		];
	}//end headParts()

	/**
	 * `aside` when the card sits in the side column, else empty.
	 *
	 * @param array<string, mixed> $card The portal's `organisationCard`.
	 *
	 * @return string
	 */
	private function placement(array $card): string {
		if (($card['placement'] ?? '') === 'aside') {
			return 'aside';
		}

		return '';
	}//end placement()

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

			$one = $this->row(row: $row);
			if ($one === null) {
				continue;
			}

			$out[] = $one;
			if (count($out) === self::MAX_ROWS) {
				break;
			}
		}//end foreach

		return $out;
	}//end rows()

	/**
	 * One row: its label, claim name, per-language labels and change link, or null when it has no valid label and claim.
	 *
	 * @param array<string, mixed> $row The authored row.
	 *
	 * @return array<string, mixed>|null
	 */
	private function row(array $row): ?array {
		$label = $this->siteText->text(value: ($row['label'] ?? ''), length: self::LABEL_LENGTH);
		$fact  = $this->siteText->text(value: ($row['fact'] ?? ''), length: 64);
		if ($label === '' || preg_match('/^[A-Za-z][A-Za-z0-9_]{0,63}$/', $fact) !== 1) {
			return null;
		}

		return ['label' => $label, 'fact' => $fact, ...$this->rowExtras(row: $row)];
	}//end row()

	/**
	 * A row's per-language labels and change link, each only when set.
	 *
	 * @param array<string, mixed> $row The authored row.
	 *
	 * @return array<string, mixed>
	 */
	private function rowExtras(array $row): array {
		return array_filter(
			[
				'labels' => $this->siteText->perLanguage(values: ($row['labels'] ?? null), length: self::LABEL_LENGTH),
				'change' => $this->siteText->link(link: ($row['change'] ?? null)),
			],
			fn (mixed $part): bool => $part !== []
		);
	}//end rowExtras()
}//end class
