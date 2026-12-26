<?php

/**
 * Portaliq Listener Binding Test
 *
 * @category Test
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

use OCA\Portaliq\Listener\ListenerBinding;
use OCP\AppFramework\Bootstrap\IRegistrationContext;
use PHPUnit\Framework\TestCase;

/**
 * One listener registered for several events.
 *
 * @covers \OCA\Portaliq\Listener\ListenerBinding
 *
 * @spec openspec/specs/portal-scoping-and-auth/spec.md
 */
class ListenerBindingTest extends TestCase {

	public function testTheListenerIsRegisteredForEveryEvent(): void {
		$context = $this->createMock(IRegistrationContext::class);
		$seen    = [];
		$context->expects($this->exactly(2))->method('registerEventListener')
			->willReturnCallback(function (string $event, string $listener) use (&$seen, $context): IRegistrationContext {
				$seen[] = [$event, $listener];
				return $context;
			});

		(new ListenerBinding($context))->listen(['EventA', 'EventB'], 'TheListener');

		$this->assertSame([['EventA', 'TheListener'], ['EventB', 'TheListener']], $seen);
	}//end testTheListenerIsRegisteredForEveryEvent()

	public function testNoEventsRegisterNothing(): void {
		$context = $this->createMock(IRegistrationContext::class);
		$context->expects($this->never())->method('registerEventListener');

		(new ListenerBinding($context))->listen([], 'TheListener');
	}//end testNoEventsRegisterNothing()
}//end class
