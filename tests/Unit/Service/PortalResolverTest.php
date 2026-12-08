<?php

/**
 * PortalResolverTest
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Service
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

namespace OCA\Portaliq\Tests\Unit\Service;

use OCA\Portaliq\Service\PortalRegisterContext;
use OCA\Portaliq\Service\PortalResolver;
use OCA\Portaliq\Service\PublishedPortals;
use PHPUnit\Framework\TestCase;
use OCP\IRequest;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use RuntimeException;

/**
 * Host resolution, tested at the one method that does not need OpenRegister.
 *
 * `resolveByHost()` takes the site list as an argument precisely so this is
 * testable without booting a container — the decision it makes is the security
 * boundary, and a decision that can only be tested end-to-end tends not to be
 * tested at all.
 */
class PortalResolverTest extends TestCase {

	/**
	 * The resolver under test.
	 *
	 * @var PortalResolver
	 */
	private PortalResolver $resolver;

	/**
	 * Two sites: one with a verified domain, one without.
	 *
	 * @var array
	 */
	private array $sites;


	/**
	 * Build the resolver and the fixture site list.
	 *
	 * @return void
	 */
	protected function setUp(): void {
		parent::setUp();

		$this->resolver = new PortalResolver(
			new PublishedPortals($this->createMock(ContainerInterface::class), $this->createMock(LoggerInterface::class), $this->contextDouble()),
			$this->createMock(LoggerInterface::class)
		);

		$this->sites = [
			[
				'slug' => 'open-tilburg',
				'domains' => [['hostname' => 'tilburg.example', 'verified' => true]],
			],
			[
				'slug' => 'open-venray',
				'domains' => [
					['hostname' => 'venray.example', 'verified' => true],
					['hostname' => 'claimed.example', 'verified' => false],
				],
			],
		];
	}//end setUp()


	/**
	 * A verified host resolves to its own site.
	 *
	 * The POSITIVE half. Without it, every assertion below would also pass for
	 * a resolver that returns null unconditionally — which would be completely
	 * broken and completely untestable from the negative cases alone.
	 *
	 * @return void
	 */
	public function testAVerifiedHostResolves(): void {
		$site = $this->resolver->resolveByHost('tilburg.example', $this->sites);

		$this->assertNotNull($site);
		$this->assertSame('open-tilburg', $site['slug']);
	}//end testAVerifiedHostResolves()


	/**
	 * Each verified host resolves to ITS site, not the first one.
	 *
	 * @return void
	 */
	public function testEachHostResolvesToItsOwnSite(): void {
		$this->assertSame(
			'open-venray',
			$this->resolver->resolveByHost('venray.example', $this->sites)['slug']
		);
	}//end testEachHostResolvesToItsOwnSite()


	/**
	 * An unverified domain does not serve.
	 *
	 * DNS pointing at this installation is not consent. Without this check a
	 * tenant could bind any hostname it does not own and have it served.
	 *
	 * @return void
	 */
	public function testAnUnverifiedDomainDoesNotResolve(): void {
		$this->assertNull($this->resolver->resolveByHost('claimed.example', $this->sites));
	}//end testAnUnverifiedDomainDoesNotResolve()


	/**
	 * An unknown host resolves to nothing — never to a default.
	 *
	 * @return void
	 */
	public function testAnUnknownHostDoesNotFallBackToAnySite(): void {
		$this->assertNull($this->resolver->resolveByHost('stranger.example', $this->sites));
	}//end testAnUnknownHostDoesNotFallBackToAnySite()


	/**
	 * An empty host resolves to nothing.
	 *
	 * @return void
	 */
	public function testAnEmptyHostResolvesToNothing(): void {
		$this->assertNull($this->resolver->resolveByHost('', $this->sites));
	}//end testAnEmptyHostResolvesToNothing()


	/**
	 * With exactly one site configured, a different host still resolves to
	 * nothing.
	 *
	 * The single-site case is where a "there is only one, just use it"
	 * shortcut is most tempting and most wrong: it is the shape every
	 * installation starts in, so the shortcut would go unnoticed until the
	 * second site was added.
	 *
	 * @return void
	 */
	public function testASingleConfiguredSiteIsStillNotADefault(): void {
		$single = [$this->sites[0]];

		$this->assertNull($this->resolver->resolveByHost('anything.example', $single));
	}//end testASingleConfiguredSiteIsStillNotADefault()


	/**
	 * Host matching ignores case.
	 *
	 * @return void
	 */
	public function testHostMatchingIsCaseInsensitive(): void {
		$this->assertNotNull($this->resolver->resolveByHost('tilburg.example', $this->sites));
		$this->assertNull(
			$this->resolver->resolveByHost('TILBURG.EXAMPLE', $this->sites),
			'The caller lower-cases the host before matching; this pins that contract.'
		);
	}//end testHostMatchingIsCaseInsensitive()


	/**
	 * A malformed domain entry is skipped, not fatal.
	 *
	 * @return void
	 */
	public function testMalformedDomainEntriesAreSkipped(): void {
		$sites = [
			['slug' => 'broken', 'domains' => ['not-an-array', ['verified' => true]]],
			['slug' => 'good', 'domains' => [['hostname' => 'good.example', 'verified' => true]]],
		];

		$this->assertSame('good', $this->resolver->resolveByHost('good.example', $sites)['slug']);
	}//end testMalformedDomainEntriesAreSkipped()


	/**
	 * Wire the container to an ObjectService double returning fixed rows.
	 *
	 * @param array|null $rows The rows findAll() returns, or null to throw.
	 *
	 * @return PortalResolver The resolver, wired.
	 */
	private function resolverReturning(?array $rows, ?LoggerInterface $logger = null): PortalResolver {
		$container = $this->createMock(ContainerInterface::class);

		if ($rows === null) {
			$container->method('get')->willThrowException(new RuntimeException('OR is down'));
		} else {
			$container->method('get')->willReturn(
				new class($rows) {

					/**
					 * The rows to return.
					 *
					 * @var array
					 */
					public array $rows;


					/**
					 * Constructor.
					 *
					 * @param array $rows The rows.
					 */
					public function __construct(array $rows) {
						$this->rows = $rows;
					}


					/**
					 * Set the register context.
					 *
					 * @param string $register The register slug.
					 *
					 * @return void
					 */
					public function setRegister(string $register): void {
					}


					/**
					 * Set the schema context.
					 *
					 * @param string $schema The schema slug.
					 *
					 * @return void
					 */
					public function setSchema(string $schema): void {
					}


					/**
					 * Return the fixed rows.
					 *
					 * @param array $config        The query config.
					 * @param bool  $_rbac         RBAC toggle.
					 * @param bool  $_multitenancy Multitenancy toggle.
					 *
					 * @return array The rows.
					 */
					public function findAll(array $config = [], bool $_rbac = true, bool $_multitenancy = true): array {
						return $this->rows;
					}


				}
			);
		}

		return new PortalResolver(
			new PublishedPortals($container, $this->createMock(LoggerInterface::class), $this->contextDouble()),
			($logger ?? $this->createMock(LoggerInterface::class))
		);
	}//end resolverReturning()


	/**
	 * A register-context helper that always applies.
	 *
	 * What the real one prevents — another app's leftover schema reference
	 * capturing this app's read — is asserted in its own test. Here it must
	 * simply not stand in the way of the host-matching assertions.
	 *
	 * @return PortalRegisterContext The double.
	 */
	private function contextDouble(): PortalRegisterContext {
		$context = $this->createMock(PortalRegisterContext::class);
		$context->method('apply')->willReturn(true);

		return $context;
	}//end contextDouble()


	/**
	 * A request naming a site by slug gets that site.
	 *
	 * @return void
	 */
	public function testAnExplicitSlugResolvesThatSite(): void {
		$resolver = $this->resolverReturning($this->sites);

		$site = $resolver->resolve($this->createMock(IRequest::class), 'open-venray');

		$this->assertSame('open-venray', $site['slug']);
	}//end testAnExplicitSlugResolvesThatSite()


	/**
	 * An unknown slug resolves to nothing and does NOT fall through to the host.
	 *
	 * `?portal=typo` must not quietly serve whichever site owns the hostname the
	 * request happened to arrive on.
	 *
	 * @return void
	 */
	public function testAnUnknownSlugDoesNotFallThroughToTheHost(): void {
		$request = $this->createMock(IRequest::class);
		$request->method('getServerHost')->willReturn('tilburg.example');

		$this->assertNull($this->resolverReturning($this->sites)->resolve($request, 'does-not-exist'));
	}//end testAnUnknownSlugDoesNotFallThroughToTheHost()


	/**
	 * With no slug, resolution falls to the host.
	 *
	 * @return void
	 */
	public function testWithNoSlugTheHostDecides(): void {
		$request = $this->createMock(IRequest::class);
		$request->method('getServerHost')->willReturn('tilburg.example:8321');

		$site = $this->resolverReturning($this->sites)->resolve($request);

		// The port is stripped before matching; a host carrying one would
		// otherwise never match a stored hostname.
		$this->assertSame('open-tilburg', $site['slug']);
	}//end testWithNoSlugTheHostDecides()


	/**
	 * No published sites means nothing resolves.
	 *
	 * @return void
	 */
	public function testAnInstanceWithNoSitesResolvesNothing(): void {
		$this->assertNull(
			$this->resolverReturning([])->resolve($this->createMock(IRequest::class), 'open-tilburg')
		);
	}//end testAnInstanceWithNoSitesResolvesNothing()


	/**
	 * An OpenRegister failure fails CLOSED.
	 *
	 * Returning "some site" on an error would serve the wrong tenant silently.
	 * An empty list means every request 404s, which is visible immediately.
	 *
	 * @return void
	 */
	public function testAnOpenRegisterFailureFailsClosed(): void {
		$resolver = $this->resolverReturning(null);

		$this->assertSame([], $resolver->allPublishedPortals());
		$this->assertNull($resolver->resolve($this->createMock(IRequest::class), 'open-tilburg'));
	}//end testAnOpenRegisterFailureFailsClosed()


	/**
	 * The collector resolves by HOST FIRST, the reverse of the content API:
	 * a page must not be able to attribute its events to a portal it merely
	 * names. Here the host owns open-tilburg and the body names open-venray;
	 * open-tilburg wins.
	 *
	 * @return void
	 */
	public function testTheCollectorPrefersTheHostOverANamedSlug(): void {
		$resolver = $this->resolverReturning($this->sites);
		$request = $this->createMock(IRequest::class);
		$request->method('getServerHost')->willReturn('tilburg.example');

		$site = $resolver->resolveForCollector($request, 'open-venray');

		$this->assertSame('open-tilburg', $site['slug']);
	}//end testTheCollectorPrefersTheHostOverANamedSlug()


	/**
	 * When the host resolves to nothing (an external portal posting to the
	 * platform host), the named slug is honoured; with no slug either, the
	 * batch resolves to nothing rather than to some default.
	 *
	 * @return void
	 */
	public function testTheCollectorFallsBackToTheSlugOnlyWhenTheHostResolvesNothing(): void {
		$resolver = $this->resolverReturning($this->sites);
		$request = $this->createMock(IRequest::class);
		$request->method('getServerHost')->willReturn('platform.example');

		$this->assertSame('open-venray', $resolver->resolveForCollector($request, 'open-venray')['slug']);
		$this->assertNull($resolver->resolveForCollector($request, 'typo'));
		$this->assertNull($resolver->resolveForCollector($request, null));
		$this->assertNull($resolver->resolveForCollector($request, ''));
	}//end testTheCollectorFallsBackToTheSlugOnlyWhenTheHostResolvesNothing()

	/**
	 * Without any published portal the collector resolves nothing, even for a named slug.
	 *
	 * @return void
	 */
	public function testTheCollectorResolvesNothingWithoutPublishedPortals(): void {
		$resolver = $this->resolverReturning([]);
		$request = $this->createMock(IRequest::class);
		$request->expects($this->never())->method('getServerHost');

		$this->assertNull($resolver->resolveForCollector($request, 'open-venray'));
	}//end testTheCollectorResolvesNothingWithoutPublishedPortals()

	/**
	 * The published portals are read from OpenRegister once per request.
	 *
	 * `site()` composes its page from five helpers that each resolve the
	 * portal themselves, and before this each one re-ran a
	 * `findAll(limit: 500)` against OpenRegister on every public page load
	 * (review of #516). Counting the reads is the only way to see it: every
	 * assertion in this file passed with five reads and passes with one, so
	 * the duplication was invisible from the return values alone.
	 *
	 * @return void
	 */
	public function testThePortalsAreReadOnceForTheWholeRequest(): void {
		$reader   = $this->countingReader($this->sites);
		$resolver = $this->resolverOver($reader);

		$resolver->allPublishedPortals();
		$resolver->allPublishedPortals();
		$resolver->resolveByHost('tilburg.example', $resolver->allPublishedPortals());

		$this->assertSame(1, $reader->calls, 'OpenRegister must be read once per request');
	}//end testThePortalsAreReadOnceForTheWholeRequest()


	/**
	 * The memo returns the same portals it read.
	 *
	 * Guards the obvious way to make the counter above green: returning an
	 * empty array from the second call onwards would also read once.
	 *
	 * @return void
	 */
	public function testTheMemoReturnsThePortalsNotAnEmptyList(): void {
		$resolver = $this->resolverOver($this->countingReader($this->sites));

		$first  = $resolver->allPublishedPortals();
		$second = $resolver->allPublishedPortals();

		$this->assertSame($this->sites, $first);
		$this->assertSame($first, $second);
	}//end testTheMemoReturnsThePortalsNotAnEmptyList()


	/**
	 * A failed read is NOT memoised.
	 *
	 * Fail-closed means this read returns `[]` when OpenRegister throws. If
	 * that `[]` were cached, one unlucky read would 404 every remaining
	 * lookup in the request instead of just its own — a worse failure than
	 * the duplicate reads the memo removes.
	 *
	 * @return void
	 */
	public function testAFailedReadIsRetriedRatherThanMemoised(): void {
		$attempts  = 0;
		$container = $this->createMock(ContainerInterface::class);
		$container->method('get')->willReturnCallback(
			static function () use (&$attempts) {
				$attempts++;
				throw new RuntimeException('OR is down');
			}
		);

		$resolver = new PortalResolver(
			new PublishedPortals($container, $this->createMock(LoggerInterface::class), $this->contextDouble()),
			$this->createMock(LoggerInterface::class)
		);

		$this->assertSame([], $resolver->allPublishedPortals());
		$this->assertSame([], $resolver->allPublishedPortals());
		$this->assertSame(2, $attempts, 'a fail-closed read must be retried, not cached');
	}//end testAFailedReadIsRetriedRatherThanMemoised()


	/**
	 * An ObjectService double that counts how often it is read.
	 *
	 * @param array $rows The rows to return.
	 *
	 * @return object The counting double, carrying a public `calls` counter.
	 */
	private function countingReader(array $rows): object {
		return new class($rows) {

			/**
			 * The rows to return.
			 *
			 * @var array
			 */
			public array $rows;

			/**
			 * How often findAll() was called.
			 *
			 * @var int
			 */
			public int $calls = 0;


			/**
			 * Constructor.
			 *
			 * @param array $rows The rows.
			 */
			public function __construct(array $rows) {
				$this->rows = $rows;
			}


			/**
			 * Set the register context.
			 *
			 * @param string $register The register slug.
			 *
			 * @return void
			 */
			public function setRegister(string $register): void {
			}


			/**
			 * Set the schema context.
			 *
			 * @param string $schema The schema slug.
			 *
			 * @return void
			 */
			public function setSchema(string $schema): void {
			}


			/**
			 * Return the fixed rows and count the read.
			 *
			 * @param array $config        The query config.
			 * @param bool  $_rbac         RBAC toggle.
			 * @param bool  $_multitenancy Multitenancy toggle.
			 *
			 * @return array The rows.
			 */
			public function findAll(array $config = [], bool $_rbac = true, bool $_multitenancy = true): array {
				$this->calls++;

				return $this->rows;
			}


		};
	}//end countingReader()


	/**
	 * A resolver reading through the given ObjectService double.
	 *
	 * @param object $reader The ObjectService double.
	 *
	 * @return PortalResolver The resolver.
	 */
	private function resolverOver(object $reader): PortalResolver {
		$container = $this->createMock(ContainerInterface::class);
		$container->method('get')->willReturn($reader);

		return new PortalResolver(
			new PublishedPortals($container, $this->createMock(LoggerInterface::class), $this->contextDouble()),
			$this->createMock(LoggerInterface::class)
		);
	}//end resolverOver()



	/**
	 * Exactly one published portal carries the value, so `?org=` resolves.
	 *
	 * The POSITIVE half. Without it every assertion below would also pass for
	 * a method that returns null unconditionally — which would be completely
	 * broken and completely untestable from the negative cases alone.
	 *
	 * @return void
	 */
	public function testAnOrganisationWithExactlyOnePortalResolves(): void {
		$resolver = $this->resolverReturning([
			['slug' => 'testgemeente', 'organisation' => 'dev-org'],
			['slug' => 'demo', 'organisation' => null],
		]);

		$this->assertSame('testgemeente', $resolver->resolveByOrganisation('dev-org')['slug']);
	}//end testAnOrganisationWithExactlyOnePortalResolves()


	/**
	 * TWO portals for one organisation resolve to NOTHING.
	 *
	 * THIS IS THE ASSERTION THE WHOLE ALIAS RULE EXISTS FOR, and it encodes a
	 * product decision taken on 2026-09-22: an organisation may run several
	 * portals that look different from each other. From that moment "which
	 * branding belongs to this organisation" has no answer, and the obvious
	 * shortcuts — first match, newest match — are both a way of serving one
	 * tenant's brand under another tenant's name.
	 *
	 * Note what is NOT asserted: which of the two wins. Neither does. A test
	 * pinning the first match would have locked in exactly the bug.
	 *
	 * @return void
	 */
	public function testAnOrganisationWithTwoPortalsResolvesToNothing(): void {
		$resolver = $this->resolverReturning([
			['slug' => 'inwoners', 'organisation' => 'gemeente-x'],
			['slug' => 'leveranciers', 'organisation' => 'gemeente-x'],
		]);

		$this->assertNull($resolver->resolveByOrganisation('gemeente-x'));
	}//end testAnOrganisationWithTwoPortalsResolvesToNothing()


	/**
	 * An ambiguous organisation is logged with the organisation as asked
	 * (trimmed) and every matching portal's slug; one match logs nothing.
	 *
	 * @return void
	 */
	public function testAnAmbiguousOrganisationIsLoggedWithItsPortals(): void {
		$rows   = [
			['slug' => 'inwoners', 'organisation' => ' gemeente-x '],
			['slug' => 'other', 'organisation' => 'gemeente-y'],
			['organisation' => 'gemeente-x'],
		];
		$logger = $this->createMock(LoggerInterface::class);
		$logger->expects($this->once())->method('info')->with(
			'Portaliq: ?org= matched several published portals; refusing to guess a brand',
			['organisation' => 'gemeente-x', 'portals' => ['inwoners', '']]
		);

		$this->assertNull($this->resolverReturning(rows: $rows, logger: $logger)->resolveByOrganisation(' gemeente-x '));

		$quiet = $this->createMock(LoggerInterface::class);
		$quiet->expects($this->never())->method('info');
		$this->assertSame('other', $this->resolverReturning(rows: $rows, logger: $quiet)->resolveByOrganisation('gemeente-y')['slug']);
	}//end testAnAmbiguousOrganisationIsLoggedWithItsPortals()


	/**
	 * An organisation no portal claims resolves to nothing.
	 *
	 * @return void
	 */
	public function testAnUnknownOrganisationResolvesToNothing(): void {
		$resolver = $this->resolverReturning([
			['slug' => 'demo', 'organisation' => 'gemeente-x'],
		]);

		$this->assertNull($resolver->resolveByOrganisation('gemeente-y'));
	}//end testAnUnknownOrganisationResolvesToNothing()


	/**
	 * An empty `?org=` never resolves — a portal with no organisation set is
	 * not "the portal for no organisation".
	 *
	 * The demo portal on the reference rig has `organisation: null`, so
	 * without this guard a bare `?org=` would have matched it and handed every
	 * parameterless visitor one specific tenant's brand.
	 *
	 * @return void
	 */
	public function testAnEmptyOrganisationResolvesToNothing(): void {
		$resolver = $this->resolverReturning([
			['slug' => 'demo', 'organisation' => null],
			['slug' => 'other', 'organisation' => ''],
		]);

		$this->assertNull($resolver->resolveByOrganisation(''));
		$this->assertNull($resolver->resolveByOrganisation('   '));
	}//end testAnEmptyOrganisationResolvesToNothing()


	/**
	 * A non-string `organisation` on a portal object is skipped, not coerced.
	 *
	 * The field comes from an OpenRegister object an editor controls, so its
	 * type is not guaranteed. Coercing would let `organisation: 0` match the
	 * string `'0'`.
	 *
	 * @return void
	 */
	public function testAMalformedOrganisationFieldIsSkipped(): void {
		$resolver = $this->resolverReturning([
			['slug' => 'broken', 'organisation' => ['nested' => 'value']],
			['slug' => 'numeric', 'organisation' => 0],
			['slug' => 'good', 'organisation' => 'gemeente-x'],
		]);

		$this->assertSame('good', $resolver->resolveByOrganisation('gemeente-x')['slug']);
		$this->assertNull($resolver->resolveByOrganisation('0'));
	}//end testAMalformedOrganisationFieldIsSkipped()


	/**
	 * An OpenRegister failure fails closed here too.
	 *
	 * @return void
	 */
	public function testAnOrganisationLookupFailsClosed(): void {
		$this->assertNull($this->resolverReturning(null)->resolveByOrganisation('dev-org'));
	}//end testAnOrganisationLookupFailsClosed()



	/**
	 * A portal that declares only Dutch serves Dutch to a browser that asks for English.
	 *
	 * @return void
	 */
	public function testADutchOnlyPortalServesDutch(): void {
		$this->assertSame(expected: 'nl', actual: $this->resolver->localeFor(portal: ['locales' => ['nl']], locale: 'en-US'));

	}//end testADutchOnlyPortalServesDutch()


	/**
	 * A declared language is served as the browser asked for it, region included.
	 *
	 * @return void
	 */
	public function testADeclaredLanguageIsServedAsAsked(): void {
		$this->assertSame(expected: 'en-US', actual: $this->resolver->localeFor(portal: ['locales' => ['nl', 'en']], locale: 'en-US'));
		$this->assertSame(expected: 'nl', actual: $this->resolver->localeFor(portal: ['locales' => ['NL ', '']], locale: 'nl'));

	}//end testADeclaredLanguageIsServedAsAsked()


	/**
	 * No portal, or no declared locales: the browser's language, as before.
	 *
	 * @return void
	 */
	public function testAnUndeclaredPortalServesWhatWasAsked(): void {
		$this->assertSame(expected: 'en-US', actual: $this->resolver->localeFor(portal: null, locale: 'en-US'));
		$this->assertSame(expected: 'de', actual: $this->resolver->localeFor(portal: ['locales' => []], locale: 'de'));
		$this->assertSame(
			expected: 'nl',
			actual: $this->resolver->localeFor(portal: ['locales' => 'nl'], locale: 'de'),
			message: 'one declared string counts as a list'
		);

	}//end testAnUndeclaredPortalServesWhatWasAsked()


	/**
	 * With defaultLocaleWins the first locale beats the browser; a choice on the site still wins.
	 *
	 * @return void
	 */
	public function testTheDefaultLocaleWinsOverTheBrowserNotOverAChoice(): void {
		$portal = ['locales' => ['nl', 'en'], 'defaultLocaleWins' => true];
		$this->assertSame(expected: 'nl', actual: $this->resolver->localeFor(portal: $portal, locale: 'en-US'));
		$this->assertSame(expected: 'en', actual: $this->resolver->chosenLocaleFor(portal: $portal, locale: 'en'));
		$this->assertSame(expected: 'nl', actual: $this->resolver->chosenLocaleFor(portal: $portal, locale: 'de'));
		$this->assertSame(
			expected: 'en-US',
			actual: $this->resolver->localeFor(portal: ['locales' => ['nl', 'en'], 'defaultLocaleWins' => 'yes'], locale: 'en-US'),
			message: 'only a real true switches the browser off'
		);

	}//end testTheDefaultLocaleWinsOverTheBrowserNotOverAChoice()


	/**
	 * A verified host is served on its own domain entry, settings included.
	 *
	 * The POSITIVE half of the serving-domain rule: without it every refusal
	 * below would also pass for a method that always answers null.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/archive/2026-12-02-site-at-the-root-of-a-portal-host/specs/portal-settings/spec.md#requirement-a-verified-domain-may-serve-the-site-at-its-root-req-srh-001
	 */
	public function testAVerifiedHostIsServedOnItsOwnDomainEntry(): void {
		$domain = $this->resolverReturning($this->rootSites())->servingDomain($this->requestOn('Own.Venray.example:8443'));

		$this->assertSame('own.venray.example', $domain['hostname']);
		$this->assertSame('/mijn', $domain['landingRoute']);
		$this->assertTrue($domain['servedAtRoot']);
	}//end testAVerifiedHostIsServedOnItsOwnDomainEntry()


	/**
	 * An unknown host and an unverified domain have no serving domain, even
	 * when the unverified entry declares root serving and a landing page.
	 * Declaring is not proving.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/archive/2026-12-02-site-at-the-root-of-a-portal-host/specs/portal-settings/spec.md#requirement-a-host-that-resolves-no-portal-must-get-no-site-req-srh-003
	 */
	public function testAnUnknownOrUnverifiedHostHasNoServingDomain(): void {
		$resolver = $this->resolverReturning($this->rootSites());

		$this->assertNull($resolver->servingDomain($this->requestOn('nobody.example')));
		$this->assertNull($resolver->servingDomain($this->requestOn('claimed.example')));
		$this->assertNull($resolver->servingDomain($this->requestOn('')));
		$this->assertNull($this->resolverReturning([])->servingDomain($this->requestOn('own.venray.example')));
		$this->assertNull($this->resolverReturning(null)->servingDomain($this->requestOn('own.venray.example')));
	}//end testAnUnknownOrUnverifiedHostHasNoServingDomain()


	/**
	 * A request that names ANOTHER portal by slug is served as that portal,
	 * so the host's domain settings do not apply to it. Naming the host's own
	 * portal keeps them.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/archive/2026-12-02-site-at-the-root-of-a-portal-host/specs/portal-settings/spec.md#requirement-a-host-that-resolves-no-portal-must-get-no-site-req-srh-003
	 */
	public function testANamedPortalOnAnotherPortalsHostGetsNoDomain(): void {
		$resolver = $this->resolverReturning($this->rootSites());
		$request  = $this->requestOn('own.venray.example');

		$this->assertNull($resolver->servingDomain($request, 'open-tilburg'));
		$this->assertNull($resolver->servingDomain($request, 'does-not-exist'));
		$this->assertSame('own.venray.example', $resolver->servingDomain($request, 'open-venray')['hostname']);
	}//end testANamedPortalOnAnotherPortalsHostGetsNoDomain()


	/**
	 * The host is the one Nextcloud resolved for the request. A header a
	 * client can write is never asked.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/archive/2026-12-02-site-at-the-root-of-a-portal-host/specs/portal-settings/spec.md#requirement-a-host-that-resolves-no-portal-must-get-no-site-req-srh-003
	 */
	public function testAForgedHostHeaderSelectsNoDomainAndNoPortal(): void {
		$request = $this->createMock(IRequest::class);
		$request->method('getServerHost')->willReturn('cloud.example');
		$request->expects($this->never())->method('getHeader');
		$request->expects($this->never())->method('getInsecureServerHost');

		$resolver = $this->resolverReturning($this->rootSites());

		$this->assertNull($resolver->servingDomain($request));
		$this->assertNull($resolver->resolve($request));
	}//end testAForgedHostHeaderSelectsNoDomainAndNoPortal()


	/**
	 * A request whose resolved host is the given one.
	 *
	 * @param string $host The host Nextcloud resolved.
	 *
	 * @return IRequest
	 */
	private function requestOn(string $host): IRequest {
		$request = $this->createMock(IRequest::class);
		$request->method('getServerHost')->willReturn($host);

		return $request;
	}//end requestOn()


	/**
	 * Two portals: one on a plain verified domain, one with a verified domain
	 * that serves the site at its root and opens on its own page, plus an
	 * unverified domain that claims the same.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function rootSites(): array {
		return [
			['slug' => 'open-tilburg', 'domains' => [['hostname' => 'tilburg.example', 'verified' => true]]],
			[
				'slug'    => 'open-venray',
				'domains' => [
					['hostname' => 'own.venray.example', 'verified' => true, 'servedAtRoot' => true, 'landingRoute' => '/mijn'],
					['hostname' => 'claimed.example', 'verified' => false, 'servedAtRoot' => true, 'landingRoute' => '/mijn'],
				],
			],
		];
	}//end rootSites()


	/**
	 * A portal may refuse the slug fallback, and then naming it is not
	 * enough: the host has to match one of its verified domains.
	 *
	 * This is the switch behind a real measurement. On 2026-09-22 the
	 * ConductionNl portal had stored 162 traffic events, of which 29 came
	 * from `localhost:4173` and were counted as visits, because naming the
	 * slug was the only credential the collector asked for.
	 *
	 * @return void
	 */
	public function testAPortalCanRefuseTheSlugFallback(): void {
		$sites = $this->sites;
		$sites[1]['traffic'] = ['allowSlugFallback' => false];

		$resolver = $this->resolverReturning($sites);
		$request = $this->createMock(IRequest::class);
		$request->method('getServerHost')->willReturn('platform.example');

		$this->assertNull(
			$resolver->resolveForCollector($request, 'open-venray'),
			'a portal that refuses the fallback must not resolve from the slug alone'
		);
	}//end testAPortalCanRefuseTheSlugFallback()


	/**
	 * Refusing the fallback never costs the portal its OWN host. The switch
	 * narrows what may name the portal; it does not stop the portal being
	 * recognised on a domain it has verified.
	 *
	 * @return void
	 */
	public function testRefusingTheFallbackStillResolvesTheVerifiedHost(): void {
		$sites = $this->sites;
		$sites[1]['traffic'] = ['allowSlugFallback' => false];

		$resolver = $this->resolverReturning($sites);
		$request = $this->createMock(IRequest::class);
		$request->method('getServerHost')->willReturn('venray.example');

		$this->assertSame(
			'open-venray',
			$resolver->resolveForCollector($request, 'open-venray')['slug']
		);
	}//end testRefusingTheFallbackStillResolvesTheVerifiedHost()


	/**
	 * The default is ON, and stays on for everything that is not an explicit
	 * boolean false. A missing key, a missing `traffic` block, a null and a
	 * string all keep the fallback, because the alternative is a portal that
	 * silently reports zero traffic after a hand-edited configuration.
	 *
	 * @return void
	 */
	public function testTheFallbackDefaultsToOnForEverythingButAnExplicitFalse(): void {
		$request = $this->createMock(IRequest::class);
		$request->method('getServerHost')->willReturn('platform.example');

		foreach (
			[
				'no traffic block' => null,
				'no key' => ['enabled' => true],
				'null' => ['allowSlugFallback' => null],
				'string' => ['allowSlugFallback' => 'false'],
				'explicit true' => ['allowSlugFallback' => true],
			] as $label => $traffic
		) {
			$sites = $this->sites;
			if ($traffic !== null) {
				$sites[1]['traffic'] = $traffic;
			}

			$resolver = $this->resolverReturning($sites);

			$this->assertSame(
				'open-venray',
				$resolver->resolveForCollector($request, 'open-venray')['slug'],
				sprintf('%s must keep the documented default', $label)
			);
		}
	}//end testTheFallbackDefaultsToOnForEverythingButAnExplicitFalse()
}//end class
