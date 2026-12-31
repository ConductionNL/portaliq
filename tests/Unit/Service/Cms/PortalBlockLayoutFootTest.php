<?php

/**
 * Tests for PortalBlockLayoutFoot: the line under a collection table.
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
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-table-may-write-a-foot-line-under-its-rows
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Cms;

use OCA\Portaliq\Service\Cms\PortalBlockLayout;
use OCA\Portaliq\Service\Cms\PortalBlockLayoutFoot;
use PHPUnit\Framework\TestCase;

/**
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-table-may-write-a-foot-line-under-its-rows
 */
class PortalBlockLayoutFootTest extends TestCase {

	/**
	 * A foot keeps its sentence, its sum field and its label with well formed languages, and nothing else.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-table-may-write-a-foot-line-under-its-rows
	 */
	public function testAFootKeepsItsWordsAndItsSumField(): void {
		$foot = new PortalBlockLayoutFoot();

		$this->assertSame(
			expected: ['foot' => [
				'sentence'  => '{count} van {all} facturen',
				'sentences' => ['en' => '{count} of {all} invoices'],
				'sumField'  => 'grossAmount',
				'sumLabel'  => 'Totaal',
				'sumLabels' => ['en' => 'Total'],
			],
			],
			actual: $foot->forEntry(
				entry: ['foot' => [
					'sentence'  => ' {count} van {all} facturen ',
					'sentences' => ['en' => '{count} of {all} invoices', 'english' => 'x'],
					'sumField'  => 'grossAmount',
					'sumLabel'  => 'Totaal',
					'sumLabels' => ['en' => 'Total', 'de' => ''],
					'extra'     => true,
				],
				],
			),
		);
	}//end testAFootKeepsItsWordsAndItsSumField()

	/**
	 * A foot without words and without a well formed sum field is left out; a sum label without a sum field too.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-table-may-write-a-foot-line-under-its-rows
	 */
	public function testAFootWithoutWordsOrSumIsLeftOut(): void {
		$foot = new PortalBlockLayoutFoot();

		$this->assertSame(expected: [], actual: $foot->forEntry(entry: []));
		$this->assertSame(expected: [], actual: $foot->forEntry(entry: ['foot' => 'Totaal']));
		$this->assertSame(expected: [], actual: $foot->forEntry(entry: ['foot' => ['sentence' => '  ', 'sumField' => 'gross amount']]));
		$this->assertSame(expected: [], actual: $foot->forEntry(entry: ['foot' => ['sumLabel' => 'Totaal']]));
		$this->assertSame(
			expected: ['foot' => ['sumField' => 'grossAmount']],
			actual: $foot->forEntry(entry: ['foot' => ['sumField' => 'grossAmount']]),
		);
	}//end testAFootWithoutWordsOrSumIsLeftOut()

	/**
	 * Only a collection table keeps a foot; mijn-commonground's invoices table adds up the gross amounts.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-table-may-write-a-foot-line-under-its-rows
	 */
	public function testTheCommongroundInvoicesTableHasAFoot(): void {
		$out = (new PortalBlockLayout())->project(
			layout: [
				['type' => 'action', 'collection' => '', 'behindButton' => true, 'foot' => ['sentence' => 'x']],
			],
		);
		$this->assertArrayNotHasKey(key: 'foot', array: $out[0]);

		$file   = dirname(path: __DIR__, levels: 4).'/lib/Settings/sites/mijn-commonground.json';
		$layout = json_decode(json: (string) file_get_contents(filename: $file), associative: true)['portal']['blockLayout'];
		$found  = array_values(
			array_filter(
				(new PortalBlockLayout())->project(layout: $layout),
				static fn (array $entry): bool => isset($entry['foot']) === true
			)
		);
		$this->assertCount(expectedCount: 1, haystack: $found);
		$this->assertSame(expected: ['salesInvoices', 'netAmount'], actual: [$found[0]['collection'], $found[0]['foot']['sumField']]);
	}//end testTheCommongroundInvoicesTableHasAFoot()
	/**
	 * A foot keeps a well formed year field and drops a bad one; the commonground invoices foot names the invoice date.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/archive/2026-12-26-foot-line-year/specs/portal-contribution-contract/spec.md#requirement-a-foot-line-may-name-the-year-of-its-rows
	 */
	public function testAFootKeepsAWellFormedYearField(): void {
		$foot = new PortalBlockLayoutFoot();
		$this->assertSame(
			expected: ['foot' => ['sentence' => '{count} in {year}', 'yearField' => 'invoiceDate']],
			actual: $foot->forEntry(entry: ['foot' => ['sentence' => '{count} in {year}', 'yearField' => 'invoiceDate']]),
		);
		$this->assertSame(
			expected: ['foot' => ['sentence' => 'x']],
			actual: $foot->forEntry(entry: ['foot' => ['sentence' => 'x', 'yearField' => 'invoice date']]),
		);
		$this->assertSame(expected: [], actual: $foot->forEntry(entry: ['foot' => ['yearField' => 'invoiceDate']]));

		$file   = dirname(path: __DIR__, levels: 4).'/lib/Settings/sites/mijn-commonground.json';
		$layout = json_decode(json: (string) file_get_contents(filename: $file), associative: true)['portal']['blockLayout'];
		$found  = array_values(
			array_filter(
				(new PortalBlockLayout())->project(layout: $layout),
				static fn (array $entry): bool => isset($entry['foot']) === true
			)
		);
		$this->assertSame(expected: 'invoiceDate', actual: $found[0]['foot']['yearField']);
	}//end testAFootKeepsAWellFormedYearField()
	/**
	 * A foot keeps the words of its year download, per language too, only beside a year field;
	 * the commonground invoices foot offers the year's invoices as one download.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md#scenario-the-year-in-one-download
	 */
	public function testAFootKeepsItsYearDownloadBesideAYearField(): void {
		$foot   = new PortalBlockLayoutFoot();
		$stored = [
			'sentence'  => '{count} in {year}',
			'yearField' => 'invoiceDate',
			'download'  => 'Download alle facturen van {year}',
			'downloads' => ['en' => 'Download all invoices of {year}'],
		];
		$this->assertSame(expected: ['foot' => $stored], actual: $foot->forEntry(entry: ['foot' => $stored]));

		$noYear = $stored;
		unset($noYear['yearField']);
		$this->assertSame(
			expected: ['foot' => ['sentence' => '{count} in {year}']],
			actual: $foot->forEntry(entry: ['foot' => $noYear]),
		);

		$noWords = $stored;
		$noWords['download'] = '';
		$this->assertSame(
			expected: ['foot' => ['sentence' => '{count} in {year}', 'yearField' => 'invoiceDate']],
			actual: $foot->forEntry(entry: ['foot' => $noWords]),
		);

		$file   = dirname(path: __DIR__, levels: 4).'/lib/Settings/sites/mijn-commonground.json';
		$layout = json_decode(json: (string) file_get_contents(filename: $file), associative: true)['portal']['blockLayout'];
		$found  = array_values(
			array_filter(
				(new PortalBlockLayout())->project(layout: $layout),
				static fn (array $entry): bool => isset($entry['foot']) === true
			)
		);
		$this->assertSame(expected: 'Download alle facturen van {year}', actual: $found[0]['foot']['download']);
		$this->assertSame(expected: ['en' => 'Download all invoices of {year}'], actual: $found[0]['foot']['downloads']);
	}//end testAFootKeepsItsYearDownloadBesideAYearField()

	/**
	 * A foot keeps the heading of its cost per month only beside a sum field and a
	 * year field: without the one there is nothing to add up, without the other no
	 * row has a month.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/client-support-contract/specs/portal-contribution-contract/spec.md#requirement-a-foot-line-may-show-the-cost-per-month
	 */
	public function testAFootKeepsItsCostPerMonthBesideASumAndAYearField(): void {
		$foot   = new PortalBlockLayoutFoot();
		$stored = [
			'sentence'     => '{count} in {year}',
			'sumField'     => 'netAmount',
			'yearField'    => 'invoiceDate',
			'monthsLabel'  => 'Kosten per maand in {year}',
			'monthsLabels' => ['en' => 'Cost per month in {year}'],
		];
		$this->assertSame(expected: ['foot' => $stored], actual: $foot->forEntry(entry: ['foot' => $stored]));

		$noSum = $stored;
		unset($noSum['sumField']);
		$this->assertSame(
			expected: ['foot' => ['sentence' => '{count} in {year}', 'yearField' => 'invoiceDate']],
			actual: $foot->forEntry(entry: ['foot' => $noSum]),
		);

		$noYear = $stored;
		unset($noYear['yearField']);
		$this->assertSame(
			expected: ['foot' => ['sentence' => '{count} in {year}', 'sumField' => 'netAmount']],
			actual: $foot->forEntry(entry: ['foot' => $noYear]),
		);

		$noWords = $stored;
		$noWords['monthsLabel'] = '   ';
		$this->assertArrayNotHasKey(key: 'monthsLabel', array: $foot->forEntry(entry: ['foot' => $noWords])['foot']);
		$this->assertArrayNotHasKey(key: 'monthsLabels', array: $foot->forEntry(entry: ['foot' => $noWords])['foot']);

		$file   = dirname(path: __DIR__, levels: 4).'/lib/Settings/sites/mijn-commonground.json';
		$layout = json_decode(json: (string) file_get_contents(filename: $file), associative: true)['portal']['blockLayout'];
		$found  = array_values(
			array_filter(
				(new PortalBlockLayout())->project(layout: $layout),
				static fn (array $entry): bool => isset($entry['foot']) === true
			)
		);
		$this->assertSame(expected: 'Kosten per maand in {year}', actual: $found[0]['foot']['monthsLabel']);
		$this->assertSame(expected: ['en' => 'Cost per month in {year}'], actual: $found[0]['foot']['monthsLabels']);
	}//end testAFootKeepsItsCostPerMonthBesideASumAndAYearField()
}//end class
