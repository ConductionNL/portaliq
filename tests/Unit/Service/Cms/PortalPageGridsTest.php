<?php

/**
 * PortalPageGrids: a Mijn page's published grid, read server-side for the
 * serving portal and arranged against what the resident gets
 * (mijn-pages-on-grid REQ-MPG-003, REQ-MPG-004, REQ-MPG-007, REQ-MPG-008).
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
 * @spec openspec/changes/archive/2026-12-10-mijn-pages-on-grid/tasks.md#task-2
 *
 * phpcs:disable CustomSniffs.Functions.NamedParameters
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Cms;

use OCA\Portaliq\Service\Cms\GridBlockReference;
use OCA\Portaliq\Service\Cms\PortalPageGrids;
use OCA\Portaliq\Service\CmsRows;
use OCA\Portaliq\Service\PortalRegisterContext;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;

#[CoversClass(PortalPageGrids::class)]
#[CoversClass(GridBlockReference::class)]
class PortalPageGridsTest extends TestCase {

	/**
	 * dossiq's Mijn zaken page as the resident gets it.
	 *
	 * @var array<string, mixed>
	 */
	private const PAGE = [
		'id'     => 'mijn-zaken',
		'blocks' => [
			['type' => 'steps', 'collection' => 'zaken'],
			['type' => 'documents', 'collection' => 'stukken'],
		],
	];

	/**
	 * A published body: the steps 8 wide, the documents 4 beside, a paragraph below.
	 *
	 * @var array<string, mixed>
	 */
	private const BODY = [
		'type'    => 'grid',
		'widgets' => [
			['id' => 'w1', 'widgetKey' => 'mijnSteps', 'gridX' => 0, 'gridY' => 0, 'gridWidth' => 8, 'gridHeight' => 2, 'props' => ['block' => ['app' => 'dossiq', 'page' => 'mijn-zaken', 'type' => 'steps', 'collection' => 'zaken'], 'display' => 'bars']],
			['id' => 'w2', 'widgetKey' => 'mijnDocuments', 'gridX' => 8, 'gridY' => 0, 'gridWidth' => 4, 'gridHeight' => 3, 'props' => ['block' => ['app' => 'dossiq', 'page' => 'mijn-zaken', 'type' => 'documents', 'collection' => 'stukken']]],
			['id' => 'w3', 'widgetKey' => 'nlParagraph', 'gridX' => 0, 'gridY' => 3, 'gridWidth' => 12, 'gridHeight' => 1, 'props' => ['text' => 'Vragen? Bel ons.']],
		],
	];

	public function testAConvertedPageCarriesItsPublishedGridAndNeverTheDraft(): void {
		$grids = $this->grids(rows: [[
			'portal' => 'zeist', 'app' => 'dossiq', 'page' => 'mijn-zaken', 'body' => self::BODY,
			'draftBody' => ['type' => 'grid', 'widgets' => [['id' => 'secret', 'widgetKey' => 'nlParagraph', 'props' => ['text' => 'concept']]]],
		]], expectPortal: 'zeist');

		$out  = $grids->withGrids(aggregate: $this->aggregate(), portal: 'zeist');
		$page = $out['contributions'][0]['pages'][0];

		$this->assertSame(['w1', 'w2', 'w3'], array_column($page['grid']['widgets'], 'id'));
		$this->assertSame([8, 4], [$page['grid']['widgets'][0]['gridWidth'], $page['grid']['widgets'][1]['gridWidth']]);
		$this->assertStringNotContainsString('concept', (string)json_encode($out));
		$this->assertArrayNotHasKey('draftBody', $page);
		$this->assertArrayNotHasKey('grid', $out['contributions'][0]['pages'][1], 'an unconverted page keeps blockLayout');
	}//end testAConvertedPageCarriesItsPublishedGridAndNeverTheDraft()

	public function testAnotherPortalsGridIsNeverServed(): void {
		// The query is scoped to the serving portal; a row of another portal that slips through is ignored.
		$grids = $this->grids(rows: [['portal' => 'utrecht', 'app' => 'dossiq', 'page' => 'mijn-zaken', 'body' => self::BODY]], expectPortal: 'zeist');

		$out = $grids->withGrids(aggregate: $this->aggregate(), portal: 'zeist');

		$this->assertArrayNotHasKey('grid', $out['contributions'][0]['pages'][0]);
	}//end testAnotherPortalsGridIsNeverServed()

	public function testWithoutAPortalNothingIsRead(): void {
		$rows = $this->createMock(CmsRows::class);
		$rows->expects($this->never())->method('query');
		$grids = new PortalPageGrids($this->createMock(ContainerInterface::class), $this->createMock(LoggerInterface::class), $this->context(), $rows);

		$this->assertSame($this->aggregate(), $grids->withGrids(aggregate: $this->aggregate(), portal: ''));
	}//end testWithoutAPortalNothingIsRead()

	public function testABlockOfAnotherAppIsDropped(): void {
		$body                        = self::BODY;
		$body['widgets'][1]['props'] = ['block' => ['app' => 'shillinq', 'page' => 'mijn-zaken', 'type' => 'documents', 'collection' => 'stukken']];

		$grid = PortalPageGrids::arranged(body: $body, page: self::PAGE, app: 'dossiq');

		$this->assertNotContains('w2', array_column($grid['widgets'], 'id'));
		$this->assertStringNotContainsString('shillinq', (string)json_encode($grid));
	}//end testABlockOfAnotherAppIsDropped()

	public function testABlockTheResidentDoesNotGetIsDroppedAndAMijnWidgetWithoutABlockToo(): void {
		// The trust filter took the documents block out of the page before it got here.
		$page                   = self::PAGE;
		$page['blocks']         = [self::PAGE['blocks'][0]];
		$body                   = self::BODY;
		$body['widgets'][]      = ['id' => 'w4', 'widgetKey' => 'mijnCases', 'gridX' => 0, 'gridY' => 4, 'gridWidth' => 12, 'gridHeight' => 2];

		$grid = PortalPageGrids::arranged(body: $body, page: $page, app: 'dossiq');

		$this->assertSame(['w1', 'w3'], array_column($grid['widgets'], 'id'));
	}//end testABlockTheResidentDoesNotGetIsDroppedAndAMijnWidgetWithoutABlockToo()

	public function testABlockTheAppAddsLaterStandsBelowTheGridFullWidth(): void {
		$page             = self::PAGE;
		$page['blocks'][] = ['type' => 'timeline', 'collection' => 'zaken', 'display' => 'compact'];

		$grid  = PortalPageGrids::arranged(body: self::BODY, page: $page, app: 'dossiq');
		$added = end($grid['widgets']);

		$this->assertSame('mijnTimeline', $added['widgetKey']);
		$this->assertSame([0, 4, 12], [$added['gridX'], $added['gridY'], $added['gridWidth']]);
		$this->assertTrue($added['added']);
		$this->assertSame(
			['app' => 'dossiq', 'page' => 'mijn-zaken', 'type' => 'timeline', 'collection' => 'zaken', 'blockDisplay' => 'compact'],
			$added['props']['block']
		);
	}//end testABlockTheAppAddsLaterStandsBelowTheGridFullWidth()

	public function testOneBlockIsPlacedOnceAndTwoBlocksOnOneCollectionAreToldApart(): void {
		$page = ['id' => 'p', 'blocks' => [['type' => 'messages', 'collection' => 'm', 'display' => 'list'], ['type' => 'messages', 'collection' => 'm', 'display' => 'recent']]];
		$ref  = ['app' => 'a', 'page' => 'p', 'type' => 'messages', 'collection' => 'm'];
		$body = ['type' => 'grid', 'widgets' => [
			['id' => 'x', 'widgetKey' => 'mijnMessages', 'gridX' => 0, 'gridY' => 0, 'gridWidth' => 6, 'gridHeight' => 2, 'props' => ['block' => $ref + ['blockDisplay' => 'recent']]],
			['id' => 'y', 'widgetKey' => 'mijnMessages', 'gridX' => 6, 'gridY' => 0, 'gridWidth' => 6, 'gridHeight' => 2, 'props' => ['block' => $ref + ['blockDisplay' => 'recent']]],
		]];

		$grid = PortalPageGrids::arranged(body: $body, page: $page, app: 'a');

		$this->assertSame(['x', 'added-1'], array_column($grid['widgets'], 'id'));
		$this->assertSame('list', $grid['widgets'][1]['props']['block']['blockDisplay']);
	}//end testOneBlockIsPlacedOnceAndTwoBlocksOnOneCollectionAreToldApart()

	public function testSeveralAddedBlocksStackBelowEachOtherByTheAddedHeight(): void {
		$page = ['id' => 'p', 'blocks' => [['type' => 'messages', 'collection' => 'm'], ['type' => 'timeline', 'collection' => 't']]];

		$grid = PortalPageGrids::arranged(body: ['type' => 'grid', 'widgets' => []], page: $page, app: 'a');

		$this->assertSame(['added-1', 'added-2'], array_column($grid['widgets'], 'id'));
		$this->assertSame([0, PortalPageGrids::ADDED_HEIGHT], array_column($grid['widgets'], 'gridY'));
	}//end testSeveralAddedBlocksStackBelowEachOtherByTheAddedHeight()

	public function testOnlyTheStoredWidgetShapeIsHandedOn(): void {
		$body                          = self::BODY;
		$body['widgets'][2]['private'] = 'not for the site';

		$grid = PortalPageGrids::arranged(body: $body, page: self::PAGE, app: 'dossiq');

		$this->assertArrayNotHasKey('private', $grid['widgets'][2]);
	}//end testOnlyTheStoredWidgetShapeIsHandedOn()

	public function testAnEditorGetsOnePagesGridWithItsMarkerAndDraft(): void {
		$reader = $this->createMock(CmsRows::class);
		$reader->expects($this->once())->method('query')
			->with(PortalPageGrids::SCHEMA, ['portal' => 'zeist', 'app' => 'dossiq', 'page' => 'mijn-zaken'])
			->willReturn([
				['portal' => 'utrecht', 'app' => 'dossiq', 'page' => 'mijn-zaken', 'body' => self::BODY],
				['portal' => 'zeist', 'app' => 'dossiq', 'page' => 'mijn-zaken', 'body' => self::BODY, 'draftBody' => ['type' => 'grid', 'widgets' => []], '@self' => ['id' => 'g-1', 'updated' => '2026-12-08T10:00:00+00:00']],
			]);
		$reader->method('rowId')->willReturn('g-1');
		$grids = new PortalPageGrids($this->createMock(ContainerInterface::class), $this->createMock(LoggerInterface::class), $this->context(), $reader);

		$grid = $grids->forEditor(portal: 'zeist', app: 'dossiq', page: 'mijn-zaken');

		$this->assertSame('g-1', $grid['id']);
		$this->assertSame('2026-12-08T10:00:00+00:00', $grid['updated']);
		$this->assertSame(self::BODY, $grid['body']);
		$this->assertSame(['type' => 'grid', 'widgets' => []], $grid['draftBody']);
		$this->assertNull($grids->forEditor(portal: '', app: 'dossiq', page: 'mijn-zaken'));
	}//end testAnEditorGetsOnePagesGridWithItsMarkerAndDraft()

	public function testAResidentCannotReadAGridDirectly(): void {
		// The grid's read rule names the staff group only; residents read it through this reader alone.
		$register = json_decode((string)file_get_contents(__DIR__.'/../../../../lib/Settings/portaliq_register.json'), true);
		$schema   = $register['components']['schemas'][PortalPageGrids::SCHEMA];

		$this->assertSame(['portaliq-medewerkers'], $schema['authorization']['read']);
		$this->assertNotContains('public', (array)($schema['authorization']['read'] ?? []));
	}//end testAResidentCannotReadAGridDirectly()

	public function testASecondGridForTheSamePageIsRefusedAtTheWrite(): void {
		// REQ-MPG-010: OpenRegister's uniqueness listener refuses a create or update that
		// repeats a stored grid's portal, app and page, looked up without the writer's read rights.
		$schema      = $this->gridSchema();
		$constraints = $schema['configuration']['uniqueConstraints'];

		$this->assertCount(1, $constraints);
		$this->assertSame('refuse', $constraints[0]['action']);
		$this->assertSame(['portal', 'app', 'page'], $constraints[0]['properties']);
		$this->assertSame($schema['required'], $constraints[0]['properties']);
		$this->assertArrayNotHasKey('identity', $constraints[0]);
	}//end testASecondGridForTheSamePageIsRefusedAtTheWrite()

	public function testTheUniquenessGuardLeavesTheGridsRightsAsShipped(): void {
		// Who may read or write a grid is not the guard's business: the shipped rule stays
		// read and export for staff, and the writes are granted by the editor groups alone.
		$this->assertSame(
			['read' => ['portaliq-medewerkers'], 'export' => ['portaliq-medewerkers']],
			$this->gridSchema()['authorization']
		);
	}//end testTheUniquenessGuardLeavesTheGridsRightsAsShipped()

	/**
	 * The shipped `portalPageGrid` schema.
	 *
	 * @return array<string, mixed>
	 */
	private function gridSchema(): array {
		$register = json_decode((string)file_get_contents(__DIR__.'/../../../../lib/Settings/portaliq_register.json'), true);

		return $register['components']['schemas'][PortalPageGrids::SCHEMA];
	}//end gridSchema()

	public function testAnEditorGetsNullMarkersForAGridNotYetDraftedAndNullWithoutOne(): void {
		$reader = $this->createMock(CmsRows::class);
		$reader->method('query')->willReturnOnConsecutiveCalls(
			[['portal' => 'zeist', 'app' => 'dossiq', 'page' => 'mijn-zaken', 'body' => self::BODY, 'draftBody' => 'not-a-body']],
			[['portal' => 'zeist', 'app' => 'dossiq', 'page' => 'andere-pagina']]
		);
		$reader->method('rowId')->willReturn('g-2');
		$grids = new PortalPageGrids($this->createMock(ContainerInterface::class), $this->createMock(LoggerInterface::class), $this->context(), $reader);

		$this->assertSame(
			['id' => 'g-2', 'updated' => null, 'body' => self::BODY, 'draftBody' => null],
			$grids->forEditor(portal: 'zeist', app: 'dossiq', page: 'mijn-zaken')
		);
		$this->assertNull($grids->forEditor(portal: 'zeist', app: 'dossiq', page: 'mijn-zaken'));
	}//end testAnEditorGetsNullMarkersForAGridNotYetDraftedAndNullWithoutOne()

	public function testAStoredWidgetWithoutAKeyIsDropped(): void {
		$body              = self::BODY;
		$body['widgets'][] = 'not-a-widget';
		$body['widgets'][] = ['id' => 'w5', 'widgetKey' => 42, 'props' => []];

		$grid = PortalPageGrids::arranged(body: $body, page: self::PAGE, app: 'dossiq');

		$this->assertSame(['w1', 'w2', 'w3'], array_column($grid['widgets'], 'id'));
	}//end testAStoredWidgetWithoutAKeyIsDropped()

	/**
	 * The reader over these rows, asserting the query is scoped to the portal.
	 *
	 * @param array<int, array<string, mixed>> $rows         The rows the query answers.
	 * @param string                           $expectPortal The portal the query must name.
	 *
	 * @return PortalPageGrids
	 */
	private function grids(array $rows, string $expectPortal): PortalPageGrids {
		$reader = $this->createMock(CmsRows::class);
		$reader->expects($this->once())->method('query')->with(PortalPageGrids::SCHEMA, ['portal' => $expectPortal])->willReturn($rows);

		return new PortalPageGrids($this->createMock(ContainerInterface::class), $this->createMock(LoggerInterface::class), $this->context(), $reader);
	}//end grids()

	/**
	 * @return PortalRegisterContext
	 */
	private function context(): PortalRegisterContext {
		return $this->createMock(PortalRegisterContext::class);
	}//end context()

	/**
	 * A resident's aggregate: dossiq with Mijn zaken and Facturen.
	 *
	 * @return array<string, mixed>
	 */
	private function aggregate(): array {
		return [
			'audience'      => 'client',
			'contributions' => [[
				'app'   => 'dossiq',
				'pages' => [self::PAGE, ['id' => 'facturen', 'blocks' => [['type' => 'collection', 'collection' => 'facturen']]]],
			]],
		];
	}//end aggregate()
}//end class
