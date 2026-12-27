<?php

/**
 * Unit tests for ResidentMenuBadges.
 *
 * SPDX-License-Identifier: EUPL-1.2
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 *
 * @category  Test
 * @package   OCA\Portaliq
 * @author    Conduction <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 * @link      https://portaliq.conduction.nl
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Cms;

use OCA\Portaliq\Service\Cms\ResidentMenuBadges;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(ResidentMenuBadges::class)]
final class ResidentMenuBadgesTest extends TestCase {
	/**
	 * A badge keeps its collection and a label cut at 120 characters.
	 *
	 * @return void
	 */
	public function testABadgeKeepsItsCollectionAndALabelCutAtOneHundredTwentyCharacters(): void {
		$badges = (new ResidentMenuBadges())->project(declared: [
			'app:cases' => ['collection' => 'cases', 'label' => str_repeat(string: 'a', times: 130)],
		]);

		self::assertSame(expected: ['app:cases'], actual: array_keys(array: $badges));
		self::assertSame(expected: 'cases', actual: $badges['app:cases']['collection']);
		self::assertSame(expected: 120, actual: strlen(string: $badges['app:cases']['label']));
	}//end testABadgeKeepsItsCollectionAndALabelCutAtOneHundredTwentyCharacters()

	/**
	 * A badge without a colon name or a valid collection is left out.
	 *
	 * @return void
	 */
	public function testABadgeWithoutAColonNameOrAValidCollectionIsLeftOut(): void {
		$badges = (new ResidentMenuBadges())->project(declared: [
			'plain'     => ['collection' => 'cases'],
			'app:one'   => ['collection' => 'not valid!'],
			'app:two'   => 'text',
			'app:three' => ['collection' => 'cases'],
		]);

		self::assertSame(expected: ['app:three'], actual: array_keys(array: $badges));
		self::assertSame(expected: ['collection' => 'cases'], actual: $badges['app:three']);
		self::assertSame(expected: [], actual: (new ResidentMenuBadges())->project(declared: 'broken'));
	}//end testABadgeWithoutAColonNameOrAValidCollectionIsLeftOut()
}//end class
