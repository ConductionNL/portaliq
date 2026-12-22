<?php

/**
 * Tests for a timeline block's layout keys: oldest first, the steps still to
 * come and the word where their moment would stand.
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
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-draw-a-records-timeline-as-a-lifecycle
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Cms;

use OCA\Portaliq\Service\Cms\PortalBlockLayout;
use PHPUnit\Framework\TestCase;

/**
 * Board conduction/PtTicket 'Tijdlijn': Ontvangen first, Oplossing and Gesloten 'nog niet' last.
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-draw-a-records-timeline-as-a-lifecycle
 */
class PortalBlockLayoutTimelineTest extends TestCase {

	/**
	 * A timeline block keeps oldestFirst, its upcoming steps and the not-yet word in both languages.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-draw-a-records-timeline-as-a-lifecycle
	 */
	public function testATimelineBlockKeepsItsLifecycleKeys(): void {
		$layout = (new PortalBlockLayout())->project(
			layout: [
				[
					'type'        => 'timeline',
					'collection'  => 'clientRequests',
					'app'         => 'pipelinq',
					'oldestFirst' => true,
					'upcoming'    => [
						['label' => ' Oplossing ', 'labels' => ['en' => 'Solution']],
						['label' => 'Gesloten'],
						['label' => ''],
						'Afgerond',
					],
					'notYet'      => 'nog niet',
					'notYets'     => ['en' => 'not yet'],
					'place'       => 'aside',
				],
			]
		);

		$this->assertTrue(condition: $layout[0]['oldestFirst']);
		$this->assertSame(
			expected: [['label' => 'Oplossing', 'labels' => ['en' => 'Solution']], ['label' => 'Gesloten']],
			actual: $layout[0]['upcoming']
		);
		$this->assertSame(expected: 'nog niet', actual: $layout[0]['notYet']);
		$this->assertSame(expected: ['en' => 'not yet'], actual: $layout[0]['notYets']);
	}//end testATimelineBlockKeepsItsLifecycleKeys()

	/**
	 * Only a boolean true is kept, and another block type does not take the steps.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-draw-a-records-timeline-as-a-lifecycle
	 */
	public function testOnlyATimelineBlockTakesTheSteps(): void {
		$layout = (new PortalBlockLayout())->project(
			layout: [
				['type' => 'timeline', 'collection' => 'clientRequests', 'oldestFirst' => 'yes', 'place' => 'aside'],
				['type' => 'detail', 'collection' => 'clientRequests', 'upcoming' => [['label' => 'Oplossing']], 'place' => 'aside'],
			]
		);

		$this->assertArrayNotHasKey(key: 'oldestFirst', array: $layout[0]);
		$this->assertArrayNotHasKey(key: 'upcoming', array: $layout[1]);
	}//end testOnlyATimelineBlockTakesTheSteps()
}//end class
