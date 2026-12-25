<?php

/**
 * Portaliq Timeline Proof Reads
 *
 * The object reads a timeline proof ends with.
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

use OCA\Portaliq\Kernel\Contracts\MandatedCaseReaderInterface;
use OCA\Portaliq\Kernel\Contracts\PortalObjectReaderInterface;

/**
 * The object reads a timeline proof ends with.
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md
 */
final class TimelineProofReads {
	/**
	 * Constructor.
	 *
	 * @param PortalObjectReaderInterface      $reader        The scoped single-object read.
	 * @param MandatedCaseReaderInterface|null $mandatedCases Reads a case the person sees under a mandate.
	 */
	public function __construct(
		public readonly PortalObjectReaderInterface $reader,
		public readonly ?MandatedCaseReaderInterface $mandatedCases = null,
	) {
	}//end __construct()
}//end class
