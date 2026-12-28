<?php

/**
 * Tests for the layout keys a CMS page may carry.
 *
 * @category Test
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

use OCA\Portaliq\Service\CmsPageLayout;
use PHPUnit\Framework\TestCase;

/**
 * CmsPageLayout: the column gap and side column, the bands and the trail,
 * each kept only when well-formed.
 */
class CmsPageLayoutTest extends TestCase {

	/**
	 * A page without layout keys has none.
	 *
	 * @return void
	 */
	public function testABodyWithoutLayoutHasNoKeys(): void {
		$this->assertSame(expected: [], actual: (new CmsPageLayout())->keys(body: ['title' => 'Over ons']));
	}//end testABodyWithoutLayoutHasNoKeys()

	/**
	 * The column gap and the side column's width and gap become integers; a side column without a width is dropped.
	 *
	 * @return void
	 */
	public function testColumnsKeepNumericWidthsAndGaps(): void {
		$layout = new CmsPageLayout();
		$this->assertSame(
			expected: ['aside' => ['width' => 4, 'gap' => 2], 'columnGap' => 24],
			actual: $layout->keys(body: ['columnGap' => '24', 'aside' => ['width' => '4', 'gap' => 2.0]])
		);
		$this->assertSame(expected: ['aside' => ['width' => 3, 'gap' => null]], actual: $layout->keys(body: ['aside' => ['width' => 3, 'gap' => 'wide']]));
		$this->assertSame(expected: ['columnGap' => 8], actual: $layout->keys(body: ['columnGap' => 8, 'aside' => ['gap' => 2]]));
		$this->assertSame(expected: [], actual: $layout->keys(body: ['columnGap' => 'wide', 'aside' => 'left']));
	}//end testColumnsKeepNumericWidthsAndGaps()

	/**
	 * A band needs a numeric from and to and a tone; others are left out.
	 *
	 * @return void
	 */
	public function testBandsKeepOnlyWellFormedOnes(): void {
		$keys = (new CmsPageLayout())->keys(
			body: [
				'bands' => [
					['from' => '1', 'to' => 3, 'tone' => 'primary-light'],
					['from' => 1, 'to' => 'end', 'tone' => 'split'],
					['from' => 1, 'to' => 2],
					['to' => 2, 'tone' => 'split'],
					'band',
				],
			]
		);
		$this->assertSame(expected: ['bands' => [['from' => 1, 'to' => 3, 'tone' => 'primary-light']]], actual: $keys);
		$this->assertSame(expected: [], actual: (new CmsPageLayout())->keys(body: ['bands' => [['from' => 1]]]));
	}//end testBandsKeepOnlyWellFormedOnes()

	/**
	 * A crumb needs a label and a local route (not protocol-relative); at most five, trimmed.
	 *
	 * @return void
	 */
	public function testTrailKeepsAtMostFiveLocalCrumbs(): void {
		$crumbs = [
			['label' => ' Home ', 'route' => ' /'],
			['label' => '', 'route' => '/leeg'],
			['label' => 'Extern', 'route' => 'https://example.org/'],
			['label' => 'Protocol', 'route' => '//example.org/'],
			['label' => 7, 'route' => '/getal'],
			'crumb',
		];
		for ($n = 1; $n <= 6; $n++) {
			$crumbs[] = ['label' => 'Stap '.$n, 'route' => '/stap-'.$n];
		}

		$trail = (new CmsPageLayout())->keys(body: ['trail' => $crumbs])['trail'];
		$this->assertCount(expectedCount: 5, haystack: $trail);
		$this->assertSame(expected: ['label' => 'Home', 'route' => '/'], actual: $trail[0]);
		$this->assertSame(expected: ['label' => 'Stap 4', 'route' => '/stap-4'], actual: $trail[4]);
		$this->assertSame(expected: [], actual: (new CmsPageLayout())->keys(body: ['trail' => [['label' => 'x', 'route' => 'x']]]));
	}//end testTrailKeepsAtMostFiveLocalCrumbs()

	/**
	 * All three kinds of key together.
	 *
	 * @return void
	 */
	public function testAllKeysTogether(): void {
		$keys = (new CmsPageLayout())->keys(
			body: [
				'columnGap' => 16,
				'bands'     => [['from' => 0, 'to' => 1, 'tone' => 'split']],
				'trail'     => [['label' => 'Home', 'route' => '/']],
			]
		);
		$this->assertSame(expected: ['columnGap', 'bands', 'trail'], actual: array_keys($keys));
	}//end testAllKeysTogether()
}//end class
