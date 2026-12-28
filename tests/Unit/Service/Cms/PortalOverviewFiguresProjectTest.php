<?php

/**
 * Portaliq Portal Overview Figures Project Test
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
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Cms;

use OCA\Portaliq\Service\Cms\PortalOverviewFigures;
use PHPUnit\Framework\TestCase;

/**
 * A figures block keeps a list of figures that each carry a label, at most six.
 *
 * @covers \OCA\Portaliq\Service\Cms\PortalOverviewFigures
 * @uses   \OCA\Portaliq\Service\Cms\PortalFigureAgainst
 * @uses   \OCA\Portaliq\Service\Cms\PortalFigureStateRules
 * @uses   \OCA\Portaliq\Service\Cms\PortalFigureCounts
 * @uses   \OCA\Portaliq\Service\Cms\PortalFigureMeasures
 * @uses   \OCA\Portaliq\Service\Cms\PortalFigureSource
 * @uses   \OCA\Portaliq\Service\Cms\PortalSitePath
 *
 * @spec openspec/changes/portal-declared-overview/specs/site-mijn-omgeving/spec.md#requirement-a-figures-block-shows-key-figures-and-a-calm-empty-value
 */
class PortalOverviewFiguresProjectTest extends TestCase {

	public function testOnlyAListOfFiguresIsProjected(): void {
		$figures = new PortalOverviewFigures();

		$this->assertSame([], $figures->project(null));
		$this->assertSame([], $figures->project('open'));
		$this->assertSame([], $figures->project(['a' => ['label' => 'Open']]));
	}//end testOnlyAListOfFiguresIsProjected()

	public function testAFigureThatIsNoObjectOrHasNoLabelIsSkipped(): void {
		$out = (new PortalOverviewFigures())->project(['text', 5, ['key' => 'k'], ['label' => 'Open'], null]);

		$this->assertCount(1, $out);
		$this->assertSame('Open', $out[0]['label']);
	}//end testAFigureThatIsNoObjectOrHasNoLabelIsSkipped()

	public function testNoMoreThanSixFiguresAreKept(): void {
		$list = array_map(static fn (int $n): array => ['label' => 'Figure ' . $n], range(1, 9));

		$out = (new PortalOverviewFigures())->project($list);

		$this->assertCount(6, $out);
		$this->assertSame('Figure 6', $out[5]['label']);
	}//end testNoMoreThanSixFiguresAreKept()
}//end class
