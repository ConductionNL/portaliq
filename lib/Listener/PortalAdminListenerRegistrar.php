<?php

/**
 * Portal administrator and submission listener registrations
 *
 * The CMS content, page-guard and publication-report listener registrations,
 * split out of the listener registrar (phpmd coupling). The listeners, their
 * events and their order are unchanged.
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
 *
 * @spec exclude Structural composition root, no functional requirement.
 */

declare(strict_types=1);

namespace OCA\Portaliq\Listener;

use OCA\OpenRegister\Event\ObjectCreatedEvent;
use OCA\OpenRegister\Event\ObjectCreatingEvent;
use OCA\OpenRegister\Event\ObjectDeletedEvent;
use OCA\OpenRegister\Event\ObjectDeletingEvent;
use OCA\OpenRegister\Event\ObjectLeavingEvent;
use OCA\OpenRegister\Event\ObjectUpdatedEvent;
use OCA\OpenRegister\Event\ObjectUpdatingEvent;
use OCP\AppFramework\Bootstrap\IRegistrationContext;

/**
 * The last CMS listeners: a portal's administrators write only that
 * portal's content, and a submission's proof fields never change.
 * CmsListenerRegistrar calls this class last, so the order of every event's
 * listeners is unchanged.
 *
 * @spec exclude Structural composition root, no functional requirement.
 */
final class PortalAdminListenerRegistrar {

	/**
	 * Register the listeners.
	 *
	 * @param IRegistrationContext $context The registration context.
	 *
	 * @return void
	 *
	 * @spec exclude Structural composition root, no functional requirement.
	 */
	public function register(IRegistrationContext $context): void {
		// A portal's administrators write only that portal's content, and its
		// `adminGroups` enter the content rules (operate-portals-per-organisation REQ-OPO-005).
		$portalAdminEvents = [
			ObjectCreatingEvent::class,
			ObjectUpdatingEvent::class,
			ObjectDeletingEvent::class,
			ObjectLeavingEvent::class,
			ObjectCreatedEvent::class,
			ObjectUpdatedEvent::class,
			ObjectDeletedEvent::class,
		];
		self::registerOnEvents(context: $context, events: $portalAdminEvents, listener: PortalAdminListener::class);

		// A submission's proof fields never change after the write (submission-row-actions).
		$context->registerEventListener(ObjectUpdatingEvent::class, SubmissionWriteGuardListener::class);
	}//end register()

	/**
	 * Register one listener on several events, in the order given.
	 *
	 * @param IRegistrationContext $context  The registration context.
	 * @param array<int,string>    $events   The event classes.
	 * @param string               $listener The listener class.
	 *
	 * @return void
	 */
	private static function registerOnEvents(IRegistrationContext $context, array $events, string $listener): void {
		foreach ($events as $event) {
			$context->registerEventListener($event, $listener);
		}
	}//end registerOnEvents()
}//end class
