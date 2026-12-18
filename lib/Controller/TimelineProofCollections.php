<?php

/**
 * Portaliq Timeline Proof Collections
 *
 * The subject's session and contributions a timeline proof starts from.
 *
 * @category Controller
 * @package  OCA\Portaliq\Controller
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
 * @spec openspec/specs/portal-contribution-contract/spec.md
 */

declare(strict_types=1);

namespace OCA\Portaliq\Controller;

use OCA\Portaliq\Kernel\Contracts\PortalContributionRegistryInterface;
use OCA\Portaliq\Kernel\Contracts\PortalSessionServiceInterface;

/**
 * The subject's session and contributions a timeline proof starts from.
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md
 */
final class TimelineProofCollections {
	/**
	 * Constructor.
	 *
	 * @param PortalContributionRegistryInterface $registry The subject's contributions.
	 * @param PortalSessionServiceInterface       $session  Resolves the subject from the bearer.
	 */
	public function __construct(
		public readonly PortalContributionRegistryInterface $registry,
		public readonly PortalSessionServiceInterface $session,
	) {
	}//end __construct()
}//end class
