<?php

/**
 * The customer portal and the business portal example sites are installable as specified.
 *
 * @category Tests
 * @package  OCA\Portaliq\Tests\Unit\Service\ExampleSite
 *
 * @author    Conduction Development Team <dev@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @version GIT: <git-id>
 *
 * @link https://conduction.nl
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\ExampleSite;

use OCA\Portaliq\Service\ExampleSite\ExampleSiteCatalogue;
use PHPUnit\Framework\TestCase;

/**
 * What `occ portaliq:example-site:install` installs for mijn-zuidwaard and
 * mijn-kvk is the shipped declaration the catalogue hands the installer, so
 * these cases read it through the catalogue, as the install command does.
 *
 * @spec openspec/specs/example-site/spec.md#scenario-installing-the-customer-portal-site
 * @spec openspec/specs/example-site/spec.md#scenario-installing-the-business-portal-site
 */
class ShippedPortalSitesTest extends TestCase {

	/**
	 * The shipped catalogue, with no optional app installed.
	 *
	 * @return ExampleSiteCatalogue
	 */
	private function catalogue(): ExampleSiteCatalogue {
		return new ExampleSiteCatalogue(directory: null, apps: null);
	}//end catalogue()

	/**
	 * The titles of the site's menus in one locale.
	 *
	 * @param array<string, mixed> $site   The declaration.
	 * @param string               $locale The locale.
	 *
	 * @return array<int, string>
	 */
	private static function menus(array $site, string $locale): array {
		$titles = [];
		foreach ($site['menus'] as $menu) {
			if (($menu['locale'] ?? '') === $locale) {
				$titles[] = (string)$menu['title'];
			}
		}

		return $titles;
	}//end menus()

	/**
	 * The routes of the site's pages in one locale.
	 *
	 * @param array<string, mixed> $site   The declaration.
	 * @param string               $locale The locale.
	 *
	 * @return array<int, string>
	 */
	private static function routes(array $site, string $locale): array {
		$routes = [];
		foreach ($site['pages'] as $page) {
			if (($page['locale'] ?? '') === $locale) {
				$routes[] = (string)$page['route'];
			}
		}

		sort($routes);

		return $routes;
	}//end routes()

	/**
	 * Mijn Zuidwaard is installable, with three menus and 18 pages in Dutch and in English.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/example-site/spec.md#scenario-installing-the-customer-portal-site
	 */
	public function testTheCustomerPortalHasItsMenusAndPagesInDutchAndEnglish(): void {
		self::assertContains(needle: 'mijn-zuidwaard', haystack: $this->catalogue()->ids());

		$site = $this->catalogue()->byId(id: 'mijn-zuidwaard');
		self::assertNotNull(actual: $site);
		self::assertSame(expected: 'mijn-zuidwaard', actual: $site['portal']['slug']);
		self::assertSame(expected: 'Mijn Zuidwaard', actual: $site['portal']['title']);
		self::assertSame(expected: ['nl', 'en'], actual: $site['portal']['locales']);

		self::assertSame(expected: ['Hoofdmenu', 'Snel naar', 'Over deze website'], actual: self::menus(site: $site, locale: 'nl'));
		self::assertSame(expected: ['Main menu', 'Quick links', 'About this website'], actual: self::menus(site: $site, locale: 'en'));

		$dutch = self::routes(site: $site, locale: 'nl');
		self::assertCount(expectedCount: 18, haystack: $dutch);
		self::assertCount(expectedCount: count($site['pages']), haystack: array_merge($dutch, self::routes(site: $site, locale: 'en')), message: 'every page is in Dutch or in English');
		self::assertSame(expected: $dutch, actual: self::routes(site: $site, locale: 'en'), message: 'each route has a page in both languages');
		self::assertContains(needle: '/', haystack: $dutch);
	}//end testTheCustomerPortalHasItsMenusAndPagesInDutchAndEnglish()

	/**
	 * Mijn KVK is installable, with its portal and its start page.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/example-site/spec.md#scenario-installing-the-business-portal-site
	 */
	public function testTheBusinessPortalHasItsPortalAndStartPage(): void {
		self::assertContains(needle: 'mijn-kvk', haystack: $this->catalogue()->ids());

		$site = $this->catalogue()->byId(id: 'mijn-kvk');
		self::assertNotNull(actual: $site);
		self::assertSame(expected: 'mijn-kvk', actual: $site['portal']['slug']);
		self::assertSame(expected: 'Mijn KVK', actual: $site['portal']['title']);
		self::assertContains(needle: '/', haystack: self::routes(site: $site, locale: 'nl'));
	}//end testTheBusinessPortalHasItsPortalAndStartPage()
}//end class
