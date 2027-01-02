<?php

/**
 * One availability check of a portal
 *
 * @category Kernel
 * @package  OCA\Portaliq\Kernel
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
 *
 * @spec openspec/specs/portal-availability/spec.md#requirement-an-interval-without-a-check-counts-as-down-req-oar-002
 */

declare(strict_types=1);

namespace OCA\Portaliq\Kernel;

use DateTimeImmutable;

/**
 * What one check found for one portal at one moment, or what one interval counts as.
 *
 * @spec openspec/specs/portal-availability/spec.md#requirement-an-interval-without-a-check-counts-as-down-req-oar-002
 */
final class AvailabilityCheck {

	/**
	 * Constructor.
	 *
	 * @param string            $portal The portal slug.
	 * @param DateTimeImmutable $at     When the check ran, or the interval's start.
	 * @param string            $status `available`, `degraded` or `down`.
	 * @param string            $cause  Why it was not available ('' when it was).
	 */
	public function __construct(
		public readonly string $portal,
		public readonly DateTimeImmutable $at,
		public readonly string $status,
		public readonly string $cause,
	) {
	}//end __construct()
}//end class
