<?php

/**
 * Portaliq Location Answer (resident-identity-in-forms)
 *
 * A `location` field on the request form (board FormMap, "Waar is het
 * buurtfeest?") sends the chosen place as `{address, point}`: the address the
 * resident searched or typed, and where they put the marker on the sketch map
 * as fractions of its width and height (or null). The sketch is drawn without
 * a map service, so the point is no coordinate; the address is the place.
 * This checks that shape and keeps only those two keys.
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
 * @spec openspec/specs/portal-form-identity/spec.md#requirement-a-request-form-may-ask-for-a-place
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Intake;

use OCP\IL10N;

/**
 * Checks and stores the answer of a `location` field.
 *
 * @spec openspec/specs/portal-form-identity/spec.md#requirement-a-request-form-may-ask-for-a-place
 */
class LocationAnswer {
	/**
	 * The field type.
	 *
	 * @var string
	 */
	public const TYPE = 'location';

	/**
	 * The longest address kept.
	 *
	 * @var integer
	 */
	public const MAX_ADDRESS = 300;

	/**
	 * Constructor.
	 *
	 * @param IL10N $l10n Translates the refusals.
	 *
	 * @return void
	 */
	public function __construct(
		private readonly IL10N $l10n,
	) {
	}//end __construct()

	/**
	 * Why a place answer is refused, or null: an address of at most 300
	 * characters, and a point on the sketch with x and y from 0 to 1, or none.
	 *
	 * @param mixed $value The submitted place.
	 *
	 * @return string|null
	 *
	 * @spec openspec/specs/portal-form-identity/spec.md#requirement-a-request-form-may-ask-for-a-place
	 */
	public function error(mixed $value): ?string {
		$problem = $this->addressProblem(value: $value);
		if ($problem !== null) {
			return $problem;
		}

		$point = ($value['point'] ?? null);
		if ($point !== null && $this->isPoint(point: $point) === false) {
			return $this->l10n->t('Put the marker on the map again.');
		}

		return null;
	}//end error()

	/**
	 * What is wrong with the answer's address, or null when it is fine.
	 *
	 * @param mixed $value The answer as sent.
	 *
	 * @return string|null The message for the person, or null.
	 */
	private function addressProblem(mixed $value): ?string {
		if (is_array($value) === false || array_is_list($value) === true) {
			return $this->l10n->t('Search the address or describe the place.');
		}

		$address = ($value['address'] ?? null);
		if (is_string($address) === false || trim($address) === '') {
			return $this->l10n->t('Search the address or describe the place.');
		}

		if (mb_strlen(trim($address)) > self::MAX_ADDRESS) {
			return $this->l10n->t('This answer is too long.');
		}

		return null;
	}//end addressProblem()

	/**
	 * The place as stored: the trimmed address and the point, nothing else
	 * the browser added.
	 *
	 * @param mixed $value A checked place answer.
	 *
	 * @return mixed The stored place, or the value as it came when it is no place.
	 *
	 * @spec openspec/specs/portal-form-identity/spec.md#requirement-a-request-form-may-ask-for-a-place
	 */
	public function stored(mixed $value): mixed {
		if (is_array($value) === false || is_string($value['address'] ?? null) === false) {
			return $value;
		}

		$point  = ($value['point'] ?? null);
		$stored = ['address' => trim($value['address']), 'point' => null];
		if (is_array($point) === true && $this->isPoint(point: $point) === true) {
			$stored['point'] = [
				'x' => round((float)$point['x'], 4),
				'y' => round((float)$point['y'], 4),
			];
		}

		return $stored;
	}//end stored()

	/**
	 * Whether a point is x and y, each a number from 0 to 1.
	 *
	 * @param mixed $point The submitted point.
	 *
	 * @return bool
	 */
	private function isPoint(mixed $point): bool {
		if (is_array($point) === false) {
			return false;
		}

		foreach (['x', 'y'] as $axis) {
			$coordinate = ($point[$axis] ?? null);
			if (is_int($coordinate) === false && is_float($coordinate) === false) {
				return false;
			}

			if ($coordinate < 0 || $coordinate > 1) {
				return false;
			}
		}

		return true;
	}//end isPoint()
}//end class
