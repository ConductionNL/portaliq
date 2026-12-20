<?php

/**
 * Portaliq Segmented Block Keys
 *
 * The keys of a kpi block with `display: segmented`: its segments (each a
 * field, a label and a tone), its total field, its target and its unit.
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
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-the-overview-blocks-may-take-the-school-displays
 */

declare(strict_types=1);

namespace OCA\Portaliq\Contribution;

/**
 * Keeps a segmented kpi block's keys in shape. Built by SchoolBlockKeys.
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-the-overview-blocks-may-take-the-school-displays
 */
final class SegmentedBlockKeys {
	/**
	 * The longest unit.
	 */
	private const MAX_TEXT = 60;

	/**
	 * The most segments one bar shows.
	 */
	private const MAX_SEGMENTS = 5;

	/**
	 * The tones a segment may have.
	 */
	private const TONES = ['positive', 'waiting', 'warning'];

	/**
	 * A kpi block's segmented keys, or [] when it declares no usable segment.
	 *
	 * @param array<string, mixed> $block The declared block.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-the-overview-blocks-may-take-the-school-displays
	 */
	public function keys(array $block): array {
		if (($block['display'] ?? null) !== 'segmented') {
			return [];
		}

		$segments = $this->segments(declared: ($block['segments'] ?? null));
		if ($segments === []) {
			return [];
		}

		$out = ['display' => 'segmented', 'segments' => array_slice($segments, 0, self::MAX_SEGMENTS)];
		if ($this->isName(value: ($block['totalField'] ?? null)) === true) {
			$out['totalField'] = $block['totalField'];
		}

		$target = ($block['target'] ?? null);
		if ((is_int($target) === true || is_float($target) === true) && $target > 0) {
			$out['target'] = $target;
		}

		return $out + $this->unit(block: $block);
	}//end keys()

	/**
	 * The well-formed segments, each `{field, label, tone}`.
	 *
	 * @param mixed $declared The declared segments.
	 *
	 * @return array<int, array{field: string, label: string, tone: string}>
	 */
	private function segments(mixed $declared): array {
		$segments = [];
		foreach ((array)$declared as $segment) {
			if (is_array($segment) === false || $this->isName(value: ($segment['field'] ?? null)) === false
				|| $this->isName(value: ($segment['label'] ?? null)) === false
			) {
				continue;
			}

			$tone = 'positive';
			if (in_array(($segment['tone'] ?? null), self::TONES, true) === true) {
				$tone = $segment['tone'];
			}

			$segments[] = ['field' => $segment['field'], 'label' => trim($segment['label']), 'tone' => $tone];
		}

		return $segments;
	}//end segments()

	/**
	 * The block's unit, trimmed, when it is a short text.
	 *
	 * @param array<string, mixed> $block The declared block.
	 *
	 * @return array<string, string>
	 */
	private function unit(array $block): array {
		$text = ($block['unit'] ?? null);
		if (is_string($text) === true && trim($text) !== '' && mb_strlen(trim($text)) <= self::MAX_TEXT) {
			return ['unit' => trim($text)];
		}

		return [];
	}//end unit()

	/**
	 * Whether a value is a non-empty string.
	 *
	 * @param mixed $value The value.
	 *
	 * @return bool
	 */
	private function isName(mixed $value): bool {
		return is_string($value) === true && trim($value) !== '';
	}//end isName()
}//end class
