<?php

/**
 * Portaliq Block Lead
 *
 * A declared overview collection block MAY lead its table with its own
 * sentence in place of the collection's (board conduction/PtHome: "3 open,
 * 1 wacht op jou. Reactietijd deze maand: 1 uur 40."): `lead` in the shape of
 * a collection's lead, and `leads` the same per language code.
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
 * @spec openspec/changes/archive/2026-12-31-overview-lead-average/specs/site-mijn-omgeving/spec.md#requirement-an-overview-collection-may-lead-its-table-with-its-own-sentence
 */

declare(strict_types=1);

namespace OCA\Portaliq\Contribution;

/**
 * Keeps a block's well-formed `lead` and `leads`, or nothing.
 *
 * @spec openspec/changes/archive/2026-12-31-overview-lead-average/specs/site-mijn-omgeving/spec.md#requirement-an-overview-collection-may-lead-its-table-with-its-own-sentence
 */
class BlockLead {
	/**
	 * The block's `lead` and `leads`, each only when well-formed.
	 *
	 * @param array<mixed> $block The declared block.
	 *
	 * @return array<string, mixed> `lead` and `leads`, each only when valid.
	 *
	 * @spec openspec/changes/archive/2026-12-31-overview-lead-average/specs/site-mijn-omgeving/spec.md#requirement-an-overview-collection-may-lead-its-table-with-its-own-sentence
	 * @spec openspec/changes/start-tickets-match-board/specs/portal-contribution-contract/spec.md#requirement-a-blocks-empty-lead-says-no-counted-line
	 */
	public function keys(array $block): array {
		$out = [];
		// An empty list says no line in place of the collection's (board commonground/PtStart "Open tickets").
		if (($block['lead'] ?? null) === []) {
			$out['lead'] = [];
		}

		$lead = $this->leadOf(declared: ($block['lead'] ?? null));
		if ($lead !== null) {
			$out['lead'] = $lead;
		}

		$leads = $this->perLanguage(declared: ($block['leads'] ?? null));
		if ($leads !== []) {
			$out['leads'] = $leads;
		}

		return $out;
	}//end keys()

	/**
	 * The well-formed leads per two-letter language code.
	 *
	 * @param mixed $declared The declared `leads`.
	 *
	 * @return array<string, array<mixed>>
	 */
	private function perLanguage(mixed $declared): array {
		$leads = [];
		foreach ((array) $declared as $lang => $one) {
			$kept = $this->leadOf(declared: $one);
			if (is_string($lang) === true && preg_match('/^[a-z]{2}$/', $lang) === 1 && $kept !== null) {
				$leads[$lang] = $kept;
			}
		}

		return $leads;
	}//end perLanguage()

	/**
	 * One declared lead held to a collection lead's shape, or null.
	 *
	 * @param mixed $declared The declared lead.
	 *
	 * @return array<mixed>|null
	 */
	private function leadOf(mixed $declared): ?array {
		$kept = (new CollectionLeadKey())->normalise(collection: [CollectionLeadKey::KEY => $declared]);
		return ($kept[CollectionLeadKey::KEY] ?? null);
	}//end leadOf()
}//end class
