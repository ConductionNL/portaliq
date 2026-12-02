<?php

/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Contribution;

use OCA\Portaliq\Contribution\ActionChoice;
use PHPUnit\Framework\TestCase;

/**
 * a-portal-leaves-out-actions: the actions a portal lists in `hiddenActions`
 * leave the aggregate it serves; every other action stays as it was.
 *
 * @spec openspec/changes/a-portal-leaves-out-actions/specs/portal-page-choice/spec.md
 */
class ActionChoiceTest extends TestCase {

	/**
	 * Two apps, each offering actions.
	 *
	 * @return array<string, mixed>
	 */
	private function aggregate(): array {
		return [
			'audience'      => 'citizen',
			'contributions' => [
				[
					'app'     => 'dossiq',
					'actions' => [
						['id' => 'startParkeervergunningBewoners', 'type' => 'create', 'theme' => 'parkeren'],
						['id' => 'startWooVerzoek', 'type' => 'create'],
						['id' => 'startBezoekersurenKopen', 'type' => 'create'],
					],
				],
				[
					'app'     => 'pipelinq',
					'actions' => [
						['id' => 'startParkeervergunningBewoners', 'type' => 'create'],
					],
				],
			],
		];
	}//end aggregate()

	/**
	 * The listed actions of the named app go; the same id of another app stays.
	 *
	 * @return void
	 */
	public function testListedActionsLeaveOnlyTheirOwnApp(): void {
		$out = (new ActionChoice())->arrange(
			aggregate: $this->aggregate(),
			hidden: ['dossiq:startParkeervergunningBewoners', ' dossiq:startBezoekersurenKopen '],
		);

		self::assertSame(expected: ['startWooVerzoek'], actual: array_column($out['contributions'][0]['actions'], 'id'));
		self::assertSame(expected: ['startParkeervergunningBewoners'], actual: array_column($out['contributions'][1]['actions'], 'id'));
		self::assertSame(expected: 'citizen', actual: $out['audience']);
	}//end testListedActionsLeaveOnlyTheirOwnApp()

	/**
	 * No list, an empty list or malformed entries change nothing.
	 *
	 * @return void
	 */
	public function testNothingListedChangesNothing(): void {
		$choice = new ActionChoice();
		foreach ([null, [], 'dossiq:startWooVerzoek', [42, 'no-colon', ''], ['dossiq:']] as $hidden) {
			self::assertSame(expected: $this->aggregate(), actual: $choice->arrange(aggregate: $this->aggregate(), hidden: $hidden));
		}
	}//end testNothingListedChangesNothing()

	/**
	 * An aggregate without contributions or actions passes through.
	 *
	 * @return void
	 */
	public function testAggregateWithoutActionsPassesThrough(): void {
		$choice = new ActionChoice();
		self::assertSame(expected: ['unreadCount' => 0], actual: $choice->arrange(aggregate: ['unreadCount' => 0], hidden: ['dossiq:x']));
		$plain = ['contributions' => [['app' => 'dossiq', 'collections' => []], 'odd']];
		self::assertSame(expected: $plain, actual: $choice->arrange(aggregate: $plain, hidden: ['dossiq:x']));
	}//end testAggregateWithoutActionsPassesThrough()

	/**
	 * The ministry example site leaves out the municipal parking starts.
	 *
	 * @return void
	 */
	public function testMinistryExampleSiteLeavesOutTheParkingStarts(): void {
		$site = json_decode((string)file_get_contents(__DIR__ . '/../../../lib/Settings/sites/mijnoverheid-voorbeeld.json'), true);
		$out  = (new ActionChoice())->arrange(aggregate: $this->aggregate(), hidden: $site['portal']['hiddenActions']);

		self::assertSame(expected: ['startWooVerzoek'], actual: array_column($out['contributions'][0]['actions'], 'id'));
	}//end testMinistryExampleSiteLeavesOutTheParkingStarts()
}//end class
