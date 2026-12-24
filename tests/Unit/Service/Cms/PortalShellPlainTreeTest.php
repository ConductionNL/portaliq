<?php

// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Cms;

use OCA\Portaliq\Service\Cms\PortalShell;
use PHPUnit\Framework\TestCase;

/**
 * The plain tree keeps text, numbers and flags, and bounds size and depth.
 *
 * @spec openspec/changes/details-from-linked-record/specs/registered-details/spec.md
 */
class PortalShellPlainTreeTest extends TestCase {

	public function testAnObjectKeepsTrimmedTextNumbersAndFlagsAndDropsTheRest(): void {
		$tree = PortalShell::plainTree(value: ['a' => ' x ', 'b' => 3, 'c' => true, 'd' => 1.5, 'e' => null], depth: 0);

		$this->assertSame(['a' => 'x', 'b' => 3, 'c' => true], $tree);
	}//end testAnObjectKeepsTrimmedTextNumbersAndFlagsAndDropsTheRest()

	public function testATopLevelListIsRefused(): void {
		$this->assertNull(PortalShell::plainTree(value: ['x', 'y'], depth: 0));
	}//end testATopLevelListIsRefused()

	public function testAtMostFortyEntriesAreKept(): void {
		$value = [];
		for ($i = 0; $i < 45; $i++) {
			$value['k' . $i] = $i;
		}

		$tree = PortalShell::plainTree(value: $value, depth: 0);

		$this->assertCount(40, $tree);
		$this->assertArrayHasKey('k39', $tree);
		$this->assertArrayNotHasKey('k40', $tree);
	}//end testAtMostFortyEntriesAreKept()

	public function testNestingStopsBelowDepthSix(): void {
		$deep = ['l1' => ['l2' => ['l3' => ['l4' => ['l5' => ['l6' => ['l7' => ['l8' => 'x']]]]]]]];

		$tree = PortalShell::plainTree(value: $deep, depth: 0);

		$this->assertSame(['l1' => ['l2' => ['l3' => ['l4' => ['l5' => ['l6' => []]]]]]], $tree);
	}//end testNestingStopsBelowDepthSix()
}//end class
