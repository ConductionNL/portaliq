<?php

/**
 * The figures and table cells of a public record on the plain page.
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @category Service
 * @package  OCA\Portaliq\Service\Cms
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * @link https://conduction.nl
 *
 * @spec openspec/changes/archive/2026-11-29-site-member-voting-record-and-confidential-papers/tasks.md#t3
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Cms;

/**
 * A record's summary as figures, and its rows as cells in column order, the
 * link column linking to the row's subject when it has one.
 *
 * @spec openspec/specs/site-council-records/spec.md#requirement-a-visitor-must-read-one-members-voting-record-without-signing-in-req-scr-006
 */
class PlainRecordCells {

	/**
	 * The summary as label, value and detail; a card without a label is left out.
	 *
	 * @param array<int|string, mixed> $summary The record's summary.
	 *
	 * @return list<array{label: string, value: string, detail: string}>
	 *
	 * @spec openspec/specs/site-council-records/spec.md#requirement-a-visitor-must-read-one-members-voting-record-without-signing-in-req-scr-006
	 */
	public function figures(array $summary): array {
		$figures = [];
		foreach ($summary as $card) {
			if (is_array($card) === false || (string)($card['label'] ?? '') === '') {
				continue;
			}

			$figures[] = [
				'label' => (string)$card['label'],
				'value' => (string)($card['value'] ?? ''),
				'detail' => (string)($card['detail'] ?? ''),
			];
		}

		return $figures;
	}//end figures()

	/**
	 * The rows as cells in column order; the link column links to the row's
	 * subject when it has one (a site path through the plain page, an http(s)
	 * address as it is).
	 *
	 * @param list<array<string, mixed>> $rows    The rows of this page.
	 * @param list<array<string, mixed>> $columns The record's columns.
	 * @param string                     $linkKey The column that links.
	 * @param PlainAddress               $address The addresses.
	 *
	 * @return list<list<array{text: string, href: string}>>
	 *
	 * @spec openspec/specs/site-council-records/spec.md#requirement-a-visitor-must-read-one-members-voting-record-without-signing-in-req-scr-006
	 */
	public function cells(array $rows, array $columns, string $linkKey, PlainAddress $address): array {
		$table = [];
		foreach ($rows as $row) {
			$cells = [];
			foreach ($columns as $column) {
				$key = (string)($column['key'] ?? '');
				$href = '';
				if ($key === $linkKey) {
					$href = $address->authored(link: (string)($row['subjectUrl'] ?? ''));
				}

				$cells[] = ['text' => (string)($row[$key] ?? ''), 'href' => $href];
			}

			$table[] = $cells;
		}

		return $table;
	}//end cells()
}//end class
