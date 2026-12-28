<?php

/**
 * The buttons and tabs of a portal's page heads, in their public projection.
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @category Service
 * @package  OCA\Portaliq\Service\Cms
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * @link https://conduction.nl
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-record-head-may-carry-buttons-that-open-a-call-to-action-of-the-page
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Cms;

/**
 * A page head's buttons beside the title (`actions`) and its tabs to sibling
 * pages (`tabs`), each kept only with what it opens and its words. Built by
 * PortalPageHeads.
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-record-head-may-carry-buttons-that-open-a-call-to-action-of-the-page
 */
class PortalHeadButtons {

	/**
	 * The name of a head-row count a tab shows beside its words.
	 *
	 * @spec openspec/changes/page-head-tab-count/specs/portal-contribution-contract/spec.md#requirement-a-page-head-tab-may-show-a-count-of-the-visitors-own-rows
	 */
	private const TAB_COUNT = '/^[A-Za-z_][A-Za-z0-9_]{0,63}$/';

	/**
	 * A page head's buttons beside the title: each with the call to action it
	 * opens (`action`) and its words (`label`, `labels` per language), and a
	 * look (`tone`: primary, secondary or danger; anything else is left out).
	 * A button without an action or words is left out.
	 *
	 * @param mixed $actions The head's `actions`.
	 *
	 * @return array<int, array<string, mixed>> The buttons.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-record-head-may-carry-buttons-that-open-a-call-to-action-of-the-page
	 */
	public function actions(mixed $actions): array {
		if (is_array($actions) === false) {
			return [];
		}

		$out = [];
		foreach ($actions as $one) {
			$button = $this->headAction(one: $one);
			if ($button !== null) {
				$out[] = $button;
			}
		}

		return $out;
	}//end actions()

	/**
	 * One head button, or null when it has no action or no words.
	 *
	 * @param mixed $one The button as stored.
	 *
	 * @return array<string, mixed>|null The button.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-record-head-may-carry-buttons-that-open-a-call-to-action-of-the-page
	 */
	private function headAction(mixed $one): ?array {
		if (is_array($one) === false) {
			return null;
		}

		$target = $this->headTarget(one: $one);
		$label  = $this->trimmed(value: ($one['label'] ?? null));
		if ($target === null || $label === '') {
			return null;
		}

		$button = array_merge($target, ['label' => $label], $this->headRowFilter(target: $target, one: $one));
		$labels = $this->headLabels(given: ($one['labels'] ?? null));
		if ($labels !== []) {
			$button['labels'] = $labels;
		}

		if (in_array(($one['tone'] ?? null), ['primary', 'secondary', 'danger'], true) === true) {
			$button['tone'] = $one['tone'];
		}

		return array_merge($button, $this->headIcon(icon: ($one['icon'] ?? null)));
	}//end headAction()

	/**
	 * A button naming a row action keeps its well-formed `fromRow`: it opens
	 * that action on the first row in a state (board commonground/PtCredentials
	 * "Bekijk wat klaarstaat"); any other button keeps none.
	 *
	 * @param array<string, string>   $target What the button opens.
	 * @param array<array-key, mixed> $one    The button as stored.
	 *
	 * @return array<string, mixed> `['fromRow' => ...]`, or nothing.
	 *
	 * @spec openspec/changes/head-button-opens-a-row-action/specs/portal-contribution-contract/spec.md#requirement-a-page-head-button-may-open-a-row-action-on-the-first-row-that-matches
	 */
	private function headRowFilter(array $target, array $one): array {
		if (isset($target['action']) === false) {
			return [];
		}

		return (new BlockNoteRowFilter())->fromRow(given: ($one['fromRow'] ?? null));
	}//end headRowFilter()

	/**
	 * What a head button opens: the call to action it names, else the page
	 * of the site its route names, else the host a field of the visitor's
	 * own row holds; null when it names none.
	 *
	 * @param array<array-key, mixed> $one The button as stored.
	 *
	 * @return array<string, string>|null `['action' => name]`, `['route' => path]`, `['hostField' => field]` or null.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-page-head-button-may-open-a-page-of-the-site
	 */
	private function headTarget(array $one): ?array {
		$action = $this->trimmed(value: ($one['action'] ?? null));
		if ($action !== '') {
			return ['action' => $action];
		}

		$route = $this->headRoute(route: ($one['route'] ?? null));
		if ($route !== '') {
			return ['route' => $route];
		}

		// A field of the visitor's own row that holds a host (board
		// conduction/PtEnvironment "Open de omgeving"); the site opens it.
		$hostField = $this->trimmed(value: ($one['hostField'] ?? null));
		if (preg_match('/^[A-Za-z_][A-Za-z0-9_]{0,63}$/', $hostField) === 1) {
			return ['hostField' => $hostField];
		}

		return null;
	}//end headTarget()

	/**
	 * The head's tabs (board commonground/PtInvoices "Facturen", "Contract en
	 * afspraken"): links to sibling pages of the site, each a route and its
	 * words; a tab without either is left out, at most six.
	 *
	 * @param mixed $tabs The head's `tabs`.
	 *
	 * @return list<array<string, mixed>> The tabs.
	 *
	 * @spec openspec/changes/page-head-tabs/specs/portal-contribution-contract/spec.md#requirement-a-page-head-may-draw-tabs-to-its-sibling-pages
	 */
	public function tabs(mixed $tabs): array {
		if (is_array($tabs) === false) {
			return [];
		}

		$kept = array_filter(array_map(fn (mixed $one): ?array => $this->tab(one: $one), $tabs));
		return array_slice(array_values($kept), 0, 6);
	}//end tabs()

	/**
	 * One head tab: its route and words, or null without either, and the
	 * name of the head-row count it shows when it names a well-formed one.
	 *
	 * @param mixed $one The tab as stored.
	 *
	 * @return array<string, mixed>|null The tab.
	 *
	 * @spec openspec/changes/page-head-tabs/specs/portal-contribution-contract/spec.md#requirement-a-page-head-may-draw-tabs-to-its-sibling-pages
	 * @spec openspec/changes/page-head-tab-count/specs/portal-contribution-contract/spec.md#requirement-a-page-head-tab-may-show-a-count-of-the-visitors-own-rows
	 */
	private function tab(mixed $one): ?array {
		if (is_array($one) === false) {
			return null;
		}

		$tab = ['route' => $this->headRoute(route: ($one['route'] ?? null)), 'label' => $this->trimmed(value: ($one['label'] ?? null))];
		if (in_array('', $tab, true) === true) {
			return null;
		}

		$labels = $this->headLabels(given: ($one['labels'] ?? null));
		if ($labels !== []) {
			$tab['labels'] = $labels;
		}

		return $tab + $this->tabCount(one: $one);
	}//end tab()

	/**
	 * The head-row count a tab names, when it is a well-formed one.
	 *
	 * @param array<mixed, mixed> $one The tab as stored.
	 *
	 * @return array<string, string> The `count` entry, or nothing.
	 *
	 * @spec openspec/changes/page-head-tab-count/specs/portal-contribution-contract/spec.md#requirement-a-page-head-tab-may-show-a-count-of-the-visitors-own-rows
	 */
	private function tabCount(array $one): array {
		$count = $this->trimmed(value: ($one['count'] ?? null));
		if (preg_match(self::TAB_COUNT, $count) === 1) {
			return ['count' => $count];
		}

		return [];
	}//end tabCount()

	/**
	 * A head button's `route`: a path of the site (one slash first, no
	 * scheme, no spaces, at most 200 characters), as board
	 * commonground/PtInvoices's "Pakket wijzigen" opens the order page;
	 * anything else is empty.
	 *
	 * @param mixed $route The route as stored.
	 *
	 * @return string The route, or empty.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-page-head-button-may-open-a-page-of-the-site
	 */
	private function headRoute(mixed $route): string {
		$route = $this->trimmed(value: $route);
		if (preg_match('#^/(?!/)[^\s:]{0,199}$#', $route) === 1) {
			return $route;
		}

		return '';
	}//end headRoute()

	/**
	 * A head button's `icon`: a Material Design Icons name drawn before the
	 * words (board conduction/PtTickets: the arrow on Exporteren, the plus on
	 * Nieuw ticket); anything else is left out.
	 *
	 * @param mixed $icon The icon as stored.
	 *
	 * @return array<string, string> `['icon' => name]`, or empty.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-page-head-button-may-carry-an-icon
	 */
	private function headIcon(mixed $icon): array {
		if (is_string($icon) === true && preg_match('/^[A-Z][A-Za-z0-9]{0,63}$/', $icon) === 1) {
			return ['icon' => $icon];
		}

		return [];
	}//end headIcon()

	/**
	 * A head button's words per language: keys are language tags.
	 *
	 * @param mixed $given The button's `labels`.
	 *
	 * @return array<string, string> The words that are set.
	 */
	private function headLabels(mixed $given): array {
		if (is_array($given) === false) {
			return [];
		}

		$labels = [];
		foreach ($given as $lang => $words) {
			$words = $this->trimmed(value: $words);
			if (is_string($lang) === true && $words !== '') {
				$labels[$lang] = $words;
			}
		}

		return $labels;
	}//end headLabels()

	/**
	 * A value as trimmed text, or '' when it is no text.
	 *
	 * @param mixed $value The value.
	 *
	 * @return string The text.
	 */
	private function trimmed(mixed $value): string {
		if (is_string($value) === true) {
			return trim($value);
		}

		return '';
	}//end trimmed()
}//end class
