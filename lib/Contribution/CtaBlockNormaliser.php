<?php

/**
 * Portaliq Cta Block Normaliser (site-mijn-omgeving-components)
 *
 * A `cta` block names exactly one target: an action of its contribution (as
 * before), a page of its contribution, or a route inside the portal. On a
 * record page it may open that target for the open record (`withRecord`),
 * and its label may hold `{title}`, the record's title as plain text.
 *
 * SECURITY: a route must start with a single `/` and carry no scheme, host
 * or `//`, so a contribution can never send a resident off the portal from a
 * tile that looks like its own. A cta naming none or more than one target is
 * dropped.
 *
 * @category Contribution
 * @package  OCA\Portaliq\Contribution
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
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-cta-block-may-open-a-page-or-a-site-route-for-the-open-record-with-the-record-in-its-label-req-smo-024
 */

declare(strict_types=1);

namespace OCA\Portaliq\Contribution;

/**
 * Normalises a `cta` block.
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-cta-block-may-open-a-page-or-a-site-route-for-the-open-record-with-the-record-in-its-label-req-smo-024
 */
class CtaBlockNormaliser {
	/**
	 * The longest label a cta may carry.
	 */
	private const MAX_LABEL_LENGTH = 120;

	/**
	 * A `cta` block, or null when it names no single valid target or no label.
	 *
	 * @param array<string, mixed> $block     The declared block.
	 * @param array<int, string>   $actionIds The contribution's action ids.
	 * @param array<int, string>   $pageIds   The contribution's page ids.
	 *
	 * @return array<string, mixed>|null
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-cta-block-may-open-a-page-or-a-site-route-for-the-open-record-with-the-record-in-its-label-req-smo-024
	 */
	public function normalise(array $block, array $actionIds, array $pageIds): ?array {
		$label = ($block['label'] ?? null);
		if (is_string($label) === false || trim($label) === '' || mb_strlen($label) > self::MAX_LABEL_LENGTH) {
			return null;
		}

		$declared = array_filter(
			['action' => ($block['action'] ?? null), 'page' => ($block['page'] ?? null), 'route' => ($block['route'] ?? null)],
			static fn ($value): bool => $value !== null
		);
		if (count($declared) !== 1) {
			return null;
		}

		$key = (string)array_key_first($declared);
		if ($this->resolves(key: $key, value: $declared[$key], actionIds: $actionIds, pageIds: $pageIds) === false) {
			return null;
		}

		return $this->withOptions(entry: ['type' => 'cta', $key => $declared[$key], 'label' => trim($label)], block: $block);
	}//end normalise()

	/**
	 * A cta with its optional keys: `withRecord`, `labelWhenEmpty`,
	 * `messageTo`, the group heading and line, and the icon.
	 *
	 * @param array<string, mixed> $entry The cta so far.
	 * @param array<string, mixed> $block The declared block.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-cta-label-may-name-any-field-of-the-open-record
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-message-button-opens-the-form-with-its-teacher-chosen
	 */
	private function withOptions(array $entry, array $block): array {
		if (($block['withRecord'] ?? null) === true) {
			$entry['withRecord'] = true;
		}

		return $entry + $this->labelWhenEmptyOf(block: $block) + $this->messageToOf(block: $block)
			+ $this->groupOf(block: $block) + $this->iconOf(block: $block) + $this->textOf(block: $block);
	}//end withOptions()

	/**
	 * `text`, the line a tile says under its label ("Een digitaal gewaarmerkt
	 * uittreksel ..."), when it is a usable line: a string of at most four
	 * labels long (cta-tile-text).
	 *
	 * @param array<string, mixed> $block The declared block.
	 *
	 * @return array<string, string>
	 *
	 * @spec openspec/changes/cta-tile-text/specs/portal-contribution-contract/spec.md
	 */
	private function textOf(array $block): array {
		$text = ($block['text'] ?? null);
		if (is_string($text) === false || trim($text) === '' || mb_strlen($text) > (4 * self::MAX_LABEL_LENGTH)) {
			return [];
		}

		return ['text' => trim($text)];
	}//end textOf()

	/**
	 * `labelWhenEmpty`, the label shown when a field the label names is empty
	 * on the open record ("Bericht aan {teacherName}" without a teacher reads
	 * "Bericht sturen"), when it is a usable label.
	 *
	 * @param array<string, mixed> $block The declared block.
	 *
	 * @return array<string, string>
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-cta-label-may-name-any-field-of-the-open-record
	 */
	private function labelWhenEmptyOf(array $block): array {
		$fallback = ($block['labelWhenEmpty'] ?? null);
		if (is_string($fallback) === false || trim($fallback) === '' || mb_strlen($fallback) > self::MAX_LABEL_LENGTH) {
			return [];
		}

		return ['labelWhenEmpty' => trim($fallback)];
	}//end labelWhenEmptyOf()

	/**
	 * `messageTo`, the field of the open record that holds the staff member a
	 * "Bericht aan ..." button writes to, when it is a plain field name.
	 *
	 * @param array<string, mixed> $block The declared block.
	 *
	 * @return array<string, string>
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-message-button-opens-the-form-with-its-teacher-chosen
	 */
	private function messageToOf(array $block): array {
		$field = ($block['messageTo'] ?? null);
		if (is_string($field) === false || preg_match('/^[A-Za-z0-9_]{1,64}$/', $field) !== 1) {
			return [];
		}

		return ['messageTo' => $field];
	}//end messageToOf()

	/**
	 * The heading and line a run of tiles stands under, declared on its first
	 * tile (board MyOverview, "Wat kan ik regelen" over "Dit kunt u meteen
	 * online regelen."). A heading over 120 or a line over 240 characters is
	 * dropped; a line without a heading is dropped too.
	 *
	 * @param array<string, mixed> $block The declared block.
	 *
	 * @return array<string, string> `groupHeading` and `groupLead`, or neither.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-run-of-tiles-may-stand-under-a-heading-and-a-line
	 */
	private function groupOf(array $block): array {
		$heading = ($block['groupHeading'] ?? null);
		if (is_string($heading) === false || trim($heading) === '' || mb_strlen($heading) > self::MAX_LABEL_LENGTH) {
			return [];
		}

		$out  = ['groupHeading' => trim($heading)];
		$lead = ($block['groupLead'] ?? null);
		if (is_string($lead) === true && trim($lead) !== '' && mb_strlen($lead) <= (2 * self::MAX_LABEL_LENGTH)) {
			$out['groupLead'] = trim($lead);
		}

		return $out;
	}//end groupOf()

	/**
	 * The icon a tile draws before its label (board MyOverview, "Wat kan ik
	 * regelen"): a named icon from the site's task-tile family (`icon`), or
	 * the author's own path on the 24 grid (`iconPath`), held to SVG path
	 * data of at most 400 characters so it can draw a shape but never carry
	 * markup. A malformed value is dropped.
	 *
	 * @param array<string, mixed> $block The declared block.
	 *
	 * @return array<string, string> `icon`, `iconPath`, both or neither.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-tile-under-a-heading-may-draw-an-icon-before-its-label
	 */
	private function iconOf(array $block): array {
		$out  = [];
		$name = ($block['icon'] ?? null);
		if (is_string($name) === true && preg_match('/^[A-Za-z][A-Za-z0-9]{0,39}$/', $name) === 1) {
			$out['icon'] = $name;
		}

		$path = ($block['iconPath'] ?? null);
		if (is_string($path) === true && trim($path) !== '' && strlen(trim($path)) <= 400
			&& preg_match('/^[MmLlHhVvCcSsQqTtAaZz0-9 .,-]+$/', trim($path)) === 1
		) {
			$out['iconPath'] = trim($path);
		}

		return $out;
	}//end iconOf()

	/**
	 * Whether a declared target resolves: a known action or page, or a route
	 * inside the portal.
	 *
	 * @param string             $key       `action`, `page` or `route`.
	 * @param mixed              $value     The declared target.
	 * @param array<int, string> $actionIds The contribution's action ids.
	 * @param array<int, string> $pageIds   The contribution's page ids.
	 *
	 * @return bool
	 */
	private function resolves(string $key, mixed $value, array $actionIds, array $pageIds): bool {
		if ($key === 'action') {
			return in_array($value, $actionIds, true);
		}

		if ($key === 'page') {
			return in_array($value, $pageIds, true);
		}

		return is_string($value) === true
			&& preg_match('#^/(?!/)[A-Za-z0-9._~\-/%]*$#', $value) === 1
			&& str_contains($value, '//') === false;
	}//end resolves()
}//end class
