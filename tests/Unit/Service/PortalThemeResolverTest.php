<?php
/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @category  Test
 * @package   OCA\Portaliq\Tests\Unit\Service
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 * @link      https://github.com/ConductionNL/portaliq
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service;

use OCA\Portaliq\Service\PortalThemeResolver;
use OCA\Portaliq\Service\Theme\PortalCustomThemeSets;
use OCA\Portaliq\Service\Theme\PortalThemeParents;
use OCA\Thematiq\Service\CustomTokenSetValidator;
use OCP\App\IAppManager;
use OCP\IConfig;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;

/**
 * Theme reference -> token stylesheet.
 *
 * The decision this class makes is which brand a tenant's portal wears, and
 * the dangerous outcome is not an error — it is a portal rendering correctly
 * in SOMEBODY ELSE'S colours. That failure passes every screenshot review, so
 * the refusals are asserted here rather than left to a visual check.
 */
class PortalThemeResolverTest extends TestCase {

	/**
	 * @var IAppManager&MockObject
	 */
	private IAppManager $appManager;

	private string $themeRoot;


	/**
	 * A dark variant in the shape the theme app's generator writes since v10.
	 *
	 * @var string
	 */
	private const ROOT_SCOPED_DARK = "@media (prefers-color-scheme: dark) {\n\tbody:not([data-theme-light]),\n\t:root:is(:not(:has(> body:is([data-theme-light])))) {\n\t\t--nldesign-color-text: #eeeeee;\n\t}\n}\n";

	/**
	 * Build a throwaway theme app directory: a catalogue, two real token files
	 * and one generated dark variant.
	 *
	 * The CATALOGUE is part of the fixture because resolution now asks it, not
	 * only the filesystem. `orphan.css` exists deliberately and is NOT listed —
	 * a stray `.css` beside the catalogued sets (a work in progress, a leftover)
	 * is not a theme a portal may adopt, and a bare `is_file()` cannot tell the
	 * difference.
	 *
	 * @return void
	 */
	protected function setUp(): void {
		$this->appManager = $this->createMock(IAppManager::class);

		$this->themeRoot = sys_get_temp_dir() . '/pq-theme-' . bin2hex(random_bytes(6));
		mkdir($this->themeRoot . '/css/tokens/dark', 0o777, true);
		file_put_contents($this->themeRoot . '/css/tokens/vng.css', ':root{--nldesign-color-text:#333}');
		file_put_contents($this->themeRoot . '/css/tokens/venray.css', ':root{}');
		file_put_contents($this->themeRoot . '/css/tokens/orphan.css', ':root{}');
		file_put_contents($this->themeRoot . '/css/tokens/dark/vng.css', '@media (prefers-color-scheme: dark){:root{}}');
		file_put_contents(
			$this->themeRoot . '/token-sets.json',
			(string)json_encode([
				['id' => 'vng', 'name' => 'VNG'],
				['id' => 'venray', 'name' => 'Venray'],
			])
		);
	}//end setUp()


	/**
	 * @return void
	 */
	protected function tearDown(): void {
		// Only what this test created, and only under the system temp dir.
		foreach (glob($this->themeRoot . '/css/tokens/dark/*.css') ?: [] as $file) {
			unlink($file);
		}

		foreach (glob($this->themeRoot . '/css/tokens/*.css') ?: [] as $file) {
			unlink($file);
		}

		@unlink($this->themeRoot . '/css/public-bridge.css');
		@unlink($this->themeRoot . '/css/fonts.css');
		@unlink($this->themeRoot . '/lib/Controller/FontController.php');
		@rmdir($this->themeRoot . '/lib/Controller');
		@rmdir($this->themeRoot . '/lib');
		@unlink($this->themeRoot . '/token-sets.json');
		@rmdir($this->themeRoot . '/css/tokens/dark');
		@rmdir($this->themeRoot . '/css/tokens');
		@rmdir($this->themeRoot . '/css');
		@rmdir($this->themeRoot);
	}//end tearDown()


	/**
	 * A resolver with the theme app installed at the fixture root.
	 *
	 * @return PortalThemeResolver The resolver.
	 */
	private function resolver(): PortalThemeResolver {
		$this->appManager->method('isInstalled')->willReturn(true);
		$this->appManager->method('getAppPath')->willReturn($this->themeRoot);

		return new PortalThemeResolver(appManager: $this->appManager);
	}//end resolver()


	/**
	 * The positive control. Without it every refusal below is satisfied by a
	 * resolver that returns null unconditionally.
	 *
	 * @return void
	 */
	/**
	 * nldesign-theme-integration 1.4: the picker lists what the catalogue
	 * offers, entries without an id left out.
	 *
	 * @return void
	 */
	public function testTheCatalogueListsEverySetWithAnId(): void {
		file_put_contents(
			$this->themeRoot . '/token-sets.json',
			(string)json_encode([['id' => 'vng', 'name' => 'VNG'], ['name' => 'no id'], ['id' => 'venray', 'name' => 'Venray']])
		);

		$this->assertSame(['vng', 'venray'], array_column($this->resolver()->catalogue(), 'id'));
	}//end testTheCatalogueListsEverySetWithAnId()

	/**
	 * nldesign-theme-integration 3.1: the contrast check reads a set's token
	 * values, with a palette alias resolved one hop.
	 *
	 * @return void
	 */
	public function testTokenValuesResolveAPaletteAlias(): void {
		file_put_contents(
			$this->themeRoot . '/css/tokens/vng.css',
			":root {\n  --c-white: #ffffff;\n  --nldesign-color-background: var(--c-white);\n  --nldesign-color-text: #1a1a1a;\n}\n"
		);

		$values = $this->resolver()->tokenValuesFor(theme: 'vng');

		$this->assertSame('#ffffff', $values['--nldesign-color-background']);
		$this->assertSame('#1a1a1a', $values['--nldesign-color-text']);
	}//end testTokenValuesResolveAPaletteAlias()

	/**
	 * A set that does not resolve has no token values to judge.
	 *
	 * @return void
	 */
	public function testAnUnresolvableSetHasNoTokenValues(): void {
		$this->assertSame([], $this->resolver()->tokenValuesFor(theme: 'orphan'));
		$this->assertSame([], $this->resolver()->tokenValuesFor(theme: '../../etc/passwd'));
	}//end testAnUnresolvableSetHasNoTokenValues()

	public function testAShippedThemeResolvesToItsStylesheet(): void {
		$this->assertSame('tokens/vng', $this->resolver()->stylesheetFor(theme: 'vng'));
		$this->assertSame('tokens/venray', $this->resolver()->stylesheetFor(theme: 'venray'));
	}//end testAShippedThemeResolvesToItsStylesheet()


	/**
	 * A theme naming no shipped file resolves to NOTHING — not to a default.
	 * Falling back would render this tenant in another tenant's brand, which
	 * looks entirely correct and is the failure nobody reports.
	 *
	 * @return void
	 */
	public function testAnUnknownThemeResolvesToNullRatherThanADefault(): void {
		$this->assertNull($this->resolver()->stylesheetFor(theme: 'no-such-municipality'));
	}//end testAnUnknownThemeResolvesToNullRatherThanADefault()


	/**
	 * THIS APP SHIPS NO TOKENS AT ALL — for any theme, known or not.
	 *
	 * The assertion inverted, deliberately. It used to be the positive control
	 * for `nldsStylesheetFor()`, expecting `themes/vng`, because this app
	 * carried its own copy of the VNG token set: 600 `--utrecht-*` and 254
	 * `--tilburg-*`, vendored from the reference implementation.
	 *
	 * That was a SECOND source of truth for a theme `nldesign` already owns,
	 * and the two halves were measured to have ZERO tokens in common — the
	 * portal was styled from here while nldesign's `utrecht-bridge.css` ran
	 * every one of its 88 inputs on fallbacks. The set now lives in
	 * `nldesign/css/tokens/<theme>.css` and `stylesheetFor()` resolves it.
	 *
	 * A KNOWN theme is asserted alongside an unknown one on purpose: "returns
	 * null because the theme is unknown" and "returns null because this app
	 * ships nothing" are different claims, and only the second one is true now.
	 *
	 * @return void
	 */
	public function testThisAppShipsNoTokenSetOfItsOwn(): void {
		$this->assertNull($this->resolver()->nldsStylesheetFor(theme: 'vng'));
		$this->assertNull($this->resolver()->nldsStylesheetFor(theme: 'venray'));
	}//end testThisAppShipsNoTokenSetOfItsOwn()


	/**
	 * The theme app's OWN token set still resolves — that is where styling
	 * comes from now, and this is the positive control for it.
	 *
	 * Without this, every null-returning assertion in this class would be
	 * satisfied by a resolver that resolved nothing at all, and a portal would
	 * render unstyled while the suite stayed green.
	 *
	 * @return void
	 */
	public function testTheThemeAppsTokenSetIsWhatResolves(): void {
		$this->assertSame('tokens/vng', $this->resolver()->stylesheetFor(theme: 'vng'));
	}//end testTheThemeAppsTokenSetIsWhatResolves()


	/**
	 * A theme this app ships no token set for resolves to NOTHING.
	 *
	 * Same posture as `stylesheetFor()`: never fall back to another theme's
	 * tokens, because a portal wearing another municipality's colours looks
	 * correct in every screenshot.
	 *
	 * @return void
	 */
	public function testAThemeWithoutAnNldsTokenSetResolvesToNull(): void {
		$this->assertNull($this->resolver()->nldsStylesheetFor(theme: 'no-such-municipality'));
	}//end testAThemeWithoutAnNldsTokenSetResolvesToNull()


	/**
	 * The NLDS path is built by concatenation too, so it takes the same
	 * traversal refusal as `stylesheetFor()`. Asserted separately rather than
	 * assumed: the two methods share a guard today, and a later refactor that
	 * split them would leave this one open with nothing to notice.
	 *
	 * @return void
	 */
	public function testATraversalAttemptIsRefusedForNldsToo(): void {
		foreach (
			[
				'../../../../etc/passwd',
				'vng/../../../secret',
				'../vng',
				'',
			] as $hostile
		) {
			$this->assertNull(
				$this->resolver()->nldsStylesheetFor(theme: $hostile),
				"nldsStylesheetFor() accepted a hostile theme reference: {$hostile}"
			);
		}
	}//end testATraversalAttemptIsRefusedForNldsToo()


	/**
	 * The value is editor-controlled and gets concatenated into a path.
	 *
	 * @return void
	 */
	public function testATraversalAttemptIsRefused(): void {
		foreach (
			[
				'../../../../etc/passwd',
				'vng/../../../secret',
				'../vng',
				'vng.css',
				'VNG',
				'vng ',
				'',
			] as $hostile
		) {
			$this->assertNull(
				$this->resolver()->stylesheetFor(theme: $hostile),
				sprintf('%s must not resolve', var_export($hostile, true))
			);
		}
	}//end testATraversalAttemptIsRefused()


	/**
	 * A Portaliq with no theme app installed is a normal deployment: it
	 * renders unthemed rather than failing to render.
	 *
	 * @return void
	 */
	public function testAnAbsentThemeAppResolvesToNull(): void {
		$appManager = $this->createMock(IAppManager::class);
		$appManager->method('isInstalled')->willReturn(false);

		$resolver = new PortalThemeResolver(appManager: $appManager);

		$this->assertNull($resolver->stylesheetFor(theme: 'vng'));
	}//end testAnAbsentThemeAppResolvesToNull()


	/**
	 * site-links-the-theme-bridge: the theme app's bridge is offered when it
	 * ships one. The positive control for the two refusals below.
	 *
	 * @return void
	 */
	public function testTheBridgeIsOfferedWhenTheThemeAppShipsIt(): void {
		file_put_contents($this->themeRoot . '/css/public-bridge.css', ':root{--utrecht-document-color:var(--nldesign-color-text)}');

		$this->assertSame('public-bridge', $this->resolver()->shippedStylesheets()['bridge']);
	}//end testTheBridgeIsOfferedWhenTheThemeAppShipsIt()


	/**
	 * A theme app without the file gets no bridge link: Nextcloud answers a
	 * missing app asset with 401, on every page load.
	 *
	 * @return void
	 */
	public function testNoBridgeWithoutTheFile(): void {
		$this->assertNull($this->resolver()->shippedStylesheets()['bridge']);
	}//end testNoBridgeWithoutTheFile()


	/**
	 * No theme app installed, no bridge, even when a file would exist.
	 *
	 * @return void
	 */
	public function testNoBridgeWithoutAThemeApp(): void {
		file_put_contents($this->themeRoot . '/css/public-bridge.css', ':root{}');
		$appManager = $this->createMock(IAppManager::class);
		$appManager->method('isInstalled')->willReturn(false);
		$appManager->method('getAppPath')->willReturn($this->themeRoot);

		$resolver = new PortalThemeResolver(appManager: $appManager);

		$this->assertSame(['bridge' => null, 'fonts' => null], $resolver->shippedStylesheets());
	}//end testNoBridgeWithoutAThemeApp()


	/**
	 * site-links-the-theme-bridge REQ-STB-002: the bundled faces are offered
	 * when the theme app ships `css/fonts.css`, and not when it does not.
	 *
	 * @return void
	 */
	public function testTheBundledFacesAreOfferedOnlyWhenShipped(): void {
		$this->assertNull($this->resolver()->shippedStylesheets()['fonts']);

		file_put_contents($this->themeRoot . '/css/fonts.css', "@font-face{font-family:'Source Sans 3'}");

		$this->assertSame('fonts', $this->resolver()->shippedStylesheets()['fonts']);
	}//end testTheBundledFacesAreOfferedOnlyWhenShipped()


	/**
	 * The theme app is mid-rename from `nldesign` to `thematiq`: the new id is
	 * live on `development` while released builds still ship the old one. Both
	 * must resolve, because `isInstalled()` on a name nothing answers to
	 * returns false rather than raising — so a resolver pinned to one id does
	 * not fail loudly when it goes stale, it renders the portal UNTHEMED.
	 *
	 * These are the tests that tell the ids apart. The rest of this class stubs
	 * `isInstalled()` to true for any argument, so they pass under either name
	 * and would not notice the constant going stale.
	 *
	 * @return void
	 */
	public function testTheThemeAppResolvesUnderItsRenamedId(): void {
		$appManager = $this->createMock(IAppManager::class);
		$appManager->method('isInstalled')->willReturnCallback(
			static fn (string $app): bool => $app === 'thematiq'
		);
		$appManager->method('getAppPath')->willReturn($this->themeRoot);

		$resolver = new PortalThemeResolver(appManager: $appManager);

		$this->assertSame('thematiq', $resolver->themeAppId());
		$this->assertNotNull($resolver->stylesheetFor(theme: 'vng'));
	}//end testTheThemeAppResolvesUnderItsRenamedId()


	/**
	 * The other half of the rename: an instance still on the old id.
	 *
	 * @return void
	 */
	public function testTheThemeAppStillResolvesUnderItsFormerId(): void {
		$appManager = $this->createMock(IAppManager::class);
		$appManager->method('isInstalled')->willReturnCallback(
			static fn (string $app): bool => $app === 'nldesign'
		);
		$appManager->method('getAppPath')->willReturn($this->themeRoot);

		$resolver = new PortalThemeResolver(appManager: $appManager);

		$this->assertSame('nldesign', $resolver->themeAppId());
		$this->assertNotNull($resolver->stylesheetFor(theme: 'vng'));
	}//end testTheThemeAppStillResolvesUnderItsFormerId()


	/**
	 * An unrelated app being installed must not be mistaken for the theme app.
	 * Without this, a resolver that answered "installed" to anything would
	 * satisfy both tests above.
	 *
	 * @return void
	 */
	public function testAnUnrelatedAppIsNotMistakenForTheThemeApp(): void {
		$appManager = $this->createMock(IAppManager::class);
		$appManager->method('isInstalled')->willReturnCallback(
			static fn (string $app): bool => $app === 'openregister'
		);

		$resolver = new PortalThemeResolver(appManager: $appManager);

		$this->assertNull($resolver->themeAppId());
		$this->assertNull($resolver->stylesheetFor(theme: 'vng'));
	}//end testAnUnrelatedAppIsNotMistakenForTheThemeApp()


	/**
	 * One candidate id throwing must not decide the answer for the others.
	 * `isInstalled()` raises on some ids on some server versions, and asking
	 * about the NEW name first means the old, working one sits behind it — a
	 * single unhandled throw there would render every portal unthemed.
	 *
	 * @return void
	 */
	public function testACandidateThatThrowsDoesNotHideTheNextOne(): void {
		$appManager = $this->createMock(IAppManager::class);
		$appManager->method('isInstalled')->willReturnCallback(
			static function (string $app): bool {
				if ($app === 'thematiq') {
					throw new \RuntimeException('no such app');
				}

				return $app === 'nldesign';
			}
		);
		$appManager->method('getAppPath')->willReturn($this->themeRoot);

		$resolver = new PortalThemeResolver(appManager: $appManager);

		$this->assertSame('nldesign', $resolver->themeAppId());
		$this->assertNotNull($resolver->stylesheetFor(theme: 'vng'));
	}//end testACandidateThatThrowsDoesNotHideTheNextOne()


	/**
	 * A theme app that throws while being located must not take the portal
	 * down with it — an unthemed page is still a working page.
	 *
	 * @return void
	 */
	public function testAThrowingAppManagerDegradesToUnthemed(): void {
		$appManager = $this->createMock(IAppManager::class);
		$appManager->method('isInstalled')->willReturn(true);
		$appManager->method('getAppPath')->willThrowException(new \RuntimeException('gone'));

		$resolver = new PortalThemeResolver(appManager: $appManager);

		$this->assertNull($resolver->stylesheetFor(theme: 'vng'));
	}//end testAThrowingAppManagerDegradesToUnthemed()


	/**
	 * A `.css` that the catalogue does not list is NOT a theme.
	 *
	 * `orphan.css` exists on disk in the fixture. A bare `is_file()` check —
	 * which is what this resolver used to do — accepts it, and a portal could
	 * then adopt a generated variant, a work in progress or a leftover as if it
	 * were an offered theme. The theme app's catalogue is what says which sets
	 * it offers.
	 *
	 * @return void
	 */
	public function testAFileNotListedInTheCatalogueDoesNotResolve(): void {
		$this->assertFileExists($this->themeRoot . '/css/tokens/orphan.css');
		$this->assertNull($this->resolver()->stylesheetFor(theme: 'orphan'));
	}//end testAFileNotListedInTheCatalogueDoesNotResolve()


	/**
	 * A catalogued set with NO file on disk does not resolve either.
	 *
	 * Both halves are checked because they fail differently: this one means a
	 * broken install, and emitting a link that 404s is indistinguishable on
	 * screen from having no theme at all.
	 *
	 * @return void
	 */
	public function testACataloguedSetWithNoFileDoesNotResolve(): void {
		file_put_contents(
			$this->themeRoot . '/token-sets.json',
			(string)json_encode([['id' => 'ghost', 'name' => 'Ghost']])
		);

		$this->assertNull($this->resolver()->stylesheetFor(theme: 'ghost'));
	}//end testACataloguedSetWithNoFileDoesNotResolve()


	/**
	 * An unreadable catalogue resolves NOTHING rather than falling back.
	 *
	 * @return void
	 */
	public function testAMissingCatalogueFailsClosed(): void {
		unlink($this->themeRoot . '/token-sets.json');
		$this->assertNull($this->resolver()->stylesheetFor(theme: 'vng'));
	}//end testAMissingCatalogueFailsClosed()


	/**
	 * Task 2.3: the theme app's public font stylesheet is linked by route when
	 * the installed build has font uploads, and not at all when it has none.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/archive/2026-12-02-nldesign-theme-integration/tasks.md
	 */
	public function testTheUploadedFontsStylesheetIsLinkedOnlyWhenTheThemeAppHasOne(): void {
		$this->assertNull($this->resolver()->fontStylesheetRoute(), 'a build without font uploads has no route');

		mkdir($this->themeRoot . '/lib/Controller', 0o777, true);
		file_put_contents($this->themeRoot . '/lib/Controller/FontController.php', '<?php');
		$appManager = $this->createMock(IAppManager::class);
		$appManager->method('isInstalled')->willReturnCallback(static fn (string $id): bool => $id === 'thematiq');
		$appManager->method('getAppPath')->willReturn($this->themeRoot);
		$this->assertSame('thematiq.font.css', (new PortalThemeResolver(appManager: $appManager))->fontStylesheetRoute());

		$template = (string)file_get_contents(__DIR__ . '/../../../templates/parts/site-stylesheets.php');
		$this->assertMatchesRegularExpression('/if \(\$fontRoute !== null && \$fontVersion !== null\) \{\s*\$fontHref = \$url->linkToRoute\(\$fontRoute\);/', $template);
	}//end testTheUploadedFontsStylesheetIsLinkedOnlyWhenTheThemeAppHasOne()


	/**
	 * The font stylesheet is linked only when the theme app has a font, and
	 * then with its font revision, as the theme app links it itself: an
	 * unversioned link to an `immutable` answer kept stale faces, and a theme
	 * app without fonts made every first visit wait on an empty sheet.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/archive/2026-12-02-nldesign-theme-integration/tasks.md
	 */
	public function testTheFontStylesheetIsVersionedAndSkippedWithoutFonts(): void {
		$appManager = $this->createMock(originalClassName: IAppManager::class);
		$appManager->method('isInstalled')->willReturnCallback(static fn (string $id): bool => $id === 'thematiq');
		$settings = [];
		$config = $this->createMock(originalClassName: IConfig::class);
		$config->method('getAppValue')->willReturnCallback(
			static function (string $app, string $key, string $default) use (&$settings): string {
				return ($app === 'thematiq' && array_key_exists($key, $settings) === true) ? $settings[$key] : $default;
			}
		);
		$resolver = new PortalThemeResolver(appManager: $appManager, config: $config);

		$this->assertNull(actual: $resolver->fontStylesheetVersion(), message: 'no font configured: nothing to link');

		$settings = ['custom_fonts' => '{"custom-a":{"name":"A","role":"body"}}', 'custom_fonts_rev' => '7'];
		$this->assertSame(expected: '7', actual: $resolver->fontStylesheetVersion(), message: 'an upload: linked with its revision');

		$settings = ['library_font_roles' => '{"heading":"Source Sans 3"}'];
		$this->assertSame(expected: '0', actual: $resolver->fontStylesheetVersion(), message: 'a library font alone counts as a font');

		$this->assertSame(expected: '', actual: (new PortalThemeResolver(appManager: $appManager))->fontStylesheetVersion(), message: 'no settings to read: linked as before');
	}//end testTheFontStylesheetIsVersionedAndSkippedWithoutFonts()

	/**
	 * Unreadable theme settings link the font stylesheet as before, unversioned:
	 * a read failure must not hide fonts that may exist.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/archive/2026-12-02-nldesign-theme-integration/tasks.md
	 */
	public function testUnreadableFontSettingsLinkTheStylesheetUnversioned(): void {
		$appManager = $this->createMock(originalClassName: IAppManager::class);
		$appManager->method('isInstalled')->willReturnCallback(static fn (string $id): bool => $id === 'thematiq');
		$config = $this->createMock(originalClassName: IConfig::class);
		$config->method('getAppValue')->willThrowException(new \RuntimeException('settings store down'));

		$resolver = new PortalThemeResolver(appManager: $appManager, config: $config);

		$this->assertSame(expected: '', actual: $resolver->fontStylesheetVersion(), message: 'unreadable settings: linked as before');
	}//end testUnreadableFontSettingsLinkTheStylesheetUnversioned()


	/**
	 * Tasks 4.1 and 4.2: a custom set from the theme app is in the catalogue
	 * and resolves; one whose file the theme app's validator refuses does not
	 * resolve, so it is never linked, and says why.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/archive/2026-12-02-nldesign-theme-integration/tasks.md
	 */
	public function testACustomSetResolvesOnlyWhenTheValidatorPassesItsFile(): void {
		$validator = new CustomTokenSetValidator();
		file_put_contents($this->themeRoot . '/css/tokens/custom-noord.css', $validator->serialize(declarations: ['--nldesign-color-primary' => '#01689b']));
		file_put_contents($this->themeRoot . '/css/tokens/custom-gedeeld.css', ":root {\n  --nldesign-logo-url: url(https://evil.example/x.svg);\n}\n");
		$store = new class {
			/**
			 * @return array<int, array<string, mixed>>
			 */
			public function list(): array {
				return [['id' => 'custom-noord', 'name' => 'Noord'], ['id' => 'custom-gedeeld', 'name' => 'Gedeeld'], ['id' => 'vng', 'name' => 'Dubbel']];
			}
		};
		$container = $this->createMock(ContainerInterface::class);
		$container->method('get')->willReturnCallback(
			static fn (string $id): object => match ($id) {
				'OCA\\Thematiq\\Service\\CustomTokenSetService' => $store,
				'OCA\\Thematiq\\Service\\CustomTokenSetValidator' => $validator,
				default => throw new \RuntimeException('not registered'),
			}
		);
		$this->appManager->method('isInstalled')->willReturn(true);
		$this->appManager->method('getAppPath')->willReturn($this->themeRoot);
		$resolver = new PortalThemeResolver(appManager: $this->appManager, customSets: new PortalCustomThemeSets(container: $container));

		$this->assertSame(['vng', 'venray', 'custom-noord', 'custom-gedeeld'], array_column($resolver->catalogue(), 'id'), 'a catalogued id is not listed twice');
		$this->assertSame('tokens/custom-noord', $resolver->stylesheetFor(theme: 'custom-noord'));
		$this->assertNull($resolver->refusalFor(theme: 'custom-noord'));
		$this->assertNull($resolver->stylesheetFor(theme: 'custom-gedeeld'));
		$this->assertStringContainsString('--nldesign-logo-url', (string)$resolver->refusalFor(theme: 'custom-gedeeld'));
		$this->assertNull($resolver->refusalFor(theme: 'vng'), 'a shipped set is not re-validated');
	}//end testACustomSetResolvesOnlyWhenTheValidatorPassesItsFile()


	/**
	 * A set's dark variant resolves when it applies on `:root` and the theme
	 * app's dark variants switch is on (nldesign-theme-integration 2.2).
	 *
	 * @return void
	 *
	 * @spec openspec/specs/nldesign-theme-integration/spec.md#requirement-a-visitor-who-prefers-dark-must-get-the-sets-dark-variant
	 */
	public function testTheDarkVariantResolvesWhenItAppliesOnRoot(): void {
		file_put_contents($this->themeRoot . '/css/tokens/dark/vng.css', self::ROOT_SCOPED_DARK);

		$this->assertSame('tokens/dark/vng', $this->resolver()->darkStylesheetFor(theme: 'vng'));
	}//end testTheDarkVariantResolvesWhenItAppliesOnRoot()

	/**
	 * A dark variant scoped to `body` alone is not linked: the bridge maps
	 * the roles on `:root`, so it would darken the text and leave the bands
	 * light (measured 30 Nov 2026: 25 text nodes below AA).
	 *
	 * @return void
	 *
	 * @spec openspec/specs/nldesign-theme-integration/spec.md#requirement-a-visitor-who-prefers-dark-must-get-the-sets-dark-variant
	 */
	public function testABodyScopedDarkVariantIsNotLinked(): void {
		file_put_contents($this->themeRoot . '/css/tokens/dark/vng.css', '@media (prefers-color-scheme: dark){body:not([data-theme-light]){--nldesign-color-text:#eee}}');

		$this->assertNull($this->resolver()->darkStylesheetFor(theme: 'vng'));
	}//end testABodyScopedDarkVariantIsNotLinked()

	/**
	 * The theme app's own switch decides, and an unresolved set or a set
	 * without a dark file links nothing.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/nldesign-theme-integration/spec.md#requirement-a-visitor-who-prefers-dark-must-get-the-sets-dark-variant
	 */
	public function testTheDarkVariantFollowsTheThemeAppSwitch(): void {
		file_put_contents($this->themeRoot . '/css/tokens/dark/vng.css', self::ROOT_SCOPED_DARK);
		$this->appManager->method('isInstalled')->willReturnCallback(static fn (string $id): bool => $id === 'thematiq');
		$this->appManager->method('getAppPath')->willReturn($this->themeRoot);

		$off = $this->createMock(IConfig::class);
		$off->expects($this->once())->method('getAppValue')->with('thematiq', 'dark_variants', '1')->willReturn('0');
		$this->assertNull((new PortalThemeResolver(appManager: $this->appManager, config: $off))->darkStylesheetFor(theme: 'vng'));

		$on = $this->createMock(IConfig::class);
		$on->method('getAppValue')->willReturn('1');
		$resolver = new PortalThemeResolver(appManager: $this->appManager, config: $on);
		$this->assertSame('tokens/dark/vng', $resolver->darkStylesheetFor(theme: 'vng'));
		$this->assertNull($resolver->darkStylesheetFor(theme: 'venray'), 'no dark file');
		$this->assertNull($resolver->darkStylesheetFor(theme: 'orphan'), 'not in the catalogue');
	}//end testTheDarkVariantFollowsTheThemeAppSwitch()




	/**
	 * A set with a logo yields the path relative to the THEME APP.
	 *
	 * WHY THIS MATTERS ENOUGH TO TEST: token sets declare
	 * `--nldesign-logo-url` relative to the token file, and a browser resolves
	 * a relative `url()` inside a custom property against the stylesheet
	 * CONSUMING it — this app's bundled CSS. Measured on a live rig, the header
	 * requested `/custom_apps/portaliq/img/logos/opencatalogi.svg` and rendered
	 * no logo at all, while every token in the chain held the right value.
	 *
	 * So the caller needs a path it can turn into an absolute URL, and that is
	 * what this returns.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-portals-theme-must-change-what-a-visitor-sees
	 */
	public function testALogoResolvesToAPathInTheThemeApp(): void {
		mkdir($this->themeRoot . '/img/logos', 0o777, true);
		file_put_contents($this->themeRoot . '/img/logos/vng.svg', '<svg/>');

		$this->assertSame('img/logos/vng.svg', $this->resolver()->logoFileFor(theme: 'vng'));

	}//end testALogoResolvesToAPathInTheThemeApp()


	/**
	 * A catalogued set with NO logo file yields null, not a broken path.
	 *
	 * Emitting a path that 404s is indistinguishable on screen from having no
	 * logo, and moves the failure from somewhere checkable to somewhere only
	 * the browser sees.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-portals-theme-must-change-what-a-visitor-sees
	 */
	public function testASetWithoutALogoFileResolvesToNull(): void {
		$this->assertNull($this->resolver()->logoFileFor(theme: 'venray'));

	}//end testASetWithoutALogoFileResolvesToNull()


	/**
	 * A theme that does not resolve has no logo either.
	 *
	 * The logo must never outlive the theme: a portal rendering unthemed while
	 * still wearing another brand's mark is the confusing half-state the
	 * resolver's null-rather-than-default posture exists to avoid.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-portals-theme-must-change-what-a-visitor-sees
	 */
	public function testAnUnresolvableThemeHasNoLogo(): void {
		mkdir($this->themeRoot . '/img/logos', 0o777, true);
		// The file exists, but `orphan` is not in the catalogue — so the theme
		// does not resolve and neither may its logo.
		file_put_contents($this->themeRoot . '/img/logos/orphan.svg', '<svg/>');

		$this->assertNull($this->resolver()->logoFileFor(theme: 'orphan'));

	}//end testAnUnresolvableThemeHasNoLogo()


	/**
	 * A traversal attempt is refused for the logo path too.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-portals-theme-must-change-what-a-visitor-sees
	 */
	public function testATraversalAttemptIsRefusedForTheLogo(): void {
		$this->assertNull($this->resolver()->logoFileFor(theme: '../../etc/passwd'));

	}//end testATraversalAttemptIsRefusedForTheLogo()


	/**
	 * site-chrome-follows-the-design: the light logo for the dark footer and
	 * the emblem for a watermark resolve when the set ships them, and only
	 * the two variants the site asks for.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/site-chrome-follows-the-design/specs/site-chrome/spec.md#requirement-the-footer-must-carry-the-motif-the-light-logo-and-the-brand-column-first
	 */
	public function testALogoVariantResolvesWhenTheSetShipsIt(): void {
		mkdir($this->themeRoot . '/img/logos', 0o777, true);
		file_put_contents($this->themeRoot . '/img/logos/vng.svg', '<svg/>');
		file_put_contents($this->themeRoot . '/img/logos/vng-dark.svg', '<svg/>');
		file_put_contents($this->themeRoot . '/img/logos/vng-emblem.svg', '<svg/>');
		file_put_contents($this->themeRoot . '/img/logos/vng-secret.svg', '<svg/>');

		$resolver = $this->resolver();
		$this->assertSame('img/logos/vng-dark.svg', $resolver->logoFileFor(theme: 'vng', variant: 'dark'));
		$this->assertSame('img/logos/vng-emblem.svg', $resolver->logoFileFor(theme: 'vng', variant: 'emblem'));
		// The grey emblem only when the set ships that file too.
		$this->assertNull($resolver->logoFileFor(theme: 'vng', variant: 'emblem-grey'));
		file_put_contents($this->themeRoot . '/img/logos/vng-emblem-grey.svg', '<svg/>');
		$this->assertSame('img/logos/vng-emblem-grey.svg', $resolver->logoFileFor(theme: 'vng', variant: 'emblem-grey'));
		// The white emblem (the full-bleed sign-in lockup) the same way.
		$this->assertNull($resolver->logoFileFor(theme: 'vng', variant: 'emblem-white'));
		file_put_contents($this->themeRoot . '/img/logos/vng-emblem-white.svg', '<svg/>');
		$this->assertSame('img/logos/vng-emblem-white.svg', $resolver->logoFileFor(theme: 'vng', variant: 'emblem-white'));
		$this->assertNull($resolver->logoFileFor(theme: 'vng', variant: 'secret'));
		$this->assertNull($resolver->logoFileFor(theme: 'vng', variant: '../vng'));

	}//end testALogoVariantResolvesWhenTheSetShipsIt()


	/**
	 * A set without the variant file has none; a set that does not resolve
	 * has none either.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/site-chrome-follows-the-design/specs/site-chrome/spec.md#requirement-the-footer-must-carry-the-motif-the-light-logo-and-the-brand-column-first
	 */
	public function testALogoVariantNeedsItsFileAndAResolvedSet(): void {
		mkdir($this->themeRoot . '/img/logos', 0o777, true);
		file_put_contents($this->themeRoot . '/img/logos/vng.svg', '<svg/>');
		// orphan ships a dark logo but is not in the catalogue.
		file_put_contents($this->themeRoot . '/img/logos/orphan-dark.svg', '<svg/>');

		$resolver = $this->resolver();
		$this->assertNull($resolver->logoFileFor(theme: 'vng', variant: 'dark'));
		$this->assertNull($resolver->logoFileFor(theme: 'orphan', variant: 'dark'));

	}//end testALogoVariantNeedsItsFileAndAResolvedSet()



	/**
	 * REQ-PTB-003: a child loads after its parent; the theme itself is not in the list.
	 *
	 * @return void
	 */
	public function testAParentIsLinkedBeforeItsChild(): void {
		file_put_contents($this->themeRoot . '/css/tokens/lasuite.css', ':root{}');
		file_put_contents($this->themeRoot . '/css/tokens/frankendesk.css', ':root{}');
		file_put_contents(
			$this->themeRoot . '/token-sets.json',
			(string)json_encode([
				['id' => 'lasuite'],
				['id' => 'frankendesk', 'extends' => 'lasuite'],
				['id' => 'vng'],
			])
		);

		$this->assertSame(['tokens/lasuite'], (new PortalThemeParents($this->resolver()))->stylesheetsFor('frankendesk'));
		$this->assertSame([], (new PortalThemeParents($this->resolver()))->stylesheetsFor('vng'));
	}//end testAParentIsLinkedBeforeItsChild()


	/**
	 * REQ-PTB-003: two sets that extend each other link each once, and a long
	 * chain stops after four hops.
	 *
	 * @return void
	 */
	public function testACycleLinksEachSetOnceAndAChainStopsAtFourHops(): void {
		foreach (['a', 'b', 'c0', 'c1', 'c2', 'c3', 'c4', 'c5'] as $id) {
			file_put_contents($this->themeRoot . '/css/tokens/' . $id . '.css', ':root{}');
		}

		file_put_contents(
			$this->themeRoot . '/token-sets.json',
			(string)json_encode([
				['id' => 'a', 'extends' => 'b'],
				['id' => 'b', 'extends' => 'a'],
				['id' => 'c0', 'extends' => 'c1'],
				['id' => 'c1', 'extends' => 'c2'],
				['id' => 'c2', 'extends' => 'c3'],
				['id' => 'c3', 'extends' => 'c4'],
				['id' => 'c4', 'extends' => 'c5'],
				['id' => 'c5'],
			])
		);

		$this->assertSame(['tokens/b'], (new PortalThemeParents($this->resolver()))->stylesheetsFor('a'));
		$this->assertSame(['tokens/c4', 'tokens/c3', 'tokens/c2', 'tokens/c1'], (new PortalThemeParents($this->resolver()))->stylesheetsFor('c0'));
	}//end testACycleLinksEachSetOnceAndAChainStopsAtFourHops()


	/**
	 * A theme that is named and does not resolve is reported by name; one that
	 * resolves, and a portal with no theme at all, are not
	 * (portal-theme-application, an unresolvable theme is obvious).
	 *
	 * @spec openspec/changes/archive/2026-11-25-portal-theme-application/specs/portaliq-cms/spec.md#requirement-an-unresolvable-theme-must-be-obvious-not-silently-default
	 *
	 * @return void
	 */
	public function testAThemeThatDoesNotResolveIsReportedByName(): void {
		$this->appManager->method('isInstalled')->willReturn(true);
		$this->appManager->method('getAppPath')->willReturn($this->themeRoot);
		$logger = $this->createMock(\Psr\Log\LoggerInterface::class);
		$logger->expects($this->once())->method('warning')->with($this->stringContains('theme does not resolve'), ['theme' => 'no-such-municipality']);

		$resolver = new PortalThemeResolver(appManager: $this->appManager, logger: $logger);

		$this->assertNull($resolver->stylesheetFor(theme: 'no-such-municipality'));
		$this->assertNotNull($resolver->stylesheetFor(theme: 'vng'), 'a theme that resolves says nothing');
		$this->assertNull($resolver->stylesheetFor(theme: ''), 'a portal with no theme says nothing');
	}//end testAThemeThatDoesNotResolveIsReportedByName()

	/**
	 * A named theme on an installation without the theme app names the
	 * missing app as the cause.
	 *
	 * @spec openspec/changes/archive/2026-11-25-portal-theme-application/specs/portaliq-cms/spec.md#requirement-portaliq-must-declare-its-dependency-on-themiq
	 *
	 * @return void
	 */
	public function testAMissingThemeAppIsNamedAsTheCause(): void {
		$this->appManager->method('isInstalled')->willReturn(false);
		$this->appManager->method('isEnabledForAnyone')->willReturn(false);
		$this->appManager->method('getAppPath')->willThrowException(new \OCP\App\AppPathNotFoundException('thematiq'));
		$logger = $this->createMock(\Psr\Log\LoggerInterface::class);
		$logger->expects($this->once())->method('warning')->with(
			$this->logicalAnd($this->stringContains('theme does not resolve'), $this->stringContains('thematiq or nldesign'), $this->stringContains('is not installed')),
			['theme' => 'vng']
		);

		$resolver = new PortalThemeResolver(appManager: $this->appManager, logger: $logger);

		$this->assertNull($resolver->stylesheetFor(theme: 'vng'));
	}//end testAMissingThemeAppIsNamedAsTheCause()

	/**
	 * Without a theme app there is no catalogue and no refusal for a custom
	 * set; a catalogue that is not a list offers nothing.
	 *
	 * @return void
	 */
	public function testNoCatalogueWithoutAThemeAppOrWithAMalformedOne(): void {
		$appManager = $this->createMock(IAppManager::class);
		$appManager->method('isInstalled')->willReturn(false);
		$customSets = $this->createMock(PortalCustomThemeSets::class);
		$customSets->method('isCustomId')->willReturn(true);
		$customSets->expects($this->never())->method('refusal');
		$absent = new PortalThemeResolver(appManager: $appManager, customSets: $customSets);

		$this->assertSame([], $absent->catalogue());
		$this->assertNull($absent->refusalFor(theme: 'custom-1'));

		file_put_contents($this->themeRoot . '/token-sets.json', '"not a list"');
		$this->assertSame([], $this->resolver()->catalogue());
	}//end testNoCatalogueWithoutAThemeAppOrWithAMalformedOne()

	/**
	 * A theme that resolved has no logo when the theme app is gone by the
	 * time its path is asked again.
	 *
	 * @return void
	 */
	public function testNoLogoWhenTheThemeAppVanishesAfterTheStylesheet(): void {
		$counting = $this->createMock(IAppManager::class);
		$counting->method('isInstalled')->willReturn(true);
		$calls = 0;
		$counting->method('getAppPath')->willReturnCallback(function () use (&$calls): string {
			$calls++;
			return $this->themeRoot;
		});
		(new PortalThemeResolver(appManager: $counting))->stylesheetFor(theme: 'vng');
		$needed = $calls;

		$vanishing = $this->createMock(IAppManager::class);
		$vanishing->method('isInstalled')->willReturn(true);
		$seen = 0;
		$vanishing->method('getAppPath')->willReturnCallback(function () use (&$seen, $needed): string {
			$seen++;
			if ($seen > $needed) {
				throw new \RuntimeException('gone');
			}

			return $this->themeRoot;
		});

		$this->assertNull((new PortalThemeResolver(appManager: $vanishing))->logoFileFor(theme: 'vng'));
		$this->assertSame($needed + 1, $seen);
	}//end testNoLogoWhenTheThemeAppVanishesAfterTheStylesheet()
}//end class
