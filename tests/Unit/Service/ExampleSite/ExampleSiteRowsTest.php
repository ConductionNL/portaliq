<?php

/**
 * Unit tests for ExampleSiteRows::keyOf.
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

namespace OCA\Portaliq\Tests\Unit\Service\ExampleSite;

use OCA\Portaliq\Service\ExampleSite\ExampleSiteRows;
use OCA\Portaliq\Service\ExampleSite\ExampleSiteStore;
use PHPUnit\Framework\TestCase;

/**
 * What tells one page from another: its route, and its locale when that is
 * not the portal's first.
 */
class ExampleSiteRowsTest extends TestCase {
	/**
	 * A page in the portal's first locale, or without one, keeps its bare
	 * route; a page in another locale is told apart by it, so a site can
	 * ship the same route in Dutch and English.
	 *
	 * @return void
	 */
	public function testAPageInAnotherLocaleIsToldApartByIt(): void {
		$rows = new ExampleSiteRows($this->createMock(ExampleSiteStore::class));

		$this->assertSame('/contact', $rows->keyOf(schema: 'page', object: ['route' => '/contact', 'locale' => 'nl'], defaultLocale: 'nl'));
		$this->assertSame('/contact', $rows->keyOf(schema: 'page', object: ['route' => '/contact'], defaultLocale: 'nl'));
		$this->assertSame('/contact en', $rows->keyOf(schema: 'page', object: ['route' => '/contact', 'locale' => 'EN '], defaultLocale: 'nl'));
		$this->assertSame('/contact', $rows->keyOf(schema: 'page', object: ['route' => '/contact', 'locale' => ['en']], defaultLocale: 'nl'), 'a locale that is not text is none');
	}//end testAPageInAnotherLocaleIsToldApartByIt()

	/**
	 * Without the portal's first locale a page is keyed by its route alone,
	 * as before.
	 *
	 * @return void
	 */
	public function testWithoutAFirstLocaleARouteIsTheKey(): void {
		$rows = new ExampleSiteRows($this->createMock(ExampleSiteStore::class));

		$this->assertSame('/contact', $rows->keyOf(schema: 'page', object: ['route' => '/contact', 'locale' => 'en']));
	}//end testWithoutAFirstLocaleARouteIsTheKey()
}//end class
