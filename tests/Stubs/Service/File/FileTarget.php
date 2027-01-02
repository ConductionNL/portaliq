<?php

/**
 * Test-only mirror of OpenRegister's FileTarget, loaded when OpenRegister itself is absent.
 *
 * @category Test
 * @package  OCA\Portaliq\Tests
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2027 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * @link https://conduction.nl
 *
 * @spec exclude Test stub of an OpenRegister value object; behaviour owned by OpenRegister.
 *
 * SPDX-FileCopyrightText: 2027 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

declare(strict_types=1);

namespace OCA\OpenRegister\Service\File;

/**
 * The object a file goes to, and its register when the object does not name it.
 *
 * OpenRegister types the object as ObjectEntity|string. This mirror takes any object, because
 * without OpenRegister there is no ObjectEntity to load, and a stub of it would make the tests that
 * skip when OpenRegister is absent run against a class without Entity's accessors.
 */
final class FileTarget {

	/**
	 * @param object|string   $object     The object, or its id.
	 * @param int|string|null $registerId The register, when the object does not name it.
	 */
	public function __construct(
		public readonly object|string $object,
		public readonly int|string|null $registerId=null,
	) {
	}//end __construct()
}//end class
