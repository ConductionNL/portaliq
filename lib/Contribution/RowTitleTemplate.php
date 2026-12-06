<?php

/**
 * Portaliq Row Title Template (dated-row-title-template)
 *
 * A dated row's `titleTemplate` ("{givenName} {familyName}"), kept by the
 * rule a task's title template follows.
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
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-dated-row-may-be-titled-by-a-sentence-with-fields
 */

declare(strict_types=1);

namespace OCA\Portaliq\Contribution;

/**
 * Keeps a `display: rows` block's `titleTemplate`.
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-dated-row-may-be-titled-by-a-sentence-with-fields
 */
class RowTitleTemplate {
	/**
	 * The block's `titleTemplate` when its display is `rows` and the sentence
	 * names only fields the collection projects (a place may name a path into
	 * one: `{invoiceLines.0.itemName}`); else nothing. Without one
	 * the row's title stays its title fields joined by a dot.
	 *
	 * @param string                    $display    The block's display.
	 * @param array<string, mixed>      $block      The declared block.
	 * @param array<string, mixed>|null $collection The collection it reads, or null when unknown.
	 *
	 * @return array<string, string>
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-dated-row-may-be-titled-by-a-sentence-with-fields
	 */
	public function keys(string $display, array $block, ?array $collection): array {
		if ($display !== 'rows') {
			return [];
		}

		$sentence = (new RowSentence())->kept(declared: ($block['titleTemplate'] ?? null), collection: ($collection ?? []));
		if ($sentence === null) {
			return [];
		}

		return ['titleTemplate' => $sentence];
	}//end keys()
}//end class
