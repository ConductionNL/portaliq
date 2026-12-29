<?php

/**
 * PortalLocales: the language served from a portal's declared locales.
 *
 * @category Tests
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
 *
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-document-language-follows-the-portal
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service;

use OCA\Portaliq\Service\PortalLocales;
use PHPUnit\Framework\TestCase;

/**
 * The portal locales.
 */
class PortalLocalesTest extends TestCase {
	/**
	 * Without a portal, or a portal that declares no locale, the asked language is served.
	 *
	 * @return void
	 */
	public function testAnUndeclaredPortalServesTheAskedLanguage(): void {
		$locales = new PortalLocales();

		$this->assertSame(expected: 'fr', actual: $locales->forChoice(portal: null, locale: 'fr'));
		$this->assertSame(expected: 'fr', actual: $locales->forChoice(portal: ['locales' => []], locale: 'fr'));
		$this->assertSame(expected: 'fr', actual: $locales->forChoice(portal: ['locales' => ['', '  ', 5]], locale: 'fr'));
	}//end testAnUndeclaredPortalServesTheAskedLanguage()

	/**
	 * A declared language is served as asked, whatever its case.
	 *
	 * @return void
	 */
	public function testADeclaredLanguageIsServedAsAsked(): void {
		$portal = ['locales' => ['NL', 'en']];

		$this->assertSame(expected: 'en', actual: (new PortalLocales())->forChoice(portal: $portal, locale: 'en'));
		$this->assertSame(expected: 'nl', actual: (new PortalLocales())->forChoice(portal: $portal, locale: 'nl'));
	}//end testADeclaredLanguageIsServedAsAsked()

	/**
	 * A regional variant of a declared language is served as asked.
	 *
	 * @return void
	 */
	public function testARegionalVariantOfADeclaredLanguageIsServed(): void {
		$this->assertSame(
			expected: 'en-GB',
			actual: (new PortalLocales())->forChoice(portal: ['locales' => ['nl', 'en']], locale: 'en-GB')
		);
	}//end testARegionalVariantOfADeclaredLanguageIsServed()

	/**
	 * A language the portal does not declare falls back to its first locale.
	 *
	 * @return void
	 */
	public function testAnUndeclaredLanguageFallsBackToTheFirstLocale(): void {
		$this->assertSame(
			expected: 'nl',
			actual: (new PortalLocales())->forChoice(portal: ['locales' => [' NL ', 'en']], locale: 'de')
		);
	}//end testAnUndeclaredLanguageFallsBackToTheFirstLocale()

	/**
	 * With defaultLocaleWins the browser's language is ignored for the first locale.
	 *
	 * @return void
	 */
	public function testDefaultLocaleWinsOverTheBrowser(): void {
		$portal = ['locales' => ['nl', 'en'], 'defaultLocaleWins' => true];

		$this->assertSame(expected: 'nl', actual: (new PortalLocales())->forBrowser(portal: $portal, locale: 'en'));
	}//end testDefaultLocaleWinsOverTheBrowser()

	/**
	 * Without defaultLocaleWins, or when it is not exactly true, the browser's language is honoured.
	 *
	 * @return void
	 */
	public function testTheBrowserLanguageIsHonouredWithoutDefaultLocaleWins(): void {
		$locales = new PortalLocales();

		$this->assertSame(expected: 'en', actual: $locales->forBrowser(portal: ['locales' => ['nl', 'en']], locale: 'en'));
		$this->assertSame(
			expected: 'en',
			actual: $locales->forBrowser(portal: ['locales' => ['nl', 'en'], 'defaultLocaleWins' => 'yes'], locale: 'en')
		);
	}//end testTheBrowserLanguageIsHonouredWithoutDefaultLocaleWins()

	/**
	 * defaultLocaleWins on a portal with no locales still serves the browser's language.
	 *
	 * @return void
	 */
	public function testDefaultLocaleWinsNeedsADeclaredLocale(): void {
		$this->assertSame(
			expected: 'de',
			actual: (new PortalLocales())->forBrowser(portal: ['defaultLocaleWins' => true], locale: 'de')
		);
	}//end testDefaultLocaleWinsNeedsADeclaredLocale()
}//end class
