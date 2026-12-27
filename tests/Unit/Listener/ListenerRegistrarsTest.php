<?php

/**
 * Unit tests for the listener registrars: each registers listeners that exist and can handle events.
 *
 * @category Tests
 * @package  OCA\Portaliq\Tests\Unit\Listener
 * @author   Conduction B.V. <info@conduction.nl>
 * @license  EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 * @link     https://github.com/ConductionNL/portaliq
 *
 * @spec exclude Structural composition of the app's listeners, no functional requirement of its own.
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Listener;

use OCA\Portaliq\Listener\AccountListenerRegistrar;
use OCA\Portaliq\Listener\CmsMediaListenerRegistrar;
use OCA\Portaliq\Listener\ExternalEventListenerRegistrar;
use OCP\AppFramework\Bootstrap\IRegistrationContext;
use OCP\EventDispatcher\IEventListener;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * What the three registrars bind.
 */
class ListenerRegistrarsTest extends TestCase {
	use RecordedSubscriptions;

	/**
	 * The registrars and the listener classes each is expected to bind at least.
	 *
	 * @return array<string, array{0: class-string, 1: list<string>}>
	 */
	public static function registrars(): array {
		return [
			'account' => [AccountListenerRegistrar::class, [
				\OCA\Portaliq\Listener\LandingPageRequestedEventListener::class,
				\OCA\Portaliq\Listener\PortalAccountProvisionListener::class,
				\OCA\Portaliq\Listener\PortalAccountClaimListener::class,
				\OCA\Portaliq\Listener\PortalAccountInvitationListener::class,
				\OCA\Portaliq\Listener\ResidentLandingListener::class,
			]],
			'cms media' => [CmsMediaListenerRegistrar::class, [
				\OCA\Portaliq\Listener\ArticlePageUsagesListener::class,
				\OCA\Portaliq\Listener\CmsCacheInvalidationListener::class,
				\OCA\Portaliq\Listener\MediaWriteGuardListener::class,
			]],
			'external events' => [ExternalEventListenerRegistrar::class, [
				\OCA\Portaliq\Listener\ClientContactsListener::class,
				\OCA\Portaliq\Listener\HandoverNoticeListener::class,
				\OCA\Portaliq\Listener\PortalDigitalPostDeliveredListener::class,
				\OCA\Portaliq\Listener\RegisterProposalLeavesListener::class,
			]],
		];
	}

	/**
	 * Every bound listener exists, handles events, and the expected ones are all bound.
	 *
	 * @param class-string $registrar The registrar.
	 * @param list<string> $expected  The listeners it must bind.
	 *
	 * @return void
	 */
	#[DataProvider('registrars')]
	public function testRegistrarBindsExistingListeners(string $registrar, array $expected): void {
		$this->forgetSubscriptions();
		$bound = [];
		$context = $this->createMock(IRegistrationContext::class);
		$context->method('registerEventListener')->willReturnCallback(
			function (string $event, string $listener) use (&$bound) {
				$bound[] = [$event, $listener];
			}
		);

		(new $registrar())->register($context);
		$bound = [...$bound, ...$this->recordedSubscriptions()];

		$this->assertNotEmpty($bound);
		foreach ($bound as [$event, $listener]) {
			$this->assertNotSame('', $event);
			$this->assertTrue(class_exists($listener), "$listener does not exist");
			$this->assertTrue(is_subclass_of($listener, IEventListener::class), "$listener is not an event listener");
		}

		$listeners = array_unique(array_column($bound, 1));
		foreach ($expected as $listener) {
			$this->assertContains($listener, $listeners, "$listener is not bound by $registrar");
		}
	}

	/**
	 * The account registrar binds the resident landing listener to both group events.
	 *
	 * @return void
	 */
	public function testAccountRegistrarBindsBothGroupEvents(): void {
		$events = [];
		$context = $this->createMock(IRegistrationContext::class);
		$context->method('registerEventListener')->willReturnCallback(
			function (string $event, string $listener) use (&$events) {
				if ($listener === \OCA\Portaliq\Listener\ResidentLandingListener::class) {
					$events[] = $event;
				}
			}
		);

		(new AccountListenerRegistrar())->register($context);

		sort($events);
		$this->assertSame([\OCP\Group\Events\UserAddedEvent::class, \OCP\Group\Events\UserRemovedEvent::class], $events);
	}
}//end class
