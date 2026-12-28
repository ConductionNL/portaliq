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


	public function testAFullBadgeKeepsItsCollectionWhereAndLabel(): void {
		$out = (new ResidentMenuBadges())->project(declared: [
			'pipelinq:requests' => [
				'collection' => ' reqs ',
				'where'      => ['status' => ['open', ' new ', '']],
				'label'      => 'Open requests',
			],
		]);

		$this->assertSame(
			['pipelinq:requests' => ['collection' => 'reqs', 'where' => ['status' => ['open', 'new']], 'label' => 'Open requests']],
			$out
		);
	}

	public function testEntriesWithoutAColonOrACollectionAreLeftOut(): void {
		$out = (new ResidentMenuBadges())->project(declared: [
			'nocolon'      => ['collection' => 'a'],
			'app:nocoll'   => ['label' => 'x'],
			'app:badcoll'  => ['collection' => 'has space'],
			'app:notarray' => 'x',
			3              => ['collection' => 'a'],
			'app:ok'       => ['collection' => 'a'],
		]);

		$this->assertSame(['app:ok' => ['collection' => 'a']], $out);
	}

	public function testNonArrayInputGivesNothing(): void {
		$this->assertSame([], (new ResidentMenuBadges())->project(declared: 'x'));
		$this->assertSame([], (new ResidentMenuBadges())->project(declared: null));
	}

	public function testTheWhereIsCappedAndDropsBadFieldsAndEmptyLists(): void {
		$where = ['bad field' => ['x'], 'notlist' => 'x', 'empty' => ['', ' '], 'num' => [1, 2]];
		foreach (['a', 'b', 'c', 'd', 'e', 'f'] as $f) {
			$where[$f] = ['v'];
		}

		$out = (new ResidentMenuBadges())->project(declared: ['app:p' => ['collection' => 'c', 'where' => $where]]);

		$this->assertSame(['num' => ['1', '2'], 'a' => ['v']], $out['app:p']['where']);
	}

	public function testAtMostTwentyBadgesAndALongLabelIsCut(): void {
		$declared = [];
		for ($i = 0; $i < 25; $i++) {
			$declared['app:p' . $i] = ['collection' => 'c', 'label' => str_repeat('é', 200)];
		}

		$out = (new ResidentMenuBadges())->project(declared: $declared);

		$this->assertCount(20, $out);
		$this->assertSame(120, mb_strlen($out['app:p0']['label']));
	}

	public function testAThemeItemNameIsAccepted(): void {
		$out = (new ResidentMenuBadges())->project(declared: ['__theme__:inbox' => ['collection' => 'c']]);

		$this->assertArrayHasKey('__theme__:inbox', $out);
	}
}//end class
