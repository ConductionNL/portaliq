<?php

/**
 * PlainSitePage: the plain page of a portal, or a not-found answer without a renderer.
 *
 * @category Tests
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
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Cms;

use OCA\Portaliq\Kernel\Contracts\PlainPageRendererInterface;
use OCA\Portaliq\Service\Cms\PlainAddress;
use OCA\Portaliq\Service\Cms\PlainSitePage;
use OCP\IURLGenerator;
use PHPUnit\Framework\TestCase;

/**
 * The plain site page.
 */
class PlainSitePageTest extends TestCase {
	/**
	 * A page asked for with the given pieces.
	 *
	 * @return array<string, mixed>
	 */
	private function asked(): array {
		return ['slug' => 'mijn', 'portal' => ['id' => 'p1'], 'route' => '/nieuws', 'locale' => 'nl'];
	}//end asked()

	/**
	 * Without a renderer the page is not found and has no content.
	 *
	 * @return void
	 */
	public function testWithoutARendererThePageIsNotFound(): void {
		$page = new PlainSitePage(urlGenerator: $this->createMock(originalClassName: IURLGenerator::class));

		$this->assertSame(
			expected: ['status' => 404, 'title' => '', 'summary' => '', 'blocks' => [], 'menu' => []],
			actual: $page->view(asked: $this->asked())
		);
	}//end testWithoutARendererThePageIsNotFound()

	/**
	 * With a renderer the page is what it renders, for the asked portal, route and locale.
	 *
	 * @return void
	 */
	public function testTheRendererAnswersForTheAskedPortalRouteAndLocale(): void {
		$urls = $this->createMock(originalClassName: IURLGenerator::class);
		$urls->method('linkToRoute')->with('portaliq.portalPage.site')->willReturn('https://portal.example/site');
		$asked = $this->asked();
		$answer = ['status' => 200, 'title' => 'Nieuws', 'summary' => '', 'blocks' => [], 'menu' => []];

		$seen = [];
		$renderer = $this->createMock(originalClassName: PlainPageRendererInterface::class);
		$renderer->expects($this->once())->method('render')->willReturnCallback(
			function (?array $portal, string $route, string $locale, array $askedBack, PlainAddress $address) use (&$seen, $answer): array {
				$seen = ['portal' => $portal, 'route' => $route, 'locale' => $locale, 'asked' => $askedBack, 'plain' => $address->plain(route: '/x')];
				return $answer;
			}
		);

		$page = new PlainSitePage(urlGenerator: $urls, renderer: $renderer);

		$this->assertSame(expected: $answer, actual: $page->view(asked: $asked));
		$this->assertSame(expected: $asked['portal'], actual: $seen['portal']);
		$this->assertSame(expected: '/nieuws', actual: $seen['route']);
		$this->assertSame(expected: 'nl', actual: $seen['locale']);
		$this->assertSame(expected: $asked, actual: $seen['asked']);
		$this->assertSame(expected: 'https://portal.example/site/plain?route=/x&portal=mijn', actual: $seen['plain']);
	}//end testTheRendererAnswersForTheAskedPortalRouteAndLocale()
}//end class
