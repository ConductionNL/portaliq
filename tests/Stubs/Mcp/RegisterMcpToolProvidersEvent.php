<?php

/**
 * Test stub for OCA\OpenRegister\Mcp\RegisterMcpToolProvidersEvent.
 *
 * Mirrors the event OpenRegister dispatches when it builds its MCP tool
 * catalogue. Used only where the openregister runtime is not installed. It is
 * NOT scanned by PHPCS.
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Stubs\Mcp
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 */

declare(strict_types=1);

namespace OCA\OpenRegister\Mcp;

use OCP\EventDispatcher\Event;

if (class_exists(RegisterMcpToolProvidersEvent::class, false) === false) {
	/**
	 * Stub event: collects the providers apps contribute.
	 */
	class RegisterMcpToolProvidersEvent extends Event {
		/**
		 * Providers contributed during this dispatch.
		 *
		 * @var array<int, IMcpToolProvider>
		 */
		private array $providers = [];

		/**
		 * Contribute a provider.
		 *
		 * @param IMcpToolProvider $provider The provider.
		 *
		 * @return void
		 */
		public function registerProvider(IMcpToolProvider $provider): void {
			$this->providers[] = $provider;
		}

		/**
		 * Everything contributed during this dispatch.
		 *
		 * @return array<int, IMcpToolProvider>
		 */
		public function getProviders(): array {
			return $this->providers;
		}
	}
}
