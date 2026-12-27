<?php

/**
 * PortalAdminListenerRegistrar: the events the portal admin listeners are bound to.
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

use OCA\Portaliq\Listener\PortalAdminListener;
use OCA\Portaliq\Listener\PortalAdminListenerRegistrar;
use OCA\Portaliq\Listener\SubmissionWriteGuardListener;
use OCP\AppFramework\Bootstrap\IRegistrationContext;
use PHPUnit\Framework\TestCase;

/**
 * The badges of a record head.
 */
class PortalAdminListenerRegistrarTest extends TestCase {
	use RecordedSubscriptions;

	/**
	 * The listeners the registrar bound, as `[event, listener]` pairs.
	 *
	 * @return array<int, array<int, string>>
	 */
	private function bound(): array {
		$this->forgetSubscriptions();
		$context = $this->createMock(originalClassName: IRegistrationContext::class);
		$seen    = [];
		$context->method('registerEventListener')
			->willReturnCallback(
				function (string $event, string $listener) use (&$seen, $context): IRegistrationContext {
					$seen[] = [$event, $listener];
					return $context;
				}
			);

		(new PortalAdminListenerRegistrar())->register(context: $context);

		return [...$seen, ...$this->recordedSubscriptions()];
	}//end bound()

	/**
	 * The portal admin listener hears every create, update, delete and leave event, before and after.
	 *
	 * @return void
	 */
	public function testThePortalAdminListenerHearsSevenEvents(): void {
		$events = [];
		foreach ($this->bound() as [$event, $listener]) {
			if ($listener === PortalAdminListener::class) {
				$events[] = substr($event, (int) strrpos($event, '\\') + 1);
			}
		}

		$expected = [
			'ObjectCreatingEvent',
			'ObjectUpdatingEvent',
			'ObjectDeletingEvent',
			'ObjectLeavingEvent',
			'ObjectCreatedEvent',
			'ObjectUpdatedEvent',
			'ObjectDeletedEvent',
		];
		$this->assertSame(expected: $expected, actual: $events);
	}//end testThePortalAdminListenerHearsSevenEvents()

	/**
	 * The submission write guard is bound to the updating event, so a proof field cannot change.
	 *
	 * @return void
	 */
	public function testTheSubmissionGuardIsBoundToTheUpdatingEvent(): void {
		$guards = array_filter($this->bound(), static fn (array $pair): bool => $pair[1] === SubmissionWriteGuardListener::class);

		$this->assertCount(expectedCount: 1, haystack: $guards);
		$this->assertStringEndsWith(suffix: 'ObjectUpdatingEvent', string: array_values($guards)[0][0]);
	}//end testTheSubmissionGuardIsBoundToTheUpdatingEvent()
}//end class
