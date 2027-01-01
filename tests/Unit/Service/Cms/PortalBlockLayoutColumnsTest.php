<?php

/**
 * Tests for PortalBlockLayoutColumns: the columns a collection table draws.
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Service\Cms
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
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-table-block-may-draw-a-column-of-its-own
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Cms;

use OCA\Portaliq\Service\Cms\PortalBlockLayout;
use OCA\Portaliq\Service\Cms\PortalBlockLayoutColumns;
use PHPUnit\Framework\TestCase;

/**
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-table-block-may-draw-a-column-of-its-own
 */
class PortalBlockLayoutColumnsTest extends TestCase {

	/**
	 * Names pick, objects keep their field, headings, render and item field; each field once.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-table-block-may-draw-a-column-of-its-own
	 */
	public function testColumnsKeepNamesAndOwnColumns(): void {
		$out = (new PortalBlockLayoutColumns())->forEntry(
			entry: [
				'columns' => [
					'invoiceNumber',
					[
						'field'  => 'invoiceDate',
						'label'  => ' Periode ',
						'labels' => ['en' => 'Period', 'bad lang' => 'x', 'de' => ''],
						'render' => 'month',
						'extra'  => 'dropped',
					],
					['field' => 'invoiceLines', 'label' => 'Omschrijving', 'itemField' => 'itemName'],
					'invoiceNumber',
					['field' => 'netAmount', 'render' => '<script>', 'itemField' => 'a b'],
					['field' => 'bad name'],
					['label' => 'no field'],
					7,
					'@self.updated',
				],
			]
		);

		$this->assertSame(
			expected: ['columns' => [
				'invoiceNumber',
				['field' => 'invoiceDate', 'label' => 'Periode', 'labels' => ['en' => 'Period'], 'render' => 'month'],
				['field' => 'invoiceLines', 'label' => 'Omschrijving', 'itemField' => 'itemName'],
				['field' => 'netAmount'],
				'@self.updated',
			],
			],
			actual: $out
		);
	}//end testColumnsKeepNamesAndOwnColumns()

	/**
	 * No list, or nothing kept, draws every column; at most twenty are kept.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-table-block-may-draw-a-column-of-its-own
	 */
	public function testNothingKeptDrawsEveryColumnAndTwentyAtMost(): void {
		$columns = new PortalBlockLayoutColumns();
		$this->assertSame(expected: [], actual: $columns->forEntry(entry: []));
		$this->assertSame(expected: [], actual: $columns->forEntry(entry: ['columns' => 'title']));
		$this->assertSame(expected: [], actual: $columns->forEntry(entry: ['columns' => [['field' => 3]]]));

		$many = array_map(static fn (int $i): string => 'f'.$i, range(1, 30));
		$this->assertCount(expectedCount: 20, haystack: $columns->forEntry(entry: ['columns' => $many])['columns']);
	}//end testNothingKeptDrawsEveryColumnAndTwentyAtMost()

	/**
	 * Mijn commonground's invoice table keeps its own Periode, Omschrijving and Bedrag columns.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-table-block-may-draw-a-column-of-its-own
	 */
	public function testTheCommongroundInvoicesTableDrawsItsOwnColumns(): void {
		$file   = dirname(path: __DIR__, levels: 4).'/lib/Settings/sites/mijn-commonground.json';
		$layout = json_decode(json: (string) file_get_contents(filename: $file), associative: true)['portal']['blockLayout'];
		$found  = array_values(
			array_filter(
				(new PortalBlockLayout())->project(layout: $layout),
				static fn (array $entry): bool => ($entry['collection'] ?? '') === 'salesInvoices' && isset($entry['columns']) === true
			)
		);

		$this->assertCount(expectedCount: 1, haystack: $found);
		$fields = array_map(static fn (mixed $column): string => ($column['field'] ?? $column), $found[0]['columns']);
		$this->assertSame(expected: ['invoiceNumber', 'invoiceDate', 'invoiceLines', 'netAmount', 'lifecycleState', 'id'], actual: $fields);
		$this->assertSame(expected: 'month', actual: $found[0]['columns'][1]['render']);
		$this->assertSame(expected: 'pdf · UBL', actual: $found[0]['columns'][5]['word']);
		$this->assertSame(expected: 'itemName', actual: $found[0]['columns'][2]['itemField']);
	}//end testTheCommongroundInvoicesTableDrawsItsOwnColumns()
	/**
	 * An open column keeps its word per language; without a word it reads as text.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-table-block-column-may-open-its-row-with-one-word
	 */
	public function testOpenColumnKeepsItsWord(): void {
		$out = (new PortalBlockLayoutColumns())->forEntry(
			entry: [
				'columns' => [
					[
						'field'  => 'id',
						'label'  => 'Documenten',
						'render' => 'open',
						'word'   => ' pdf · UBL ',
						'words'  => ['en' => 'pdf · UBL', 'bad lang' => 'x', 'de' => ' '],
					],
					['field' => 'uuid', 'render' => 'open'],
					['field' => 'code', 'render' => 'open', 'word' => str_repeat('a', 50)],
				],
			]
		);

		$this->assertSame(
			expected: ['columns' => [
				['field' => 'id', 'label' => 'Documenten', 'render' => 'open', 'word' => 'pdf · UBL', 'words' => ['en' => 'pdf · UBL']],
				['field' => 'uuid'],
				['field' => 'code', 'render' => 'open', 'word' => str_repeat('a', 40)],
			],
			],
			actual: $out
		);
	}//end testOpenColumnKeepsItsWord()

	/**
	 * A column keeps `emphasis: strong` and drops any other emphasis.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/table-rows-as-board/specs/portal-contribution-contract/spec.md#requirement-a-table-block-column-may-stand-out-in-bold
	 */
	public function testColumnKeepsStrongEmphasisOnly(): void {
		$out = (new PortalBlockLayoutColumns())->forEntry(
			entry: [
				'columns' => [
					['field' => 'invoiceDate', 'render' => 'month', 'emphasis' => 'strong'],
					['field' => 'netAmount', 'emphasis' => '<b>'],
					['field' => 'code', 'emphasis' => true],
				],
			]
		);

		$this->assertSame(
			expected: ['columns' => [
				['field' => 'invoiceDate', 'render' => 'month', 'emphasis' => 'strong'],
				['field' => 'netAmount'],
				['field' => 'code'],
			],
			],
			actual: $out
		);
	}//end testColumnKeepsStrongEmphasisOnly()

	/**
	 * A column may write its date out with the month (board
	 * conduction/PtEnvironment: Klant sinds 14 maart 2024); an unknown
	 * render is dropped.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/collection-row-pairs/specs/portal-contribution-contract/spec.md#requirement-a-pairs-block-may-pick-its-own-facts
	 */
	public function testColumnKeepsALongDateRender(): void {
		$out = (new PortalBlockLayoutColumns())->forEntry(
			entry: [
				'columns' => [
					['field' => 'clientSince', 'label' => 'Klant sinds', 'render' => 'longDate'],
					['field' => 'createdAt', 'render' => 'longdate'],
				],
			]
		);

		$this->assertSame(
			expected: ['columns' => [
				['field' => 'clientSince', 'label' => 'Klant sinds', 'render' => 'longDate'],
				['field' => 'createdAt'],
			],
			],
			actual: $out
		);
	}//end testColumnKeepsALongDateRender()

}//end class
