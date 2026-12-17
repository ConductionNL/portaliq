<?php

/**
 * Portaliq Display Keys (site-school-blocks)
 *
 * The shapes a `collection` block may draw its rows in besides the table:
 * `rows` (a date tile, a title, a sub line, a quote and a status pill),
 * `bars` (one bar per row against a maximum), `chips` (marks as chips with
 * an average), and the extra parts of a `cards` card (a sub line, a status
 * pill with a note, a "coming up" part, an initial). Every field a display
 * names MUST be one the collection projects; one that is not is dropped and
 * the display draws without it. A display the block does not declare adds
 * nothing.
 *
 * @category Contribution
 * @package  OCA\Portaliq\Contribution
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
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-block-may-draw-its-rows-as-dated-rows-bars-chips-or-richer-cards
 */

declare(strict_types=1);

namespace OCA\Portaliq\Contribution;

/**
 * Normalises the display keys of a collection block.
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-block-may-draw-its-rows-as-dated-rows-bars-chips-or-richer-cards
 */
class DisplayKeys {
	/**
	 * The single-field keys each display keeps.
	 */
	private const FIELDS = [
		'cards' => ['statusField', 'noteField', 'soonField'],
		'rows'  => [
			'dateField',
			'subtitleField',
			'quoteField',
			'statusField',
			'statusNoteField',
			'statusNoteAtField',
			'overlineDateField',
			'amountField',
			'titleDateField',
			// The person a row is about, as initials where no date tile stands.
			'avatarField',
			// A field holding a list, its entries shown under the row's text.
			'listField',
			// A text that stands as a callout at the foot of the rows.
			'calloutField',
		],
		'bars'  => ['labelField', 'valueField', 'noteField', 'captionField'],
		'chips' => ['labelField', 'valuesField', 'averageField'],
	];

	/**
	 * The text keys each display keeps, at most 80 characters.
	 */
	private const TEXTS = [
		'cards' => ['soonLabel'],
		'rows'  => [],
		'bars'  => ['noteLabel'],
		'chips' => [],
	];

	/**
	 * The tones a status pill may take.
	 */
	private const TONES = ['neutral', 'success', 'warning', 'error'];

	/**
	 * The most status values one block may give a tone.
	 */
	private const MAX_TONES = 20;

	/**
	 * The longest text a display key may carry.
	 */
	private const MAX_TEXT = 80;

	/**
	 * The display keys a collection block keeps.
	 *
	 * @param array<string, mixed>      $block      The declared block.
	 * @param array<string, mixed>|null $collection The collection it reads, or null when unknown.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-block-may-draw-its-rows-as-dated-rows-bars-chips-or-richer-cards
	 */
	public function keys(array $block, ?array $collection): array {
		$display = ($block['display'] ?? null);
		if (is_string($display) === false || isset(self::FIELDS[$display]) === false) {
			return [];
		}

		$out = ['display' => $display] + $this->fieldKeys(block: $block, collection: $collection) + $this->textKeys(block: $block);
		return $out + $this->lists(display: $display, block: $block, collection: $collection)
			+ $this->numbers(display: $display, block: $block) + $this->tones(display: $display, block: $block)
			+ $this->statusLabels(display: $display, block: $block)
			+ $this->statusNotes(display: $display, block: $block, collection: $collection)
			+ (new RowTitleTemplate())->keys(display: $display, block: $block, collection: $collection)
			+ (new RowSubtitleTemplate())->keys(display: $display, block: $block, collection: $collection)
			+ (new RowSwitchValues())->keys(display: $display, block: $block)
			+ $this->headLink(display: $display, block: $block);
	}//end keys()

	/**
	 * The link a rows block draws beside its heading: `headLink`, with its
	 * words, the id of the page it opens and, for a page of another app, that
	 * app. The site draws it only when the resident is offered that page.
	 *
	 * @param string               $display The display.
	 * @param array<string, mixed> $block   The declared block.
	 *
	 * @return array<string, array<string, string>>
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-block-may-link-to-another-page-beside-its-heading
	 */
	private function headLink(string $display, array $block): array {
		$link = ($block['headLink'] ?? null);
		if ($display !== 'rows' || is_array($link) === false) {
			return [];
		}

		$label = trim((string) ($link['label'] ?? ''));
		$page  = ($link['page'] ?? null);
		$app   = ($link['app'] ?? null);
		if ($label === '' || mb_strlen($label) > self::MAX_TEXT
			|| $this->isLinkId(value: $page) === false
			|| ($app !== null && $this->isLinkId(value: $app) === false)
		) {
			return [];
		}

		$out = ['label' => $label, 'page' => $page];
		if ($app !== null) {
			$out['app'] = $app;
		}

		return ['headLink' => $out];
	}//end headLink()

	/**
	 * Whether a value names a page or an app a head link may point at.
	 *
	 * @param mixed $value The value.
	 *
	 * @return bool True for a well-formed id.
	 */
	private function isLinkId(mixed $value): bool {
		return is_string($value) === true && preg_match('/^[A-Za-z][A-Za-z0-9_-]{0,63}$/', $value) === 1;
	}//end isLinkId()


	/**
	 * The single-field keys of the block's display that name a field the
	 * collection projects.
	 *
	 * @param array<string, mixed>      $block      The declared block, its display known.
	 * @param array<string, mixed>|null $collection The collection it reads, or null when unknown.
	 *
	 * @return array<string, string>
	 */
	private function fieldKeys(array $block, ?array $collection): array {
		$out = [];
		foreach (self::FIELDS[$block['display']] as $key) {
			if ($this->projects(collection: $collection, field: ($block[$key] ?? null)) === true) {
				$out[$key] = $block[$key];
			}
		}

		return $out;
	}//end fieldKeys()

	/**
	 * The text keys of the block's display, each trimmed and kept only when
	 * it says something in at most MAX_TEXT characters.
	 *
	 * @param array<string, mixed> $block The declared block, its display known.
	 *
	 * @return array<string, string>
	 */
	private function textKeys(array $block): array {
		$out = [];
		foreach (self::TEXTS[$block['display']] as $key) {
			$text = ($block[$key] ?? null);
			if (is_string($text) === true && trim($text) !== '' && mb_strlen($text) <= self::MAX_TEXT) {
				$out[$key] = trim($text);
			}
		}

		return $out;
	}//end textKeys()

	/**
	 * The tone of each status value on rows and cards: `statusTones`, a map
	 * from a stored value to `neutral`, `success`, `warning` or `error`. The
	 * pill always says the status in words; the tone only adds weight.
	 *
	 * @param string               $display The display.
	 * @param array<string, mixed> $block   The declared block.
	 *
	 * @return array<string, array<string, string>>
	 */
	private function tones(string $display, array $block): array {
		if (in_array($display, ['rows', 'cards'], true) === false || is_array($block['statusTones'] ?? null) === false) {
			return [];
		}

		$tones = [];
		foreach ($block['statusTones'] as $value => $tone) {
			if (is_string($value) === true && $value !== '' && in_array($tone, self::TONES, true) === true) {
				$tones[$value] = $tone;
			}
		}

		if ($tones === []) {
			return [];
		}

		return ['statusTones' => array_slice($tones, 0, self::MAX_TONES, true)];
	}//end tones()

	/**
	 * The words of each status value on rows and cards: `statusLabels`, a map
	 * from a stored value to its words, for a status the collection gives no
	 * words for (a looked-up one). The contributing app translates them; the
	 * tone stays keyed on the stored value.
	 *
	 * @param string               $display The display.
	 * @param array<string, mixed> $block   The declared block.
	 *
	 * @return array<string, array<string, string>>
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-rows-block-may-name-the-words-of-its-status
	 */
	private function statusLabels(string $display, array $block): array {
		if (in_array($display, ['rows', 'cards'], true) === false || is_array($block['statusLabels'] ?? null) === false) {
			return [];
		}

		$labels = [];
		foreach ($block['statusLabels'] as $value => $label) {
			if (is_string($value) === true && $value !== '' && is_string($label) === true && trim($label) !== ''
				&& mb_strlen($label) <= self::MAX_TEXT
			) {
				$labels[$value] = trim($label);
			}
		}

		if ($labels === []) {
			return [];
		}

		return ['statusLabels' => array_slice($labels, 0, self::MAX_TONES, true)];
	}//end statusLabels()

	/**
	 * The field lists a display keeps: `titleFields` and `overlineFields` on
	 * rows, `subtitleFields` on cards, and `avatar` on cards.
	 *
	 * @param string                    $display    The display.
	 * @param array<string, mixed>      $block      The declared block.
	 * @param array<string, mixed>|null $collection The collection.
	 *
	 * @return array<string, mixed>
	 */
	private function lists(string $display, array $block, ?array $collection): array {
		$out = [];
		// A row's line above its title names its fields too (a-row-may-carry-a-line-above-its-title).
		$lists = ['rows' => ['titleFields', 'overlineFields'], 'cards' => ['subtitleFields']];
		foreach (($lists[$display] ?? []) as $key) {
			$fields = array_values(
				array_filter(
					(array)($block[$key] ?? []),
					fn ($field): bool => $this->projects(collection: $collection, field: $field)
				)
			);
			if ($fields !== []) {
				$out[$key] = $fields;
			}
		}

		if ($display === 'cards' && ($block['avatar'] ?? null) === true) {
			$out['avatar'] = true;
		}

		return $out;
	}//end lists()

	/**
	 * The numbers a display keeps: the bars' `max`, the chips' `lowBelow`.
	 *
	 * @param string               $display The display.
	 * @param array<string, mixed> $block   The declared block.
	 *
	 * @return array<string, int|float>
	 */
	private function numbers(string $display, array $block): array {
		$keys = ['bars' => 'max', 'chips' => 'lowBelow'];
		if (isset($keys[$display]) === false) {
			return [];
		}

		$value = ($block[$keys[$display]] ?? null);
		if ((is_int($value) === true || is_float($value) === true) && $value > 0 && $value <= 1000) {
			return [$keys[$display] => $value];
		}

		return [];
	}//end numbers()

	/**
	 * The line under the status pill per status value on rows: `statusNotes`,
	 * a map from a stored value to `{field, atField, template}`. A status with
	 * an entry reads its own name and moment ("Gezien door juf Esra om 8:12
	 * uur" while submitted); any other status keeps `statusNoteField` and
	 * `statusNoteAtField`. The template is the contributing app's own,
	 * translated by it; portaliq fills `{name}`, `{date}` and `{time}`.
	 *
	 * @param string                    $display    The display.
	 * @param array<string, mixed>      $block      The declared block.
	 * @param array<string, mixed>|null $collection The collection it reads, or null when unknown.
	 *
	 * @return array<string, array<string, array<string, string>>>
	 *
	 * @spec openspec/changes/rows-status-note-per-state/specs/portal-contribution-contract/spec.md#requirement-a-dated-row-may-say-a-different-note-per-status
	 */
	private function statusNotes(string $display, array $block, ?array $collection): array {
		if ($display !== 'rows' || is_array($block['statusNotes'] ?? null) === false) {
			return [];
		}

		$notes = [];
		foreach ($block['statusNotes'] as $value => $note) {
			$kept = $this->statusNote(note: $note, collection: $collection);
			if (is_string($value) === true && $value !== '' && $kept !== null) {
				$notes[$value] = $kept;
			}
		}

		if ($notes === []) {
			return [];
		}

		return ['statusNotes' => array_slice($notes, 0, self::MAX_TONES, true)];
	}//end statusNotes()

	/**
	 * One status value's note: its name field (required, projected), its
	 * moment field and its template (each kept only when valid).
	 *
	 * @param mixed                     $note       The declared note.
	 * @param array<string, mixed>|null $collection The collection it reads.
	 *
	 * @return array<string, string>|null The note, or null when it names no projected field.
	 *
	 * @spec openspec/changes/rows-status-note-per-state/specs/portal-contribution-contract/spec.md#requirement-a-dated-row-may-say-a-different-note-per-status
	 */
	private function statusNote(mixed $note, ?array $collection): ?array {
		if (is_array($note) === false || $this->projects(collection: $collection, field: ($note['field'] ?? null)) === false) {
			return null;
		}

		$kept = ['field' => $note['field']];
		if ($this->projects(collection: $collection, field: ($note['atField'] ?? null)) === true) {
			$kept['atField'] = $note['atField'];
		}

		$template = ($note['template'] ?? null);
		if (is_string($template) === true && trim($template) !== '' && mb_strlen($template) <= self::MAX_TEXT) {
			$kept['template'] = trim($template);
		}

		return $kept;
	}//end statusNote()

	/**
	 * Whether a field is one the collection projects. A collection without a
	 * field list projects everything, as elsewhere in the contract.
	 *
	 * @param array<string, mixed>|null $collection The collection.
	 * @param mixed                     $field      The field.
	 *
	 * @return bool
	 */
	private function projects(?array $collection, mixed $field): bool {
		if (is_string($field) === false || $field === '' || $collection === null) {
			return false;
		}

		$fields = ($collection['fields'] ?? null);
		return is_array($fields) === false || in_array($field, $fields, true) === true;
	}//end projects()
}//end class
