<?php

/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Cms;

use OCA\Portaliq\Service\Cms\ResidentMenuBadges;
use PHPUnit\Framework\TestCase;

/**
 * The resident menu's declared badges are kept in shape.
 *
 * @spec openspec/specs/site-resident-menu/spec.md#requirement-a-menu-entry-may-show-the-count-of-a-collection
 */
class ResidentMenuBadgesTest extends TestCase {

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
}
