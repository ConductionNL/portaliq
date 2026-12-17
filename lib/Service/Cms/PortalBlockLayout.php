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
	 */
	public const DISPLAYS = [
		'steps' => ['list', 'bars', 'highlight'],
		'cases' => ['folder', 'compact', 'row'],
		'collection' => ['list'],
		// The facts as label-over-value pairs in two columns (detail-facts-as-pairs, board kvk/PtStatus).
		'detail'     => ['pairs'],
		// The tasks as a checklist with ticked rows (tasks-checklist-display, board kvk/PtStatus).
		'tasks'      => ['checklist'],
	];

	/**
	 * The highest `order` an entry may give.
	 */
	public const MAX_ORDER = 99;

	private const LABEL_LENGTH = 80;

	/**
	 * At most this many values in a detail block's `opensRow`.
	 */
	private const MAX_OPENS_ROW_VALUES = 20;

	/**
	 * The block types whose one button a layout may switch off, by the key
	 * that switches it off.
	 */
	private const BUTTONS_OFF = [
		'documents'   => 'upload',
		'citizenCase' => 'withdraw',
	];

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
		if (preg_match($name, $type) !== 1 || ($collection !== '' && preg_match($name, $collection) !== 1)) {
			return null;
		}

		$out = ['type' => $type, 'collection' => $collection];
		$app = $this->text(value: ($entry['app'] ?? ''));
		if (preg_match('/^[a-z][a-z0-9_]*$/', $app) === 1) {
			$out['app'] = $app;
		}

		$page = $this->text(value: ($entry['page'] ?? ''));
		if (preg_match($name, $page) === 1) {
			$out['page'] = $page;
		}

		$blockDisplay = $this->text(value: ($entry['blockDisplay'] ?? ''));
		if (preg_match($name, $blockDisplay) === 1) {
			$out['blockDisplay'] = $blockDisplay;
		}

		if (is_bool($entry['blockTogether'] ?? null) === true) {
			$out['blockTogether'] = $entry['blockTogether'];
		}

		return $out;
	}//end names()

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

		return array_merge($out, $this->shown(entry: $entry, type: $type), $this->typed(entry: $entry, type: $type));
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
	 * What only one block type takes: a cases block's open-only filter, kept
	 * only as a real boolean, a tasks block's `drafts` (it also lists the
	 * resident's unfinished forms), kept only as true, and a detail block's
	 * `opensRow` (the row it shows before the resident picks one).
	 *
	 * @param array<string, mixed> $entry The entry as stored.
	 * @param string               $type  The block type.
	 *
	 * @return array<string, mixed> The open, drafts or opensRow, each only when kept.
	 */
	private function typed(array $entry, string $type): array {
		if ($type === 'cases' && is_bool($entry['open'] ?? null) === true) {
			return ['open' => $entry['open']];
		}

		if ($type === 'tasks') {
			return $this->tasksTyped(entry: $entry);
		}

		// A documents block without its add button (board kvk/PtStatus), a
		// case block without its withdraw button (board rijkshuisstijl/PtCase
		// words the right to withdraw inside Uw rechten).
		$button = (self::BUTTONS_OFF[$type] ?? null);
		if ($button !== null && ($entry[$button] ?? null) === false) {
			return [$button => false];
		}

		// A steps block that draws only the steps reached so far, with a count
		// line beside its heading (board kvk/PtStatus '5 van 5 stappen klaar').
		if ($type === 'steps') {
			return $this->stepsReached(entry: $entry);
		}

		if ($type === 'detail') {
			return array_merge(
				$this->opensRow(when: ($entry['opensRow'] ?? null)),
				$this->headingLink(link: ($entry['link'] ?? null)),
				$this->omitted(omit: ($entry['omit'] ?? null)),
				(new PortalBlockLayoutFacts())->forEntry(entry: $entry)
			);
		}

		// A collection table drawn as a list: how its rows read (board zuidwaard/PtInvoices),
		// and the tabs over it; an action block's form behind its button.
		return $this->ticketList(entry: $entry, type: $type);
	}//end typed()

	/**
	 * What a tasks block takes: the unfinished forms too (`drafts`, kept only
	 * as true), a highlight card's button as the secondary one and the rows a
	 * checklist ticks (`doneWhen`, tasks-checklist-display).
	 *
	 * @param array<string, mixed> $entry The entry as stored.
	 *
	 * @return array<string, mixed> The drafts, button and doneWhen, each only when kept.
	 */
	private function tasksTyped(array $entry): array {
		$out = [];
		if (($entry['drafts'] ?? null) === true) {
			$out['drafts'] = true;
		}

		// A highlight card's button as the secondary one (rijkshuisstijl/PtOverview).
		if (($entry['button'] ?? null) === 'secondary') {
			$out['button'] = 'secondary';
		}

		$done = $this->opensRow(when: ($entry['doneWhen'] ?? null));
		if ($done !== []) {
			$out['doneWhen'] = $done['opensRow'];
		}

		return $out;
	}//end tasksTyped()

	/**
	 * A collection table's rows read as a list and its tabs with their counts, or an
	 * action block whose form waits behind its button (board conduction/PtTickets:
	 * the list first, with Open, Wacht op jou, Opgelost and Alles, the form behind
	 * 'Nieuw ticket').
	 *
	 * @param array<string, mixed> $entry The entry as stored.
	 * @param string               $type  The block type.
	 *
	 * @return array<string, mixed> The rows, tabs, behindButton or form, each only when kept.
	 */
	private function ticketList(array $entry, string $type): array {
		if ($type === 'collection') {
			return array_merge(
				(new PortalBlockLayoutRows())->forEntry(entry: $entry),
				(new PortalBlockLayoutTabs())->forEntry(entry: $entry),
				(new PortalBlockLayoutSearch())->forEntry(entry: $entry)
			);
		}

		if ($type !== 'action') {
			return [];
		}

		// An action block's form in the portal's own steps and words (board conduction/PtRequest).
		$form = (new PortalBlockLayoutForm())->forEntry(entry: $entry);
		if (($entry['behindButton'] ?? null) === true) {
			return array_merge(['behindButton' => true], $form);
		}

		return $form;
	}//end ticketList()

	/**
	 * A detail block's `opensRow`: the field and the values of the row it
	 * shows before the resident picks one, kept only as a field name and a
	 * non-empty list of at most twenty strings, numbers or booleans.
	 *
	 * @param mixed $when The condition as stored.
	 *
	 * @return array<string, array<string, mixed>> The opensRow, or empty.
	 */
	private function opensRow(mixed $when): array {
		if (is_array($when) === false || is_array($when['in'] ?? null) === false) {
			return [];
		}

		$field = $this->text(value: ($when['field'] ?? ''));
		if (preg_match('/^[A-Za-z][A-Za-z0-9_]*$/', $field) !== 1) {
			return [];
		}

		$values = array_values(
			array_filter(
				$when['in'],
				static fn (mixed $value): bool => is_string($value) === true || is_int($value) === true || is_bool($value) === true
			)
		);
		if ($values === [] || count($values) > self::MAX_OPENS_ROW_VALUES) {
			return [];
		}

		return ['opensRow' => ['field' => $field, 'in' => $values]];
	}//end opensRow()

	/**
	 * A steps block's `reached` (kept only as true) and its count line
	 * (`count`, per language in `counts`), a template with `{done}` and
	 * `{total}`.
	 *
	 * @param array<string, mixed> $entry The entry as stored.
	 *
	 * @return array<string, mixed> The reached, count and counts, each only when set.
	 */
	private function stepsReached(array $entry): array {
		$out = [];
		if (($entry['reached'] ?? null) === true) {
			$out['reached'] = true;
		}

		$count = $this->text(value: ($entry['count'] ?? ''));
		if ($count !== '') {
			$out['count'] = $count;
		}

		$counts = $this->labels(labels: ($entry['counts'] ?? null));
		if ($counts !== []) {
			$out['counts'] = $counts;
		}

		return $out;
	}//end stepsReached()

	/**
	 * A detail block's heading link (board kvk/PtStatus 'Al je gegevens'):
	 * kept only with a label and an in-site route ('/...', not '//...').
	 *
	 * @param mixed $link The link as stored.
	 *
	 * @return array<string, array<string, mixed>> The link, or empty.
	 */
	private function headingLink(mixed $link): array {
		if (is_array($link) === false) {
			return [];
		}

		$route = $this->text(value: ($link['route'] ?? ''));
		$label = $this->text(value: ($link['label'] ?? ''));
		if ($label === '' || str_starts_with($route, '/') === false || str_starts_with($route, '//') === true) {
			return [];
		}

		$out    = ['label' => $label, 'route' => $route];
		$labels = $this->labels(labels: ($link['labels'] ?? null));
		if ($labels !== []) {
			$out['labels'] = $labels;
		}

		return ['link' => $out];
	}//end headingLink()

	/**
	 * The fields a detail block leaves out (`omit`): field names only, each
	 * once, at most twenty.
	 *
	 * @param mixed $omit The list as stored.
	 *
	 * @return array<string, array<int, string>> The omit list, or empty.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-leave-fields-out-of-a-detail-block
	 */
	private function omitted(mixed $omit): array {
		if (is_array($omit) === false) {
			return [];
		}

		$names = [];
		foreach ($omit as $name) {
			if (is_string($name) === true && preg_match('/^[A-Za-z_][A-Za-z0-9_]{0,79}$/', $name) === 1 && in_array($name, $names, true) === false) {
				$names[] = $name;
			}
		}

		if ($names === []) {
			return [];
		}

		return ['omit' => array_slice($names, 0, 20)];
	}//end omitted()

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
