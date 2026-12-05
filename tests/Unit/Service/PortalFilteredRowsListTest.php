<?php

/**
 * PortalFilteredRows: a declared filter value that is a list reads as one of its values.
 *
 * @category Tests
 * @package  OCA\Portaliq\Tests\Unit\Service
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

namespace OCA\Portaliq\Tests\Unit\Service;

use OCA\Portaliq\Service\PortalFilteredRows;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;

/**
 * A list filter on a read by id.
 */
class PortalFilteredRowsListTest extends TestCase {
	/**
	 * A sent or accepted quote matches `status: [sent, accepted]`; a draft does not.
	 *
	 * @return void
	 */
	public function testAListFilterMatchesOneOfItsValues(): void {
		$rows   = new PortalFilteredRows(logger: new NullLogger());
		$filter = ['status' => ['sent', 'accepted']];
		$this->assertTrue(condition: $rows->matchesFilter(row: ['status' => 'sent'], filter: $filter, scopeField: 'client'));
		$this->assertTrue(condition: $rows->matchesFilter(row: ['status' => 'accepted'], filter: $filter, scopeField: 'client'));
		$this->assertFalse(condition: $rows->matchesFilter(row: ['status' => 'draft'], filter: $filter, scopeField: 'client'));
		$this->assertFalse(condition: $rows->matchesFilter(row: [], filter: $filter, scopeField: 'client'));
	}//end testAListFilterMatchesOneOfItsValues()

	/**
	 * A scalar filter keeps matching exactly, as before.
	 *
	 * @return void
	 */
	public function testAScalarFilterStillMatchesExactly(): void {
		$rows = new PortalFilteredRows(logger: new NullLogger());
		$this->assertTrue(condition: $rows->matchesFilter(row: ['ticketType' => 'interaction'], filter: ['ticketType' => 'interaction'], scopeField: ''));
		$this->assertFalse(condition: $rows->matchesFilter(row: ['ticketType' => 'request'], filter: ['ticketType' => 'interaction'], scopeField: ''));
	}//end testAScalarFilterStillMatchesExactly()
}//end class
