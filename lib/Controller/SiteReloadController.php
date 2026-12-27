<?php
/**
 * Portaliq SiteReloadController.
 *
 * Loads a portal's shipped site definition again over HTTP, as
 * `occ portaliq:example-site:install` installs one, so an administrator
 * needs no shell on the instance to bring a newer definition in.
 *
 *   POST /api/sites/{portal}/reload   reload; objects staff edited are kept
 *                                     body `{"apply": ["closed", ...]}` takes the
 *                                     named portal settings from the shipped file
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
	 * The answer to a request whose `unrecorded` or `apply` is not understood.
	 */
	private const REFUSED = 'unrecorded is keep or replace; apply is a list of setting paths such as closed or residentMenu.onlyDeclared.';

	/**
	 * A setting path: names of letters, digits, `_` and `-`, joined by dots.
	 */
	private const SETTING_PATH = '/^[A-Za-z][A-Za-z0-9_-]*(\\.[A-Za-z][A-Za-z0-9_-]*)*$/';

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
	 * A kept portal object is answered under `portal.differs` with the declared
	 * settings whose stored value differs from the shipped one; the settings
	 * named in `apply` (dotted paths such as `residentMenu.onlyDeclared`) take
	 * the shipped value and are answered under `portal.applied`.
	 *
	 * The body's `apply` is read from the request (see modeOf).
	 *
	 * @param string $portal     The portal's slug.
	 * @param string $unrecorded `keep` (default) or `replace`.
	 *
	 * @return JSONResponse `{ success, status, site, replaced, edited, unrecorded, portal }`.
	 *
	 * @auth admin-only The same right that installs a site in the setup wizard.
	 *
	 * @spec openspec/changes/example-site-reload/specs/example-site/spec.md#requirement-an-administrator-reloads-a-shipped-site-without-losing-edits
	 */
	#[AuthorizedAdminSetting(PortaliqAdmin::class)]
	public function reload(string $portal, string $unrecorded='keep'): JSONResponse {
		$mode = $this->modeOf(unrecorded: $unrecorded);
		if ($mode === null) {
			return new JSONResponse(data: ['success' => false, 'message' => self::REFUSED], statusCode: Http::STATUS_BAD_REQUEST);
		}

		$report = $this->sites->reload(portal: $portal, mode: $mode);
		if ($report['status'] === ExampleSiteSetup::UNKNOWN) {
			return new JSONResponse(data: ['success' => false, 'message' => 'No shipped site defines this portal.'], statusCode: Http::STATUS_NOT_FOUND);
		}

		if ($report['status'] === ExampleSiteSetup::UNAVAILABLE) {
			return new JSONResponse(data: ['success' => false, 'message' => 'OpenRegister is not available.'], statusCode: Http::STATUS_SERVICE_UNAVAILABLE);
		}

		// The store did not take the portal write (a locked database): a
		// failure, not a portal the administrator edited and the reload kept.
		if (($report['portal']['error'] ?? '') !== '') {
			return new JSONResponse(
				data: ['success' => false, 'message' => $report['portal']['error']] + $report,
				statusCode: Http::STATUS_INTERNAL_SERVER_ERROR
			);
		}

		return new JSONResponse(data: ['success' => $report['ok']] + $report);
	}//end reload()

	/**
	 * The reload the request asks for; null when `unrecorded` or `apply` is not understood.
	 *
	 * @param string $unrecorded `keep` or `replace`.
	 *
	 * @return ExampleSiteReloadMode|null
	 *
	 * @spec openspec/changes/example-site-reload-portal-settings/specs/example-site/spec.md#requirement-a-reload-names-and-on-request-applies-the-portals-own-settings
	 */
	private function modeOf(string $unrecorded): ?ExampleSiteReloadMode {
		$paths = $this->settingPaths(apply: $this->request->getParam('apply', []));
		if ($paths === null || in_array($unrecorded, ['keep', 'replace'], true) === false) {
			return null;
		}

		return new ExampleSiteReloadMode(replacesUnrecorded: $unrecorded === 'replace', apply: $paths);
	}//end modeOf()

	/**
	 * The `apply` list as setting paths; null when it is not a list of paths.
	 *
	 * @param mixed $apply The request value.
	 *
	 * @return array<int, string>|null
	 *
	 * @spec openspec/changes/example-site-reload-portal-settings/specs/example-site/spec.md#requirement-a-reload-names-and-on-request-applies-the-portals-own-settings
	 */
	private function settingPaths(mixed $apply): ?array {
		if (is_array($apply) === false || array_is_list($apply) === false) {
			return null;
		}

		$paths = array_filter($apply, [$this, 'isSettingPath']);
		if (count($paths) !== count($apply)) {
			return null;
		}

		return array_values(array_unique($paths));
	}//end settingPaths()

	/**
	 * Whether a value is one setting path, such as `residentMenu.onlyDeclared`.
	 *
	 * @param mixed $path The value.
	 *
	 * @return bool
	 *
	 * @spec openspec/changes/example-site-reload-portal-settings/specs/example-site/spec.md#requirement-a-reload-names-and-on-request-applies-the-portals-own-settings
	 */
	private function isSettingPath(mixed $path): bool {
		return is_string($path) === true && preg_match(self::SETTING_PATH, $path) === 1;
	}//end isSettingPath()
}//end class
