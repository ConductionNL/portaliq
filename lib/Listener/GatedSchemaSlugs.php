<?php

/**
 * GatedSchemaSlugs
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
 *
 * @spec openspec/changes/archive/2026-11-29-operate-portals-per-organisation/specs/portal-tenancy/spec.md#requirement-each-organisation-looks-after-its-own-portal-on-a-shared-installation-req-opo-005
 */

declare(strict_types=1);

namespace OCA\Portaliq\Listener;

use OCA\Portaliq\Kernel\Contracts\PortalAdminGrantsInterface;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Maps a row's schema id to the slug of a schema the portal admin write gate checks.
 *
 * @spec openspec/changes/archive/2026-11-29-operate-portals-per-organisation/specs/portal-tenancy/spec.md#requirement-each-organisation-looks-after-its-own-portal-on-a-shared-installation-req-opo-005
 */
class GatedSchemaSlugs {

	/**
	 * Schema id to slug for the schemas the write gate checks, once per request.
	 *
	 * @var array<string, string>|null
	 */
	private ?array $slugs = null;

	/**
	 * Constructor.
	 *
	 * @param ContainerInterface $container Resolves OpenRegister's schema mapper when it is needed.
	 * @param LoggerInterface    $logger    Logs a failed schema lookup.
	 */
	public function __construct(
		private readonly ContainerInterface $container,
		private readonly LoggerInterface $logger,
	) {
	}//end __construct()

	/**
	 * The slug of the row's schema when the write gate checks it, else null.
	 *
	 * @param object $entity The row.
	 *
	 * @return string|null
	 *
	 * @spec openspec/changes/archive/2026-11-29-operate-portals-per-organisation/specs/portal-tenancy/spec.md#requirement-each-organisation-looks-after-its-own-portal-on-a-shared-installation-req-opo-005
	 */
	public function slugOf(object $entity): ?string {
		if ($this->slugs === null) {
			try {
				$mapper = $this->container->get('OCA\\OpenRegister\\Db\\SchemaMapper');
				// Another app's object is none of the gated portaliq schemas;
				// the map is then built by a later write that needs it.
				if ((new SchemaIdMemo())->isForeign(mapper: $mapper, schemaId: (string)$entity->getSchema()) === true) {
					return null;
				}

				$slugs = [];
				foreach (array_keys(PortalAdminGrantsInterface::GATED) as $slug) {
					$id = (new SchemaIdMemo())->idOf(mapper: $mapper, slug: $slug);
					if ($id !== null) {
						$slugs[$id] = $slug;
					}
				}

				$this->slugs = $slugs;
			} catch (Throwable $e) {
				// Not cached, so the next write asks again.
				$this->logger->warning('Portaliq: the portal admin listener could not read the schemas', ['reason' => $e->getMessage()]);
				return null;
			}
		}//end if

		return ($this->slugs[(string)$entity->getSchema()] ?? null);
	}//end slugOf()
}//end class
