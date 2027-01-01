<?php

/**
 * Tests for PortalBlockLayoutCopyFlags.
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
 * @spec openspec/changes/ticket-page-matches-board/specs/portal-contribution-contract/spec.md
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Cms;

use OCA\Portaliq\Service\Cms\PortalBlockLayoutCopyFlags;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(PortalBlockLayoutCopyFlags::class)]
final class PortalBlockLayoutCopyFlagsTest extends TestCase {

	/**
	 * Both flags are kept when they are true.
	 *
	 * @return void
	 */
	public function testTrueFlagsAreKept(): void {
		self::assertSame(
			expected: ['again' => true, 'quietWhenNoFacts' => true],
			actual: (new PortalBlockLayoutCopyFlags())->forEntry(entry: ['again' => true, 'quietWhenNoFacts' => true, 'label' => 'x'])
		);
	}//end testTrueFlagsAreKept()

	/**
	 * A flag that is not literally true is dropped.
	 *
	 * @return void
	 */
	public function testAFlagThatIsNotTrueIsDropped(): void {
		$flags = new PortalBlockLayoutCopyFlags();

		self::assertSame(expected: [], actual: $flags->forEntry(entry: ['again' => 'yes', 'quietWhenNoFacts' => 1]));
		self::assertSame(expected: [], actual: $flags->forEntry(entry: ['again' => false]));
		self::assertSame(expected: ['again' => true], actual: $flags->forEntry(entry: ['again' => true, 'quietWhenNoFacts' => null]));
	}//end testAFlagThatIsNotTrueIsDropped()
}//end class
