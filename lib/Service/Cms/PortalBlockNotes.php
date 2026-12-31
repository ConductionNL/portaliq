<?php

/**
 * Portaliq Portal Block Notes
 *
 * A short note a portal places under a block an app contributes to the own
 * area: a heading, one or two sentences and at most one link to a page of
 * the site, optionally in other languages. The block is named by its
 * collection id, and optionally by the app that contributes it. The words
 * are the portal's own (an offer, a contract, a phone number), so the app's
 * page stays generic. An entry without a collection or without a text is
 * left out, and a link whose route is not an in-site path is dropped, so
 * nothing a record holds reaches a visitor as it came.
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
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-place-a-note-under-a-contributed-block
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Cms;

/**
 * Holds a portal's block notes to a fixed shape.
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-place-a-note-under-a-contributed-block
 */
class PortalBlockNotes {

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
	 * The ways a note's lines may draw besides plain lines.
	 */
	public const DISPLAYS = ['rows', 'cards', 'terms', 'person', 'widget'];

	/**
	 * The tones a note may take besides plain.
	 */
	public const TONES = ['tint', 'inverse'];

	/**
	 * The placeholders a note fills without a record: the signed-in person,
	 * whom they act for, their registered address and their masked BSN.
	 *
	 * @var array<int, string>
	 */
	public const VIEWER_VALUES = ['viewer', 'mandates', 'address', 'bsn'];

	/**
	 * At most this many notes per portal.
	 */
	public const MAX = 24;

	/**
	 * The longest heading or link label, in characters.
	 */
	private const LABEL_LENGTH = 80;

	/**
	 * The longest note text, in characters.
	 */
	private const TEXT_LENGTH = 400;

	/**
	 * The notes, well formed: `[{collection, app?, title?, text, link?, translations?}]`.
	 *
	 * @param mixed $notes The portal's `blockNotes`.
	 *
	 * @return array<int, array<string, mixed>> The notes, at most {@see self::MAX}.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-place-a-note-under-a-contributed-block
	 */
	public function project(mixed $notes): array {
		if (is_array($notes) === false || array_is_list($notes) === false) {
			return [];
		}

		$out = [];
		foreach ($notes as $note) {
			$one = $this->note(note: $note);
			if ($one !== null) {
				$out[] = $one;
			}

			if (count($out) === self::MAX) {
				break;
			}
		}

		return $out;
	}//end project()

	/**
	 * One note, or null when it names no collection or has no text.
	 *
	 * @param mixed $note One entry.
	 *
	 * @return array<string, mixed>|null The note.
	 */
	private function note(mixed $note): ?array {
		if (is_array($note) === false) {
			return null;
		}

		$collection = $this->siteText->text(value: ($note['collection'] ?? ''), length: self::LABEL_LENGTH);
		$words      = $this->words(words: $note);
		$widget     = (new PortalNoteWidget())->projectAll(widget: ($note['widget'] ?? null));
		if (preg_match('/^[A-Za-z][A-Za-z0-9_-]*$/', $collection) !== 1
			|| (isset($words['text']) === false && $widget === null)
		) {
			return null;
		}

		return $this->composed(note: $note, head: ['collection' => $collection, 'words' => $words, 'widget' => $widget]);
	}//end note()

	/**
	 * A valid note put together: its collection and app, words, pointer, placing, figures, widget and translations.
	 *
	 * @param array<string, mixed>                                                      $note The note as stored.
	 * @param array{collection: string, words: array<string, string>, widget: mixed} $head The collection it counts, its words and its widget (or null).
	 *
	 * @return array<string, mixed>
	 */
	private function composed(array $note, array $head): array {
		$one     = array_merge(['collection' => $head['collection']], $this->appOf(note: $note), $head['words']);
		$one     = $this->pointing(note: $note, one: $one);
		$figures = new BlockNoteFigures();
		$one     = array_merge(
			$one,
			$this->placing(note: $note),
			$figures->filling(note: $note),
			(new BlockNoteRowFilter())->project(note: $note),
			(new BlockNoteLogFilter())->project(note: $note),
			array_filter(['widget' => $head['widget']]),
			$figures->counting(note: $note)
		);

		return array_merge($one, $this->translated(note: $note));
	}//end composed()

	/**
	 * The note's app, when it names a valid app id.
	 *
	 * @param array<string, mixed> $note The note as stored.
	 *
	 * @return array<string, string> ['app' => id], or nothing.
	 */
	private function appOf(array $note): array {
		$app = $this->siteText->text(value: ($note['app'] ?? ''), length: self::LABEL_LENGTH);
		if (preg_match('/^[a-z][a-z0-9_]*$/', $app) === 1) {
			return ['app' => $app];
		}

		return [];
	}//end appOf()

	/**
	 * The note's translations, when it has any.
	 *
	 * @param array<string, mixed> $note The note as stored.
	 *
	 * @return array<string, mixed> ['translations' => ...], or nothing.
	 */
	private function translated(array $note): array {
		$translations = $this->translations(translations: ($note['translations'] ?? null));
		if ($translations === []) {
			return [];
		}

		return ['translations' => $translations];
	}//end translated()

	/**
	 * Where a note's label points: a `route` on the portal, else the
	 * `action` that opens a call to action of the page; a label that points
	 * nowhere is dropped.
	 *
	 * @param array<string, mixed> $note The note as stored.
	 * @param array<string, mixed> $one  The note so far, with its words.
	 *
	 * @return array<string, mixed> The note with its route or action.
	 */
	private function pointing(array $note, array $one): array {
		if (isset($one['label']) === false) {
			return $one;
		}

		$route = $this->siteText->text(value: ($this->link(words: $note)['route'] ?? ''), length: self::TEXT_LENGTH);
		if (preg_match('#^/(?!/)[^\s]*$#', $route) === 1) {
			$one['route'] = $route;
			return $one;
		}

		// Without a route, a label may name the button that opens a call to
		// action of the page (`action`, board kvk/PtStatus "Vraag stellen").
		$action = $this->siteText->text(value: ($note['action'] ?? ''), length: self::LABEL_LENGTH);
		if (preg_match('/^[A-Za-z][A-Za-z0-9_]{0,63}$/', $action) === 1) {
			$one['action'] = $action;
			return $one;
		}

		unset($one['label']);
		return $one;
	}//end pointing()

	/**
	 * Where the note stands: the block's `type` when the note is for one
	 * block of its collection, and `place: aside` for the page's side column
	 * instead of under its block.
	 *
	 * @param array<string, mixed> $note The note as stored.
	 *
	 * @return array<string, mixed> The type, place, display, tone and emphasis, each only when set.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-lay-out-the-blocks-an-app-contributes
	 */
	private function placing(array $note): array {
		$chip   = (new BlockNoteChip())->project(note: $note);
		$preset = (new BlockNotePreset())->project(note: $note);

		return $this->kind(note: $note) + $this->look(note: $note) + $this->icon(note: $note) + $this->position(note: $note) + $chip + $preset;
	}//end placing()

	/**
	 * The note's `type` (a plain identifier) and `place`.
	 *
	 * `place: aside` stands the note in the side column; `place: foot` stands
	 * it as a card in a row of cards under the page's blocks (board
	 * commonground/PtTickets: "Storingen en onderhoud", "Reactietijden" and
	 * "Zelf oplossen" under the ticket box); `place: action` is a line in the
	 * card the collection's `detailAction` draws under a record (board
	 * zuidwaard/PtInvoices: "Zuidwaard rekent geen kosten voor iDEAL.").
	 *
	 * @param array<string, mixed> $note The note as stored.
	 *
	 * @return array<string, string> The type and place, each only when set.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-lay-out-the-blocks-an-app-contributes
	 */
	private function kind(array $note): array {
		$out  = [];
		$type = $this->siteText->text(value: ($note['type'] ?? ''), length: self::LABEL_LENGTH);
		if (preg_match('/^[A-Za-z][A-Za-z0-9_-]*$/', $type) === 1) {
			$out['type'] = $type;
		}

		$place = ($note['place'] ?? null);
		if (in_array($place, ['aside', 'foot', 'action'], true) === true) {
			$out['place'] = $place;
		}

		return $out;
	}//end kind()

	/**
	 * How the note draws: its `display` and its `tone`.
	 *
	 * `display`: `rows` (a head and a line under it), `terms` (a small term
	 * over its value) or `person` (a tile with initials beside a name and its
	 * line). `tone: tint`: in the side column among record cards, a card on
	 * the set's tint (board kvk/PtStatus "Wat andere organisaties nu doen").
	 * `tone: inverse`: a card on the set's primary colour, its words light and
	 * its button in the accent (board conduction/PtTickets "Storing? Bel
	 * direct.").
	 *
	 * @param array<string, mixed> $note The note as stored.
	 *
	 * @return array<string, mixed> The display and tone, each only when known.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-lay-out-the-blocks-an-app-contributes
	 */
	private function look(array $note): array {
		$out     = [];
		$display = ($note['display'] ?? null);
		if (in_array($display, self::DISPLAYS, true) === true) {
			$out['display'] = $display;
		}

		if (in_array(($note['tone'] ?? null), self::TONES, true) === true) {
			$out['tone'] = $note['tone'];
		}

		return $out;
	}//end look()

	/**
	 * Where the note stands in the side column (`at`) and which placeholders
	 * read in bold (`emphasis`).
	 *
	 * `at: top`: above the blocks placed there (board kvk/PtStatus "Termijn"
	 * over "Afspraak"); without it a note stands under them, where every note
	 * stood before. `in: card`: inside its block's card, after the block's rows
	 * (board conduction/PtEnvironment "Opslag" in the Kerngegevens card).
	 * `emphasis`: the viewer placeholders whose values read in
	 * bold ("U handelt ook namens **J. van Dam**").
	 *
	 * @param array<string, mixed> $note The note as stored.
	 *
	 * @return array<string, mixed> The position and emphasis, each only when set.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-lay-out-the-blocks-an-app-contributes
	 */
	private function position(array $note): array {
		$out = [];
		if (($note['at'] ?? null) === 'top') {
			$out['at'] = 'top';
		}

		if (($note['in'] ?? null) === 'card') {
			$out['in'] = 'card';
		}

		$emphasis = $this->emphasis(note: $note);
		if ($emphasis !== []) {
			$out['emphasis'] = $emphasis;
		}

		return $out;
	}//end position()

	/**
	 * The note's `emphasis`: the viewer placeholders it names, each once.
	 * Anything else than a viewer placeholder is dropped.
	 *
	 * @param array<string, mixed> $note The note as stored.
	 *
	 * @return list<mixed> The placeholders whose values read in bold.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-lay-out-the-blocks-an-app-contributes
	 */
	private function emphasis(array $note): array {
		return array_values(
			array_unique(
				array_filter(
					(array) ($note['emphasis'] ?? []),
					fn (mixed $name): bool => in_array($name, self::VIEWER_VALUES, true) === true
				)
			)
		);
	}//end emphasis()

	/**
	 * The note's `icon`: a Material Design Icons name drawn before the
	 * title; on an inverse note a tile above it (board conduction/PtTickets:
	 * the orange hexagon with the alert sign over "Storing? Bel direct.").
	 * Anything else than such a name is dropped.
	 *
	 * @param array<string, mixed> $note The note as stored.
	 *
	 * @return array<string, string> The icon, only when it is a name.
	 */
	private function icon(array $note): array {
		$icon = ($note['icon'] ?? null);
		if (is_string($icon) === true && preg_match('/^[A-Z][A-Za-z0-9]{0,63}$/', $icon) === 1) {
			return ['icon' => $icon];
		}

		return [];
	}//end icon()



	/**
	 * The words of a note or of one of its languages: `{title?, text?, label?}`.
	 *
	 * @param array<string, mixed> $words The entry, or one language of it.
	 *
	 * @return array<string, string> The words that are set.
	 */
	private function words(array $words): array {
		// The sentence for a person a placeholder has nothing for: no mandate to name in
		// "U handelt ook namens {mandates}"; a figure filled from the record and its short line
		// ("Dag {termDay} van {termDays}", "uiterlijk {termUntil}").
		$set = [
			'title'      => $this->siteText->text(value: ($words['title'] ?? ''), length: self::LABEL_LENGTH),
			'text'       => $this->siteText->text(value: ($words['text'] ?? ''), length: self::TEXT_LENGTH),
			'label'      => $this->siteText->text(value: ($this->link(words: $words)['label'] ?? ($words['label'] ?? '')), length: self::LABEL_LENGTH),
			'emptyText'  => $this->siteText->text(value: ($words['emptyText'] ?? ''), length: self::TEXT_LENGTH),
			'figure'     => $this->siteText->text(value: ($words['figure'] ?? ''), length: self::LABEL_LENGTH),
			'figureNote' => $this->siteText->text(value: ($words['figureNote'] ?? ''), length: self::LABEL_LENGTH),
		];

		return array_filter($set, static fn (string $value): bool => $value !== '');
	}//end words()

	/**
	 * The entry's `link`, or [] when it is not an object.
	 *
	 * @param array<string, mixed> $words The entry, or one language of it.
	 *
	 * @return array<string, mixed> The link.
	 */
	private function link(array $words): array {
		$link = ($words['link'] ?? null);
		if (is_array($link) === false) {
			return [];
		}

		return $link;
	}//end link()

	/**
	 * The words per language: keys are language tags, values `{title?, text?, label?}`.
	 *
	 * @param mixed $translations The entry's `translations`.
	 *
	 * @return array<string, array<string, string>> The translations.
	 */
	private function translations(mixed $translations): array {
		if (is_array($translations) === false) {
			return [];
		}

		$out = [];
		foreach ($translations as $locale => $words) {
			if (is_string($locale) === false || preg_match('/^[a-z]{2}(-[A-Za-z]{2})?$/', $locale) !== 1 || is_array($words) === false) {
				continue;
			}

			$one = $this->words(words: $words);
			if ($one !== []) {
				$out[$locale] = $one;
			}
		}

		return $out;
	}//end translations()
}//end class
