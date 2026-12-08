<?php

/**
 * Unit tests for TrafficRollup.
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

namespace OCA\Portaliq\Tests\Unit\Service\Traffic;

use OCA\Portaliq\Service\Traffic\TrafficExperimentDefinitions;
use OCA\Portaliq\Service\Traffic\TrafficOutcomeDefinitions;
use OCA\Portaliq\Service\Traffic\TrafficRollup;
use OCA\Portaliq\Service\Traffic\TrafficSessioniser;
use PHPUnit\Framework\TestCase;

/**
 * The day's numbers, computed from sessions.
 */
class TrafficRollupTest extends TestCase {

	/**
	 * One event.
	 *
	 * @param string               $at      occurredAt.
	 * @param string               $path    pagePath.
	 * @param string               $visitor visitorHash.
	 * @param string               $name    The event name.
	 * @param array<string, mixed> $extra   More fields.
	 *
	 * @return array<string, mixed> The event.
	 */
	private function event(string $at, string $path, string $visitor = 'h1', string $name = 'page_view', array $extra = []): array {
		return $extra + [
			'name' => $name,
			'occurredAt' => $at,
			'sequence' => 0,
			'pagePath' => $path,
			'pageLocation' => 'https://open-tilburg.nl' . $path,
			'visitorHash' => $visitor,
		];
	}//end event()


	/**
	 * Roll a list of events up as one day.
	 *
	 * @param array<int, array<string, mixed>> $events  The events.
	 * @param array<string, bool>              $options The portal's switches.
	 *
	 * @return array<string, mixed> The record.
	 */
	private function rollup(array $events, array $options = []): array {
		$sessions = (new TrafficSessioniser())->sessions(events: $events, timeoutMinutes: 30);

		return (new TrafficRollup())->build(
			portal: 'open-tilburg',
			date: '2026-09-04',
			sessions: $sessions,
			aggregatedAt: '2026-09-05T00:15:00Z',
			options: $options
		);
	}//end rollup()


	/**
	 * The journey `/` then `/begrippen`: one session, two views, the
	 * entrance, the exit and the transition between them are derivable.
	 *
	 * @return void
	 */
	public function testTwoPagesInOrderGiveAnEntranceAnExitAndATransition(): void {
		$record = $this->rollup(events: [
			$this->event(at: '2026-09-04T10:00:00.000Z', path: '/'),
			$this->event(at: '2026-09-04T10:00:30.000Z', path: '/begrippen'),
		]);

		$this->assertSame('open-tilburg', $record['portal']);
		$this->assertSame('2026-09-04', $record['date']);
		$this->assertSame(2, $record['pageViews']);
		$this->assertSame(1, $record['sessions']);
		$this->assertSame(1, $record['visitors']);
		$this->assertNull($record['newVisitors'], 'a cookieless visitor cannot say whether it is new');
		$this->assertNull($record['returningVisitors'], 'not available, never zero');
		$this->assertNull($record['accounts'], 'no account linking, no count');
		$this->assertSame(1, $record['engagedSessions'], 'two pages is engaged');
		$this->assertSame(30.0, $record['avgEngagementSeconds']);
		$this->assertSame(0.0, $record['bounceRate']);
		$this->assertSame(['page_view' => 2], $record['events']);

		$pages = [];
		foreach ($record['pages'] as $page) {
			$pages[$page['path']] = $page;
		}

		$this->assertSame(1, $pages['/']['entrances']);
		$this->assertSame(0, $pages['/']['exits']);
		$this->assertSame(30.0, $pages['/']['avgEngagementSeconds'], 'time on / is until the next page view');
		$this->assertSame(0, $pages['/begrippen']['entrances']);
		$this->assertSame(1, $pages['/begrippen']['exits']);
		$this->assertSame([['from' => '/', 'to' => '/begrippen', 'count' => 1]], $record['transitions']);
		$this->assertSame('2026-09-04T10:00:30.000Z', $record['lastEventAt']);
		$this->assertSame('2026-09-05T00:15:00Z', $record['aggregatedAt']);
	}//end testTwoPagesInOrderGiveAnEntranceAnExitAndATransition()


	/**
	 * A single page view with nothing after it is a bounce, and its page has
	 * no measurable time.
	 *
	 * @return void
	 */
	public function testASinglePageViewIsABounce(): void {
		$record = $this->rollup(events: [$this->event(at: '2026-09-04T10:00:00.000Z', path: '/')]);

		$this->assertSame(1, $record['sessions']);
		$this->assertSame(0, $record['engagedSessions']);
		$this->assertSame(1.0, $record['bounceRate']);
		$this->assertSame(0.0, $record['pages'][0]['avgEngagementSeconds']);
	}//end testASinglePageViewIsABounce()


	/**
	 * A scroll on a single page, or ten seconds on it, is engagement.
	 *
	 * @return void
	 */
	public function testAScrollOrTenSecondsMakesASessionEngaged(): void {
		$scrolled = $this->rollup(events: [
			$this->event(at: '2026-09-04T10:00:00.000Z', path: '/', visitor: 'h1'),
			$this->event(at: '2026-09-04T10:00:02.000Z', path: '/', visitor: 'h1', name: 'scroll'),
		]);
		$this->assertSame(1, $scrolled['engagedSessions']);

		$lingered = $this->rollup(events: [
			$this->event(at: '2026-09-04T10:00:00.000Z', path: '/', visitor: 'h2'),
			$this->event(at: '2026-09-04T10:00:10.000Z', path: '/', visitor: 'h2', name: 'form_submit'),
		]);
		$this->assertSame(1, $lingered['engagedSessions']);

		$quick = $this->rollup(events: [
			$this->event(at: '2026-09-04T10:00:00.000Z', path: '/', visitor: 'h3'),
			$this->event(at: '2026-09-04T10:00:03.000Z', path: '/', visitor: 'h3', name: 'form_submit'),
		]);
		$this->assertSame(0, $quick['engagedSessions']);
	}//end testAScrollOrTenSecondsMakesASessionEngaged()


	/**
	 * Referrers, devices and campaigns are counted per SESSION from its
	 * first event; searches, downloads and outbound clicks per EVENT.
	 *
	 * @return void
	 */
	public function testDimensionsAreCountedPerSessionAndPerEvent(): void {
		$record = $this->rollup(events: [
			$this->event(at: '2026-09-04T10:00:00.000Z', path: '/', visitor: 'h1', name: 'page_view', extra: [
				'referrerHost' => 'www.google.nl', 'channel' => 'organic search', 'deviceType' => 'mobile',
				'browser' => 'Safari', 'os' => 'iOS', 'language' => 'nl', 'region' => 'NL',
				'campaign' => 'woo', 'source' => 'nieuwsbrief', 'medium' => 'email',
			]),
			$this->event(at: '2026-09-04T10:00:05.000Z', path: '/zoeken', visitor: 'h1', name: 'search', extra: ['searchTerm' => 'parkeren']),
			$this->event(at: '2026-09-04T10:00:09.000Z', path: '/zoeken', visitor: 'h1', name: 'search', extra: ['params' => ['search_term' => 'parkeren']]),
			$this->event(at: '2026-09-04T10:00:12.000Z', path: '/docs', visitor: 'h1', name: 'file_download', extra: ['fileName' => 'besluit.pdf']),
			$this->event(at: '2026-09-04T10:00:15.000Z', path: '/docs', visitor: 'h1', name: 'outbound_click', extra: ['linkUrl' => 'https://rijksoverheid.nl/']),
			$this->event(at: '2026-09-04T11:00:00.000Z', path: '/', visitor: 'h2', name: 'page_view', extra: ['deviceType' => 'desktop', 'referrerHost' => '', 'channel' => 'direct']),
		]);

		$this->assertSame(2, $record['sessions']);
		$this->assertSame(['desktop' => 1, 'mobile' => 1], $record['devices'], 'maps are sorted by key');
		$this->assertSame(['Safari' => 1], $record['browsers']);
		$this->assertSame(['iOS' => 1], $record['os']);
		$this->assertSame(['nl' => 1], $record['languages']);
		$this->assertSame(['NL' => 1], $record['regions']);
		$this->assertSame(
			[['host' => 'www.google.nl', 'channel' => 'organic search', 'count' => 1], ['host' => '', 'channel' => 'direct', 'count' => 1]],
			$record['referrers']
		);
		$this->assertSame([['campaign' => 'woo', 'source' => 'nieuwsbrief', 'medium' => 'email', 'sessions' => 1]], $record['campaigns']);
		$this->assertSame([['term' => 'parkeren', 'count' => 2]], $record['searches'], 'the field and the params spelling count together');
		$this->assertSame([['file' => 'besluit.pdf', 'count' => 1]], $record['downloads']);
		$this->assertSame([['url' => 'https://rijksoverheid.nl/', 'count' => 1]], $record['outbound']);
		$this->assertSame(['file_download' => 1, 'outbound_click' => 1, 'page_view' => 2, 'search' => 2], $record['events']);
	}//end testDimensionsAreCountedPerSessionAndPerEvent()


	/**
	 * Mail events from pipelinq land under `emails`, and a persisted-id
	 * visitor is new or returning only by what its client said.
	 *
	 * @return void
	 */
	public function testMailEventsAndReturningVisitors(): void {
		$returning = $this->event(at: '2026-09-04T10:00:00.000Z', path: '/', visitor: 'h1', name: 'session_start', extra: ['clientId' => 'cid-1', 'params' => ['visitorType' => 'returning']]);
		$firstTimer = $this->event(at: '2026-09-04T10:00:00.000Z', path: '/', visitor: 'h2', name: 'session_start', extra: ['clientId' => 'cid-2', 'params' => ['first' => true]]);
		$silent = $this->event(at: '2026-09-04T10:00:00.000Z', path: '/', visitor: 'h3', name: 'session_start', extra: ['clientId' => 'cid-3']);

		$record = $this->rollup(
			[
				$returning,
				$firstTimer,
				$silent,
				$this->event(at: '2026-09-04T09:00:00.000Z', path: '/', visitor: 'contact-a', name: 'email_open', extra: ['pageLocation' => 'mailto:blast/1']),
				$this->event(at: '2026-09-04T09:01:00.000Z', path: '/', visitor: 'contact-a', name: 'email_click', extra: ['pageLocation' => 'https://open-tilburg.nl/woo']),
			],
			['persistClientId' => true]
		);

		$this->assertSame(['opens' => 1, 'clicks' => 1], $record['emails']);
		$this->assertSame(4, $record['visitors']);
		$this->assertSame(1, $record['newVisitors'], 'cid-2 said first (the phase 0 hint)');
		$this->assertSame(1, $record['returningVisitors'], 'cid-1 said returning; cid-3 said nothing and the contact hash cannot say');
		$this->assertSame(0, $record['pageViews']);
	}//end testMailEventsAndReturningVisitors()


	/**
	 * The same hints on a portal that does NOT persist ids are not
	 * counted: a stale client's claim is not the portal's decision, and
	 * both counts stay null.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/portal-traffic-visitors-and-geo/specs/portal-traffic-visitors-and-geo/spec.md#requirement-visitors-must-be-counted-honestly-in-each-mode
	 */
	public function testCookielessModeReportsNewAndReturningAsNotAvailable(): void {
		$record = $this->rollup(events: [
			$this->event(at: '2026-09-04T10:00:00.000Z', path: '/', visitor: 'h1', name: 'session_start', extra: ['clientId' => 'cid-1', 'params' => ['visitorType' => 'returning']]),
			$this->event(at: '2026-09-04T11:00:00.000Z', path: '/', visitor: 'h2'),
		]);

		$this->assertSame(2, $record['visitors']);
		$this->assertNull($record['newVisitors']);
		$this->assertNull($record['returningVisitors']);
	}//end testCookielessModeReportsNewAndReturningAsNotAvailable()


	/**
	 * Distinct account references are counted only when the portal links
	 * accounts; a visitor with two sessions is one account.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/portal-traffic-visitors-and-geo/specs/portal-traffic-visitors-and-geo/spec.md#requirement-account-linking-must-attach-only-a-pseudonymous-reference
	 */
	public function testAccountsAreDistinctReferencesOnlyWhenLinked(): void {
		$events = [
			$this->event(at: '2026-09-04T10:00:00.000Z', path: '/', visitor: 'h1', name: 'page_view', extra: ['userRef' => 'subj-1']),
			$this->event(at: '2026-09-04T13:00:00.000Z', path: '/', visitor: 'h1', name: 'page_view', extra: ['userRef' => 'subj-1']),
			$this->event(at: '2026-09-04T10:00:00.000Z', path: '/', visitor: 'h2', name: 'page_view', extra: ['userRef' => 'subj-2']),
			$this->event(at: '2026-09-04T10:00:00.000Z', path: '/', visitor: 'h3'),
		];

		$this->assertSame(2, $this->rollup($events, ['accountLinking' => true])['accounts']);
		$this->assertNull($this->rollup($events)['accounts']);
	}//end testAccountsAreDistinctReferencesOnlyWhenLinked()


	/**
	 * The same sessions give the same record: the property idempotent
	 * aggregation rests on.
	 *
	 * @return void
	 */
	public function testTheSameEventsGiveTheSameRecord(): void {
		$events = [
			$this->event(at: '2026-09-04T10:00:00.000Z', path: '/'),
			$this->event(at: '2026-09-04T10:00:30.000Z', path: '/begrippen'),
			$this->event(at: '2026-09-04T12:00:00.000Z', path: '/', visitor: 'h2'),
		];

		$this->assertSame($this->rollup($events), $this->rollup(array_reverse($events)));
	}//end testTheSameEventsGiveTheSameRecord()


	/**
	 * An empty day is all zeros, with no division by nothing.
	 *
	 * @return void
	 */
	/**
	 * A session that started before geography was switched on carries
	 * empty early events and a filled later one; the region is the first
	 * non-empty value, so the session is not reported as unknown.
	 *
	 * @return void
	 */
	public function testARegionSeenLaterInTheSessionStillCounts(): void {
		$record = $this->rollup(events: [
			$this->event(at: '2026-09-04T10:00:00.000Z', path: '/', visitor: 'h7', name: 'page_view', extra: ['region' => '']),
			$this->event(at: '2026-09-04T10:00:05.000Z', path: '/geo', visitor: 'h7', name: 'page_view', extra: ['region' => 'GB']),
			$this->event(at: '2026-09-04T10:00:09.000Z', path: '/geo/next', visitor: 'h7', name: 'page_view', extra: ['region' => 'GB']),
		]);

		$this->assertSame(1, $record['sessions']);
		$this->assertSame(['GB' => 1], $record['regions']);
	}//end testARegionSeenLaterInTheSessionStillCounts()

	/**
	 * The outcome fields (portal-traffic-outcomes) come from the
	 * definitions in the options: a goal met by one of two sessions, a
	 * funnel walked by one, a form started and abandoned, a missing page,
	 * and a session-scoped dimension counted once per session.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/portal-traffic-outcomes/specs/portal-traffic-outcomes/spec.md#requirement-goals-must-be-evaluated-from-the-portals-own-definitions
	 */
	public function testOutcomesAreRolledUpFromTheDefinitions(): void {
		$options = [
			'goals' => [['id' => 'contact', 'name' => 'Contact', 'type' => 'page_reached', 'match' => ['pathEquals' => '/contact'], 'value' => 10.0]],
			'funnels' => [['id' => 'f', 'name' => 'F', 'steps' => [
				['name' => 'Home', 'match' => ['pathEquals' => '/']],
				['name' => 'Contact', 'match' => ['pathEquals' => '/contact']],
			]]],
			'customDimensions' => [['id' => 'audience', 'name' => 'Audience', 'scope' => 'session']],
		];
		$record = $this->rollup(events: [
			$this->event(at: '2026-09-04T10:00:00.000Z', path: '/', visitor: 'h1', extra: ['params' => ['cd_audience' => 'inwoner']]),
			$this->event(at: '2026-09-04T10:00:10.000Z', path: '/contact', visitor: 'h1', extra: ['params' => ['cd_audience' => 'inwoner']]),
			$this->event(at: '2026-09-04T10:00:20.000Z', path: '/contact', visitor: 'h1', name: 'form_start', extra: ['params' => ['formId' => 'contact']]),
			$this->event(at: '2026-09-04T10:00:30.000Z', path: '/contact', visitor: 'h1', name: 'form_abandon', extra: ['params' => ['formId' => 'contact', 'lastFieldId' => 'email']]),
			$this->event(at: '2026-09-04T11:00:00.000Z', path: '/', visitor: 'h2', extra: ['params' => ['cd_audience' => 'ondernemer']]),
			$this->event(at: '2026-09-04T11:00:05.000Z', path: '/', visitor: 'h2', name: 'page_not_found', extra: ['params' => ['path' => '/oud']]),
		], options: $options);

		$this->assertSame([['id' => 'contact', 'name' => 'Contact', 'conversions' => 1, 'completions' => 1, 'value' => 10.0]], $record['goals']);
		$this->assertSame(0.5, $record['conversionRate']);
		$this->assertSame([2, 1], array_column($record['funnels'][0]['steps'], 'sessions'), 'both sessions saw the home page; one went on to contact');
		$this->assertSame('contact', $record['forms'][0]['formId']);
		$this->assertSame(1, $record['forms'][0]['abandons']);
		$this->assertSame([['path' => '/oud', 'hits' => 1]], $record['notFound'], 'the route the renderer reported, not its own path');
		$this->assertSame(['audience' => ['inwoner' => 1, 'ondernemer' => 1]], $record['customDimensions']);
	}//end testOutcomesAreRolledUpFromTheDefinitions()


	/**
	 * A definition option that is not a list counts as no definitions.
	 *
	 * @return void
	 */
	public function testADefinitionThatIsNotAListCountsAsNone(): void {
		$record = $this->rollup(
			events: [$this->event(at: '2026-09-04T10:00:00.000Z', path: '/contact')],
			options: ['goals' => 'contact', 'funnels' => 7]
		);

		$this->assertSame([], $record['goals']);
		$this->assertSame(0.0, $record['conversionRate']);
		$this->assertSame([], $record['funnels']);
	}//end testADefinitionThatIsNotAListCountsAsNone()


	/**
	 * Without definitions the outcome fields are empty, never absent.
	 *
	 * @return void
	 */
	public function testAnEmptyDayIsZeros(): void {
		$empty = (new TrafficRollup())->build(portal: 'p', date: '2026-09-04', sessions: [], aggregatedAt: 'x');
		$this->assertSame([], $empty['goals']);
		$this->assertSame(0.0, $empty['conversionRate']);
		$this->assertSame([], $empty['funnels']);
		$this->assertSame([], $empty['forms']);
		$this->assertSame([], $empty['notFound']);
		$this->assertNull($empty['customDimensions'], 'null, not an empty object the store refuses');

		$record = (new TrafficRollup())->build(portal: 'p', date: '2026-09-04', sessions: [], aggregatedAt: 'x');

		$this->assertSame(0, $record['pageViews']);
		$this->assertSame(0, $record['sessions']);
		$this->assertSame(0.0, $record['bounceRate']);
		$this->assertSame(0.0, $record['avgEngagementSeconds']);
		$this->assertSame([], $record['pages']);
		$this->assertSame('', $record['lastEventAt']);
	}//end testAnEmptyDayIsZeros()


	/**
	 * The record carries the experiments' variant counts and, only under
	 * the switch, the heatmap of each page (portal-traffic-experiments).
	 *
	 * @return void
	 */
	public function testExperimentsAndHeatmapsAreOnTheRecord(): void {
		$tag = ['params' => ['experiment' => 'hero', 'variant' => 'b']];
		$events = [
			$this->event(at: '2026-09-04T10:00:00.000Z', path: '/', extra: $tag),
			$this->event(at: '2026-09-04T10:00:05.000Z', path: '/', name: 'heat_click', extra: ['params' => ['x' => 0.5, 'y' => 0.5]]),
			$this->event(at: '2026-09-04T10:00:09.000Z', path: '/', name: 'heat_scroll', extra: ['params' => ['depth' => 0.95]]),
			$this->event(at: '2026-09-04T10:00:10.000Z', path: '/contact', extra: $tag),
		];
		$experiments = (new TrafficExperimentDefinitions())->definitions(value: [
			['id' => 'hero', 'status' => 'running', 'page' => '/', 'goal' => 'contact', 'variants' => [['id' => 'a'], ['id' => 'b']]],
		]);
		$goals = (new TrafficOutcomeDefinitions())->goals(value: [['id' => 'contact', 'type' => 'page_reached', 'match' => ['pathEquals' => '/contact']]]);

		$off = $this->rollup(events: $events, options: ['experiments' => $experiments, 'goals' => $goals]);
		$this->assertSame([], $off['heatmaps'], 'no heatmap without the switch');
		$this->assertSame('hero', $off['experiments'][0]['id']);
		$this->assertSame(['sessions' => 0, 'conversions' => 0], array_intersect_key($off['experiments'][0]['variants'][0], ['sessions' => 1, 'conversions' => 1]));
		$this->assertSame(['sessions' => 1, 'conversions' => 1], array_intersect_key($off['experiments'][0]['variants'][1], ['sessions' => 1, 'conversions' => 1]));

		$on = $this->rollup(events: $events, options: ['heatmaps' => true]);
		$this->assertSame('/', $on['heatmaps'][0]['path']);
		$this->assertSame([['x' => 25, 'y' => 25, 'count' => 1]], $on['heatmaps'][0]['clicks']);
		$this->assertSame(1, $on['heatmaps'][0]['scroll'][9]);
		$this->assertSame([], $on['experiments'], 'no definitions, no rows');
	}//end testExperimentsAndHeatmapsAreOnTheRecord()

	/**
	 * Two terms found nothing; one that found something is not listed.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-traffic-reporting/spec.md#requirement-the-roll-up-counts-searches-that-found-nothing-req-pzr-001
	 */
	public function testTwoTermsFoundNothing(): void {
		$record = $this->rollup(events: [
			$this->event(at: '2026-09-04T10:00:00.000Z', path: '/zoeken', name: 'search', extra: ['searchTerm' => 'parkeren', 'params' => ['results' => 0]]),
			$this->event(at: '2026-09-04T10:00:05.000Z', path: '/zoeken', name: 'search', extra: ['searchTerm' => 'parkeren', 'results' => 0]),
			$this->event(at: '2026-09-04T10:00:09.000Z', path: '/zoeken', name: 'search', extra: ['searchTerm' => 'zwemmen', 'params' => ['results' => 0.0]]),
			$this->event(at: '2026-09-04T10:00:12.000Z', path: '/zoeken', name: 'search', extra: ['searchTerm' => 'afval', 'params' => ['results' => 7]]),
		]);

		$this->assertSame([['term' => 'parkeren', 'count' => 2], ['term' => 'zwemmen', 'count' => 1]], $record['zeroResultSearches']);
		$this->assertSame(0, $record['searchesWithoutCount']);
		$this->assertCount(3, $record['searches'], 'the ordinary list still counts every term');
	}//end testTwoTermsFoundNothing()


	/**
	 * A search that never said how many it found is counted apart, not as a zero.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-traffic-reporting/spec.md#requirement-the-roll-up-counts-searches-that-found-nothing-req-pzr-001
	 */
	public function testAnUnknownCountIsNotAZero(): void {
		$record = $this->rollup(events: [
			$this->event(at: '2026-09-04T10:00:00.000Z', path: '/zoeken', name: 'search', extra: ['searchTerm' => 'parkeren']),
			$this->event(at: '2026-09-04T10:00:05.000Z', path: '/zoeken', name: 'search', extra: ['searchTerm' => 'parkeren', 'params' => ['results' => null]]),
		]);

		$this->assertSame([], $record['zeroResultSearches']);
		$this->assertSame(2, $record['searchesWithoutCount']);
	}//end testAnUnknownCountIsNotAZero()


	/**
	 * The client sends a number, so a string "0" is unknown, never a zero.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-traffic-reporting/spec.md#requirement-the-roll-up-counts-searches-that-found-nothing-req-pzr-001
	 */
	public function testAStringZeroIsNotReadAsUnknown(): void {
		$record = $this->rollup(events: [
			$this->event(at: '2026-09-04T10:00:00.000Z', path: '/zoeken', name: 'search', extra: ['searchTerm' => 'parkeren', 'params' => ['results' => '0']]),
		]);

		$this->assertSame([], $record['zeroResultSearches'], 'a string is not a count');
		$this->assertSame(1, $record['searchesWithoutCount']);
	}//end testAStringZeroIsNotReadAsUnknown()
}//end class
