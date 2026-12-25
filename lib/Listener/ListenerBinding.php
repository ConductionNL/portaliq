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
	 * The register every portaliq schema lives in.
	 *
	 * @var array<int,string>
	 */
	public const OWN_REGISTER = ['portaliq'];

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

	/**
	 * Register the listener on each event for writes in portaliq's own register only.
	 *
	 * Each registration goes through OpenRegister's filtered subscription, so a
	 * write in another register never constructs the listener. Portaliq sorts
	 * after openregister, so OpenRegister's autoloader is on during this
	 * register() phase. Without that class the listener falls back to a plain
	 * registration: correct, but unfiltered.
	 *
	 * @param array<int,string> $events   The event classes.
	 * @param string            $listener The listener class.
	 *
	 * @return void
	 *
	 * @spec exclude Structural composition root, no functional requirement.
	 */
	public function listenInOwnRegister(array $events, string $listener): void {
		$subscriber = '\\OCA\\OpenRegister\\Event\\ObjectEventSubscription';
		if (class_exists($subscriber) === false || is_callable([$subscriber, 'register']) === false) {
			$this->listen(events: $events, listener: $listener);
			return;
		}

		foreach ($events as $event) {
			$subscriber::register(context: $this->context, event: $event, listener: $listener, registers: self::OWN_REGISTER);
		}
	}//end listenInOwnRegister()
}//end class
