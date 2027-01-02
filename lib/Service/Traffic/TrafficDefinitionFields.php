<?php

/**
 * Portaliq Traffic Definition Fields.
 *
 * SPDX-License-Identifier: EUPL-1.2
 * SPDX-FileCopyrightText: 2027 Conduction B.V.
 *
 * @category  Service
 * @package   OCA\Portaliq
 * @author    Conduction <info@conduction.nl>
 * @copyright 2027 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 * @link      https://portaliq.conduction.nl
 *
 * @spec openspec/specs/portal-traffic-reporting/spec.md#requirement-a-scheduled-report-must-be-sent-once-per-period
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Traffic;

/**
 * The small normalising steps the traffic definitions share: a bounded token
 * id, a bounded display name, the rows that are maps and the ids of the goals.
 */
trait TrafficDefinitionFields {

	/**
	 * A bounded token id, or ''.
	 *
	 * @param mixed $value The configured id.
	 *
	 * @return string The id.
	 *
	 * @spec exclude shared normalising step of the traffic definitions
	 */
	private function token(mixed $value): string {
		if (is_string($value) === false || preg_match('/^[A-Za-z0-9_-]{1,64}$/', $value) !== 1) {
			return '';
		}

		return $value;
	}//end token()

	/**
	 * A display name cut to a length, falling back when none was given.
	 *
	 * @param mixed  $value    The configured name.
	 * @param string $fallback What to call it otherwise.
	 * @param int    $max      The longest name kept.
	 *
	 * @return string The name.
	 *
	 * @spec exclude shared normalising step of the traffic definitions
	 */
	private function boundedName(mixed $value, string $fallback, int $max): string {
		if (is_string($value) === false || trim($value) === '') {
			return $fallback;
		}

		return mb_substr(trim($value), 0, $max);
	}//end boundedName()

	/**
	 * The list's rows that are maps, bounded.
	 *
	 * @param mixed $value The configured list.
	 * @param int   $max   The most rows kept.
	 *
	 * @return array<int, array<string, mixed>> The rows.
	 *
	 * @spec exclude shared normalising step of the traffic definitions
	 */
	private function mapRows(mixed $value, int $max): array {
		if (is_array($value) === false) {
			return [];
		}

		return array_slice(array_values(array_filter($value, static fn ($row): bool => is_array($row))), 0, $max);
	}//end mapRows()

	/**
	 * The ids of the portal's goals, as keys.
	 *
	 * @param array<int, array<string, mixed>> $goals The portal's resolved goals.
	 *
	 * @return array<string, true>
	 *
	 * @spec exclude shared normalising step of the traffic definitions
	 */
	private function goalIds(array $goals): array {
		$goalIds = [];
		foreach ($goals as $goal) {
			if (is_array($goal) === true && isset($goal['id']) === true) {
				$goalIds[(string)$goal['id']] = true;
			}
		}

		return $goalIds;
	}//end goalIds()
}//end trait
