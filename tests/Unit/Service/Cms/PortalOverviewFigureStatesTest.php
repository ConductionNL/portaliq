<?php

// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Cms;

use OCA\Portaliq\Service\Cms\PortalOverviewFigures;
use OCA\Portaliq\Service\Cms\PortalOverviewFigureStates;
use PHPUnit\Framework\TestCase;

/**
 * figure-state-from-data: a figure's state tone and state rules reach the
 * site well formed only (a known tone, rules that name a state, finite
 * bounds, a `some` test with a dotted field and values).
 *
 * @spec openspec/changes/figure-state-from-data/specs/site-mijn-omgeving/spec.md#requirement-a-figure-names-its-state-from-its-own-rows
 */
class PortalOverviewFigureStatesTest extends TestCase {

	public function testAFigureKeepsItsToneAndWellFormedRules(): void {
		$figures = (new PortalOverviewFigures())->project(
			figures: [
				[
					'label'     => 'Tickets',
					'state'     => 'Gepland',
					'stateTone' => 'neutral',
					'stateWhen' => [
						['state' => 'Buiten afspraak', 'states' => ['en' => 'Outside agreement'], 'tone' => 'warning', 'some' => ['field' => 'agreement.state', 'in' => ['breached', '', true]]],
						['state' => 'Binnen afspraak', 'tone' => 'success', 'atLeast' => 1],
						['state' => 'Alles werkt', 'tone' => 'loud', 'atLeast' => '99', 'atMost' => 100.5],
						['tone' => 'success'],
						['state' => 'x', 'some' => ['field' => 'a b', 'in' => ['y']]],
						'x',
					],
				],
			]
		);

		$this->assertSame(
			expected: [
				[
					'label'     => 'Tickets',
					'state'     => 'Gepland',
					'stateTone' => 'neutral',
					'stateWhen' => [
						['state' => 'Buiten afspraak', 'states' => ['en' => 'Outside agreement'], 'tone' => 'warning', 'some' => ['field' => 'agreement.state', 'in' => ['breached']]],
						['state' => 'Binnen afspraak', 'tone' => 'success', 'atLeast' => 1],
						['state' => 'Alles werkt', 'atMost' => 100.5],
						['state' => 'x'],
					],
				],
			],
			actual: $figures
		);
	}//end testAFigureKeepsItsToneAndWellFormedRules()

	public function testAnUnknownToneAndNoRulesLeaveNothing(): void {
		$figures = (new PortalOverviewFigures())->project(
			figures: [['label' => 'Uptime', 'stateTone' => 'loud', 'stateWhen' => ['a' => ['state' => 'x']]]]
		);

		$this->assertSame(expected: [['label' => 'Uptime']], actual: $figures);
	}//end testAnUnknownToneAndNoRulesLeaveNothing()

	public function testRulesStopAtTheMost(): void {
		$rules   = array_fill(0, (PortalOverviewFigureStates::MAX_RULES + 3), ['state' => 'Open']);
		$figures = (new PortalOverviewFigures())->project(figures: [['label' => 'Facturen', 'stateWhen' => $rules]]);

		$this->assertCount(expectedCount: PortalOverviewFigureStates::MAX_RULES, haystack: $figures[0]['stateWhen']);
	}//end testRulesStopAtTheMost()
}//end class
