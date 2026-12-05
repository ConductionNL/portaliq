<?php

/**
 * Portaliq McpToolProvidersListener
 *
 * Announces portaliq's governed MCP tool provider to OpenRegister's catalogue.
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
 */

declare(strict_types=1);

namespace OCA\Portaliq\Listener;

use OCA\OpenRegister\Mcp\RegisterMcpToolProvidersEvent;
use OCA\Portaliq\Mcp\PortaliqToolProvider;
use OCP\EventDispatcher\Event;
use OCP\EventDispatcher\IEventListener;

/**
 * Registers PortaliqToolProvider when OpenRegister builds its MCP tool catalogue.
 *
 * OpenRegister dispatches RegisterMcpToolProvidersEvent once, when the
 * catalogue is first read, so the provider is only built then.
 *
 * @spec openspec/specs/portaliq-mcp-surface/spec.md#requirement-portaliq-exposes-no-hand-written-mcp-tool
 *
 * @implements IEventListener<Event>
 */
class McpToolProvidersListener implements IEventListener {
	/**
	 * Constructor.
	 *
	 * @param PortaliqToolProvider $provider The provider to announce.
	 */
	public function __construct(
		private readonly PortaliqToolProvider $provider,
	) {
	}//end __construct()

	/**
	 * Handle the registration event.
	 *
	 * @param Event $event The event to handle.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portaliq-mcp-surface/spec.md#requirement-portaliq-exposes-no-hand-written-mcp-tool
	 */
	public function handle(Event $event): void {
		if ($event instanceof RegisterMcpToolProvidersEvent === false) {
			return;
		}

		$event->registerProvider($this->provider);

	}//end handle()
}//end class
