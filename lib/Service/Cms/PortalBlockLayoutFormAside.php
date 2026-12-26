<?php

/**
 * Portaliq Portal Block Layout Form Aside
 *
 * The column beside a stepped action form (board conduction/PtRequest): a
 * summary that lists the answers to named fields, and a "what happens next"
 * list of short lines. Each title per language under `titles`; the lines a list,
 * or a list per language. The site lists only fields the action declares;
 * anything else is left out here, never guessed.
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
 * @spec openspec/changes/request-form-steps-summary/specs/portal-contribution-contract/spec.md#requirement-a-stepped-action-form-may-show-a-summary-and-next-steps-column
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Cms;

/**
 * Holds an action form's aside to a fixed shape.
 *
 * @spec openspec/changes/request-form-steps-summary/specs/portal-contribution-contract/spec.md#requirement-a-stepped-action-form-may-show-a-summary-and-next-steps-column
 */
class PortalBlockLayoutFormAside {

	/**
	 * A field id.
	 *
	 * @var string
	 */
	private const ID = '/^[A-Za-z][A-Za-z0-9_-]{0,63}$/';

	/**
	 * A language key.
	 *
	 * @var string
	 */
	private const LOCALE = '/^[a-z]{2}(-[A-Za-z]{2})?$/';

	/**
	 * The longest text kept.
	 *
	 * @var integer
	 */
	private const TEXT_LENGTH = 240;

	/**
	 * The aside as `{summary?, next?}`, or empty when it keeps neither.
	 *
	 * @param mixed $aside The aside as stored.
	 *
	 * @return array<string, array<string, mixed>> The aside.
	 *
	 * @spec openspec/changes/request-form-steps-summary/specs/portal-contribution-contract/spec.md#requirement-a-stepped-action-form-may-show-a-summary-and-next-steps-column
	 */
	public function keep(mixed $aside): array {
		if (is_array($aside) === false) {
			return [];
		}

		$out     = [];
		$summary = ($aside['summary'] ?? null);
		if (is_array($summary) === true) {
			$named  = (array) ($summary['fields'] ?? []);
			$fields = array_values(array_filter($named, fn (mixed $name): bool => $this->isId(value: $name)));
			if ($fields !== []) {
				$out['summary'] = array_merge($this->titleOf(raw: $summary), ['fields' => array_slice($fields, 0, 30)]);
			}
		}

		$next = ($aside['next'] ?? null);
		if (is_array($next) === true) {
			$lines = $this->lines(lines: ($next['lines'] ?? null));
			if ($lines !== []) {
				$out['next'] = array_merge($this->titleOf(raw: $next), ['lines' => $lines]);
			}
		}

		return $out;
	}//end keep()

	/**
	 * The lines: a list of at most eight texts, or such a list per language.
	 *
	 * @param mixed $lines The lines as stored.
	 *
	 * @return array<int|string, mixed> The lines.
	 */
	private function lines(mixed $lines): array {
		if (is_array($lines) === false) {
			return [];
		}

		if (array_is_list($lines) === true) {
			return $this->texts(values: $lines);
		}

		$out = [];
		foreach ($lines as $locale => $list) {
			$texts = $this->texts(values: (array) $list);
			if (is_string($locale) === true && preg_match(self::LOCALE, $locale) === 1 && $texts !== []) {
				$out[$locale] = $texts;
			}
		}

		return $out;
	}//end lines()

	/**
	 * At most eight non-empty texts.
	 *
	 * @param array<mixed> $values The values as stored.
	 *
	 * @return array<int, string> The texts.
	 */
	private function texts(array $values): array {
		$texts = array_map(fn (mixed $value): string => $this->text(value: $value), array_values($values));
		return array_slice(array_values(array_filter($texts, static fn (string $text): bool => $text !== '')), 0, 8);
	}//end texts()

	/**
	 * The title and its per-language words, where given.
	 *
	 * @param array<string, mixed> $raw The summary or next list as stored.
	 *
	 * @return array<string, mixed> The words.
	 */
	private function titleOf(array $raw): array {
		$out   = [];
		$title = $this->text(value: ($raw['title'] ?? ''));
		if ($title !== '') {
			$out['title'] = $title;
		}

		$titles = [];
		foreach ((array) ($raw['titles'] ?? []) as $locale => $text) {
			$text = $this->text(value: $text);
			if (is_string($locale) === true && preg_match(self::LOCALE, $locale) === 1 && $text !== '') {
				$titles[$locale] = $text;
			}
		}

		if ($titles !== []) {
			$out['titles'] = $titles;
		}

		return $out;
	}//end titleOf()

	/**
	 * A scalar as trimmed text, capped.
	 *
	 * @param mixed $value The value.
	 *
	 * @return string The text, or '' for anything else.
	 */
	private function text(mixed $value): string {
		if (is_scalar($value) === false) {
			return '';
		}

		return mb_substr(trim((string) $value), 0, self::TEXT_LENGTH);
	}//end text()

	/**
	 * Whether a value is a field id.
	 *
	 * @param mixed $value The value.
	 *
	 * @return bool
	 */
	private function isId(mixed $value): bool {
		return is_string($value) === true && preg_match(self::ID, $value) === 1;
	}//end isId()
}//end class
