<?php

/**
 * Keepiq ClientContactsRequestedEvent test stub.
 *
 * The protocol portaliq's ClientContactsListener reads (keepiq
 * client-organisation-scope REQ-COS-003). The real class ships in keepiq;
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
 * keepiq asks who acts for a client and in which role.
 */
final class ClientContactsRequestedEvent extends Event {

	/**
	 * The answer, once given.
	 *
	 * @var array<int, array<string, mixed>>
	 */
	public array $contacts = [];

	/**
	 * Constructor.
	 *
	 * @param string             $clientId    The pipelinq client id.
	 * @param array<int, string> $subjectRefs Subject refs to narrow to, or none.
	 */
	public function __construct(
		private readonly string $clientId,
		private readonly array $subjectRefs = [],
	) {
		parent::__construct();
	}

	public function getClientOrganisationId(): string {
		return $this->clientId;
	}

	/**
	 * @return array<int, string>
	 */
	public function getSubjectRefs(): array {
		return $this->subjectRefs;
	}

	/**
	 * @param array<int, array<string, mixed>> $contacts The answer.
	 */
	public function answer(array $contacts): void {
		$this->contacts = $contacts;
	}
}
