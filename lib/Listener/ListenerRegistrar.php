<?php

/**
 * Event listener registrations of the Listener component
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
use OCA\OpenRegister\Event\ObjectUpdatedEvent;
use OCA\OpenRegister\Event\ObjectUpdatingEvent;
use OCP\AppFramework\Bootstrap\IRegistrationContext;

/**
 * Event listener registrations of the Listener component.
 *
 * Application::register() hands the registration context to this class, so
 * the Listener component states its own event bindings and AppInfo does not
 * name the listeners. The listeners, their events and their order are
 * unchanged.
 *
 * @spec exclude Structural composition root, no functional requirement.
 */
final class ListenerRegistrar {

	/**
	 * Register the app's event listeners.
	 *
	 * @param IRegistrationContext $context The registration context.
	 *
	 * @return void
	 *
	 * @spec exclude Structural composition root, no functional requirement.
	 */
	public function register(IRegistrationContext $context): void {
		// First, so every later listener of the same write reads the
		// contribution provider's pages and forms afresh.
		foreach ([ObjectCreatedEvent::class, ObjectUpdatedEvent::class, ObjectDeletedEvent::class] as $event) {
			$context->registerEventListener($event, ContributionReadsResetListener::class);
		}

		(new CmsListenerRegistrar())->register(context: $context);
		$this->registerRecordChangeListener(context: $context);
		$this->registerBindingJourney(context: $context);

		(new AccountListenerRegistrar())->register(context: $context);
		(new ExternalEventListenerRegistrar())->register(context: $context);
	}//end register()

	/**
	 * A saved form binding names the journey buildiq authored for its form
	 * (buildiq form-journey-for-a-bound-form T04), so the form offers "Save
	 * and continue later". The listener never refuses a write.
	 *
	 * @param IRegistrationContext $context The registration context.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/archive/2026-11-30-intake-conditional-questions-and-drafts/specs/portal-intake-form/spec.md#requirement-a-resident-can-save-and-continue-later-req-icq-005
	 */
	private function registerBindingJourney(IRegistrationContext $context): void {
		(new ListenerBinding(context: $context))->listen(
			events: [ObjectCreatingEvent::class, ObjectUpdatingEvent::class],
			listener: BindingJourneyRefListener::class,
			registers: ListenerBinding::OWN_REGISTER,
		);
	}//end registerBindingJourney()

	/**
	 * Tell a resident when a record they follow changes, or when a case app
	 * writes to their inbox (inbox-notifications-and-preferences). The
	 * listener's first check is a lookup built once per request, and it never
	 * fails the save it listens to.
	 *
	 * @param IRegistrationContext $context The registration context.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-a-declared-change-reaches-the-residents-inbox-req-nap-002
	 */
	private function registerRecordChangeListener(IRegistrationContext $context): void {
		foreach ([ObjectCreatedEvent::class, ObjectUpdatedEvent::class] as $event) {
			$context->registerEventListener($event, PortalRecordChangeListener::class);
		}
	}//end registerRecordChangeListener()
}//end class
