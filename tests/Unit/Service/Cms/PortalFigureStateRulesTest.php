<?php

/**
 * Tests for PortalFigureStateRules: a figure's states that follow its value.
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
 * @spec openspec/changes/archive/2026-12-26-figure-state-from-value/specs/site-mijn-omgeving/spec.md#requirement-a-figure-s-state-may-follow-its-value
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Cms;

use OCA\Portaliq\Service\Cms\PortalFigureStateRules;
use OCA\Portaliq\Service\Cms\PortalOverviewFigures;
use PHPUnit\Framework\TestCase;

/**
 * @spec openspec/changes/archive/2026-12-26-figure-state-from-value/specs/site-mijn-omgeving/spec.md#requirement-a-figure-s-state-may-follow-its-value
 */
class PortalFigureStateRulesTest extends TestCase {

	/**
	 * A rule keeps its state, languages, numeric bounds and a known tone, and nothing else.
	 *
	 * @return void
	 */
	public function testARuleKeepsItsShape(): void {
		$rules = (new PortalFigureStateRules())->project(rules: [
			[
				'from'   => 90,
				'below'  => 99.5,
				'state'  => '  Bijna vol ',
				'states' => ['en' => 'Nearly full', 'EN!' => 'x', 'de' => ''],
				'tone'   => 'warn',
				'extra'  => 'dropped',
			],
		]);

		self::assertSame(
			[['from' => 90, 'below' => 99.5, 'state' => 'Bijna vol', 'states' => ['en' => 'Nearly full'], 'tone' => 'warn']],
			$rules
		);
	}//end testARuleKeepsItsShape()

	/**
	 * A rule without a state is dropped; a bound that is not a finite number and an unknown tone are left out.
	 *
	 * @return void
	 */
	public function testBadPartsAreLeftOut(): void {
		$rules = (new PortalFigureStateRules())->project(rules: [
			['from' => 1],
			'not a rule',
			['from' => '5', 'below' => true, 'state' => 'Aan', 'tone' => 'loud'],
			['from' => INF, 'below' => NAN, 'state' => 'Uit'],
		]);

		self::assertSame([['state' => 'Aan'], ['state' => 'Uit']], $rules);
	}//end testBadPartsAreLeftOut()

	/**
	 * Not a list, no rules; more than the maximum, the first ones.
	 *
	 * @return void
	 */
	public function testNotAListAndTheMaximum(): void {
		$keeper = new PortalFigureStateRules();
		self::assertSame([], $keeper->project(rules: ['a' => ['state' => 'x']]));
		self::assertSame([], $keeper->project(rules: null));

		$many = array_map(static fn (int $i): array => ['state' => 'S'.$i], range(1, 6));
		$kept = $keeper->project(rules: $many);
		self::assertCount(PortalFigureStateRules::MAX_RULES, $kept);
		self::assertSame('S1', $kept[0]['state']);
	}//end testNotAListAndTheMaximum()

	/**
	 * The figures block passes a figure's rules on, and leaves the key out without any.
	 *
	 * @return void
	 */
	public function testTheFiguresKeepTheirRules(): void {
		$figures = (new PortalOverviewFigures())->project(figures: [
			['label' => 'Gebruikers', 'stateRules' => [['from' => 1, 'state' => '{value} actief', 'tone' => 'ok']]],
			['label' => 'Apps', 'stateRules' => [['from' => 1]]],
		]);

		self::assertSame([['from' => 1, 'state' => '{value} actief', 'tone' => 'ok']], $figures[0]['stateRules']);
		self::assertArrayNotHasKey('stateRules', $figures[1]);
	}//end testTheFiguresKeepTheirRules()
}//end class
