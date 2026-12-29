<?php

/**
 * Unit tests for InboxRecordLink: an inbox row gets a link to its record when the collection names one.
 *
 * @category Tests
 * @package  OCA\Portaliq\Tests\Unit\Contribution
 * @author   Conduction B.V. <info@conduction.nl>
 * @license  EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 * @link     https://github.com/ConductionNL/portaliq
 *
 * @spec exclude Pure normalisation of a declared portal contribution, no functional requirement of its own.
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Contribution;

use OCA\Portaliq\Contribution\InboxRecordLink;
use PHPUnit\Framework\TestCase;

/**
 * The link from an inbox row to the record it is about.
 */
class InboxRecordLinkTest extends TestCase {

	/**
	 * The row gets the app, the target collection and the trimmed id.
	 *
	 * @return void
	 */
	public function testRowGetsItsRecordLink(): void {
		$row = (new InboxRecordLink())->link(
			['title' => 'Ticket', 'caseId' => ' 42 '],
			['recordField' => 'caseId', 'recordCollection' => 'cases'],
			'pipelinq'
		);

		$this->assertSame(['app' => 'pipelinq', 'collection' => 'cases', 'id' => '42'], $row['recordLink']);
		$this->assertSame('Ticket', $row['title']);
	}

	/**
	 * A numeric id is turned into text.
	 *
	 * @return void
	 */
	public function testNumericIdBecomesText(): void {
		$row = (new InboxRecordLink())->link(['caseId' => 7], ['recordField' => 'caseId', 'recordCollection' => 'cases'], 'app');

		$this->assertSame('7', $row['recordLink']['id']);
	}

	/**
	 * Rows that cannot be linked come back unchanged.
	 *
	 * @return void
	 */
	public function testUnlinkableRowsAreReturnedUnchanged(): void {
		$link = new InboxRecordLink();
		$collection = ['recordField' => 'caseId', 'recordCollection' => 'cases'];

		$this->assertSame(['caseId' => 1], $link->link(['caseId' => 1], ['recordField' => 'caseId'], 'app'));
		$this->assertSame(['caseId' => 1], $link->link(['caseId' => 1], $collection, ''));
		$this->assertSame(['caseId' => ' '], $link->link(['caseId' => ' '], $collection, 'app'));
		$this->assertSame(['caseId' => ['x']], $link->link(['caseId' => ['x']], $collection, 'app'));
		$this->assertSame(['title' => 'No id'], $link->link(['title' => 'No id'], $collection, 'app'));
	}

	/**
	 * A link the row already carries is kept.
	 *
	 * @return void
	 */
	public function testExistingLinkIsKept(): void {
		$existing = ['app' => 'other', 'collection' => 'x', 'id' => '1'];
		$row = (new InboxRecordLink())->link(
			['caseId' => 9, 'recordLink' => $existing],
			['recordField' => 'caseId', 'recordCollection' => 'cases'],
			'app'
		);

		$this->assertSame($existing, $row['recordLink']);
	}
}//end class
