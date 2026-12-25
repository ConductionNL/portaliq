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
	 * With register slugs, each registration goes through OpenRegister's
	 * filtered subscription, so a write in another register never constructs
	 * the listener. Portaliq sorts after openregister, so OpenRegister's
	 * autoloader is on during this register() phase. Without that class the
	 * listener falls back to a plain registration: correct, but unfiltered.
	 *
	 * @param array<int,string> $events The event classes.
	 * @param string $listener The listener class.
	 * @param array<int,string>|null $registers Register slugs the listener reacts to, or null for all.
	 *
	 * @return void
	 *
	 * @spec exclude Structural composition root, no functional requirement.
	 */
	public function listen(array $events, string $listener, ?array $registers = null): void {
		$subscriber = '\\OCA\\OpenRegister\\Event\\ObjectEventSubscription';
		$filtered = $registers !== null && class_exists($subscriber) === true && is_callable([$subscriber, 'register']) === true;
		foreach ($events as $event) {
			if ($filtered === true) {
				$subscriber::register(context: $this->context, event: $event, listener: $listener, registers: $registers);
				continue;
			}

			$this->context->registerEventListener($event, $listener);
		}
	}//end listen()
}//end class
