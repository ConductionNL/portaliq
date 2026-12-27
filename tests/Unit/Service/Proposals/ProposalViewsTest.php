<?php

/**
 * Tests for the views a proposal controller draws over its rows.
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Service\Proposals
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @link https://conduction.nl
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Proposals;

use OCA\Portaliq\Service\Proposals\ProposalViews;
use PHPUnit\Framework\TestCase;

/**
 * ProposalViews: the staff proposals on one record, the proposable rows and
 * the HTTP status of a result.
 */
class ProposalViewsTest extends TestCase {

	/**
	 * Only staff proposals on exactly this register, schema and record stay, in order.
	 *
	 * @return void
	 */
	public function testStaffOnRecordKeepsOnlyThatRecordsStaffProposals(): void {
		$mine  = ['channel' => 'staff', 'subjectRegister' => 'r', 'subjectSchema' => 's', 'subjectId' => '1', 'n' => 1];
		$also  = ['channel' => 'staff', 'subjectRegister' => 'r', 'subjectSchema' => 's', 'subjectId' => '1', 'n' => 2];
		$rows  = [
			$mine,
			['channel' => 'portal', 'subjectRegister' => 'r', 'subjectSchema' => 's', 'subjectId' => '1'],
			['channel' => 'staff', 'subjectRegister' => 'r', 'subjectSchema' => 's', 'subjectId' => '2'],
			['channel' => 'staff', 'subjectRegister' => 'r', 'subjectSchema' => 'x', 'subjectId' => '1'],
			['channel' => 'staff', 'subjectRegister' => 'x', 'subjectSchema' => 's', 'subjectId' => '1'],
			['channel' => 'staff'],
			$also,
		];

		$this->assertSame(expected: [$mine, $also], actual: (new ProposalViews())->staffOnRecord(proposals: $rows, register: 'r', schema: 's', id: '1'));
		$this->assertSame(expected: [], actual: (new ProposalViews())->staffOnRecord(proposals: [], register: 'r', schema: 's', id: '1'));
	}//end testStaffOnRecordKeepsOnlyThatRecordsStaffProposals()

	/**
	 * Each proposable property with its value on the row, null when the row lacks it.
	 *
	 * @return void
	 */
	public function testProposableRowsPairEachPropertyWithItsValue(): void {
		$this->assertSame(
			expected: [['property' => 'name', 'value' => 'Sanne'], ['property' => 'phone', 'value' => null]],
			actual: (new ProposalViews())->proposableRows(properties: ['name', 'phone'], row: ['name' => 'Sanne', 'other' => 'x'])
		);
	}//end testProposableRowsPairEachPropertyWithItsValue()

	/**
	 * A result's error picks its status; no error or an unknown one falls back.
	 *
	 * @return void
	 */
	public function testStatusOfMapsTheErrorOrFallsBack(): void {
		$statuses = ['not_found' => 404, 'forbidden' => 403];
		$views    = new ProposalViews();
		$this->assertSame(expected: 404, actual: $views->statusOf(result: ['error' => 'not_found'], statuses: $statuses, fallback: 400));
		$this->assertSame(expected: 400, actual: $views->statusOf(result: ['error' => 'odd'], statuses: $statuses, fallback: 400));
		$this->assertSame(expected: 201, actual: $views->statusOf(result: [], statuses: $statuses + ['' => 201], fallback: 400));
		$this->assertSame(expected: 400, actual: $views->statusOf(result: [], statuses: $statuses, fallback: 400));
	}//end testStatusOfMapsTheErrorOrFallsBack()
}//end class
