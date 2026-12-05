<?php

/**
 * Tests for McpProviderListener.
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Mcp
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * @spec openspec/specs/portaliq-mcp-surface/spec.md#requirement-every-staff-write-action-is-a-curated-tool-governed-by-scope-and-reach
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Mcp;

use OCA\OpenRegister\Mcp\RegisterMcpToolProvidersEvent;
use OCA\Portaliq\Mcp\McpProviderListener;
use OCA\Portaliq\Mcp\PortaliqToolProvider;
use OCP\EventDispatcher\Event;
use PHPUnit\Framework\TestCase;

/**
 * Portaliq announces its governed tool provider on OpenRegister's registration event.
 */
class McpProviderListenerTest extends TestCase {

	/**
	 * The listener puts Portaliq's provider on the collector.
	 *
	 * @return void
	 */
	public function testTheProviderIsRegisteredOnTheEvent(): void {
		$provider = $this->createMock(PortaliqToolProvider::class);
		$event    = new RegisterMcpToolProvidersEvent();

		(new McpProviderListener($provider))->handle($event);

		$this->assertSame([$provider], $event->getProviders());
	}//end testTheProviderIsRegisteredOnTheEvent()

	/**
	 * Another event is ignored.
	 *
	 * @return void
	 */
	public function testAnotherEventIsIgnored(): void {
		$provider = $this->createMock(PortaliqToolProvider::class);

		(new McpProviderListener($provider))->handle(new Event());

		$this->addToAssertionCount(1);
	}//end testAnotherEventIsIgnored()
}//end class
