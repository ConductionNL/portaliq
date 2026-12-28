<?php

/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Cms;

use OCA\Portaliq\Service\Cms\PortalRecordHeadLinks;
use OCA\Portaliq\Service\Cms\PortalSiteText;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * The record head's trail and foot links: in-site routes only, at most
 * MAX_LINKS of them, and nothing that is not a link object.
 */
#[CoversClass(PortalRecordHeadLinks::class)]
#[UsesClass(PortalSiteText::class)]
class PortalRecordHeadLinksTest extends TestCase {

	/**
	 * Non-array entries and non-scalar labels are dropped, and a list is
	 * cut at MAX_LINKS.
	 *
	 * @return void
	 */
	public function testMalformedLinksAreDroppedAndTheListIsCapped(): void {
		$links = ['not-a-link', ['label' => ['nested'], 'route' => '/x']];
		for ($i = 1; $i <= 6; $i++) {
			$links[] = ['label' => 'Link '.$i, 'route' => '/page/'.$i, 'labels' => ['nl' => 'Koppeling '.$i, 'bad locale' => 'x', 'en' => []]];
		}

		$out = (new PortalRecordHeadLinks())->project(head: ['trail' => $links, 'foot' => ['label' => 'not a list']]);

		$this->assertSame(['trail'], array_keys($out));
		$this->assertCount(PortalRecordHeadLinks::MAX_LINKS, $out['trail']);
		$this->assertSame(['label' => 'Link 1', 'route' => '/page/1', 'labels' => ['nl' => 'Koppeling 1']], $out['trail'][0]);
		$this->assertSame('/page/4', $out['trail'][3]['route']);
	}//end testMalformedLinksAreDroppedAndTheListIsCapped()

	/**
	 * The overflow menu of a head keeps its in-site links, like the trail.
	 *
	 * @return void
	 */
	public function testTheOverflowMenuKeepsItsInSiteLinks(): void {
		$out = (new PortalRecordHeadLinks())->project(
			head: [
				'menu' => [
					['label' => 'Alle tickets', 'route' => '/mijn/pipelinq/organisationRequests', 'labels' => ['en' => 'All tickets']],
					['label' => 'Away', 'route' => 'https://example.com'],
				],
			]
		);

		$this->assertSame(['menu'], array_keys($out));
		$this->assertCount(1, $out['menu']);
		$this->assertSame('/mijn/pipelinq/organisationRequests', $out['menu'][0]['route']);
		$this->assertSame(['en' => 'All tickets'], $out['menu'][0]['labels']);
	}//end testTheOverflowMenuKeepsItsInSiteLinks()

	/**
	 * A route that leaves the site is refused.
	 *
	 * @return void
	 */
	public function testAnOffSiteRouteIsRefused(): void {
		$out = (new PortalRecordHeadLinks())->project(head: ['foot' => [['label' => 'Away', 'route' => '//evil.example'], ['label' => 'Away', 'route' => 'https://x']]]);

		$this->assertSame([], $out);

		$out = (new PortalRecordHeadLinks())->project(
			head: [
				'trail' => [
					['label' => 'Away', 'route' => 'https://example.com'],
					['label' => 'Home', 'route' => '/mijn'],
					['label' => 'Away', 'route' => '//example.com'],
				],
			]
		);

		$this->assertSame(
			expected: ['trail' => [['label' => 'Home', 'route' => '/mijn']]],
			actual: $out,
			message: 'a trail link out of the site is left out, an in-site one stays'
		);
	}//end testAnOffSiteRouteIsRefused()
}//end class
