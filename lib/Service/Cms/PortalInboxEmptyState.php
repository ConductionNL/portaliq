<?php

/**
 * Portaliq Portal Inbox Empty State (inbox-empty-state)
 *
 * What the inbox shows while it holds no message, when a portal words it:
 * an optional mark (an SVG path), a sentence, a line under it and at most two
 * buttons, each a label and an in-site route like the greeting's
 * (board conduction/PtMessagesEmpty). Without a sentence there is no empty
 * state and the inbox keeps its plain "No messages." line.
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
 * @spec openspec/changes/inbox-empty-state/specs/portal-notifications-and-preferences/spec.md#requirement-a-portal-may-word-what-an-empty-inbox-shows
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Cms;

/**
 * Holds a portal's inbox empty state to a fixed shape.
 *
 * @spec openspec/changes/inbox-empty-state/specs/portal-notifications-and-preferences/spec.md#requirement-a-portal-may-word-what-an-empty-inbox-shows
 */
class PortalInboxEmptyState {

	/**
	 * The longest sentence or line, in characters.
	 */
	private const TEXT_LENGTH = 300;

	/**
	 * The empty state, well formed: `{title, titles, lede, ledes, iconPath, actions, aside}`,
	 * or null when it has no sentence.
	 *
	 * @param mixed $empty The portal's `inboxSplit.empty`.
	 *
	 * @return array<string, mixed>|null The empty state.
	 *
	 * @spec openspec/changes/inbox-empty-state/specs/portal-notifications-and-preferences/spec.md#requirement-a-portal-may-word-what-an-empty-inbox-shows
	 */
	public function project(mixed $empty): ?array {
		if (is_array($empty) === false) {
			return null;
		}

		$title = $this->text(value: ($empty['title'] ?? ''));
		if ($title === '') {
			return null;
		}

		return ['title' => $title] + $this->shape(empty: $empty);
	}//end project()

	/**
	 * Everything of a worded empty state but its sentence.
	 *
	 * @param array<mixed> $empty The portal's `inboxSplit.empty`.
	 *
	 * @return array<string, mixed> `titles`, `lede`, `ledes`, `iconPath`, `actions` and `aside`.
	 */
	private function shape(array $empty): array {
		return [
			'titles'   => $this->perLanguage(value: ($empty['titles'] ?? null)),
			'lede'     => $this->text(value: ($empty['lede'] ?? '')),
			'ledes'    => $this->perLanguage(value: ($empty['ledes'] ?? null)),
			'iconPath' => $this->svgPath(value: ($empty['iconPath'] ?? '')),
			'actions'  => (new PortalGreetingActions())->project(actions: ($empty['actions'] ?? null)),
			'aside'    => (new PortalNoteWidget())->project(widget: ($empty['aside'] ?? null)),
		];
	}//end shape()

	/**
	 * A text per language: keys are language tags, values plain text.
	 *
	 * @param mixed $value The texts.
	 *
	 * @return array<string, string> The texts.
	 */
	private function perLanguage(mixed $value): array {
		if (is_array($value) === false) {
			return [];
		}

		$out = [];
		foreach ($value as $locale => $line) {
			$text = $this->text(value: $line);
			if (is_string($locale) === true && preg_match('/^[a-z]{2}(-[A-Za-z]{2})?$/', $locale) === 1 && $text !== '') {
				$out[$locale] = $text;
			}
		}

		return $out;
	}//end perLanguage()

	/**
	 * An SVG path on a 24 px grid, or '' for anything else.
	 *
	 * @param mixed $value The path.
	 *
	 * @return string The path.
	 */
	private function svgPath(mixed $value): string {
		if (is_string($value) === false) {
			return '';
		}

		$path = substr(trim($value), 0, 2000);
		if (preg_match('/^[MmLlHhVvCcSsQqTtAaZz0-9 ,.eE-]+$/', $path) === 1) {
			return $path;
		}

		return '';
	}//end svgPath()

	/**
	 * A scalar as trimmed text of at most {@see self::TEXT_LENGTH} characters, else ''.
	 *
	 * @param mixed $value The value.
	 *
	 * @return string The text.
	 */
	private function text(mixed $value): string {
		if (is_scalar($value) === false) {
			return '';
		}

		return mb_substr(trim((string)$value), 0, self::TEXT_LENGTH);
	}//end text()
}//end class
