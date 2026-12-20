<?php

/**
 * Account, landing page and resident listener registrations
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

use OCA\Portaliq\Event\LandingPageRequestedEvent;
use OCA\Portaliq\Event\PortalAccountClaimRequestedEvent;
use OCA\Portaliq\Event\PortalAccountInvitationRequestedEvent;
use OCA\Portaliq\Event\PortalAccountProvisionRequestedEvent;
use OCP\AppFramework\Bootstrap\IRegistrationContext;
use OCP\Group\Events\UserAddedEvent;
use OCP\Group\Events\UserRemovedEvent;

/**
 * The listeners of the events portaliq's own identity space answers: a
 * landing page or portal account another app asks for, and a resident who
 * joins or leaves a portal group. ListenerRegistrar hands the registration
 * context to this class.
 *
 * @spec exclude Structural composition root, no functional requirement.
 */
final class AccountListenerRegistrar {

	/**
	 * Register the account, landing page and resident listeners.
	 *
	 * @param IRegistrationContext $context The registration context.
	 *
	 * @return void
	 *
	 * @spec exclude Structural composition root, no functional requirement.
	 */
	public function register(IRegistrationContext $context): void {
		// Landing-page-provisioning (ADR-041, contribution-landing-page-action):
		// a same-instance cross-app command letting a contributing app ask
		// Portaliq to provision a draft landing page + form. A visitor's answer
		// goes straight into the app's own destination (submit-creates-the-case-directly).
		$context->registerEventListener(LandingPageRequestedEvent::class, LandingPageRequestedEventListener::class);

		// The identity space (portal-identity-space, ADR-041): an app asks for
		// a portal account before its owner has ever logged in, and links its
		// own record to that account. Both answer in the event's result slot,
		// because another app never calls into portaliq's controllers.
		$context->registerEventListener(PortalAccountProvisionRequestedEvent::class, PortalAccountProvisionListener::class);
		$context->registerEventListener(PortalAccountClaimRequestedEvent::class, PortalAccountClaimListener::class);
		$context->registerEventListener(PortalAccountInvitationRequestedEvent::class, PortalAccountInvitationListener::class);

		// A member of a portal's resident group starts on portaliq, so the
		// registration app's last step lands on the portal, not on the workplace
		// (resident-lands-on-the-portal, REQ-NCL-007).
		$context->registerEventListener(UserAddedEvent::class, ResidentLandingListener::class);
		$context->registerEventListener(UserRemovedEvent::class, ResidentLandingListener::class);
	}//end register()
}//end class
