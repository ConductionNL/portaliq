<?php

/**
 * Portaliq Row Subtitle Template (rows-subtitle-template)
 *
 * A dated row's `subtitleTemplate` ("invoice {invoiceNumber} · {invoiceDate} ·
 * pay before {dueDate}") and its per-status `subtitleTemplates`, kept by the
 * rule a row's title template follows.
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
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-dated-row-may-write-its-sub-line-as-a-sentence-with-fields
 */

declare(strict_types=1);

namespace OCA\Portaliq\Contribution;

/**
 * Keeps a `display: rows` block's `subtitleTemplate` and `subtitleTemplates`.
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-dated-row-may-write-its-sub-line-as-a-sentence-with-fields
 */
class RowSubtitleTemplate {
	/**
	 * The most status values a block may give its own sentence.
	 */
	private const MAX_STATES = 20;

	/**
	 * The block's sub-line sentences when its display is `rows`: the default
	 * `subtitleTemplate` and the `subtitleTemplates` per stored status value,
	 * each kept only when it names fields the collection projects.
	 *
	 * @param string                    $display    The block's display.
	 * @param array<string, mixed>      $block      The declared block.
	 * @param array<string, mixed>|null $collection The collection it reads, or null when unknown.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-dated-row-may-write-its-sub-line-as-a-sentence-with-fields
	 */
	public function keys(string $display, array $block, ?array $collection): array {
		if ($display !== 'rows') {
			return [];
		}

		$out     = [];
		$default = $this->kept(declared: ($block['subtitleTemplate'] ?? null), collection: ($collection ?? []));
		if ($default !== null) {
			$out['subtitleTemplate'] = $default;
		}

		$perState = $this->perState(declared: ($block['subtitleTemplates'] ?? null), collection: ($collection ?? []));
		if ($perState !== []) {
			$out['subtitleTemplates'] = $perState;
		}

		return $out;
	}//end keys()

	/**
	 * The per-status sentences that fit, keyed by the stored status value.
	 *
	 * @param mixed                $declared   The declared map.
	 * @param array<string, mixed> $collection The collection.
	 *
	 * @return array<string, string>
	 */
	private function perState(mixed $declared, array $collection): array {
		if (is_array($declared) === false) {
			return [];
		}

		$kept = [];
		foreach ($declared as $state => $template) {
			if (count($kept) >= self::MAX_STATES) {
				break;
			}

			$sentence = $this->kept(declared: $template, collection: $collection);
			if ($sentence !== null && (string) $state !== '') {
				$kept[(string) $state] = $sentence;
			}
		}

		return $kept;
	}//end perState()

	/**
	 * One sentence by the title-template rule, or null when it does not fit.
	 *
	 * @param mixed                $declared   The declared sentence.
	 * @param array<string, mixed> $collection The collection.
	 *
	 * @return string|null
	 */
	private function kept(mixed $declared, array $collection): ?string {
		$keys = (new TaskTitleTemplate())->keys(declared: $declared, collection: $collection);
		return ($keys['titleTemplate'] ?? null);
	}//end kept()
}//end class
