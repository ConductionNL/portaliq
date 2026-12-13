<?php

/**
 * OpenRegister test stub: a verbatim copy of openregister's JourneyStepInput on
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
 * The journey and step, the answers so far and the request's reference.
 *
 * The reference is the Idempotency-Key when a step is answered, and the
 * anonymous run's resume token when a run is saved part-way.
 *
 */
/**
 * @spec exclude test stub of an OpenRegister class
 */
final readonly class JourneyStepInput {
	/**
	 * Constructor.
	 *
	 * @param string               $journeyId The journey object's uuid.
	 * @param string               $stepId    The step answered or reached.
	 * @param array<string, mixed> $answers   The answers so far, keyed by field name.
	 * @param string|null          $reference The Idempotency-Key (answer) or resume token (save); null when none.
	 */
	public function __construct(
		public string $journeyId,
		public string $stepId,
		public array $answers,
		public ?string $reference=null,
	) {
	}//end __construct()
}//end class
