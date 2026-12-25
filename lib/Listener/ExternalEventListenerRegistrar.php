<?php

/**
 * Listener registrations of events other apps dispatch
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

use OCP\AppFramework\Bootstrap\IRegistrationContext;

/**
 * The listeners of events that keepiq, integriq and OpenRegister dispatch
 * and portaliq names by string, so none of those apps is a dependency.
 * ListenerRegistrar hands the registration context to this class.
 *
 * @spec exclude Structural composition root, no functional requirement.
 */
final class ExternalEventListenerRegistrar {

	/**
	 * Register the listeners of events other apps name by string.
	 *
	 * @param IRegistrationContext $context The registration context.
	 *
	 * @return void
	 *
	 * @spec exclude Structural composition root, no functional requirement.
	 */
	public function register(IRegistrationContext $context): void {
		// Keepiq's client handover (client-organisation-users): who acts for a
		// client and in which role, and the content-free notice that something
		// waits. Registered by class name, so keepiq is no dependency.
		$context->registerEventListener(ClientContactsListener::EVENT, ClientContactsListener::class);
		$context->registerEventListener(HandoverNoticeListener::EVENT, HandoverNoticeListener::class);

		// Integriq's report on a message box letter (inbox-berichtenbox-channel).
		// Named by string: without integriq nothing dispatches it.
		$context->registerEventListener(PortalDigitalPostDeliveredListener::EVENT, PortalDigitalPostDeliveredListener::class);

		// The change-proposal queue as two OpenRegister leaves
		// (change-proposal-queue). Named by string: without OpenRegister
		// nothing collects leaves.
		$context->registerEventListener(RegisterProposalLeavesListener::EVENT, RegisterProposalLeavesListener::class);
	}//end register()
}//end class
