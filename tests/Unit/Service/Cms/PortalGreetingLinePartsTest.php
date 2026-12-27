<?php

/**
 * PortalGreetingLineParts: the bold names and row facts of a greeting line.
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

use OCA\Portaliq\Service\Cms\PortalGreetingLineParts;
use PHPUnit\Framework\TestCase;

/**
 * The parts of a portal's greeting line beyond its words.
 */
class PortalGreetingLinePartsTest extends TestCase {
	/**
	 * Bold names are kept once each, in order, when the braces can take them.
	 *
	 * @return void
	 */
	public function testKeepsValidBoldNamesOnceInOrder(): void {
		$given = ['host', 'package', 'host', '1bad', 'with space', 7, 'lastCheck'];
		$parts = (new PortalGreetingLineParts())->project(portal: ['greetingLineStrong' => $given]);

		$this->assertSame(expected: ['host', 'package', 'lastCheck'], actual: $parts['greetingLineStrong']);
	}//end testKeepsValidBoldNamesOnceInOrder()

	/**
	 * No more than ten bold names are kept.
	 *
	 * @return void
	 */
	public function testKeepsAtMostTenBoldNames(): void {
		$names = array_map(static fn (int $i): string => 'name'.$i, range(1, 15));

		$parts = (new PortalGreetingLineParts())->project(portal: ['greetingLineStrong' => $names]);

		$this->assertSame(expected: array_slice($names, 0, 10), actual: $parts['greetingLineStrong']);
	}//end testKeepsAtMostTenBoldNames()

	/**
	 * A portal without a greeting line projects empty parts.
	 *
	 * @return void
	 */
	public function testProjectsNothingWithoutAGreetingLine(): void {
		$this->assertSame(expected: ['greetingLineStrong' => [], 'greetingLineFacts' => []], actual: (new PortalGreetingLineParts())->project(portal: []));
		$this->assertSame(expected: [], actual: (new PortalGreetingLineParts())->project(portal: ['greetingLineStrong' => 'host'])['greetingLineStrong']);
	}//end testProjectsNothingWithoutAGreetingLine()
}//end class
