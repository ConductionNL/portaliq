<?php

/**
 * Portaliq Portal Block Layout
 *
 * How a portal draws the blocks an app contributes to the own area: a
 * display the block type knows (the steps as bars), its own heading,
 * optionally per language, and where the block stands on the page (`top`
 * across the width, `main`, or `aside` in a side column), in which order it
 * stands (`order`) and whether it stands at all (`hidden`). The block is named
 * by its type and collection id (empty for a block without a collection, a
 * start tile), and optionally by the app that contributes it, the page it
 * stands on, the display the app gave it (`blockDisplay`) and whether it gathers several rows' papers in one card
 * (`blockTogether`). The app's page stays generic; the portal lays it out the way its own
 * boards do. An entry without a type or collection, or with nothing to
 * change, is left out; an unknown display or place is dropped.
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
 * Holds a portal's block layout to a fixed shape.
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-lay-out-the-blocks-an-app-contributes
 */
class PortalBlockLayout {

	/**
	 * At most this many entries reach the site.
	 */
	public const MAX = 24;

	/**
	 * Where a block may stand.
	 */
	public const PLACES = ['top', 'main', 'aside'];

	/**
	 * The displays a portal may give a block, per block type.
	 *
	 * @spec openspec/changes/collection-row-pairs/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-draw-a-collection-row-as-label-and-value-pairs
	 */
	public const DISPLAYS = [
		'steps' => ['list', 'bars', 'highlight'],
		'cases' => ['folder', 'compact', 'row'],
		// A row as label and value pairs (collection-row-pairs, board conduction/PtEnvironment).
		'collection' => ['list', 'pairs'],
		// The facts as label-over-value pairs in two columns (detail-facts-as-pairs, board kvk/PtStatus).
		'detail'     => ['pairs'],
		// The tasks as a checklist with ticked rows (tasks-checklist-display, board kvk/PtStatus).
		'tasks'      => ['checklist'],
		// The messages as a conversation, each with its sender's mark, name, organisation and moment (board conduction/PtTicket).
		'messages'   => ['conversation'],
	];

	/**
	 * The highest `order` an entry may give.
	 */
	public const MAX_ORDER = 99;

	private const LABEL_LENGTH = 80;

	/**
	 * The entries in a fixed shape, in the portal's order.
	 *
	 * @param mixed $layout The portal's `blockLayout`.
	 *
	 * @return array<int, array<string, mixed>> The entries.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-lay-out-the-blocks-an-app-contributes
	 */
	public function project(mixed $layout): array {
		if (is_array($layout) === false || array_is_list($layout) === false) {
			return [];
		}

		$out = [];
		foreach ($layout as $entry) {
			$one = $this->entry(entry: $entry);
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
	 * One entry in a fixed shape, or null when it names no block or changes nothing.
	 *
	 * @param mixed $entry The entry as stored.
	 *
	 * @return array<string, mixed>|null The entry.
	 */
	private function entry(mixed $entry): ?array {
		if (is_array($entry) === false) {
			return null;
		}

		$names = $this->names(entry: $entry);
		if ($names === null) {
			return null;
		}

		$changes = array_merge(
			$this->drawing(entry: $entry, type: (string) $names['type']),
			$this->headings(entry: $entry),
		);
		if ($changes === []) {
			return null;
		}

		return array_merge($names, $changes);
	}//end entry()

	/**
	 * The names of the block an entry lays out: its type and collection (empty
	 * for a block without one), and the app, the page, the app's display and
	 * whether the block gathers several rows in one card (`blockTogether`, a
	 * real boolean only) when the entry names them; null without a type or
	 * with a malformed collection.
	 *
	 * @param array<string, mixed> $entry The entry as stored.
	 *
	 * @return array<string, string|bool>|null The names.
	 */
	private function names(array $entry): ?array {
		$name       = '/^[A-Za-z][A-Za-z0-9_-]*$/';
		$type       = $this->text(value: ($entry['type'] ?? ''));
		$collection = $this->text(value: ($entry['collection'] ?? ''));
		if ($this->validNames(type: $type, collection: $collection, pattern: $name) === false) {
			return null;
		}

		$out = ['type' => $type, 'collection' => $collection];
		$optional = ['app' => '/^[a-z][a-z0-9_]*$/', 'page' => $name, 'blockDisplay' => $name];
		foreach ($optional as $key => $pattern) {
			$value = $this->text(value: ($entry[$key] ?? ''));
			if (preg_match($pattern, $value) === 1) {
				$out[$key] = $value;
			}
		}

		if (is_bool($entry['blockTogether'] ?? null) === true) {
			$out['blockTogether'] = $entry['blockTogether'];
		}

		return $out;
	}//end names()

	/**
	 * Whether the type is a name and the collection is empty or a name.
	 *
	 * @param string $type       The block type.
	 * @param string $collection The collection, may be empty.
	 * @param string $pattern    The name pattern.
	 *
	 * @return bool
	 */
	private function validNames(string $type, string $collection, string $pattern): bool {
		if (preg_match($pattern, $type) !== 1) {
			return false;
		}

		return $collection === '' || preg_match($pattern, $collection) === 1;
	}//end validNames()

	/**
	 * How and where the block draws: a display its type knows and a known place.
	 *
	 * @param array<string, mixed> $entry The entry as stored.
	 * @param string               $type  The block type.
	 *
	 * @return array<string, mixed> The display, place, order, hidden, a cases block's open and a tasks block's drafts, each only when known.
	 */
	private function drawing(array $entry, string $type): array {
		$out     = [];
		$display = ($entry['display'] ?? null);
		if (in_array($display, (self::DISPLAYS[$type] ?? []), true) === true) {
			$out['display'] = $display;
		}

		$place = ($entry['place'] ?? null);
		if (in_array($place, self::PLACES, true) === true) {
			$out['place'] = $place;
		}

		$order = ($entry['order'] ?? null);
		if (is_int($order) === true && $order >= 0 && $order <= self::MAX_ORDER) {
			$out['order'] = $order;
		}

		$typed = new PortalBlockLayoutTyped(text: $this->text(...), labels: $this->labels(...));

		return array_merge($out, $this->shown(entry: $entry, type: $type), $typed->forEntry(entry: $entry, type: $type));
	}//end drawing()

	/**
	 * What the block leaves out or adds: hidden, without its heading, or with
	 * a count after an inbox or cases block's all-link.
	 *
	 * @param array<string, mixed> $entry The entry as stored.
	 * @param string               $type  The block type.
	 *
	 * @return array<string, bool> The hidden, heading and allCount, each only when set.
	 */
	private function shown(array $entry, string $type): array {
		$out = [];
		if (($entry['hidden'] ?? false) === true) {
			$out['hidden'] = true;
		}

		// A block without its heading (board rijkshuisstijl/PtOverview).
		if (($entry['heading'] ?? null) === false) {
			$out['heading'] = false;
		}

		// The count after an inbox or cases block's all-link (board
		// rijkshuisstijl/PtOverview: 'Alle berichten (14)', 'Alle zaken (5)').
		if (in_array($type, ['inbox', 'cases'], true) === true && ($entry['allCount'] ?? null) === true) {
			$out['allCount'] = true;
		}

		return $out;
	}//end shown()

	/**
	 * The block's heading and its item line, each also per language.
	 *
	 * @param array<string, mixed> $entry The entry as stored.
	 *
	 * @return array<string, mixed> The label, labels, line and lines, each only when set.
	 */
	private function headings(array $entry): array {
		$out   = [];
		$label = $this->text(value: ($entry['label'] ?? ''));
		if ($label !== '') {
			$out['label'] = $label;
		}

		$labels = $this->labels(labels: ($entry['labels'] ?? null));
		if ($labels !== []) {
			$out['labels'] = $labels;
		}

		// A line under each item's title, filled from its record ("{identifier} · ingediend {startDate}").
		$line = $this->text(value: ($entry['line'] ?? ''));
		if ($line !== '') {
			$out['line'] = $line;
		}

		$lines = $this->labels(labels: ($entry['lines'] ?? null));
		if ($lines !== []) {
			$out['lines'] = $lines;
		}

		return $out;
	}//end headings()

	/**
	 * The heading per language code, each a non-empty text.
	 *
	 * @param mixed $labels The labels as stored.
	 *
	 * @return array<string, string> The labels.
	 */
	private function labels(mixed $labels): array {
		if (is_array($labels) === false) {
			return [];
		}

		$out = [];
		foreach ($labels as $locale => $label) {
			if (is_string($locale) === false || preg_match('/^[a-z]{2}(-[A-Za-z]{2})?$/', $locale) !== 1) {
				continue;
			}

			$text = $this->text(value: $label);
			if ($text !== '') {
				$out[$locale] = $text;
			}
		}

		return $out;
	}//end labels()

	/**
	 * A scalar as trimmed text of at most the label length.
	 *
	 * @param mixed $value The value.
	 *
	 * @return string The text, or ''.
	 */
	private function text(mixed $value): string {
		if (is_scalar($value) === false) {
			return '';
		}

		return mb_substr(trim((string) $value), 0, self::LABEL_LENGTH);
	}//end text()
}//end class
