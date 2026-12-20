<?php

/**
 * Tests for ClosedPortal.
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @category Tests
 * @package  OCA\Portaliq\Tests\Unit\Service\Cms
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * @link https://conduction.nl
 *
 * @spec openspec/changes/closed-portal/specs/portal-scoping-and-auth/spec.md#requirement-a-portal-may-be-closed-to-signed-out-visitors
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Cms;

use OCA\Portaliq\Service\Cms\ClosedPortal;
use PHPUnit\Framework\TestCase;

/**
 * What a closed portal still shows a caller without a session.
 */
class ClosedPortalTest extends TestCase {

	/**
	 * The menus of mijn-commonground, shaped: a header and two footer menus.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function menus(): array {
		return [
			['title' => 'Hoofdmenu', 'position' => 0, 'items' => [['link' => 'https://commonground.nu/apps'], ['link' => '/pakketten']]],
			['title' => 'Snel naar', 'position' => 1, 'items' => [['link' => '/mijn/shillinq/salesInvoices']]],
			[
				'title'    => 'Over deze website',
				'position' => 2,
				'items'    => [
					['link' => '/toegankelijkheid'],
					['link' => 'https://www.conduction.nl/privacy/'],
					['link' => '/privacy/?tab=1', 'children' => [['link' => '/cookies#top'], ['link' => '//elders.nl/x']]],
					['link' => 'mailto:support@commonground.nu'],
				],
			],
		];
	}//end menus()

	/**
	 * Only a literal true closes a portal.
	 *
	 * @return void
	 */
	public function testOnlyTrueClosesAPortal(): void {
		$closed = new ClosedPortal();

		$this->assertTrue(condition: $closed->isClosed(portal: ['closed' => true]));
		$this->assertFalse(condition: $closed->isClosed(portal: ['closed' => 1]));
		$this->assertFalse(condition: $closed->isClosed(portal: ['closed' => 'true']));
		$this->assertFalse(condition: $closed->isClosed(portal: []));
	}//end testOnlyTrueClosesAPortal()

	/**
	 * The header menu is left out; the footer menus stay.
	 *
	 * @return void
	 */
	public function testFooterMenusLeaveTheHeaderOut(): void {
		$titles = array_column((new ClosedPortal())->footerMenus(menus: $this->menus()), 'title');

		$this->assertSame(expected: ['Snel naar', 'Over deze website'], actual: $titles);
	}//end testFooterMenusLeaveTheHeaderOut()

	/**
	 * The statement and the footer's in-site links are public; outside, mail and header links are not.
	 *
	 * @return void
	 */
	public function testPublicRoutesAreTheStatementAndTheFootersInSiteLinks(): void {
		$routes = (new ClosedPortal())->publicRoutes(menus: $this->menus());

		$this->assertSame(
			expected: ['/toegankelijkheid', '/mijn/shillinq/salesInvoices', '/privacy', '/cookies'],
			actual: $routes
		);
		$this->assertSame(expected: ['/toegankelijkheid'], actual: (new ClosedPortal())->publicRoutes(menus: []));
	}//end testPublicRoutesAreTheStatementAndTheFootersInSiteLinks()

	/**
	 * A route matches with or without its slashes; the start and a header page do not.
	 *
	 * @return void
	 */
	public function testIsPublicNormalisesTheRoute(): void {
		$closed = new ClosedPortal();
		$public = $closed->publicRoutes(menus: $this->menus());

		$this->assertTrue(condition: $closed->isPublic(route: 'privacy/', publicRoutes: $public));
		$this->assertTrue(condition: $closed->isPublic(route: '/toegankelijkheid', publicRoutes: $public));
		$this->assertFalse(condition: $closed->isPublic(route: '/', publicRoutes: $public));
		$this->assertFalse(condition: $closed->isPublic(route: '/pakketten', publicRoutes: $public));
	}//end testIsPublicNormalisesTheRoute()

	/**
	 * The page list keeps only the public pages.
	 *
	 * @return void
	 */
	public function testPublicPagesKeepOnlyThePublicRoutes(): void {
		$closed = new ClosedPortal();
		$pages  = [['route' => '/'], ['route' => '/privacy'], ['route' => '/team'], 'not a page'];

		$this->assertSame(
			expected: [['route' => '/privacy']],
			actual: $closed->publicPages(pages: $pages, publicRoutes: $closed->publicRoutes(menus: $this->menus()))
		);
	}//end testPublicPagesKeepOnlyThePublicRoutes()
}//end class
