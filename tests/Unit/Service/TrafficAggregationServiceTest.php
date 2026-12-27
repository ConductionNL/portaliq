<?php

/**
 * Unit tests for TrafficAggregationService.
 *
 * SPDX-License-Identifier: EUPL-1.2
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 *
 * @category  Test
 * @package   OCA\Portaliq
 * @author    Conduction <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 * @link      https://portaliq.conduction.nl
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service;

use DateTime;
use OCA\Portaliq\Service\PortalResolver;
use OCA\Portaliq\Service\Traffic\TrafficEventStore;
use OCA\Portaliq\Service\Traffic\TrafficRecordingStore;
use OCA\Portaliq\Service\Traffic\TrafficRollup;
use OCA\Portaliq\Service\Traffic\TrafficRollupSum;
use OCA\Portaliq\Service\Traffic\TrafficSegments;
use OCA\Portaliq\Service\Traffic\TrafficSessioniser;
use OCA\Portaliq\Service\TrafficAggregationService;
use OCA\Portaliq\Service\TrafficBackfillService;
use OCA\Portaliq\Service\TrafficConfigResolver;
use OCA\Portaliq\Tests\Unit\Service\Traffic\FakeAppConfig;
use OCP\AppFramework\Utility\ITimeFactory;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

// The test tree is not autoloaded; the double is a plain include.
require_once __DIR__ . '/Traffic/FakeAppConfig.php';

/**
 * The job's contract: one rollup per portal-day, the same numbers on
 * every run, the raw events purged afterwards.
 *
 * The store is an in-memory fake: `eventsBetween` filters a fixed list by
 * portal and window, `findDaily`/`saveDaily` keep the rollups in an array
 * keyed by uuid, exactly like OpenRegister would.
 */
class TrafficAggregationServiceTest extends TestCase {

	/**
	 * The raw events the fake store holds.
	 *
	 * @var array<int, array<string, mixed>>
	 */
	private array $events = [];

	/**
	 * The rollups the fake store holds, uuid => record.
	 *
	 * @var array<string, array<string, mixed>>
	 */
	private array $daily = [];

	/**
	 * How many times purgeExpired() was called.
	 *
	 * @var int
	 */
	private int $purges = 0;

	/**
	 * How many times the raw events received since a watermark were read.
	 *
	 * @var int
	 */
	private int $sinceReads = 0;

	/**
	 * How many times the recording store's purgeExpired() was called.
	 *
	 * @var int
	 */
	private int $recordingPurges = 0;

	/**
	 * The shared app config, so the watermark can be read back.
	 *
	 * @var FakeAppConfig
	 */
	private FakeAppConfig $config;

	/**
	 * The portals the resolver lists, or null for the two-portal default.
	 *
	 * @var array<int, array<string, mixed>>|null
	 */
	private ?array $portals = null;

	/**
	 * The resolver, store and clock doubles of the last service(), so the
	 * back-fill service can share them.
	 *
	 * @var array<string, mixed>
	 */
	private array $doubles = [];

	/**
	 * The frozen clock: 2026-09-04 23:30:00 UTC.
	 */
	private const NOW = 1788564600;


	/**
	 * @return void
	 */
	protected function setUp(): void {
		parent::setUp();
		$this->events = [];
		$this->daily = [];
		$this->purges = 0;
		$this->sinceReads = 0;
		$this->recordingPurges = 0;
		$this->portals = null;
		$this->config = new FakeAppConfig();
	}//end setUp()


	/**
	 * The service over the fake store and two portals, one of them not
	 * measuring (its rollups are still rebuilt from whatever it has: a
	 * portal that switched measurement off keeps its history).
	 *
	 * @return TrafficAggregationService The service.
	 */
	private function service(): TrafficAggregationService {
		$portals = $this->createMock(PortalResolver::class);
		$portals->method('allPublishedPortals')->willReturn($this->portals ?? [
			['slug' => 'open-tilburg', 'status' => 'published', 'traffic' => ['enabled' => true, 'sessionTimeoutMinutes' => 30]],
			['slug' => 'open-venray', 'status' => 'published', 'traffic' => ['enabled' => false]],
		]);

		$store = $this->createMock(TrafficEventStore::class);
		$store->method('eventsBetween')->willReturnCallback(
			fn (string $portal, string $from, string $to): array => array_values(array_filter(
				$this->events,
				static fn (array $e): bool => $e['portal'] === $portal && $e['occurredAt'] >= $from && $e['occurredAt'] < $to
			))
		);
		$store->method('receivedSince')->willReturnCallback(
			function (string $since): array {
				$this->sinceReads++;

				return array_values(array_filter($this->events, static fn (array $e): bool => $e['receivedAt'] >= $since));
			}
		);
		$store->method('findDaily')->willReturnCallback(
			function (string $portal, string $date): ?array {
				foreach ($this->daily as $uuid => $record) {
					if ($record['portal'] === $portal && $record['date'] === $date && ($record['segment'] ?? '') === '') {
						return ['@self' => ['uuid' => $uuid]] + $record;
					}
				}

				return null;
			}
		);
		$store->method('findDailyRows')->willReturnCallback(
			function (string $portal, string $date): array {
				$out = [];
				foreach ($this->daily as $uuid => $record) {
					if ($record['portal'] === $portal && $record['date'] === $date) {
						$out[] = ['@self' => ['uuid' => $uuid]] + $record;
					}
				}

				return $out;
			}
		);
		$store->method('deleteDaily')->willReturnCallback(
			function (string $uuid): bool {
				unset($this->daily[$uuid]);

				return true;
			}
		);
		$store->method('saveDaily')->willReturnCallback(
			function (array $rollup, ?string $uuid): bool {
				$this->daily[$uuid ?? ('uuid-' . (count($this->daily) + 1))] = $rollup;

				return true;
			}
		);
		$store->method('purgeExpired')->willReturnCallback(
			function (): int {
				$this->purges++;

				return 3;
			}
		);

		$clock = $this->createMock(ITimeFactory::class);
		$clock->method('getTime')->willReturn(self::NOW);
		$clock->method('getDateTime')->willReturn(new DateTime('@' . self::NOW));

		// Session recordings (portal-traffic-experiments) expire with the
		// raw events and the same run purges them; the run must ask.
		$recordings = $this->createMock(TrafficRecordingStore::class);
		$recordings->method('purgeExpired')->willReturnCallback(
			function (): int {
				$this->recordingPurges++;

				return 2;
			}
		);

		$this->doubles = ['portals' => $portals, 'store' => $store, 'clock' => $clock];

		return new TrafficAggregationService(
			$portals,
			new TrafficConfigResolver(),
			$store,
			new TrafficSessioniser(),
			new TrafficRollup(),
			$this->config->mock($this),
			$clock,
			$this->createMock(LoggerInterface::class),
			new TrafficSegments(),
			new TrafficRollupSum(),
			$recordings
		);
	}//end service()


	/**
	 * The back-fill service (portal-page-traffic) over the same doubles
	 * and a fresh aggregation service.
	 *
	 * @return TrafficBackfillService The service.
	 */
	private function backfillService(): TrafficBackfillService {
		$aggregation = $this->service();

		return new TrafficBackfillService(
			$this->doubles['portals'],
			new TrafficConfigResolver(),
			$this->doubles['store'],
			$aggregation,
			$this->config->mock($this),
			$this->doubles['clock']
		);
	}//end backfillService()


	/**
	 * One raw event.
	 *
	 * @param string $portal     The portal slug.
	 * @param string $occurredAt When it happened.
	 * @param string $path       The page path.
	 * @param string $receivedAt When the collector got it.
	 * @param string $visitor    The visitor hash.
	 *
	 * @return array<string, mixed> The event.
	 */
	private function event(string $portal, string $occurredAt, string $path, string $receivedAt = '2026-09-04T23:00:00.000Z', string $visitor = 'h1'): array {
		return [
			'portal' => $portal,
			'name' => 'page_view',
			'occurredAt' => $occurredAt,
			'receivedAt' => $receivedAt,
			'sequence' => 0,
			'pagePath' => $path,
			'pageLocation' => 'https://x' . $path,
			'visitorHash' => $visitor,
		];
	}//end event()


	/**
	 * The rollups for one portal, date => record.
	 *
	 * @param string $portal The slug.
	 *
	 * @return array<string, array<string, mixed>> The rollups.
	 */
	private function rollupsFor(string $portal, string $segment = ''): array {
		$out = [];
		foreach ($this->daily as $record) {
			if ($record['portal'] === $portal && ($record['segment'] ?? '') === $segment) {
				$out[$record['date']] = $record;
			}
		}

		return $out;
	}//end rollupsFor()


	/**
	 * Running twice over the same raw events gives the same numbers and
	 * ONE rollup object per portal-day: the second run updated the first
	 * run's object instead of adding a second one.
	 *
	 * @return void
	 */
	public function testRunningTwiceGivesTheSameNumbersAndOneObjectPerDay(): void {
		$this->events = [
			$this->event('open-tilburg', '2026-09-04T10:00:00.000Z', '/'),
			$this->event('open-tilburg', '2026-09-04T10:00:30.000Z', '/begrippen'),
			$this->event('open-tilburg', '2026-09-03T15:00:00.000Z', '/', visitor: 'h2'),
			$this->event('open-venray', '2026-09-04T11:00:00.000Z', '/'),
		];
		$service = $this->service();

		$first = $service->run();
		$afterFirst = $this->daily;
		$second = $service->run();

		$this->assertSame(['portals' => 2, 'days' => 3, 'purged' => 3, 'recordingsPurged' => 2], $first);
		$this->assertSame(['portals' => 2, 'days' => 3, 'purged' => 3, 'recordingsPurged' => 2], $second);
		$this->assertCount(3, $this->daily, 'one object per portal-day, not one per run');
		$this->assertSame($afterFirst, $this->daily, 'the second run replaced, it did not add');

		$tilburg = $this->rollupsFor('open-tilburg');
		$this->assertSame(2, $tilburg['2026-09-04']['pageViews']);
		$this->assertSame(1, $tilburg['2026-09-04']['sessions']);
		$this->assertSame(1, $tilburg['2026-09-03']['pageViews']);
		$this->assertSame(1, $this->rollupsFor('open-venray')['2026-09-04']['pageViews']);
		$this->assertSame(2, $this->purges, 'expired raw events are purged on every run');
		$this->assertSame(2, $this->recordingPurges, 'expired session recordings are purged on every run too');
	}//end testRunningTwiceGivesTheSameNumbersAndOneObjectPerDay()


	/**
	 * A day with no raw events is not rewritten: its rollup survives the
	 * purge of the events it was computed from.
	 *
	 * @return void
	 */
	public function testADayWithNoRawEventsKeepsItsRollup(): void {
		$this->daily['keep'] = ['portal' => 'open-tilburg', 'date' => '2026-09-03', 'pageViews' => 99];
		$this->events = [$this->event('open-tilburg', '2026-09-04T10:00:00.000Z', '/')];

		$this->service()->run();

		$this->assertSame(99, $this->daily['keep']['pageViews']);
		$this->assertCount(2, $this->daily);
	}//end testADayWithNoRawEventsKeepsItsRollup()


	/**
	 * A day's rewrite updates the first stored record of each segment: a row
	 * without a uuid and a second row of the same segment are neither
	 * written over nor removed.
	 *
	 * @return void
	 */
	public function testARewriteUpdatesTheFirstRecordOfASegmentOnly(): void {
		$this->daily[''] = ['portal' => 'open-tilburg', 'date' => '2026-09-04', 'segment' => '', 'pageViews' => 1];
		$this->daily['first'] = ['portal' => 'open-tilburg', 'date' => '2026-09-04', 'segment' => '', 'pageViews' => 2];
		$this->daily['second'] = ['portal' => 'open-tilburg', 'date' => '2026-09-04', 'segment' => '', 'pageViews' => 3];

		$written = $this->service()->writeDay(
			slug: 'open-tilburg',
			date: '2026-09-04',
			records: ['' => ['portal' => 'open-tilburg', 'date' => '2026-09-04', 'segment' => '', 'pageViews' => 7]]
		);

		$this->assertTrue($written);
		$this->assertSame(7, $this->daily['first']['pageViews']);
		$this->assertSame(1, $this->daily['']['pageViews']);
		$this->assertSame(3, $this->daily['second']['pageViews']);
		$this->assertCount(3, $this->daily);
	}//end testARewriteUpdatesTheFirstRecordOfASegmentOnly()


	/**
	 * A late batch names its own day: an event for last week received
	 * after the watermark lands in last week's rollup, not today's.
	 *
	 * @return void
	 */
	public function testALateEventIsCountedUnderItsOwnDay(): void {
		$this->events = [$this->event('open-tilburg', '2026-09-04T10:00:00.000Z', '/', receivedAt: '2026-09-04T10:00:01.000Z')];
		$service = $this->service();
		$service->run();
		$this->assertArrayNotHasKey('2026-08-28', $this->rollupsFor('open-tilburg'));

		// Received after the first run's watermark (23:30), dated a week ago.
		$this->events[] = $this->event('open-tilburg', '2026-08-28T09:00:00.000Z', '/late', receivedAt: '2026-09-04T23:31:00.000Z');
		$service->run();

		$late = $this->rollupsFor('open-tilburg')['2026-08-28'] ?? null;
		$this->assertNotNull($late, 'the late event opened its own day');
		$this->assertSame(1, $late['pageViews']);
		$this->assertSame('/late', $late['pages'][0]['path']);
		$this->assertSame(1, $this->rollupsFor('open-tilburg')['2026-09-04']['pageViews'], 'and did not leak into today');
		$this->assertSame('2026-09-04T23:30:00Z', $this->config->values['portaliq/traffic_aggregated_open-tilburg']);
	}//end testALateEventIsCountedUnderItsOwnDay()


	/**
	 * Portals that share a watermark read the late events once, not once
	 * each: the run holds day sets, never a second copy of the rows.
	 *
	 * @return void
	 */
	public function testPortalsSharingAWatermarkReadTheLateEventsOnce(): void {
		$this->events = [$this->event('open-tilburg', '2026-09-04T10:00:00.000Z', '/', receivedAt: '2026-09-04T10:00:01.000Z')];
		$service = $this->service();
		$service->run();
		$this->assertSame(0, $this->sinceReads, 'the first run has no watermark to read from');

		$service->run();
		$this->assertSame(1, $this->sinceReads, 'two portals, one read');
	}//end testPortalsSharingAWatermarkReadTheLateEventsOnce()


	/**
	 * A configured segment gets its own record per day, rebuilt in place,
	 * and the record of a segment that was removed is deleted.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/portal-traffic-reporting/specs/portal-traffic-reporting/spec.md#requirement-a-segment-must-be-a-saved-filter-over-sessions
	 */
	public function testASegmentGetsItsOwnRecordAndAStaleOneIsRemoved(): void {
		$segment = ['id' => 'desktop', 'name' => 'Desktop', 'conditions' => [['dimension' => 'deviceType', 'operator' => 'is', 'value' => 'desktop']]];
		$this->portals = [
			['slug' => 'open-tilburg', 'status' => 'published', 'traffic' => ['enabled' => true, 'segments' => [$segment]]],
		];
		$this->events = [
			$this->event('open-tilburg', '2026-09-04T10:00:00.000Z', '/') + ['deviceType' => 'desktop'],
			$this->event('open-tilburg', '2026-09-04T11:00:00.000Z', '/mobiel', visitor: 'h2') + ['deviceType' => 'mobile'],
		];
		$this->daily['stale'] = ['portal' => 'open-tilburg', 'date' => '2026-09-04', 'segment' => 'gone', 'pageViews' => 5];

		$service = $this->service();
		$service->run();
		$service->run();

		$all = $this->rollupsFor('open-tilburg')['2026-09-04'];
		$desktop = $this->rollupsFor('open-tilburg', 'desktop')['2026-09-04'];
		$this->assertSame(2, $all['pageViews']);
		$this->assertSame('', $all['segment']);
		$this->assertSame(1, $desktop['pageViews']);
		$this->assertSame('desktop', $desktop['segment']);
		$this->assertSame('/', $desktop['pages'][0]['path']);
		$this->assertCount(2, $this->daily, 'all sessions, the segment, and the stale segment removed');
		$this->assertArrayNotHasKey('stale', $this->daily);
	}//end testASegmentGetsItsOwnRecordAndAStaleOneIsRemoved()


	/**
	 * A roll-up portal's day is the sum of its members' "all sessions"
	 * records, computed after them; its own raw events (there should be
	 * none) are never read, and a member without a record is simply
	 * absent from the sum.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/portal-traffic-reporting/specs/portal-traffic-reporting/spec.md#requirement-a-roll-up-portal-must-sum-its-members-and-never-count-its-own
	 */
	public function testARollUpPortalSumsItsMembersAndNeverCountsItself(): void {
		$this->portals = [
			['slug' => 'rollup', 'status' => 'published', 'traffic' => ['enabled' => true, 'rollupOf' => ['open-tilburg', 'open-venray', 'quiet']]],
			['slug' => 'open-tilburg', 'status' => 'published', 'traffic' => ['enabled' => true]],
			['slug' => 'open-venray', 'status' => 'published', 'traffic' => ['enabled' => true]],
			['slug' => 'quiet', 'status' => 'published', 'traffic' => ['enabled' => true]],
		];
		$this->events = [
			$this->event('open-tilburg', '2026-09-04T10:00:00.000Z', '/'),
			$this->event('open-tilburg', '2026-09-04T10:00:30.000Z', '/a'),
			$this->event('open-venray', '2026-09-04T11:00:00.000Z', '/', visitor: 'h2'),
			// A stray raw event aimed at the roll-up portal itself: ignored.
			$this->event('rollup', '2026-09-04T12:00:00.000Z', '/never', visitor: 'h3'),
		];

		$service = $this->service();
		$result = $service->run();
		$service->run();

		$this->assertSame(4, $result['portals']);
		$summed = $this->rollupsFor('rollup')['2026-09-04'];
		$this->assertSame(3, $summed['pageViews'], 'two from tilburg, one from venray, none of its own');
		$this->assertSame(2, $summed['sessions']);
		$this->assertSame(2, $summed['members'], 'the quiet member had no record');
		$this->assertSame(['open-tilburg', 'open-venray', 'quiet'], $summed['rollupOf']);
		$this->assertSame('/', $summed['pages'][0]['path']);
		$this->assertSame(2, $summed['pages'][0]['views'], 'the shared path is one row');
		$this->assertCount(3, $this->daily, 'tilburg, venray and the roll-up: one object each, on both runs');
		foreach ($this->daily as $record) {
			$this->assertNotSame('/never', $record['pages'][0]['path'] ?? '');
		}
	}//end testARollUpPortalSumsItsMembersAndNeverCountsItself()


	/**
	 * The back-fill (portal-page-traffic): a stored day written before the
	 * per-page counts, whose raw events are all still retained, is rebuilt
	 * once and gains them; the next run does not back-fill again.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/portal-page-traffic/specs/portal-page-traffic/spec.md#requirement-retained-raw-events-must-be-re-aggregated-into-the-new-page-fields
	 */
	public function testARetainedDayGainsThePerPageCountsOnce(): void {
		$this->daily['old'] = [
			'portal' => 'open-tilburg',
			'date' => '2026-08-20',
			'segment' => '',
			'pageViews' => 2,
			'events' => ['page_view' => 2],
			'pages' => [['path' => '/', 'views' => 2, 'entrances' => 2, 'exits' => 2, 'avgEngagementSeconds' => 0.0]],
		];
		$this->events = [
			$this->event('open-tilburg', '2026-08-20T10:00:00.000Z', '/', receivedAt: '2026-08-20T10:00:01.000Z'),
			$this->event('open-tilburg', '2026-08-20T11:00:00.000Z', '/', receivedAt: '2026-08-20T11:00:01.000Z', visitor: 'h2'),
		];
		$backfill = $this->backfillService();

		$first = $backfill->runOnce();
		$second = $backfill->runOnce();

		$this->assertSame(1, $first);
		$this->assertSame(0, $second);
		$this->assertSame('page-traffic-1', $this->config->values['portaliq/traffic_backfilled']);
		$page = $this->daily['old']['pages'][0];
		$this->assertSame('/', $page['path']);
		$this->assertSame(2, $page['sessions']);
		$this->assertSame(2, $page['visitors']);
		$this->assertSame(0, $page['engagedSessions']);
	}//end testARetainedDayGainsThePerPageCountsOnce()


	/**
	 * A day whose raw events were partly purged keeps its complete record:
	 * the back-fill never trades 100 page views for 40.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/portal-page-traffic/specs/portal-page-traffic/spec.md#requirement-retained-raw-events-must-be-re-aggregated-into-the-new-page-fields
	 */
	public function testAPartlyPurgedDayKeepsItsOldRecord(): void {
		$stored = [
			'portal' => 'open-tilburg',
			'date' => '2026-06-07',
			'segment' => '',
			'pageViews' => 100,
			'events' => ['page_view' => 100],
			'pages' => [['path' => '/', 'views' => 100, 'entrances' => 60, 'exits' => 60, 'avgEngagementSeconds' => 3.0]],
		];
		$this->daily['edge'] = $stored;
		for ($i = 0; $i < 40; $i++) {
			$this->events[] = $this->event('open-tilburg', sprintf('2026-06-07T10:%02d:00.000Z', $i), '/', receivedAt: '2026-06-07T12:00:00.000Z', visitor: 'h' . $i);
		}

		$result = $this->backfillService()->backfill();

		$this->assertSame($stored, $this->daily['edge']);
		$this->assertSame(0, $result['days']);
		$this->assertSame(2, $result['portals'], 'both ordinary portals are walked');
		$this->assertSame(1, $this->backfillService()->backfill(only: 'open-venray')['portals'], 'one portal on request');
	}//end testAPartlyPurgedDayKeepsItsOldRecord()

	/**
	 * Through the job: the stored daily record, not the method's return, names the terms that found nothing.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-traffic-reporting/spec.md#requirement-the-roll-up-counts-searches-that-found-nothing-req-pzr-001
	 */
	public function testTheDailyJobStoresZeroResultSearches(): void {
		$empty = ['name' => 'search', 'pagePath' => '/zoeken', 'searchTerm' => 'parkeren', 'params' => ['results' => 0], 'sequence' => 1];
		$found = ['name' => 'search', 'pagePath' => '/zoeken', 'searchTerm' => 'afval', 'params' => ['results' => 5], 'sequence' => 2];
		$unknown = ['name' => 'search', 'pagePath' => '/zoeken', 'searchTerm' => 'bouwen', 'sequence' => 3];
		$this->events = [
			$this->event('open-tilburg', '2026-09-04T10:00:00.000Z', '/'),
			$empty + $this->event('open-tilburg', '2026-09-04T10:00:05.000Z', '/zoeken'),
			$found + $this->event('open-tilburg', '2026-09-04T10:00:09.000Z', '/zoeken'),
			$unknown + $this->event('open-tilburg', '2026-09-04T10:00:12.000Z', '/zoeken'),
		];

		$this->service()->run();

		$stored = $this->rollupsFor('open-tilburg')['2026-09-04'];
		$this->assertSame([['term' => 'parkeren', 'count' => 1]], $stored['zeroResultSearches']);
		$this->assertSame(1, $stored['searchesWithoutCount']);
	}//end testTheDailyJobStoresZeroResultSearches()

	/**
	 * Which portals a run and a back-fill walk, pinned against a recorded
	 * answer: blank slugs are skipped, a roll-up portal is summed after its
	 * members, and a back-fill for one portal re-sums only the roll-ups
	 * that hold it.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/portal-traffic-reporting/specs/portal-traffic-reporting/spec.md#requirement-a-roll-up-portal-must-sum-its-members-and-never-count-its-own
	 */
	public function testTheWalkedPortalsMatchTheGolden(): void {
		$golden = __DIR__ . '/../../Fixtures/Golden/traffic-portal-walk.json';
		$actual = [];
		$asks   = [
			'run' => null,
			'backfill all' => null,
			'backfill tilburg' => 'open-tilburg',
			'backfill venray' => 'open-venray',
			'backfill rollup' => 'regio',
			'backfill unknown' => 'zzz',
		];
		foreach ($asks as $name => $only) {
			$this->setUp();
			$this->portals = [
				['slug' => '', 'status' => 'published', 'traffic' => ['enabled' => true]],
				['slug' => '  ', 'status' => 'published', 'traffic' => ['enabled' => true]],
				['status' => 'published'],
				['slug' => 'regio', 'status' => 'published', 'traffic' => ['enabled' => true, 'rollupOf' => ['open-tilburg', 'quiet']]],
				['slug' => ' open-tilburg ', 'status' => 'published', 'traffic' => ['enabled' => true, 'retentionDays' => 2]],
				['slug' => 'open-venray', 'status' => 'published', 'traffic' => ['enabled' => false, 'retentionDays' => 1]],
				['slug' => 'heel', 'status' => 'published', 'traffic' => ['enabled' => true, 'rollupOf' => ['open-venray']]],
				['slug' => 'open-venray', 'status' => 'published', 'traffic' => ['enabled' => true, 'retentionDays' => 1]],
			];
			$this->events = [
				$this->event(portal: 'open-tilburg', occurredAt: '2026-09-04T10:00:00.000Z', path: '/'),
				$this->event(portal: 'open-tilburg', occurredAt: '2026-09-03T10:00:00.000Z', path: '/a', receivedAt: '2026-09-03T10:00:01.000Z'),
				$this->event(portal: 'open-venray', occurredAt: '2026-09-04T11:00:00.000Z', path: '/', visitor: 'h2'),
			];
			if ($only === null && $name === 'run') {
				$result = $this->service()->run();
			} else {
				$result = $this->backfillService()->backfill(only: $only);
			}

			$days = [];
			foreach ($this->daily as $uuid => $record) {
				$days[] = $uuid . ' ' . $record['portal'] . ' ' . $record['date'] . ' ' . ($record['segment'] ?? '') . ' ' . ($record['pageViews'] ?? '-');
			}

			$actual[$name] = ['result' => $result, 'days' => $days, 'watermarks' => $this->config->values];
		}

		if (getenv('GOLDEN_RECORD') === '1') {
			file_put_contents($golden, json_encode($actual, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n");
		}

		$this->assertSame(expected: json_decode((string)file_get_contents($golden), true), actual: json_decode((string)json_encode($actual), true));
	}//end testTheWalkedPortalsMatchTheGolden()
}//end class
