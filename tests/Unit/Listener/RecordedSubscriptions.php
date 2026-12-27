<?php

/**
 * The listeners a registrar declared through OpenRegister's own-register subscription.
 *
 * @category Tests
 * @package  OCA\Portaliq\Tests\Unit\Listener
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @link https://conduction.nl
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Listener;

/**
 * With OpenRegister installed, `ListenerBinding::listenInOwnRegister()` records a subscription
 * instead of registering the listener on the context, so a registrar test reads both places.
 */
trait RecordedSubscriptions {
	private const OBJECT_EVENTS = [
		'ObjectCreatingEvent',
		'ObjectUpdatingEvent',
		'ObjectDeletingEvent',
		'ObjectLeavingEvent',
		'ObjectCreatedEvent',
		'ObjectUpdatedEvent',
		'ObjectDeletedEvent',
	];

	/**
	 * Forget the subscriptions an earlier test recorded.
	 *
	 * @return void
	 */
	private function forgetSubscriptions(): void {
		$subscriber = '\\OCA\\OpenRegister\\Event\\ObjectEventSubscription';
		if (class_exists($subscriber) === true && is_callable([$subscriber, 'reset']) === true) {
			$subscriber::reset();
		}
	}//end forgetSubscriptions()

	/**
	 * The `[event, listener]` pairs recorded as subscriptions, in the order of the object events.
	 *
	 * @return array<int, array<int, string>> The pairs; none when OpenRegister is not installed.
	 */
	private function recordedSubscriptions(): array {
		$subscriber = '\\OCA\\OpenRegister\\Event\\ObjectEventSubscription';
		if (class_exists($subscriber) === false || is_callable([$subscriber, 'subscriptionsFor']) === false) {
			return [];
		}

		// OpenRegister keys a subscription by the event's `::class` name, which has no
		// leading backslash; a key with one finds nothing.
		$pairs = [];
		foreach (self::OBJECT_EVENTS as $name) {
			$event = 'OCA\\OpenRegister\\Event\\' . $name;
			foreach ($subscriber::subscriptionsFor($event) as $entry) {
				$pairs[] = [$event, $entry['listener']];
			}
		}

		return $pairs;
	}//end recordedSubscriptions()
}//end trait
