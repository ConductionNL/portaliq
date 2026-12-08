<?php

/**
 * Portaliq PreferencesController.
 *
 * Generic per-user key/value preferences, backed by Nextcloud IConfig
 * user values. Used by shared @conduction/nextcloud-vue widgets (e.g.
 * CnSupportDialog's "seen" flag) that need to persist a small per-user
 * UI flag cross-device without a bespoke endpoint per feature.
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
 * @spec openspec/specs/settings-management/spec.md#REQ-CFG-005
 */

declare(strict_types=1);

namespace OCA\Portaliq\Controller;

use OCA\Portaliq\Kernel\AppIdentity;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IConfig;
use OCP\IRequest;
use OCP\IUserSession;
use stdClass;

/**
 * Per-user preferences controller.
 *
 * @spec openspec/specs/settings-management/spec.md#REQ-CFG-005
 * @spec openspec/specs/settings-management/spec.md#REQ-CFG-006
 */
class PreferencesController extends Controller {
	/**
	 * Constructor.
	 *
	 * @param IRequest $request The request.
	 * @param IConfig $config The Nextcloud config (user values).
	 * @param IUserSession $userSession The user session.
	 */
	public function __construct(
		IRequest $request,
		private readonly IConfig $config,
		private readonly IUserSession $userSession,
	) {
		parent::__construct(appName: AppIdentity::APP_ID, request: $request);
	}//end __construct()

	/**
	 * Read a per-user preference value.
	 *
	 * @param string $key The preference key (kebab/alphanumeric).
	 *
	 * @return JSONResponse `{value: string|null}`.
	 *
	 * @spec openspec/specs/settings-management/spec.md#REQ-CFG-005
	 *
	 * @NoAdminRequired
	 * @NoCSRFRequired
	 */
	public function getPreference(string $key): JSONResponse {
		$user = $this->userSession->getUser();
		if ($user === null) {
			return new JSONResponse(data: ['message' => 'Not logged in'], statusCode: Http::STATUS_UNAUTHORIZED);
		}

		$safeKey = $this->sanitizeKey(key: $key);
		if ($safeKey === '') {
			return new JSONResponse(data: ['message' => 'Invalid key'], statusCode: Http::STATUS_BAD_REQUEST);
		}

		$value = $this->config->getUserValue(
			userId: $user->getUID(),
			appName: AppIdentity::APP_ID,
			key: 'pref_' . $safeKey,
			default: ''
		);

		$stored = null;
		if ($value !== '') {
			$stored = $value;
		}

		return new JSONResponse(data: ['value' => $stored]);
	}//end getPreference()

	/**
	 * Write a per-user preference value. An empty value clears it.
	 *
	 * @param string $key The preference key (kebab/alphanumeric).
	 * @param string $value The value to store (empty string clears it).
	 *
	 * @return JSONResponse `{value: string|null}`.
	 *
	 * @spec openspec/specs/settings-management/spec.md#REQ-CFG-006
	 *
	 * @NoAdminRequired
	 * @NoCSRFRequired
	 */
	public function setPreference(string $key, string $value = ''): JSONResponse {
		$user = $this->userSession->getUser();
		if ($user === null) {
			return new JSONResponse(data: ['message' => 'Not logged in'], statusCode: Http::STATUS_UNAUTHORIZED);
		}

		$safeKey = $this->sanitizeKey(key: $key);
		if ($safeKey === '') {
			return new JSONResponse(data: ['message' => 'Invalid key'], statusCode: Http::STATUS_BAD_REQUEST);
		}

		if ($value === '') {
			$this->config->deleteUserValue(
				userId: $user->getUID(),
				appName: AppIdentity::APP_ID,
				key: 'pref_' . $safeKey
			);
			return new JSONResponse(data: ['value' => null]);
		}

		$this->config->setUserValue(
			userId: $user->getUID(),
			appName: AppIdentity::APP_ID,
			key: 'pref_' . $safeKey,
			value: $value
		);

		return new JSONResponse(data: ['value' => $value]);
	}//end setPreference()

	/**
	 * The stored value of one preference as {@see getPreference()} answers it, or false when that read fails.
	 *
	 * @param string $key The preference key.
	 *
	 * @return string|null|false The value (null when unset), or false on a failed read.
	 *
	 * @spec openspec/specs/dashboard-page/spec.md#REQ-DASH-001
	 */
	public function storedValue(string $key): string|null|false {
		$response = $this->getPreference(key: $key);
		$data     = $response->getData();
		if ($response->getStatus() !== Http::STATUS_OK || is_array($data) === false || array_key_exists('value', $data) === false) {
			return false;
		}

		if (is_string($data['value']) === false) {
			return null;
		}

		return $data['value'];
	}//end storedValue()

	/**
	 * Every preference the signed-in user stored for this app, as a page carries them.
	 *
	 * The shape nextcloud-vue's `user_preferences` initial state reads: `{values:
	 * {<stored key>: <stored value>}}`, the stored key without its `pref_`
	 * prefix. A key absent from `values` reads as never set, exactly as `{value:
	 * null}` from {@see getPreference()}. Null without a signed-in user, so the
	 * page carries nothing and the shell asks the endpoint as before.
	 *
	 * @return array{values: stdClass}|null The preferences, or null.
	 *
	 * @spec openspec/changes/page-carries-the-readers-preferences/specs/dashboard-page/spec.md#requirement-the-page-carries-what-the-shell-reads-on-every-page
	 */
	public function allPreferences(): ?array {
		$user = $this->userSession->getUser();
		if ($user === null) {
			return null;
		}

		$uid    = $user->getUID();
		$values = new stdClass();
		foreach ($this->config->getUserKeys(userId: $uid, appName: AppIdentity::APP_ID) as $key) {
			if (str_starts_with($key, 'pref_') === false) {
				continue;
			}

			$value = $this->config->getUserValue(userId: $uid, appName: AppIdentity::APP_ID, key: $key, default: '');
			if ($value !== '') {
				$values->{substr($key, 5)} = $value;
			}
		}

		return ['values' => $values];
	}//end allPreferences()

	/**
	 * Restrict keys to a safe charset so callers cannot reach arbitrary
	 * IConfig user values outside the `pref_` namespace.
	 *
	 * @param string $key The raw key.
	 *
	 * @return string The sanitised key, or '' when nothing safe remains.
	 */
	private function sanitizeKey(string $key): string {
		$safe = preg_replace(pattern: '/[^a-z0-9-]/', replacement: '', subject: strtolower($key));
		return substr((string)$safe, offset: 0, length: 64);
	}//end sanitizeKey()
}//end class
