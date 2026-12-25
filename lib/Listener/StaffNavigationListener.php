<?php

/**
 * Portaliq StaffNavigationListener
 *
 * Adds portaliq's staff-only app menu entry when Nextcloud builds its menu.
 *
 * @category Listener
 * @package  OCA\Portaliq\Listener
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

namespace OCA\Portaliq\Listener;

use OCA\Portaliq\Service\StaffNavigation;
use OCP\EventDispatcher\Event;
use OCP\EventDispatcher\IEventListener;
use OCP\INavigationManager;
use OCP\Navigation\Events\LoadAdditionalEntriesEvent;

/**
 * Registers the staff-only menu entry when the navigation is first read.
 *
 * Nextcloud dispatches LoadAdditionalEntriesEvent only when something reads
 * the app menu (a rendered page), so an API call, a cron run or another
 * app's request never builds the staff check behind the entry.
 *
 * @spec openspec/changes/staff-only-app-menu-entry/specs/admin-ui/spec.md#requirement-the-app-menu-must-offer-portaliq-only-to-users-who-may-open-it
 *
 * @implements IEventListener<Event>
 */
class StaffNavigationListener implements IEventListener {
	/**
	 * Constructor.
	 *
	 * @param StaffNavigation    $staffNavigation Adds the entry for staff.
	 * @param INavigationManager $navigation      Nextcloud's navigation.
	 */
	public function __construct(
		private readonly StaffNavigation $staffNavigation,
		private readonly INavigationManager $navigation,
	) {
	}//end __construct()

	/**
	 * Handle the navigation event.
	 *
	 * @param Event $event The event to handle.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/staff-only-app-menu-entry/specs/admin-ui/spec.md#requirement-the-app-menu-must-offer-portaliq-only-to-users-who-may-open-it
	 */
	public function handle(Event $event): void {
		if ($event instanceof LoadAdditionalEntriesEvent === false) {
			return;
		}

		$this->staffNavigation->register(navigation: $this->navigation);

	}//end handle()
}//end class
