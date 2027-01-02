<?php

/**
 * SchemaIdMemo
 *
 * @category Listener
 * @package  OCA\Portaliq\Listener
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @link https://conduction.nl
 */

declare(strict_types=1);

namespace OCA\Portaliq\Listener;

use OCA\Portaliq\Kernel\AppIdentity;
use Throwable;
use WeakMap;

/**
 * The id of a portaliq schema by its slug, asked of OpenRegister's schema
 * mapper at most once per mapper instance and slug.
 *
 * Every object write in OpenRegister dispatches its pre- and post-write
 * events to every portaliq write guard, and each guard asked the mapper for
 * the one schema it guards before it could tell that the object is not its
 * concern. A single create of any object, in any app, therefore ran the
 * same schema lookups again and again. The mapper is one shared instance per
 * request, so remembering the answers against that instance shares them
 * between all guards of the request, and a new request (or a new test mapper)
 * starts empty.
 *
 * Only schemas that were found are remembered. A slug that matched nothing
 * is asked again next time, so a schema imported later in the same process
 * (an install that seeds objects right after importing its register) is
 * still guarded.
 *
 * @spec openspec/specs/portal-notices/spec.md#requirement-page-editors-manage-notices-req-omn-003
 */
final class SchemaIdMemo {
	/**
	 * The found schema ids per mapper instance, keyed by slug.
	 *
	 * @var WeakMap<object, array<string, string>>|null
	 */
	private static ?WeakMap $found = null;

	/**
	 * Whether the schema with this id is the portaliq schema with this slug.
	 *
	 * Same answer as comparing the id with idOf(), but most writes are of
	 * another app's object: the object's own schema, which OpenRegister has
	 * just read for the write and keeps by id, already says it belongs to
	 * another application or has another slug, and then no slug lookup runs.
	 * Only a schema that could be the guarded one is compared through idOf().
	 *
	 * @param object $mapper   OpenRegister's schema mapper.
	 * @param string $schemaId The object's schema id.
	 * @param string $slug     The guarded schema's slug.
	 *
	 * @return bool
	 *
	 * @spec openspec/specs/portal-notices/spec.md#requirement-page-editors-manage-notices-req-omn-003
	 */
	public function isSchema(object $mapper, string $schemaId, string $slug): bool {
		if ($schemaId === '') {
			return false;
		}

		$owner = $this->ownerOf(mapper: $mapper, schemaId: $schemaId);
		if ($owner !== null && (strtolower($owner['application']) !== AppIdentity::APP_ID || strtolower($owner['slug']) !== strtolower($slug))) {
			return false;
		}

		$id = $this->idOf(mapper: $mapper, slug: $slug);

		return $id !== null && $schemaId === $id;
	}//end isSchema()

	/**
	 * Whether the schema with this id is known to belong to another
	 * application than portaliq. Unknown (unreadable) counts as not foreign.
	 *
	 * @param object $mapper   OpenRegister's schema mapper.
	 * @param string $schemaId The object's schema id.
	 *
	 * @return bool
	 *
	 * @spec openspec/specs/portal-notices/spec.md#requirement-page-editors-manage-notices-req-omn-003
	 */
	public function isForeign(object $mapper, string $schemaId): bool {
		$owner = $this->ownerOf(mapper: $mapper, schemaId: $schemaId);

		return $owner !== null && strtolower($owner['application']) !== AppIdentity::APP_ID;
	}//end isForeign()

	/**
	 * The application and slug of the schema with this id, read without the
	 * organisation and permission filters (as findByApplicationAndSlug reads),
	 * or null when it cannot be read; the caller then falls back to the slug
	 * lookup. Not remembered here: OpenRegister's find() keeps the schema by
	 * id for the request and forgets it when the schema is saved, so a
	 * renamed schema is seen at once.
	 *
	 * @param object $mapper   OpenRegister's schema mapper.
	 * @param string $schemaId The schema id.
	 *
	 * @return array{application: string, slug: string}|null
	 *
	 * @spec openspec/specs/portaliq-cms/spec.md#requirement-public-content-reads-must-be-cached-keyed-by-audience
	 */
	public function ownerOf(object $mapper, string $schemaId): ?array {
		$schema = $this->readSchema(mapper: $mapper, schemaId: $schemaId);
		if ($schema === null) {
			return null;
		}

		$application = (string)$schema->getApplication();
		if ($application === '') {
			// No owner recorded: leave the answer to the slug lookup.
			return null;
		}

		return ['application' => $application, 'slug' => (string)$schema->getSlug()];
	}//end ownerOf()

	/**
	 * The schema with this id as the mapper keeps it, or null when it cannot be read or
	 * does not tell its application and slug.
	 *
	 * @param object $mapper   OpenRegister's schema mapper.
	 * @param string $schemaId The schema id.
	 *
	 * @return object|null
	 */
	private function readSchema(object $mapper, string $schemaId): ?object {
		if (ctype_digit($schemaId) === false || method_exists($mapper, 'find') === false) {
			return null;
		}

		try {
			$schema = $mapper->find($schemaId, [], false, false);
		} catch (Throwable) {
			return null;
		}

		if (is_object($schema) === false || method_exists($schema, 'getApplication') === false || method_exists($schema, 'getSlug') === false) {
			return null;
		}

		return $schema;
	}//end readSchema()

	/**
	 * The id of the portaliq schema with this slug, or null when the app owns
	 * no schema with that slug. Lookup failures are thrown to the caller.
	 *
	 * @param object $mapper OpenRegister's schema mapper.
	 * @param string $slug   The schema slug.
	 *
	 * @return string|null The schema id as a string.
	 *
	 * @spec openspec/specs/portal-notices/spec.md#requirement-page-editors-manage-notices-req-omn-003
	 */
	public function idOf(object $mapper, string $slug): ?string {
		self::$found ??= new WeakMap();

		$known = (self::$found[$mapper] ?? []);
		if (isset($known[$slug]) === true) {
			return $known[$slug];
		}

		$schema = $mapper->findByApplicationAndSlug(slug: $slug, application: AppIdentity::APP_ID);
		if ($schema === null) {
			return null;
		}

		$known[$slug] = (string)$schema->getId();
		self::$found[$mapper] = $known;

		return $known[$slug];
	}//end idOf()
}//end class
