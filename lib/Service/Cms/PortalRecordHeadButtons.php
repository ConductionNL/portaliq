<?php

/**
 * Portaliq Portal Record Head Buttons
 *
 * The buttons in a portal's head over an open record (board
 * rijkshuisstijl/PtCase: "Vraag stellen", "Verzoek aanvullen"). Each names
 * the action of a call to action on the page; the site opens that call to
 * action's form from the head, under the button's label, with its preset
 * fields filled in. Held to a fixed shape here.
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
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-record-head-may-carry-buttons-that-open-a-call-to-action-of-the-page
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Cms;

/**
 * Holds a record head's buttons to a fixed shape.
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-record-head-may-carry-buttons-that-open-a-call-to-action-of-the-page
 */
class PortalRecordHeadButtons {

	/**
	 * At most this many buttons in one head.
	 */
	public const MAX_BUTTONS = 3;

	/**
	 * At most this many preset fields on one button.
	 */
	private const MAX_PRESET = 5;

	/**
	 * The longest button label, in characters.
	 */
	private const LABEL_LENGTH = 80;

	/**
	 * The longest preset value, in characters.
	 */
	private const PRESET_LENGTH = 200;

	/**
	 * The longest address a link button may carry.
	 */
	private const HREF_LENGTH = 300;

	/**
	 * The head's buttons: `[{action, label, preset?, translations?}]`, each
	 * naming the action of a call to action on the page, at most
	 * {@see self::MAX_BUTTONS}. One without an action or a label is left out.
	 *
	 * @param mixed $buttons The entry's `buttons`.
	 *
	 * @return array<int, array<string, mixed>> The buttons.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-record-head-may-carry-buttons-that-open-a-call-to-action-of-the-page
	 */
	public function project(mixed $buttons): array {
		if (is_array($buttons) === false || array_is_list($buttons) === false) {
			return [];
		}

		$out = [];
		foreach ($buttons as $button) {
			$one = $this->button(button: $button);
			if ($one !== null) {
				$out[] = $one;
			}

			if (count($out) === self::MAX_BUTTONS) {
				break;
			}
		}

		return $out;
	}//end project()

	/**
	 * One button, or null without an action name or a label.
	 *
	 * @param mixed $button One button.
	 *
	 * @return array<string, mixed>|null The button.
	 */
	private function button(mixed $button): ?array {
		if (is_array($button) === false) {
			return null;
		}

		$action = $this->text(value: ($button['action'] ?? ''), length: 80);
		$words  = $this->buttonWords(words: $button);
		$target = $this->target(button: $button, action: $action);
		if ($target === null || isset($words['label']) === false) {
			return null;
		}

		$one          = array_merge($target, $words);
		$translations = $this->buttonTranslations(translations: ($button['translations'] ?? null));
		if ($translations !== []) {
			$one['translations'] = $translations;
		}

		// An outlined button even when it is the first (board kvk/PtStatus "Vraag stellen").
		if (($button['secondary'] ?? null) === true) {
			$one['secondary'] = true;
		}

		return $one;
	}//end button()

	/**
	 * A button's words per language, each language only when it has words.
	 *
	 * @param mixed $translations The button's `translations`.
	 *
	 * @return array<string, array<string, string>> The words by language.
	 */
	private function buttonTranslations(mixed $translations): array {
		$out = [];
		foreach ($this->map(value: $translations) as $locale => $own) {
			if (is_string($locale) === false || preg_match('/^[a-z]{2}(-[A-Za-z]{2})?$/', $locale) !== 1 || is_array($own) === false) {
				continue;
			}

			$ownWords = $this->buttonWords(words: $own);
			if ($ownWords !== []) {
				$out[$locale] = $ownWords;
			}
		}

		return $out;
	}//end buttonTranslations()

	/**
	 * The words of a button or of one of its languages: `{label?, preset?}`,
	 * the preset a map of field name to text.
	 *
	 * @param array<string, mixed> $words The button, or one language of it.
	 *
	 * @return array<string, mixed> The words that are set.
	 */
	private function buttonWords(array $words): array {
		$out   = [];
		$label = $this->text(value: ($words['label'] ?? ''), length: self::LABEL_LENGTH);
		if ($label !== '') {
			$out['label'] = $label;
		}

		$preset = [];
		foreach ($this->map(value: ($words['preset'] ?? null)) as $field => $value) {
			$text = $this->text(value: $value, length: self::PRESET_LENGTH);
			if (is_string($field) === true && $this->isName(name: $field) === true && $text !== '') {
				$preset[$field] = $text;
			}

			if (count($preset) === self::MAX_PRESET) {
				break;
			}
		}

		if ($preset !== []) {
			$out['preset'] = $preset;
		}

		return $out;
	}//end buttonWords()

	/**
	 * An array as it is, anything else as an empty one.
	 *
	 * @param mixed $value The value.
	 *
	 * @return array<mixed> The array.
	 */
	private function map(mixed $value): array {
		if (is_array($value) === false) {
			return [];
		}

		return $value;
	}//end map()

	/**
	 * Whether a name is an action or field name.
	 *
	 * @param string $name The name.
	 *
	 * @return bool True for a name.
	 */
	private function isName(string $name): bool {
		return preg_match('/^[A-Za-z_][A-Za-z0-9_-]{0,79}$/', $name) === 1;
	}//end isName()

	/**
	 * What a button does: the action it runs, else the address it opens
	 * (`href`, board commonground/PtEnvironment: "Open de werkplek" opens
	 * https://{host}). An address is a path in the site or an https address,
	 * either may name record fields; null when the button names neither.
	 *
	 * @param array  $button The button.
	 * @param string $action Its action, or ''.
	 *
	 * @return array<string, string>|null The target.
	 *
	 * @spec openspec/changes/record-head-link-buttons/specs/portal-contribution-contract/spec.md#requirement-a-record-head-button-may-open-an-address-filled-from-the-record
	 */
	private function target(array $button, string $action): ?array {
		if ($this->isName(name: $action) === true) {
			return ['action' => $action];
		}

		$href = $this->text(value: ($button['href'] ?? ''), length: self::HREF_LENGTH);
		if (preg_match('~^(https://|/(?!/))[^\s"\'<>]*$~', $href) === 1) {
			return ['href' => $href];
		}

		return null;
	}//end target()

	/**
	 * A scalar as trimmed text of at most $length characters, else ''.
	 *
	 * @param mixed $value  The value.
	 * @param int   $length The longest text.
	 *
	 * @return string The text.
	 */
	private function text(mixed $value, int $length): string {
		if (is_scalar($value) === false) {
			return '';
		}

		return mb_substr(trim((string) $value), 0, $length);
	}//end text()
}//end class
