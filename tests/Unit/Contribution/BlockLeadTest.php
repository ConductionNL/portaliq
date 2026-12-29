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
 * @spec exclude Pure normalisation of a declared portal contribution, no functional requirement of its own.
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

	/**
	 * A block without a lead has no keys.
	 *
	 * @return void
	 */
	public function testNoLeadNoKeys(): void {
		$this->assertSame(expected: [], actual: (new BlockLead())->keys(block: ['title' => 'Cases']));
	}//end testNoLeadNoKeys()

	/**
	 * A lead with a plain "none" text is kept.
	 *
	 * @return void
	 */
	public function testLeadIsKept(): void {
		$keys = (new BlockLead())->keys(block: ['lead' => ['none' => ' You have no cases ']]);

		$this->assertSame(expected: ['lead' => ['none' => 'You have no cases']], actual: $keys);
	}//end testLeadIsKept()

	/**
	 * Per-language leads are kept for two-letter lowercase codes only.
	 *
	 * @return void
	 */
	public function testPerLanguageLeadsKeepTwoLetterCodes(): void {
		$keys = (new BlockLead())->keys(block: ['leads' => [
			'nl' => ['none' => 'Geen zaken'],
			'EN' => ['none' => 'No cases'],
			'eng' => ['none' => 'No cases'],
			'de' => ['none' => '{braces are not plain text}'],
		]]);

		$this->assertSame(expected: ['leads' => ['nl' => ['none' => 'Geen zaken']]], actual: $keys);
	}//end testPerLanguageLeadsKeepTwoLetterCodes()
}//end class
