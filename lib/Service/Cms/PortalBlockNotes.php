<?php

/**
 * Portaliq Portal Block Notes
 *
 * A short note a portal places under a block an app contributes to the own
 * area: a heading, one or two sentences and at most one link to a page of
 * the site, optionally in other languages. The block is named by its
 * collection id, and optionally by the app that contributes it. The words
 * are the portal's own (an offer, a contract, a phone number), so the app's
 * page stays generic. An entry without a collection or without a text is
 * left out, and a link whose route is not an in-site path is dropped, so
 * nothing a record holds reaches a visitor as it came.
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
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-place-a-note-under-a-contributed-block
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Cms;

/**
 * Holds a portal's block notes to a fixed shape.
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-place-a-note-under-a-contributed-block
 */
class PortalBlockNotes {

	/**
	 * At most this many notes per portal.
	 */
	public const MAX = 12;

	/**
	 * The longest heading or link label, in characters.
	 */
	private const LABEL_LENGTH = 80;

	/**
	 * The longest note text, in characters.
	 */
	private const TEXT_LENGTH = 400;

	/**
	 * The notes, well formed: `[{collection, app?, title?, text, link?, translations?}]`.
	 *
	 * @param mixed $notes The portal's `blockNotes`.
	 *
	 * @return array<int, array<string, mixed>> The notes, at most {@see self::MAX}.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-place-a-note-under-a-contributed-block
	 */
	public function project(mixed $notes): array {
		if (is_array($notes) === false || array_is_list($notes) === false) {
			return [];
		}

		$out = [];
		foreach ($notes as $note) {
			$one = $this->note(note: $note);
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
	 * One note, or null when it names no collection or has no text.
	 *
	 * @param mixed $note One entry.
	 *
	 * @return array<string, mixed>|null The note.
	 */
	private function note(mixed $note): ?array {
		if (is_array($note) === false) {
			return null;
		}

		$collection = $this->text(value: ($note['collection'] ?? ''), length: self::LABEL_LENGTH);
		$words      = $this->words(words: $note);
		if (preg_match('/^[A-Za-z][A-Za-z0-9_-]*$/', $collection) !== 1 || isset($words['text']) === false) {
			return null;
		}

		$one = ['collection' => $collection];
		$app = $this->text(value: ($note['app'] ?? ''), length: self::LABEL_LENGTH);
		if (preg_match('/^[a-z][a-z0-9_]*$/', $app) === 1) {
			$one['app'] = $app;
		}

		$one   = array_merge($one, $words);
		$link  = $this->link(words: $note);
		$route = $this->text(value: ($link['route'] ?? ''), length: self::TEXT_LENGTH);
		if (isset($one['label']) === true && preg_match('#^/(?!/)[^\s]*$#', $route) === 1) {
			$one['route'] = $route;
		}

		if (isset($one['route']) === false) {
			unset($one['label']);
		}

		$one = array_merge($one, $this->placing(note: $note));

		$translations = $this->translations(translations: ($note['translations'] ?? null));
		if ($translations !== []) {
			$one['translations'] = $translations;
		}

		return $one;
	}//end note()

	/**
	 * Where the note stands: the block's `type` when the note is for one
	 * block of its collection, and `place: aside` for the page's side column
	 * instead of under its block.
	 *
	 * @param array<string, mixed> $note The note as stored.
	 *
	 * @return array<string, string> The type and place, each only when set.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-lay-out-the-blocks-an-app-contributes
	 */
	private function placing(array $note): array {
		$out  = [];
		$type = $this->text(value: ($note['type'] ?? ''), length: self::LABEL_LENGTH);
		if (preg_match('/^[A-Za-z][A-Za-z0-9_-]*$/', $type) === 1) {
			$out['type'] = $type;
		}

		if (($note['place'] ?? null) === 'aside') {
			$out['place'] = 'aside';
		}

		return $out;
	}//end placing()

	/**
	 * The words of a note or of one of its languages: `{title?, text?, label?}`.
	 *
	 * @param array<string, mixed> $words The entry, or one language of it.
	 *
	 * @return array<string, string> The words that are set.
	 */
	private function words(array $words): array {
		$out   = [];
		$title = $this->text(value: ($words['title'] ?? ''), length: self::LABEL_LENGTH);
		$text  = $this->text(value: ($words['text'] ?? ''), length: self::TEXT_LENGTH);
		$label = $this->text(value: ($this->link(words: $words)['label'] ?? ($words['label'] ?? '')), length: self::LABEL_LENGTH);
		if ($title !== '') {
			$out['title'] = $title;
		}

		if ($text !== '') {
			$out['text'] = $text;
		}

		if ($label !== '') {
			$out['label'] = $label;
		}

		return $out;
	}//end words()

	/**
	 * The entry's `link`, or [] when it is not an object.
	 *
	 * @param array<string, mixed> $words The entry, or one language of it.
	 *
	 * @return array<string, mixed> The link.
	 */
	private function link(array $words): array {
		$link = ($words['link'] ?? null);
		if (is_array($link) === false) {
			return [];
		}

		return $link;
	}//end link()

	/**
	 * The words per language: keys are language tags, values `{title?, text?, label?}`.
	 *
	 * @param mixed $translations The entry's `translations`.
	 *
	 * @return array<string, array<string, string>> The translations.
	 */
	private function translations(mixed $translations): array {
		if (is_array($translations) === false) {
			return [];
		}

		$out = [];
		foreach ($translations as $locale => $words) {
			if (is_string($locale) === false || preg_match('/^[a-z]{2}(-[A-Za-z]{2})?$/', $locale) !== 1 || is_array($words) === false) {
				continue;
			}

			$one = $this->words(words: $words);
			if ($one !== []) {
				$out[$locale] = $one;
			}
		}

		return $out;
	}//end translations()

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
