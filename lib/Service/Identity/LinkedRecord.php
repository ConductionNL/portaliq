<?php

/**
 * Portaliq LinkedRecord
 *
 * The register object an account is linked to (the `objectRegister`,
 * `objectSchema` and `objectId` claims a clerk wrote when they created the
 * account for that object). My details shows it when the account carries no
 * registration identifier (details-from-linked-record). Nothing here knows
 * which register or schema the object lives in.
 *
 * @category Service
 * @package  OCA\Portaliq\Service\Identity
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
 * @spec openspec/changes/details-from-linked-record/specs/registered-details/spec.md
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Identity;

use DateTimeInterface;
use OCA\Portaliq\Service\ContainerService;
use Psr\Container\ContainerInterface;
use Throwable;

/**
 * Reads the object an account is linked to.
 *
 * @spec openspec/changes/details-from-linked-record/specs/registered-details/spec.md
 */
class LinkedRecord {
	/**
	 * OpenRegister's object service.
	 */
	private const OBJECT_SERVICE = 'OCA\\OpenRegister\\Service\\ObjectService';

	/**
	 * OpenRegister's find options.
	 */
	private const FIND_OPTIONS = 'OCA\\OpenRegister\\Kernel\\Contracts\\Value\\ObjectFindOptions';

	/**
	 * Constructor.
	 *
	 * @param ContainerInterface $container Resolves OpenRegister's object service when installed.
	 */
	public function __construct(
		private readonly ContainerInterface $container,
	) {
	}//end __construct()

	/**
	 * The register, schema and object id an account is linked to: from the
	 * first claim namespace that names all three, or null.
	 *
	 * @param array<string, mixed> $account The portal account.
	 *
	 * @return array{register: string, schema: string, id: string}|null
	 *
	 * @spec openspec/changes/details-from-linked-record/specs/registered-details/spec.md
	 */
	public function linkOf(array $account): ?array {
		$claims = ($account['claims'] ?? null);
		if (is_array($claims) === false) {
			return null;
		}

		foreach ($claims as $appClaims) {
			if (is_array($appClaims) === false) {
				continue;
			}

			$link = [
				'register' => trim((string)($appClaims['objectRegister'] ?? '')),
				'schema'   => trim((string)($appClaims['objectSchema'] ?? '')),
				'id'       => trim((string)($appClaims['objectId'] ?? '')),
			];
			if ($link['register'] !== '' && $link['schema'] !== '' && $link['id'] !== '') {
				return $link;
			}
		}

		return null;
	}//end linkOf()

	/**
	 * The linked object's data with `_updated` (ISO 8601) when OpenRegister
	 * says when it last changed, or null when the object cannot be read.
	 *
	 * @param array{register: string, schema: string, id: string} $link The link.
	 *
	 * @return array<string, mixed>|null
	 *
	 * @spec openspec/changes/details-from-linked-record/specs/registered-details/spec.md
	 */
	public function read(array $link): ?array {
		$objects = (new ContainerService(container: $this->container))->get(id: self::OBJECT_SERVICE);
		if ($objects === null || class_exists(self::FIND_OPTIONS) === false || method_exists($objects, 'find') === false) {
			return null;
		}

		try {
			$optionsClass = self::FIND_OPTIONS;
			$entity       = $objects->find(
				id: $link['id'],
				options: new $optionsClass(register: $link['register'], schema: $link['schema'], render: false),
				_rbac: false,
				_multitenancy: false
			);
		} catch (Throwable $failure) {
			return null;
		}

		return self::dataOf(entity: $entity);
	}//end read()

	/**
	 * An entity's data and when it changed.
	 *
	 * @param mixed $entity The entity find() answered.
	 *
	 * @return array<string, mixed>|null
	 */
	public static function dataOf(mixed $entity): ?array {
		if (is_object($entity) === false || method_exists($entity, 'getObject') === false) {
			return null;
		}

		$data = $entity->getObject();
		if (is_array($data) === false) {
			return null;
		}

		$self = [];
		if (is_array($data['@self'] ?? null) === true) {
			$self = $data['@self'];
		}

		unset($data['@self']);
		$updated = self::momentOf(entity: $entity, method: 'getUpdated', self: $self, key: 'updated');
		if ($updated === null) {
			$updated = self::momentOf(entity: $entity, method: 'getCreated', self: $self, key: 'created');
		}

		if ($updated !== null) {
			$data['_updated'] = $updated;
		}

		return $data;
	}//end dataOf()

	/**
	 * When the entity changed, as ISO 8601: the entity's own moment (a date
	 * or a text), else the moment its `@self` metadata names, else null. A
	 * row of a magic table may carry its moment only in the metadata.
	 *
	 * @param object               $entity The entity.
	 * @param string               $method The getter, getUpdated or getCreated.
	 * @param array<string, mixed> $self   The object's `@self` metadata.
	 * @param string               $key    The metadata key, updated or created.
	 *
	 * @return string|null
	 */
	private static function momentOf(object $entity, string $method, array $self, string $key): ?string {
		return self::formattedMoment(value: self::rawMoment(entity: $entity, method: $method, self: $self, key: $key));
	}//end momentOf()

	/**
	 * The moment as the entity holds it, else as its metadata holds it.
	 *
	 * @param object               $entity The entity.
	 * @param string               $method The entity's getter for the moment.
	 * @param array<string, mixed> $self   The object's `@self` metadata.
	 * @param string               $key    The metadata key, updated or created.
	 *
	 * @return mixed
	 */
	private static function rawMoment(object $entity, string $method, array $self, string $key): mixed {
		$value = null;
		if (method_exists($entity, $method) === true) {
			$value = $entity->$method();
		}

		if ($value === null || $value === '') {
			$value = ($self[$key] ?? null);
		}

		return $value;
	}//end rawMoment()

	/**
	 * A moment as an ATOM date string, or null when it is none.
	 *
	 * @param mixed $value A date object or a date string.
	 *
	 * @return string|null
	 */
	private static function formattedMoment(mixed $value): ?string {
		if ($value instanceof DateTimeInterface) {
			return $value->format(DateTimeInterface::ATOM);
		}

		if (is_string($value) === true && trim($value) !== '' && strtotime($value) !== false) {
			return trim($value);
		}

		return null;
	}//end formattedMoment()
}//end class
