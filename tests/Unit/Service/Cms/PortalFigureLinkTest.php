<?php

/**
 * Unit tests for the link a key figure may carry.
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Service\Cms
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
 * @spec openspec/changes/figure-link/specs/site-mijn-omgeving/spec.md#requirement-a-key-figure-may-open-the-page-it-summarises
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Cms;

use OCA\Portaliq\Service\Cms\PortalOverviewFigures;
use PHPUnit\Framework\TestCase;

/**
 * Tests the link a key figure may carry.
 */
class PortalFigureLinkTest extends TestCase {

	/**
	 * The `href` of one figure after the projector, or null when it is dropped.
	 *
	 * @param mixed $href The declared `href`.
	 *
	 * @return string|null The kept path.
	 */
	private function kept(mixed $href): ?string {
		$figures = (new PortalOverviewFigures())->project(figures: [['label' => 'Tickets', 'href' => $href]]);

		return $figures[0]['href'] ?? null;
	}//end kept()

	/**
	 * A path in the site is kept as it is, with its query.
	 *
	 * @return void
	 */
	public function testAPathInTheSiteIsKept(): void {
		$this->assertSame(expected: '/mijn/pipelinq/clientRequests', actual: $this->kept(href: '/mijn/pipelinq/clientRequests'));
		$this->assertSame(expected: '/mijn/apps?f=open', actual: $this->kept(href: '/mijn/apps?f=open'));
	}//end testAPathInTheSiteIsKept()

	/**
	 * A figure without a link keeps none.
	 *
	 * @return void
	 */
	public function testAFigureWithoutALinkKeepsNone(): void {
		$figures = (new PortalOverviewFigures())->project(figures: [['label' => 'Tickets']]);

		$this->assertArrayNotHasKey(key: 'href', array: $figures[0]);
		$this->assertNull(actual: $this->kept(href: ''));
		$this->assertNull(actual: $this->kept(href: null));
	}//end testAFigureWithoutALinkKeepsNone()

	/**
	 * A link that leaves the site or is not a path is dropped, and the figure stays.
	 *
	 * @return void
	 */
	public function testALinkThatLeavesTheSiteIsDropped(): void {
		foreach (['javascript:alert(1)', 'https://elsewhere.example', '//elsewhere.example', 'mijn/tickets', '/mijn/a b', "/mijn/\n", '/\\elsewhere.example', ['/mijn'], str_repeat('/a', 101)] as $href) {
			$figures = (new PortalOverviewFigures())->project(figures: [['label' => 'Tickets', 'href' => $href]]);

			$this->assertCount(expectedCount: 1, haystack: $figures);
			$this->assertArrayNotHasKey(key: 'href', array: $figures[0], message: json_encode($href));
		}
	}//end testALinkThatLeavesTheSiteIsDropped()
}//end class
