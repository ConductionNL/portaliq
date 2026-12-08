<?php

/**
 * Portaliq PageBootState
 *
 * What the app page carries for the shell, so its boot burst asks less.
 *
 * @category Service
 * @package  OCA\Portaliq\Service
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
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service;

use OCA\Portaliq\Controller\PreferencesController;
use OCA\Portaliq\Controller\SetupController;

/**
 * The reads nextcloud-vue's shell makes on every page, answered for the page to carry.
 *
 * Each answer is read through the endpoint's own controller, so key handling
 * and the signed-in user are the endpoint's. Null means the page carries
 * nothing and the shell asks the endpoint as before.
 *
 * @spec openspec/changes/page-carries-the-readers-preferences/specs/dashboard-page/spec.md#requirement-the-page-carries-what-the-shell-reads-on-every-page
 */
class PageBootState {
	/**
	 * The walkthrough's `completionConfigKey` in `src/manifest.json`; its progress is this key plus `-progress`.
	 */
	public const WALKTHROUGH_KEY = 'walkthrough_completed_version';

	/**
	 * Constructor.
	 *
	 * @param PreferencesController $preferences Reads the reader's stored preferences.
	 * @param SetupController|null  $setup       Answers the setup status.
	 *
	 * @return void
	 */
	public function __construct(
		private readonly PreferencesController $preferences,
		private readonly ?SetupController $setup=null,
	) {
	}//end __construct()

	/**
	 * The two walkthrough preferences (`{seen, progress}`, each the stored value or null), or null when either read fails.
	 *
	 * CnAppRoot reads `walkthrough_preferences` before it asks `GET
	 * /api/preferences/{key}` for them (filinq#2644, learniq#3047).
	 *
	 * @return array{seen: string|null, progress: string|null}|null The preferences, or null.
	 *
	 * @spec openspec/specs/dashboard-page/spec.md#REQ-DASH-001
	 */
	public function walkthroughPreferences(): ?array {
		$seen     = $this->preferences->storedValue(key: self::WALKTHROUGH_KEY);
		$progress = $this->preferences->storedValue(key: self::WALKTHROUGH_KEY.'-progress');
		if ($seen === false || $progress === false) {
			return null;
		}

		return ['seen' => $seen, 'progress' => $progress];
	}//end walkthroughPreferences()

	/**
	 * Every stored preference of the reader, as nextcloud-vue's `user_preferences` reads them.
	 *
	 * @return array|null `{values: {<stored key>: <value>}}`, or null.
	 *
	 * @spec openspec/changes/page-carries-the-readers-preferences/specs/dashboard-page/spec.md#requirement-the-page-carries-what-the-shell-reads-on-every-page
	 */
	public function userPreferences(): ?array {
		return $this->preferences->allPreferences();
	}//end userPreferences()

	/**
	 * The setup status for an administrator's page, or null for anybody else.
	 *
	 * `GET /api/setup/status` is admin-only, so only an administrator's page
	 * carries its answer; anybody else's page carries nothing and the shell
	 * asks the endpoint as before (a delegated administrator keeps that read).
	 *
	 * @param bool $admin Whether the signed-in user is an administrator (the access flags' `admin`).
	 *
	 * @return array|null The status document, or null.
	 *
	 * @spec openspec/changes/page-carries-the-readers-preferences/specs/dashboard-page/spec.md#requirement-the-page-carries-what-the-shell-reads-on-every-page
	 */
	public function setupStatus(bool $admin): ?array {
		if ($this->setup === null || $admin === false) {
			return null;
		}

		$data = $this->setup->status()->getData();
		if (is_array($data) === false) {
			return null;
		}

		return $data;
	}//end setupStatus()
}//end class
