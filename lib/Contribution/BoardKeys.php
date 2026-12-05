<?php

/**
 * Portaliq Board Keys (zuiddrecht-resident-pages-match-the-boards)
 *
 * The keys a contribution declares to draw its resident pages the way the
 * Mijn Zuiddrecht boards draw them, kept apart from the older normalisers so
 * each stays readable. Every key is opt-in: a block or page that declares
 * none keeps the shape it had, so every other portal renders unchanged.
 *
 * - `cases`: `display: compact` (number left, tag right, title link, bar,
 *   one line under it), `showAll: true` (the link to every case beside the
 *   heading) and `yourTurn` (the turn values at which the tag reads the
 *   turn's words in the warning tone);
 * - `tasks` with `display: highlight`: a `tone` (`warning` or `info`) and
 *   `dueInLine: true` (the due day joins the sub line);
 * - `inbox`: `display: list` (a title and the day, no badge);
 * - `documents`: `upload: true` (an outlined button that adds a document),
 *   `groupBy`, `note`, `extraGroups` (media groups for the signed-in person)
 *   and `bulkDownload` (the words on the bundle button);
 * - `detail`: a `label` over the facts and `timeline: false`;
 * - `citizenCase`: `display: actions` (the closed window sentence as a
 *   notice, no status block, no documents section);
 * - a page `record`: `heading: record` (the record's name is the h1) and
 *   `under: cases` (the breadcrumb passes through Mijn zaken).
 *
 * A key that does not fit is dropped; the block keeps its older shape.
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
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-contribution-may-declare-the-board-displays
 */

declare(strict_types=1);

namespace OCA\Portaliq\Contribution;

/**
 * The board keys on blocks and pages, each kept only when well formed.
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-contribution-may-declare-the-board-displays
 */
class BoardKeys {

	/**
	 * The tones a highlight card may take besides its accent.
	 */
	private const HIGHLIGHT_TONES = ['warning', 'info'];

	/**
	 * How long a label over the facts may be.
	 */
	private const MAX_LABEL_LENGTH = 120;

	/**
	 * The longest note a documents block may carry.
	 */
	private const MAX_NOTE_LENGTH = 400;

	/**
	 * The authored sentences a documents block may carry: a note under the
	 * list, a line beside its heading and the words when it lists nothing.
	 */
	private const DOCUMENTS_TEXT_KEYS = ['note', 'subtitle', 'emptyLabel'];

	/**
	 * How many turn values a cases block may name.
	 */
	private const MAX_TURN_VALUES = 10;


	/**
	 * A cases block's board keys: `display: compact`, `showAll` and `yourTurn`.
	 *
	 * @param array<string, mixed> $block The declared block.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-contribution-may-declare-the-board-displays
	 */
	public function casesKeys(array $block): array {
		$out = [];
		if (($block['display'] ?? null) === 'compact') {
			$out['display'] = 'compact';
		}

		if (($block['showAll'] ?? null) === true) {
			$out['showAll'] = true;
		}

		$turns = $this->names(value: ($block['yourTurn'] ?? null), max: self::MAX_TURN_VALUES);
		if ($turns !== []) {
			$out['yourTurn'] = $turns;
		}

		return $out;
	}//end casesKeys()


	/**
	 * A tasks block's board key: `emptyNotice: true` (with nothing to do,
	 * the sentence is a notice in the ok tone, as the board draws it on the
	 * case page).
	 *
	 * @param array<string, mixed> $block The declared block.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-contribution-may-declare-the-board-displays
	 */
	public function tasksKeys(array $block): array {
		if (($block['emptyNotice'] ?? null) === true) {
			return ['emptyNotice' => true];
		}

		return [];
	}//end tasksKeys()


	/**
	 * A highlight tasks block's board keys: `tone` and `dueInLine`.
	 *
	 * @param array<string, mixed> $block The declared block.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-contribution-may-declare-the-board-displays
	 */
	public function highlightKeys(array $block): array {
		$out  = [];
		$tone = ($block['tone'] ?? null);
		if (is_string($tone) === true && in_array($tone, self::HIGHLIGHT_TONES, true) === true) {
			$out['tone'] = $tone;
		}

		if (($block['dueInLine'] ?? null) === true) {
			$out['dueInLine'] = true;
		}

		return $out;
	}//end highlightKeys()


	/**
	 * An inbox block's board key: `display: list`, or `display: recent`, the
	 * changes to the resident's records (board MyOverview, "Recent").
	 *
	 * @param array<string, mixed> $block The declared block.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-contribution-may-declare-the-board-displays
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-an-inbox-block-may-list-recent-changes-to-the-residents-records
	 */
	public function inboxKeys(array $block): array {
		$display = ($block['display'] ?? null);
		if ($display === 'list' || $display === 'recent') {
			return ['display' => $display];
		}

		return [];
	}//end inboxKeys()


	/**
	 * A documents block's board keys: `upload: true`, `groupBy`, `note`,
	 * `extraGroups`, `bulkDownload`, `subtitle` and `emptyLabel`.
	 *
	 * @param array<string, mixed> $block The declared block.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-contribution-may-declare-the-board-displays
	 * @spec openspec/changes/archive/2026-11-29-documents-grouped-per-record/tasks.md#task-1
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-documents-block-may-show-the-documents-of-every-record-it-can-read
	 */
	public function documentsKeys(array $block): array {
		$out = [];
		if (($block['upload'] ?? null) === true) {
			$out['upload'] = true;
		}

		// A heading per value of this row field, in the provider's order
		// (documents-grouped-per-record). Only a plain field name travels on.
		$groupBy = ($block['groupBy'] ?? null);
		if (is_string($groupBy) === true && preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $groupBy) === 1) {
			$out['groupBy'] = $groupBy;
		}

		// Groups of media for the signed-in person, read through OpenRegister's
		// own access checks (documents-grouped-per-record task 3).
		$extras = new DocumentsBlockExtras();
		$extra  = $extras->extraGroups(value: ($block['extraGroups'] ?? null));
		if ($extra !== []) {
			$out['extraGroups'] = $extra;
		}

		// The words on the bundle button; whether the button shows is the
		// collection's `documents.bundle` (ListBlockNormaliser).
		$bundle = $extras->bundleLabel(value: ($block['bulkDownload'] ?? null));
		if ($bundle !== '') {
			$out['bulkDownload'] = ['label' => $bundle];
		}

		return $out + $this->documentsTexts(block: $block);
	}//end documentsKeys()


	/**
	 * A documents block's authored sentences: under the list, beside the
	 * heading, and when there is nothing.
	 *
	 * @param array<string, mixed> $block The declared block.
	 *
	 * @return array<string, string>
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-documents-block-may-show-the-documents-of-every-record-it-can-read
	 */
	private function documentsTexts(array $block): array {
		$out = [];
		foreach (self::DOCUMENTS_TEXT_KEYS as $key) {
			$text = $this->shortText(value: ($block[$key] ?? null));
			if ($text !== '') {
				$out[$key] = $text;
			}
		}

		return $out;
	}//end documentsTexts()

	/**
	 * A trimmed text no longer than a note may be, or ''.
	 *
	 * @param mixed $value The declared value.
	 *
	 * @return string
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-documents-block-may-show-the-documents-of-every-record-it-can-read
	 */
	private function shortText(mixed $value): string {
		if (is_string($value) === false) {
			return '';
		}

		$text = trim($value);
		if (mb_strlen($text) > self::MAX_NOTE_LENGTH) {
			return '';
		}

		return $text;
	}//end shortText()


	/**
	 * A detail block's board keys: a `label` over the facts and `timeline: false`.
	 *
	 * @param array<string, mixed> $block The declared block.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-contribution-may-declare-the-board-displays
	 */
	public function detailKeys(array $block): array {
		$out   = [];
		$label = ($block['label'] ?? null);
		if (is_string($label) === true) {
			$label = trim($label);
			if ($label !== '' && mb_strlen($label) <= self::MAX_LABEL_LENGTH) {
				$out['label'] = $label;
			}
		}

		if (($block['timeline'] ?? null) === false) {
			$out['timeline'] = false;
		}

		$switches = $this->switches(declared: ($block['switches'] ?? null));
		if ($switches !== []) {
			$out['switches'] = $switches;
		}

		return $out;
	}//end detailKeys()

	/**
	 * A detail block's `switches`: at most eight `{field, on, off}`, each a
	 * name; the site resolves `on` and `off` against the collection's row
	 * actions.
	 *
	 * @param mixed $declared The declared switches.
	 *
	 * @return array<int, array{field: string, on: string, off: string}>
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-detail-card-may-draw-a-yes-no-field-as-a-switch
	 */
	private function switches(mixed $declared): array {
		if (is_array($declared) === false || array_is_list($declared) === false) {
			return [];
		}

		$out = [];
		foreach ($declared as $entry) {
			if (is_array($entry) === false) {
				continue;
			}

			$names = [];
			foreach (['field', 'on', 'off'] as $key) {
				$name = ($entry[$key] ?? null);
				if (is_string($name) === true && preg_match('/^[A-Za-z_][A-Za-z0-9_-]*$/', $name) === 1) {
					$names[$key] = $name;
				}
			}

			if (count($names) === 3) {
				$out[] = $names;
			}
		}

		return array_slice($out, 0, 8);
	}//end switches()


	/**
	 * A citizenCase block's board key: `display: actions` or `display: outcome`.
	 *
	 * @param array<string, mixed> $block The declared block.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-contribution-may-declare-the-board-displays
	 * @spec openspec/specs/citizen-writes-on-their-own-case/spec.md#requirement-a-case-page-may-place-the-outcome-as-its-own-block-req-coc-003
	 */
	public function citizenCaseKeys(array $block): array {
		$display = ($block['display'] ?? null);
		if ($display === 'actions' || $display === 'outcome') {
			return ['display' => $display];
		}

		return [];
	}//end citizenCaseKeys()


	/**
	 * A page record's board keys: `heading: record` and `under: cases`.
	 *
	 * @param array<string, mixed> $record The declared record.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-contribution-may-declare-the-board-displays
	 */
	public function recordKeys(array $record): array {
		$out = [];
		if (($record['heading'] ?? null) === 'record') {
			$out['heading'] = 'record';
		}

		if (($record['under'] ?? null) === 'cases') {
			$out['under'] = 'cases';
		}

		return $out;
	}//end recordKeys()


	/**
	 * The non-empty strings in a declared list, at most `max` of them.
	 *
	 * @param mixed $value The declared value.
	 * @param int   $max   How many to keep.
	 *
	 * @return array<int, string>
	 */
	private function names(mixed $value, int $max): array {
		if (is_array($value) === false) {
			return [];
		}

		$out = [];
		foreach ($value as $entry) {
			if (is_string($entry) === true && trim($entry) !== '') {
				$out[] = trim($entry);
			}
		}

		return array_slice(array_values(array_unique($out)), 0, $max);
	}//end names()

	/**
	 * The board keys of a detail card and of the case screen
	 * (zuiddrecht-resident-pages-match-the-boards); none for another block.
	 *
	 * @param array<string, mixed> $block The declared block.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-contribution-may-declare-the-board-displays
	 */
	public function keysOf(array $block): array {
		if ($block['type'] === 'detail') {
			return $this->detailKeys(block: $block);
		}

		if ($block['type'] === 'citizenCase') {
			return $this->citizenCaseKeys(block: $block);
		}

		return [];
	}//end keysOf()
}//end class
