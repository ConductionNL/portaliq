<?php

/**
 * Portaliq's entry in Nextcloud's app menu, for staff only
 *
 * The dashboard refuses everyone who is not staff, so the app menu must not
 * offer them the entry either: an app never offers a menu entry its user
 * cannot open. The entry was a static `<navigation>` in appinfo/info.xml,
 * shown to every signed-in account; it is now added here, for a signed-in
 * user who passes the same check the dashboard makes.
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @category Service
 * @package  OCA\Portaliq\Service
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * @version GIT: <git-id>
 *
 * @link https://conduction.nl
 *
 * @spec openspec/changes/staff-only-app-menu-entry/specs/admin-ui/spec.md#requirement-the-app-menu-must-offer-portaliq-only-to-users-who-may-open-it
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service;

use OCA\Portaliq\Kernel\AppIdentity;
use OCA\Portaliq\Kernel\Contracts\AdminMenuAccessInterface;
use OCP\INavigationManager;
use OCP\IURLGenerator;
use OCP\IUserSession;

/**
 * Adds portaliq's app menu entry for staff.
 */
class StaffNavigation {

	/**
	 * Constructor.
	 *
	 * @param IUserSession             $userSession The signed-in user.
	 * @param AdminMenuAccessInterface $access      Whether that user is staff.
	 * @param IURLGenerator            $urls        Builds the entry's link and icon.
	 */
	public function __construct(
		private readonly IUserSession $userSession,
		private readonly AdminMenuAccessInterface $access,
		private readonly IURLGenerator $urls,
	) {
	}//end __construct()

	/**
	 * Add the entry when the signed-in user may open the app.
	 *
	 * Nobody signed in (a public page, a cron run) adds nothing and asks
	 * nothing. The entry itself is built only when the menu is read.
	 *
	 * @param INavigationManager $navigation Nextcloud's navigation.
	 *
	 * @return bool Whether the entry was added.
	 *
	 * @spec openspec/changes/staff-only-app-menu-entry/specs/admin-ui/spec.md#requirement-the-app-menu-must-offer-portaliq-only-to-users-who-may-open-it
	 */
	public function register(INavigationManager $navigation): bool {
		if ($this->userSession->getUser() === null || $this->access->isStaff() === false) {
			return false;
		}

		$navigation->add(
			fn (): array => [
				'id'    => AppIdentity::APP_ID,
				'app'   => AppIdentity::APP_ID,
				'type'  => 'link',
				'name'  => 'Portaliq',
				'href'  => $this->urls->linkToRoute('portaliq.dashboard.page'),
				'icon'  => $this->urls->imagePath(AppIdentity::APP_ID, 'app.svg'),
				'order' => 100,
			]
		);

		return true;
	}//end register()
}//end class
