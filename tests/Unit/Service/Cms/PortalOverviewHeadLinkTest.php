<?php

/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * An app block on the declared overview keeps a well-formed `headLink`
 * (board commonground/PtStart "Alle tickets") and drops a malformed one.
 *
 * @spec openspec/changes/portal-declared-overview/specs/site-mijn-omgeving/spec.md#requirement-an-app-block-on-the-overview-may-link-to-another-page-beside-its-heading
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Cms;

use OCA\Portaliq\Service\Cms\PortalOverview;
use OCA\Portaliq\Service\Cms\PortalOverviewHeadLink;
use PHPUnit\Framework\TestCase;

/**
 * @covers \OCA\Portaliq\Service\Cms\PortalOverviewHeadLink
 * @covers \OCA\Portaliq\Service\Cms\PortalOverview
 */
class PortalOverviewHeadLinkTest extends TestCase {

	/**
	 * The open-tickets block with a head link.
	 *
	 * @param mixed $headLink The declared head link.
	 *
	 * @return array<string, mixed>
	 */
	private function ticketsBlock(mixed $headLink): array {
		return [
			'type'       => 'collection',
			'app'        => 'pipelinq',
			'collection' => 'clientRequests',
			'label'      => 'Open tickets',
			'headLink'   => $headLink,
		];
	}//end ticketsBlock()

	public function testAnAppBlockKeepsItsHeadLinkInBothLanguages(): void {
		$blocks = (new PortalOverview())->project(
			overview: [$this->ticketsBlock(headLink: ['label' => 'Alle tickets', 'labels' => ['en' => 'All tickets'], 'page' => 'tickets'])]
		);

		$this->assertSame(
			['label' => 'Alle tickets', 'labels' => ['en' => 'All tickets'], 'page' => 'tickets'],
			$blocks[0]['headLink']
		);
	}//end testAnAppBlockKeepsItsHeadLinkInBothLanguages()

	public function testAHeadLinkToAnotherAppNamesThatApp(): void {
		$keys = (new PortalOverviewHeadLink())->keys(
			block: ['headLink' => ['label' => 'Naar de omgeving', 'page' => 'environment', 'app' => 'stackiq']]
		);

		$this->assertSame(['headLink' => ['label' => 'Naar de omgeving', 'page' => 'environment', 'app' => 'stackiq']], $keys);
	}//end testAHeadLinkToAnotherAppNamesThatApp()

	/**
	 * @return array<string, array{0: mixed}>
	 */
	public static function malformed(): array {
		return [
			'no words'        => [['page' => 'tickets']],
			'blank words'     => [['label' => '  ', 'page' => 'tickets']],
			'no page'         => [['label' => 'Alle tickets']],
			'page not an id'  => [['label' => 'Alle tickets', 'page' => '/tickets?x=1']],
			'not an object'   => ['Alle tickets'],
		];
	}//end malformed()

	/**
	 * @dataProvider malformed
	 *
	 * @param mixed $headLink The declared head link.
	 */
	public function testAMalformedHeadLinkIsDropped(mixed $headLink): void {
		$blocks = (new PortalOverview())->project(overview: [$this->ticketsBlock(headLink: $headLink)]);

		$this->assertArrayNotHasKey('headLink', $blocks[0]);
	}//end testAMalformedHeadLinkIsDropped()

	public function testAPortalBlockWithoutAnAppCarriesNoHeadLink(): void {
		$blocks = (new PortalOverview())->project(
			overview: [['type' => 'greeting', 'headLink' => ['label' => 'Alles', 'page' => 'home']]]
		);

		$this->assertArrayNotHasKey('headLink', $blocks[0]);
	}//end testAPortalBlockWithoutAnAppCarriesNoHeadLink()
}//end class
