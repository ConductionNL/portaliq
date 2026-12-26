<?php

/**
 * Portaliq Party Tree Source
 *
 * Reads an organisation's group from OpenRegister's generic tree read
 * (`ObjectTreeService`, openregister change object-tree-read): the party
 * object is found by its identity (a KvK number), and the objects below it
 * come back with their level, name and identity.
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
 * @spec openspec/specs/portal-visibility-and-the-party-tree/spec.md
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Identity;

use OCA\Portaliq\Service\ContainerService;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * The one place portaliq calls OpenRegister's tree read.
 *
 * @spec openspec/specs/portal-visibility-and-the-party-tree/spec.md
 */
class PartyTreeSource {
	/**
	 * OpenRegister's object service.
	 */
	private const OBJECT_SERVICE = 'OCA\\OpenRegister\\Service\\ObjectService';

	/**
	 * OpenRegister's tree read.
	 */
	private const TREE_SERVICE = 'OCA\\OpenRegister\\Service\\Relation\\ObjectTreeService';

	/**
	 * OpenRegister's tree request: `tree()` takes one of these.
	 */
	public const TREE_QUERY = 'OCA\\OpenRegister\\Service\\Relation\\ObjectTreeQuery';

	/**
	 * OpenRegister's find options: `find()` takes the register and schema in one of these.
	 */
	public const FIND_OPTIONS = 'OCA\\OpenRegister\\Kernel\\Contracts\\Value\\ObjectFindOptions';

	/**
	 * Constructor.
	 *
	 * @param ContainerInterface $container Resolves OpenRegister's services.
	 * @param LoggerInterface    $logger    The logger.
	 */
	public function __construct(
		private readonly ContainerInterface $container,
		private readonly LoggerInterface $logger,
	) {
	}//end __construct()

	/**
	 * The tree below the party with this identity, or null when there is none to read.
	 *
	 * Null means: no party object carries the identity, or this OpenRegister
	 * has no tree read. Both leave the mandate reaching the party alone.
	 *
	 * RBAC is off, as on every portaliq read: a portal subject is not a
	 * Nextcloud user, and the caller has already established that the subject
	 * holds a mandate for the root.
	 *
	 * @param string $register      The register holding the parties.
	 * @param string $schema        The party schema.
	 * @param string $identityField The property carrying the identity.
	 * @param string $identity      The identity of the root.
	 * @param int    $maxDepth      How deep to read.
	 *
	 * @return array<string, mixed>|null OpenRegister's tree answer.
	 *
	 * @spec openspec/specs/portal-visibility-and-the-party-tree/spec.md
	 */
	public function below(string $register, string $schema, string $identityField, string $identity, int $maxDepth): ?array {
		$objects = $this->service(id: self::OBJECT_SERVICE);
		$trees = $this->service(id: self::TREE_SERVICE);
		if ($objects === null || $trees === null || $identity === '' || $this->canAskForATree() === false) {
			return null;
		}

		try {
			$read = ['scope' => [$register, $schema], 'root' => [$identityField, $identity], 'maxDepth' => $maxDepth];
			return $this->descendants(services: ['objects' => $objects, 'trees' => $trees], read: $read);
		} catch (Throwable $e) {
			$this->logger->warning('Portaliq: the party tree could not be read', ['schema' => $schema, 'reason' => $e->getMessage()]);
			return ['nodes' => [], 'truncated' => true, 'truncatedBy' => 'unreadable'];
		}
	}//end below()

	/**
	 * Find the root by its identity and read the organisations below it.
	 *
	 * @param array{objects: object, trees: object} $services OpenRegister's object service and tree service.
	 * @param array{scope: array{0: string, 1: string}, root: array{0: string, 1: string}, maxDepth: int} $read What to read and how deep.
	 *
	 * @return array<mixed>|null OpenRegister's tree answer, or null when the root is not exactly one object or the answer is no array.
	 */
	private function descendants(array $services, array $read): ?array {
		['objects' => $objects, 'trees' => $trees] = $services;
		$rootEntity = $this->findRoot(objects: $objects, lookup: ['scope' => $read['scope'], 'root' => $read['root']]);
		if ($rootEntity === null) {
			return null;
		}

		$queryClass = self::TREE_QUERY;
		$query      = new $queryClass(root: $rootEntity, direction: 'descendants', depth: $read['maxDepth'], fields: [$read['root'][0]]);

		$answer = $trees->tree(query: $query, _rbac: false);
		if (is_array($answer) === false) {
			return null;
		}

		return $answer;
	}//end descendants()

	/**
	 * Look the root up by its identity.
	 *
	 * @param object $objects OpenRegister's object service.
	 * @param array{scope: array{0: string, 1: string}, root: array{0: string, 1: string}} $lookup The register and schema, the identity field and value.
	 *
	 * @return object|null The root entity, or null when the lookup is not exactly one object.
	 */
	private function findRoot(object $objects, array $lookup): ?object {
		[$register, $schema] = $lookup['scope'];
		$root = $lookup['root'];
		$objects->setRegister(register: $register);
		$objects->setSchema(schema: $schema);
		$rows = $objects->findAll(
			config: ['filters' => [$root[0] => $root[1]], 'limit' => 2, 'offset' => 0],
			_rbac: false,
			_multitenancy: false
		);

		return $this->rootOf(objects: $objects, rows: (array)$rows, register: $register, schema: $schema);
	}//end findRoot()

	/**
	 * The one object a lookup found, as the entity the tree read takes.
	 *
	 * Two objects carrying one identity is a data error, and walking either
	 * would be a guess, so it answers null.
	 *
	 * @param object             $objects  OpenRegister's object service.
	 * @param array<int, mixed>  $rows     The lookup's rows.
	 * @param string             $register The register.
	 * @param string             $schema   The schema.
	 *
	 * @return object|null The entity.
	 */
	private function rootOf(object $objects, array $rows, string $register, string $schema): ?object {
		if (count($rows) !== 1) {
			return null;
		}

		$row = reset($rows);
		if (is_object($row) === true && method_exists($row, 'getUuid') === true) {
			return $row;
		}

		$uuid = $this->uuidOf(row: $row);
		if ($uuid === '') {
			return null;
		}

		$optionsClass = self::FIND_OPTIONS;
		$entity       = $objects->find(
			id: $uuid,
			options: new $optionsClass(register: $register, schema: $schema, render: false),
			_rbac: false,
			_multitenancy: false
		);
		if (is_object($entity) === false) {
			return null;
		}

		return $entity;
	}//end rootOf()

	/**
	 * The uuid an array row carries, or ''.
	 *
	 * @param mixed $row The lookup's row.
	 *
	 * @return string
	 */
	private function uuidOf(mixed $row): string {
		if (is_array($row) === false) {
			return '';
		}

		return (string)($row['@self']['id'] ?? ($row['id'] ?? ($row['uuid'] ?? '')));
	}//end uuidOf()

	/**
	 * An OpenRegister service, or null when it is not there.
	 *
	 * @param string $id The service class.
	 *
	 * @return object|null The service.
	 */
	private function service(string $id): ?object {
		return (new ContainerService(container: $this->container))->get(id: $id);
	}//end service()

	/**
	 * Whether this OpenRegister has the request objects its tree read and find take.
	 *
	 * @return bool True when both classes exist.
	 */
	private function canAskForATree(): bool {
		return class_exists(self::TREE_QUERY) === true && class_exists(self::FIND_OPTIONS) === true;
	}//end canAskForATree()
}//end class
