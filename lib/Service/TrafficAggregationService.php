<?php

/**
 * Portaliq Traffic Aggregation Service.
 *
 * SPDX-License-Identifier: EUPL-1.2
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 *
 * @category  Service
 * @package   OCA\Portaliq
 * @author    Conduction <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 * @link      https://portaliq.conduction.nl
 *
 * @spec openspec/changes/archive/2026-11-04-portal-traffic-analytics/specs/portal-traffic-analytics/spec.md#requirement-daily-rollups-must-be-readable-through-the-ordinary-object-api
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service;

use DateTimeImmutable;
use DateTimeZone;
use OCA\Portaliq\Kernel\AppIdentity;
use OCA\Portaliq\Kernel\Contracts\TrafficAggregationServiceInterface;
use OCA\Portaliq\Service\Traffic\TrafficEventStore;
use OCA\Portaliq\Service\Traffic\TrafficRecordingStore;
use OCA\Portaliq\Service\Traffic\TrafficRollup;
use OCA\Portaliq\Service\Traffic\TrafficRollupSum;
use OCA\Portaliq\Service\Traffic\TrafficSegments;
use OCA\Portaliq\Service\Traffic\TrafficSessioniser;
use OCP\AppFramework\Utility\ITimeFactory;
use OCP\IAppConfig;
use Psr\Log\LoggerInterface;

/**
 * Recomputes each portal's daily rollups from its raw events, then purges
 * the raw events past their retention.
 *
 * WHICH DAYS. Today and yesterday (UTC) are always recomputed, because a
 * day is not closed until its last late beacon has arrived. On top of
 * that, every event received since the portal's previous run names its
 * own day, so a batch that was delayed for a week still lands in the
 * right rollup rather than being counted under the day it arrived.
 *
 * IDEMPOTENT BY CONSTRUCTION, NOT BY BOOKKEEPING. A day's record is
 * rebuilt from ALL of that day's raw events and saved over the existing
 * object (found by portal, date and segment, saved with its uuid).
 * Running twice therefore gives the same numbers, and nothing here adds
 * to a counter.
 *
 * A day with no raw events left is NOT rewritten: its events may have
 * been purged since the rollup was computed, and the rollup is exactly
 * what is meant to outlive them.
 *
 * SEGMENTS AND ROLL-UPS (portal-traffic-reporting). A portal-day is
 * computed once for all sessions and once per configured segment, each
 * its own record with `segment` set; a segment's record is deleted when
 * the segment is. A roll-up portal has no raw events: its day is the sum
 * of its members' "all sessions" records, computed AFTER every ordinary
 * portal so it reads the numbers this same run wrote.
 *
 * @spec openspec/changes/archive/2026-11-04-portal-traffic-analytics/specs/portal-traffic-analytics/spec.md#requirement-daily-rollups-must-be-readable-through-the-ordinary-object-api
 *
 * @SuppressWarnings(PHPMD.CouplingBetweenObjects) -- the job's service
 * meets the portals, the configuration, the store, the sessioniser, the
 * rollup, the segments and the roll-up sum, plus the platform's clock,
 * config and logger; that is the aggregation's whole cast, and a facade
 * would hide which step reads what.
 */
class TrafficAggregationService implements TrafficAggregationServiceInterface {
	use PublishedPortalWalk;

	/**
	 * The app config key prefix for each portal's watermark.
	 */
	public const WATERMARK_PREFIX = 'traffic_aggregated_';

	/**
	 * Days with events per portal, by watermark; lives for one run.
	 *
	 * @var array<string, array<string, array<string, true>>>
	 */
	private array $daysSinceMemo = [];

	/**
	 * Constructor.
	 *
	 * @param PortalResolver        $portals     Lists the published portals.
	 * @param TrafficConfigResolver $config      Resolves a portal's measurement configuration.
	 * @param TrafficEventStore     $store       Reads raw events, writes rollups, purges.
	 * @param TrafficSessioniser    $sessioniser Groups events into sessions.
	 * @param TrafficRollup         $rollup      Counts a day of sessions.
	 * @param IAppConfig            $appConfig   Holds the per-portal watermark.
	 * @param ITimeFactory          $time        The clock.
	 * @param LoggerInterface       $logger      The logger.
	 * @param TrafficSegments       $segments    Filters sessions into a segment.
	 * @param TrafficRollupSum      $rollupSum   Sums a roll-up portal's members.
	 * @param TrafficRecordingStore $recordings  Purges expired session recordings (portal-traffic-experiments).
	 *
	 * @return void
	 *
	 * @SuppressWarnings(PHPMD.ExcessiveParameterList) -- the three
	 * collaborators phases 4a and 4b add sit after the eight the earlier
	 * phases injected; a facade over them would hide which step reads what.
	 */
	public function __construct(
		private readonly PortalResolver $portals, // @phpstan-ignore property.onlyWritten
		private readonly TrafficConfigResolver $config, // @phpstan-ignore property.onlyWritten
		private readonly TrafficEventStore $store,
		private readonly TrafficSessioniser $sessioniser,
		private readonly TrafficRollup $rollup,
		private readonly IAppConfig $appConfig,
		private readonly ITimeFactory $time,
		private readonly LoggerInterface $logger,
		private readonly TrafficSegments $segments = new TrafficSegments(),
		private readonly TrafficRollupSum $rollupSum = new TrafficRollupSum(),
		private readonly ?TrafficRecordingStore $recordings = null,
	) {
	}

	/**
	 * Recompute every portal's open days, then purge expired raw events.
	 *
	 * @return array{portals: int, days: int, purged: int, recordingsPurged: int} What was done.
	 *
	 * @spec openspec/changes/archive/2026-11-04-portal-traffic-analytics/specs/portal-traffic-analytics/spec.md#requirement-daily-rollups-must-be-readable-through-the-ordinary-object-api
	 * @spec openspec/specs/portal-traffic-experiments/spec.md#requirement-session-recording-must-be-off-by-default-consented-and-bounded
	 */
	public function run(): array {
		$this->daysSinceMemo = [];
		$done = $this->aggregateAll(now: $this->now()) + $this->purgeExpired();
		$this->daysSinceMemo = [];

		$this->logger->info('Portaliq: traffic aggregation ran', $done);

		return $done;
	}

	/**
	 * Recompute every ordinary portal's open days, then every roll-up
	 * portal's from its members.
	 *
	 * @param DateTimeImmutable $now The clock.
	 *
	 * @return array{portals: int, days: int} How many portals and days were done.
	 */
	private function aggregateAll(DateTimeImmutable $now): array {
		$portalsDone = 0;
		$daysDone = 0;
		$written = [];
		[$own, $rollups] = $this->portalWalk();
		foreach ($own as [$slug, $config]) {
			$portalsDone++;
			$written[$slug] = $this->aggregatePortal(slug: $slug, config: $config, now: $now);
			$daysDone += count($written[$slug]);
		}

		foreach ($rollups as $slug => $members) {
			$portalsDone++;
			$daysDone += $this->aggregateRollup(slug: $slug, members: $members, written: $written, now: $now);
		}

		return ['portals' => $portalsDone, 'days' => $daysDone];
	}

	/**
	 * Purge the expired raw events and, on the same retention, the session
	 * recordings taken beside them.
	 *
	 * @return array{purged: int, recordingsPurged: int} How many were removed.
	 */
	private function purgeExpired(): array {
		$purged = $this->store->purgeExpired();
		// Session recordings expire on the same retention as the raw events
		// they were taken beside, and the same run removes them.
		$recordingsPurged = 0;
		if ($this->recordings !== null) {
			$recordingsPurged = $this->recordings->purgeExpired();
		}

		return ['purged' => $purged, 'recordingsPurged' => $recordingsPurged];
	}

	/**
	 * Recompute one portal's open days and move its watermark.
	 *
	 * @param string               $slug   Its slug.
	 * @param array<string, mixed> $config Its resolved configuration.
	 * @param DateTimeImmutable    $now    The clock.
	 *
	 * @return array<int, string> The days that were rewritten.
	 */
	private function aggregatePortal(string $slug, array $config, DateTimeImmutable $now): array {
		$watermarkKey = self::WATERMARK_PREFIX . $slug;
		$since = $this->appConfig->getValueString(AppIdentity::APP_ID, $watermarkKey, '');

		$days = $this->daysToRecompute(slug: $slug, since: $since, now: $now);
		$done = [];
		foreach ($days as $date) {
			if ($this->aggregateDay(slug: $slug, date: $date, config: $config, now: $now) === true) {
				$done[] = $date;
			}
		}

		$this->appConfig->setValueString(AppIdentity::APP_ID, $watermarkKey, $now->format('Y-m-d\TH:i:s\Z'));

		return $done;
	}

	/**
	 * Today, yesterday, and the day of every event received since the
	 * watermark, as UTC dates, oldest first.
	 *
	 * @param string            $slug  The portal slug.
	 * @param string            $since The watermark, ISO 8601, or ''.
	 * @param DateTimeImmutable $now   The clock.
	 *
	 * @return array<int, string> Dates, YYYY-MM-DD.
	 */
	private function daysToRecompute(string $slug, string $since, DateTimeImmutable $now): array {
		$days = [
			$now->modify('-1 day')->format('Y-m-d') => true,
			$now->format('Y-m-d') => true,
		];

		if ($since !== '') {
			foreach (array_keys($this->eventDaysSince(since: $since)[$slug] ?? []) as $day) {
				$days[$day] = true;
			}
		}

		$out = array_keys($days);
		sort($out);

		return $out;
	}

	/**
	 * The days with events received since a watermark, per portal.
	 *
	 * Read once per distinct watermark in a run and kept as day sets, not
	 * as events, so portals sharing a watermark do not each load the rows.
	 *
	 * @param string $since The watermark, ISO 8601.
	 *
	 * @return array<string, array<string, true>> Portal slug to its days.
	 */
	private function eventDaysSince(string $since): array {
		if (isset($this->daysSinceMemo[$since]) === true) {
			return $this->daysSinceMemo[$since];
		}

		$byPortal = [];
		foreach ($this->store->receivedSince(since: $since) as $event) {
			$day = substr((string)($event['occurredAt'] ?? ''), 0, 10);
			if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $day) === 1) {
				$byPortal[(string)($event['portal'] ?? '')][$day] = true;
			}
		}

		$this->daysSinceMemo[$since] = $byPortal;

		return $byPortal;
	}

	/**
	 * Rebuild one portal-day from its raw events: the "all sessions"
	 * record and one per segment, each saved over its existing rollup, and
	 * the rollups of segments that no longer exist removed.
	 *
	 * @param string               $slug   The portal slug.
	 * @param string               $date   The UTC day.
	 * @param array<string, mixed> $config The portal's resolved configuration.
	 * @param DateTimeImmutable    $now    The clock.
	 *
	 * @return bool True when a rollup was written.
	 *
	 * @spec openspec/specs/portal-traffic-reporting/spec.md#requirement-a-segment-must-be-a-saved-filter-over-sessions
	 */
	private function aggregateDay(string $slug, string $date, array $config, DateTimeImmutable $now): bool {
		$records = $this->dayRecords(slug: $slug, date: $date, config: $config, now: $now);
		if ($records === null) {
			return false;
		}

		return $this->writeDay(slug: $slug, date: $date, records: $records);
	}

	/**
	 * A portal-day's records from its raw events, by segment id ('' for
	 * all sessions), or null when the day has no raw events left.
	 *
	 * @param string               $slug   The portal slug.
	 * @param string               $date   The UTC day.
	 * @param array<string, mixed> $config The portal's resolved configuration.
	 * @param DateTimeImmutable    $now    The clock.
	 *
	 * @return array<string, array<string, mixed>>|null The records.
	 *
	 * @spec openspec/specs/portal-page-traffic/spec.md#requirement-retained-raw-events-must-be-re-aggregated-into-the-new-page-fields
	 */
	public function dayRecords(string $slug, string $date, array $config, DateTimeImmutable $now): ?array {
		$events = $this->dayEvents(slug: $slug, date: $date);
		if ($events === []) {
			return null;
		}

		$sessions = $this->sessioniser->sessions(events: $events, timeoutMinutes: (int)$config['sessionTimeoutMinutes']);
		$build = new DayRollup(
			portal: $slug,
			date: $date,
			aggregatedAt: $now->format('Y-m-d\TH:i:s\Z'),
			options: self::rollupOptions(config: $config)
		);

		return $this->segmentRecords(build: $build, wanted: $this->sessionsBySegment(config: $config, sessions: $sessions));
	}

	/**
	 * A portal's raw events of one UTC day.
	 *
	 * @param string $slug The portal slug.
	 * @param string $date The UTC day.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function dayEvents(string $slug, string $date): array {
		$from = $date . 'T00:00:00.000Z';
		$to = (new DateTimeImmutable($date . ' 00:00:00', new DateTimeZone('UTC')))->modify('+1 day')->format('Y-m-d\TH:i:s.v\Z');

		return $this->store->eventsBetween(portal: $slug, from: $from, to: $to);
	}

	/**
	 * The rollup options a portal's configuration asks for.
	 *
	 * @param array<string, mixed> $config The portal's resolved configuration.
	 *
	 * @return array<string, mixed>
	 */
	private static function rollupOptions(array $config): array {
		return [
			'persistClientId' => (($config['sensitive']['persistClientId'] ?? false) === true),
			'accountLinking' => (($config['sensitive']['accountLinking'] ?? false) === true),
			'goals' => ($config['goals'] ?? []),
			'funnels' => ($config['funnels'] ?? []),
			'customDimensions' => ($config['customDimensions'] ?? []),
			'experiments' => ($config['experiments'] ?? []),
			'heatmaps' => (($config['sensitive']['heatmaps'] ?? false) === true),
		];
	}

	/**
	 * The day's sessions for all sessions ('') and for each segment.
	 *
	 * @param array<string, mixed>             $config   The portal's resolved configuration.
	 * @param array<int, array<string, mixed>> $sessions The day's sessions.
	 *
	 * @return array<string, array<int, array<string, mixed>>> By segment id.
	 */
	private function sessionsBySegment(array $config, array $sessions): array {
		$wanted = ['' => $sessions];
		foreach ((array)($config['segments'] ?? []) as $segment) {
			$wanted[(string)$segment['id']] = $this->segments->filter(segment: $segment, sessions: $sessions, goals: (array)($config['goals'] ?? []));
		}

		return $wanted;
	}

	/**
	 * One record per segment, each stamped with its segment id.
	 *
	 * @param DayRollup                                        $build  What every record is built with.
	 * @param array<string, array<int, array<string, mixed>>> $wanted The sessions by segment id.
	 *
	 * @return array<string, array<string, mixed>> The records by segment id.
	 */
	private function segmentRecords(DayRollup $build, array $wanted): array {
		$records = [];
		foreach ($wanted as $segmentId => $segmentSessions) {
			$record = $this->rollup->build(
				portal: $build->portal,
				date: $build->date,
				sessions: $segmentSessions,
				aggregatedAt: $build->aggregatedAt,
				options: $build->options
			);
			$record['segment'] = (string)$segmentId;
			$records[(string)$segmentId] = $record;
		}

		return $records;
	}

	/**
	 * Save a portal-day's records over its existing rollups and remove
	 * the rollups of segments that no longer exist.
	 *
	 * @param string                              $slug    The portal slug.
	 * @param string                              $date    The UTC day.
	 * @param array<string, array<string, mixed>> $records The records by segment id.
	 *
	 * @return bool True when a rollup was written.
	 *
	 * @spec openspec/specs/portal-page-traffic/spec.md#requirement-retained-raw-events-must-be-re-aggregated-into-the-new-page-fields
	 */
	public function writeDay(string $slug, string $date, array $records): bool {
		$existing = $this->existingBySegment(slug: $slug, date: $date);
		$written = false;
		foreach ($records as $segmentId => $record) {
			$written = $this->store->saveDaily(rollup: $record, uuid: ($existing[(string)$segmentId] ?? null)) || $written;
		}

		foreach ($existing as $segmentId => $uuid) {
			if (isset($records[$segmentId]) === false) {
				$this->store->deleteDaily(uuid: $uuid);
			}
		}

		return $written;
	}

	/**
	 * Recompute a roll-up portal's days from its members' records.
	 *
	 * The days are today, yesterday and every day a member rewrote in
	 * this run, so a late batch that moved a member's old day moves the
	 * roll-up's too.
	 *
	 * @param string                            $slug    The roll-up portal's slug.
	 * @param string[]                          $members Its member slugs.
	 * @param array<string, array<int, string>> $written The days each ordinary portal rewrote in this run.
	 * @param DateTimeImmutable                 $now     The clock.
	 *
	 * @return int How many days were written.
	 *
	 * @spec openspec/specs/portal-traffic-reporting/spec.md#requirement-a-roll-up-portal-must-sum-its-members-and-never-count-its-own
	 * @spec openspec/specs/portal-page-traffic/spec.md#requirement-retained-raw-events-must-be-re-aggregated-into-the-new-page-fields
	 */
	public function aggregateRollup(string $slug, array $members, array $written, DateTimeImmutable $now): int {
		$run = new RollupRun(slug: $slug, members: $members, now: $now);
		$done = 0;
		foreach ($this->rollupDays(run: $run, written: $written) as $date) {
			$done += $this->rollupDay(run: $run, date: (string)$date);
		}

		return $done;
	}

	/**
	 * Today, yesterday and every day a member rewrote in this run.
	 *
	 * @param RollupRun                         $run     The roll-up.
	 * @param array<string, array<int, string>> $written The days each ordinary portal rewrote in this run.
	 *
	 * @return array<int, string|int> The days.
	 */
	private function rollupDays(RollupRun $run, array $written): array {
		$days = [
			$run->now->modify('-1 day')->format('Y-m-d') => true,
			$run->now->format('Y-m-d') => true,
		];
		foreach ($run->members as $member) {
			foreach (($written[$member] ?? []) as $date) {
				$days[$date] = true;
			}
		}

		return array_keys($days);
	}

	/**
	 * Sum one day of the members' records into the roll-up's record.
	 *
	 * @param RollupRun $run  The roll-up.
	 * @param string    $date The UTC day.
	 *
	 * @return int 1 when the record was written, else 0.
	 */
	private function rollupDay(RollupRun $run, string $date): int {
		$records = $this->memberRecords(run: $run, date: $date);
		if ($records === []) {
			return 0;
		}

		$summed = $this->rollupSum->sum(
			portal: $run->slug,
			date: $date,
			members: $run->members,
			records: $records,
			aggregatedAt: $run->now->format('Y-m-d\TH:i:s\Z')
		);
		$existing = $this->existingBySegment(slug: $run->slug, date: $date);

		return (int)$this->store->saveDaily(rollup: $summed, uuid: ($existing[''] ?? null));
	}

	/**
	 * The members' own records of one day.
	 *
	 * @param RollupRun $run  The roll-up.
	 * @param string    $date The UTC day.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function memberRecords(RollupRun $run, string $date): array {
		$records = [];
		foreach ($run->members as $member) {
			$record = $this->store->findDaily(portal: $member, date: $date);
			if ($record !== null) {
				$records[] = $record;
			}
		}

		return $records;
	}

	/**
	 * The uuids of a portal-day's existing rollups, by segment id.
	 *
	 * @param string $slug The portal slug.
	 * @param string $date The UTC day.
	 *
	 * @return array<string, string> Segment id ('' for all) => uuid.
	 */
	private function existingBySegment(string $slug, string $date): array {
		$out = [];
		foreach ($this->store->findDailyRows(portal: $slug, date: $date) as $row) {
			$uuid = trim((string)($row['@self']['uuid'] ?? $row['uuid'] ?? $row['@self']['id'] ?? $row['id'] ?? ''));
			$segment = trim((string)($row['segment'] ?? ''));
			if ($uuid === '' || isset($out[$segment]) === true) {
				continue;
			}

			$out[$segment] = $uuid;
		}

		return $out;
	}

	/**
	 * The clock, in UTC.
	 *
	 * @return DateTimeImmutable Now.
	 */
	private function now(): DateTimeImmutable {
		return DateTimeImmutable::createFromMutable($this->time->getDateTime())->setTimezone(new DateTimeZone('UTC'));
	}
}
