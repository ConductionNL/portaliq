<?php

/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @category Controller
 * @package  OCA\Portaliq\Controller
 * @copyright 2026 Conduction B.V.
 * @author   Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license  EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 * @link     https://conduction.nl
 */

declare(strict_types=1);

namespace OCA\Portaliq\Controller;

use OCA\Portaliq\Kernel\Contracts\PageEditorServiceInterface;
use OCA\Portaliq\Kernel\Contracts\PortalResolverInterface;
use OCA\Portaliq\Service\Cms\PreviewAccounts;
use OCA\Portaliq\Service\Cms\PreviewPage;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;
use OCP\IUserSession;

/**
 * What a page editor may preview a Mijn page as (mijn-pages-on-grid
 * REQ-MPG-009). Page editors only: a portal administrator who is no page
 * editor, and every portal account, get a 403 and nothing is read.
 *
 * @spec openspec/changes/archive/2026-12-10-mijn-pages-on-grid/tasks.md#task-7
 */
class CmsPreviewController extends Controller {

	/**
	 * Constructor.
	 *
	 * @param string                     $appName    The app id.
	 * @param IRequest                   $request    The request.
	 * @param PortalResolverInterface    $resolver   Resolves the serving portal, as the content API does.
	 * @param PageEditorServiceInterface $pageEditor Decides whether this caller may edit.
	 * @param PreviewAccounts            $accounts   The accounts the portal offers for preview.
	 * @param PreviewPage                $preview    Reads a Mijn page as an offered account, read only and audited.
	 * @param IUserSession               $session    The editor asking, for the audit record.
	 */
	public function __construct(
		string $appName,
		IRequest $request,
		private readonly PortalResolverInterface $resolver,
		private readonly PageEditorServiceInterface $pageEditor,
		private readonly PreviewAccounts $accounts,
		private readonly PreviewPage $preview,
		private readonly IUserSession $session,
	) {
		parent::__construct(appName: $appName, request: $request);
	}//end __construct()

	/**
	 * The accounts the serving portal offers its page editors to preview a
	 * Mijn page as, each with its name and role; never the account or user
	 * id the server reads with.
	 *
	 * @param string|null $portal Explicit portal slug, for a consumer not using the host.
	 *
	 * @return JSONResponse `{accounts: [{id, name, role, kind}]}`, or a 403.
	 *
	 * @spec openspec/specs/portal-mijn-page-grid/spec.md#requirement-a-preview-account-must-be-one-the-portal-offers-for-preview-read-only-and-logged-req-mpg-009
	 */
	#[NoAdminRequired]
	#[NoCSRFRequired]
	public function previewAccounts(?string $portal = null): JSONResponse {
		if ($this->pageEditor->mayEdit() === false) {
			return self::uncacheable(payload: ['error' => 'forbidden'], status: Http::STATUS_FORBIDDEN);
		}

		$resolved = $this->resolver->resolve(request: $this->request, portalSlug: $portal);
		if ($resolved === null) {
			return self::uncacheable(payload: ['accounts' => []]);
		}

		$accounts = array_map(
			static fn (array $account): array => ['id' => $account['id'], 'name' => $account['name'], 'role' => $account['role'], 'kind' => $account['kind']],
			$this->accounts->offered(portal: $resolved)
		);

		return self::uncacheable(payload: ['accounts' => $accounts]);
	}//end previewAccounts()

	/**
	 * A Mijn page as an offered account sees it: the page, its published grid
	 * arranged for that account, and the rows of the page's collections, read
	 * only and recorded in the audit trail. An account this portal does not
	 * offer answers 404 exactly like an unknown one, as does a page the
	 * account's aggregate does not hold.
	 *
	 * @param string      $account The offered account's id, from previewAccounts().
	 * @param string      $app     The contributing app.
	 * @param string      $page    The contribution page's id.
	 * @param string|null $portal  Explicit portal slug, for a consumer not using the host.
	 *
	 * @return JSONResponse `{account: {id, name, role, kind}, page, collections, rows}`, a 403 or a 404.
	 *
	 * @spec openspec/specs/portal-mijn-page-grid/spec.md#requirement-a-preview-account-must-be-one-the-portal-offers-for-preview-read-only-and-logged-req-mpg-009
	 */
	#[NoAdminRequired]
	#[NoCSRFRequired]
	public function preview(string $account='', string $app='', string $page='', ?string $portal=null): JSONResponse {
		if ($this->pageEditor->mayEdit() === false) {
			return self::uncacheable(payload: ['error' => 'forbidden'], status: Http::STATUS_FORBIDDEN);
		}

		$resolved = $this->resolver->resolve(request: $this->request, portalSlug: $portal);
		$offered  = $this->offered(portal: $resolved, account: $account);
		if ($resolved === null || $offered === null) {
			return self::notFound();
		}

		$read = $this->preview->read(
			request: $this->request,
			portal: $resolved,
			offered: $offered,
			target: ['app' => $app, 'page' => $page, 'editor' => (string)$this->session->getUser()?->getUID()]
		);
		if ($read === null) {
			return self::notFound();
		}

		$shown = ['id' => $offered['id'], 'name' => $offered['name'], 'role' => $offered['role'], 'kind' => $offered['kind']];

		return self::uncacheable(payload: ['account' => $shown] + $read);
	}//end preview()

	/**
	 * The offered account with this id on the resolved portal, or null.
	 *
	 * @param array<string, mixed>|null $portal  The resolved portal, null for none.
	 * @param string                    $account The id the edit mode sent.
	 *
	 * @return array{id: string, name: string, role: string, kind: string, account: string}|null
	 */
	private function offered(?array $portal, string $account): ?array {
		if ($portal === null) {
			return null;
		}

		return $this->accounts->offeredFor(portal: $portal, id: $account);
	}//end offered()

	/**
	 * The one answer for an account not offered, an unknown one and a page
	 * the account does not get.
	 *
	 * @return JSONResponse
	 */
	private static function notFound(): JSONResponse {
		return self::uncacheable(payload: ['error' => 'not_found'], status: Http::STATUS_NOT_FOUND);
	}//end notFound()

	/**
	 * A JSON answer no cache keeps: it is about this caller.
	 *
	 * @param array<string, mixed> $payload The body.
	 * @param int                  $status  The status.
	 *
	 * @return JSONResponse
	 */
	private static function uncacheable(array $payload, int $status=Http::STATUS_OK): JSONResponse {
		$response = new JSONResponse($payload, $status);
		$response->addHeader('Cache-Control', 'private, no-store');

		return $response;
	}//end uncacheable()
}//end class
