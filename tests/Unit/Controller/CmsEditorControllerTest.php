<?php

/**
 * CmsEditorControllerTest
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Controller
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

namespace OCA\Portaliq\Tests\Unit\Controller;

use OCA\Portaliq\Contribution\ContributionPageOutline;
use OCA\Portaliq\Controller\CmsEditorController;
use OCA\Portaliq\Service\Cms\CmsPublishValidator;
use OCA\Portaliq\Service\Cms\PortalPageGrids;
use OCA\Portaliq\Service\Cms\PreviewAccounts;
use OCA\Portaliq\Service\CmsReader;
use OCA\Portaliq\Service\PageEditorService;
use OCA\Portaliq\Service\PortalResolver;
use OCA\Portaliq\Service\Tenancy\PortalAdminScope;
use OCP\IRequest;
use OCP\IURLGenerator;
use PHPUnit\Framework\TestCase;

/**
 * The editing probe the public site asks before offering an editing control.
 *
 * The interesting behaviour is the REFUSAL, not the success: a probe that
 * answers "no" while still naming the page behind the route hands an anonymous
 * visitor exactly what the content API refuses to tell them — whether an
 * unpublished page exists there.
 */
class CmsEditorControllerTest extends TestCase {

	/**
	 * Build the controller with doubles.
	 *
	 * @param bool        $mayEdit Whether the caller may edit.
	 * @param array|null  $portal  The resolved portal, or null.
	 * @param string|null $pageId  The page behind the route, or null.
	 *
	 * @return CmsEditorController The controller.
	 */
	private function controller(bool $mayEdit, ?array $portal = ['slug' => 'open-tilburg'], ?string $pageId = 'page-1', ?array $administers = null, ?PortalPageGrids $grids = null, ?ContributionPageOutline $outlines = null, ?PreviewAccounts $preview = null): CmsEditorController {
		$editor = $this->createMock(PageEditorService::class);
		$editor->method('mayEdit')->willReturn($mayEdit);

		$resolver = $this->createMock(PortalResolver::class);
		$resolver->method('resolve')->willReturn($portal);

		$reader = $this->createMock(CmsReader::class);
		$reader->method('identify')->willReturn($pageId);

		$scope = null;
		if ($administers !== null) {
			$scope = $this->createMock(PortalAdminScope::class);
			$scope->method('mayAdministerSlug')->willReturnCallback(static fn (string $slug): bool => in_array($slug, $administers, true));
		}

		$urls = $this->createMock(IURLGenerator::class);
		$urls->method('linkToRoute')->willReturnCallback(
			static fn (string $route, array $args = []) => '/apps/portaliq/'.($args['path'] ?? '')
		);

		return new CmsEditorController(
			'portaliq',
			$this->createMock(IRequest::class),
			$resolver,
			$reader,
			$editor,
			$urls,
			new CmsPublishValidator(),
			$scope,
			$grids,
			$outlines,
			$preview
		);
	}//end controller()


	/**
	 * A caller who may not edit is told only that.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-page-designer/spec.md#requirement-the-site-must-offer-an-editing-entry-point-only-to-a-visitor-who-may-edit
	 */
	public function testARefusalNamesNoPage(): void {
		$response = $this->controller(mayEdit: false)->editingContext('/geheim');
		$data = $response->getData();

		$this->assertFalse($data['canEdit']);
		$this->assertArrayNotHasKey('pageId', $data, 'A refusal must not disclose whether a page exists at the route.');
		$this->assertArrayNotHasKey('designerUrl', $data);
	}//end testARefusalNamesNoPage()


	/**
	 * A portal's own administrator edits the portal that serves the request,
	 * and is told only "no" on another (operate-portals-per-organisation
	 * REQ-OPO-005).
	 *
	 * @return void
	 *
	 * @spec openspec/changes/archive/2026-11-29-operate-portals-per-organisation/tasks.md#t11
	 */
	public function testAPortalAdministratorEditsOnlyTheirOwnPortal(): void {
		$own = $this->controller(mayEdit: false, portal: ['slug' => 'zeist'], administers: ['zeist'])->editingContext('/afval')->getData();
		$other = $this->controller(mayEdit: false, portal: ['slug' => 'utrecht'], administers: ['zeist'])->editingContext('/afval')->getData();
		$none = $this->controller(mayEdit: false, portal: null, administers: ['zeist'])->editingContext('/afval')->getData();

		$this->assertTrue($own['canEdit']);
		$this->assertSame('page-1', $own['pageId']);
		$this->assertSame(['canEdit' => false], $other);
		$this->assertSame(['canEdit' => false], $none);
	}//end testAPortalAdministratorEditsOnlyTheirOwnPortal()


	/**
	 * The publish check answers a portal's own administrator for that portal only.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/archive/2026-11-29-operate-portals-per-organisation/tasks.md#t11
	 */
	public function testThePublishCheckIsOpenToThePortalsOwnAdministratorOnly(): void {
		$controller = $this->controller(mayEdit: false, administers: ['zeist']);

		$this->assertSame(200, $controller->publishCheck('zeist')->getStatus());
		$this->assertSame(403, $controller->publishCheck('utrecht')->getStatus());
	}//end testThePublishCheckIsOpenToThePortalsOwnAdministratorOnly()


	/**
	 * On a Mijn route an editor gets the app, the page and its grid with the
	 * conflict marker, read for the serving portal, and the page's outline
	 * for the first grid (mijn-pages-on-grid task 6).
	 *
	 * @return void
	 *
	 * @spec openspec/changes/mijn-pages-on-grid/tasks.md#task-6
	 */
	public function testAnEditorOnAMijnRouteGetsThePageAndItsGrid(): void {
		$grid  = ['id' => 'g-1', 'updated' => '2026-12-08T10:00:00+00:00', 'body' => ['type' => 'grid', 'widgets' => []], 'draftBody' => null];
		$grids = $this->createMock(PortalPageGrids::class);
		$grids->expects($this->once())->method('forEditor')->with('open-tilburg', 'dossiq', 'mijn zaken')->willReturn($grid);

		$outline  = ['page' => ['id' => 'mijn zaken', 'blocks' => [['type' => 'cases', 'collection' => 'zaken']]], 'collections' => [['id' => 'zaken', 'label' => 'Mijn zaken']]];
		$outlines = $this->createMock(ContributionPageOutline::class);
		$outlines->expects($this->once())->method('outline')->with('dossiq', 'mijn zaken')->willReturn($outline);

		$data = $this->controller(mayEdit: true, grids: $grids, outlines: $outlines)->editingContext('/mijn/dossiq/mijn%20zaken')->getData();

		$this->assertTrue($data['canEdit']);
		$this->assertSame(['app' => 'dossiq', 'page' => 'mijn zaken', 'grid' => $grid, 'outline' => $outline], $data['mijn']);
		$this->assertNull($data['pageId']);
		$this->assertNull($data['designerUrl']);
	}//end testAnEditorOnAMijnRouteGetsThePageAndItsGrid()


	/**
	 * A portal administrator who is no page editor is not offered a Mijn page,
	 * and nobody who may not edit learns anything about its grid.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/mijn-pages-on-grid/specs/portal-mijn-page-grid/spec.md#requirement-writes-to-a-mijn-page-s-grid-must-be-governed-by-the-editor-groups-req-mpg-007
	 */
	public function testOnlyAPageEditorIsOfferedAMijnPage(): void {
		$grids = $this->createMock(PortalPageGrids::class);
		$grids->expects($this->never())->method('forEditor');
		$outlines = $this->createMock(ContributionPageOutline::class);
		$outlines->expects($this->never())->method('outline');

		$admin   = $this->controller(mayEdit: false, administers: ['open-tilburg'], grids: $grids, outlines: $outlines)->editingContext('/mijn/dossiq/zaken')->getData();
		$account = $this->controller(mayEdit: false, grids: $grids, outlines: $outlines)->editingContext('/mijn/dossiq/zaken')->getData();

		$this->assertSame(['canEdit' => false], $admin);
		$this->assertSame(['canEdit' => false], $account);
	}//end testOnlyAPageEditorIsOfferedAMijnPage()


	/**
	 * A page editor gets the accounts the portal offers for preview, with
	 * name, role and kind and nothing the server uses to read as them;
	 * anybody else gets a 403 and nothing is read (REQ-MPG-009).
	 *
	 * @return void
	 *
	 * @spec openspec/changes/mijn-pages-on-grid/specs/portal-mijn-page-grid/spec.md#requirement-a-preview-account-must-be-one-the-portal-offers-for-preview-read-only-and-logged-req-mpg-009
	 */
	public function testOnlyAPageEditorGetsThePreviewAccounts(): void {
		$preview = $this->createMock(PreviewAccounts::class);
		$preview->expects($this->once())->method('offered')->with(['slug' => 'open-tilburg'])->willReturn([
			['id' => 'account:acc-fenna', 'name' => 'Fenna Roelofs', 'role' => 'eigenaar', 'kind' => 'listed', 'account' => 'acc-fenna'],
		]);

		$response = $this->controller(mayEdit: true, preview: $preview)->previewAccounts();
		$this->assertSame(['accounts' => [['id' => 'account:acc-fenna', 'name' => 'Fenna Roelofs', 'role' => 'eigenaar', 'kind' => 'listed']]], $response->getData());
		$this->assertSame('private, no-store', $response->getHeaders()['Cache-Control']);

		$refused = $this->createMock(PreviewAccounts::class);
		$refused->expects($this->never())->method('offered');
		$admin   = $this->controller(mayEdit: false, administers: ['open-tilburg'], preview: $refused)->previewAccounts();
		$account = $this->controller(mayEdit: false, preview: $refused)->previewAccounts();
		$this->assertSame(403, $admin->getStatus());
		$this->assertSame(403, $account->getStatus());
	}//end testOnlyAPageEditorGetsThePreviewAccounts()


	/**
	 * Only `/mijn/<app>/<page>` is a Mijn page; the area's own pages are not.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/mijn-pages-on-grid/tasks.md#task-6
	 */
	public function testOnlyAnAppPageIsAMijnPage(): void {
		$this->assertSame(['app' => 'dossiq', 'page' => 'zaken'], CmsEditorController::mijnPageOf('/mijn/dossiq/zaken/'));
		$this->assertNull(CmsEditorController::mijnPageOf('/mijn/contacts'));
		$this->assertNull(CmsEditorController::mijnPageOf('/mijn/dossiq/zaken/42'));
		$this->assertNull(CmsEditorController::mijnPageOf('/over-ons'));
	}//end testOnlyAnAppPageIsAMijnPage()


	/**
	 * An editor is given the page and the way into the designer.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-page-designer/spec.md#requirement-the-site-must-offer-an-editing-entry-point-only-to-a-visitor-who-may-edit
	 */
	public function testAnEditorGetsTheDesignerLink(): void {
		$data = $this->controller(mayEdit: true)->editingContext('/over-ons')->getData();

		$this->assertTrue($data['canEdit']);
		$this->assertSame('page-1', $data['pageId']);
		$this->assertSame('/apps/portaliq/pages/page-1/layout', $data['designerUrl']);
		$this->assertSame('/apps/portaliq/pages', $data['pagesUrl']);
		// The shared index page opens its create dialog on `action=create` and
		// on nothing else, so an invented spelling makes the menu's "new page"
		// entry land on the listing with no dialog and no explanation.
		$this->assertSame('/apps/portaliq/pages?action=create', $data['newPageUrl']);
	}//end testAnEditorGetsTheDesignerLink()


	/**
	 * A route with no page behind it offers the listing, not a designer.
	 *
	 * An entry that opens a designer for no page is worse than its absence:
	 * it is a control that cannot do what it says.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-page-designer/spec.md#requirement-the-site-must-offer-an-editing-entry-point-only-to-a-visitor-who-may-edit
	 */
	public function testARouteWithNoPageOffersNoDesigner(): void {
		$data = $this->controller(mayEdit: true, pageId: null)->editingContext('/bestaat-niet')->getData();

		$this->assertTrue($data['canEdit']);
		$this->assertNull($data['pageId']);
		$this->assertNull($data['designerUrl']);
		$this->assertSame('/apps/portaliq/pages', $data['pagesUrl']);
	}//end testARouteWithNoPageOffersNoDesigner()


	/**
	 * An editor on a host that resolves to no portal still reaches the listing.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-page-designer/spec.md#requirement-the-site-must-offer-an-editing-entry-point-only-to-a-visitor-who-may-edit
	 */
	public function testNoResolvedPortalStillOffersTheListing(): void {
		$data = $this->controller(mayEdit: true, portal: null)->editingContext('/')->getData();

		$this->assertTrue($data['canEdit']);
		$this->assertNull($data['pageId']);
	}//end testNoResolvedPortalStillOffersTheListing()


	/**
	 * The answer is per-user, so it must never be cached.
	 *
	 * A shared cache in front of this endpoint holding one editor's
	 * `canEdit: true` would hand every anonymous visitor an editing control,
	 * and the designer links with it.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-page-designer/spec.md#requirement-the-site-must-offer-an-editing-entry-point-only-to-a-visitor-who-may-edit
	 */
	public function testTheAnswerIsNeverCacheable(): void {
		foreach ([true, false] as $mayEdit) {
			$headers = $this->controller(mayEdit: $mayEdit)->editingContext('/')->getHeaders();

			$this->assertSame('private, no-store', $headers['Cache-Control'] ?? null);
		}
	}//end testTheAnswerIsNeverCacheable()
}//end class
