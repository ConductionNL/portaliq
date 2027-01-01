<?php

/**
 * Portaliq Portal Block Layout Typed
 *
 * What only one block type takes in a portal's block layout: a cases
 * block's open filter, a tasks block's drafts, button and done rows, a
 * switched-off button, a steps block's reached steps, a detail block's
 * opened row, heading link, omitted fields and facts, and a collection or
 * action block's own keys.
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

use Closure;

/**
 * Keeps a layout entry's type-specific keys in shape. Built by PortalBlockLayout.
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-lay-out-the-blocks-an-app-contributes
 */
final class PortalBlockLayoutTyped {
	/**
	 * A field name a block may pick or leave out: a property name, or one of the
	 * envelope moments a collection may project (`@self.updated`, `@self.created`).
	 *
	 * @var string
	 */
	private const FIELD_NAME = '/^(?:[A-Za-z_][A-Za-z0-9_]{0,79}|@self\.(?:updated|created))$/';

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
	 * Constructor.
	 *
	 * @param Closure(mixed): string                $text   A scalar as trimmed, capped text.
	 * @param Closure(mixed): array<string, string> $labels Texts per language.
	 */
	public function __construct(
		private readonly Closure $text,
		private readonly Closure $labels,
	) {
	}//end __construct()

	/**
	 * What only one block type takes: a cases block's open-only filter, kept
	 * only as a real boolean, a tasks block's `drafts` (it also lists the
	 * resident's unfinished forms), kept only as true, and a detail block's
	 * `opensRow` (the row it shows before the resident picks one) and its own
	 * words per value (`valueLabels`, board conduction/PtTicket 'P2').
	 *
	 * @param array<string, mixed> $entry The entry as stored.
	 * @param string               $type  The block type.
	 *
	 * @return array<string, mixed> The open, drafts or opensRow, each only when kept.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-lay-out-the-blocks-an-app-contributes
	 */
	public function forEntry(array $entry, string $type): array {
		return match ($type) {
			'cases'  => $this->casesTyped(entry: $entry),
			'tasks'  => $this->tasksTyped(entry: $entry),
			// A steps block that draws only the steps reached so far, with a count
			// line beside its heading (board kvk/PtStatus '5 van 5 stappen klaar').
			'steps'  => $this->stepsReached(entry: $entry),
			'detail' => $this->detailTyped(entry: $entry),
			default  => $this->buttonOffOrList(entry: $entry, type: $type),
		};
	}//end forEntry()

	/**
	 * What a cases block takes: its open-only filter, kept only as a real
	 * boolean; without one it keeps nothing.
	 *
	 * @param array<string, mixed> $entry The entry as stored.
	 *
	 * @return array<string, bool> The open filter, or empty.
	 */
	private function casesTyped(array $entry): array {
		if (is_bool($entry['open'] ?? null) === true) {
			return ['open' => $entry['open']];
		}

		return [];
	}//end casesTyped()

	/**
	 * What a detail block takes: the row it opens, its heading link, the
	 * fields it leaves out or keeps, its copy flags, facts and value labels.
	 *
	 * @param array<string, mixed> $entry The entry as stored.
	 *
	 * @return array<string, mixed> The detail options, each only when kept.
	 */
	private function detailTyped(array $entry): array {
		return array_merge(
			$this->opensRow(when: ($entry['opensRow'] ?? null)),
			$this->headingLink(link: ($entry['link'] ?? null)),
			$this->omitted(omit: ($entry['omit'] ?? null)),
			$this->omitted(omit: ($entry['only'] ?? null), key: 'only'),
			self::copyFlags(entry: $entry),
			(new PortalBlockLayoutFacts())->forEntry(entry: $entry),
			(new PortalBlockLayoutValueLabels())->forEntry(entry: $entry)
		);
	}//end detailTyped()

	/**
	 * A block with a button it may go without, else a collection block.
	 *
	 * A documents block without its add button (board kvk/PtStatus), a case
	 * block without its withdraw button (board rijkshuisstijl/PtCase words the
	 * right to withdraw inside Uw rechten). Any other block is a collection
	 * table drawn as a list: how its rows read (board zuidwaard/PtInvoices),
	 * and the tabs over it; an action block's form behind its button.
	 *
	 * @param array<string, mixed> $entry The entry as stored.
	 * @param string               $type  The block type.
	 *
	 * @return array<string, mixed> The button switched off, or the list options.
	 */
	private function buttonOffOrList(array $entry, string $type): array {
		$button = (self::BUTTONS_OFF[$type] ?? null);
		if ($button !== null && ($entry[$button] ?? null) === false) {
			return [$button => false];
		}

		return $this->ticketList(entry: $entry, type: $type);
	}//end buttonOffOrList()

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
	 * @return array<string, mixed> The rows, tabs, search, columns, behindButton or form, each only when kept.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-lay-out-the-blocks-an-app-contributes
	 */
	private function ticketList(array $entry, string $type): array {
		if ($type === 'collection') {
			return $this->collectionTable(entry: $entry);
		}

		// A record's history: a messages block's conversation, a timeline block's lifecycle.
		if ($type === 'messages' || $type === 'timeline') {
			return (new PortalBlockLayoutHistory(text: $this->text, labels: $this->labels))->forEntry(entry: $entry, type: $type);
		}

		if ($type !== 'action') {
			return [];
		}

		return self::actionForm(entry: $entry);
	}//end ticketList()

	/**
	 * An action block's form in the portal's own steps and words (board
	 * conduction/PtRequest), and whether it sits behind a button.
	 *
	 * @param array<string, mixed> $entry The entry as stored.
	 *
	 * @return array<string, mixed> The form, with behindButton only when kept.
	 */
	private static function actionForm(array $entry): array {
		$form = (new PortalBlockLayoutForm())->forEntry(entry: $entry);
		if (($entry['behindButton'] ?? null) === true) {
			return array_merge(['behindButton' => true], $form);
		}

		return $form;
	}//end actionForm()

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

		$field = ($this->text)(($when['field'] ?? ''));
		if (preg_match('/^[A-Za-z][A-Za-z0-9_]*$/', $field) !== 1) {
			return [];
		}

		$values = $this->opensValues(values: $when['in']);
		if ($values === []) {
			return [];
		}

		return ['opensRow' => ['field' => $field, 'in' => $values]];
	}//end opensRow()

	/**
	 * The strings, numbers and booleans of a list, or [] when there are none or more than the cap.
	 *
	 * @param array<mixed> $values The list as stored.
	 *
	 * @return list<mixed> The kept values.
	 */
	private function opensValues(array $values): array {
		$kept = array_values(
			array_filter(
				$values,
				static fn (mixed $value): bool => is_string($value) === true || is_int($value) === true || is_bool($value) === true
			)
		);
		if ($kept === [] || count($kept) > self::MAX_OPENS_ROW_VALUES) {
			return [];
		}

		return $kept;
	}//end opensValues()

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

		$count = ($this->text)(($entry['count'] ?? ''));
		if ($count !== '') {
			$out['count'] = $count;
		}

		$counts = ($this->labels)(($entry['counts'] ?? null));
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

		$route = ($this->text)(($link['route'] ?? ''));
		$label = ($this->text)(($link['label'] ?? ''));
		if ($label === '' || str_starts_with($route, '/') === false || str_starts_with($route, '//') === true) {
			return [];
		}

		$out    = ['label' => $label, 'route' => $route];
		$labels = ($this->labels)(($link['labels'] ?? null));
		if ($labels !== []) {
			$out['labels'] = $labels;
		}

		return ['link' => $out];
	}//end headingLink()

	/**
	 * Keeps `besideRecord` on a collection entry: the list stays beside an
	 * opened record (board commonground/PtTickets).
	 *
	 * @param array<string, mixed> $entry The entry as stored.
	 *
	 * @return array<string, bool> `besideRecord` when it is true, else nothing.
	 *
	 * @spec openspec/changes/list-beside-open-record/specs/portal-contribution-contract/spec.md
	 */
	private function besideRecordOf(array $entry): array {
		if (($entry['besideRecord'] ?? null) === true) {
			return ['besideRecord' => true];
		}

		return [];
	}//end besideRecordOf()

	/**
	 * A collection table's rows, tabs, search field, filters, export button, paging, foot line, words per value and picked columns.
	 *
	 * @param array<string, mixed> $entry The entry as stored.
	 *
	 * @return array<string, mixed> The rows, tabs, search, filters, export, paging, foot, words per value and columns, each only when kept.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-lay-out-the-blocks-an-app-contributes
	 */
	private function collectionTable(array $entry): array {
		return array_merge(
			$this->besideRecordOf(entry: $entry),
			(new PortalBlockLayoutRows())->forEntry(entry: $entry),
			(new PortalBlockLayoutTabs())->forEntry(entry: $entry),
			(new PortalBlockLayoutSearch())->forEntry(entry: $entry),
			(new PortalBlockLayoutFilters())->forEntry(entry: $entry),
			(new PortalBlockLayoutSearch())->forEntry(entry: $entry, key: 'export'),
			(new PortalBlockLayoutPaging())->forEntry(entry: $entry),
			(new PortalBlockLayoutFoot())->forEntry(entry: $entry),
			(new PortalBlockLayoutValueLabels())->forEntry(entry: $entry),
			(new PortalBlockLayoutColumns())->forEntry(entry: $entry)
		);
	}//end collectionTable()

	/**
	 * The fields a detail block leaves out (`omit`) or keeps (`only`): field
	 * names only, each once, at most twenty.
	 *
	 * @param mixed  $omit The names as stored.
	 * @param string $key  The key the kept names go under: `omit`, or `only` for the fields a block keeps.
	 *
	 * @return array<string, array<int, string>> The name list, or empty.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-leave-fields-out-of-a-detail-block
	 */
	private function omitted(mixed $omit, string $key = 'omit'): array {
		if (is_array($omit) === false) {
			return [];
		}

		$names = [];
		foreach ($omit as $name) {
			if (self::isNewFieldName(name: $name, names: $names) === true) {
				$names[] = $name;
			}
		}

		if ($names === []) {
			return [];
		}

		return [$key => array_slice($names, 0, 20)];
	}//end omitted()

	/**
	 * A detail block's copy flags, each kept only as true: `again` draws one
	 * more copy of the block it matches, `quietWhenNoFacts` leaves a card
	 * with no fact out (board conduction/PtTicket 'Hoort bij').
	 *
	 * @param array<string, mixed> $entry The entry as stored.
	 *
	 * @return array<string, bool> The kept flags.
	 *
	 * @spec openspec/changes/ticket-page-matches-board/specs/portal-contribution-contract/spec.md
	 */
	private static function copyFlags(array $entry): array {
		$out = [];
		foreach (['again', 'quietWhenNoFacts'] as $flag) {
			if (($entry[$flag] ?? null) === true) {
				$out[$flag] = true;
			}
		}

		return $out;
	}//end copyFlags()

	/**
	 * Whether a value is a field name that is not in the list yet.
	 *
	 * @param mixed              $name  The candidate.
	 * @param array<int, string> $names The names kept so far.
	 *
	 * @return bool
	 */
	private static function isNewFieldName(mixed $name, array $names): bool {
		return is_string($name) === true && preg_match(self::FIELD_NAME, $name) === 1 && in_array($name, $names, true) === false;
	}//end isNewFieldName()
}//end class
