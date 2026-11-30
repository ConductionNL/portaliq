<?php

/**
 * OpenRegister test stub: the shape of openregister's PermissionAsk on main
 * (lib/Service/Object/PermissionAsk.php), loaded only when OpenRegister is
 * absent (tests/bootstrap-unit.php). The Schema and ObjectEntity types are
 * widened to object so the unit tests' stand-ins can be asked about, and
 * check() is left out (only PermissionHandler calls it).
 *
 * SPDX-License-Identifier: EUPL-1.2
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 *
 * @category Stub
 * @package  OCA\OpenRegister\Service\Object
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

namespace OCA\OpenRegister\Service\Object;

/**
 * One hasPermission() question exactly as the caller put it.
 *
 * @spec exclude test stub of an OpenRegister class
 */
final class PermissionAsk {

	/**
	 * The user id as given.
	 *
	 * @var string|null
	 */
	public ?string $userId = null;

	/**
	 * The object owner, for the owner bypass.
	 *
	 * @var string|null
	 */
	public ?string $objectOwner = null;

	/**
	 * The object the question is about.
	 *
	 * @var object|null
	 */
	public ?object $object = null;

	/**
	 * The register written to: the object's, else the one the caller named.
	 *
	 * @var string|null
	 */
	public ?string $register = null;


	/**
	 * Start a question.
	 *
	 * @param object $schema The schema asked about.
	 * @param string $action The action asked for.
	 *
	 * @spec exclude test stub of an OpenRegister class
	 */
	public function __construct(
		public readonly object $schema,
		public readonly string $action,
	) {
	}//end __construct()


	/**
	 * Name who asks and who owns the object.
	 *
	 * @param string|null $userId      The user id as given.
	 * @param string|null $objectOwner The object owner.
	 *
	 * @return self
	 *
	 * @spec exclude test stub of an OpenRegister class
	 */
	public function askedBy(?string $userId, ?string $objectOwner): self {
		$this->userId      = $userId;
		$this->objectOwner = $objectOwner;

		return $this;
	}//end askedBy()


	/**
	 * Name the object and the register.
	 *
	 * @param object|null $object   The object, or null for a schema-level question.
	 * @param string|null $register The register a question without one on its object names.
	 *
	 * @return self
	 *
	 * @spec exclude test stub of an OpenRegister class
	 */
	public function about(?object $object, ?string $register): self {
		$this->object   = $object;
		$this->register = ($object?->getRegister() ?? $register);

		return $this;
	}//end about()
}//end class
