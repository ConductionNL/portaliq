<?php

/**
 * TrafficFirstEventTally: sessions counted per tuple of first-event values.
 *
 * @category Tests
 * @package  OCA\Portaliq\Tests\Unit\Service\Traffic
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
 * @spec openspec/changes/archive/2026-11-04-portal-traffic-analytics/specs/portal-traffic-analytics/spec.md#requirement-daily-rollups-must-be-readable-through-the-ordinary-object-api
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Traffic;

use OCA\Portaliq\Service\Traffic\TrafficFirstEventTally;
use PHPUnit\Framework\TestCase;

/**
 * The first-event tally.
 */
class TrafficFirstEventTallyTest extends TestCase {
	/**
	 * Sessions with the same first-event values are counted together.
	 *
	 * @return void
	 */
	public function testSessionsWithTheSameFirstEventAreCountedTogether(): void {
		$sessions = [
			['events' => [['country' => 'NL', 'device' => 'phone']]],
			['events' => [['country' => 'NL', 'device' => 'phone']]],
			['events' => [['country' => 'DE', 'device' => 'phone']]],
		];

		$tally = (new TrafficFirstEventTally())->tally(sessions: $sessions, keys: ['country', 'device']);

		$this->assertSame(
			expected: [
				"NL\0phone" => ['values' => ['NL', 'phone'], 'count' => 2],
				"DE\0phone" => ['values' => ['DE', 'phone'], 'count' => 1],
			],
			actual: $tally
		);
	}//end testSessionsWithTheSameFirstEventAreCountedTogether()

	/**
	 * Only the first event of a session is read, and values are trimmed.
	 *
	 * @return void
	 */
	public function testOnlyTheFirstEventIsReadAndValuesAreTrimmed(): void {
		$sessions = [
			['events' => [['country' => ' NL '], ['country' => 'DE']]],
		];

		$tally = (new TrafficFirstEventTally())->tally(sessions: $sessions, keys: ['country']);

		$this->assertSame(expected: ['NL' => ['values' => ['NL'], 'count' => 1]], actual: $tally);
	}//end testOnlyTheFirstEventIsReadAndValuesAreTrimmed()

	/**
	 * A session whose values are all empty, or without events, is skipped.
	 *
	 * @return void
	 */
	public function testSessionsWithoutAnyValueAreSkipped(): void {
		$sessions = [
			['events' => [['country' => '  ', 'device' => '']]],
			['events' => []],
			[],
			['events' => [['country' => '', 'device' => 'tablet']]],
		];

		$tally = (new TrafficFirstEventTally())->tally(sessions: $sessions, keys: ['country', 'device']);

		$this->assertSame(
			expected: ["\0tablet" => ['values' => ['', 'tablet'], 'count' => 1]],
			actual: $tally
		);
	}//end testSessionsWithoutAnyValueAreSkipped()

	/**
	 * No sessions give an empty tally.
	 *
	 * @return void
	 */
	public function testNoSessionsGiveAnEmptyTally(): void {
		$this->assertSame(expected: [], actual: (new TrafficFirstEventTally())->tally(sessions: [], keys: ['country']));
	}//end testNoSessionsGiveAnEmptyTally()
}//end class
