<?php

/**
 * CmsMenuShape: a menu row shaped for the portal, items and children in order.
 *
 * @category Tests
 * @package  OCA\Portaliq\Tests\Unit\Service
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

namespace OCA\Portaliq\Tests\Unit\Service;

use OCA\Portaliq\Service\CmsMenuShape;
use PHPUnit\Framework\TestCase;

/**
 * The CMS menu shape.
 *
 * @covers \OCA\Portaliq\Service\CmsMenuShape
 */
class CmsMenuShapeTest extends TestCase {
	/**
	 * An empty row gives an empty menu with defaults.
	 *
	 * @return void
	 */
	public function testAnEmptyRowGivesAnEmptyMenu(): void {
		self::assertSame(['title' => '', 'position' => 0, 'items' => []], (new CmsMenuShape())->shape(row: []));
	}//end testAnEmptyRowGivesAnEmptyMenu()

	/**
	 * Items and their children are sorted by order; non-array entries are dropped.
	 *
	 * @return void
	 */
	public function testItemsAndChildrenAreSortedAndShaped(): void {
		$menu = (new CmsMenuShape())->shape(
			row: [
				'title'    => 'Main',
				'position' => '2',
				'items'    => [
					['order' => 2, 'name' => 'Second', 'link' => '/b', 'description' => 'B', 'icon' => 'b', 'extra' => 'x'],
					'not an item',
					[
						'order' => 1,
						'name'  => 'First',
						'items' => [
							['order' => 3, 'name' => 'Late', 'link' => '/l', 'icon' => 'l', 'description' => 'dropped'],
							7,
							['order' => '1', 'name' => 'Early'],
						],
					],
				],
			]
		);

		self::assertSame('Main', $menu['title']);
		self::assertSame(2, $menu['position']);
		self::assertSame(['First', 'Second'], array_column($menu['items'], 'name'));
		self::assertSame(
			['order' => 2, 'name' => 'Second', 'link' => '/b', 'description' => 'B', 'icon' => 'b', 'items' => []],
			$menu['items'][1]
		);
		self::assertSame(
			[
				['order' => 1, 'name' => 'Early', 'link' => '', 'icon' => ''],
				['order' => 3, 'name' => 'Late', 'link' => '/l', 'icon' => 'l'],
			],
			$menu['items'][0]['items']
		);
	}//end testItemsAndChildrenAreSortedAndShaped()
}//end class
