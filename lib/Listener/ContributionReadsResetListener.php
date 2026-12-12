<?php

/**
 * ContributionReadsResetListener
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
 * @link https://conduction.nl
 */

declare(strict_types=1);

namespace OCA\Portaliq\Listener;

use OCA\OpenRegister\Event\ObjectCreatedEvent;
use OCA\OpenRegister\Event\ObjectDeletedEvent;
use OCA\OpenRegister\Event\ObjectUpdatedEvent;
use OCA\Portaliq\Portal\ContributionReadGeneration;
use OCP\EventDispatcher\Event;
use OCP\EventDispatcher\IEventListener;

/**
 * Forgets the contribution provider's remembered page and form reads after
 * any object write, so a write is seen by the next read in the same request.
 *
 * It does no I/O: it only moves a counter on.
 *
 * @template-implements IEventListener<Event>
 *
 * @spec openspec/specs/portal-page-provisioning/spec.md#requirement-an-app-must-be-able-to-provision-a-portal-page-as-data
 */
final class ContributionReadsResetListener implements IEventListener {

	/**
	 * Wire the listener.
	 *
	 * @param ContributionReadGeneration $generation The write counter.
	 */
	public function __construct(
		private readonly ContributionReadGeneration $generation=new ContributionReadGeneration(),
	) {
	}//end __construct()

	/**
	 * Handle an OpenRegister object write.
	 *
	 * @param Event $event The dispatched event.
	 *
	 * @return void
	 *
	 * @listener-placement inline memo reset, moves an in-process counter on; no I/O.
	 * @spec openspec/specs/portal-page-provisioning/spec.md#requirement-an-app-must-be-able-to-provision-a-portal-page-as-data
	 */
	public function handle(Event $event): void {
		if ($event instanceof ObjectCreatedEvent || $event instanceof ObjectUpdatedEvent || $event instanceof ObjectDeletedEvent) {
			$this->generation->advance();
		}
	}//end handle()
}//end class
