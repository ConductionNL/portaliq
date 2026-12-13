<?php

/**
 * OpenRegister test stub: a verbatim copy of openregister's JourneyRunLookup on
 * main (the journey-run parameter object), loaded only when OpenRegister is absent (tests/bootstrap.php) and
 * read by psalm and phpstan. Only the @spec tags differ.
 *
 * SPDX-License-Identifier: EUPL-1.2
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 *
 * @category Stub
 * @package  OCA\OpenRegister\Service\Form
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * @link https://conduction.nl
 *
 * @spec exclude test stub of an OpenRegister class
 */

declare(strict_types=1);

namespace OCA\OpenRegister\Service\Form;

/**
 * The journey, the run named (or none for the newest) and the anonymous run's resume token.
 *
 * @spec exclude test stub of an OpenRegister class
 */
final readonly class JourneyRunLookup {
	/**
	 * Constructor.
	 *
	 * @param string      $journeyId The journey object's uuid.
	 * @param string|null $runId     The run (its draft's uuid), or null for the newest.
	 * @param string|null $token     The anonymous run's resume token.
	 */
	public function __construct(
		public string $journeyId,
		public ?string $runId=null,
		public ?string $token=null,
	) {
	}//end __construct()
}//end class
