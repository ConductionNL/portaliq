<?php

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service;

use OCA\Portaliq\Service\Cms\InstallOffer;
use OCA\Portaliq\Service\Cms\SiteHead;
use OCA\Portaliq\Service\Cms\SiteCreator;
use OCA\Portaliq\Service\Cms\SiteIcon;
use OCA\Portaliq\Kernel\Contracts\SiteOrganisationInterface;
use OCA\Portaliq\Service\PortalNoticeReader;
use OCA\Portaliq\Service\PortalResolver;
use OCA\Portaliq\Service\PortalRuntimeConfigResolver;
use OCA\Portaliq\Service\PortalThemeResolver;
use OCA\Portaliq\Service\PortalTokenCss;
use OCA\Portaliq\Service\RequestedPortal;
use OCA\Portaliq\Service\SiteAddressing;
use OCA\Portaliq\Service\SiteDressing;
use OCA\Portaliq\Service\SiteShell;
use OCA\Portaliq\Service\SiteShellRequest;
use OCA\Portaliq\Service\SiteShellTheme;
use OCA\Portaliq\Service\Theme\PortalHouseStyle;
use OCA\Portaliq\Service\Theme\PortalThemeParents;
use OCP\IConfig;
use OCP\IRequest;
use OCP\IUser;
use OCP\IUserSession;
use OCP\L10N\IFactory;
use OCP\IURLGenerator;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * The server-rendered shell params: slug, theme, sign-in, notices, locale, head.
 */
#[CoversClass(SiteShell::class)]
#[CoversClass(SiteShellTheme::class)]
#[CoversClass(SiteShellRequest::class)]
#[CoversClass(SiteDressing::class)]
#[UsesClass(InstallOffer::class)]
#[UsesClass(SiteAddressing::class)]
#[UsesClass(SiteCreator::class)]
#[UsesClass(PortalThemeParents::class)]
#[UsesClass(PortalHouseStyle::class)]
#[UsesClass(PortalTokenCss::class)]
#[UsesClass(RequestedPortal::class)]
#[\PHPUnit\Framework\Attributes\UsesClass(\OCA\Portaliq\Service\RequestLocale::class)]
class SiteShellTest extends TestCase {
	/**
	 * Build the shell over doubles.
	 *
	 * @param array<string, mixed> $params Request params.
	 * @param string               $accept Accept-Language header.
	 * @param array|null           $portal The resolved portal.
	 * @param bool                 $resolverThrows Whether resolve() throws.
	 * @param bool                 $orgThrows Whether the organisation lookup throws.
	 * @param array<string, string> $headers Other request headers, by name.
	 * @param array<string, string>|null $houseConfig App config as `<app>.<key>` => value, for the house style; null leaves it out.
	 * @param string[]              $heroSets The sets that declare a hero ground of their own.
	 *
	 * @return array{0: SiteShell, 1: array<string, \PHPUnit\Framework\MockObject\MockObject>}
	 */
	private function shell(array $params, string $accept, ?array $portal, bool $resolverThrows=false, bool $orgThrows=false, array $headers=[], ?SiteIcon $siteIcon=null, ?SiteOrganisationInterface $organisation=null, ?array $houseConfig=null, array $heroSets=[], bool $noticesThrow=false, ?SiteDressing $dressing=null): array {
		$request = $this->createMock(IRequest::class);
		$request->method('getParam')->willReturnCallback(static fn (string $key, $default = null) => ($params[$key] ?? $default));
		$request->method('getHeader')->willReturnCallback(static fn (string $name): string => ($name === 'Accept-Language' ? $accept : ($headers[$name] ?? '')));

		$resolver = $this->createMock(PortalResolver::class);
		if ($resolverThrows === true) {
			$resolver->method('resolve')->willThrowException(new \RuntimeException('down'));
		} else {
			$resolver->method('resolve')->willReturn($portal);
		}

		if ($orgThrows === true) {
			$resolver->method('resolveByOrganisation')->willThrowException(new \RuntimeException('x'));
		} else {
			$resolver->method('resolveByOrganisation')->willReturn(['slug' => 'by-org']);
		}

		$resolver->method('localeFor')->willReturnCallback(static fn (?array $p, string $l): string => $l);
		$resolver->method('chosenLocaleFor')->willReturnCallback(static fn (?array $p, string $l): string => $l);

		$theme = $this->createMock(PortalThemeResolver::class);
		$theme->method('stylesheetFor')->willReturnCallback(static fn (string $t): ?string => ($t === 'child' ? '/css/child.css' : ($t === 'base' ? '/css/base.css' : null)));
		$theme->method('nldsStylesheetFor')->willReturn('/css/nlds.css');
		$theme->method('catalogue')->willReturn([['id' => 'child', 'extends' => 'base'], ['id' => 'base']]);
		$theme->method('shippedStylesheets')->willReturn(['bridge' => '/b.css', 'fonts' => '/f.css']);
		$theme->method('darkStylesheetFor')->willReturnCallback(static fn (string $t): ?string => ($t === 'child' ? 'tokens/dark/child' : null));
		$theme->method('logoFileFor')->willReturnCallback(static fn (string $t, string $v = ''): ?string => ($v === 'emblem' ? null : 'img/' . $t . $v . '.svg'));
		$theme->method('themeAppId')->willReturn('nldesign');
		// The sets in $heroSets draw their own light hero; others the primary band.
		$theme->method('tokenValuesFor')->willReturnCallback(static fn (string $t): array => (in_array($t, $heroSets, true) ? ['--nldesign-hero-background-color' => '#EAF0F7'] : ['--nldesign-color-primary' => '#154273']));

		$urls = $this->createMock(IURLGenerator::class);
		$urls->method('linkToRoute')->willReturn('/api/site');
		$urls->method('linkToRouteAbsolute')->willReturn('https://x/site');
		$urls->method('linkTo')->willReturnCallback(static fn (string $app, string $file): string => '/apps/' . $app . '/' . $file);

		$head = $this->createMock(SiteHead::class);
		$head->method('for')->willReturn(['title' => 'Head']);
		$notices = $this->createMock(PortalNoticeReader::class);
		if ($noticesThrow === true) {
			$notices->method('active')->willThrowException(new \RuntimeException('notices down'));
		} else {
			$notices->method('active')->willReturn([['id' => 'n1']]);
		}
		$config = $this->createMock(PortalRuntimeConfigResolver::class);
		$config->method('resolvePortal')->willReturn($portal);
		$config->method('runtimeConfigFor')->willReturn(['devLogin' => true, 'silentSignIn' => 'digid', 'waysIn' => ['digid']]);

		// The theme app's active set and this app's follow switch, when given.
		$houseStyle = null;
		if ($houseConfig !== null) {
			$appConfig = $this->createMock(IConfig::class);
			$appConfig->method('getAppValue')->willReturnCallback(
				static fn (string $app, string $key, string $default): string => (string)($houseConfig[$app.'.'.$key] ?? $default)
			);
			$houseStyle = new PortalHouseStyle(resolver: $theme, config: $appConfig);
		}

		$shell = new SiteShell($request, $resolver, $theme, $urls, $head, $notices, $config, $siteIcon, ($dressing ?? new SiteDressing($organisation, $houseStyle)));

		return [$shell, ['resolver' => $resolver, 'notices' => $notices]];
	}//end shell()

	/**
	 * The portal the site names in its header alone is the requested portal.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/site-portal-parity/spec.md#requirement-old-portal-links-must-land-on-the-site-req-srp-048
	 */
	public function testTheSiteHeaderNamesTheRequestedPortal(): void {
		[$shell] = $this->shell([], 'nl', ['slug' => 'zuid'], headers: ['X-Portaliq-Portal' => 'zuid']);

		$this->assertSame('zuid', $shell->requestedPortalSlug());
	}//end testTheSiteHeaderNamesTheRequestedPortal()

	/**
	 * A resolved themed portal fills every template parameter.
	 *
	 * @return void
	 */
	public function testTemplateParamsForThemedPortal(): void {
		[$shell] = $this->shell(['portal' => 'zuid', 'route' => '/x'], 'nl-NL,nl;q=0.9', ['slug' => 'zuid', 'title' => 'Zuid', 'theme' => 'child', 'tokens' => ['--utrecht-color' => '#112233', '--bad-x' => '#fff'], 'tokensDark' => ['--nldesign-color-page-background' => '#0a172f']]);

		$params = $shell->templateParams();

		$this->assertSame('zuid', $params['portalConfig']['portal']);
		$this->assertSame('/api/site', $params['portalConfig']['apiBase']);
		$this->assertSame('zuid', $params['portalConfig']['resolvedPortal']);
		$this->assertSame('Zuid', $params['portalConfig']['title']);
		$this->assertSame([['id' => 'n1']], $params['portalConfig']['portalNotices']);
		$this->assertTrue($params['portalConfig']['signin']['devLogin']);
		$this->assertSame('digid', $params['portalConfig']['signin']['silentSignIn']);
		$this->assertSame('', $params['portalConfig']['signin']['audience']);
		$this->assertSame('/css/child.css', $params['themeStylesheet']);
		$this->assertSame(['/css/base.css'], $params['themeParents']);
		$this->assertStringContainsString('#112233', $params['themeTokenCss']);
		$this->assertStringContainsString('body[data-theme-dark]{--nldesign-color-page-background:#0a172f}', $params['themeTokenCss']);
		$this->assertSame('/css/nlds.css', $params['nldsStylesheet']);
		$this->assertSame('nl-NL', $params['locale']);
		$this->assertSame(['title' => 'Head'], $params['head']);
		$this->assertSame('/apps/nldesign/img/child.cssdark.svg', $params['themeAppSheets']['logoInverse']);
		$this->assertSame('', $params['themeAppSheets']['emblem']);
		$this->assertSame('/b.css', $params['themeAppSheets']['bridge']);
		$this->assertSame('tokens/dark/child', $params['themeAppSheets']['dark']);
		$this->assertSame('/apps/nldesign/img/child.css.svg', $params['themeLogoUrl']);
		$this->assertFalse($params['portalConfig']['closed']);
	}//end testTemplateParamsForThemedPortal()

	/**
	 * The page config carries the signed-in reader's language, so the site never asks the instance for it.
	 *
	 * @return void
	 */
	public function testThePageConfigCarriesTheReadersLanguage(): void {
		$user    = $this->createMock(IUser::class);
		$session = $this->createMock(IUserSession::class);
		$session->method('getUser')->willReturn($user);
		$l10n = $this->createMock(IFactory::class);
		$l10n->method('getUserLanguage')->with($user)->willReturn('de');

		[$signedIn] = $this->shell([], 'nl', ['slug' => 'zuid'], dressing: new SiteDressing(userSession: $session, l10nFactory: $l10n));
		$this->assertSame('de', $signedIn->templateParams()['portalConfig']['userLanguage']);

		$guest = $this->createMock(IUserSession::class);
		$guest->method('getUser')->willReturn(null);
		[$signedOut] = $this->shell([], 'nl', ['slug' => 'zuid'], dressing: new SiteDressing(userSession: $guest, l10nFactory: $l10n));
		$this->assertSame('', $signedOut->templateParams()['portalConfig']['userLanguage']);

		[$unwired] = $this->shell([], 'nl', ['slug' => 'zuid']);
		$this->assertArrayNotHasKey('userLanguage', $unwired->templateParams()['portalConfig']);
	}//end testThePageConfigCarriesTheReadersLanguage()

	/**
	 * The page config says a closed portal is closed before any read, and only a literal true
	 * closes it; a request that resolves to no portal is not closed.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-scoping-and-auth/spec.md#requirement-a-closed-portal-paints-once
	 */
	public function testThePageConfigSaysWhetherThePortalIsClosed(): void {
		[$closed] = $this->shell([], 'nl', ['slug' => 'mijn', 'closed' => true]);
		$this->assertTrue($closed->templateParams()['portalConfig']['closed']);

		[$truthy] = $this->shell([], 'nl', ['slug' => 'mijn', 'closed' => 'yes']);
		$this->assertFalse($truthy->templateParams()['portalConfig']['closed']);

		[$none] = $this->shell([], 'nl', null);
		$this->assertFalse($none->templateParams()['portalConfig']['closed']);
	}//end testThePageConfigSaysWhetherThePortalIsClosed()

	/**
	 * The page config offers the install only to a portal that turned it on, and only a literal
	 * true does; a portal without the setting and a request that resolves to no portal offer none.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/install-offer-is-opt-in/specs/site-portal-parity/spec.md#scenario-a-portal-that-has-not-opted-in-never-offers-an-install
	 * @spec openspec/changes/install-offer-is-opt-in/specs/site-portal-parity/spec.md#scenario-a-portal-that-opts-in-keeps-the-dismissible-offer
	 */
	public function testThePageConfigOffersTheInstallOnlyWhenThePortalOptsIn(): void {
		[$on] = $this->shell([], 'nl', ['slug' => 'mijn', 'installOffer' => true]);
		$this->assertTrue($on->templateParams()['portalConfig']['installOffer']);

		[$default] = $this->shell([], 'nl', ['slug' => 'mijn']);
		$this->assertFalse($default->templateParams()['portalConfig']['installOffer']);

		[$truthy] = $this->shell([], 'nl', ['slug' => 'mijn', 'installOffer' => 'yes']);
		$this->assertFalse($truthy->templateParams()['portalConfig']['installOffer']);

		[$none] = $this->shell([], 'nl', null);
		$this->assertFalse($none->templateParams()['portalConfig']['installOffer']);
	}//end testThePageConfigOffersTheInstallOnlyWhenThePortalOptsIn()

	/**
	 * The page config names the ground a closed portal's first frame stands
	 * on: the panel's colour for a full-bleed sign-in, the sign-in ground for
	 * any other closed sign-in, nothing for an open portal (closed-portal A5).
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-scoping-and-auth/spec.md#requirement-a-closed-portal-paints-once
	 */
	public function testThePageConfigNamesTheClosedPortalsFirstGround(): void {
		$fullBleed = ['signInPage' => ['layout' => 'split', 'panel' => ['layout' => 'fullBleed']]];
		[$panel] = $this->shell([], 'nl', ['slug' => 'mijn', 'closed' => true, 'authentication' => $fullBleed]);
		$this->assertSame('panel', $panel->templateParams()['portalConfig']['closedGround']);

		$half = ['signInPage' => ['layout' => 'split', 'panel' => []]];
		[$ground] = $this->shell([], 'nl', ['slug' => 'mijn', 'closed' => true, 'authentication' => $half]);
		$this->assertSame('ground', $ground->templateParams()['portalConfig']['closedGround']);

		[$open] = $this->shell([], 'nl', ['slug' => 'mijn', 'authentication' => $fullBleed]);
		$this->assertSame('', $open->templateParams()['portalConfig']['closedGround']);

		[$none] = $this->shell([], 'nl', null);
		$this->assertSame('', $none->templateParams()['portalConfig']['closedGround']);
	}//end testThePageConfigNamesTheClosedPortalsFirstGround()

	/**
	 * The template gets the serving portal's own tab icon (portal-identity-from-the-admin REQ-PIA-002).
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-site-head-and-the-hero-use-the-portals-images-req-pia-002
	 */
	public function testTheTemplateGetsThePortalsOwnIcon(): void {
		$portal = ['slug' => 'zuid', 'favicon' => 'media:fav'];
		$icon = $this->createMock(SiteIcon::class);
		$icon->expects($this->once())->method('forPortal')->with($portal)->willReturn('https://zuid.nl/media/fav');
		[$shell] = $this->shell(['portal' => 'zuid'], 'nl', $portal, siteIcon: $icon);

		$this->assertSame('https://zuid.nl/media/fav', $shell->templateParams()['portalIcon']);
	}//end testTheTemplateGetsThePortalsOwnIcon()

	/**
	 * Without an icon service, or when the portal cannot be resolved, the template falls back to the theme.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-site-head-and-the-hero-use-the-portals-images-req-pia-002
	 */
	public function testNoPortalIconLeavesItToTheTheme(): void {
		[$withoutService] = $this->shell(['portal' => 'zuid'], 'nl', ['slug' => 'zuid', 'favicon' => 'media:fav']);
		$this->assertSame('', $withoutService->templateParams()['portalIcon']);

		$icon = $this->createMock(SiteIcon::class);
		$icon->expects($this->never())->method('forPortal');
		[$failing] = $this->shell(['portal' => 'zuid'], 'nl', null, resolverThrows: true, siteIcon: $icon);
		$this->assertSame('', $failing->templateParams()['portalIcon']);
	}//end testNoPortalIconLeavesItToTheTheme()

	/**
	 * The head's creator names the portal's organisation and its type, and is
	 * empty when the portal cannot be resolved (REQ-PIA-003).
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-portal-names-its-organisation-type-from-tooi-req-pia-003
	 */
	public function testTheHeadNamesTheCreatorAndItsType(): void {
		$portal = ['slug' => 'noord', 'title' => 'Mijn Noord', 'organisation' => 'hhn', 'organisationTypeLabel' => 'waterschap'];
		$organisation = $this->createMock(SiteOrganisationInterface::class);
		$organisation->expects($this->once())->method('forPortal')->with($portal)->willReturn(['id' => 'o1', 'name' => 'Hoogheemraadschap Noord']);
		[$shell] = $this->shell(['portal' => 'noord'], 'nl', $portal, organisation: $organisation);
		$this->assertSame('Hoogheemraadschap Noord (waterschap)', $shell->templateParams()['creator']);

		[$failing] = $this->shell(['portal' => 'noord'], 'nl', null, resolverThrows: true, organisation: $organisation);
		$this->assertSame('', $failing->templateParams()['creator']);
	}//end testTheHeadNamesTheCreatorAndItsType()

	/**
	 * No portal means empty theme output, a default locale and no notices.
	 *
	 * @return void
	 */
	public function testTemplateParamsWithoutPortal(): void {
		[$shell, $mocks] = $this->shell([], '', null);
		$mocks['notices']->expects($this->never())->method('active');

		$params = $shell->templateParams();

		$this->assertSame('', $params['portalConfig']['resolvedPortal']);
		$this->assertSame('', $params['portalConfig']['title']);
		$this->assertSame([], $params['portalConfig']['portalNotices']);
		$this->assertSame('', $params['themeStylesheet']);
		$this->assertSame([], $params['themeParents']);
		$this->assertSame('', $params['themeTokenCss']);
		$this->assertSame('', $params['nldsStylesheet']);
		$this->assertSame('', $params['themeLogoUrl']);
		$this->assertSame('', $params['themeAppSheets']['bridge']);
		$this->assertSame('nl', $params['locale']);
	}//end testTemplateParamsWithoutPortal()

	/**
	 * A failing resolver degrades to empty values instead of throwing.
	 *
	 * @return void
	 */
	public function testResolverFailureDegrades(): void {
		[$shell] = $this->shell(['org' => 'acme'], 'en;q=0.8', null, true);

		$params = $shell->templateParams();

		$this->assertSame('', $params['portalConfig']['resolvedPortal']);
		$this->assertSame('', $params['portalConfig']['title']);
		$this->assertSame('', $params['themeStylesheet']);
		$this->assertSame('', $params['nldsStylesheet']);
		$this->assertSame([], $params['themeParents']);
		$this->assertSame('en', $params['locale']);
	}//end testResolverFailureDegrades()

	/**
	 * A language chosen with the site's switch (`?lang=`) wins over the browser's and is passed on as chosen.
	 *
	 * @return void
	 */
	public function testAChosenLanguageWinsOverTheBrowser(): void {
		[$shell] = $this->shell(['lang' => ' EN '], 'nl-NL', ['slug' => 'zuiddrecht']);
		$this->assertSame('en', $shell->templateParams()['locale']);

		[$malformed] = $this->shell(['lang' => 'en"><script>'], 'nl-NL', ['slug' => 'zuiddrecht']);
		$this->assertSame('nl-NL', $malformed->templateParams()['locale']);
	}//end testAChosenLanguageWinsOverTheBrowser()

	/**
	 * The slug comes from `portal`, else from the organisation, and is cached.
	 *
	 * @return void
	 */
	public function testRequestedPortalSlug(): void {
		[$byOrg] = $this->shell(['org' => 'acme'], '', null);
		$this->assertSame('by-org', $byOrg->requestedPortalSlug());
		$this->assertSame('by-org', $byOrg->requestedPortalSlug());

		[$direct] = $this->shell(['portal' => ' zuid ', 'org' => 'acme'], '', null);
		$this->assertSame('zuid', $direct->requestedPortalSlug());

		[$none] = $this->shell([], '', null);
		$this->assertSame('', $none->requestedPortalSlug());
	}//end testRequestedPortalSlug()

	/**
	 * Organisation lookup failing leaves the slug empty.
	 *
	 * @return void
	 */
	public function testOrganisationLookupFailure(): void {
		[$shell] = $this->shell(['org' => 'acme'], '', null, false, true);
		$this->assertSame('', $shell->requestedPortalSlug());
	}//end testOrganisationLookupFailure()
	/**
	 * A portal that follows the house style links the theme app's active set,
	 * its logo, and none of its own token overrides.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-portal-follows-the-instances-house-style-req-phs-001
	 */
	public function testTheSiteWearsTheHouseStyleWhenThePortalFollowsIt(): void {
		$portal = ['slug' => 'zuid', 'theme' => 'base', 'tokens' => ['--nldesign-color-primary' => '#123456']];

		[$own] = $this->shell([], 'nl', $portal);
		$ownParams = $own->templateParams();
		$this->assertSame('/css/base.css', $ownParams['themeStylesheet']);

		[$following] = $this->shell([], 'nl', $portal, houseConfig: ['nldesign.token_set' => 'child', 'portaliq.theme_follows_house_style' => '1']);
		$params = $following->templateParams();
		$this->assertSame('/css/child.css', $params['themeStylesheet']);
		$this->assertSame('/apps/nldesign/img/child.css.svg', $params['themeLogoUrl']);
		$this->assertSame('', $params['themeTokenCss']);
		$this->assertSame('tokens/dark/child', $params['themeAppSheets']['dark']);
	}//end testTheSiteWearsTheHouseStyleWhenThePortalFollowsIt()

	/**
	 * The shell says how the set draws its hero: its own ground when the set
	 * or a set it extends declares one, else the primary colour.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-heros-popular-links-read-on-the-band-the-set-draws-req-hlr-001
	 */
	public function testTheShellSaysHowTheSetDrawsItsHero(): void {
		// `child` extends `base`: a hero ground declared by the parent counts.
		[$inherited] = $this->shell([], 'nl', ['slug' => 'zuid', 'theme' => 'child'], heroSets: ['base']);
		$this->assertSame('own', $inherited->templateParams()['themeHeroGround']);

		[$primary] = $this->shell([], 'nl', ['slug' => 'zuid', 'theme' => 'child']);
		$this->assertSame('primary', $primary->templateParams()['themeHeroGround']);

		[$none] = $this->shell([], 'nl', ['slug' => 'zuid', 'theme' => 'unknown'], heroSets: ['unknown']);
		$this->assertSame('', $none->templateParams()['themeHeroGround']);
	}//end testTheShellSaysHowTheSetDrawsItsHero()


	/**
	 * A failing notice reader leaves the signed-in notices empty instead of breaking the shell.
	 *
	 * @return void
	 */
	public function testFailingPortalNoticesDegradeToNone(): void {
		[$shell, $mocks] = $this->shell(['portal' => 'zuid'], 'nl', ['slug' => 'zuid'], noticesThrow: true);
		$mocks['notices']->expects($this->atLeastOnce())->method('active');

		$params = $shell->templateParams();

		$this->assertSame([], $params['portalConfig']['portalNotices']);
	}//end testFailingPortalNoticesDegradeToNone()

	/**
	 * The plain request survives a failing resolver and reads a numeric page number.
	 *
	 * @return void
	 */
	public function testPlainRequestDegradesAndReadsThePage(): void {
		[$shell] = $this->shell(['_page' => '3', '_search' => 'zon'], 'nl', null, true);

		$plain = $shell->plainRequest();

		$this->assertNull($plain['portal']);
		$this->assertSame(3, $plain['page']);
		$this->assertSame('zon', $plain['query']);
	}//end testPlainRequestDegradesAndReadsThePage()

	/**
	 * A page number of zero is lifted to the first page; a non-numeric one is ignored.
	 *
	 * @return void
	 */
	public function testPlainRequestClampsThePage(): void {
		[$shell] = $this->shell(['_page' => '0'], 'nl', ['slug' => 'zuid']);
		$this->assertSame(1, $shell->plainRequest()['page']);
		[$shell] = $this->shell(['_page' => 'x2'], 'nl', ['slug' => 'zuid']);
		$this->assertSame(1, $shell->plainRequest()['page']);
	}//end testPlainRequestClampsThePage()
}//end class
