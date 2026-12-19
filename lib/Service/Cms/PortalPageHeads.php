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
 * opens, its words and look); anything else the portal record holds under
 * `pageHeads` is left out.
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

			if ($entry !== []) {
				$out[$key] = $entry;
			}
		}

		return $out;
	}//end project()

	/**
	 * A page head's words: its `eyebrow` and `lede`, trimmed, each only when set.
	 *
	 * @param array<mixed> $head The head, or one language of it.
	 *
	 * @return array<string, string> The words.
	 */
	private function headWords(array $head): array {
		$out = [];
		foreach (['eyebrow', 'lede'] as $key) {
			$value = ($head[$key] ?? null);
			if (is_string($value) === true && trim($value) !== '') {
				$out[$key] = trim($value);
			}
		}

		return $out;
	}//end headWords()

	/**
	 * A page head's words per language, each language only when it has words.
	 *
	 * @param mixed $translations The head's `translations`.
	 *
	 * @return array<string, array<string, string>> The words by language.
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
	 * One page head button, or null when it has no action or no words.
	 *
	 * @param mixed $one One entry of the head's `actions`.
	 *
	 * @return array<string, mixed>|null The button.
	 */
	private function headAction(mixed $one): ?array {
		$button = $this->headActionBase(one: $one);
		if ($button === null) {
			return null;
		}

		$labels = $this->headActionLabels(given: ($one['labels'] ?? null));
		if ($labels !== []) {
			$button['labels'] = $labels;
		}

		return array_merge($button, $this->headActionTone(tone: ($one['tone'] ?? null)));
	}//end headAction()

	/**
	 * A button's action and words, trimmed, or null when either is missing.
	 *
	 * @param mixed $one One entry of the head's `actions`.
	 *
	 * @return array<string, string>|null The action and the label.
	 */
	private function headActionBase(mixed $one): ?array {
		if (is_array($one) === false) {
			return null;
		}

		$action = $this->trimmed(value: ($one['action'] ?? null));
		$label  = $this->trimmed(value: ($one['label'] ?? null));
		if ($action === '' || $label === '') {
			return null;
		}

		return ['action' => $action, 'label' => $label];
	}//end headActionBase()

	/**
	 * A button's look, only when it is primary, secondary or danger.
	 *
	 * @param mixed $tone The button's `tone`.
	 *
	 * @return array<string, string> `['tone' => ...]`, or nothing.
	 */
	private function headActionTone(mixed $tone): array {
		if (in_array($tone, ['primary', 'secondary', 'danger'], true) === true) {
			return ['tone' => $tone];
		}

		return [];
	}//end headActionTone()

	/**
	 * A button's words per language, without empty or unkeyed entries.
	 *
	 * @param mixed $given The button's `labels`.
	 *
	 * @return array<string, string> The words per language.
	 */
	private function headActionLabels(mixed $given): array {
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
	}//end headActionLabels()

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
