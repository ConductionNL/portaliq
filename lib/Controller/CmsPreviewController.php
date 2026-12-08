<?php

/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @category Controller
 * @package  OCA\Portaliq\Controller
 * @author   Conduction Development Team <info@conduction.nl>
 * @license  EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 * @link     https://conduction.nl
 */

declare(strict_types=1);

namespace OCA\Portaliq\Controller;

use OCA\Portaliq\Kernel\Contracts\PageEditorServiceInterface;
use OCA\Portaliq\Kernel\Contracts\PortalResolverInterface;
use OCA\Portaliq\Service\Cms\PreviewAccounts;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;

/**
 * What a page editor may preview a Mijn page as (mijn-pages-on-grid
 * REQ-MPG-009). Page editors only: a portal administrator who is no page
 * editor, and every portal account, get a 403 and nothing is read.
 *
 * @spec openspec/changes/mijn-pages-on-grid/tasks.md#task-7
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
	 */
	public function __construct(
		string $appName,
		IRequest $request,
		private readonly PortalResolverInterface $resolver,
		private readonly PageEditorServiceInterface $pageEditor,
		private readonly PreviewAccounts $accounts,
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
	 * @spec openspec/changes/mijn-pages-on-grid/specs/portal-mijn-page-grid/spec.md#requirement-a-preview-account-must-be-one-the-portal-offers-for-preview-read-only-and-logged-req-mpg-009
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
