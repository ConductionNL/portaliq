<?php

/**
 * Keepiq PortalHandoverNoticeEvent test stub.
 *
 * The protocol portaliq's HandoverNoticeListener reads (keepiq
 * portal-handover REQ-PHO-010). The real class ships in keepiq;
 * tests/bootstrap-unit.php loads this stub only when that class is absent.
 *
 * @category Tests
 * @package  OCA\Keepiq\Event\Handover
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * SPDX-License-Identifier: EUPL-1.2
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 *
 * @link https://conduction.nl
 */

declare(strict_types=1);

namespace OCA\Keepiq\Event\Handover;

use OCP\EventDispatcher\Event;

/**
 * keepiq tells the portal something waits for a client.
 */
final class PortalHandoverNoticeEvent extends Event {

	/**
	 * Constructor.
	 *
	 * @param string             $kind        waiting, reminder, confirmed or rotation_progress.
	 * @param string             $clientId    The pipelinq client id.
	 * @param array<int, string> $recipients  The recipients' subject refs.
	 */
	public function __construct(
		private readonly string $kind,
		private readonly string $clientId,
		private readonly array $recipients,
	) {
		parent::__construct();
	}

	public function getKind(): string {
		return $this->kind;
	}

	public function getClientOrganisationId(): string {
		return $this->clientId;
	}

	/**
	 * @return array<int, string>
	 */
	public function getRecipientRefs(): array {
		return $this->recipients;
	}
}
