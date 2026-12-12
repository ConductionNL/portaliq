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
	public static function idOf(object $mapper, string $slug): ?string {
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
