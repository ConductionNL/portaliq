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
 * @spec openspec/specs/portal-page-choice/spec.md#requirement-a-portal-leaves-out-actions-it-does-not-offer-req-pgc-004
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

	/**
	 * Mijn KVK, a business portal of a chamber of commerce, leaves out the
	 * municipal starts dossiq offers every portal: Woo, melding, parking.
	 *
	 * @return void
	 */
	public function testKvkExampleSiteLeavesOutTheMunicipalStarts(): void {
		$site = json_decode((string)file_get_contents(__DIR__ . '/../../../lib/Settings/sites/mijn-kvk.json'), true);
		$aggregate = $this->aggregate();
		$aggregate['contributions'][0]['actions'][] = ['id' => 'startMeldingOpenbareRuimte', 'type' => 'create'];
		$aggregate['contributions'][0]['actions'][] = ['id' => 'startWooVerzoekAlgemeen', 'type' => 'create'];
		$aggregate['contributions'][0]['actions'][] = ['id' => 'amendCase', 'type' => 'update'];
		$out = (new ActionChoice())->arrange(aggregate: $aggregate, hidden: $site['portal']['hiddenActions']);

		self::assertSame(expected: ['amendCase'], actual: array_column($out['contributions'][0]['actions'], 'id'));
	}//end testKvkExampleSiteLeavesOutTheMunicipalStarts()

	/**
	 * A start page that only starts a hidden action goes with it, so the
	 * overview's tile to it goes too; every other page stays.
	 *
	 * @return void
	 */
	public function testAStartPageOfAHiddenActionGoesWithIt(): void {
		$aggregate = $this->aggregate();
		$aggregate['contributions'][0]['pages'] = [
			['id' => 'startParkeervergunningBewoners', 'blocks' => [['type' => 'action', 'action' => 'startParkeervergunningBewoners']]],
			['id' => 'startWooVerzoek', 'blocks' => [['type' => 'action', 'action' => 'startWooVerzoek']]],
			[
				'id'     => 'parkerenUitleg',
				'blocks' => [['type' => 'richText', 'markdown' => 'Uitleg'], ['type' => 'action', 'action' => 'startParkeervergunningBewoners']],
			],
			['id' => 'overzicht', 'blocks' => [['type' => 'cta', 'page' => 'startParkeervergunningBewoners']]],
			['id' => 'leeg'],
		];
		$aggregate['contributions'][1]['pages'] = [
			['id' => 'startParkeervergunningBewoners', 'blocks' => [['type' => 'action', 'action' => 'startParkeervergunningBewoners']]],
		];

		$out = (new ActionChoice())->arrange(aggregate: $aggregate, hidden: ['dossiq:startParkeervergunningBewoners']);

		self::assertSame(
			expected: ['startWooVerzoek', 'parkerenUitleg', 'overzicht', 'leeg'],
			actual: array_column($out['contributions'][0]['pages'], 'id'),
		);
		self::assertSame(
			expected: ['startParkeervergunningBewoners'],
			actual: array_column($out['contributions'][1]['pages'], 'id'),
			message: 'another app keeps its page'
		);
		self::assertSame(expected: $aggregate, actual: (new ActionChoice())->arrange(aggregate: $aggregate, hidden: []));
	}//end testAStartPageOfAHiddenActionGoesWithIt()
}//end class
