<?php

/**
 * Unit tests for McpToolProvidersListener.
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Listener
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * @version GIT: <git-id>
 *
 * @link https://conduction.nl
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Listener;

use OCA\OpenRegister\Mcp\RegisterMcpToolProvidersEvent;
use OCA\Portaliq\Listener\McpToolProvidersListener;
use OCA\Portaliq\Mcp\PortaliqToolProvider;
use OCP\EventDispatcher\Event;
use PHPUnit\Framework\TestCase;

/**
 * Tests for McpToolProvidersListener.
 */
class McpToolProvidersListenerTest extends TestCase {

	/**
	 * A stand-in for the governed provider.
	 *
	 * @return PortaliqToolProvider
	 */
	private function provider(): PortaliqToolProvider {
		return $this->createMock(originalClassName: PortaliqToolProvider::class);
	}//end provider()

	/**
	 * The provider is announced on OpenRegister's registration event.
	 *
	 * @return void
	 */
	public function testAnnouncesTheProviderOnTheEvent(): void {
		$provider = $this->provider();
		$event = new RegisterMcpToolProvidersEvent();

		(new McpToolProvidersListener(provider: $provider))->handle($event);

		$this->assertSame(expected: [$provider], actual: $event->getProviders());
	}//end testAnnouncesTheProviderOnTheEvent()

	/**
	 * Any other event is ignored.
	 *
	 * @return void
	 */
	public function testIgnoresOtherEvents(): void {
		$event = new Event();

		(new McpToolProvidersListener(provider: $this->provider()))->handle($event);

		$this->addToAssertionCount(count: 1);
	}//end testIgnoresOtherEvents()
}//end class
