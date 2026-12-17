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
	 * The ways a note's lines may draw besides plain lines.
	 */
	public const DISPLAYS = ['rows', 'terms', 'person'];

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
	public const MAX = 12;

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

		$collection = $this->text(value: ($note['collection'] ?? ''), length: self::LABEL_LENGTH);
		$words      = $this->words(words: $note);
		$widget     = (new PortalNoteWidget())->projectAll(widget: ($note['widget'] ?? null));
		if (preg_match('/^[A-Za-z][A-Za-z0-9_-]*$/', $collection) !== 1
			|| (isset($words['text']) === false && $widget === null)
		) {
			return null;
		}

		$one = ['collection' => $collection];
		$app = $this->text(value: ($note['app'] ?? ''), length: self::LABEL_LENGTH);
		if (preg_match('/^[a-z][a-z0-9_]*$/', $app) === 1) {
			$one['app'] = $app;
		}

		$one = $this->pointing(note: $note, one: array_merge($one, $words));

		$one = array_merge(
			$one,
			$this->placing(note: $note),
			$this->filling(note: $note),
			array_filter(['widget' => $widget]),
			$this->counting(note: $note)
		);

		$translations = $this->translations(translations: ($note['translations'] ?? null));
		if ($translations !== []) {
			$one['translations'] = $translations;
		}

		return $one;
	}//end note()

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

		$route = $this->text(value: ($this->link(words: $note)['route'] ?? ''), length: self::TEXT_LENGTH);
		if (preg_match('#^/(?!/)[^\s]*$#', $route) === 1) {
			$one['route'] = $route;
			return $one;
		}

		// Without a route, a label may name the button that opens a call to
		// action of the page (`action`, board kvk/PtStatus "Vraag stellen").
		$action = $this->text(value: ($note['action'] ?? ''), length: self::LABEL_LENGTH);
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
		$out  = [];
		$type = $this->text(value: ($note['type'] ?? ''), length: self::LABEL_LENGTH);
		if (preg_match('/^[A-Za-z][A-Za-z0-9_-]*$/', $type) === 1) {
			$out['type'] = $type;
		}

		if (($note['place'] ?? null) === 'aside') {
			$out['place'] = 'aside';
		}

		// `place: action`: a line in the card the collection's `detailAction`
		// draws under a record (board zuidwaard/PtInvoices: "Zuidwaard rekent
		// geen kosten voor iDEAL.").
		if (($note['place'] ?? null) === 'action') {
			$out['place'] = 'action';
		}

		// How the lines draw, with or without a record: `rows` (a head and a
		// line under it), `terms` (a small term over its value) or `person`
		// (a tile with initials beside a name and its line).
		$display = ($note['display'] ?? null);
		if (in_array($display, self::DISPLAYS, true) === true) {
			$out['display'] = $display;
		}

		// `tone: tint`: in the side column among record cards, a card on the
		// set's tint (board kvk/PtStatus "Wat andere organisaties nu doen").
		if (($note['tone'] ?? null) === 'tint') {
			$out['tone'] = 'tint';
		}

		// `at: top`: in the side column, above the blocks placed there (board
		// kvk/PtStatus "Termijn" over "Afspraak"). Without it a note stands
		// under them, where every note stood before.
		if (($note['at'] ?? null) === 'top') {
			$out['at'] = 'top';
		}

		// The placeholders whose values read in bold ("U handelt ook namens
		// **J. van Dam**").
		$emphasis = array_values(
			array_unique(
				array_filter(
					(array) ($note['emphasis'] ?? []),
					fn (mixed $name): bool => in_array($name, self::VIEWER_VALUES, true) === true
				)
			)
		);
		if ($emphasis !== []) {
			$out['emphasis'] = $emphasis;
		}

		return $out;
	}//end placing()

	/**
	 * How a side-column note is filled from the open record: `fromRecord`
	 * and the `term` it counts (`from`, one field or a list
	 * tried in order, `until`, and `endedField`, filled once the record has
	 * ended). Each only when well formed, and none
	 * unless the note is filled from the record.
	 *
	 * @param array<string, mixed> $note The note as stored.
	 *
	 * @return array<string, mixed> The settings that are set.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-note-in-the-side-column-may-be-filled-from-the-open-record
	 */
	private function filling(array $note): array {
		if (($note['fromRecord'] ?? null) !== true) {
			return [];
		}

		$out = ['fromRecord' => true];

		// The figure as a line with a bar of the term (board kvk/PtStatus Termijn).
		if (($note['figureDisplay'] ?? null) === 'bar') {
			$out['figureDisplay'] = 'bar';
		}

		$term = ($note['term'] ?? null);
		if (is_array($term) === false) {
			return $out;
		}

		$from  = array_values(
			array_filter(
				(array) ($term['from'] ?? []),
				fn (mixed $field): bool => is_string($field) === true && $this->isField(name: $field) === true
			)
		);
		$until = ($term['until'] ?? null);
		if ($from !== [] && is_string($until) === true && $this->isField(name: $until) === true) {
			$out['term'] = ['from' => array_slice($from, 0, 4), 'until' => $until];
			$ended       = ($term['endedField'] ?? null);
			if (is_string($ended) === true && $this->isField(name: $ended) === true) {
				$out['term']['endedField'] = $ended;
			}
		}

		return $out;
	}//end filling()

	/**
	 * The placeholders the note counts over its collection's rows on the
	 * page, well formed: `counts: {name: {where?: {field, in}, since?:
	 * {field, period: month}, average?: {from, to}, mean?: {field}}}` (board
	 * conduction/PtTickets "Deze maand"; `average` reads the mean time
	 * between two moments of the rows, "Reactietijd"; `mean` the mean of a
	 * number, "Tevredenheid").
	 * A count with a malformed part is left out.
	 *
	 * @param array<string, mixed> $note The note as stored.
	 *
	 * @return array<string, mixed> `['counts' => ...]`, or nothing.
	 *
	 * @spec openspec/changes/aside-note-counts/specs/portal-contribution-contract/spec.md#requirement-a-side-column-note-may-count-the-rows-of-its-collection
	 */
	private function counting(array $note): array {
		$counts = ($note['counts'] ?? null);
		if (is_array($counts) === false || array_is_list($counts) === true) {
			return [];
		}

		$out = [];
		foreach (array_slice($counts, 0, 8, true) as $name => $count) {
			$one = $this->count(name: $name, count: $count);
			if ($one !== null) {
				$out[$name] = $one;
			}
		}

		if ($out === []) {
			return [];
		}

		return ['counts' => $out];
	}//end counting()

	/**
	 * One count, or null when its name or a part is malformed.
	 *
	 * @param mixed $name  The placeholder name.
	 * @param mixed $count The count as stored.
	 *
	 * @return array<string, mixed>|null The count.
	 */
	private function count(mixed $name, mixed $count): ?array {
		if (is_string($name) === false || preg_match('/^[A-Za-z][A-Za-z0-9_]{0,31}$/', $name) !== 1 || is_array($count) === false) {
			return null;
		}

		$readers = [
			'where'   => $this->countWhere(...),
			'since'   => $this->countSince(...),
			'average' => $this->countAverage(...),
			'mean'    => $this->countMean(...),
		];

		$one = [];
		foreach ($readers as $part => $reader) {
			if (array_key_exists($part, $count) === false) {
				continue;
			}

			$read = $reader($count[$part]);
			if ($read === null) {
				return null;
			}

			$one[$part] = $read;
		}

		return $one;
	}//end count()

	/**
	 * A count's `where` part: `{field, in}`, or null when malformed.
	 *
	 * @param mixed $part The part as stored.
	 *
	 * @return array<string, mixed>|null The part.
	 */
	private function countWhere(mixed $part): ?array {
		if (is_array($part) === false
			|| $this->isFieldValue(value: ($part['field'] ?? null)) === false
			|| is_array(($part['in'] ?? null)) === false
			|| $part['in'] === []
		) {
			return null;
		}

		$values = array_map(
			fn (mixed $value): string => match (is_scalar($value)) {
				true => (string) $value,
				false => '',
			},
			array_slice(array_values($part['in']), 0, 12)
		);

		return ['field' => $part['field'], 'in' => $values];
	}//end countWhere()

	/**
	 * A count's `since` part: `{field, period: month}`, or null when malformed.
	 *
	 * @param mixed $part The part as stored.
	 *
	 * @return array<string, mixed>|null The part.
	 */
	private function countSince(mixed $part): ?array {
		if (is_array($part) === false
			|| $this->isFieldValue(value: ($part['field'] ?? null)) === false
			|| ($part['period'] ?? null) !== 'month'
		) {
			return null;
		}

		return ['field' => $part['field'], 'period' => 'month'];
	}//end countSince()

	/**
	 * A count's `average` part: `{from, to}`, or null when malformed.
	 *
	 * @param mixed $part The part as stored.
	 *
	 * @return array<string, mixed>|null The part.
	 */
	private function countAverage(mixed $part): ?array {
		if (is_array($part) === false
			|| $this->isFieldValue(value: ($part['from'] ?? null)) === false
			|| $this->isFieldValue(value: ($part['to'] ?? null)) === false
		) {
			return null;
		}

		return ['from' => $part['from'], 'to' => $part['to']];
	}//end countAverage()

	/**
	 * A count's `mean` part: `{field}`, or null when malformed.
	 *
	 * @param mixed $part The part as stored.
	 *
	 * @return array<string, mixed>|null The part.
	 */
	private function countMean(mixed $part): ?array {
		if (is_array($part) === false || $this->isFieldValue(value: ($part['field'] ?? null)) === false) {
			return null;
		}

		return ['field' => $part['field']];
	}//end countMean()

	/**
	 * Whether a value is a string that is a field name a record may carry.
	 *
	 * @param mixed $value The value.
	 *
	 * @return bool True for a field name.
	 */
	private function isFieldValue(mixed $value): bool {
		return is_string($value) === true && $this->isField(name: $value) === true;
	}//end isFieldValue()

	/**
	 * Whether a name is a field name a record may carry.
	 *
	 * @param string $name The name.
	 *
	 * @return bool True for a field name.
	 */
	private function isField(string $name): bool {
		return preg_match('/^[A-Za-z_][A-Za-z0-9_]{0,79}$/', $name) === 1;
	}//end isField()

	/**
	 * The words of a note or of one of its languages: `{title?, text?, label?}`.
	 *
	 * @param array<string, mixed> $words The entry, or one language of it.
	 *
	 * @return array<string, string> The words that are set.
	 */
	private function words(array $words): array {
		$out   = [];
		$title = $this->text(value: ($words['title'] ?? ''), length: self::LABEL_LENGTH);
		$text  = $this->text(value: ($words['text'] ?? ''), length: self::TEXT_LENGTH);
		$label = $this->text(value: ($this->link(words: $words)['label'] ?? ($words['label'] ?? '')), length: self::LABEL_LENGTH);
		if ($title !== '') {
			$out['title'] = $title;
		}

		if ($text !== '') {
			$out['text'] = $text;
		}

		if ($label !== '') {
			$out['label'] = $label;
		}

		// The sentence for a person a placeholder has nothing for: no
		// mandate to name in "U handelt ook namens {mandates}".
		$emptyText = $this->text(value: ($words['emptyText'] ?? ''), length: self::TEXT_LENGTH);
		if ($emptyText !== '') {
			$out['emptyText'] = $emptyText;
		}

		// A figure filled from the record and its short line ("Dag {termDay}
		// van {termDays}", "uiterlijk {termUntil}").
		foreach (['figure', 'figureNote'] as $key) {
			$value = $this->text(value: ($words[$key] ?? ''), length: self::LABEL_LENGTH);
			if ($value !== '') {
				$out[$key] = $value;
			}
		}

		return $out;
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

		return mb_substr(trim((string) $value), 0, $length);
	}//end text()
}//end class
