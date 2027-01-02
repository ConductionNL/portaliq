<?php

/**
 * Portaliq Row Status Keys
 *
 * The status keys of a rows or cards block: `statusTones` (a tone per
 * status value), `statusLabels` (the words per status value) and, on rows,
 * `statusNotes` (a note per status value, from a projected field).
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
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-rows-block-may-name-the-words-of-its-status
 */

declare(strict_types=1);

namespace OCA\Portaliq\Contribution;

use Closure;

/**
 * Keeps a display block's status keys in shape. Built by DisplayKeys.
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-rows-block-may-name-the-words-of-its-status
 */
final class RowStatusKeys {
	/**
	 * The tones a status pill may take.
	 */
	private const TONES = ['neutral', 'success', 'warning', 'error'];

	/**
	 * The most status values one block may give a tone.
	 */
	private const MAX_TONES = 20;

	/**
	 * The longest status label or note template.
	 */
	private const MAX_TEXT = 80;

	/**
	 * Constructor.
	 *
	 * @param Closure(?array, mixed): bool $projects Whether the collection projects a field.
	 */
	public function __construct(
		private readonly Closure $projects,
	) {
	}//end __construct()

	/**
	 * The block's status tones, labels and notes that fit its display.
	 *
	 * @param string                    $display    The block's display.
	 * @param array<string, mixed>      $block      The declared block.
	 * @param array<string, mixed>|null $collection The block's collection.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-rows-block-may-name-the-words-of-its-status
	 */
	public function keys(string $display, array $block, ?array $collection): array {
		return $this->tones(display: $display, block: $block)
			+ $this->statusLabels(display: $display, block: $block)
			+ $this->statusNotes(display: $display, block: $block, collection: $collection);
	}//end keys()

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
		if ($this->declaresMap(display: $display, block: $block, key: 'statusTones') === false) {
			return [];
		}

		$tones = array_filter(
			$block['statusTones'],
			fn (mixed $tone, int|string $value): bool => $this->isStatusValue(value: $value) === true && in_array($tone, self::TONES, true) === true,
			ARRAY_FILTER_USE_BOTH
		);
		if ($tones === []) {
			return [];
		}

		return ['statusTones' => array_slice($tones, 0, self::MAX_TONES, true)];
	}//end tones()

	/**
	 * Whether a rows or cards block declares a map under a key.
	 *
	 * @param string               $display The display.
	 * @param array<string, mixed> $block   The declared block.
	 * @param string               $key     The block key.
	 *
	 * @return bool
	 */
	private function declaresMap(string $display, array $block, string $key): bool {
		return in_array($display, ['rows', 'cards'], true) === true && is_array($block[$key] ?? null) === true;
	}//end declaresMap()

	/**
	 * Whether a stored status value is a non-empty string.
	 *
	 * @param int|string $value The stored status value.
	 *
	 * @return bool
	 */
	private function isStatusValue(int|string $value): bool {
		return is_string($value) === true && $value !== '';
	}//end isStatusValue()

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
		if ($this->declaresMap(display: $display, block: $block, key: 'statusLabels') === false) {
			return [];
		}

		$labels = array_filter(
			$block['statusLabels'],
			fn (mixed $label, int|string $value): bool => $this->isStatusLabel(value: $value, label: $label),
			ARRAY_FILTER_USE_BOTH
		);
		if ($labels === []) {
			return [];
		}

		return ['statusLabels' => array_slice(array_map('trim', $labels), 0, self::MAX_TONES, true)];
	}//end statusLabels()

	/**
	 * Whether a status value and its words may be kept: a non-empty value and
	 * non-blank words of at most MAX_TEXT characters.
	 *
	 * @param int|string $value The stored status value.
	 * @param mixed      $label The words as declared.
	 *
	 * @return bool
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-rows-block-may-name-the-words-of-its-status
	 */
	private function isStatusLabel(int|string $value, mixed $label): bool {
		return is_string($value) === true && $value !== '' && is_string($label) === true
			&& trim($label) !== '' && mb_strlen($label) <= self::MAX_TEXT;
	}//end isStatusLabel()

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
		$notes = array_filter(
			array_map(
				fn (mixed $note): ?array => $this->statusNote(note: $note, collection: $collection),
				$this->declaredNotes(display: $display, block: $block)
			),
			fn (?array $kept, int|string $value): bool => $kept !== null && $this->isStatusValue(value: $value) === true,
			ARRAY_FILTER_USE_BOTH
		);
		if ($notes === []) {
			return [];
		}

		return ['statusNotes' => array_slice($notes, 0, self::MAX_TONES, true)];
	}//end statusNotes()

	/**
	 * The notes a rows block declares, or none on any other display.
	 *
	 * @param string               $display The display.
	 * @param array<string, mixed> $block   The declared block.
	 *
	 * @return array<int|string, mixed>
	 */
	private function declaredNotes(string $display, array $block): array {
		$declared = ($block['statusNotes'] ?? null);
		if ($display !== 'rows' || is_array($declared) === false) {
			return [];
		}

		return $declared;
	}//end declaredNotes()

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
		if (is_array($note) === false || ($this->projects)($collection, ($note['field'] ?? null)) === false) {
			return null;
		}

		return ['field' => $note['field']] + $this->optionalNoteKeys(note: $note, collection: $collection);
	}//end statusNote()

	/**
	 * The moment field and template of a note, each kept only when valid.
	 *
	 * @param array<string, mixed>      $note       The declared note.
	 * @param array<string, mixed>|null $collection The collection it reads.
	 *
	 * @return array<string, string>
	 */
	private function optionalNoteKeys(array $note, ?array $collection): array {
		$kept = [];
		if (($this->projects)($collection, ($note['atField'] ?? null)) === true) {
			$kept['atField'] = $note['atField'];
		}

		if ($this->isText(text: ($note['template'] ?? null)) === true) {
			$kept['template'] = trim($note['template']);
		}

		return $kept;
	}//end optionalNoteKeys()

	/**
	 * Whether a value is non-blank text of at most MAX_TEXT characters.
	 *
	 * @param mixed $text The declared text.
	 *
	 * @return bool
	 */
	private function isText(mixed $text): bool {
		return is_string($text) === true && trim($text) !== '' && mb_strlen($text) <= self::MAX_TEXT;
	}//end isText()
}//end class
