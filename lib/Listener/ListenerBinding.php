<?php

/**
 * One listener on several events, for the listener registrars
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

use OCP\AppFramework\Bootstrap\IRegistrationContext;

/**
 * Registers one listener on several events, in the order given, on the
 * registration context the registrar was handed.
 *
 * @spec exclude Structural composition root, no functional requirement.
 */
final class ListenerBinding {

	/**
	 * Constructor.
	 *
	 * @param IRegistrationContext $context The registration context.
	 */
	public function __construct(
		private readonly IRegistrationContext $context,
	) {
	}//end __construct()

	/**
	 * Register the listener on each event, in the order given.
	 *
	 * @param array<int,string> $events   The event classes.
	 * @param string            $listener The listener class.
	 *
	 * @return void
	 *
	 * @spec exclude Structural composition root, no functional requirement.
	 */
	public function listen(array $events, string $listener): void {
		foreach ($events as $event) {
			$this->context->registerEventListener($event, $listener);
		}
	}//end listen()
}//end class
