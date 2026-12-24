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

			$entry = $this->entry(head: $head);
			if ($entry !== []) {
				$out[$key] = $entry;
			}
		}

		return $out;
	}//end project()

	/**
	 * One page head: its words, then translations, actions, tabs and rows when they hold something.
	 *
	 * @param array<mixed> $head The head.
	 *
	 * @return array<string, mixed>
	 */
	private function entry(array $head): array {
		$entry        = $this->headWords(head: $head);
		$translations = $this->headTranslations(translations: ($head['translations'] ?? []));
		if ($translations !== []) {
			$entry['translations'] = $translations;
		}

		$actions = (new PortalHeadButtons())->actions(actions: ($head['actions'] ?? []));
		if ($actions !== []) {
			$entry['actions'] = $actions;
		}

		$tabs = (new PortalHeadButtons())->tabs(tabs: ($head['tabs'] ?? []));
		if ($tabs !== []) {
			$entry['tabs'] = $tabs;
		}

		$rows = (new PortalHeadRows())->project(rows: ($head['rows'] ?? null));
		if ($rows !== []) {
			$entry['rows'] = $rows;
		}

		return $entry;
	}//end entry()

	/**
	 * A page head's words: its `eyebrow` and `lede`, and the templates filled
	 * from the visitor's own rows (`filledEyebrow`, `filledTitle`, `filledLede`), trimmed, each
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
}//end class
