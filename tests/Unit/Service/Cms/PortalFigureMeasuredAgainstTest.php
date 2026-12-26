<?php

/**
 * Tests for a key figure measured against a second source: `against` and a state rule's `share`.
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
 * @spec openspec/changes/figure-measured-against/specs/site-mijn-omgeving/spec.md#requirement-a-figure-may-be-measured-against-a-second-source
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Cms;

use OCA\Portaliq\Service\Cms\PortalFigureStateRules;
use OCA\Portaliq\Service\Cms\PortalOverviewFigures;
use PHPUnit\Framework\TestCase;

/**
 * @spec openspec/changes/figure-measured-against/specs/site-mijn-omgeving/spec.md#requirement-a-figure-may-be-measured-against-a-second-source
 */
class PortalFigureMeasuredAgainstTest extends TestCase {

	/**
	 * A figure keeps an `against` source that names a field, in the source's shape.
	 *
	 * @return void
	 */
	public function testAFigureKeepsWhatItIsMeasuredAgainst(): void {
		$figures = (new PortalOverviewFigures())->project(figures: [
			[
				'label'   => 'Opslag',
				'against' => ['app' => 'shillinq', 'collection' => 'subscriptions', 'field' => 'storageBytes', 'format' => 'bytes', 'extra' => 'x'],
			],
		]);

		self::assertSame(
			expected: ['app' => 'shillinq', 'collection' => 'subscriptions', 'field' => 'storageBytes', 'format' => 'bytes'],
			actual: $figures[0]['against']
		);
	}//end testAFigureKeepsWhatItIsMeasuredAgainst()

	/**
	 * An `against` without a field, app or collection is left out.
	 *
	 * @return void
	 */
	public function testAnAgainstWithoutAFieldIsLeftOut(): void {
		$figures = (new PortalOverviewFigures())->project(figures: [
			['label' => 'A', 'against' => ['app' => 'shillinq', 'collection' => 'subscriptions']],
			['label' => 'B', 'against' => ['collection' => 'subscriptions', 'field' => 'seats']],
			['label' => 'C', 'against' => 'seats'],
		]);

		foreach ($figures as $figure) {
			self::assertArrayNotHasKey(key: 'against', array: $figure);
		}
	}//end testAnAgainstWithoutAFieldIsLeftOut()

	/**
	 * A rule keeps `share` only when it is true.
	 *
	 * @return void
	 */
	public function testARuleKeepsShareOnlyWhenTrue(): void {
		$rules = (new PortalFigureStateRules())->project(rules: [
			['from' => 90, 'share' => true, 'state' => 'Bijna vol', 'tone' => 'warn'],
			['share' => 'yes', 'state' => 'Ruim genoeg'],
		]);

		self::assertSame(
			expected: [
				['from' => 90, 'state' => 'Bijna vol', 'tone' => 'warn', 'share' => true],
				['state' => 'Ruim genoeg'],
			],
			actual: $rules
		);
	}//end testARuleKeepsShareOnlyWhenTrue()

	/**
	 * `shareAsValue` stands only as true and only beside an `against` source.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/archive/2026-12-26-figure-share-as-value/specs/site-mijn-omgeving/spec.md#requirement-a-figure-may-show-its-share-of-what-it-is-measured-against
	 */
	public function testAFigureMayShowItsShareAsItsValue(): void {
		$against = ['app' => 'shillinq', 'collection' => 'subscriptions', 'field' => 'storageBytes'];
		$figures = (new PortalOverviewFigures())->project(figures: [
			['label' => 'A', 'against' => $against, 'shareAsValue' => true],
			['label' => 'B', 'against' => $against, 'shareAsValue' => 'yes'],
			['label' => 'C', 'shareAsValue' => true],
		]);

		self::assertTrue($figures[0]['shareAsValue']);
		self::assertArrayNotHasKey(key: 'shareAsValue', array: $figures[1]);
		self::assertArrayNotHasKey(key: 'shareAsValue', array: $figures[2]);
	}//end testAFigureMayShowItsShareAsItsValue()
}//end class
