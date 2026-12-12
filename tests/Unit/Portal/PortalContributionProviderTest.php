<?php

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Portal;

use OCA\Portaliq\Portal\PortalContributionProvider;
use OCA\Portaliq\Service\PortalObjectReader;
use OCP\Security\ISecureRandom;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * Tests the built-in, config-driven contribution provider
 * (portal-page-provisioning): reading active `portalPage` objects through
 * PortalObjectReader, converting them 1:1 into the manifest shape, the
 * distinct-audience discovery, the first-match-not-merge rule on a
 * same-audience collision, and the contribution-level `minTrust`
 * default-with-override semantics. Also (landing-page-provisioning) folding
 * active `form` objects into the dedicated `anonymous` pseudo-audience — see
 * `PortalContributionProviderFormFoldingTest` for that behaviour in full;
 * this file's own helpers now stub the `form` schema query to `[]` so the
 * pre-existing `portalPage`-only assertions stay unaffected by the second
 * `readCollection` call `getAudiences()`/`getContribution()` make today.
 *
 * @spec openspec/changes/portal-page-provisioning/tasks.md#3.1
 * @spec openspec/changes/portal-page-provisioning/tasks.md#3.2
 * @spec openspec/changes/portal-page-provisioning/tasks.md#3.3
 */
class PortalContributionProviderTest extends TestCase {

	public function testGetAudiencesReturnsDistinctActiveAudiences(): void {
		$provider = $this->provider(
			[
				['id' => 'p1', 'audience' => 'citizen', 'status' => 'active'],
				['id' => 'p2', 'audience' => 'supplier', 'status' => 'active'],
				['id' => 'p3', 'audience' => 'citizen', 'status' => 'active'],
			]
		);

		$this->assertSame(['citizen', 'supplier'], $provider->getAudiences());
		$this->assertSame('citizen', $provider->getAudience());

	}//end testGetAudiencesReturnsDistinctActiveAudiences()

	public function testGetAudiencesEmptyWhenNoActivePortalPages(): void {
		$provider = $this->provider([]);

		$this->assertSame([], $provider->getAudiences());
		$this->assertSame('', $provider->getAudience());

	}//end testGetAudiencesEmptyWhenNoActivePortalPages()

	public function testGetContributionConvertsRowToManifestShape(): void {
		$provider = $this->provider(
			[
				[
					'id' => 'p1',
					'label' => 'Meldingen',
					'audience' => 'citizen',
					'status' => 'active',
					'collections' => [['id' => 'c1', 'register' => 'openbuild', 'schema' => 'melding']],
					'actions' => [['id' => 'a1', 'type' => 'create', 'register' => 'openbuild', 'schema' => 'melding']],
					'pages' => [['id' => 'pg1', 'label' => 'Melden', 'blocks' => [['type' => 'action', 'action' => 'a1']]]],
				],
			]
		);

		$contribution = $provider->getContribution(['audience' => 'citizen']);

		$this->assertNotNull($contribution);
		$this->assertSame('Meldingen', $contribution['label']);
		$this->assertSame([['id' => 'c1', 'register' => 'openbuild', 'schema' => 'melding']], $contribution['collections']);
		$this->assertSame([['id' => 'a1', 'type' => 'create', 'register' => 'openbuild', 'schema' => 'melding']], $contribution['actions']);
		$this->assertCount(1, $contribution['pages']);

	}//end testGetContributionConvertsRowToManifestShape()

	public function testGetContributionReturnsNullWhenNoMatchForAudience(): void {
		$provider = $this->provider(
			[
				['id' => 'p1', 'audience' => 'citizen', 'status' => 'active', 'label' => 'X', 'collections' => [], 'actions' => []],
			]
		);

		$this->assertNull($provider->getContribution(['audience' => 'supplier']));
		$this->assertNull($provider->getContribution([]));

	}//end testGetContributionReturnsNullWhenNoMatchForAudience()

	/**
	 * Multiple active `portalPage` objects for the SAME audience: the
	 * provider picks the FIRST (by object id, ascending) and does NOT merge
	 * — merging two independently-authored manifests could silently combine
	 * an unrelated app's field whitelist with another's (design.md, OQ2). A
	 * warning is logged on the collision.
	 */
	public function testMultipleActiveForSameAudiencePicksFirstAndLogsWarning(): void {
		$logger = $this->createMock(LoggerInterface::class);
		$logger->expects($this->once())->method('warning')->with(
			$this->stringContains('multiple active portalPage'),
			$this->callback(static fn (array $ctx) => ($ctx['audience'] ?? null) === 'citizen' && ($ctx['count'] ?? null) === 2)
		);

		$reader = $this->readerReturning(
			[
				['id' => 'z-second', 'audience' => 'citizen', 'status' => 'active', 'label' => 'Second', 'collections' => [], 'actions' => []],
				['id' => 'a-first', 'audience' => 'citizen', 'status' => 'active', 'label' => 'First', 'collections' => [], 'actions' => []],
			]
		);

		$provider = new PortalContributionProvider($reader, $this->randomStub(), $logger);
		$contribution = $provider->getContribution(['audience' => 'citizen']);

		$this->assertSame('First', $contribution['label']);

	}//end testMultipleActiveForSameAudiencePicksFirstAndLogsWarning()

	/**
	 * A row on its own audience is served whole while another row holds the
	 * base audience, and nothing is warned about.
	 *
	 * This is what the mijn omgeving e2e specs rely on since they started
	 * seeding `<base>-live-<stamp>`: on a shared instance an earlier run's
	 * row, or a sibling spec's, used to win the audience by row id and
	 * replace the run's own pages, which read as "the menu dropped the page".
	 *
	 * @return void
	 */
	public function testARowOnItsOwnAudienceIsServedBesideOneOnTheBaseAudience(): void {
		$logger = $this->createMock(LoggerInterface::class);
		$logger->expects($this->never())->method('warning');

		$reader = $this->readerReturning(
			[
				['id' => 'a-shared', 'audience' => 'client', 'status' => 'active', 'label' => 'Leftover', 'collections' => [], 'actions' => [], 'pages' => [['id' => 'oud']]],
				['id' => 'z-run', 'audience' => 'client-live-17', 'status' => 'active', 'label' => 'This run', 'collections' => [], 'actions' => [], 'pages' => [['id' => 'overzicht-17']]],
			]
		);

		$provider = new PortalContributionProvider($reader, $this->randomStub(), $logger);

		$this->assertSame(['client', 'client-live-17'], $provider->getAudiences(), 'the run\'s audience is one the provider serves');

		$contribution = $provider->getContribution(['audience' => 'client-live-17']);
		$this->assertSame('This run', $contribution['label']);
		$this->assertSame([['id' => 'overzicht-17']], $contribution['pages'], 'and it is the run\'s own pages, not the leftover row\'s');

	}//end testARowOnItsOwnAudienceIsServedBesideOneOnTheBaseAudience()

	/**
	 * An entry that does not declare its OWN `minTrust` inherits the
	 * contribution-level default; an entry that DOES declare one is never
	 * touched — the entry's own value always wins.
	 */
	public function testContributionLevelMinTrustFillsEntriesLackingOwnMinTrust(): void {
		$provider = $this->provider(
			[
				[
					'id' => 'p1',
					'audience' => 'supplier',
					'status' => 'active',
					'label' => 'X',
					'minTrust' => 'substantial',
					'collections' => [
						['id' => 'inherits', 'register' => 'r', 'schema' => 'a'],
						['id' => 'overrides', 'register' => 'r', 'schema' => 'b', 'minTrust' => 'low'],
					],
					'actions' => [
						['id' => 'inheritsAction', 'type' => 'create', 'register' => 'r', 'schema' => 'a'],
					],
				],
			]
		);

		$contribution = $provider->getContribution(['audience' => 'supplier']);
		$collections = array_column($contribution['collections'], null, 'id');
		$actions = array_column($contribution['actions'], null, 'id');

		$this->assertSame('substantial', $collections['inherits']['minTrust']);
		$this->assertSame('low', $collections['overrides']['minTrust']);
		$this->assertSame('substantial', $actions['inheritsAction']['minTrust']);

	}//end testContributionLevelMinTrustFillsEntriesLackingOwnMinTrust()

	/**
	 * `activePortalPages()` — the shared read every public method funnels
	 * through — narrows to `status: active` via the reader's own `filter`
	 * parameter, and deliberately queries with an EMPTY `scopeField`/
	 * `subjectRef`: `portalPage` rows are configuration, not subject data,
	 * so there is no per-subject scope to enforce here (a `draft` row is
	 * excluded by the filter before this class ever sees it).
	 */
	public function testActivePortalPagesQueriesOnlyActiveStatus(): void {
		$reader = $this->createMock(PortalObjectReader::class);
		$reader->expects($this->exactly(2))->method('readCollection')->with(
			'portaliq',
			$this->logicalOr($this->identicalTo('portalPage'), $this->identicalTo('form')),
			'',
			'',
			'',
			200,
			'',
			'',
			null,
			'',
			null,
			['status' => 'active']
		)->willReturn([]);

		$provider = new PortalContributionProvider($reader, $this->randomStub(), $this->createMock(LoggerInterface::class));
		$provider->getAudiences();

	}//end testActivePortalPagesQueriesOnlyActiveStatus()

	/**
	 * @param array<int, array<string, mixed>> $rows The rows the mocked
	 *                                               reader returns for the
	 *                                               `portalPage` schema; the
	 *                                               `form` schema always
	 *                                               returns `[]` here, so
	 *                                               these pre-existing
	 *                                               assertions are unaffected
	 *                                               by landing-page-provisioning's
	 *                                               second query.
	 */
	private function provider(array $rows): PortalContributionProvider {
		return new PortalContributionProvider($this->readerReturning($rows), $this->randomStub(), $this->createMock(LoggerInterface::class));
	}//end provider()

	/**
	 * A reader mock returning `$portalPageRows` for the `portalPage` schema
	 * and `$formRows` (default `[]`) for the `form` schema — schema-aware,
	 * because `getAudiences()`/`getContribution()` now query both.
	 *
	 * @param array<int, array<string, mixed>> $portalPageRows
	 * @param array<int, array<string, mixed>> $formRows
	 */
	private function readerReturning(array $portalPageRows, array $formRows = []): PortalObjectReader {
		$reader = $this->createMock(PortalObjectReader::class);
		$reader->method('readCollection')->willReturnCallback(
			static function (string $register, string $schema) use ($portalPageRows, $formRows): array {
				return ($schema === 'form') ? $formRows : $portalPageRows;
			}
		);

		return $reader;
	}//end readerReturning()

	/**
	 * submit-creates-the-case-directly 3.2: an active form submits into the
	 * destination it names, with its tracking values as server values; a form
	 * naming no destination is not submittable and is logged.
	 *
	 * @spec openspec/changes/archive/2026-12-07-submit-creates-the-case-directly/specs/landing-page-provisioning/spec.md#requirement-a-landing-pages-form-is-submittable-with-no-portal-session
	 */
	public function testALandingFormSubmitsIntoTheDestinationItNames(): void {
		$forms = [
			['id' => 'form-a', 'portal' => 'open-tilburg', 'pageRoute' => '/webinar', 'pageId' => 'p-1', 'sourceApp' => 'pipelinq', 'submitLabel' => 'Aanmelden', 'fields' => [['id' => 'email'], ['id' => 'name']], 'destination' => ['register' => 'pipelinq', 'schema' => 'lead', 'fixed' => ['source' => 'landing']]],
			['id' => 'form-b', 'portal' => 'open-tilburg', 'fields' => [['id' => 'email']]],
		];
		$logger = $this->createMock(LoggerInterface::class);
		$logger->expects($this->once())->method('warning')->with($this->stringContains('names no destination'), ['form' => 'form-b']);

		$provider     = new PortalContributionProvider($this->readerReturning([], $forms), $this->randomStub(), $logger);
		$contribution = $provider->getContribution(['audience' => 'anonymous']);

		$this->assertCount(1, $contribution['actions']);
		$action = $contribution['actions'][0];
		$this->assertSame('submit-form-a', $action['id']);
		$this->assertSame('portaliq', $action['register'], 'the address the public form posts to');
		$this->assertSame('landingPageSubmission', $action['schema']);
		$this->assertSame(['register' => 'pipelinq', 'schema' => 'lead', 'fixed' => ['source' => 'landing']], $action['destination']);
		$this->assertSame('open-tilburg//webinar', $action['intakeScope']);
		$this->assertSame(['email', 'name', 'utmFirstTouch', 'utmLastTouch', 'referrer'], $action['fields']);
		$this->assertSame('form-a', $action['server']['formId']);
		$this->assertSame('pipelinq', $action['server']['sourceApp']);
		$this->assertArrayNotHasKey('defaults', $action);
	}//end testALandingFormSubmitsIntoTheDestinationItNames()

	/**
	 * A deterministic ISecureRandom stub for constructing the provider.
	 */
	private function randomStub(): ISecureRandom {
		$random = $this->createMock(ISecureRandom::class);
		$random->method('generate')->willReturn('deadbeefdeadbeefdeadbeefdeadbeef');

		return $random;
	}//end randomStub()

}//end class
