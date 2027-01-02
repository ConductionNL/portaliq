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
	 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-the-overview-inbox-may-list-its-messages-by-sender
	 */
	public function testInboxKeepsAKnownDisplay(): void {
		$blocks = (new PortalOverview())->project(
			overview: [
				['type' => 'inbox', 'display' => 'senders', 'place' => 'aside'],
				['type' => 'inbox', 'display' => 'list'],
				['type' => 'inbox', 'display' => 'cards'],
			]
		);

		$this->assertSame(
			[
				['type' => 'inbox', 'display' => 'senders', 'place' => 'aside'],
				['type' => 'inbox', 'display' => 'list'],
				['type' => 'inbox'],
			],
			$blocks
		);
	}//end testInboxKeepsAKnownDisplay()

	/**
	 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-an-overview-collection-may-link-to-its-page-beside-its-heading
	 */
	public function testCollectionKeepsAWellFormedHeadLink(): void {
		$blocks = (new PortalOverview())->project(
			overview: [
				['type' => 'collection', 'app' => 'pipelinq', 'collection' => 'clientRequests', 'headLink' => ['label' => ' Alle tickets ', 'page' => 'organisationRequests']],
				['type' => 'collection', 'app' => 'pipelinq', 'collection' => 'a', 'headLink' => ['label' => 'Elders', 'page' => 'x', 'app' => 'stackiq']],
				['type' => 'collection', 'app' => 'pipelinq', 'collection' => 'b', 'headLink' => ['label' => 'Kapot', 'page' => '../evil']],
				['type' => 'collection', 'app' => 'pipelinq', 'collection' => 'c', 'headLink' => ['label' => '', 'page' => 'x']],
				['type' => 'inbox', 'headLink' => ['label' => 'Alle', 'page' => 'x']],
			]
		);

		$this->assertSame(['label' => 'Alle tickets', 'page' => 'organisationRequests'], $blocks[0]['headLink']);
		$this->assertSame(['label' => 'Elders', 'page' => 'x', 'app' => 'stackiq'], $blocks[1]['headLink']);
		$this->assertArrayNotHasKey('headLink', $blocks[2]);
		$this->assertArrayNotHasKey('headLink', $blocks[3]);
		$this->assertArrayNotHasKey('headLink', $blocks[4]);
	}//end testCollectionKeepsAWellFormedHeadLink()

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
						['key' => 'uptime', 'label' => 'Uptime', 'empty' => 'Nog niet gemeten', 'empties' => ['en' => 'Not measured yet'], 'note' => 'deze maand', 'emptyNote' => 'meting volgt', 'emptyNotes' => ['en' => 'measured soon']],
						['label' => 'Open tickets', 'source' => ['app' => 'pipelinq', 'collection' => 'clientRequests', 'where' => ['field' => 'status', 'in' => ['new', 'open', '', ['x']]]]],
						['label' => 'Volgende update', 'noteFrom' => '{title}, {startsAt:time} tot {endsAt:time}', 'noteFroms' => ['en' => '{title}, {startsAt:time} to {endsAt:time}', 'xx-bad-1' => 'dropped'], 'source' => ['app' => 'stackiq', 'collection' => 'clientEnvironments', 'field' => 'nextUpdate']],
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
						['key' => 'uptime', 'label' => 'Uptime', 'empty' => 'Nog niet gemeten', 'empties' => ['en' => 'Not measured yet'], 'note' => 'deze maand', 'emptyNote' => 'meting volgt', 'emptyNotes' => ['en' => 'measured soon']],
						['label' => 'Open tickets', 'source' => ['app' => 'pipelinq', 'collection' => 'clientRequests', 'where' => ['field' => 'status', 'in' => ['new', 'open']]]],
						['label' => 'Volgende update', 'noteFrom' => '{title}, {startsAt:time} tot {endsAt:time}', 'noteFroms' => ['en' => '{title}, {startsAt:time} to {endsAt:time}'], 'source' => ['app' => 'stackiq', 'collection' => 'clientEnvironments', 'field' => 'nextUpdate']],
						['label' => 'No source app'],
					],
				],
			],
			$blocks
		);
	}//end testFiguresKeepTheirLabelEmptyValueAndSource()

	/**
	 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-overview-shows-one-tile-per-subject-each-from-its-own-source-req-ces-013
	 */
	public function testFiguresKeepTheirUnavailableTextPerLanguage(): void {
		$blocks = (new PortalOverview())->project(
			overview: [
				[
					'type'    => 'figures',
					'figures' => [
						['label' => 'A', 'unavailable' => 'Nu niet beschikbaar', 'unavailables' => ['en' => 'Not available right now', 'xx-bad-1' => 'dropped']],
						['label' => 'B'],
					],
				],
			]
		);

		$figures = $blocks[0]['figures'];
		$this->assertSame('Nu niet beschikbaar', $figures[0]['unavailable']);
		$this->assertSame(['en' => 'Not available right now'], $figures[0]['unavailables']);
		$this->assertArrayNotHasKey('unavailable', $figures[1]);
		$this->assertArrayNotHasKey('unavailables', $figures[1]);
	}//end testFiguresKeepTheirUnavailableTextPerLanguage()

	/**
	 * A greeting keeps a known display (the band of board conduction/PtHome); an unknown one is dropped.
	 *
	 * @spec openspec/changes/portal-declared-overview/specs/site-mijn-omgeving/spec.md#requirement-a-portal-may-declare-its-own-overview
	 *
	 * @return void
	 */
	public function testGreetingKeepsAKnownDisplay(): void {
		$blocks = (new PortalOverview())->project(
			overview: [
				['type' => 'greeting', 'display' => 'band'],
				['type' => 'greeting', 'display' => 'hero'],
				['type' => 'greeting', 'display' => 'overEdge'],
			]
		);

		$this->assertSame(
			[
				['type' => 'greeting', 'display' => 'band'],
				['type' => 'greeting'],
				['type' => 'greeting'],
			],
			$blocks
		);
	}//end testGreetingKeepsAKnownDisplay()

	/**
	 * A figures block keeps `stateFirst` only as true; a non-boolean value, or the flag on another block, is dropped.
	 *
	 * @spec openspec/changes/archive/2026-12-26-figure-state-first/specs/site-mijn-omgeving/spec.md#requirement-a-figures-block-may-open-each-figure-with-its-state
	 * @spec openspec/specs/site-mijn-omgeving/spec.md#scenario-the-option-is-kept-only-as-true-on-a-figures-block
	 *
	 * @return void
	 */
	public function testAFiguresBlockKeepsStateFirstOnlyAsTrue(): void {
		$figure = [['key' => 'users', 'label' => 'Gebruikers']];
		$blocks = (new PortalOverview())->project(
			overview: [
				['type' => 'figures', 'stateFirst' => true, 'figures' => $figure],
				['type' => 'figures', 'stateFirst' => 'yes', 'figures' => $figure],
				['type' => 'figures', 'stateFirst' => false, 'figures' => $figure],
				['type' => 'greeting', 'stateFirst' => true],
			]
		);

		$this->assertSame(
			expected: [
				['type' => 'figures', 'figures' => $figure, 'stateFirst' => true],
				['type' => 'figures', 'figures' => $figure],
				['type' => 'figures', 'figures' => $figure],
				['type' => 'greeting'],
			],
			actual: $blocks
		);
	}//end testAFiguresBlockKeepsStateFirstOnlyAsTrue()

	/**
	 * A greeting band keeps a known pattern (the hexagon raster of board conduction/PtHome); an unknown one, or a pattern on another block, is dropped.
	 *
	 * @spec openspec/changes/portal-declared-overview/specs/site-mijn-omgeving/spec.md#requirement-a-portal-may-declare-its-own-overview
	 *
	 * @return void
	 */
	public function testGreetingKeepsAKnownMotif(): void {
		$blocks = (new PortalOverview())->project(
			overview: [
				['type' => 'greeting', 'display' => 'band', 'motif' => 'hex-mesh'],
				['type' => 'greeting', 'display' => 'band', 'motif' => 'stripes'],
				['type' => 'detail', 'app' => 'stackiq', 'collection' => 'clientEnvironments', 'motif' => 'hex-mesh'],
			]
		);

		$this->assertSame(['type' => 'greeting', 'display' => 'band', 'motif' => 'hex-mesh'], $blocks[0]);
		$this->assertSame(['type' => 'greeting', 'display' => 'band'], $blocks[1]);
		$this->assertArrayNotHasKey('motif', $blocks[2]);
	}//end testGreetingKeepsAKnownMotif()

	/**
	 * A greeting keeps the line over it and that line per language; a bad language code and an empty line are left out.
	 *
	 * @spec openspec/changes/portal-declared-overview/specs/site-mijn-omgeving/spec.md#requirement-a-portal-may-declare-its-own-overview
	 *
	 * @return void
	 */
	public function testGreetingKeepsTheLineOverIt(): void {
		$blocks = (new PortalOverview())->project(
			overview: [
				[
					'type'     => 'greeting',
					'display'  => 'band',
					'eyebrow'  => ' {organisationName} · klant sinds {clientSince} ',
					'eyebrows' => ['en' => '{organisationName} · client since {clientSince}', 'english' => 'x', 'de' => ''],
				],
				['type' => 'greeting', 'eyebrow' => ['not', 'a', 'text']],
			]
		);

		$this->assertSame(
			[
				[
					'type'     => 'greeting',
					'display'  => 'band',
					'eyebrow'  => '{organisationName} · klant sinds {clientSince}',
					'eyebrows' => ['en' => '{organisationName} · client since {clientSince}'],
				],
				['type' => 'greeting'],
			],
			$blocks
		);
	}//end testGreetingKeepsTheLineOverIt()

	/**
	 * A field figure keeps a known aggregate; decimals, prefix and suffix go with a number fold only.
	 *
	 * @spec openspec/changes/portal-declared-overview/specs/site-mijn-omgeving/spec.md#requirement-a-figures-block-shows-key-figures-and-a-calm-empty-value
	 *
	 * @return void
	 */
	public function testAFieldFigureKeepsAKnownAggregate(): void {
		$blocks = (new PortalOverview())->project(
			overview: [
				[
					'type'    => 'figures',
					'figures' => [
						['label' => 'Omgeving', 'source' => ['app' => 'stackiq', 'collection' => 'clientEnvironmentAvailability', 'field' => 'uptimePercent', 'aggregate' => 'mean', 'decimals' => 7, 'suffix' => '%']],
						['label' => 'Volgende update', 'source' => ['app' => 'stackiq', 'collection' => 'clientMaintenance', 'field' => 'startsAt', 'aggregate' => 'soonest', 'decimals' => 2, 'suffix' => 'x', 'where' => ['field' => 'status', 'in' => ['planned']]]],
						['label' => 'Facturen', 'source' => ['app' => 'shillinq', 'collection' => 'salesInvoices', 'field' => 'netAmount', 'aggregate' => 'sum', 'decimals' => 0, 'prefix' => '€ ', 'where' => ['field' => 'lifecycleState', 'in' => ['issued']]]],
						['label' => 'Unknown', 'source' => ['app' => 'stackiq', 'collection' => 'c', 'field' => 'f', 'aggregate' => 'total']],
						['label' => 'No field', 'source' => ['app' => 'stackiq', 'collection' => 'c', 'aggregate' => 'mean']],
					],
				],
			]
		);

		$this->assertSame(
			[
				['label' => 'Omgeving', 'source' => ['app' => 'stackiq', 'collection' => 'clientEnvironmentAvailability', 'field' => 'uptimePercent', 'aggregate' => 'mean', 'decimals' => 3, 'suffix' => '%']],
				['label' => 'Volgende update', 'source' => ['app' => 'stackiq', 'collection' => 'clientMaintenance', 'field' => 'startsAt', 'aggregate' => 'soonest', 'where' => ['field' => 'status', 'in' => ['planned']]]],
				['label' => 'Facturen', 'source' => ['app' => 'shillinq', 'collection' => 'salesInvoices', 'field' => 'netAmount', 'aggregate' => 'sum', 'decimals' => 0, 'prefix' => '€ ', 'where' => ['field' => 'lifecycleState', 'in' => ['issued']]]],
				['label' => 'Unknown', 'source' => ['app' => 'stackiq', 'collection' => 'c', 'field' => 'f']],
				['label' => 'No field', 'source' => ['app' => 'stackiq', 'collection' => 'c']],
			],
			$blocks[0]['figures']
		);
	}//end testAFieldFigureKeepsAKnownAggregate()

	/**
	 * A field figure keeps a known format; a format without a field or an unknown one is dropped.
	 *
	 * @spec openspec/changes/portal-declared-overview/specs/site-mijn-omgeving/spec.md#requirement-a-figures-block-shows-key-figures-and-a-calm-empty-value
	 *
	 * @return void
	 */
	public function testAFieldFigureKeepsAKnownFormat(): void {
		$blocks = (new PortalOverview())->project(
			overview: [
				[
					'type'    => 'figures',
					'figures' => [
						['label' => 'Opslag', 'source' => ['app' => 'stackiq', 'collection' => 'clientEnvironments', 'field' => 'storageUsedBytes', 'format' => 'bytes']],
						['label' => 'Unknown', 'source' => ['app' => 'stackiq', 'collection' => 'c', 'field' => 'f', 'format' => 'euro']],
						['label' => 'No field', 'source' => ['app' => 'stackiq', 'collection' => 'c', 'format' => 'bytes']],
					],
				],
			]
		);

		$this->assertSame(
			[
				['label' => 'Opslag', 'source' => ['app' => 'stackiq', 'collection' => 'clientEnvironments', 'field' => 'storageUsedBytes', 'format' => 'bytes']],
				['label' => 'Unknown', 'source' => ['app' => 'stackiq', 'collection' => 'c', 'field' => 'f']],
				['label' => 'No field', 'source' => ['app' => 'stackiq', 'collection' => 'c']],
			],
			$blocks[0]['figures']
		);
	}//end testAFieldFigureKeepsAKnownFormat()

	/**
	 * A figure's `where` keeps its non-empty values; one without a field or without values is dropped.
	 *
	 * @spec openspec/changes/portal-declared-overview/specs/site-mijn-omgeving/spec.md#requirement-a-figures-block-shows-key-figures-and-a-calm-empty-value
	 *
	 * @return void
	 */
	public function testAFigureWhereKeepsOnlyAFieldWithValues(): void {
		$blocks = (new PortalOverview())->project(
			overview: [
				[
					'type'    => 'figures',
					'figures' => [
						['label' => 'Open', 'source' => ['app' => 'stackiq', 'collection' => 'c', 'where' => ['field' => 'status', 'in' => ['open', '', 'new']]]],
						['label' => 'No values', 'source' => ['app' => 'stackiq', 'collection' => 'c', 'where' => ['field' => 'status', 'in' => ['']]]],
						['label' => 'No field', 'source' => ['app' => 'stackiq', 'collection' => 'c', 'where' => ['in' => ['open']]]],
					],
				],
			]
		);

		$this->assertSame(
			[
				['label' => 'Open', 'source' => ['app' => 'stackiq', 'collection' => 'c', 'where' => ['field' => 'status', 'in' => ['open', 'new']]]],
				['label' => 'No values', 'source' => ['app' => 'stackiq', 'collection' => 'c']],
				['label' => 'No field', 'source' => ['app' => 'stackiq', 'collection' => 'c']],
			],
			$blocks[0]['figures']
		);
	}//end testAFigureWhereKeepsOnlyAFieldWithValues()

	/**
	 * A detail block keeps the row it opens on and the fields it omits; other blocks do not.
	 *
	 * @spec openspec/changes/portal-declared-overview/specs/site-mijn-omgeving/spec.md#requirement-a-detail-block-on-the-overview-opens-on-one-record
	 *
	 * @return void
	 */
	public function testADetailBlockKeepsTheRowItOpensOnAndTheFieldsItOmits(): void {
		$environments = ['app' => 'stackiq', 'collection' => 'clientEnvironments'];
		$opensRow     = ['field' => 'status', 'in' => ['active', '', 3]];
		$blocks       = (new PortalOverview())->project(
			overview: [
				['type' => 'detail', ...$environments, 'display' => 'pairs', 'opensRow' => $opensRow, 'omit' => ['kind', 'not valid!', 'hostingParty']],
				['type' => 'collection', ...$environments, 'opensRow' => $opensRow, 'omit' => ['kind']],
				['type' => 'detail', ...$environments, 'opensRow' => ['field' => '', 'in' => ['active']]],
			]
		);

		$kept = ['opensRow' => ['field' => 'status', 'in' => ['active']], 'omit' => ['kind', 'hostingParty']];
		$this->assertSame(
			expected: [
				['type' => 'detail', ...$environments, 'display' => 'pairs', ...$kept],
				['type' => 'collection', ...$environments],
				['type' => 'detail', ...$environments],
			],
			actual: $blocks
		);
	}//end testADetailBlockKeepsTheRowItOpensOnAndTheFieldsItOmits()

	/**
	 * A detail block keeps the fields it names as its only ones; a collection block does not.
	 *
	 * @spec openspec/changes/portal-declared-overview/specs/site-mijn-omgeving/spec.md#requirement-a-detail-block-on-the-overview-opens-on-one-record
	 *
	 * @return void
	 */
	public function testADetailBlockKeepsTheFieldsItNamesAsItsOnlyOnes(): void {
		$environments = ['app' => 'stackiq', 'collection' => 'clientEnvironments'];
		$blocks       = (new PortalOverview())->project(
			overview: [
				['type' => 'detail', ...$environments, 'only' => ['apps', 'not valid!', 'apps']],
				['type' => 'collection', ...$environments, 'only' => ['apps']],
				['type' => 'detail', ...$environments, 'only' => ['', 'no good']],
			]
		);

		$this->assertSame(
			expected: [
				['type' => 'detail', ...$environments, 'only' => ['apps']],
				['type' => 'collection', ...$environments],
				['type' => 'detail', ...$environments],
			],
			actual: $blocks
		);
	}//end testADetailBlockKeepsTheFieldsItNamesAsItsOnlyOnes()

	/**
	 * A list or tiles block keeps how its rows read; a table keeps only its line, any other block nothing.
	 *
	 * @spec openspec/changes/portal-declared-overview/specs/site-mijn-omgeving/spec.md#requirement-a-collection-block-on-the-overview-may-draw-its-rows-as-tiles
	 *
	 * @return void
	 */
	public function testATilesBlockKeepsHowItsRowsRead(): void {
		$checks = ['app' => 'stackiq', 'collection' => 'clientEnvironmentChecks'];
		$rows   = [
			'titleTemplate'    => '{service}',
			'subtitleTemplate' => '{text}',
			'statusField'      => 'state',
			'statusTones'      => ['ok' => 'success', 'failed' => 'error', 'odd' => 'purple'],
			'unknownKey'       => 'dropped',
		];
		$blocks = (new PortalOverview())->project(
			overview: [
				['type' => 'collection', ...$checks, 'display' => 'tiles', 'rows' => $rows],
				['type' => 'collection', ...$checks, 'display' => 'table', 'rows' => $rows],
				['type' => 'collection', ...$checks, 'display' => 'tiles', 'rows' => 'not a map'],
			]
		);

		$kept = [
			'titleTemplate'    => '{service}',
			'subtitleTemplate' => '{text}',
			'statusField'      => 'state',
			'statusTones'      => ['ok' => 'success', 'failed' => 'error'],
		];
		$this->assertSame(
			expected: [
				['type' => 'collection', ...$checks, 'display' => 'tiles', 'rows' => $kept],
				['type' => 'collection', ...$checks, 'display' => 'table', 'rows' => ['subtitleTemplate' => '{text}']],
				['type' => 'collection', ...$checks, 'display' => 'tiles'],
			],
			actual: $blocks
		);
	}//end testATilesBlockKeepsHowItsRowsRead()

	/**
	 * A next-step block keeps how its row reads and the link that opens it; a table keeps no link.
	 *
	 * @spec openspec/changes/overview-next-step-card/specs/site-mijn-omgeving/spec.md#requirement-a-collection-block-on-the-overview-may-draw-its-first-row-as-a-next-step-card
	 *
	 * @return void
	 */
	public function testANextStepBlockKeepsItsRowAndItsLink(): void {
		$plan   = ['app' => 'stackiq', 'collection' => 'clientMaintenance'];
		$rows   = ['titleTemplate' => '{title}', 'subtitleTemplate' => '{changes}'];
		$blocks = (new PortalOverview())->project(
			overview: [
				[
					'type'  => 'collection',
					...$plan,
					'display' => 'nextStep',
					'rows'    => $rows,
					'more'    => 'Bekijk het plan',
					'mores'   => ['en' => 'See the plan', 'x!' => 'no'],
				],
				['type' => 'collection', ...$plan, 'display' => 'table', 'rows' => $rows],
			]
		);

		$this->assertSame(
			expected: [
				['type' => 'collection', ...$plan, 'display' => 'nextStep', 'rows' => $rows, 'more' => 'Bekijk het plan', 'mores' => ['en' => 'See the plan']],
				['type' => 'collection', ...$plan, 'display' => 'table', 'rows' => ['subtitleTemplate' => '{changes}']],
			],
			actual: $blocks
		);
	}//end testANextStepBlockKeepsItsRowAndItsLink()

	/**
	 * A table keeps only the line under its first cell; a table without one,
	 * and a block without a display, keeps no rows.
	 *
	 * @spec openspec/changes/portal-declared-overview/specs/site-mijn-omgeving/spec.md#requirement-a-collection-table-on-the-overview-may-draw-a-line-under-its-first-cell
	 *
	 * @return void
	 */
	public function testATableKeepsOnlyTheLineUnderItsFirstCell(): void {
		$tickets = ['app' => 'pipelinq', 'collection' => 'clientRequests'];
		$blocks  = (new PortalOverview())->project(
			overview: [
				[
					'type'    => 'collection',
					...$tickets,
					'display' => 'table',
					'rows'    => ['subtitleTemplate' => '{reference} · {category}', 'statusField' => 'status'],
				],
				['type' => 'collection', ...$tickets, 'display' => 'table', 'rows' => ['titleTemplate' => '{title}']],
				['type' => 'collection', ...$tickets, 'rows' => ['subtitleTemplate' => '{reference}']],
			]
		);

		$this->assertSame(
			expected: [
				['type' => 'collection', ...$tickets, 'display' => 'table', 'rows' => ['subtitleTemplate' => '{reference} · {category}']],
				['type' => 'collection', ...$tickets, 'display' => 'table'],
				['type' => 'collection', ...$tickets],
			],
			actual: $blocks
		);
	}//end testATableKeepsOnlyTheLineUnderItsFirstCell()

	/**
	 * A collection block keeps the rows it names; a malformed condition, or one on another block type, is dropped.
	 *
	 * @spec openspec/changes/portal-declared-overview/specs/site-mijn-omgeving/spec.md#requirement-a-collection-block-on-the-overview-may-keep-only-the-rows-it-names
	 *
	 * @return void
	 */
	public function testACollectionBlockKeepsTheRowsItNames(): void {
		$tickets = ['app' => 'pipelinq', 'collection' => 'clientRequests'];
		$where   = ['field' => 'status', 'in' => ['open', '', 7, 'awaiting_customer']];
		$blocks  = (new PortalOverview())->project(
			overview: [
				['type' => 'collection', ...$tickets, 'where' => $where],
				['type' => 'collection', ...$tickets, 'where' => ['field' => 'status']],
				['type' => 'detail', ...$tickets, 'where' => $where],
			]
		);

		$this->assertSame(
			expected: [
				['type' => 'collection', ...$tickets, 'where' => ['field' => 'status', 'in' => ['open', 'awaiting_customer']]],
				['type' => 'collection', ...$tickets],
				['type' => 'detail', ...$tickets],
			],
			actual: $blocks
		);
	}//end testACollectionBlockKeepsTheRowsItNames()

	/**
	 * A collection block picks its columns in its order; names that are no identifier, repeats, and columns on another block type are dropped.
	 *
	 * @spec openspec/changes/portal-declared-overview/specs/site-mijn-omgeving/spec.md#requirement-a-collection-block-on-the-overview-may-pick-its-columns
	 *
	 * @return void
	 */
	public function testACollectionBlockPicksItsColumns(): void {
		$tickets = ['app' => 'pipelinq', 'collection' => 'clientRequests'];
		$blocks  = (new PortalOverview())->project(
			overview: [
				['type' => 'collection', ...$tickets, 'columns' => ['title', 'status', '', 7, 'title', 'agreement']],
				['type' => 'collection', ...$tickets, 'columns' => 'title'],
				['type' => 'collection', ...$tickets, 'columns' => ['', 7]],
				['type' => 'detail', ...$tickets, 'columns' => ['title']],
			]
		);

		$this->assertSame(
			expected: [
				['type' => 'collection', ...$tickets, 'columns' => ['title', 'status', 'agreement']],
				['type' => 'collection', ...$tickets],
				['type' => 'collection', ...$tickets],
				['type' => 'detail', ...$tickets],
			],
			actual: $blocks
		);
	}//end testACollectionBlockPicksItsColumns()

	/**
	 * A collection table on the overview may head a column itself, in each
	 * language; a column without a plain field name is dropped (board conduction/PtHome "Ticket").
	 *
	 * @spec openspec/changes/overview-column-heading/specs/site-mijn-omgeving/spec.md#requirement-a-collection-table-on-the-overview-may-head-a-column-itself
	 *
	 * @return void
	 */
	public function testACollectionBlockHeadsAColumnItself(): void {
		$tickets = ['app' => 'pipelinq', 'collection' => 'clientRequests'];
		$blocks  = (new PortalOverview())->project(
			overview: [
				[
					'type'    => 'collection',
					...$tickets,
					'columns' => [
						['field' => 'title', 'label' => 'Ticket', 'labels' => ['en' => 'Ticket']],
						'status',
						['field' => 'bad name', 'label' => 'x'],
						['label' => 'no field'],
						'handlerName',
					],
				],
			]
		);

		$this->assertSame(
			expected: [
				[
					'type'    => 'collection',
					...$tickets,
					'columns' => [
						['field' => 'title', 'label' => 'Ticket', 'labels' => ['en' => 'Ticket']],
						'status',
						'handlerName',
					],
				],
			],
			actual: $blocks
		);
	}//end testACollectionBlockHeadsAColumnItself()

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

	/**
	 * A value with every map's keys sorted, lists kept in their order.
	 *
	 * @param mixed $value The value.
	 *
	 * @return mixed
	 */
	private function keySorted(mixed $value): mixed {
		if (is_array($value) === false) {
			return $value;
		}

		$sorted = array_map(fn (mixed $item): mixed => $this->keySorted(value: $item), $value);
		if (array_is_list($sorted) === false) {
			ksort($sorted);
		}

		return $sorted;
	}//end keySorted()

	/**
	 * The client portals declare their boards' overviews (PtHome, PtStart): every block and
	 * every figure reaches the site as written, so nothing in the site files is silently dropped.
	 *
	 * @spec openspec/changes/portal-declared-overview/specs/site-mijn-omgeving/spec.md#requirement-a-portal-may-declare-its-own-overview
	 *
	 * @return void
	 */
	public function testTheClientPortalsDeclareTheirBoardsOverview(): void {
		$expected = [
			'mijn-conduction'   => [
				['greeting', 'figures', 'widget', 'collection', 'widget', 'widget', 'widget', 'inbox', 'widget', 'widget', 'widget'],
				['Omgeving', 'Tickets', 'Facturen', 'Volgende update'],
			],
			'mijn-commonground' => [
				['greeting', 'figures', 'collection', 'widget', 'collection', 'widget', 'widget', 'widget', 'widget'],
				['Beschikbaarheid', 'Gebruikers', 'Opslag', 'Apps', 'Tickets'],
			],
		];
		foreach ($expected as $site => [$types, $labels]) {
			$file   = dirname(path: __DIR__, levels: 4).'/lib/Settings/sites/'.$site.'.json';
			$raw    = json_decode(json: (string) file_get_contents(filename: $file), associative: true)['portal']['overview'];
			$blocks = (new PortalOverview())->project(overview: $raw);

			// Whole, not in the same key order: the projection writes a figure's keys in its own order.
			$this->assertSame(expected: $this->keySorted(value: $raw), actual: $this->keySorted(value: $blocks), message: $site.': the projection keeps the overview whole');
			$this->assertSame(expected: $types, actual: array_column(array: $blocks, column_key: 'type'), message: $site);
			$figureLabels = array_column(array: $blocks[1]['figures'], column_key: 'label');
			$this->assertSame(expected: $labels, actual: $figureLabels, message: $site);
			foreach ($blocks[1]['figures'] as $figure) {
				$message = $site.' '.$figure['label'].' has a calm empty value';
				$this->assertNotSame(expected: '', actual: ($figure['empty'] ?? ''), message: $message);
			}
		}
	}//end testTheClientPortalsDeclareTheirBoardsOverview()

	/**
	 * Mijn-conduction draws its maintenance card only for an environment the
	 * operator runs: a self-hosted client sees no maintenance (REQ-CES-012).
	 *
	 * @return void
	 *
	 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-a-self-hosted-client-sees-apps-against-the-app-store-only-req-ces-012
	 */
	public function testMijnConductionShowsMaintenanceOnlyForAnEnvironmentTheOperatorRuns(): void {
		$file   = dirname(path: __DIR__, levels: 4).'/lib/Settings/sites/mijn-conduction.json';
		$raw    = json_decode(json: (string) file_get_contents(filename: $file), associative: true)['portal']['overview'];
		$blocks = (new PortalOverview())->project(overview: $raw);

		$gated = array_values(array_filter($blocks, static fn (array $block): bool => isset($block['shownWhen']) === true));
		$this->assertCount(expectedCount: 1, haystack: $gated);
		$this->assertSame(expected: 'nlOwnMaintenance', actual: $gated[0]['widget']['widgetKey']);
		$this->assertSame(
			expected: ['app' => 'stackiq', 'collection' => 'clientEnvironments', 'where' => ['field' => 'kind', 'in' => ['platform', 'instance']]],
			actual: $gated[0]['shownWhen']
		);
	}//end testMijnConductionShowsMaintenanceOnlyForAnEnvironmentTheOperatorRuns()

	/**
	 * Board commonground/PtStart: health, usage and open tickets in the main column; the next
	 * update, the apps, the contract and the contact person in the side column.
	 *
	 * @spec openspec/changes/portal-declared-overview/specs/site-mijn-omgeving/spec.md#requirement-a-declared-overview-may-place-blocks-in-a-side-column
	 *
	 * @return void
	 */
	public function testMijnCommongroundPlacesItsCardsInTwoColumns(): void {
		$file   = dirname(path: __DIR__, levels: 4).'/lib/Settings/sites/mijn-commonground.json';
		$raw    = json_decode(json: (string) file_get_contents(filename: $file), associative: true)['portal']['overview'];
		$blocks = (new PortalOverview())->project(overview: $raw);

		$places = [];
		foreach ($blocks as $block) {
			$name     = ($block['widget']['widgetKey'] ?? ($block['collection'] ?? $block['type']));
			$places[] = $name.'@'.($block['place'] ?? '');
		}

		$this->assertSame(
			expected: [
				'greeting@',
				'figures@top',
				'clientEnvironmentChecks@main',
				'nlOwnUsage@main',
				'clientRequests@main',
				'nlOwnMaintenance@aside',
				'nlOwnApps@aside',
				'nlOwnFacts@aside',
				'nlOwnPeople@aside',
			],
			actual: $places
		);
	}//end testMijnCommongroundPlacesItsCardsInTwoColumns()
	/**
	 * @spec openspec/changes/portal-declared-overview/specs/site-mijn-omgeving/spec.md#requirement-a-widget-block-on-the-overview-mounts-a-live-widget
	 *
	 * @return void
	 */
	public function testAWidgetBlockKeepsAPublicWidgetAndItsPlainProps(): void {
		// A map prop keeps its plain values and one level of words; deeper maps are dropped.
		$blocks = (new PortalOverview())->project(
			overview: [
				[
					'type'   => 'widget',
					'place'  => 'main',
					'widget' => [
						'widgetKey' => 'nlOwnUsage',
						'props'     => [
							'label'   => 'Opslag en gebruikers',
							'app'     => 'stackiq',
							'bad key' => 'x',
							'link'    => ['label' => 'Alles', 'labels' => ['en' => 'All', 'deep' => ['x']], 'href' => '/mijn', 'bad key' => 'x'],
							'deep'    => ['a' => ['b' => ['c' => 'd']]],
						],
					],
				],
				['type' => 'widget'],
				['type' => 'widget', 'widget' => ['widgetKey' => 'mijnCases']],
				['type' => 'widget', 'app' => 'stackiq', 'collection' => 'x', 'widget' => ['widgetKey' => 'nlOwnUsage']],
			]
		);

		$this->assertSame(
			expected: [
				[
					'type'   => 'widget',
					'place'  => 'main',
					'widget' => [
						'widgetKey' => 'nlOwnUsage',
						'props'     => [
							'label' => 'Opslag en gebruikers',
							'app'   => 'stackiq',
							'link'  => ['label' => 'Alles', 'labels' => ['en' => 'All'], 'href' => '/mijn'],
						],
					],
				],
			],
			actual: $blocks
		);
	}//end testAWidgetBlockKeepsAPublicWidgetAndItsPlainProps()

	/**
	 * A block keeps the sentence it says without rows, per language.
	 *
	 * @spec openspec/specs/site-portal-parity/spec.md#requirement-a-contribution-page-must-render-its-blocks-req-srp-014
	 *
	 * @return void
	 */
	public function testABlockKeepsItsEmptySentence(): void {
		$blocks = (new PortalOverview())->project(
			overview: [['type' => 'collection', 'app' => 'pipelinq', 'collection' => 'clientRequests', 'empty' => ' Je hebt geen open tickets. ', 'empties' => ['en' => 'You have no open tickets.']]]
		);

		$this->assertSame('Je hebt geen open tickets.', $blocks[0]['empty']);
		$this->assertSame(['en' => 'You have no open tickets.'], $blocks[0]['empties']);
	}//end testABlockKeepsItsEmptySentence()

	/**
	 * @spec openspec/changes/archive/2026-12-31-overview-lead-average/specs/site-mijn-omgeving/spec.md#requirement-an-overview-collection-may-lead-its-table-with-its-own-sentence
	 */
	public function testCollectionKeepsItsOwnWellFormedLead(): void {
		$open    = ['where' => ['field' => 'status', 'values' => ['open']], 'many' => '{count} open,'];
		$average = ['average' => ['from' => 'occurredAt', 'to' => 'firstResponseAt'], 'text' => 'Reactietijd deze maand: {average}.'];
		$english = ['average' => ['from' => 'occurredAt', 'to' => 'firstResponseAt'], 'text' => 'Reply time this month: {average}.'];
		$blocks  = (new PortalOverview())->project(
			overview: [
				['type' => 'collection', 'app' => 'pipelinq', 'collection' => 'clientRequests', 'lead' => [$open, $average], 'leads' => ['en' => [$english], 'EN-gb' => [$english], 'de' => ['many' => '{bad}']]],
				['type' => 'collection', 'app' => 'pipelinq', 'collection' => 'a', 'lead' => ['average' => ['from' => 'x'], 'text' => '{average}']],
				['type' => 'inbox', 'lead' => [$open]],
			]
		);

		$this->assertSame([['many' => '{count} open,', 'where' => $open['where']], $average], $blocks[0]['lead']);
		$this->assertSame(['en' => [$english]], $blocks[0]['leads']);
		$this->assertArrayNotHasKey('lead', $blocks[1]);
		$this->assertArrayNotHasKey('leads', $blocks[1]);
		$this->assertArrayNotHasKey('lead', $blocks[2]);
	}//end testCollectionKeepsItsOwnWellFormedLead()
}//end class
