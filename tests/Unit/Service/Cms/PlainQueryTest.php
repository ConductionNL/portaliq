<?php

/**
 * PlainQuery: what a visitor asked of a plain page, as address parameters.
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
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Cms;

use OCA\Portaliq\Service\Cms\PlainQuery;
use PHPUnit\Framework\TestCase;

/**
 * The plain page query.
 */
class PlainQueryTest extends TestCase {
	/**
	 * A question with nothing in it has no parameters and starts at page one.
	 *
	 * @return void
	 */
	public function testEmptyQueryHasNoParameters(): void {
		$query = new PlainQuery();
		$this->assertSame(expected: [], actual: $query->params());
		$this->assertSame(expected: 1, actual: $query->page);
		$this->assertSame(expected: '', actual: $query->query);
		$this->assertSame(expected: '', actual: $query->record);
	}//end testEmptyQueryHasNoParameters()

	/**
	 * Record, search text and a page after the first become parameters, in that order.
	 *
	 * @return void
	 */
	public function testFilledQueryBecomesParameters(): void {
		$query = new PlainQuery(query: 'wegen', page: 3, record: 'r1');
		$this->assertSame(expected: ['record' => 'r1', '_search' => 'wegen', '_page' => '3'], actual: $query->params());
	}//end testFilledQueryBecomesParameters()

	/**
	 * The first page is never written out, and a page below one reads as the first.
	 *
	 * @return void
	 */
	public function testFirstPageIsLeftOut(): void {
		$this->assertSame(expected: ['_search' => 'a'], actual: (new PlainQuery(query: 'a', page: 1))->params());
		$this->assertSame(expected: 1, actual: (new PlainQuery(page: 0))->page);
		$this->assertSame(expected: 1, actual: (new PlainQuery(page: -7))->page);
		$this->assertSame(expected: [], actual: (new PlainQuery(page: -7))->params());
		$this->assertSame(expected: ['_page' => '2'], actual: (new PlainQuery(page: 2))->params());
	}//end testFirstPageIsLeftOut()
}//end class
