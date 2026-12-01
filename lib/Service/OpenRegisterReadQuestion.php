<?php

/**
 * Portaliq OpenRegister Read Question
 *
 * Asks OpenRegister's permission handler whether an account may read one
 * object, in the shape the installed handler takes: OpenRegister main's
 * hasPermission() takes one PermissionAsk, older releases took named
 * arguments. Calling the new handler the old way throws, and a caller that
 * reads a throw as "no" would show the resident nothing.
 *
 * @category Service
 * @package  OCA\Portaliq\Service
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * @version GIT: <git_id>
 *
 * @link https://conduction.nl
 *
 * SPDX-License-Identifier: EUPL-1.2
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 *
 * @spec openspec/changes/archive/2026-11-29-documents-grouped-per-record/tasks.md#task-3
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service;

use ReflectionMethod;
use ReflectionNamedType;

/**
 * One read question to OpenRegister's permission handler.
 *
 * @spec openspec/changes/archive/2026-11-29-documents-grouped-per-record/tasks.md#task-3
 */
final class OpenRegisterReadQuestion {


	/**
	 * Ask the handler whether the account may read the object, with RBAC.
	 *
	 * @param object $handler The permission handler.
	 * @param object $schema  The schema.
	 * @param string $uid     The Nextcloud account.
	 * @param object $object  The OpenRegister object.
	 *
	 * @return mixed The handler's answer.
	 *
	 * @spec openspec/changes/archive/2026-11-29-documents-grouped-per-record/tasks.md#task-3
	 */
	public function ask(object $handler, object $schema, string $uid, object $object): mixed {
		$owner    = $this->ownerOf(object: $object);
		$askClass = $this->askClassOf(handler: $handler);
		if ($askClass === null) {
			return $handler->hasPermission(
				schema: $schema,
				action: 'read',
				userId: $uid,
				objectOwner: $owner,
				_rbac: true,
				object: $object
			);
		}

		$ask = (new $askClass(schema: $schema, action: 'read'))
			->askedBy(userId: $uid, objectOwner: $owner)
			->about(object: $object, register: null);

		return $handler->hasPermission($ask, _rbac: true);
	}//end ask()


	/**
	 * The question class the handler's hasPermission() takes first, or null for the named-argument shape.
	 *
	 * @param object $handler The permission handler.
	 *
	 * @return class-string|null
	 */
	private function askClassOf(object $handler): ?string {
		$first = ((new ReflectionMethod($handler, 'hasPermission'))->getParameters()[0] ?? null);
		$type  = $first?->getType();
		if ($type instanceof ReflectionNamedType && $type->isBuiltin() === false && class_exists($type->getName()) === true) {
			return $type->getName();
		}

		return null;
	}//end askClassOf()


	/**
	 * The object's owner, or null when it names none.
	 *
	 * @param object $object The OpenRegister object.
	 *
	 * @return string|null
	 */
	private function ownerOf(object $object): ?string {
		$owner = null;
		if (method_exists($object, 'getOwner') === true) {
			$owner = $object->getOwner();
		}

		if (is_string($owner) === false) {
			return null;
		}

		return $owner;
	}//end ownerOf()
}//end class
