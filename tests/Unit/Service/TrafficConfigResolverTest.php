<?php

/**
 * Unit tests for TrafficConfigResolver.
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

use OCA\Portaliq\Service\TrafficConfigResolver;
use PHPUnit\Framework\TestCase;

/**
 * The configuration is the gate. These tests are about the cases where a
 * plausible implementation quietly measures more than the operator asked for.
 */
class TrafficConfigResolverTest extends TestCase {

	/**
	 * The resolver under test.
	 *
	 * @var TrafficConfigResolver
	 */
	private TrafficConfigResolver $resolver;


	/**
	 * @return void
	 */
	protected function setUp(): void {
		parent::setUp();
		$this->resolver = new TrafficConfigResolver();
	}//end setUp()


	/**
	 * A portal that has never heard of this feature measures NOTHING.
	 *
	 * An upgrade must not start recording a municipality's visitors. Consent
	 * and retention are decisions its operator makes, and an unconfigured
	 * portal has made neither — so "off" is the only honest default.
	 *
	 * @return void
	 */
	public function testAnUnconfiguredPortalMeasuresNothing(): void {
		$config = $this->resolver->resolve(portal: ['slug' => 'open-tilburg']);

		$this->assertFalse($config['enabled']);
		$this->assertFalse(
			$this->resolver->acceptsEvent(config: $config, event: 'page_view', hasConsent: true),
			'An unconfigured portal must refuse even the most ordinary event.'
		);
	}//end testAnUnconfiguredPortalMeasuresNothing()


	/**
	 * "I said none" and "I did not say" are DIFFERENT statements.
	 *
	 * An empty list is a real answer and must be preserved. Treating it as
	 * "unset, use the defaults" would make disabling every event impossible —
	 * the operator would set `events: []`, see page views keep arriving, and
	 * have no way to tell the configuration was ignored.
	 *
	 * @return void
	 */
	public function testAnEmptyEventListMeansNoneNotDefaults(): void {
		$explicitNone = $this->resolver->resolve(
			portal: ['traffic' => ['enabled' => true, 'events' => []]]
		);
		$this->assertSame([], $explicitNone['events']);

		$unset = $this->resolver->resolve(portal: ['traffic' => ['enabled' => true]]);
		$this->assertSame(TrafficConfigResolver::DEFAULT_EVENTS, $unset['events']);
	}//end testAnEmptyEventListMeansNoneNotDefaults()


	/**
	 * An event this app cannot store is dropped from the configuration.
	 *
	 * Keeping the name would make the admin UI promise a measurement no
	 * aggregate will ever show.
	 *
	 * @return void
	 */
	public function testAnUnknownEventNameIsNotConfigurable(): void {
		$config = $this->resolver->resolve(
			portal: ['traffic' => ['enabled' => true, 'events' => ['page_view', 'mind_reading']]]
		);

		$this->assertSame(['page_view'], $config['events']);
		$this->assertFalse(
			$this->resolver->acceptsEvent(config: $config, event: 'mind_reading', hasConsent: true)
		);
	}//end testAnUnknownEventNameIsNotConfigurable()


	/**
	 * A portal enabling only `page_view` gets ONLY `page_view`.
	 *
	 * The positive half is asserted alongside the refusal on purpose: a
	 * resolver that refused everything would satisfy the refusal alone, and
	 * "measures nothing" is not the same success as "measures what was asked".
	 *
	 * @return void
	 */
	public function testTheEnabledSetIsExactlyWhatWasAskedFor(): void {
		$config = $this->resolver->resolve(
			portal: ['traffic' => ['enabled' => true, 'events' => ['page_view']]]
		);

		$this->assertTrue($this->resolver->acceptsEvent(config: $config, event: 'page_view', hasConsent: true));
		$this->assertFalse($this->resolver->acceptsEvent(config: $config, event: 'search', hasConsent: true));
	}//end testTheEnabledSetIsExactlyWhatWasAskedFor()


	/**
	 * Search terms are NOT collected by default.
	 *
	 * A search box on a government portal receives names, case numbers and
	 * medical words. Collecting that because it is interesting is a decision
	 * about personal data, and the default must not make it on the operator's
	 * behalf.
	 *
	 * @return void
	 */
	public function testSearchTermsAreNotADefaultDimension(): void {
		$config = $this->resolver->resolve(portal: ['traffic' => ['enabled' => true]]);

		$this->assertNotContains('searchTerm', $config['dimensions']);
		$this->assertContains('pageReferrer', $config['dimensions']);
	}//end testSearchTermsAreNotADefaultDimension()


	/**
	 * Before consent, only the pre-consent events are accepted.
	 *
	 * @return void
	 */
	public function testConsentGatesEverythingNotExplicitlyExempted(): void {
		$config = $this->resolver->resolve(
			portal: [
				'traffic' => [
					'enabled' => true,
					'events' => ['page_view', 'search'],
					'consent' => ['required' => true, 'preConsentEvents' => ['page_view']],
				],
			]
		);

		// Without consent: the exempted event only.
		$this->assertTrue($this->resolver->acceptsEvent(config: $config, event: 'page_view', hasConsent: false));
		$this->assertFalse($this->resolver->acceptsEvent(config: $config, event: 'search', hasConsent: false));

		// With consent: both. Asserted so a resolver that simply refused
		// everything before consent AND after it cannot pass.
		$this->assertTrue($this->resolver->acceptsEvent(config: $config, event: 'search', hasConsent: true));
	}//end testConsentGatesEverythingNotExplicitlyExempted()


	/**
	 * A pre-consent event that is not itself enabled is discarded.
	 *
	 * Otherwise a portal could admit before consent something it does not
	 * collect after it — backwards, and the kind of configuration that reads
	 * as deliberate.
	 *
	 * @return void
	 */
	public function testAPreConsentEventMustAlsoBeAnEnabledEvent(): void {
		$config = $this->resolver->resolve(
			portal: [
				'traffic' => [
					'enabled' => true,
					'events' => ['page_view'],
					'consent' => ['required' => true, 'preConsentEvents' => ['page_view', 'search']],
				],
			]
		);

		$this->assertSame(['page_view'], $config['preConsentEvents']);
		$this->assertFalse($this->resolver->acceptsEvent(config: $config, event: 'search', hasConsent: false));
	}//end testAPreConsentEventMustAlsoBeAnEnabledEvent()


	/**
	 * Retention and the session window always resolve to a usable number.
	 *
	 * A portal that enables measurement without stating a retention period
	 * gets the shipped default rather than "keep everything until someone
	 * notices".
	 *
	 * @return void
	 */
	public function testRetentionAndSessionWindowAlwaysHaveAValue(): void {
		$config = $this->resolver->resolve(portal: ['traffic' => ['enabled' => true]]);
		$this->assertSame(TrafficConfigResolver::DEFAULT_RETENTION_DAYS, $config['retentionDays']);
		$this->assertSame(
			TrafficConfigResolver::DEFAULT_SESSION_TIMEOUT_MINUTES,
			$config['sessionTimeoutMinutes']
		);

		// A nonsensical value falls back rather than disabling retention: zero
		// days would mean "delete immediately", and a negative number would
		// mean whatever the arithmetic happened to do.
		$broken = $this->resolver->resolve(
			portal: ['traffic' => ['enabled' => true, 'retentionDays' => -5, 'sessionTimeoutMinutes' => 0]]
		);
		$this->assertSame(TrafficConfigResolver::DEFAULT_RETENTION_DAYS, $broken['retentionDays']);
		$this->assertSame(
			TrafficConfigResolver::DEFAULT_SESSION_TIMEOUT_MINUTES,
			$broken['sessionTimeoutMinutes']
		);
	}//end testRetentionAndSessionWindowAlwaysHaveAValue()


	/**
	 * Region granularity defaults to the coarsest useful level.
	 *
	 * @return void
	 */
	public function testRegionGranularityDefaultsToCountry(): void {
		$this->assertSame(
			'country',
			$this->resolver->resolve(portal: ['traffic' => ['enabled' => true]])['regionGranularity']
		);
		$this->assertSame(
			'none',
			$this->resolver->resolve(
				portal: ['traffic' => ['enabled' => true, 'regionGranularity' => 'none']]
			)['regionGranularity']
		);
		// An unrecognised value must not become a finer one by accident.
		$this->assertSame(
			'country',
			$this->resolver->resolve(
				portal: ['traffic' => ['enabled' => true, 'regionGranularity' => 'street']]
			)['regionGranularity']
		);
	}//end testRegionGranularityDefaultsToCountry()


	/**
	 * Every person-affecting switch is off until it is literally true.
	 *
	 * A string "true" from a hand-edited record or a 1 from a form must not
	 * switch on the tracking that requires a consent banner.
	 *
	 * @return void
	 */
	public function testTheSensitiveSwitchesAreOffUnlessLiterallyTrue(): void {
		$default = $this->resolver->resolve(portal: ['traffic' => ['enabled' => true]]);
		$this->assertSame(
			['persistClientId' => false, 'accountLinking' => false, 'heatmaps' => false, 'sessionRecording' => false],
			$default['sensitive']
		);
		$this->assertFalse($default['persistClientId']);

		$coerced = $this->resolver->resolve(
			portal: ['traffic' => ['enabled' => true, 'sensitive' => ['persistClientId' => 'true', 'accountLinking' => 1]]]
		);
		$this->assertFalse($coerced['sensitive']['persistClientId']);
		$this->assertFalse($coerced['sensitive']['accountLinking']);

		$on = $this->resolver->resolve(
			portal: ['traffic' => ['enabled' => true, 'sensitive' => ['persistClientId' => true]]]
		);
		$this->assertTrue($on['persistClientId']);
		$this->assertTrue($on['sensitive']['persistClientId']);
	}//end testTheSensitiveSwitchesAreOffUnlessLiterallyTrue()


	/**
	 * A dimension that exists under a switch follows the switch.
	 *
	 * @return void
	 */
	public function testSwitchedDimensionsFollowTheirSwitch(): void {
		$off = $this->resolver->resolve(
			portal: ['traffic' => ['enabled' => true, 'dimensions' => ['userRef', 'region', 'pageTitle'], 'regionGranularity' => 'none']]
		);
		$this->assertSame(['pageTitle'], $off['dimensions']);

		$on = $this->resolver->resolve(
			portal: [
				'traffic' => [
					'enabled' => true,
					'dimensions' => ['userRef', 'region', 'pageTitle'],
					'regionGranularity' => 'country',
					'sensitive' => ['accountLinking' => true],
				],
			]
		);
		$this->assertSame(['userRef', 'region', 'pageTitle'], $on['dimensions']);
	}//end testSwitchedDimensionsFollowTheirSwitch()


	/**
	 * A portal is a site unless it says it is external.
	 *
	 * @return void
	 */
	public function testKindDefaultsToSite(): void {
		$this->assertSame('site', $this->resolver->resolve(portal: [])['kind']);
		$this->assertSame('site', $this->resolver->resolve(portal: ['kind' => 'blog'])['kind']);
		$this->assertSame('external', $this->resolver->resolve(portal: ['kind' => 'external'])['kind']);
	}//end testKindDefaultsToSite()


	/**
	 * Mail events are for PHP callers only, whatever the portal enabled.
	 *
	 * @return void
	 */
	public function testMailEventsAreOnlyAllowedFromAServerSideCaller(): void {
		$this->assertFalse($this->resolver->allowsCaller(event: 'email_open', serverSide: false));
		$this->assertTrue($this->resolver->allowsCaller(event: 'email_open', serverSide: true));
		$this->assertTrue($this->resolver->allowsCaller(event: 'page_view', serverSide: false));
	}//end testMailEventsAreOnlyAllowedFromAServerSideCaller()


	/**
	 * Account linking IS the userRef dimension: switching it on enables the
	 * dimension without a second listing.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/portal-traffic-visitors-and-geo/specs/portal-traffic-visitors-and-geo/spec.md#requirement-account-linking-must-attach-only-a-pseudonymous-reference
	 */
	public function testAccountLinkingEnablesTheUserRefDimension(): void {
		$resolver = new TrafficConfigResolver();

		$linked = $resolver->resolve(portal: ['traffic' => ['enabled' => true, 'sensitive' => ['accountLinking' => true]]]);
		$this->assertContains('userRef', $linked['dimensions']);

		$listedTwice = $resolver->resolve(portal: ['traffic' => ['enabled' => true, 'dimensions' => ['userRef'], 'sensitive' => ['accountLinking' => true]]]);
		$this->assertSame(1, count(array_keys($listedTwice['dimensions'], 'userRef', true)));

		$unlinked = $resolver->resolve(portal: ['traffic' => ['enabled' => true]]);
		$this->assertNotContains('userRef', $unlinked['dimensions']);
	}//end testAccountLinkingEnablesTheUserRefDimension()


	/**
	 * The outcomes (portal-traffic-outcomes) resolve to what can be acted
	 * on, and a portal that declared none has empty lists rather than
	 * absent keys, so the job, the validator and the client never guard.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/portal-traffic-outcomes/specs/portal-traffic-outcomes/spec.md#requirement-goals-must-be-evaluated-from-the-portals-own-definitions
	 */
	public function testOutcomesResolveToUsableDefinitions(): void {
		$resolver = new TrafficConfigResolver();

		$none = $resolver->resolve(portal: ['traffic' => ['enabled' => true]]);
		$this->assertSame([], $none['goals']);
		$this->assertSame([], $none['funnels']);
		$this->assertSame([], $none['customDimensions']);

		$some = $resolver->resolve(portal: ['traffic' => [
			'enabled' => true,
			'events' => ['page_view', 'form_start', 'form_field', 'form_abandon', 'page_not_found', 'not_a_thing'],
			'goals' => [['id' => 'contact', 'type' => 'page_reached', 'match' => ['pathEquals' => '/contact', 'bogus' => 'x'], 'value' => '2.5']],
			'funnels' => [['id' => 'f', 'name' => 'F', 'steps' => [['name' => 'a', 'match' => ['pathPrefix' => '/a']]]]],
			'customDimensions' => [['id' => 'audience', 'scope' => 'nowhere'], ['id' => 'bad id']],
		]]);
		$this->assertSame(['page_view', 'form_start', 'form_field', 'form_abandon', 'page_not_found'], $some['events']);
		$this->assertSame(
			[['id' => 'contact', 'name' => 'contact', 'type' => 'page_reached', 'match' => ['pathEquals' => '/contact'], 'value' => 2.5]],
			$some['goals']
		);
		$this->assertSame('F', $some['funnels'][0]['name']);
		$this->assertSame([['id' => 'audience', 'name' => 'audience', 'scope' => 'event']], $some['customDimensions'], 'an unknown scope is event; a bad id is dropped');
	}//end testOutcomesResolveToUsableDefinitions()


	/**
	 * The heat events exist only under the heatmaps switch: listed but
	 * off they are removed, on they are added without being listed
	 * (portal-traffic-experiments).
	 *
	 * @return void
	 */
	public function testHeatEventsFollowTheHeatmapsSwitch(): void {
		$off = $this->resolver->resolve(portal: ['traffic' => ['enabled' => true, 'events' => ['page_view', 'heat_click', 'heat_scroll']]]);
		$this->assertSame(['page_view'], $off['events']);

		$on = $this->resolver->resolve(portal: ['traffic' => ['enabled' => true, 'events' => ['page_view'], 'sensitive' => ['heatmaps' => true]]]);
		$this->assertSame(['page_view', 'heat_click', 'heat_scroll'], $on['events']);
	}//end testHeatEventsFollowTheHeatmapsSwitch()


	/**
	 * A heat event listed before consent is dropped with the heatmaps switch
	 * off: the pre-consent list is cut down to the events left AFTER the
	 * switch, not to the events the portal listed.
	 *
	 * @return void
	 */
	public function testAPreConsentHeatEventGoesWithTheHeatmapsSwitch(): void {
		$config = $this->resolver->resolve(
			portal: [
				'traffic' => [
					'enabled' => true,
					'events' => ['heat_click', 'page_view'],
					'sensitive' => ['heatmaps' => false],
					'consent' => ['required' => true, 'preConsentEvents' => ['heat_click', 'page_view']],
				],
			]
		);

		$this->assertSame(expected: ['page_view'], actual: $config['events']);
		$this->assertSame(expected: ['page_view'], actual: $config['preConsentEvents']);
	}//end testAPreConsentHeatEventGoesWithTheHeatmapsSwitch()


	/**
	 * Experiments resolve like the other definitions: running and stopped
	 * kept, drafts and the unusable dropped, and an unconfigured portal
	 * has none.
	 *
	 * @return void
	 */
	public function testExperimentsResolveToUsableDefinitions(): void {
		$this->assertSame([], $this->resolver->resolve(portal: ['traffic' => ['enabled' => true]])['experiments']);

		$config = $this->resolver->resolve(portal: ['traffic' => ['enabled' => true, 'experiments' => [
			['id' => 'hero', 'status' => 'running', 'page' => '/', 'goal' => 'contact', 'variants' => [['id' => 'a'], ['id' => 'b', 'pageRoute' => '/b']]],
			['id' => 'draft', 'status' => 'draft', 'page' => '/', 'variants' => [['id' => 'a'], ['id' => 'b']]],
		]]]);
		$this->assertSame(['hero'], array_column($config['experiments'], 'id'));
		$this->assertSame('/b', $config['experiments'][0]['variants'][1]['pageRoute']);
	}//end testExperimentsResolveToUsableDefinitions()

	/**
	 * The server token hash is read only from a traffic object holding a
	 * sha256 hex string.
	 *
	 * @return void
	 */
	public function testTheServerTokenHashNeedsATrafficObject(): void {
		$hash = hash('sha256', 'token');

		$this->assertSame('', $this->resolver->serverTokenHash(portal: ['traffic' => 'not an object']));
		$this->assertSame('', $this->resolver->serverTokenHash(portal: ['traffic' => ['serverToken' => 'plain']]));
		$this->assertSame($hash, $this->resolver->serverTokenHash(portal: ['traffic' => ['serverToken' => $hash]]));
	}//end testTheServerTokenHashNeedsATrafficObject()
}//end class
