<?php
/**
 * Portaliq SiteReloadController.
 *
 * Loads a portal's shipped site definition again over HTTP, as
 * `occ portaliq:example-site:install` installs one, so an administrator
 * needs no shell on the instance to bring a newer definition in.
 *
 *   POST /api/sites/{portal}/reload   reload; objects staff edited are kept
 *
 * @category Controller
 * @package  OCA\Portaliq\Controller
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * @link https://conduction.nl
 *
 * @spec openspec/changes/example-site-reload/specs/example-site/spec.md#requirement-an-administrator-reloads-a-shipped-site-without-losing-edits
 */

declare(strict_types=1);

namespace OCA\Portaliq\Controller;

use OCA\Portaliq\Kernel\AppIdentity;
use OCA\Portaliq\Service\ExampleSiteSetup;
use OCA\Portaliq\Service\ExampleSite\ExampleSiteReloadMode;
use OCA\Portaliq\Settings\PortaliqAdmin;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\AuthorizedAdminSetting;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;

/**
 * Reloads a portal's shipped site definition.
 *
 * @spec openspec/changes/example-site-reload/specs/example-site/spec.md#requirement-an-administrator-reloads-a-shipped-site-without-losing-edits
 */
class SiteReloadController extends Controller {
	/**
	 * Constructor.
	 *
	 * @param IRequest         $request The request.
	 * @param ExampleSiteSetup $sites   The shipped sites and their installer.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/example-site-reload/specs/example-site/spec.md#requirement-an-administrator-reloads-a-shipped-site-without-losing-edits
	 */
	public function __construct(
		IRequest $request,
		private readonly ExampleSiteSetup $sites,
	) {
		parent::__construct(appName: AppIdentity::APP_ID, request: $request);
	}//end __construct()

	/**
	 * Load the portal's shipped definition again. Objects nobody changed take
	 * the new definition; objects staff edited are kept and listed under
	 * `edited`. Objects installed before the install kept fingerprints are kept
	 * and listed under `unrecorded`, until the request says `unrecorded=replace`
	 * after the administrator saw that list.
	 *
	 * @param string $portal     The portal's slug.
	 * @param string $unrecorded `keep` (default) or `replace`.
	 *
	 * @return JSONResponse `{ success, status, site, replaced, edited, unrecorded }`.
	 *
	 * @auth admin-only The same right that installs a site in the setup wizard.
	 *
	 * @spec openspec/changes/example-site-reload/specs/example-site/spec.md#requirement-an-administrator-reloads-a-shipped-site-without-losing-edits
	 */
	#[AuthorizedAdminSetting(PortaliqAdmin::class)]
	public function reload(string $portal, string $unrecorded='keep'): JSONResponse {
		if (in_array($unrecorded, ['keep', 'replace'], true) === false) {
			return new JSONResponse(data: ['success' => false, 'message' => 'unrecorded is keep or replace.'], statusCode: Http::STATUS_BAD_REQUEST);
		}

		$mode   = new ExampleSiteReloadMode(replacesUnrecorded: $unrecorded === 'replace');
		$report = $this->sites->reload(portal: $portal, mode: $mode);
		if ($report['status'] === ExampleSiteSetup::UNKNOWN) {
			return new JSONResponse(data: ['success' => false, 'message' => 'No shipped site defines this portal.'], statusCode: Http::STATUS_NOT_FOUND);
		}

		if ($report['status'] === ExampleSiteSetup::UNAVAILABLE) {
			return new JSONResponse(data: ['success' => false, 'message' => 'OpenRegister is not available.'], statusCode: Http::STATUS_SERVICE_UNAVAILABLE);
		}

		return new JSONResponse(data: ['success' => $report['ok']] + $report);
	}//end reload()
}//end class
