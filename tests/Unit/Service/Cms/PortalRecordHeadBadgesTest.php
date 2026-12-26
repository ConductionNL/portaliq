<?php

/**
 * PortalRecordHeadBadges: the badges and moments a record head names.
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

use OCA\Portaliq\Service\Cms\PortalRecordHeadBadges;
use PHPUnit\Framework\TestCase;

/**
 * The badges of a record head.
 */
class PortalRecordHeadBadgesTest extends TestCase {
	/**
	 * Field names are kept once each, in order, and bad names are dropped.
	 *
	 * @return void
	 */
	public function testKeepsFieldNamesOnceInOrder(): void {
		$out = (new PortalRecordHeadBadges())->project(head: ['badgeFields' => ['status', 'priority', 'status', '9bad', 'has space', 4]]);

		$this->assertSame(expected: ['badgeFields' => ['status', 'priority']], actual: $out);
	}//end testKeepsFieldNamesOnceInOrder()

	/**
	 * No more than four fields are kept, for badges and for moments alike.
	 *
	 * @return void
	 */
	public function testKeepsAtMostFourFields(): void {
		$names = ['a', 'b', 'c', 'd', 'e', 'f'];

		$out = (new PortalRecordHeadBadges())->project(head: ['badgeFields' => $names, 'moments' => $names]);

		$this->assertSame(expected: ['a', 'b', 'c', 'd'], actual: $out['badgeFields']);
		$this->assertSame(expected: ['a', 'b', 'c', 'd'], actual: $out['moments']);
	}//end testKeepsAtMostFourFields()

	/**
	 * A map that is not a list of names is not a list of fields.
	 *
	 * @return void
	 */
	public function testIgnoresFieldsThatAreNotAList(): void {
		$badges = new PortalRecordHeadBadges();

		$this->assertSame(expected: [], actual: $badges->project(head: ['badgeFields' => ['status' => 'x']]));
		$this->assertSame(expected: [], actual: $badges->project(head: ['badgeFields' => 'status', 'moments' => 5]));
		$this->assertSame(expected: [], actual: $badges->project(head: []));
	}//end testIgnoresFieldsThatAreNotAList()

	/**
	 * A label is a text or a text per language, trimmed, and empty ones are dropped.
	 *
	 * @return void
	 */
	public function testKeepsLabelsAsTextOrPerLanguage(): void {
		$given = [
			'status' => [
				'open'   => ' Open ',
				'closed' => ['nl' => 'Gesloten', 'en-GB' => 'Closed', 'toolong' => 'x', 'fr' => ''],
				'empty'  => '   ',
				'bool'   => true,
				'bad'    => ['x' => 'nope'],
			],
			'9bad'   => ['a' => 'b'],
			'plain'  => 'not a map',
		];

		$out = (new PortalRecordHeadBadges())->project(head: ['badgeLabels' => $given]);

		$expected = ['status' => ['open' => 'Open', 'closed' => ['nl' => 'Gesloten', 'en-GB' => 'Closed']]];
		$this->assertSame(expected: ['badgeLabels' => $expected], actual: $out);
	}//end testKeepsLabelsAsTextOrPerLanguage()

	/**
	 * A word is cut at eighty characters and a field keeps at most twenty values.
	 *
	 * @return void
	 */
	public function testCutsWordsAndCapsValues(): void {
		$values = [];
		foreach (range(1, 30) as $number) {
			$values['v'.$number] = str_repeat('é', 100);
		}

		$out = (new PortalRecordHeadBadges())->project(head: ['badgeLabels' => ['status' => $values]]);

		$this->assertCount(expectedCount: 20, haystack: $out['badgeLabels']['status']);
		$this->assertSame(expected: 80, actual: mb_strlen($out['badgeLabels']['status']['v1']));
	}//end testCutsWordsAndCapsValues()
}//end class
