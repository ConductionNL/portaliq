<?php

// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Cms;

use OCA\Portaliq\Service\Cms\PortalOverview;
use OCA\Portaliq\Service\Cms\PortalShell;
use PHPUnit\Framework\TestCase;

/**
 * portal-declared-overview: a portal's own overview reaches the site well
 * formed only (known block types, app blocks with app and collection,
 * figures with a label and an optional source).
 *
 * @spec openspec/changes/portal-declared-overview/specs/site-mijn-omgeving/spec.md#requirement-a-portal-may-declare-its-own-overview
 */
class PortalOverviewTest extends TestCase {

	public function testTheShellServesNoOverviewByDefault(): void {
		$shell = (new PortalShell())->project(portal: []);

		$this->assertSame([], $shell['overview']);
	}//end testTheShellServesNoOverviewByDefault()

	public function testTheShellCarriesThePortalsOverview(): void {
		$shell = (new PortalShell())->project(
			portal: ['overview' => [['type' => 'greeting'], ['type' => 'collection', 'app' => 'pipelinq', 'collection' => 'clientRequests']]]
		);

		$this->assertSame(
			[['type' => 'greeting'], ['type' => 'collection', 'app' => 'pipelinq', 'collection' => 'clientRequests']],
			$shell['overview']
		);
	}//end testTheShellCarriesThePortalsOverview()

	public function testBlocksKeepAKnownTypeTheirAppAndTheirOrder(): void {
		$blocks = (new PortalOverview())->project(
			overview: [
				['type' => 'greeting'],
				['type' => 'collection', 'app' => 'pipelinq', 'collection' => 'clientRequests', 'label' => ' Open tickets ', 'labels' => ['en' => 'Open tickets', 'english' => 'x'], 'display' => 'table', 'place' => 'main', 'limit' => 500],
				['type' => 'collection', 'app' => 'stackiq'],
				['type' => 'collection'],
				['type' => 'banner'],
				['type' => 'detail', 'app' => 'stackiq', 'collection' => 'clientEnvironments', 'display' => 'fancy', 'place' => 'sky'],
				['type' => 'inbox'],
				['type' => 'collection', 'app' => 'pipe line', 'collection' => 'x'],
				'x',
			]
		);

		$this->assertSame(
			[
				['type' => 'greeting'],
				['type' => 'collection', 'app' => 'pipelinq', 'collection' => 'clientRequests', 'label' => 'Open tickets', 'labels' => ['en' => 'Open tickets'], 'display' => 'table', 'place' => 'main', 'limit' => PortalOverview::MAX_LIMIT],
				['type' => 'detail', 'app' => 'stackiq', 'collection' => 'clientEnvironments'],
				['type' => 'inbox'],
			],
			$blocks
		);
	}//end testBlocksKeepAKnownTypeTheirAppAndTheirOrder()

	/**
	 * @spec openspec/changes/portal-declared-overview/specs/site-mijn-omgeving/spec.md#requirement-a-figures-block-shows-key-figures-and-a-calm-empty-value
	 */
	public function testFiguresKeepTheirLabelEmptyValueAndSource(): void {
		$blocks = (new PortalOverview())->project(
			overview: [
				[
					'type'    => 'figures',
					'display' => 'overEdge',
					'figures' => [
						['key' => 'uptime', 'label' => 'Uptime', 'empty' => 'Nog niet gemeten', 'empties' => ['en' => 'Not measured yet'], 'note' => 'deze maand'],
						['label' => 'Open tickets', 'source' => ['app' => 'pipelinq', 'collection' => 'clientRequests', 'where' => ['field' => 'status', 'in' => ['new', 'open', '', ['x']]]]],
						['label' => 'Volgende update', 'source' => ['app' => 'stackiq', 'collection' => 'clientEnvironments', 'field' => 'nextUpdate']],
						['label' => 'No source app', 'source' => ['collection' => 'x']],
						['empty' => 'no label'],
					],
				],
				['type' => 'figures', 'figures' => [['note' => 'no label']]],
			]
		);

		$this->assertSame(
			[
				[
					'type'    => 'figures',
					'display' => 'overEdge',
					'figures' => [
						['key' => 'uptime', 'label' => 'Uptime', 'empty' => 'Nog niet gemeten', 'empties' => ['en' => 'Not measured yet'], 'note' => 'deze maand'],
						['label' => 'Open tickets', 'source' => ['app' => 'pipelinq', 'collection' => 'clientRequests', 'where' => ['field' => 'status', 'in' => ['new', 'open']]]],
						['label' => 'Volgende update', 'source' => ['app' => 'stackiq', 'collection' => 'clientEnvironments', 'field' => 'nextUpdate']],
						['label' => 'No source app'],
					],
				],
			],
			$blocks
		);
	}//end testFiguresKeepTheirLabelEmptyValueAndSource()

	public function testAtMostMaxBlocksAndFiguresReachTheSite(): void {
		$figures = array_fill(0, 10, ['label' => 'x']);
		$blocks  = (new PortalOverview())->project(overview: array_fill(0, 30, ['type' => 'figures', 'figures' => $figures]));

		$this->assertCount(PortalOverview::MAX, $blocks);
		$this->assertCount(\OCA\Portaliq\Service\Cms\PortalOverviewFigures::MAX_FIGURES, $blocks[0]['figures']);
	}//end testAtMostMaxBlocksAndFiguresReachTheSite()

	public function testAnOverviewThatIsNoListIsEmpty(): void {
		$this->assertSame([], (new PortalOverview())->project(overview: ['type' => 'greeting']));
		$this->assertSame([], (new PortalOverview())->project(overview: 'greeting'));
	}//end testAnOverviewThatIsNoListIsEmpty()
}//end class
