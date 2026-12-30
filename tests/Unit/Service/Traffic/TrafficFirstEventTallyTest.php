<?php

/**
 * TrafficFirstEventTally: how often each value of a session's first event occurs.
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
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Traffic;

use OCA\Portaliq\Service\Traffic\TrafficFirstEventTally;
use PHPUnit\Framework\TestCase;

/**
 * The first event tally.
 */
class TrafficFirstEventTallyTest extends TestCase {
	/**
	 * Sessions with the same first-event values are counted together.
	 *
	 * @return void
	 */
	public function testSameFirstEventValuesAreCountedTogether(): void {
		$sessions = [
			['events' => [['path' => '/a', 'source' => 'google'], ['path' => '/b', 'source' => 'x']]],
			['events' => [['path' => '/a', 'source' => 'google']]],
			['events' => [['path' => '/c', 'source' => 'google']]],
		];

		$tally = (new TrafficFirstEventTally())->tally(sessions: $sessions, keys: ['path', 'source']);

		$this->assertSame(expected: 2, actual: $tally["/a\0google"]['count']);
		$this->assertSame(expected: ['/a', 'google'], actual: $tally["/a\0google"]['values']);
		$this->assertSame(expected: 1, actual: $tally["/c\0google"]['count']);
		$this->assertCount(expectedCount: 2, haystack: $tally);
	}//end testSameFirstEventValuesAreCountedTogether()

	/**
	 * Only the first event counts, and values are trimmed.
	 *
	 * @return void
	 */
	public function testOnlyTheFirstEventCountsAndValuesAreTrimmed(): void {
		$sessions = [['events' => [['path' => '  /a  '], ['path' => '/other']]]];

		$tally = (new TrafficFirstEventTally())->tally(sessions: $sessions, keys: ['path']);

		$this->assertSame(expected: ['/a'], actual: array_keys(array: $tally));
		$this->assertSame(expected: 1, actual: $tally['/a']['count']);
	}//end testOnlyTheFirstEventCountsAndValuesAreTrimmed()

	/**
	 * A session without events, or whose first event has none of the keys, is skipped.
	 *
	 * @return void
	 */
	public function testSessionsWithoutValuesAreSkipped(): void {
		$sessions = [
			['events' => []],
			[],
			['events' => [['path' => '', 'source' => '   ']]],
			['events' => [['other' => 'x']]],
			['events' => [['path' => '/a']]],
		];

		$tally = (new TrafficFirstEventTally())->tally(sessions: $sessions, keys: ['path', 'source']);

		$this->assertSame(expected: ["/a\0"], actual: array_keys(array: $tally));
		$this->assertSame(expected: ['/a', ''], actual: $tally["/a\0"]['values']);
	}//end testSessionsWithoutValuesAreSkipped()

	/**
	 * No sessions give an empty tally.
	 *
	 * @return void
	 */
	public function testNoSessionsGiveAnEmptyTally(): void {
		$this->assertSame(expected: [], actual: (new TrafficFirstEventTally())->tally(sessions: [], keys: ['path']));
	}//end testNoSessionsGiveAnEmptyTally()
}//end class
