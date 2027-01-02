<?php

/**
 * Portaliq Traffic Rollup.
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

namespace OCA\Portaliq\Service\Traffic;

/**
 * One portal-day of sessions, counted the way the contract's section 3
 * lists it.
 *
 * Pure, like the sessioniser: sessions in, one `portalTrafficDaily` record
 * out, and the SAME sessions always give the SAME record. That property
 * is what makes recomputing a day idempotent, and the aggregation job
 * leans on it rather than on any bookkeeping of its own.
 *
 * Engagement follows the GA4 definition so the numbers mean what a
 * communications officer already expects: a session is engaged when it
 * lasted ten seconds or more, viewed more than one page, or scrolled.
 *
 * @spec openspec/changes/archive/2026-11-04-portal-traffic-analytics/specs/portal-traffic-analytics/spec.md#requirement-daily-rollups-must-be-readable-through-the-ordinary-object-api
 */
class TrafficRollup {

	/**
	 * Seconds a session must last to count as engaged (GA4: 10).
	 */
	private const ENGAGED_SECONDS = 10;

	/**
	 * Constructor.
	 *
	 * @param TrafficJourneyStats    $journeys   Counts pages and transitions.
	 * @param TrafficDimensionCounts $dimensions Counts referrers, devices, searches and the like.
	 * @param TrafficGoals           $goals      Evaluates the portal's goals.
	 * @param TrafficFunnels         $funnels    Walks the portal's funnels.
	 * @param TrafficFormStats       $forms      Counts what happened to each form.
	 * @param TrafficErrorStats      $errors      Counts the script errors.
	 * @param TrafficExperiments     $experiments Evaluates the page experiments.
	 * @param TrafficHeatmapStats    $heatmaps    Buckets the clicks and scroll depths.
	 *
	 * @return void
	 */
	public function __construct(
		private readonly TrafficJourneyStats $journeys = new TrafficJourneyStats(),
		private readonly TrafficDimensionCounts $dimensions = new TrafficDimensionCounts(),
		private readonly TrafficGoals $goals = new TrafficGoals(),
		private readonly TrafficFunnels $funnels = new TrafficFunnels(),
		private readonly TrafficFormStats $forms = new TrafficFormStats(),
		private readonly TrafficErrorStats $errors = new TrafficErrorStats(),
		private readonly TrafficExperiments $experiments = new TrafficExperiments(),
		private readonly TrafficHeatmapStats $heatmaps = new TrafficHeatmapStats(),
	) {
	}

	/**
	 * Build the day's record.
	 *
	 * @param string                                    $portal       The portal slug.
	 * @param string                                    $date         The UTC day, YYYY-MM-DD.
	 * @param array<int, array<string, mixed>>          $sessions     The day's sessions, each `{visitor, explicit, events}`.
	 * @param string                                    $aggregatedAt When this record was computed, ISO 8601.
	 * @param array<string, mixed>                      $options      `persistClientId` and `accountLinking`, the portal's
	 *                                                                switches; `goals`, `funnels`, `customDimensions` and
	 *                                                                `experiments`, its resolved definitions; `heatmaps`,
	 *                                                                whether the heatmap switch is on.
	 *
	 * @return array<string, mixed> The `portalTrafficDaily` fields.
	 *
	 * @spec openspec/changes/archive/2026-11-04-portal-traffic-analytics/specs/portal-traffic-analytics/spec.md#requirement-daily-rollups-must-be-readable-through-the-ordinary-object-api
	 * @spec openspec/specs/portal-traffic-visitors-and-geo/spec.md#requirement-visitors-must-be-counted-honestly-in-each-mode
	 * @spec openspec/specs/portal-traffic-outcomes/spec.md#requirement-goals-must-be-evaluated-from-the-portals-own-definitions
	 * @spec openspec/specs/portal-traffic-reporting/spec.md#requirement-script-errors-must-be-reported-without-the-stack-or-the-query-string
	 * @spec openspec/specs/portal-traffic-experiments/spec.md#requirement-a-page-experiment-must-be-evaluated-per-session-against-its-goal
	 * @spec openspec/specs/portal-page-traffic/spec.md#requirement-each-daily-page-row-must-carry-its-sessions-visitors-sources-and-outbound-links
	 * @spec openspec/specs/portal-traffic-reporting/spec.md#requirement-the-roll-up-counts-searches-that-found-nothing-req-pzr-001
	 */
	public function build(string $portal, string $date, array $sessions, string $aggregatedAt, array $options = []): array {
		$totals = $this->totals(sessions: $sessions);
		$day    = ['sessions' => $sessions, 'totals' => $totals, 'options' => $options];

		return [
			'portal' => $portal,
			'date' => $date,
			// All sessions. The aggregation overwrites this with the
			// segment's id when it builds a segment's record.
			'segment' => '',
		]
			+ $this->visits(day: $day)
			+ $this->sessionSources(sessions: $sessions)
			+ $this->eventSources(sessions: $sessions)
			+ $this->outcomes(day: $day)
			+ ['aggregatedAt' => $aggregatedAt, 'lastEventAt' => $totals['lastEventAt']];
	}

	/**
	 * The day's visits: views, sessions, visitors, engagement and the pages
	 * with their transitions.
	 *
	 * @param array{sessions: array<int, array<string, mixed>>, totals: array<string, mixed>, options: array<string, mixed>} $day The day.
	 *
	 * @return array<string, mixed> The visit fields, in record order.
	 *
	 * @spec openspec/specs/portal-traffic-visitors-and-geo/spec.md#requirement-visitors-must-be-counted-honestly-in-each-mode
	 */
	private function visits(array $day): array {
		$totals        = $day['totals'];
		$sessions      = count($day['sessions']);
		$pages         = $this->journeys->pages(sessions: $day['sessions'], engaged: $totals['engagedBy']);
		$visitorCounts = $this->visitorCounts(totals: $totals, options: $day['options']);

		return [
			'pageViews' => $totals['pageViews'],
			'sessions' => $sessions,
			'visitors' => $totals['visitors'],
			'newVisitors' => $visitorCounts['new'],
			'returningVisitors' => $visitorCounts['returning'],
			'accounts' => $visitorCounts['accounts'],
			'engagedSessions' => $totals['engaged'],
			'avgEngagementSeconds' => $this->mean(sum: $totals['seconds'], count: $sessions),
			'bounceRate' => $this->bounceRate(engaged: $totals['engaged'], sessions: $sessions),
			'events' => $totals['events'],
			'pages' => $pages['pages'],
			'transitions' => $pages['transitions'],
		];
	}

	/**
	 * Where the sessions came from and on what: referrers, campaigns,
	 * devices, browsers, systems, languages and regions, once per session.
	 *
	 * @param array<int, array<string, mixed>> $sessions The day's sessions.
	 *
	 * @return array<string, mixed> The source fields, in record order.
	 *
	 * @spec openspec/changes/archive/2026-11-04-portal-traffic-analytics/specs/portal-traffic-analytics/spec.md#requirement-daily-rollups-must-be-readable-through-the-ordinary-object-api
	 */
	private function sessionSources(array $sessions): array {
		return [
			'referrers' => $this->dimensions->perSession(
				sessions: $sessions,
				keys: ['referrerHost', 'channel'],
				names: ['host', 'channel'],
				countKey: 'count'
			),
			'campaigns' => $this->dimensions->perSession(
				sessions: $sessions,
				keys: ['campaign', 'source', 'medium'],
				names: ['campaign', 'source', 'medium'],
				countKey: 'sessions'
			),
			'devices' => $this->dimensions->perSessionMap(sessions: $sessions, key: 'deviceType'),
			'browsers' => $this->dimensions->perSessionMap(sessions: $sessions, key: 'browser'),
			'os' => $this->dimensions->perSessionMap(sessions: $sessions, key: 'os'),
			'languages' => $this->dimensions->perSessionMap(sessions: $sessions, key: 'language'),
			'regions' => $this->dimensions->perSessionMap(sessions: $sessions, key: 'region'),
		];
	}

	/**
	 * What the sessions did, counted per event: searches, the searches that
	 * found nothing, downloads and outbound links.
	 *
	 * @param array<int, array<string, mixed>> $sessions The day's sessions.
	 *
	 * @return array<string, mixed> The event fields, in record order.
	 *
	 * @spec openspec/specs/portal-traffic-reporting/spec.md#requirement-the-roll-up-counts-searches-that-found-nothing-req-pzr-001
	 */
	private function eventSources(array $sessions): array {
		$zeroResults = $this->dimensions->zeroResults(sessions: $sessions);

		return [
			'searches' => $this->dimensions->perEvent(sessions: $sessions, name: 'search', keys: ['searchTerm', 'params.search_term'], label: 'term'),
			// What the public searched for and did not find
			// (portal-traffic-zero-result-searches).
			'zeroResultSearches' => $zeroResults['rows'],
			'searchesWithoutCount' => $zeroResults['withoutCount'],
			'downloads' => $this->dimensions->perEvent(
				sessions: $sessions,
				name: 'file_download',
				keys: ['fileName', 'linkUrl', 'params.file_name'],
				label: 'file'
			),
			'outbound' => $this->dimensions->perEvent(sessions: $sessions, name: 'outbound_click', keys: ['linkUrl', 'params.link_url'], label: 'url'),
		];
	}

	/**
	 * The day's outcomes against the portal's definitions: goals, funnels,
	 * forms, not-found pages, script errors, experiments, heatmaps and
	 * custom dimensions, and the mail opens and clicks.
	 *
	 * @param array{sessions: array<int, array<string, mixed>>, totals: array<string, mixed>, options: array<string, mixed>} $day The day.
	 *
	 * @return array<string, mixed> The outcome fields, in record order.
	 *
	 * @spec openspec/specs/portal-traffic-outcomes/spec.md#requirement-goals-must-be-evaluated-from-the-portals-own-definitions
	 * @spec openspec/specs/portal-traffic-experiments/spec.md#requirement-a-page-experiment-must-be-evaluated-per-session-against-its-goal
	 */
	private function outcomes(array $day): array {
		$goalDefinitions = $this->definitions(options: $day['options'], key: 'goals');

		return array_merge(
			$this->goalOutcomes(day: $day, goalDefinitions: $goalDefinitions),
			$this->pageOutcomes(day: $day),
			$this->experimentOutcomes(day: $day, goalDefinitions: $goalDefinitions),
			$this->carriedOutcomes(day: $day)
		);
	}

	/**
	 * The goal, conversion, funnel and form rows of a day.
	 *
	 * @param array<string, mixed> $day             The day's sessions, options and totals.
	 * @param array<int, mixed>    $goalDefinitions The portal's goals.
	 *
	 * @return array<string, mixed> The outcome fields.
	 *
	 * @spec openspec/specs/portal-traffic-outcomes/spec.md#requirement-goals-must-be-evaluated-from-the-portals-own-definitions
	 */
	private function goalOutcomes(array $day, array $goalDefinitions): array {
		$sessions = $day['sessions'];

		return [
			'goals' => $this->goals->rows(goals: $goalDefinitions, sessions: $sessions),
			'conversionRate' => $this->goals->conversionRate(goals: $goalDefinitions, sessions: $sessions),
			'funnels' => $this->funnels->rows(funnels: $this->definitions(options: $day['options'], key: 'funnels'), sessions: $sessions),
			'forms' => $this->forms->rows(sessions: $sessions),
		];
	}

	/**
	 * The not-found paths and the errors of a day.
	 *
	 * @param array<string, mixed> $day The day's sessions, options and totals.
	 *
	 * @return array<string, mixed> The outcome fields.
	 *
	 * @spec openspec/specs/portal-traffic-outcomes/spec.md#requirement-goals-must-be-evaluated-from-the-portals-own-definitions
	 */
	private function pageOutcomes(array $day): array {
		$sessions = $day['sessions'];

		return [
			'notFound' => $this->dimensions->perEvent(
				sessions: $sessions,
				name: 'page_not_found',
				keys: ['params.path', 'pagePath', 'pageLocation'],
				label: 'path',
				countKey: 'hits'
			),
			'errors' => $this->errors->rows(sessions: $sessions),
		];
	}

	/**
	 * Page experiments (portal-traffic-experiments): per variant the sessions
	 * and the conversions on the experiment's goal, and a winner only when the
	 * numbers earn one.
	 *
	 * @param array<string, mixed> $day             The day's sessions, options and totals.
	 * @param array<int, mixed>    $goalDefinitions The portal's goals.
	 *
	 * @return array<string, mixed> The outcome fields.
	 *
	 * @spec openspec/specs/portal-traffic-experiments/spec.md#requirement-a-page-experiment-must-be-evaluated-per-session-against-its-goal
	 */
	private function experimentOutcomes(array $day, array $goalDefinitions): array {
		return [
			'experiments' => $this->experiments->rows(
				experiments: $this->definitions(options: $day['options'], key: 'experiments'),
				sessions: $day['sessions'],
				goals: $goalDefinitions
			),
		];
	}

	/**
	 * The heatmaps, the custom dimensions and the email counts of a day.
	 *
	 * Heatmaps only while the switch is on: an event that arrived under a
	 * switch since turned off is not drawn. Custom dimensions are null, not {},
	 * when nothing was carried: the object store refuses an empty object for a
	 * typed property and clears it on null.
	 *
	 * @param array<string, mixed> $day The day's sessions, options and totals.
	 *
	 * @return array<string, mixed> The outcome fields.
	 *
	 * @spec openspec/specs/portal-traffic-outcomes/spec.md#requirement-goals-must-be-evaluated-from-the-portals-own-definitions
	 */
	private function carriedOutcomes(array $day): array {
		return [
			'heatmaps' => $this->heatmapRows(sessions: $day['sessions'], options: $day['options']),
			'customDimensions' => $this->customDimensions(sessions: $day['sessions'], options: $day['options']),
			'emails' => [
				'opens' => (int)($day['totals']['events']['email_open'] ?? 0),
				'clicks' => (int)($day['totals']['events']['email_click'] ?? 0),
			],
		];
	}

	/**
	 * The new, returning and linked-account counts the portal's mode allows.
	 *
	 * NULL, NOT ZERO, in cookieless mode (Ruben, decision 2). A hash
	 * that does not survive the day cannot say whether it was here
	 * yesterday, and a zero would read as "nobody came back". The same
	 * for accounts on a portal that does not link them.
	 *
	 * @param array<string, mixed> $totals  The session totals.
	 * @param array<string, mixed> $options The options.
	 *
	 * @return array{new: int|null, returning: int|null, accounts: int|null}
	 */
	private function visitorCounts(array $totals, array $options): array {
		$counts = ['new' => null, 'returning' => null, 'accounts' => null];
		if (($options['persistClientId'] ?? false) === true) {
			$counts['new']       = $totals['newVisitors'];
			$counts['returning'] = $totals['returningVisitors'];
		}

		if (($options['accountLinking'] ?? false) === true) {
			$counts['accounts'] = $totals['accounts'];
		}

		return $counts;
	}

	/**
	 * The custom dimension counts, or null when no declared dimension
	 * carried a value.
	 *
	 * @param array<int, array<string, mixed>> $sessions The sessions.
	 * @param array<string, mixed>             $options  The options.
	 *
	 * @return array<string, array<string, int>>|null The counts.
	 */
	private function customDimensions(array $sessions, array $options): ?array {
		$counts = $this->dimensions->custom(
			sessions: $sessions,
			definitions: $this->definitions(options: $options, key: 'customDimensions')
		);
		if ($counts === []) {
			return null;
		}

		return $counts;
	}

	/**
	 * The heatmap rows, or [] when the portal's switch is off.
	 *
	 * @param array<int, array<string, mixed>> $sessions The sessions.
	 * @param array<string, mixed>             $options  The options.
	 *
	 * @return array<int, array<string, mixed>> The rows.
	 */
	private function heatmapRows(array $sessions, array $options): array {
		if (($options['heatmaps'] ?? false) !== true) {
			return [];
		}

		return $this->heatmaps->rows(sessions: $sessions);
	}

	/**
	 * A list of definitions from the options, or [] when none were given.
	 *
	 * @param array<string, mixed> $options The options.
	 * @param string               $key     `goals`, `funnels`, `customDimensions` or `experiments`.
	 *
	 * @return array<int, array<string, mixed>> The definitions.
	 */
	private function definitions(array $options, string $key): array {
		$value = $options[$key] ?? [];
		if (is_array($value) === false) {
			return [];
		}

		return array_values(array_filter($value, static fn ($row): bool => is_array($row)));
	}

	/**
	 * The session-level totals.
	 *
	 * @param array<int, array<string, mixed>> $sessions The sessions.
	 *
	 * @return array<string, mixed> pageViews, visitors, newVisitors, returningVisitors, accounts, engaged, engagedBy
	 *                              (per session key, whether it was engaged), seconds, events, lastEventAt.
	 */
	private function totals(array $sessions): array {
		$engagement = $this->engagement(sessions: $sessions);
		$events     = $this->eventTotals(sessions: $sessions);

		return ['pageViews' => $engagement['pageViews']] + $this->visitorTotals(sessions: $sessions) + [
			'accounts' => $events['accounts'],
			'engaged' => $engagement['engaged'],
			'engagedBy' => $engagement['engagedBy'],
			'seconds' => $engagement['seconds'],
			'events' => $events['events'],
			'lastEventAt' => $events['lastEventAt'],
		];
	}

	/**
	 * The distinct visitors, and how many said they were new or returning.
	 * A visitor that said new in any session counts as new.
	 *
	 * @param array<int|string, array<string, mixed>> $sessions The sessions.
	 *
	 * @return array{visitors: int, newVisitors: int, returningVisitors: int} The counts.
	 */
	private function visitorTotals(array $sessions): array {
		$visitors = [];
		$types = [];
		foreach ($sessions as $session) {
			$visitors[$session['visitor']] = true;
			$type = $this->visitorType(session: $session);
			if ($type !== '' && ($types[$session['visitor']] ?? '') !== 'new') {
				$types[$session['visitor']] = $type;
			}
		}

		return [
			'visitors' => count($visitors),
			'newVisitors' => count(array_filter($types, static fn (string $t): bool => $t === 'new')),
			'returningVisitors' => count(array_filter($types, static fn (string $t): bool => $t === 'returning')),
		];
	}

	/**
	 * The events per name (sorted by name), the distinct accounts and the last event.
	 *
	 * @param array<int|string, array<string, mixed>> $sessions The sessions.
	 *
	 * @return array{accounts: int, events: array<string, int>, lastEventAt: string} The totals.
	 */
	private function eventTotals(array $sessions): array {
		$events = [];
		$accounts = [];
		$last = '';
		foreach ($sessions as $session) {
			foreach ($session['events'] as $event) {
				$name = (string)($event['name'] ?? '');
				$events[$name] = ($events[$name] ?? 0) + 1;
				$last = max($last, (string)($event['occurredAt'] ?? ''));
				$userRef = trim((string)($event['userRef'] ?? ''));
				if ($userRef !== '') {
					$accounts[$userRef] = true;
				}
			}
		}

		ksort($events);

		return ['accounts' => count($accounts), 'events' => $events, 'lastEventAt' => $last];
	}

	/**
	 * The page views, seconds and engaged sessions. A session is engaged
	 * with more than one view, a scroll, or a stay of ENGAGED_SECONDS.
	 *
	 * @param array<int|string, array<string, mixed>> $sessions The sessions.
	 *
	 * @return array{pageViews: int, engaged: int, engagedBy: array<int|string, bool>, seconds: float} The totals.
	 */
	private function engagement(array $sessions): array {
		$out = ['pageViews' => 0, 'engaged' => 0, 'engagedBy' => [], 'seconds' => 0.0];
		foreach ($sessions as $key => $session) {
			$names = array_map(static fn ($event): string => (string)($event['name'] ?? ''), $session['events']);
			$views = count(array_keys($names, 'page_view', true));
			$duration = $this->duration(session: $session);
			$out['seconds'] += $duration;
			$out['pageViews'] += $views;
			$out['engagedBy'][$key] = ($views > 1 || in_array('scroll', $names, true) === true || $duration >= self::ENGAGED_SECONDS);
			$out['engaged'] += (int)$out['engagedBy'][$key];
		}

		return $out;
	}

	/**
	 * Whether a session's visitor said it was new or returning, or nothing.
	 *
	 * Only a visitor with a persisted client id can say: the client sends
	 * `visitorType` on `session_start` (or, from the phase 0 client,
	 * `first: true`) right after creating or finding the id. A cookieless
	 * visitor is a hash that does not survive the day, so it says nothing,
	 * and the rollup reports both counts as not available rather than
	 * calling every one of them new.
	 *
	 * @param array<string, mixed> $session The session.
	 *
	 * @return string `new`, `returning`, or '' when unknown.
	 */
	private function visitorType(array $session): string {
		if (str_starts_with((string)$session['visitor'], 'c:') === false) {
			return '';
		}

		foreach ($session['events'] as $event) {
			if (($event['name'] ?? '') !== 'session_start') {
				continue;
			}

			$type = (string)($event['params']['visitorType'] ?? '');
			if ($type === 'new' || (($event['params']['first'] ?? false) === true)) {
				return 'new';
			}

			if ($type === 'returning') {
				return 'returning';
			}
		}

		return '';
	}

	/**
	 * Seconds between a session's first and last event.
	 *
	 * @param array<string, mixed> $session The session.
	 *
	 * @return float The duration.
	 */
	private function duration(array $session): float {
		$events = $session['events'];
		if (count($events) < 2) {
			return 0.0;
		}

		$first = (float)($events[0]['_at'] ?? 0);
		$last = (float)($events[count($events) - 1]['_at'] ?? 0);

		return max(0.0, $last - $first);
	}

	/**
	 * A mean rounded to one decimal, 0 for an empty set.
	 *
	 * @param float $sum   The sum.
	 * @param int   $count The count.
	 *
	 * @return float The mean.
	 */
	private function mean(float $sum, int $count): float {
		if ($count <= 0) {
			return 0.0;
		}

		return round($sum / (float)$count, 1);
	}

	/**
	 * The share of sessions that were not engaged, 0 with no sessions.
	 *
	 * @param int $engaged  Engaged sessions.
	 * @param int $sessions All sessions.
	 *
	 * @return float Between 0 and 1, three decimals.
	 */
	private function bounceRate(int $engaged, int $sessions): float {
		if ($sessions <= 0) {
			return 0.0;
		}

		return round(($sessions - $engaged) / $sessions, 3);
	}
}
