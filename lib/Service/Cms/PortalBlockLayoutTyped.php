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
				(new PortalBlockLayoutFacts())->forEntry(entry: $entry),
				(new PortalBlockLayoutValueLabels())->forEntry(entry: $entry)
			);
		}

		// A collection table drawn as a list: how its rows read (board zuidwaard/PtInvoices),
		// and the tabs over it; an action block's form behind its button.
		return $this->ticketList(entry: $entry, type: $type);
	}//end forEntry()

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

		if ($type === 'messages') {
			return $this->conversation(entry: $entry);
		}

		if ($type === 'timeline') {
			return $this->lifecycle(entry: $entry);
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
	 * What a messages block takes (board conduction/PtTicket): its reply form
	 * open under the conversation (`askOpen`), the conversation oldest first
	 * (`oldestFirst`), each kept only as true, and the reply form's own label
	 * (`askLabel`, `askLabels` per language), its words per field
	 * (`askForm`, the shape of an action block's `form`: the placeholder in
	 * 'Je antwoord') and the words beside a staff post's name when the app
	 * names no organisation (`staffOrganisation`, `staffOrganisations` per
	 * language: 'Conduction support').
	 *
	 * @param array<string, mixed> $entry The entry as stored.
	 *
	 * @return array<string, mixed> The askOpen, oldestFirst, askLabel, askLabels, staffOrganisation(s) and askForm, each only when kept.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-list-a-records-conversation-oldest-first
	 */
	private function conversation(array $entry): array {
		$out = [];
		foreach (['askOpen', 'oldestFirst'] as $key) {
			if (($entry[$key] ?? null) === true) {
				$out[$key] = true;
			}
		}

		$label = ($this->text)(($entry['askLabel'] ?? ''));
		if ($label !== '') {
			$out['askLabel'] = $label;
		}

		$labels = ($this->labels)(($entry['askLabels'] ?? null));
		if ($labels !== []) {
			$out['askLabels'] = $labels;
		}

		// The words beside a staff post's name when the app names no organisation.
		$staff = ($this->text)(($entry['staffOrganisation'] ?? ''));
		if ($staff !== '') {
			$out['staffOrganisation'] = $staff;
		}

		$staffs = ($this->labels)(($entry['staffOrganisations'] ?? null));
		if ($staffs !== []) {
			$out['staffOrganisations'] = $staffs;
		}

		// The reply form in the portal's own words, the same shape as an action block's form.
		$form = (new PortalBlockLayoutForm())->forEntry(entry: ['form' => ($entry['askForm'] ?? null)]);
		if ($form !== []) {
			$out['askForm'] = $form['form'];
		}

		return $out;
	}//end conversation()

	/**
	 * What a timeline block takes (board conduction/PtTicket 'Tijdlijn'): oldest
	 * first (`oldestFirst`, kept only as true), the steps still to come after
	 * what happened (`upcoming`, at most twelve `{label, labels?}`) and the word
	 * where their moment would stand (`notYet`, `notYets` per language).
	 *
	 * @param array<string, mixed> $entry The entry as stored.
	 *
	 * @return array<string, mixed> The oldestFirst, upcoming, notYet and notYets, each only when kept.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-draw-a-records-timeline-as-a-lifecycle
	 */
	private function lifecycle(array $entry): array {
		$out = [];
		if (($entry['oldestFirst'] ?? null) === true) {
			$out['oldestFirst'] = true;
		}

		$steps = [];
		$given = ($entry['upcoming'] ?? null);
		if (is_array($given) === false) {
			$given = [];
		}

		foreach (array_slice(array_values($given), 0, 12) as $step) {
			if (is_array($step) === false) {
				continue;
			}

			$label = ($this->text)(($step['label'] ?? ''));
			if ($label === '') {
				continue;
			}

			$kept   = ['label' => $label];
			$labels = ($this->labels)(($step['labels'] ?? null));
			if ($labels !== []) {
				$kept['labels'] = $labels;
			}

			$steps[] = $kept;
		}

		if ($steps !== []) {
			$out['upcoming'] = $steps;
		}

		$notYet = ($this->text)(($entry['notYet'] ?? ''));
		if ($notYet !== '') {
			$out['notYet'] = $notYet;
		}

		$notYets = ($this->labels)(($entry['notYets'] ?? null));
		if ($notYets !== []) {
			$out['notYets'] = $notYets;
		}

		return $out;
	}//end lifecycle()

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
			if (is_string($name) === true && preg_match(self::FIELD_NAME, $name) === 1 && in_array($name, $names, true) === false) {
				$names[] = $name;
			}
		}

		if ($names === []) {
			return [];
		}

		return ['omit' => array_slice($names, 0, 20)];
	}//end omitted()
}//end class
