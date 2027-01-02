<?php

/**
 * Portaliq PortalClientWithdrawalEvent
 *
 * An applicant ending their own request from the portal. It is its own event,
 * not a status change that happens to look like one: a rule that should fire
 * when a citizen withdraws must not also fire when a handler sets the same
 * status internally, and the only way to tell those apart is to raise this
 * from the portal path alone.
 *
 * @category Event
 * @package  OCA\Portaliq\Event
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @link https://conduction.nl
 *
 * @spec openspec/specs/withdrawing-your-own-case/spec.md
 */

declare(strict_types=1);

namespace OCA\Portaliq\Event;

/**
 * A citizen's withdrawal of their own request.
 *
 * @spec openspec/specs/withdrawing-your-own-case/spec.md
 */
class PortalClientWithdrawalEvent extends PortalClientCaseEvent {
	/**
	 * The canonical name of this fact, as the spec writes it.
	 */
	public const NAME = 'portal.withdraw.client';

	/**
	 * Constructor.
	 *
	 * @param string $register The register the case lives in.
	 * @param string $schema The schema the case lives in.
	 * @param string $caseId The case that was withdrawn.
	 * @param string $status The status it landed on.
	 * @param string $reason What the applicant said, or ''.
	 * @param array<string, mixed> $identity The portal identity that withdrew.
	 * @param array<string, mixed> $mandate The mandate it was made under.
	 * @param string $occurredAt The moment of the withdrawal, ISO 8601.
	 *
	 * @SuppressWarnings(PHPMD.ExcessiveParameterList) -- the event carries the
	 * whole fact; a rule binding to it should need nothing else.
	 */
	public function __construct(
		string $register,
		string $schema,
		string $caseId,
		private readonly string $status,
		private readonly string $reason,
		array $identity,
		array $mandate,
		string $occurredAt,
	) {
		parent::__construct(
			register: $register,
			schema: $schema,
			caseId: $caseId,
			identity: $identity,
			mandate: $mandate,
			occurredAt: $occurredAt,
		);
	}//end __construct()

	/**
	 * The status the withdrawal landed on.
	 *
	 * @return string
	 *
	 * @spec openspec/specs/withdrawing-your-own-case/spec.md
	 */
	public function getStatus(): string {
		return $this->status;
	}//end getStatus()

	/**
	 * What the applicant said, or ''.
	 *
	 * @return string
	 *
	 * @spec openspec/specs/withdrawing-your-own-case/spec.md
	 */
	public function getReason(): string {
		return $this->reason;
	}//end getReason()

}//end class
