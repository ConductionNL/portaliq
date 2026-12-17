<?php

/**
 * Portaliq Documents Block Keys
 *
 * A documents block's own keys: the board keys, `eachRecord` with its
 * title and subtitle fields, `together` and `rowWhen`; and the collections
 * a page's detail blocks show, which a documents block beside them follows.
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
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-documents-block-may-show-the-documents-of-every-record-it-can-read
 */

declare(strict_types=1);

namespace OCA\Portaliq\Contribution;

/**
 * Keeps a documents block's keys in shape. Built by ListBlockNormaliser.
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-documents-block-may-show-the-documents-of-every-record-it-can-read
 */
final class DocumentsBlockKeys {
	/**
	 * A documents block's own keys: the board keys, and `eachRecord: true`
	 * for one group per row of its collection, headed by the row's projected
	 * `titleFields` and `subtitleFields`.
	 *
	 * @param array<string, mixed> $block      The declared block.
	 * @param array<string, mixed> $collection The block's collection.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-documents-block-may-show-the-documents-of-every-record-it-can-read
	 * @spec openspec/changes/archive/2026-11-29-documents-grouped-per-record/tasks.md#task-1
	 */
	public function keys(array $block, array $collection): array {
		// The upload button beside the heading (zuiddrecht-resident-pages-match-the-boards).
		$out = (new BoardKeys())->documentsKeys(block: $block);
		// The bundle button shows only when the collection declares the
		// method that answers the bundle (documents-grouped-per-record).
		if (is_string($collection['documents']['bundle'] ?? null) === false) {
			unset($out['bulkDownload']);
		}

		if (($block['eachRecord'] ?? null) !== true) {
			return $out;
		}

		$out['eachRecord'] = true;
		foreach (['titleFields', 'subtitleFields'] as $key) {
			$names = (new CollectionProjection())->projectedNames(value: ($block[$key] ?? null), collection: $collection);
			if ($names !== []) {
				$out[$key] = $names;
			}
		}

		// One card with the papers of every row instead of a group per row,
		// optionally of the rows whose field holds one of the listed values
		// (the proofs of the paid invoices, board zuidwaard/PtInvoices).
		if (($block['together'] ?? null) === true) {
			$out['together'] = true;
		}

		$rowWhen = $this->rowWhen(value: ($block['rowWhen'] ?? null), collection: $collection);
		if ($rowWhen !== null) {
			$out['rowWhen'] = $rowWhen;
		}

		return $out;
	}//end keys()

	/**
	 * An each-record documents block's `rowWhen`: a projected field and a
	 * non-empty list of scalar values; null for anything else, so a block
	 * with a malformed one reads every row as before.
	 *
	 * @param mixed                $value      The declared `rowWhen`.
	 * @param array<string, mixed> $collection The block's collection.
	 *
	 * @return array{field: string, in: array<int, string|int|float|bool>}|null
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-an-each-record-documents-block-may-gather-the-papers-of-some-records-in-one-card
	 */
	private function rowWhen(mixed $value, array $collection): ?array {
		if (is_array($value) === false || is_string($value['field'] ?? null) === false || is_array($value['in'] ?? null) === false) {
			return null;
		}

		$field = (new CollectionProjection())->projectedNames(value: [$value['field']], collection: $collection);
		$in    = array_values(array_filter($value['in'], static fn (mixed $one): bool => is_scalar($one) === true));
		if ($field === [] || $in === []) {
			return null;
		}

		return ['field' => $field[0], 'in' => $in];
	}//end rowWhen()

	/**
	 * The collections the page's `detail` blocks show a row of.
	 *
	 * @param array<int, array<string, mixed>> $blocks The page's normalised blocks.
	 *
	 * @return array<int, string>
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-documents-block-may-follow-the-row-a-detail-block-shows
	 */
	public function detailCollections(array $blocks): array {
		$collections = [];
		foreach ($blocks as $block) {
			if (($block['type'] ?? null) === 'detail' && is_string(($block['collection'] ?? null)) === true) {
				$collections[] = $block['collection'];
			}
		}

		return $collections;
	}//end detailCollections()
}//end class
