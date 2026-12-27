<?php

/**
 * BlockLead: a block's own sentence above its table, kept fail-closed.
 *
 * @category Tests
 * @package  OCA\Portaliq\Tests\Unit\Contribution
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

namespace OCA\Portaliq\Tests\Unit\Contribution;

use OCA\Portaliq\Contribution\BlockLead;
use PHPUnit\Framework\TestCase;

/**
 * The block lead.
 */
class BlockLeadTest extends TestCase {
	/**
	 * An empty list stays, so the block says no line in place of its collection's.
	 *
	 * @return void
	 */
	public function testEmptyListStaysAsNoLine(): void {
		$this->assertSame(expected: ['lead' => []], actual: (new BlockLead())->keys(block: ['lead' => []]));
	}//end testEmptyListStaysAsNoLine()

	/**
	 * A well-formed lead stays as the collection lead keeps it.
	 *
	 * @return void
	 */
	public function testWellFormedLeadStays(): void {
		$keys = (new BlockLead())->keys(block: ['lead' => ['many' => '{count} open.']]);
		$this->assertSame(expected: ['lead' => ['many' => '{count} open.']], actual: $keys);
	}//end testWellFormedLeadStays()

	/**
	 * No lead, a lead that is not a list and a malformed lead leave nothing.
	 *
	 * @return void
	 */
	public function testNoOrMalformedLeadLeavesNothing(): void {
		$lead = new BlockLead();
		$this->assertSame(expected: [], actual: $lead->keys(block: []));
		$this->assertSame(expected: [], actual: $lead->keys(block: ['lead' => 'open']));
		$this->assertSame(expected: [], actual: $lead->keys(block: ['lead' => ['many' => 3]]));
	}//end testNoOrMalformedLeadLeavesNothing()
}//end class
