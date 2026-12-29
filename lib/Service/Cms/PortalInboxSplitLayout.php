<?php

/**
 * Portaliq Portal Inbox Split Layout
 *
 * How a split inbox lays out its list and its open message, beyond the texts
 * PortalShell already projects (board frankendesk/PtMessages): the list's own
 * heading with the unread count, which fixed tabs it shows and under which
 * names, a filter per record with an unread message, round filters instead
 * of tabs, the sender in each row, the sender's initials before each row,
 * one line heading the open message, the
 * text in a bubble, the answer form in the open message and whether the
 * read buttons stand at its end. Held to a fixed shape here.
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
 * @spec openspec/changes/archive/2026-12-10-inbox-split-record-filters/specs/portal-notifications-and-preferences/spec.md#requirement-a-split-inbox-may-filter-by-record-and-answer-in-the-open-message
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Cms;

/**
 * Holds a split inbox's layout keys to a fixed shape.
 *
 * @spec openspec/changes/archive/2026-12-10-inbox-split-record-filters/specs/portal-notifications-and-preferences/spec.md#requirement-a-split-inbox-may-filter-by-record-and-answer-in-the-open-message
 */
class PortalInboxSplitLayout {

	/**
	 * The fixed tabs a portal may name, in the order it lists them.
	 */
	public const TABS = ['all', 'unread', 'files'];

	/**
	 * The longest list heading, unread text or tab name, in characters.
	 */
	private const TEXT_LENGTH = 80;

	/**
	 * The keys that are on only when the portal says true.
	 */
	private const OPT_IN = [
		'recordTabs',
		'itemSender',
		'itemPreview',
		'threadTitle',
		'threadPosts',
		'threadParticipants',
		'fromLine',
		'bodyBubble',
		'reply',
		'search',
	];

	/**
	 * The keys that are on unless the portal says false.
	 */
	private const OPT_OUT = ['tabCounts', 'endActions'];

	/**
	 * The keys that take one of a few named looks; anything else is '' (the plain look).
	 */
	private const LOOKS = [
		'tabStyle'   => ['pills'],
		'itemAvatar' => ['round', 'hex'],
		'itemHead'   => ['sender'],
	];

	/**
	 * The layout keys of a split inbox.
	 *
	 * @param array<array-key, mixed> $split The portal's `inboxSplit`.
	 *
	 * @return array<string, mixed> `listTitle(s)`, `listUnread(s)`, `tabs`, `tabNames`, `tabNamesByLanguage`,
	 *                               `tabStyle`, `itemAvatar`, `itemHead` and the switches.
	 *
	 * @spec openspec/changes/archive/2026-12-10-inbox-split-record-filters/specs/portal-notifications-and-preferences/spec.md#requirement-a-split-inbox-may-filter-by-record-and-answer-in-the-open-message
	 */
	public function project(array $split): array {
		$out = [];
		foreach (['listTitle', 'listUnread'] as $key) {
			$out[$key]     = $this->text(value: ($split[$key] ?? ''));
			$out[$key.'s'] = $this->perLanguage(value: ($split[$key.'s'] ?? null));
		}

		$out['tabs']               = $this->tabs(value: ($split['tabs'] ?? null));
		$out['tabNames']           = $this->tabNames(value: ($split['tabNames'] ?? null));
		$out['tabNamesByLanguage'] = $this->tabNamesByLanguage(value: ($split['tabNamesByLanguage'] ?? null));

		$out += $this->looks(split: $split);

		foreach (self::OPT_IN as $key) {
			$out[$key] = (($split[$key] ?? false) === true);
		}

		foreach (self::OPT_OUT as $key) {
			$out[$key] = (($split[$key] ?? true) !== false);
		}

		// What the inbox shows while empty (inbox-empty-state, board conduction/PtMessagesEmpty).
		$out['empty'] = (new PortalInboxEmptyState())->project(empty: ($split['empty'] ?? null));

		return $out;
	}//end project()

	/**
	 * The tab names per language, the languages and names the portal may declare.
	 *
	 * @param mixed $value The declared tab names per language.
	 *
	 * @return array<string, mixed>
	 */
	private function tabNamesByLanguage(mixed $value): array {
		$byLanguage = [];
		if (is_array($value) === false) {
			return $byLanguage;
		}

		foreach ($value as $locale => $names) {
			$kept = $this->tabNames(value: $names);
			if ($this->isLocale(locale: $locale) === true && $kept !== []) {
				$byLanguage[$locale] = $kept;
			}
		}

		return $byLanguage;
	}//end tabNamesByLanguage()

	/**
	 * The keys that take a named look (`tabStyle`, `itemAvatar`, `itemHead`): the look
	 * when the portal names a known one, else ''.
	 *
	 * @param array<array-key, mixed> $split The portal's `inboxSplit`.
	 *
	 * @return array<string, string>
	 *
	 * @spec openspec/changes/archive/2026-12-26-inbox-split-avatars/tasks.md#t1
	 */
	private function looks(array $split): array {
		$out = [];
		foreach (self::LOOKS as $key => $looks) {
			$out[$key] = '';
			if (in_array(($split[$key] ?? ''), $looks, true) === true) {
				$out[$key] = $split[$key];
			}
		}

		return $out;
	}//end looks()

	/**
	 * The fixed tabs the portal names, each once, in its order; [] keeps all three.
	 *
	 * @param mixed $value The portal's `tabs`.
	 *
	 * @return list<string>
	 */
	private function tabs(mixed $value): array {
		if (is_array($value) === false) {
			return [];
		}

		$out = [];
		foreach ($value as $tab) {
			if (in_array($tab, self::TABS, true) === true && in_array($tab, $out, true) === false) {
				$out[] = $tab;
			}
		}

		return $out;
	}//end tabs()

	/**
	 * A name per fixed tab, empty names left out.
	 *
	 * @param mixed $value The names, keyed by tab.
	 *
	 * @return array<string, string>
	 */
	private function tabNames(mixed $value): array {
		if (is_array($value) === false) {
			return [];
		}

		$out = [];
		foreach (self::TABS as $tab) {
			$name = $this->text(value: ($value[$tab] ?? ''));
			if ($name !== '') {
				$out[$tab] = $name;
			}
		}

		return $out;
	}//end tabNames()

	/**
	 * A text per language tag (`en`, `en-GB`), empty texts left out.
	 *
	 * @param mixed $value The texts, keyed by language.
	 *
	 * @return array<string, string>
	 */
	private function perLanguage(mixed $value): array {
		if (is_array($value) === false) {
			return [];
		}

		$out = [];
		foreach ($value as $locale => $line) {
			$text = $this->text(value: $line);
			if ($this->isLocale(locale: $locale) === true && $text !== '') {
				$out[$locale] = $text;
			}
		}

		return $out;
	}//end perLanguage()

	/**
	 * Whether a key is a language tag.
	 *
	 * @param mixed $locale The key.
	 *
	 * @return bool
	 */
	private function isLocale(mixed $locale): bool {
		return is_string($locale) === true && preg_match('/^[a-z]{2}(-[A-Za-z]{2})?$/', $locale) === 1;
	}//end isLocale()

	/**
	 * A scalar as trimmed text, capped; anything else as ''.
	 *
	 * @param mixed $value The value.
	 *
	 * @return string
	 */
	private function text(mixed $value): string {
		if (is_scalar($value) === false) {
			return '';
		}

		return mb_substr(trim((string) $value), 0, self::TEXT_LENGTH);
	}//end text()
}//end class
