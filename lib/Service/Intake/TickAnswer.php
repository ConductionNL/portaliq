<?php

/**
 * Portaliq Tick Answer (zuidwaard-quote-form)
 *
 * A `checkbox` field (board zuidwaard/PtQuote, "Ik wil ook weten wat ik
 * terugkrijg aan ISDE-subsidie") is one tick: ticked or not. Any value it
 * sends reads as one of the two, so it never refuses, and it is stored as a
 * boolean.
 *
 * @category Intake
 * @package  OCA\Portaliq\Service\Intake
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
 * @spec openspec/specs/landing-page-provisioning/spec.md#requirement-a-field-may-be-one-tick
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Intake;

/**
 * Checks and stores the answer of a `checkbox` field.
 *
 * @spec openspec/specs/landing-page-provisioning/spec.md#requirement-a-field-may-be-one-tick
 */
class TickAnswer {
	/**
	 * The field type of one tick.
	 */
	public const TYPE = 'checkbox';

	/**
	 * A tick has no wrong answer.
	 *
	 * @param mixed $value The submitted value.
	 *
	 * @return string|null Always null.
	 *
	 * @spec openspec/specs/landing-page-provisioning/spec.md#requirement-a-field-may-be-one-tick
	 *
	 * @SuppressWarnings(PHPMD.UnusedFormalParameter) The shaped-answer contract passes the value.
	 */
	public function error(mixed $value): ?string {
		return null;
	}//end error()

	/**
	 * The tick as stored: true for a ticked box (true, 'true', 'on', 1), else false.
	 *
	 * @param mixed $value The accepted value.
	 *
	 * @return bool
	 *
	 * @spec openspec/specs/landing-page-provisioning/spec.md#requirement-a-field-may-be-one-tick
	 */
	public function stored(mixed $value): bool {
		return (filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? false);
	}//end stored()
}//end class
