<?php

/**
 * Portaliq Row Map
 *
 * A row OpenRegister answered, as a map.
 *
 * @category Service
 * @package  OCA\Portaliq\Kernel\Support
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
 * @spec exclude shared row normalisation, no behaviour of its own
 */

declare(strict_types=1);

namespace OCA\Portaliq\Kernel\Support;

/**
 * Turns a mapper row into a map: an entity through its jsonSerialize(), an
 * array as it is, and anything else into null.
 *
 * @spec exclude shared row normalisation, no behaviour of its own
 */
final class RowMap {

	/**
	 * The row as a map, or null when it is not and does not give one.
	 *
	 * @param mixed $row The row as OpenRegister answered it.
	 *
	 * @return array<string, mixed>|null
	 *
	 * @spec exclude shared row normalisation, no behaviour of its own
	 */
	public static function of(mixed $row): ?array {
		if (is_object($row) === true && method_exists($row, 'jsonSerialize') === true) {
			$row = $row->jsonSerialize();
		}

		if (is_array($row) === false) {
			return null;
		}

		return $row;
	}//end of()
}//end class
