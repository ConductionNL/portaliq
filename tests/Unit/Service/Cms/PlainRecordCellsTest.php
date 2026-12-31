<?php

/**
 * PlainRecordCells: a record's figures and its rows as cells.
 *
 * @category Tests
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
 * @spec openspec/specs/site-council-records/spec.md#requirement-a-visitor-must-read-one-members-voting-record-without-signing-in-req-scr-006
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Cms;

use OCA\Portaliq\Service\Cms\PlainAddress;
use OCA\Portaliq\Service\Cms\PlainRecordCells;
use PHPUnit\Framework\TestCase;

/**
 * The plain record cells.
 */
class PlainRecordCellsTest extends TestCase {
	/**
	 * Each summary card with a label becomes a figure, with empty value and detail when absent.
	 *
	 * @return void
	 */
	public function testACardWithALabelBecomesAFigure(): void {
		$figures = (new PlainRecordCells())->figures(summary: [
			['label' => 'Votes', 'value' => 12, 'detail' => 'in 2026'],
			['label' => 'Absent'],
		]);

		$this->assertSame(
			expected: [
				['label' => 'Votes', 'value' => '12', 'detail' => 'in 2026'],
				['label' => 'Absent', 'value' => '', 'detail' => ''],
			],
			actual: $figures
		);
	}//end testACardWithALabelBecomesAFigure()

	/**
	 * A card without a label, or that is not a card, is left out.
	 *
	 * @return void
	 */
	public function testACardWithoutALabelIsLeftOut(): void {
		$figures = (new PlainRecordCells())->figures(summary: [
			['value' => 5],
			['label' => ''],
			'text',
			['label' => 'Kept'],
		]);

		$this->assertSame(expected: [['label' => 'Kept', 'value' => '', 'detail' => '']], actual: $figures);
	}//end testACardWithoutALabelIsLeftOut()

	/**
	 * Cells follow the column order, with an empty text for a missing value, and only the link column links.
	 *
	 * @return void
	 */
	public function testCellsFollowTheColumnsAndOnlyTheLinkColumnLinks(): void {
		$address = $this->createMock(originalClassName: PlainAddress::class);
		$address->method('authored')->willReturnCallback(static fn (string $link): string => '/plain' . $link);

		$cells = (new PlainRecordCells())->cells(
			rows: [['title' => 'Motion 1', 'vote' => 'For', 'subjectUrl' => '/m/1'], ['title' => 'Motion 2']],
			columns: [['key' => 'vote'], ['key' => 'title'], ['key' => 'missing']],
			linkKey: 'title',
			address: $address
		);

		$this->assertSame(
			expected: [
				[['text' => 'For', 'href' => ''], ['text' => 'Motion 1', 'href' => '/plain/m/1'], ['text' => '', 'href' => '']],
				[['text' => '', 'href' => ''], ['text' => 'Motion 2', 'href' => '/plain'], ['text' => '', 'href' => '']],
			],
			actual: $cells
		);
	}//end testCellsFollowTheColumnsAndOnlyTheLinkColumnLinks()

	/**
	 * No rows give no cells.
	 *
	 * @return void
	 */
	public function testNoRowsGiveNoCells(): void {
		$address = $this->createMock(originalClassName: PlainAddress::class);

		$this->assertSame(
			expected: [],
			actual: (new PlainRecordCells())->cells(rows: [], columns: [['key' => 'a']], linkKey: 'a', address: $address)
		);
	}//end testNoRowsGiveNoCells()
}//end class
