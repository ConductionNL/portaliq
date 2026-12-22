<?php

/**
 * The public projection of a portal's page heads.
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
 * @spec openspec/changes/archive/2026-12-02-portal-theme-blocks-and-contributed-pages/specs/portaliq-cms/spec.md#requirement-the-header-must-be-a-block-whose-shape-the-portal-chooses-req-ptb-004
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Cms;

/**
 * Per page key an eyebrow and a lede, with their translations, as trimmed
 * text, and the buttons beside the title (`actions`: the call to action each
 * opens, its words and look), and the own rows that fill its title and lede
 * (`rows`, `filledTitle`, `filledLede`), and the tabs to its sibling pages
 * (`tabs`); anything else the portal record
 * holds under `pageHeads` is left out.
 *
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-content-api-must-be-sufficient-without-the-built-in-renderer
 */
class PortalPageHeads {

	/**
	 * The portal's page heads: per page key an eyebrow and a lede, with their translations, as
	 * trimmed text. Anything else is left out.
	 *
	 * @param mixed $heads The portal's `pageHeads`.
	 *
	 * @return array<string, array<string, mixed>> The heads, keyed by page.
	 *
	 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-content-api-must-be-sufficient-without-the-built-in-renderer
	 */
	public function project(mixed $heads): array {
		if (is_array($heads) === false) {
			return [];
		}

		$out = [];
		foreach ($heads as $key => $head) {
			if (is_string($key) === false || is_array($head) === false) {
				continue;
			}

			$entry        = $this->headWords(head: $head);
			$translations = $this->headTranslations(translations: ($head['translations'] ?? []));
			if ($translations !== []) {
				$entry['translations'] = $translations;
			}

			$actions = $this->headActions(actions: ($head['actions'] ?? []));
			if ($actions !== []) {
				$entry['actions'] = $actions;
			}

			$tabs = $this->headTabs(tabs: ($head['tabs'] ?? []));
			if ($tabs !== []) {
				$entry['tabs'] = $tabs;
			}

			$rows = (new PortalHeadRows())->project(rows: ($head['rows'] ?? null));
			if ($rows !== []) {
				$entry['rows'] = $rows;
			}

			if ($entry !== []) {
				$out[$key] = $entry;
			}
		}

		return $out;
	}//end project()

	/**
	 * A page head's words: its `eyebrow` and `lede`, and the templates filled
	 * from the visitor's own rows (`filledTitle`, `filledLede`), trimmed, each
	 * only when set.
	 *
	 * @param array<mixed> $head The head, or one language of it.
	 *
	 * @return array<string, string|list<string>> The words.
	 */
	private function headWords(array $head): array {
		$out = [];
		foreach (['eyebrow', 'lede'] as $key) {
			$value = ($head[$key] ?? null);
			if (is_string($value) === true && trim($value) !== '') {
				$out[$key] = trim($value);
			}
		}

		return array_merge($out, (new PortalHeadRows())->templates(head: $head));
	}//end headWords()

	/**
	 * A page head's words per language, each language only when it has words.
	 *
	 * @param mixed $translations The head's `translations`.
	 *
	 * @return array<string, array<string, string|list<string>>> The words by language.
	 */
	private function headTranslations(mixed $translations): array {
		if (is_array($translations) === false) {
			return [];
		}

		$out = [];
		foreach ($translations as $lang => $own) {
			if (is_string($lang) === true && is_array($own) === true && $this->headWords(head: $own) !== []) {
				$out[$lang] = $this->headWords(head: $own);
			}
		}

		return $out;
	}//end headTranslations()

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
	private function headActions(mixed $actions): array {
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
	}//end headActions()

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

		$button = array_merge($target, ['label' => $label]);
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
	 * What a head button opens: the call to action it names, else the page
	 * of the site its route names; null when it names neither.
	 *
	 * @param array<array-key, mixed> $one The button as stored.
	 *
	 * @return array<string, string>|null `['action' => name]`, `['route' => path]` or null.
	 *
	 * @spec openspec/changes/page-head-route-button/specs/portal-contribution-contract/spec.md#requirement-a-page-head-button-may-open-a-page-of-the-site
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
	private function headTabs(mixed $tabs): array {
		if (is_array($tabs) === false) {
			return [];
		}

		$out = [];
		foreach ($tabs as $one) {
			if (is_array($one) === false) {
				continue;
			}

			$route = $this->headRoute(route: ($one['route'] ?? null));
			$label = $this->trimmed(value: ($one['label'] ?? null));
			if ($route === '' || $label === '') {
				continue;
			}

			$tab    = ['route' => $route, 'label' => $label];
			$labels = $this->headLabels(given: ($one['labels'] ?? null));
			if ($labels !== []) {
				$tab['labels'] = $labels;
			}

			$out[] = $tab;
			if (count($out) === 6) {
				break;
			}
		}

		return $out;
	}//end headTabs()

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
	 * @spec openspec/changes/page-head-route-button/specs/portal-contribution-contract/spec.md#requirement-a-page-head-button-may-open-a-page-of-the-site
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
			if (is_string($lang) === true && $this->trimmed(value: $words) !== '') {
				$labels[$lang] = $this->trimmed(value: $words);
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
		if (is_string($value) === false) {
			return '';
		}

		return trim($value);
	}//end trimmed()
}//end class
