<?php

/**
 * Tests for BlockNoteLogFilter: which log a note shows.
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
 * @spec openspec/changes/handover-log-block/specs/portal-contribution-contract/spec.md#requirement-a-note-may-show-the-merged-log-of-a-blocks-rows
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Cms;

use OCA\Portaliq\Service\Cms\BlockNoteLogFilter;
use PHPUnit\Framework\TestCase;

/**
 * @spec openspec/changes/handover-log-block/specs/portal-contribution-contract/spec.md#requirement-a-note-may-show-the-merged-log-of-a-blocks-rows
 */
class BlockNoteLogFilterTest extends TestCase {

	/**
	 * A log that names an action and a row field is kept as stored.
	 *
	 * @return void
	 */
	public function testAWellFormedLogIsKept(): void {
		$out = (new BlockNoteLogFilter())->project(
			note: ['log' => ['action' => 'credentialLog', 'rowField' => 'itemId', 'extra' => 'dropped']]
		);
		$this->assertSame(expected: ['log' => ['action' => 'credentialLog', 'rowField' => 'itemId']], actual: $out);
	}//end testAWellFormedLogIsKept()

	/**
	 * A log without an action or a row field, with a name that is not a name,
	 * or that is not an object, is left out.
	 *
	 * @return void
	 */
	public function testAMalformedLogIsLeftOut(): void {
		$filter = new BlockNoteLogFilter();
		$this->assertSame(expected: [], actual: $filter->project(note: ['log' => ['rowField' => 'itemId']]));
		$this->assertSame(expected: [], actual: $filter->project(note: ['log' => ['action' => 'credentialLog']]));
		$this->assertSame(expected: [], actual: $filter->project(note: ['log' => ['action' => 'credential log', 'rowField' => 'itemId']]));
		$this->assertSame(expected: [], actual: $filter->project(note: ['log' => ['action' => 'credentialLog', 'rowField' => 7]]));
		$this->assertSame(expected: [], actual: $filter->project(note: ['log' => 'credentialLog']));
		$this->assertSame(expected: [], actual: $filter->project(note: []));
	}//end testAMalformedLogIsLeftOut()
}//end class
