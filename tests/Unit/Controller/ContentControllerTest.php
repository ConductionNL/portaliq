<?php

/**
 * ContentControllerTest
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Controller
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

namespace OCA\Portaliq\Tests\Unit\Controller;

use OCA\Portaliq\Contribution\PortalContributionFilter;
use OCA\Portaliq\Contribution\PortalContributionRegistry;
use OCA\Portaliq\Controller\ContentController;
use OCA\Portaliq\Service\Assistant\PublicAssistantChannel;
use OCA\Portaliq\Service\Cms\MediaReferences;
use OCA\Portaliq\Service\Cms\PortalShell;
use OCA\Portaliq\Service\CmsReader;
use OCA\Portaliq\Service\Identity\NextcloudRegistrationDoor;
use OCA\Portaliq\Service\PortalNoticeReader;
use OCA\Portaliq\Service\PortalOrganisationConfigService;
use OCA\Portaliq\Service\SiteOrganisation;
use OCA\Portaliq\Service\PortalResolver;
use OCA\Portaliq\Kernel\Support\BearerSessionResolver;
use OCA\Portaliq\Service\PublishedPortals;
use OCA\Portaliq\Service\TrafficConfigResolver;
use OCP\App\IAppManager;
use OCP\AppFramework\Http;
use OCP\IAppConfig;
use OCP\IGroupManager;
use OCP\IRequest;
use OCP\IURLGenerator;
use OCP\IUser;
use OCP\IUserSession;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use OCA\Portaliq\Service\Assistant\PublicSourceScope;

/**
 * The public content API's boundary behaviour.
 *
 * Two things here are security properties rather than features, and both look
 * completely normal when they break:
 *
 *   - every miss returns the SAME body, so the API is not an oracle for which
 *     sites exist or which routes are drafted;
 *   - the caching headers differ by audience, so a CDN cannot pool one
 *     visitor's response across everybody.
 */
class ContentControllerTest extends TestCase {

	/**
	 * Resolves the serving portal.
	 *
	 * @var PortalResolver&MockObject
	 */
	private PortalResolver $resolver;

	/**
	 * Reads portal-scoped content.
	 *
	 * @var CmsReader&MockObject
	 */
	private CmsReader $reader;

	/**
	 * Aggregates the leaf apps' contributions. Nullable so the tests that
	 * predate the contribution bridge construct the controller unchanged.
	 *
	 * @var (PortalContributionRegistry&MockObject)|null
	 */
	private ?PortalContributionRegistry $registry = null;

	/** Set by the gate tests; null means the gate is never consulted. */
	private ?BearerSessionResolver $session = null;

	/**
	 * The notice reader, when a test sets one.
	 *
	 * @var PortalNoticeReader|null
	 */
	private ?PortalNoticeReader $notices = null;

	/**
	 * The Nextcloud session, when a test signs someone in.
	 *
	 * @var IUserSession|null
	 */
	private ?IUserSession $userSession = null;

	/**
	 * The registration door, or none (nextcloud-account-registration).
	 *
	 * @var NextcloudRegistrationDoor|null
	 */
	private ?NextcloudRegistrationDoor $registrationDoor = null;

	/**
	 * Names the portal's organisation, or none.
	 *
	 * @var PortalOrganisationConfigService|null
	 */
	private ?PortalOrganisationConfigService $organisations = null;

	/**
	 * Resolves the portal's media:<id> images, or none.
	 *
	 * @var MediaReferences|null
	 */
	private ?MediaReferences $media = null;

	/**
	 * The incoming request.
	 *
	 * @var IRequest&MockObject
	 */
	private IRequest $request;


	/**
	 * Build the doubles.
	 *
	 * @return void
	 */
	protected function setUp(): void {
		parent::setUp();

		$this->resolver = $this->createMock(PortalResolver::class);
		$this->reader = $this->createMock(CmsReader::class);
		// The shell projection is the real one: a stub answering [] would let
		// the site() tests pass without the fields they assert.
		$this->reader->method('shell')->willReturnCallback(
			static fn (array $portal): array => (new PortalShell())->project(portal: $portal)
		);
		$this->request = $this->createMock(IRequest::class);
	}//end setUp()


	/**
	 * Build the controller, optionally with an Authorization header.
	 *
	 * @param string $authorization The Authorization header value.
	 *
	 * @return ContentController The controller.
	 */
	private function controller(string $authorization = '', ?PublicAssistantChannel $assistant = null, string $acceptLanguage = ''): ContentController {
		$this->request->method('getHeader')->willReturnCallback(
			static function (string $name) use ($authorization, $acceptLanguage): string {
				if ($name === 'Authorization') {
					return $authorization;
				}

				if ($name === 'Accept-Language') {
					return $acceptLanguage;
				}

				return '';
			}
		);

		return new ContentController(
			appName: 'portaliq',
			request: $this->request,
			resolver: $this->resolver,
			reader: $this->reader,
			registry: ($this->registry ?? $this->createMock(PortalContributionRegistry::class)),
			contribFilter: new PortalContributionFilter(),
			logger: $this->createMock(LoggerInterface::class),
			// Resolves nobody unless a test says otherwise. Every pre-existing
			// assertion here uses a portal whose modes include `public`, so the
			// content gate never consults this — which is the point: adding the
			// gate must not change what a public portal serves.
			session: ($this->session ?? $this->createMock(BearerSessionResolver::class)),
			traffic: new TrafficConfigResolver(),
			urlGenerator: $this->urlGenerator(),
			notices: ($this->notices ?? $this->createMock(PortalNoticeReader::class)),
			userSession: ($this->userSession ?? $this->createMock(IUserSession::class)),
			assistant: $assistant,
			registrationDoor: $this->registrationDoor,
			siteOrganisation: ($this->organisations === null) ? null : new SiteOrganisation(organisations: $this->organisations), publicSourceScope: new PublicSourceScope(),
			media: $this->media
		);
	}//end controller()


	/**
	 * A URL generator that answers one absolute collector URL.
	 * @return IURLGenerator The double.
	 */
	private function urlGenerator(): IURLGenerator {
		$generator = $this->createMock(IURLGenerator::class);
		$generator->method('linkToRouteAbsolute')->willReturnCallback(
			static fn (string $route, array $params = []): string => ($route === 'core.login.showLoginForm'
				? 'https://portaal.example/index.php/login?redirect_url=' . rawurlencode((string)$params['redirect_url'])
				: 'https://portaal.example/index.php/apps/portaliq/api/traffic')
		);
		$generator->method('linkToRoute')->willReturnCallback(
			static fn (string $route, array $params = []): string => '/index.php/apps/portaliq/portal/api/session/nextcloud?portal=' . $params['portal']
		);

		return $generator;
	}//end urlGenerator()


	/**
	 * A published portal fixture.
	 *
	 * @return array The portal.
	 */
	private function portal(): array {
		return [
			'title' => 'Open Tilburg',
			'slug' => 'open-tilburg',
			'theme' => 'vng',
			'locales' => ['nl', 'en'],
			'authentication' => ['modes' => ['public']],
		];
	}//end portal()


	/**
	 * An unresolved site is a 404 and nothing else.
	 *
	 * @return void
	 */
	public function testAnUnresolvedSiteIsNotFound(): void {
		$this->resolver->method('resolve')->willReturn(null);

		$response = $this->controller()->site();

		$this->assertSame(Http::STATUS_NOT_FOUND, $response->getStatus());
		$this->assertSame(['error' => 'not_found'], $response->getData());
	}//end testAnUnresolvedSiteIsNotFound()


	/**
	 * Every miss shares one body.
	 *
	 * A different body per reason would tell a caller which sites exist and
	 * which routes are drafted — the two things this API must not disclose.
	 *
	 * @return void
	 */
	public function testEveryMissReturnsAnIdenticalBody(): void {
		$this->resolver->method('resolve')->willReturn(null);
		$controller = $this->controller();

		$bodies = [
			$controller->site()->getData(),
			$controller->menus()->getData(),
			$controller->pages()->getData(),
			$controller->page(route: '/anything')->getData(),
			$controller->glossary()->getData(),
		];

		foreach ($bodies as $body) {
			$this->assertSame($bodies[0], $body);
		}
	}//end testEveryMissReturnsAnIdenticalBody()


	/**
	 * operate-maintenance-notice T03 (REQ-OMN-001): the site record carries
	 * the notices active on the site surface of the resolved portal.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-notices/spec.md#requirement-a-notice-shows-on-every-page-during-its-window-req-omn-001
	 */
	public function testSiteCarriesActiveNotices(): void {
		$this->resolver->method('resolve')->willReturn($this->portal());
		$notice        = ['id' => 'n-1', 'message' => 'Onderhoud', 'level' => 'warning', 'linkLabel' => '', 'linkUrl' => '', 'endsAt' => '2026-10-04T02:00:00+00:00'];
		$this->notices = $this->createMock(PortalNoticeReader::class);
		$this->notices->expects($this->once())->method('active')->with('open-tilburg', 'site')->willReturn([$notice]);

		$data = $this->controller()->site()->getData();

		$this->assertSame([$notice], $data['notices']);
	}//end testSiteCarriesActiveNotices()


	/**
	 * woo-search-names-the-organisation: the site names its organisation by
	 * id and name, so the search's organisation filter reads a name.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-federated-search/spec.md#requirement-the-organisation-filter-reads-the-organisations-name
	 */
	public function testSiteNamesItsOrganisation(): void {
		$this->resolver->method('resolve')->willReturn([...$this->portal(), 'organisation' => 'zuiddrecht']);
		$this->organisations = $this->createMock(PortalOrganisationConfigService::class);
		$this->organisations->expects($this->once())->method('resolve')->with('zuiddrecht')
			->willReturn(['organisationId' => 'bacda7a4', 'organisationName' => 'Gemeente Zuiddrecht']);

		$data = $this->controller()->site()->getData();

		$this->assertSame(['id' => 'bacda7a4', 'name' => 'Gemeente Zuiddrecht'], $data['organisation']);
	}//end testSiteNamesItsOrganisation()


	/**
	 * portal-identity-from-the-admin REQ-PIA-001/002: the site sends the
	 * portal's logo and hero image as public addresses, never as the
	 * media:<id> reference the site could not load.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-site-head-and-the-hero-use-the-portals-images-req-pia-002
	 */
	public function testSiteSendsThePortalsImagesAsAddresses(): void {
		$portal = $this->portal();
		$this->resolver->method('resolve')->willReturn([...$portal, 'logo' => 'media:logo', 'heroImage' => 'media:hero']);
		$this->media = $this->createMock(MediaReferences::class);
		$this->media->expects($this->exactly(2))->method('image')->willReturnCallback(
			static fn (string $portal, string $value): string => ($value === 'media:hero' ? 'https://x/media/hero?portal=' . $portal : 'https://x/media/logo?portal=' . $portal)
		);

		$data = $this->controller()->site()->getData();

		$this->assertSame('https://x/media/logo?portal=' . $portal['slug'], $data['logo']);
		$this->assertSame('https://x/media/hero?portal=' . $portal['slug'], $data['heroImage']);
	}//end testSiteSendsThePortalsImagesAsAddresses()


	/**
	 * An address logo is sent as stored; a reference that cannot be resolved is sent as nothing.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-site-head-and-the-hero-use-the-portals-images-req-pia-002
	 */
	public function testSiteNeverSendsAnUnresolvedReference(): void {
		$this->resolver->method('resolve')->willReturn([...$this->portal(), 'logo' => '/apps/portaliq/logo/zuid.svg', 'heroImage' => 'media:hero']);

		$data = $this->controller()->site()->getData();

		$this->assertSame('/apps/portaliq/logo/zuid.svg', $data['logo']);
		$this->assertSame('', $data['heroImage']);
	}//end testSiteNeverSendsAnUnresolvedReference()


	/**
	 * An image field that is not text is sent as no image.
	 *
	 * @return void
	 */
	public function testSiteSendsANonTextImageAsNone(): void {
		$this->resolver->method('resolve')->willReturn([...$this->portal(), 'logo' => ['media:logo'], 'heroImage' => 7]);

		$data = $this->controller()->site()->getData();

		$this->assertSame('', $data['logo']);
		$this->assertSame('', $data['heroImage']);
	}//end testSiteSendsANonTextImageAsNone()


	/**
	 * The site names the organisation's kind from the label stored with the
	 * portal's TOOI organisation type, and gets '' without one.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-portal-names-its-organisation-type-from-tooi-req-pia-003
	 */
	public function testSiteSendsTheOrganisationTypeLabel(): void {
		$this->resolver->method('resolve')->willReturnOnConsecutiveCalls(
			[...$this->portal(), 'organisationType' => 'https://identifier.overheid.nl/tooi/def/ont/Waterschap', 'organisationTypeLabel' => 'waterschap'],
			$this->portal()
		);

		$this->assertSame('waterschap', $this->controller()->site()->getData()['organisationTypeLabel']);
		$this->assertSame('', $this->controller()->site()->getData()['organisationTypeLabel']);
	}//end testSiteSendsTheOrganisationTypeLabel()


	/**
	 * The footer's line comes with the site: "Een website van het waterschap"
	 * for a Dutch portal with a type, '' without one.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-portal-names-its-organisation-type-from-tooi-req-pia-003
	 */
	public function testSiteSendsTheFooterKindLine(): void {
		$this->resolver->method('resolve')->willReturnOnConsecutiveCalls(
			[...$this->portal(), 'organisationTypeLabel' => 'waterschap'],
			$this->portal()
		);

		$this->assertSame(
			expected: 'Een website van het waterschap',
			actual: $this->controller()->site(locale: 'nl')->getData()['organisationKindLine']
		);
		$this->assertSame(expected: '', actual: $this->controller()->site(locale: 'nl')->getData()['organisationKindLine']);
	}//end testSiteSendsTheFooterKindLine()


	/**
	 * Without a way to name it, the site names no organisation.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-federated-search/spec.md#requirement-the-organisation-filter-reads-the-organisations-name
	 */
	public function testSiteWithoutAnOrganisationNamesNone(): void {
		$this->resolver->method('resolve')->willReturn([...$this->portal(), 'organisation' => 'onbekend']);
		$this->organisations = $this->createMock(PortalOrganisationConfigService::class);
		// An unknown slug resolves to the neutral default, which has no id.
		$this->organisations->method('resolve')->willReturn(['organisationId' => '', 'organisationName' => 'Portaliq']);

		$this->assertNull($this->controller()->site()->getData()['organisation']);

		$this->organisations = null;
		$this->assertNull($this->controller()->site()->getData()['organisation']);
	}//end testSiteWithoutAnOrganisationNamesNone()


	/**
	 * A portal that names no organisation asks for none.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-federated-search/spec.md#requirement-the-organisation-filter-reads-the-organisations-name
	 */
	public function testAPortalWithoutAnOrganisationSlugAsksForNone(): void {
		$this->resolver->method('resolve')->willReturn($this->portal());
		$this->organisations = $this->createMock(PortalOrganisationConfigService::class);
		$this->organisations->expects($this->never())->method('resolve');

		$this->assertNull($this->controller()->site()->getData()['organisation']);
	}//end testAPortalWithoutAnOrganisationSlugAsksForNone()


	/**
	 * A resolved site returns its own presentation, without secrets.
	 *
	 * @return void
	 */
	public function testAResolvedSiteReturnsItsPresentation(): void {
		$this->resolver->method('resolve')->willReturn($this->portal());

		$data = $this->controller()->site()->getData();

		$this->assertSame('Open Tilburg', $data['title']);
		$this->assertSame('vng', $data['theme']);
		$this->assertSame(['public'], $data['authentication']['modes']);
	}//end testAResolvedSiteReturnsItsPresentation()


	/**
	 * The site carries the header's shape and a declared register destination
	 * (portal-theme-blocks-and-contributed-pages REQ-PTB-004).
	 *
	 * @return void
	 */
	public function testTheSiteCarriesTheHeaderShapeAndTheRegisterDestination(): void {
		$portal = $this->portal();
		$portal['headerVariant'] = 'single';
		$portal['authentication']['register'] = '/registreren';
		$this->resolver->method('resolve')->willReturn($portal);

		$data = $this->controller()->site()->getData();

		$this->assertSame('single', $data['headerVariant']);
		$this->assertSame('/registreren', $data['authentication']['register']);
	}//end testTheSiteCarriesTheHeaderShapeAndTheRegisterDestination()


	/**
	 * A social link with a label and no destination is absent from the served
	 * site (portal-theme-blocks-and-contributed-pages REQ-PTB-005).
	 *
	 * @return void
	 */
	public function testASocialLinkWithoutADestinationIsNotServed(): void {
		$portal           = $this->portal();
		$portal['footer'] = ['socials' => [['label' => 'LinkedIn'], ['label' => 'Mastodon', 'href' => 'https://social.example']]];
		$this->resolver->method('resolve')->willReturn($portal);

		$data = $this->controller()->site()->getData();

		$this->assertSame([['label' => 'Mastodon', 'href' => 'https://social.example']], $data['footer']['socials']);
		$this->assertSame('', $data['footer']['colophon']);
	}//end testASocialLinkWithoutADestinationIsNotServed()


	/**
	 * The site serves the portal's regions, an empty map as a JSON object
	 * (portal-theme-blocks-and-contributed-pages REQ-PTB-009).
	 *
	 * @return void
	 */
	public function testTheSiteServesThePortalsRegions(): void {
		$portal            = $this->portal();
		$portal['regions'] = ['hero' => [['widgetKey' => 'hero', 'props' => ['title' => 'Welkom']]]];
		$this->resolver->method('resolve')->willReturn($portal);

		$data = $this->controller()->site()->getData();

		$this->assertSame('Welkom', $data['regions']['hero'][0]['props']['title']);
	}//end testTheSiteServesThePortalsRegions()


	/**
	 * Only the authentication MODES are exposed.
	 *
	 * Provider configuration belongs in the credential broker; a public
	 * endpoint that echoes it back is the kind of leak nobody notices because
	 * the response still looks like an ordinary site record.
	 *
	 * @return void
	 */
	public function testProviderConfigurationIsNotExposed(): void {
		$portal = $this->portal();
		$portal['authentication']['oidc'] = ['issuer' => 'https://idp.example', 'clientId' => 'secret-ish'];
		$this->resolver->method('resolve')->willReturn($portal);

		$data = $this->controller()->site()->getData();

		$this->assertSame(['modes' => ['public']], $data['authentication']);
		$this->assertStringNotContainsString('idp.example', json_encode($data));
	}//end testProviderConfigurationIsNotExposed()


	/**
	 * An anonymous response is publicly cacheable.
	 *
	 * @return void
	 */
	public function testAnAnonymousResponseIsPubliclyCacheable(): void {
		$this->resolver->method('resolve')->willReturn($this->portal());
		$this->reader->method('menus')->willReturn([]);

		$headers = $this->controller()->menus()->getHeaders();

		$this->assertStringContainsString('public', $headers['Cache-Control']);
	}//end testAnAnonymousResponseIsPubliclyCacheable()


	/**
	 * An authenticated response is never shared.
	 *
	 * This is the assertion that stands between a CDN and a cross-visitor
	 * leak, and the leak would happen at the edge where this instance's logs
	 * never see it.
	 *
	 * @return void
	 */
	public function testAnAuthenticatedResponseIsNeverShared(): void {
		$this->resolver->method('resolve')->willReturn($this->portal());
		$this->reader->method('menus')->willReturn([]);

		$headers = $this->controller(authorization: 'Bearer whatever')->menus()->getHeaders();

		$this->assertStringContainsString('no-store', $headers['Cache-Control']);
		$this->assertStringNotContainsString('public', $headers['Cache-Control']);
	}//end testAnAuthenticatedResponseIsNeverShared()


	/**
	 * A page read by a signed-in Nextcloud user is never cached.
	 *
	 * An editor reads the site with their Nextcloud session and no resident
	 * bearer, so the body is the anonymous one. Served `public, max-age=300`,
	 * the editor's own tab answered from its browser cache for five minutes
	 * after they published (found on :8080, 02 Oct 2026).
	 *
	 * @return void
	 */
	public function testAPageReadBySignedInNextcloudUserIsNeverCached(): void {
		$this->resolver->method('resolve')->willReturn($this->portal());
		$this->reader->method('page')->willReturn(['id' => 'p1', 'route' => '/over']);
		$this->userSession = $this->createMock(IUserSession::class);
		$this->userSession->method('getUser')->willReturn($this->createMock(IUser::class));

		$headers = $this->controller()->page(route: '/over')->getHeaders();

		$this->assertSame('private, no-store', $headers['Cache-Control']);
	}//end testAPageReadBySignedInNextcloudUserIsNeverCached()


	/**
	 * A page read by an anonymous visitor stays publicly cacheable.
	 *
	 * @return void
	 */
	public function testAPageReadByAnonymousVisitorStaysCacheable(): void {
		$this->resolver->method('resolve')->willReturn($this->portal());
		$this->reader->method('page')->willReturn(['id' => 'p1', 'route' => '/over']);
		$this->userSession = $this->createMock(IUserSession::class);
		$this->userSession->method('getUser')->willReturn(null);

		$headers = $this->controller()->page(route: '/over')->getHeaders();

		$this->assertSame('public, max-age=300, must-revalidate', $headers['Cache-Control']);
	}//end testAPageReadByAnonymousVisitorStaysCacheable()


	/**
	 * The audience is decided BEFORE the bearer is validated.
	 *
	 * An invalid token must not read from the anonymous cache slot and then be
	 * rejected — that is exactly how a per-visitor response ends up cached
	 * under the anonymous key.
	 *
	 * @return void
	 */
	public function testAnInvalidBearerIsStillTreatedAsAuthenticated(): void {
		$this->resolver->method('resolve')->willReturn($this->portal());
		$this->reader->expects($this->once())
			->method('menus')
			->with(portal: 'open-tilburg', locale: 'nl', audience: 'authenticated')
			->willReturn([]);

		$this->controller(authorization: 'Bearer definitely-not-valid')->menus();
	}//end testAnInvalidBearerIsStillTreatedAsAuthenticated()


	/**
	 * An unknown locale falls back to the site's default.
	 *
	 * @return void
	 */
	public function testAnUnknownLocaleFallsBackToTheSiteDefault(): void {
		$this->resolver->method('resolve')->willReturn($this->portal());
		$this->reader->expects($this->once())
			->method('menus')
			->with(portal: 'open-tilburg', locale: 'nl', audience: 'anonymous')
			->willReturn([]);

		$this->controller()->menus(portal: 'open-tilburg', locale: 'de');
	}//end testAnUnknownLocaleFallsBackToTheSiteDefault()


	/**
	 * A supported locale is honoured.
	 *
	 * Without this, the fallback test above would also pass for a controller
	 * that ignored the locale entirely.
	 *
	 * @return void
	 */
	public function testASupportedLocaleIsHonoured(): void {
		$this->resolver->method('resolve')->willReturn($this->portal());
		$this->reader->expects($this->once())
			->method('menus')
			->with(portal: 'open-tilburg', locale: 'en', audience: 'anonymous')
			->willReturn([]);

		$this->controller()->menus(portal: 'open-tilburg', locale: 'en');
	}//end testASupportedLocaleIsHonoured()


	/**
	 * A request that names no locale is served in the browser's language when
	 * the portal declares it, a regional tag as its declared language.
	 *
	 * @return void
	 */
	public function testWithoutALocaleTheBrowsersLanguageIsServed(): void {
		$this->resolver->method('resolve')->willReturn($this->portal());
		$this->reader->expects($this->once())
			->method('menus')
			->with(portal: 'open-tilburg', locale: 'en', audience: 'anonymous')
			->willReturn([]);

		$this->controller(acceptLanguage: 'en-GB,en;q=0.9')->menus(portal: 'open-tilburg');
	}//end testWithoutALocaleTheBrowsersLanguageIsServed()


	/**
	 * A browser language the portal does not declare gets the portal's default.
	 *
	 * @return void
	 */
	public function testAnUndeclaredBrowserLanguageGetsTheDefault(): void {
		$this->resolver->method('resolve')->willReturn($this->portal());
		$this->reader->expects($this->once())
			->method('menus')
			->with(portal: 'open-tilburg', locale: 'nl', audience: 'anonymous')
			->willReturn([]);

		$this->controller(acceptLanguage: 'fr-FR')->menus(portal: 'open-tilburg');
	}//end testAnUndeclaredBrowserLanguageGetsTheDefault()


	/**
	 * A portal with `defaultLocaleWins` serves its first locale to any browser.
	 *
	 * @return void
	 */
	public function testDefaultLocaleWinsOverTheBrowser(): void {
		$this->resolver->method('resolve')->willReturn([...$this->portal(), 'defaultLocaleWins' => true]);
		$this->reader->expects($this->once())
			->method('menus')
			->with(portal: 'open-tilburg', locale: 'nl', audience: 'anonymous')
			->willReturn([]);

		$this->controller(acceptLanguage: 'en-GB')->menus(portal: 'open-tilburg');
	}//end testDefaultLocaleWinsOverTheBrowser()


	/**
	 * A public answer that may follow the browser's language says so to caches.
	 *
	 * @return void
	 */
	public function testAPublicAnswerVariesOnTheBrowsersLanguage(): void {
		$this->resolver->method('resolve')->willReturn($this->portal());
		$this->reader->method('menus')->willReturn([]);

		$this->assertSame('Accept-Language', $this->controller()->menus()->getHeaders()['Vary']);
	}//end testAPublicAnswerVariesOnTheBrowsersLanguage()


	/**
	 * The page read is told both the requested locale and the portal's
	 * default, so a route with no English page falls back to the Dutch one
	 * rather than to whichever row comes first (#703).
	 *
	 * @return void
	 */
	public function testThePageReadKnowsThePortalsDefaultLocale(): void {
		$this->resolver->method('resolve')->willReturn($this->portal());
		$this->reader->expects($this->once())
			->method('page')
			->with('open-tilburg', ['route' => '/over', 'locale' => 'en', 'audience' => 'anonymous', 'organisation' => '', 'defaultLocale' => 'nl'])
			->willReturn(['route' => '/over']);

		$this->controller()->page(route: 'over', portal: 'open-tilburg', locale: 'en');
	}//end testThePageReadKnowsThePortalsDefaultLocale()


	/**
	 * A route without a leading slash is normalised.
	 *
	 * @return void
	 */
	public function testARouteIsNormalisedToALeadingSlash(): void {
		$this->resolver->method('resolve')->willReturn($this->portal());
		$this->reader->expects($this->once())
			->method('page')
			->with('open-tilburg', $this->callback(static fn (array $read): bool => $read['route'] === '/over-ons' && $read['locale'] === 'nl' && $read['audience'] === 'anonymous'))
			->willReturn(['title' => 'Over ons']);

		$this->controller()->page(route: 'over-ons');
	}//end testARouteIsNormalisedToALeadingSlash()


	/**
	 * A missing page is the same 404 as a missing site.
	 *
	 * @return void
	 */
	public function testAMissingPageIsTheSameNotFound(): void {
		$this->resolver->method('resolve')->willReturn($this->portal());
		$this->reader->method('page')->willReturn(null);

		$response = $this->controller()->page(route: '/nope');

		$this->assertSame(Http::STATUS_NOT_FOUND, $response->getStatus());
		$this->assertSame(['error' => 'not_found'], $response->getData());
	}//end testAMissingPageIsTheSameNotFound()


	/**
	 * A product finder the portal does not hold is the same not-found, and
	 * one it holds is answered with the trimmed id asked.
	 *
	 * @return void
	 */
	public function testAFinderIsReadOrTheSameNotFound(): void {
		$this->resolver->method('resolve')->willReturn($this->portal());
		$this->reader->method('finder')->willReturnCallback(
			static fn (string $portal, string $id, string $locale, string $audience): ?array => ($id === 'f-1' ? ['id' => 'f-1', 'title' => 'Wat past bij u?'] : null)
		);

		$missing = $this->controller()->finder(finder: 'nope');
		$found   = $this->controller()->finder(finder: ' f-1 ');

		$this->assertSame(Http::STATUS_NOT_FOUND, $missing->getStatus());
		$this->assertSame(['error' => 'not_found'], $missing->getData());
		$this->assertSame(['finder' => ['id' => 'f-1', 'title' => 'Wat past bij u?']], $found->getData());
	}//end testAFinderIsReadOrTheSameNotFound()


	/**
	 * A found page is returned as the reader shaped it.
	 *
	 * @return void
	 */
	public function testAFoundPageIsReturnedUnchanged(): void {
		$page = ['title' => 'Over ons', 'body' => ['type' => 'markdown', 'markdown' => '## Hoi']];
		$this->resolver->method('resolve')->willReturn($this->portal());
		$this->reader->method('page')->willReturn($page);

		$this->assertSame($page, $this->controller()->page(route: '/over-ons')->getData());
	}//end testAFoundPageIsReturnedUnchanged()


	/**
	 * The glossary and page listing are portal-scoped.
	 *
	 * @return void
	 */
	public function testListingsAreScopedToTheResolvedPortal(): void {
		$this->resolver->method('resolve')->willReturn($this->portal());
		$this->reader->expects($this->once())
			->method('glossary')
			->with(portal: 'open-tilburg', locale: 'nl', audience: 'anonymous')
			->willReturn([]);
		$this->reader->expects($this->once())
			->method('pages')
			->with(portal: 'open-tilburg', locale: 'nl', audience: 'anonymous')
			->willReturn([]);

		$this->controller()->glossary();
		$this->controller()->pages();
	}//end testListingsAreScopedToTheResolvedPortal()


	/**
	 * The contribution bridge asks for the ANONYMOUS aggregate, and scopes it
	 * to the resolved portal — both halves asserted from one call.
	 *
	 * @return void
	 */
	public function testContributionsAreAnonymousAndScopedToThePortal(): void {
		$this->resolver->method('resolve')->willReturn($this->portal());
		$this->registry = $this->createMock(PortalContributionRegistry::class);
		$this->registry->expects($this->once())
			->method('aggregateAnonymous')
			->willReturn(
				[
					'contributions' => [
						['app' => 'procest', 'label' => 'Zaken'],
						['app' => 'shillinq', 'portals' => ['open-venray']],
					],
				]
			);

		$data = $this->controller()->contributions()->getData();

		$this->assertSame(
			['procest'],
			array_column($data['contributions'], 'app'),
			'the untargeted contribution is kept; the one aimed at another portal is not'
		);
	}//end testContributionsAreAnonymousAndScopedToThePortal()


	/**
	 * A visitor's OWN aggregate must never come from this endpoint. It is
	 * publicly cacheable, so a subject-scoped response here would be pooled
	 * across visitors at the edge — where this installation's logs never look.
	 *
	 * Asserted by the collaborator called, not by inspecting the body: a
	 * `aggregateFor()` that happened to return nothing today would make a
	 * body-only assertion pass while the wrong call was being made.
	 *
	 * @return void
	 */
	public function testTheSubjectScopedAggregateIsNeverServedPublicly(): void {
		$this->resolver->method('resolve')->willReturn($this->portal());
		$this->registry = $this->createMock(PortalContributionRegistry::class);
		$this->registry->expects($this->never())->method('aggregateFor');
		$this->registry->method('aggregateAnonymous')->willReturn(['contributions' => []]);

		$response = $this->controller()->contributions();

		$this->assertStringContainsString(
			'public',
			(string)$response->getHeaders()['Cache-Control'],
			'and the response really is the publicly cacheable kind, so the rule above matters'
		);
	}//end testTheSubjectScopedAggregateIsNeverServedPublicly()


	/**
	 * A provider that throws costs the visitor a section, not the portal.
	 * ADR-046 reaches third-party code through a duck-typed call; treating
	 * that as fatal would let any leaf app take down every portal's content
	 * API.
	 *
	 * @return void
	 */
	public function testAThrowingRegistryDegradesToAnEmptyList(): void {
		$this->resolver->method('resolve')->willReturn($this->portal());
		$this->registry = $this->createMock(PortalContributionRegistry::class);
		$this->registry->method('aggregateAnonymous')
			->willThrowException(new \RuntimeException('provider exploded'));

		$response = $this->controller()->contributions();

		$this->assertSame(Http::STATUS_OK, $response->getStatus());
		$this->assertSame(['contributions' => []], $response->getData());
	}//end testAThrowingRegistryDegradesToAnEmptyList()


	/**
	 * An unresolved portal answers with the SAME 404 as every other content
	 * endpoint — the contribution bridge must not become the one route that
	 * tells a caller whether a host is claimed.
	 *
	 * @return void
	 */
	public function testAnUnresolvedPortalGetsTheSharedNotFound(): void {
		$this->resolver->method('resolve')->willReturn(null);

		$response = $this->controller()->contributions();

		$this->assertSame(Http::STATUS_NOT_FOUND, $response->getStatus());
		$this->assertSame(['error' => 'not_found'], $response->getData());
	}//end testAnUnresolvedPortalGetsTheSharedNotFound()


	/**
	 * A portal fixture that does NOT allow anonymous visitors.
	 *
	 * @param string|null $minTrust The assurance floor, or null for none.
	 *
	 * @return array The portal.
	 */
	private function privatePortal(?string $minTrust = null): array {
		$portal = $this->portal();
		$portal['slug'] = 'open-venray';
		$portal['authentication'] = ['modes' => ['digid']];
		if ($minTrust !== null) {
			$portal['authentication']['minTrust'] = $minTrust;
		}

		return $portal;
	}//end privatePortal()


	/**
	 * A portal that allows no anonymous mode serves no CONTENT anonymously.
	 *
	 * `authentication.modes` was declared, documented, echoed by `site()` and
	 * enforced NOWHERE. Measured on a live rig before this gate existed: a
	 * portal set to `modes: ['digid']` served its menus, its page list and full
	 * page BODIES to an anonymous caller, every one of them HTTP 200.
	 *
	 * Every content endpoint is asserted, not a representative one — the gate
	 * is five separate call sites and a miss on any single one is the whole
	 * leak.
	 *
	 * @return void
	 */
	public function testAPrivatePortalServesNoContentAnonymously(): void {
		$this->resolver->method('resolve')->willReturn($this->privatePortal());
		$controller = $this->controller();

		$responses = [
			'menus'         => $controller->menus(),
			'pages'         => $controller->pages(),
			'page'          => $controller->page(route: '/over-ons'),
			'glossary'      => $controller->glossary(),
			'contributions' => $controller->contributions(),
		];

		foreach ($responses as $name => $response) {
			$this->assertSame(
				Http::STATUS_UNAUTHORIZED,
				$response->getStatus(),
				"{$name} served a private portal's content to an anonymous caller"
			);
			$this->assertSame('authentication_required', $response->getData()['error']);
			// NEVER publicly cacheable: a refusal pooled at a CDN becomes the
			// answer every later visitor gets, including those who signed in.
			$this->assertStringContainsString(
				'no-store',
				$response->getHeaders()['Cache-Control'],
				"{$name} let a refusal become publicly cacheable"
			);
		}
	}//end testAPrivatePortalServesNoContentAnonymously()


	/**
	 * The DOOR stays public even when the rooms are not.
	 *
	 * A visitor to a DigiD-only portal must still be able to load its title,
	 * theme and above all its MODES, or the renderer has nothing to draw a
	 * sign-in door from. Gating `site()` too would make a private portal
	 * unreachable rather than protected — the same reason a login page is
	 * anonymous.
	 *
	 * @return void
	 */
	public function testAPrivatePortalStillPublishesItsSignInDoor(): void {
		$this->resolver->method('resolve')->willReturn($this->privatePortal());

		$response = $this->controller()->site();

		$this->assertSame(Http::STATUS_OK, $response->getStatus());
		$this->assertSame(['digid'], $response->getData()['authentication']['modes']);
	}//end testAPrivatePortalStillPublishesItsSignInDoor()


	/**
	 * A portal with NO authentication block keeps serving publicly.
	 *
	 * The schema's own words: absent or unparseable configuration fails closed
	 * to public READ-ONLY. This is what stops the gate from taking every
	 * existing site off the air the day it ships — an outage filed as a
	 * security fix is how a security fix gets reverted.
	 *
	 * @return void
	 */
	public function testAPortalWithoutAuthenticationStaysPublic(): void {
		$portal = $this->portal();
		unset($portal['authentication']);
		$this->resolver->method('resolve')->willReturn($portal);
		$this->reader->method('menus')->willReturn([]);

		$this->assertSame(Http::STATUS_OK, $this->controller()->menus()->getStatus());
	}//end testAPortalWithoutAuthenticationStaysPublic()


	/**
	 * A real session below the portal's assurance floor is refused — with a
	 * DIFFERENT answer from "no session at all".
	 *
	 * 403 rather than 401 on purpose: the caller did authenticate, so telling
	 * them to authenticate again would loop them through the same means that
	 * just succeeded. The level is the problem and the status has to say so.
	 *
	 * @return void
	 */
	public function testASessionBelowTheTrustFloorIsRefusedAsForbidden(): void {
		$this->resolver->method('resolve')->willReturn($this->privatePortal(minTrust: 'high'));
		$session = $this->createMock(BearerSessionResolver::class);
		$session->method('resolveFromBearer')->willReturn(
			['subjectRef' => 's-1', 'audience' => 'client', 'organisation' => 'org-1', 'trust' => 'low']
		);
		$this->session = $session;

		$response = $this->controller(authorization: 'Bearer real-token')->pages();

		$this->assertSame(Http::STATUS_FORBIDDEN, $response->getStatus());
		$this->assertSame('insufficient_trust', $response->getData()['error']);
	}//end testASessionBelowTheTrustFloorIsRefusedAsForbidden()


	/**
	 * A session that MEETS the floor is served.
	 *
	 * The other half of the pair. Without it, a gate that refused everybody
	 * would pass every assertion above while making the portal unusable — the
	 * failure mode that looks exactly like a working security control.
	 *
	 * @return void
	 */
	public function testASessionMeetingTheTrustFloorIsServed(): void {
		$this->resolver->method('resolve')->willReturn($this->privatePortal(minTrust: 'substantial'));
		$session = $this->createMock(BearerSessionResolver::class);
		$session->method('resolveFromBearer')->willReturn(
			['subjectRef' => 's-1', 'audience' => 'client', 'organisation' => 'org-1', 'trust' => 'high']
		);
		$this->session = $session;
		$this->reader->method('menus')->willReturn([]);

		$response = $this->controller(authorization: 'Bearer real-token')->menus();

		$this->assertSame(Http::STATUS_OK, $response->getStatus());
		// And it must not be poolable across visitors.
		$this->assertStringContainsString('no-store', $response->getHeaders()['Cache-Control']);
	}//end testASessionMeetingTheTrustFloorIsServed()


	/**
	 * A caller without a session on a portal with `minTrust: substantial`
	 * gets no page body: the answer says authentication is required.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portaliq-cms/spec.md
	 */
	public function testAnAnonymousCallerOnASubstantialPortalGetsNoPageBody(): void {
		$this->resolver->method('resolve')->willReturn($this->privatePortal(minTrust: 'substantial'));
		$this->reader->expects($this->never())->method('page');

		$response = $this->controller()->page(route: '/mijn-regelingen');

		$this->assertSame(Http::STATUS_UNAUTHORIZED, $response->getStatus());
		$this->assertSame('authentication_required', $response->getData()['error']);
		$this->assertArrayNotHasKey('body', $response->getData());
		$this->assertStringNotContainsString('Uw regelingen', json_encode($response->getData()));
	}//end testAnAnonymousCallerOnASubstantialPortalGetsNoPageBody()


	/**
	 * A resident whose session is exactly at the portal's floor reads the
	 * page: `substantial` meets `minTrust: substantial`.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portaliq-cms/spec.md
	 */
	public function testASessionExactlyAtTheTrustFloorReadsThePage(): void {
		$this->resolver->method('resolve')->willReturn($this->privatePortal(minTrust: 'substantial'));
		$session = $this->createMock(BearerSessionResolver::class);
		$session->method('resolveFromBearer')->willReturn(
			['subjectRef' => 's-1', 'audience' => 'client', 'organisation' => 'org-1', 'trust' => 'substantial']
		);
		$this->session = $session;
		$this->reader->method('page')->willReturn(['id' => 'p1', 'route' => '/mijn-regelingen', 'body' => 'Uw regelingen']);

		$response = $this->controller(authorization: 'Bearer real-token')->page(route: '/mijn-regelingen');

		$this->assertSame(Http::STATUS_OK, $response->getStatus());
		$this->assertStringContainsString('Uw regelingen', json_encode($response->getData()));
	}//end testASessionExactlyAtTheTrustFloorReadsThePage()


	/**
	 * The site record carries the resolved measurement block and the
	 * absolute collector URL (portal-traffic-analytics), so a client on
	 * another origin sends only what the portal asked for and knows where
	 * to post. Defaults are filled in: a portal with no traffic block at all
	 * is served `enabled: false` rather than nothing.
	 *
	 * @return void
	 */
	public function testTheSiteRecordCarriesTheMeasurementConfigurationAndTheCollector(): void {
		$portal = $this->portal();
		$portal['traffic'] = ['enabled' => true, 'events' => ['page_view', 'scroll', 'not-a-thing']];
		$this->resolver->method('resolve')->willReturn($portal);

		$data = $this->controller()->site()->getData();

		$this->assertTrue($data['traffic']['enabled']);
		$this->assertSame(['page_view', 'scroll'], $data['traffic']['events'], 'an unknown event is dropped, not served');
		$this->assertSame(30, $data['traffic']['sessionTimeoutMinutes']);
		$this->assertFalse($data['traffic']['persistClientId'], 'cookieless by default');
		$this->assertArrayHasKey('sensitive', $data['traffic']);
		$this->assertSame('https://portaal.example/index.php/apps/portaliq/api/traffic', $data['collector']);
	}//end testTheSiteRecordCarriesTheMeasurementConfigurationAndTheCollector()


	/**
	 * A portal that never configured measurement is served an explicit
	 * `enabled: false`: the client must be told, not left to guess.
	 *
	 * @return void
	 */
	public function testAnUnconfiguredPortalIsServedAsNotMeasuring(): void {
		$this->resolver->method('resolve')->willReturn($this->portal());

		$data = $this->controller()->site()->getData();

		$this->assertFalse($data['traffic']['enabled']);
	}//end testAnUnconfiguredPortalIsServedAsNotMeasuring()

	/**
	 * REQ-PFS-CONTENT-001: the search reads inside documents unless the
	 * portal switched it off, and the site record says which.
	 *
	 * @return void
	 */
	public function testTheSiteRecordSaysWhetherSearchReadsInsideDocuments(): void {
		$this->resolver->method('resolve')->willReturn($this->portal());
		$this->assertTrue($this->controller()->site()->getData()['searchInsideDocuments'], 'on by default');
	}//end testTheSiteRecordSaysWhetherSearchReadsInsideDocuments()


	/**
	 * The assistant widget is offered only when the portal enabled it AND hermiq's
	 * entry point answers (search-assistant-from-public-content REQ-SAP-006).
	 *
	 * @return void
	 *
	 * @spec openspec/changes/archive/2026-11-29-search-assistant-from-public-content/tasks.md#t05
	 */
	public function testTheSiteRecordOffersTheAssistantOnlyWhenEnabledAndAvailable(): void {
		$portal                = $this->portal();
		$portal['assistant']   = ['enabled' => true];
		$this->resolver->method('resolve')->willReturn($portal);
		$available = $this->createMock(PublicAssistantChannel::class);
		$available->method('isAvailable')->willReturn(true);
		$missing = $this->createMock(PublicAssistantChannel::class);
		$missing->method('isAvailable')->willReturn(false);

		$this->assertTrue($this->controller(assistant: $available)->site()->getData()['assistantEnabled']);
		$this->assertFalse($this->controller(assistant: $missing)->site()->getData()['assistantEnabled'], 'hermiq is not there');
		$this->assertFalse($this->controller()->site()->getData()['assistantEnabled'], 'no channel at all');
	}//end testTheSiteRecordOffersTheAssistantOnlyWhenEnabledAndAvailable()


	/**
	 * A portal that did not enable it is served false, even with hermiq there.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/archive/2026-11-29-search-assistant-from-public-content/tasks.md#t05
	 */
	public function testAPortalThatDidNotEnableTheAssistantGetsNone(): void {
		$this->resolver->method('resolve')->willReturn($this->portal());
		$available = $this->createMock(PublicAssistantChannel::class);
		$available->method('isAvailable')->willReturn(true);

		$this->assertFalse($this->controller(assistant: $available)->site()->getData()['assistantEnabled']);
	}//end testAPortalThatDidNotEnableTheAssistantGetsNone()


	/**
	 * A portal that set it to false is served false.
	 *
	 * @return void
	 */
	public function testAPortalCanSwitchSearchInsideDocumentsOff(): void {
		$portal = $this->portal();
		$portal['searchInsideDocuments'] = false;
		$this->resolver->method('resolve')->willReturn($portal);

		$this->assertFalse($this->controller()->site()->getData()['searchInsideDocuments']);
	}//end testAPortalCanSwitchSearchInsideDocumentsOff()


	/**
	 * PtForm: the site record carries the portal's form layout, empty when the
	 * portal sets none so the site falls back to steps.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/site-forms/spec.md#requirement-a-site-form-may-be-presented-in-steps-on-one-page-or-compact
	 */
	public function testTheSiteRecordCarriesThePortalFormPresentation(): void {
		$portal = $this->portal();
		$this->resolver->method('resolve')->willReturn($portal);
		$this->assertSame('', $this->controller()->site()->getData()['formPresentation'], 'none set');
	}//end testTheSiteRecordCarriesThePortalFormPresentation()


	/**
	 * A portal that sets a form layout is served that layout.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/site-forms/spec.md#requirement-a-site-form-may-be-presented-in-steps-on-one-page-or-compact
	 */
	public function testAPortalThatSetsAFormPresentationIsServedIt(): void {
		$portal = $this->portal();
		$portal['formPresentation'] = 'one-page';
		$this->resolver->method('resolve')->willReturn($portal);

		$this->assertSame('one-page', $this->controller()->site()->getData()['formPresentation']);
	}//end testAPortalThatSetsAFormPresentationIsServedIt()


	/**
	 * Both publication features are off on a new portal; switched on, the
	 * site record says so, and never names the owner
	 * (publication-error-reports-and-withheld-notices REQ-PER-001, REQ-PER-003).
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-federated-search/spec.md#requirement-error-reports-are-opt-in-and-need-a-named-owner-req-per-001
	 */
	public function testTheSiteRecordSaysWhichPublicationFeaturesAreOn(): void {
		$on                                = $this->portal();
		$on['publicationErrorReports']     = true;
		$on['publicationErrorReportOwner'] = 'woo-redactie';
		$on['showWithheldNotices']         = true;
		$this->resolver->method('resolve')->willReturnOnConsecutiveCalls($this->portal(), $on);

		$this->assertSame(['errorReports' => false, 'withheldNotices' => false], $this->controller()->site()->getData()['publications']);
		$data = $this->controller()->site()->getData();
		$this->assertSame(['errorReports' => true, 'withheldNotices' => true], $data['publications']);
		$this->assertStringNotContainsString('woo-redactie', (string)json_encode($data));
	}//end testTheSiteRecordSaysWhichPublicationFeaturesAreOn()

	/**
	 * REQ-PWR-001: a portal offering the account route is served the address of
	 * Nextcloud's login page with a way back; one that does not is served none.
	 *
	 * @return void
	 */
	public function testALostPasswordAddressIsServedOnlyWithTheAccountRoute(): void {
		$withAccount = $this->portal();
		$withAccount['authentication'] = ['modes' => ['nextcloud']];
		$this->resolver->method('resolve')->willReturn($withAccount);
		$url = $this->controller()->site()->getData()['lostPasswordUrl'];
		$this->assertStringStartsWith('https://portaal.example/index.php/login?redirect_url=', $url);
		$this->assertStringContainsString(rawurlencode('session/nextcloud?portal=open-tilburg'), $url);
	}//end testALostPasswordAddressIsServedOnlyWithTheAccountRoute()


	/**
	 * A DigiD-only portal gets no address.
	 *
	 * @return void
	 */
	public function testADigidOnlyPortalIsServedNoLostPasswordAddress(): void {
		$digid = $this->portal();
		$digid['authentication'] = ['modes' => ['digid']];
		$this->resolver->method('resolve')->willReturn($digid);

		$this->assertSame('', $this->controller()->site()->getData()['lostPasswordUrl']);
	}//end testADigidOnlyPortalIsServedNoLostPasswordAddress()

	/**
	 * A real registration door on an instance whose registration app is
	 * enabled and fills the group `inwoners`.
	 *
	 * @return NextcloudRegistrationDoor
	 */
	private function registrationDoor(): NextcloudRegistrationDoor {
		$apps = $this->createMock(IAppManager::class);
		$apps->method('isEnabledForAnyone')->willReturn(true);
		$appConfig = $this->createMock(IAppConfig::class);
		$appConfig->method('getValueString')->willReturn('inwoners');
		$urls = $this->createMock(IURLGenerator::class);
		$urls->method('linkToRouteAbsolute')->willReturnCallback(
			static fn (string $route): string => 'https://portaal.example/index.php/route/' . $route
		);

		return new NextcloudRegistrationDoor(
			$apps,
			$appConfig,
			$urls,
			$this->createMock(IGroupManager::class),
			$this->createMock(PublishedPortals::class)
		);
	}//end registrationDoor()

	/**
	 * REQ-NCL-005: a portal offering the account route and naming the group
	 * the registration app fills is served the registration form's address.
	 *
	 * @return void
	 */
	public function testARegistrationAddressIsServedForAPortalWithResidents(): void {
		$portal = $this->portal();
		$portal['authentication'] = ['modes' => ['nextcloud'], 'registration' => ['residentGroup' => 'inwoners']];
		$this->resolver->method('resolve')->willReturn($portal);
		$this->registrationDoor = $this->registrationDoor();

		$this->assertSame(
			'https://portaal.example/index.php/route/registration.register.showEmailForm',
			$this->controller()->site()->getData()['registerUrl']
		);
	}//end testARegistrationAddressIsServedForAPortalWithResidents()

	/**
	 * REQ-NCL-005 and REQ-IWI-014: an e-mail-link portal naming the same group
	 * is served no registration address; neither is a portal naming none.
	 *
	 * @return void
	 */
	public function testAnEmailLinkPortalIsServedNoRegistrationAddress(): void {
		$portal = $this->portal();
		$portal['authentication'] = ['modes' => ['email-link'], 'registration' => ['residentGroup' => 'inwoners', 'policy' => 'activation']];
		$this->resolver->method('resolve')->willReturn($portal);
		$this->registrationDoor = $this->registrationDoor();

		$this->assertSame('', $this->controller()->site()->getData()['registerUrl']);
	}//end testAnEmailLinkPortalIsServedNoRegistrationAddress()

	/**
	 * Without a resident group the account route alone opens no registration.
	 *
	 * @return void
	 */
	public function testAnAccountRouteWithoutAResidentGroupIsServedNoRegistrationAddress(): void {
		$portal = $this->portal();
		$portal['authentication'] = ['modes' => ['nextcloud']];
		$this->resolver->method('resolve')->willReturn($portal);
		$this->registrationDoor = $this->registrationDoor();

		$this->assertSame('', $this->controller()->site()->getData()['registerUrl']);
	}//end testAnAccountRouteWithoutAResidentGroupIsServedNoRegistrationAddress()


	/**
	 * A closed portal with a header menu and a footer that links to its privacy page.
	 *
	 * @return void
	 */
	private function closedPortal(): void {
		$this->resolver->method('resolve')->willReturn([...$this->portal(), 'closed' => true]);
		$this->reader->method('menus')->willReturn(
			[
				['title' => 'Hoofdmenu', 'position' => 0, 'items' => [['link' => '/pakketten']]],
				['title' => 'Over deze website', 'position' => 1, 'items' => [['link' => '/privacy']]],
			]
		);
		$this->userSession = $this->createMock(IUserSession::class);
		$this->userSession->method('getUser')->willReturn(null);
	}//end closedPortal()


	/**
	 * A closed portal refuses a signed-out caller its start, server side.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-scoping-and-auth/spec.md#requirement-a-portal-may-be-closed-to-signed-out-visitors
	 */
	public function testAClosedPortalRefusesASignedOutCallerItsStart(): void {
		$this->closedPortal();
		$this->reader->expects($this->never())->method('page');

		$response = $this->controller()->page(route: '/');

		$this->assertSame(401, $response->getStatus());
		$this->assertSame('authentication_required', $response->getData()['error']);
		$this->assertSame(['public'], $response->getData()['authentication']['modes']);
	}//end testAClosedPortalRefusesASignedOutCallerItsStart()


	/**
	 * The page its footer links to stays public, and is never kept by a shared cache.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-scoping-and-auth/spec.md#requirement-a-portal-may-be-closed-to-signed-out-visitors
	 */
	public function testAClosedPortalServesItsFooterPagesSignedOut(): void {
		$this->closedPortal();
		$this->reader->method('page')->willReturn(['id' => 'p1', 'route' => '/privacy']);

		$response = $this->controller()->page(route: 'privacy');

		$this->assertSame(200, $response->getStatus());
		$this->assertSame('private, no-store', $response->getHeaders()['Cache-Control']);
	}//end testAClosedPortalServesItsFooterPagesSignedOut()


	/**
	 * Signed out, a closed portal's menus are its footer and its page list its public pages.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-scoping-and-auth/spec.md#requirement-a-portal-may-be-closed-to-signed-out-visitors
	 */
	public function testAClosedPortalShowsASignedOutCallerOnlyItsFooter(): void {
		$this->closedPortal();
		$this->reader->method('pages')->willReturn([['route' => '/'], ['route' => '/privacy']]);

		$menus = $this->controller()->menus()->getData()['menus'];
		$pages = $this->controller()->pages()->getData()['pages'];

		$this->assertSame(['Over deze website'], array_column($menus, 'title'));
		$this->assertSame([['route' => '/privacy']], $pages);
	}//end testAClosedPortalShowsASignedOutCallerOnlyItsFooter()


	/**
	 * Signed out, the other content reads of a closed portal answer the gate's 401.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-scoping-and-auth/spec.md#requirement-a-portal-may-be-closed-to-signed-out-visitors
	 */
	public function testAClosedPortalRefusesASignedOutCallerItsGlossary(): void {
		$this->closedPortal();

		$this->assertSame(401, $this->controller()->glossary()->getStatus());
	}//end testAClosedPortalRefusesASignedOutCallerItsGlossary()


	/**
	 * With a session the closed portal reads as an open one.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-scoping-and-auth/spec.md#requirement-a-portal-may-be-closed-to-signed-out-visitors
	 */
	public function testAClosedPortalReadsAsOpenWithASession(): void {
		$this->closedPortal();
		$this->session = $this->createMock(BearerSessionResolver::class);
		$this->session->method('resolveFromBearer')->willReturn(['sub' => 'client-1', 'trust' => 'low']);
		$this->reader->method('page')->willReturn(['id' => 'p1', 'route' => '/']);

		$controller = $this->controller(authorization: 'Bearer good');

		$this->assertSame(200, $controller->page(route: '/')->getStatus());
		$this->assertCount(2, $controller->menus()->getData()['menus']);
	}//end testAClosedPortalReadsAsOpenWithASession()

}//end class
