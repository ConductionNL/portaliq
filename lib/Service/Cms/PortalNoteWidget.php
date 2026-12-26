<?php

/**
 * Portaliq Portal Note Widget
 *
 * The live widget a side-column note draws under its title (board
 * commonground/PtTickets "Storingen en onderhoud": the state of the
 * visitor's own environment): a public site widget by its key and its props
 * as plain values. The widget reads through its own subject-scoped read, so
 * the note only names what to mount.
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
 * @spec openspec/changes/aside-note-widget/specs/portal-contribution-contract/spec.md#requirement-a-side-column-note-may-draw-a-live-widget
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Cms;

/**
 * Holds a note's widget to a fixed shape.
 *
 * @spec openspec/changes/aside-note-widget/specs/portal-contribution-contract/spec.md#requirement-a-side-column-note-may-draw-a-live-widget
 */
class PortalNoteWidget {

	/**
	 * The longest key or string prop, in characters.
	 */
	private const LENGTH = 80;

	/**
	 * The most widgets one note draws.
	 */
	private const MOST = 3;

	/**
	 * The most entries a list prop keeps (the facts of nlOwnFacts).
	 */
	private const MOST_ENTRIES = 12;

	/**
	 * A plain prop or entry key.
	 */
	private const NAME = '/^[A-Za-z][A-Za-z0-9_]{0,63}$/';

	/**
	 * A language code (en, nl, en-GB).
	 */
	private const LANGUAGE = '/^[a-z]{2}(-[A-Z]{2})?$/';

	/**
	 * The note's widget as it is given: one widget, or a list of at most
	 * three (board commonground/PtTickets "Storingen en onderhoud": the
	 * environment's state, then the next planned maintenance). Ill-formed
	 * entries are dropped; null when none is left.
	 *
	 * @param mixed $widget The note's `widget`.
	 *
	 * @return array<mixed>|null The widget or the list of widgets.
	 *
	 * @spec openspec/changes/aside-note-planned-maintenance/specs/portal-contribution-contract/spec.md#requirement-a-side-column-note-may-draw-several-live-widgets
	 */
	public function projectAll(mixed $widget): ?array {
		if (is_array($widget) === false || array_is_list($widget) === false) {
			return $this->project(widget: $widget);
		}

		$list = [];
		foreach (array_slice($widget, 0, self::MOST) as $one) {
			$projected = $this->project(widget: $one);
			if ($projected !== null) {
				$list[] = $projected;
			}
		}

		if ($list === []) {
			return null;
		}

		return $list;
	}//end projectAll()

	/**
	 * The widget, well formed, or null without a public key (`nl` and a capital).
	 *
	 * @param mixed $widget The note's `widget`.
	 *
	 * @return array{widgetKey: string, props: array<string, mixed>}|null The widget.
	 *
	 * @spec openspec/changes/aside-note-widget/specs/portal-contribution-contract/spec.md#requirement-a-side-column-note-may-draw-a-live-widget
	 */
	public function project(mixed $widget): ?array {
		if (is_array($widget) === false || array_is_list($widget) === true) {
			return null;
		}

		$key = $widget['widgetKey'] ?? '';
		if (is_string($key) === false || preg_match('/^nl[A-Z][A-Za-z0-9_]*$/', trim($key)) !== 1) {
			return null;
		}

		return [
			'widgetKey' => mb_substr(trim($key), 0, self::LENGTH),
			'props'     => $this->props(given: ($widget['props'] ?? [])),
		];
	}//end project()

	/**
	 * The props that are plain values under a plain name, a map of plain
	 * values and words (board conduction/PtHome: an nlOwnApps `link`), or a
	 * list of plain entries (board commonground/PtInvoices "Je contract": the
	 * facts an nlOwnFacts names, `{field, label, labels?, render?}`); the rest
	 * is dropped.
	 *
	 * @param mixed $given The widget's `props`.
	 *
	 * @return array<string, mixed> The props.
	 *
	 * @spec openspec/changes/aside-note-widget/specs/portal-contribution-contract/spec.md#requirement-a-side-column-note-may-draw-a-live-widget
	 */
	private function props(mixed $given): array {
		if (is_array($given) === false) {
			return [];
		}

		$props = [];
		foreach ($given as $name => $value) {
			if (is_string($name) === false || preg_match(self::NAME, $name) !== 1) {
				continue;
			}

			$kept = $this->prop(value: $value);
			if ($kept !== null && $kept !== []) {
				$props[$name] = $kept;
			}
		}

		return $props;
	}//end props()

	/**
	 * One prop's kept value: a list as its entries, a map (`link: {label,
	 * labels, href}`, `lede: {nl, en}`) as its plain values and words, else
	 * the plain value; null or empty when nothing is kept.
	 *
	 * @param mixed $value The prop's value.
	 *
	 * @return mixed The kept value.
	 *
	 * @spec openspec/changes/environment-apps-card/specs/client-environment-status/spec.md#requirement-the-apps-block-may-draw-as-a-card-with-the-environment-line
	 */
	private function prop(mixed $value): mixed {
		if (is_array($value) === true && array_is_list($value) === true) {
			return $this->entries(given: $value);
		}

		if (is_array($value) === true) {
			return $this->entry(entry: $value);
		}

		return $this->plain(value: $value);
	}//end prop()

	/**
	 * A list prop's entries: at most twelve maps, each holding plain values
	 * under plain names, or one level of plain strings (`labels` per language).
	 *
	 * @param array<mixed> $given The list.
	 *
	 * @return array<int, array<string, mixed>> The entries.
	 *
	 * @spec openspec/changes/aside-note-widget/specs/portal-contribution-contract/spec.md#requirement-a-side-column-note-may-draw-a-live-widget
	 */
	private function entries(array $given): array {
		$entries = [];
		foreach (array_slice($given, 0, self::MOST_ENTRIES) as $entry) {
			if (is_array($entry) === false || array_is_list($entry) === true) {
				continue;
			}

			$one = $this->entry(entry: $entry, mapDepth: 1);
			if ($one !== []) {
				$entries[] = $one;
			}
		}//end foreach

		return $entries;
	}//end entries()

	/**
	 * One entry's plain values under plain names, a map value as its strings;
	 * an entry of a list (a fact) may keep one more level of words.
	 *
	 * @param array<mixed> $entry    The entry.
	 * @param int          $mapDepth How many levels of maps a map value may hold.
	 *
	 * @return array<string, mixed> The kept values.
	 *
	 * @spec openspec/changes/aside-note-widget/specs/portal-contribution-contract/spec.md#requirement-a-side-column-note-may-draw-a-live-widget
	 */
	private function entry(array $entry, int $mapDepth=0): array {
		$one = [];
		foreach ($entry as $name => $value) {
			if (is_string($name) === false || preg_match(self::NAME, $name) !== 1) {
				continue;
			}

			if (is_array($value) === true) {
				$words = $this->words(given: $value, mapDepth: $mapDepth);
				if ($words !== []) {
					$one[$name] = $words;
				}

				continue;
			}

			$plain = $this->plain(value: $value);
			if ($plain !== null) {
				$one[$name] = $plain;
			}
		}//end foreach

		return $one;
	}//end entry()

	/**
	 * Strings under plain names, such as a label per language; one level down
	 * a map of strings may stand in for a string, such as a fact's words per
	 * value per language (`valueLabelsByLanguage`, board
	 * commonground/PtInvoices "Je contract"). A list is never kept.
	 *
	 * @param array<mixed> $given    The map.
	 * @param int          $mapDepth How many levels of maps may stand under a name.
	 *
	 * @return array<string, string|array<string, string>> The strings.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-fact-may-say-a-value-in-words
	 */
	private function words(array $given, int $mapDepth=0): array {
		$words = [];
		foreach ($given as $name => $value) {
			$word = $this->word(value: $value, mapDepth: $mapDepth);
			// A list index never matches NAME, so only plain names stay.
			if (preg_match(self::NAME, (string)$name) === 1 && $word !== null) {
				$words[$name] = $word;
			}
		}

		return $words;
	}//end words()

	/**
	 * One value of a words map: a string cut to length, a number or a yes/no
	 * as it is (`warns: false`), a map of strings while the depth allows one,
	 * and below that only the same words per language (`notes: {en: ...}`,
	 * usage-meter-notes), else null.
	 *
	 * @param mixed $value    The value.
	 * @param int   $mapDepth How many levels of maps may still stand here.
	 *
	 * @return string|int|float|bool|array<string, mixed>|null The word, or null to drop it.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-fact-may-say-a-value-in-words
	 */
	private function word(mixed $value, int $mapDepth): string|int|float|bool|array|null {
		if (is_scalar($value) === true) {
			return $this->plain(value: $value);
		}

		if (is_array($value) === false) {
			return null;
		}

		if ($mapDepth < 1) {
			return self::perLanguage(given: $value);
		}

		return $this->innerWords(given: $value, mapDepth: ($mapDepth - 1));
	}//end word()

	/**
	 * A map of words one level down, or null for a list or an empty map.
	 *
	 * @param array<mixed> $given    The map.
	 * @param int          $mapDepth How many levels of maps may stand under a name.
	 *
	 * @return array<string, string|array<string, string>>|null The words, or null to drop them.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-fact-may-say-a-value-in-words
	 */
	private function innerWords(array $given, int $mapDepth): ?array {
		if (array_is_list($given) === true) {
			return null;
		}

		$inner = $this->words(given: $given, mapDepth: $mapDepth);
		if ($inner === []) {
			return null;
		}

		return $inner;
	}//end innerWords()

	/**
	 * A map of words per language (`{en: "...", en-GB: "..."}`), or null for
	 * any other value.
	 *
	 * @param array<mixed> $given The map.
	 *
	 * @return array<string, string>|null The words per language.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-fact-may-say-a-value-in-words
	 */
	private static function perLanguage(array $given): ?array {
		$words = [];
		foreach ($given as $lang => $text) {
			if (is_string($lang) === false || preg_match(self::LANGUAGE, $lang) !== 1 || is_string($text) === false) {
				return null;
			}

			$words[$lang] = mb_substr(trim($text), 0, self::LENGTH);
		}

		if ($words === []) {
			return null;
		}

		return $words;
	}//end perLanguage()

	/**
	 * A plain value: a string cut to length, another scalar as it is, else null.
	 *
	 * @param mixed $value The value.
	 *
	 * @return string|int|float|bool|null The value, or null when it is not plain.
	 */
	private function plain(mixed $value): string|int|float|bool|null {
		if (is_string($value) === true) {
			return mb_substr(trim($value), 0, self::LENGTH);
		}

		if (is_scalar($value) === true) {
			return $value;
		}

		return null;
	}//end plain()

	/**
	 * A widget block with the live widget it mounts (board commonground/PtStart
	 * "Opslag en gebruikers": nlOwnUsage), or null without a public widget.
	 *
	 * @param array<string, mixed> $one   The block so far.
	 * @param array<mixed>         $block The declared block.
	 *
	 * @return array<string, mixed>|null The block.
	 *
	 * @spec openspec/changes/portal-declared-overview/specs/site-mijn-omgeving/spec.md#requirement-a-widget-block-on-the-overview-mounts-a-live-widget
	 */
	public function onBlock(array $one, array $block): ?array {
		$widget = $this->project(widget: ($block['widget'] ?? null));
		if ($widget === null) {
			return null;
		}

		$one['widget'] = $widget;
		return $one;
	}//end onBlock()
}//end class
