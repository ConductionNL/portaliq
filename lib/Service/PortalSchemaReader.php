<?php

/**
 * Portaliq Portal Schema Reader
 *
 * Resolves an OpenRegister schema DEFINITION (properties) for the portal's
 * schema-driven frontend (the tilburg-woo engine repointed at /portal/api,
 * ADR-063). A schema is metadata, not subject data — but a portal subject may
 * only introspect a schema their contribution manifest references, so the
 * controller gates this by the manifest before calling here. RBAC/multitenancy
 * are bypassed (portal subjects are not NC users; Portaliq is the trusted
 * intermediary), exactly like the object reader/writer.
 *
 * @category Service
 * @package  OCA\Portaliq\Service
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
 * @spec openspec/specs/portal-contribution-contract/spec.md#scoped-schema-introspection
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service;

use OCA\Portaliq\Kernel\Contracts\PortalSchemaReaderInterface;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Resolves OpenRegister schema definitions by slug for the portal engine.
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#scoped-schema-introspection
 */
class PortalSchemaReader implements PortalSchemaReaderInterface {
	/**
	 * OpenRegister's schema mapper.
	 */
	private const SCHEMA_MAPPER = 'OCA\\OpenRegister\\Db\\SchemaMapper';

	/**
	 * The slugs of schemas a `$ref` named by id, for this request.
	 *
	 * @var array<string, string>
	 */
	private array $refSlugs = [];

	/**
	 * Constructor.
	 *
	 * @param ContainerInterface $container For resolving OpenRegister's SchemaMapper.
	 * @param LoggerInterface $logger The logger.
	 */
	public function __construct(
		private readonly ContainerInterface $container,
		private readonly LoggerInterface $logger,
	) {
	}//end __construct()

	/**
	 * Resolve a schema's serialised definition by slug (RBAC bypassed).
	 *
	 * @param string $slug The schema slug (the manifest already authorised it).
	 *
	 * @return array<string, mixed>|null The schema as an array (with `properties`),
	 *                                   or null when unavailable/not found.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#scoped-schema-introspection
	 */
	public function readSchema(string $slug): ?array {
		if ($slug === '') {
			return null;
		}

		$matches = $this->matchesFor(slug: $slug);
		if (is_array($matches) === false || count($matches) === 0) {
			return null;
		}

		$schema = $this->serialised(schema: $matches[0]);
		if ($schema === null) {
			return null;
		}

		return $this->withSlugRefs(schema: $schema);
	}//end readSchema()

	/**
	 * The schema with every property `$ref` written as the referenced
	 * schema's slug.
	 *
	 * OpenRegister stores a `$ref` as the referenced schema's id once its
	 * register is imported (`"$ref": 107` for `caseType`), while the portal
	 * compares references by slug: a binding's type schema never matched, so
	 * its type id was not filled in. An id that resolves is replaced by the
	 * slug; any other `$ref` is left as it is.
	 *
	 * @param array<string, mixed> $schema The serialised schema.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/changes/archive/2026-12-07-submit-creates-the-case-directly/specs/portal-intake-form/spec.md#requirement-a-submission-is-validated-against-its-destinations-schema-before-anything-is-stored-req-pifo-004
	 * @spec openspec/changes/archive/2026-12-07-submit-creates-the-case-directly/specs/portal-intake-form/spec.md#requirement-a-form-binding-names-its-destination-and-is-valid-against-it-req-pifo-007
	 */
	public function withSlugRefs(array $schema): array {
		if (is_array($schema['properties'] ?? null) === false) {
			return $schema;
		}

		foreach ($schema['properties'] as $name => $property) {
			if (is_array($property) === false) {
				continue;
			}

			$property = $this->slugRefOf(node: $property);
			if (is_array($property['items'] ?? null) === true) {
				$property['items'] = $this->slugRefOf(node: $property['items']);
			}

			$schema['properties'][$name] = $property;
		}

		return $schema;
	}//end withSlugRefs()

	/**
	 * One property (or its `items`) with an id `$ref` written as a slug.
	 *
	 * @param array<string, mixed> $node The property or its items.
	 *
	 * @return array<string, mixed>
	 */
	private function slugRefOf(array $node): array {
		$ref = ($node['$ref'] ?? null);
		if (is_int($ref) === false && (is_string($ref) === false || ctype_digit($ref) === false)) {
			return $node;
		}

		$slug = $this->slugOfId(id: (string)$ref);
		if ($slug !== '') {
			$node['$ref'] = $slug;
		}

		return $node;
	}//end slugRefOf()

	/**
	 * The slug of the schema with this id, or '' when it does not resolve.
	 *
	 * @param string $id The schema id.
	 *
	 * @return string
	 */
	private function slugOfId(string $id): string {
		if (array_key_exists($id, $this->refSlugs) === true) {
			return $this->refSlugs[$id];
		}

		$slug   = '';
		$mapper = $this->schemaMapper();
		try {
			$schema = $mapper?->find(id: (int)$id, _extend: [], _rbac: false, _multitenancy: false);
			if (is_object($schema) === true && is_callable([$schema, 'getSlug']) === true) {
				$slug = (string)$schema->getSlug();
			}
		} catch (Throwable $e) {
			$this->logger->debug('Portaliq: a referenced schema did not resolve', ['id' => $id, 'reason' => $e->getMessage()]);
		}

		$this->refSlugs[$id] = $slug;
		return $slug;
	}//end slugOfId()

	/**
	 * What the schema mapper finds for the slug, or null when it is
	 * unavailable or the lookup failed.
	 *
	 * @param string $slug The schema slug.
	 *
	 * @return mixed
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#scoped-schema-introspection
	 */
	private function matchesFor(string $slug): mixed {
		$mapper = $this->schemaMapper();
		if ($mapper === null) {
			return null;
		}

		try {
			return $mapper->findBySlug(slug: $slug, limit: 1, offset: 0, _rbac: false, _multitenancy: false);
		} catch (Throwable $e) {
			$this->logger->warning('Portaliq: OR schema lookup failed', ['slug' => $slug, 'reason' => $e->getMessage()]);
			return null;
		}
	}//end matchesFor()

	/**
	 * The schema as an array, or null when it does not serialise to one.
	 *
	 * @param mixed $schema The schema entity.
	 *
	 * @return array<string, mixed>|null
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#scoped-schema-introspection
	 */
	private function serialised(mixed $schema): array|null {
		if (is_object($schema) === true && method_exists($schema, 'jsonSerialize') === true) {
			$data = $schema->jsonSerialize();
			if (is_array($data) === true) {
				return $data;
			}
		}

		return null;
	}//end serialised()

	/**
	 * Resolve OpenRegister's SchemaMapper, or null when unavailable.
	 *
	 * @return object|null
	 */
	private function schemaMapper(): ?object {
		return (new ContainerService(container: $this->container))->get(id: self::SCHEMA_MAPPER);
	}//end schemaMapper()
}//end class
