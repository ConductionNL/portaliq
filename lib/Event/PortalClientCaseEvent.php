<?php

/**
 * Portaliq PortalClientCaseEvent
 *
 * What every citizen act on their own case carries: where the case lives, who
 * acted, under which mandate and when. The write and the withdrawal events
 * add only their own facts on top.
 *
 * @category Event
 * @package  OCA\Portaliq\Event
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2027 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * SPDX-FileCopyrightText: 2027 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @link https://conduction.nl
 *
 * @spec openspec/specs/citizen-writes-on-their-own-case/spec.md
 */

declare(strict_types=1);

namespace OCA\Portaliq\Event;

use OCP\EventDispatcher\Event;

/**
 * The provenance shared by the events of a citizen act on their own case.
 *
 * @spec openspec/specs/citizen-writes-on-their-own-case/spec.md
 */
abstract class PortalClientCaseEvent extends Event {
	/**
	 * Constructor.
	 *
	 * @param string               $register   The register the case lives in.
	 * @param string               $schema     The schema the case lives in.
	 * @param string               $caseId     The case the act landed on.
	 * @param array<string, mixed> $identity   The portal identity that acted.
	 * @param array<string, mixed> $mandate    The mandate the act ran under.
	 * @param string               $occurredAt The moment of the act, ISO 8601.
	 */
	public function __construct(
		private readonly string $register,
		private readonly string $schema,
		private readonly string $caseId,
		private readonly array $identity,
		private readonly array $mandate,
		private readonly string $occurredAt,
	) {
		parent::__construct();
	}//end __construct()

	/**
	 * The register the case lives in.
	 *
	 * @return string
	 *
	 * @spec openspec/specs/citizen-writes-on-their-own-case/spec.md
	 */
	public function getRegister(): string {
		return $this->register;
	}//end getRegister()

	/**
	 * The schema the case lives in.
	 *
	 * @return string
	 *
	 * @spec openspec/specs/citizen-writes-on-their-own-case/spec.md
	 */
	public function getSchema(): string {
		return $this->schema;
	}//end getSchema()

	/**
	 * The case the act landed on.
	 *
	 * @return string
	 *
	 * @spec openspec/specs/citizen-writes-on-their-own-case/spec.md
	 */
	public function getCaseId(): string {
		return $this->caseId;
	}//end getCaseId()

	/**
	 * The portal identity that acted: subjectRef, audience, trust and jti.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/specs/citizen-writes-on-their-own-case/spec.md
	 */
	public function getIdentity(): array {
		return $this->identity;
	}//end getIdentity()

	/**
	 * The mandate the act ran under: the declared action that granted it, the
	 * audience it was granted to and the assurance level it required.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/specs/citizen-writes-on-their-own-case/spec.md
	 */
	public function getMandate(): array {
		return $this->mandate;
	}//end getMandate()

	/**
	 * The moment of the act, ISO 8601.
	 *
	 * @return string
	 *
	 * @spec openspec/specs/citizen-writes-on-their-own-case/spec.md
	 */
	public function getOccurredAt(): string {
		return $this->occurredAt;
	}//end getOccurredAt()
}//end class
