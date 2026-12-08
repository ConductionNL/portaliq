<?php

/**
 * Portaliq CMS Editor Controller
 *
 * The one thing the public site needs from an authenticated context: whether
 * the visitor looking at this page may edit it, and where the editor is.
 *
 * @category Controller
 * @package  OCA\Portaliq\Controller
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @version GIT: <git-id>
 *
 * @link https://conduction.nl
 *
 * @spec openspec/specs/portal-page-designer/spec.md#requirement-the-site-must-offer-an-editing-entry-point-only-to-a-visitor-who-may-edit
 */

declare(strict_types=1);

namespace OCA\Portaliq\Controller;

use OCA\Portaliq\Contribution\ContributionPageOutline;
use OCA\Portaliq\Kernel\Contracts\CmsPublishValidatorInterface;
use OCA\Portaliq\Kernel\Contracts\CmsReaderInterface;
use OCA\Portaliq\Kernel\Contracts\PageEditorServiceInterface;
use OCA\Portaliq\Kernel\Contracts\PortalResolverInterface;
use OCA\Portaliq\Service\Cms\CmsPublishValidator;
use OCA\Portaliq\Service\Cms\PortalPageGrids;
use OCA\Portaliq\Service\Cms\PreviewAccounts;
use OCA\Portaliq\Service\Tenancy\PortalAdminScope;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;
use OCP\IURLGenerator;

/**
 * Answers "may I edit what I am looking at, and where".
 *
 * THIS IS NOT THE GUARD ON EDITING. The designer writes pages through
 * OpenRegister's object API, where the `page` schema's authorization block
 * decides. What this endpoint decides is whether to OFFER the editing — and
 * the two answers come from one predicate ({@see PageEditorService::mayEdit()})
 * precisely so an offer that leads to a refusal is a bug in one place rather
 * than a disagreement between two.
 *
 * IT IS ALSO NOT AN EXISTENCE ORACLE. A caller who may not edit is told only
 * that, and is never told whether a page exists at the route they asked about —
 * the public content API already refuses to distinguish an unpublished page
 * from a route that never existed, and an editing probe that leaked the
 * difference would hand back what that refusal protects.
 *
 * @spec openspec/specs/portal-page-designer/spec.md#requirement-the-site-must-offer-an-editing-entry-point-only-to-a-visitor-who-may-edit
 */
class CmsEditorController extends Controller {


	/**
	 * Constructor.
	 *
	 * @param string            $appName    The app id.
	 * @param IRequest          $request    The request.
	 * @param PortalResolverInterface    $resolver   Resolves the serving portal, exactly as the content API does.
	 * @param CmsReaderInterface         $reader     Resolves a route to the page behind it.
	 * @param PageEditorServiceInterface $pageEditor Decides whether this caller may edit.
	 * @param IURLGenerator     $urls       Builds the links into the app.
	 * @param CmsPublishValidatorInterface $publishValidator Finds what would render broken before publishing.
	 * @param PortalAdminScope|null        $scope            The portal's own administrators, who edit that portal only.
	 * @param PortalPageGrids|null         $pageGrids        A Mijn page's grid, handed to the editor after the guard.
	 * @param PreviewAccounts|null         $previewAccounts The accounts a page editor may preview a Mijn page as.
	 * @param ContributionPageOutline|null $outlines         A Mijn page's blocks and collection names, for the editor's first grid; never a row.
	 *
	 * @return void
	 */
	public function __construct(
		string $appName,
		IRequest $request,
		private readonly PortalResolverInterface $resolver,
		private readonly CmsReaderInterface $reader,
		private readonly PageEditorServiceInterface $pageEditor,
		private readonly IURLGenerator $urls,
		private readonly CmsPublishValidatorInterface $publishValidator = new CmsPublishValidator(),
		private readonly ?PortalAdminScope $scope = null,
		private readonly ?PortalPageGrids $pageGrids = null,
		private readonly ?ContributionPageOutline $outlines = null,
		private readonly ?PreviewAccounts $previewAccounts = null,
	) {
		parent::__construct(appName: $appName, request: $request);
	}//end __construct()


	/**
	 * The editing context for one route of the serving portal.
	 *
	 * @param string|null $route  The in-site route being viewed, leading slash optional.
	 * @param string|null $portal Explicit portal slug, for a consumer not using the host.
	 *
	 * @return JSONResponse `{canEdit}` always; the page and its editor only for an editor.
	 *
	 * @spec openspec/specs/portal-page-designer/spec.md#requirement-the-site-must-offer-an-editing-entry-point-only-to-a-visitor-who-may-edit
	 * @spec openspec/changes/archive/2026-11-29-operate-portals-per-organisation/tasks.md#t11
	 */
	#[NoAdminRequired]
	#[NoCSRFRequired]
	public function editingContext(?string $route = null, ?string $portal = null): JSONResponse {
		// THE AUTHORIZATION GUARD, and it comes first for a reason: everything
		// below reads content with RBAC bypassed, including unpublished pages.
		// A portal's own administrators (operate-portals-per-organisation
		// REQ-OPO-005) pass only for the portal that serves this request; the
		// resolve is the public content API's own and reads nothing unpublished.
		$editor = $this->pageEditor->mayEdit();
		if ($editor === false && $this->scope === null) {
			return $this->uncacheable(payload: ['canEdit' => false]);
		}

		$resolved = $this->resolver->resolve(request: $this->request, portalSlug: $portal);
		if ($editor === false && ($resolved === null || $this->scope->mayAdministerSlug(slug: (string)($resolved['slug'] ?? '')) === false)) {
			return $this->uncacheable(payload: ['canEdit' => false]);
		}

		if ($resolved === null) {
			// An editor on a host that resolves to no portal can still be sent
			// to the page list — there is simply no page to name.
			return $this->uncacheable(payload: $this->context(pageId: null));
		}

		$normalised = '/'.ltrim((string)($route ?? ''), '/');
		$mijn       = self::mijnPageOf(route: $normalised);
		if ($mijn !== null) {
			// A Mijn page is edited by the page editor groups only; a portal
			// administrator who is not one is not offered it (mijn-pages-on-grid REQ-MPG-007).
			if ($editor === false) {
				return $this->uncacheable(payload: ['canEdit' => false]);
			}

			$payload         = $this->context(pageId: null);
			$payload['mijn'] = $mijn + [
				'grid'    => $this->pageGrids?->forEditor(portal: (string)$resolved['slug'], app: $mijn['app'], page: $mijn['page']),
				'outline' => $this->outlines?->outline(app: $mijn['app'], page: $mijn['page']),
			];
			return $this->uncacheable(payload: $payload);
		}

		$pageId = $this->reader->identify(portal: (string)$resolved['slug'], route: $normalised);

		return $this->uncacheable(payload: $this->context(pageId: $pageId));
	}//end editingContext()


	/**
	 * The accounts the serving portal offers its page editors to preview a
	 * Mijn page as: the example residents and the portal's `previewAccounts`,
	 * each with its name and role (mijn-pages-on-grid REQ-MPG-009). Page
	 * editors only: a portal administrator who is no page editor, and every
	 * portal account, get a 403.
	 *
	 * @param string|null $portal Explicit portal slug, for a consumer not using the host.
	 *
	 * @return JSONResponse `{accounts: [{id, name, role, kind}]}`.
	 *
	 * @spec openspec/changes/mijn-pages-on-grid/specs/portal-mijn-page-grid/spec.md#requirement-a-preview-account-must-be-one-the-portal-offers-for-preview-read-only-and-logged-req-mpg-009
	 */
	#[NoAdminRequired]
	#[NoCSRFRequired]
	public function previewAccounts(?string $portal = null): JSONResponse {
		if ($this->pageEditor->mayEdit() === false) {
			return $this->uncacheable(payload: ['error' => 'forbidden'], status: Http::STATUS_FORBIDDEN);
		}

		$resolved = $this->resolver->resolve(request: $this->request, portalSlug: $portal);
		if ($resolved === null || $this->previewAccounts === null) {
			return $this->uncacheable(payload: ['accounts' => []]);
		}

		$accounts = array_map(
			static fn (array $account): array => ['id' => $account['id'], 'name' => $account['name'], 'role' => $account['role'], 'kind' => $account['kind']],
			$this->previewAccounts->offered(portal: $resolved)
		);

		return $this->uncacheable(payload: ['accounts' => $accounts]);
	}//end previewAccounts()


	/**
	 * What would render broken if this portal's content went out as it is:
	 * a menu item pointing at no page, a portal with no front page, two pages
	 * on one route (blocking), and a menu item pointing at a draft page (a
	 * warning). Drafts are included, so an editor can check before publishing.
	 *
	 * @param string $portal The portal slug.
	 *
	 * @return JSONResponse `{ok, blocking[], warnings[]}`, 400 for a bad slug, 403 for a person who may not edit.
	 *
	 * @contract exclude the read-only check is covered by CmsPublishValidatorTest; the controller only adds the editor check and the header
	 *
	 * @spec openspec/changes/archive/2026-11-25-portal-cms-admin-ui/tasks.md#task-2
	 * @spec openspec/changes/archive/2026-11-29-operate-portals-per-organisation/tasks.md#t11
	 */
	#[NoAdminRequired]
	#[NoCSRFRequired]
	public function publishCheck(string $portal = ''): JSONResponse {
		if ($this->pageEditor->mayEdit() === false && $this->scope?->mayAdministerSlug(slug: $portal) !== true) {
			return $this->uncacheable(payload: ['error' => 'forbidden'], status: Http::STATUS_FORBIDDEN);
		}

		if (preg_match('/^[a-z0-9][a-z0-9-]{0,62}$/', $portal) !== 1) {
			return $this->uncacheable(payload: ['error' => 'invalid_portal'], status: Http::STATUS_BAD_REQUEST);
		}

		$found = $this->publishValidator->check(
			pages: $this->reader->rowsForCheck(portal: $portal, schema: 'page'),
			menus: $this->reader->rowsForCheck(portal: $portal, schema: 'menu')
		);

		return $this->uncacheable(payload: ['ok' => ($found['blocking'] === [])] + $found);
	}//end publishCheck()

	/**
	 * The editor's context payload.
	 *
	 * @param string|null $pageId The page at the requested route, when there is one.
	 *
	 * @return array<string, mixed> The payload.
	 */
	private function context(?string $pageId): array {
		$payload = [
			'canEdit'     => true,
			'pageId'      => $pageId,
			'pagesUrl'    => $this->urls->linkToRoute('portaliq.dashboard.catchAll', ['path' => 'pages']),
			// `action=create` is the shared index page's OWN contract
			// (`CnIndexPage::maybeOpenCreateFromQuery()`), not a name invented
			// here. A menu entry called "new page" that merely lands on the
			// listing is a label promising more than the link delivers — and
			// the first invented spelling, `?new=page`, did exactly that: the
			// list opened, no dialog, nothing to tell the editor why.
			'newPageUrl'  => $this->urls->linkToRoute('portaliq.dashboard.catchAll', ['path' => 'pages']).'?action=create',
			'designerUrl' => null,
		];

		if ($pageId !== null) {
			$payload['designerUrl'] = $this->urls->linkToRoute(
				'portaliq.dashboard.catchAll',
				['path' => 'pages/'.$pageId.'/layout']
			);
		}

		return $payload;
	}//end context()


	/**
	 * The contributing app and page of a Mijn route (`/mijn/<app>/<page>`), or null for any other route.
	 *
	 * @param string $route The normalised route.
	 *
	 * @return array{app: string, page: string}|null
	 *
	 * @spec openspec/changes/mijn-pages-on-grid/tasks.md#task-6
	 */
	public static function mijnPageOf(string $route): ?array {
		if (preg_match('#^/mijn/([^/]+)/([^/]+)/?$#', $route, $match) !== 1) {
			return null;
		}

		return ['app' => rawurldecode($match[1]), 'page' => rawurldecode($match[2])];
	}//end mijnPageOf()

	/**
	 * A response that must never be cached.
	 *
	 * The answer is per-USER — it is the difference between a page that offers
	 * editing and one that does not. A shared cache in front of this endpoint
	 * holding one visitor's `canEdit: true` would hand every anonymous visitor
	 * an editing control, and the control's own links with it.
	 *
	 * @param array<string, mixed> $payload The response body.
	 * @param int                  $status  The HTTP status.
	 *
	 * @return JSONResponse The response.
	 */
	private function uncacheable(array $payload, int $status = Http::STATUS_OK): JSONResponse {
		$response = new JSONResponse($payload, $status);
		$response->addHeader('Cache-Control', 'private, no-store');

		return $response;
	}//end uncacheable()
}//end class
