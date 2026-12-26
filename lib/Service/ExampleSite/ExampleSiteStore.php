<?php

/**
 * Portaliq Example Site Store
 *
 * The three things an example site install does to the portaliq register:
 * read the rows of one schema, write one row, delete one row. Kept apart from
 * the installer so the installer's rules can be tested without OpenRegister.
 *
 * @category Service
 * @package  OCA\Portaliq\Service\ExampleSite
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
 * @spec openspec/changes/example-site-zuiddrecht/specs/example-site/spec.md#requirement-the-install-must-prove-what-arrived
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\ExampleSite;

use OCA\OpenRegister\Kernel\Contracts\Value\ObjectDeletion;
use OCA\OpenRegister\Kernel\Contracts\Value\ObjectFindTarget;
use OCA\OpenRegister\Kernel\Contracts\Value\ObjectSaveOptions;
use OCA\Portaliq\Service\ObjectRowNormaliser;
use OCA\Portaliq\Service\PortalObjectWriter;
use OCA\Portaliq\Service\PortalRegisterContext;
use OCA\Portaliq\Service\RowIdOf;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Reads, writes and deletes rows of the portaliq register for an administrator.
 *
 * Every call runs without OpenRegister's access rules, like the repair step
 * that seeds the first portal: the caller is `occ`, so there is no user whose
 * rights could be asked.
 *
 * @spec openspec/changes/example-site-zuiddrecht/specs/example-site/spec.md#requirement-the-install-must-prove-what-arrived
 */
class ExampleSiteStore {
	use ObjectRowNormaliser;
	use RowIdOf;

	/**
	 * OpenRegister's ObjectService, fetched by string id: OpenRegister is an
	 * optional sibling app, so its classes are never imported.
	 */
	private const OBJECT_SERVICE = 'OCA\\OpenRegister\\Service\\ObjectService';

	/**
	 * The most rows one read returns.
	 */
	private const PAGE_SIZE = 500;

	/**
	 * The first reason OpenRegister gave for refusing a read or a write in
	 * this process, '' while nothing was refused. An install that creates
	 * nothing names it instead of only counting zeros.
	 *
	 * @var string
	 */
	private string $refusal = '';

	/**
	 * Constructor.
	 *
	 * @param ContainerInterface    $container Hands out OpenRegister's ObjectService.
	 * @param PortalRegisterContext $context   Points that service at a portaliq schema.
	 * @param PortalObjectWriter    $writer    Writes a row the way the repair step does.
	 * @param LoggerInterface       $logger    Logger.
	 *
	 * @return void
	 */
	public function __construct(
		private readonly ContainerInterface $container,
		private readonly PortalRegisterContext $context,
		private readonly PortalObjectWriter $writer,
		private readonly LoggerInterface $logger,
	) {
	}//end __construct()

	/**
	 * OpenRegister's ObjectService, or null when it is not available.
	 *
	 * Read here, not through the shared lookup trait, so the container is read in this class.
	 *
	 * @return object|null
	 *
	 * @spec exclude Shared lookup helper; the @spec of each calling method covers the behaviour it reads or writes for.
	 */
	private function objectService(): ?object {
		try {
			$service = $this->container->get(self::OBJECT_SERVICE);
		} catch (Throwable $e) {
			return null;
		}

		if (is_object($service) === false) {
			return null;
		}

		return $service;
	}//end objectService()

	/**
	 * Whether OpenRegister can be reached at all.
	 *
	 * @return bool
	 *
	 * @spec openspec/changes/example-site-zuiddrecht/specs/example-site/spec.md#requirement-an-administrator-must-be-able-to-install-an-example-site-with-one-command
	 */
	public function available(): bool {
		return $this->objectService() !== null;
	}//end available()

	/**
	 * The first refusal of this process: which call on which schema, and
	 * OpenRegister's reason. '' when every read and write went through.
	 *
	 * @return string
	 *
	 * @spec openspec/specs/example-site/spec.md#requirement-an-install-that-creates-nothing-must-say-why-req-exs-refusal-001
	 */
	public function refusal(): string {
		return $this->refusal;
	}//end refusal()

	/**
	 * Keep a refusal when it is the first one.
	 *
	 * @param string $call   What was asked: read, create or update.
	 * @param string $schema The schema slug.
	 * @param string $reason OpenRegister's reason.
	 *
	 * @return void
	 */
	private function refused(string $call, string $schema, string $reason): void {
		if ($this->refusal === '') {
			$this->refusal = $call . ' ' . $schema . ': ' . $reason;
		}
	}//end refused()

	/**
	 * The rows of one schema that match the filters, as plain arrays.
	 *
	 * @param string               $schema  The schema slug.
	 * @param array<string, mixed> $filters Property filters; empty reads every row.
	 *
	 * @return array<int, array<string, mixed>>
	 *
	 * @spec openspec/changes/example-site-zuiddrecht/specs/example-site/spec.md#requirement-the-install-must-prove-what-arrived
	 */
	public function find(string $schema, array $filters): array {
		$objectService = $this->objectService();
		if ($objectService === null) {
			return [];
		}

		$rows = $this->rowsOf(objectService: $objectService, schema: $schema, filters: $filters);

		return $this->plain(rows: $rows);
	}//end find()

	/**
	 * The schema's rows that match the filters, or none when the read failed.
	 *
	 * @param object               $objectService OpenRegister's object service.
	 * @param string               $schema        The schema slug.
	 * @param array<string, mixed> $filters       Property filters.
	 *
	 * @return array<mixed>
	 */
	private function rowsOf(object $objectService, string $schema, array $filters): array {
		try {
			$rows = $this->query(objectService: $objectService, schema: $schema, filters: $filters);
		} catch (Throwable $e) {
			$this->logger->warning('Portaliq: example site read failed', ['schema' => $schema, 'reason' => $e->getMessage()]);
			$this->refused(call: 'read', schema: $schema, reason: $e->getMessage());
			return [];
		}

		if (is_array($rows) === false) {
			return [];
		}

		return $rows;
	}//end rowsOf()

	/**
	 * Read the schema's first page of matching rows; none when the schema cannot be set.
	 *
	 * @param object               $objectService OpenRegister's object service.
	 * @param string               $schema        The schema slug.
	 * @param array<string, mixed> $filters       Property filters.
	 *
	 * @return mixed
	 */
	private function query(object $objectService, string $schema, array $filters): mixed {
		if ($this->context->apply(objectService: $objectService, schemaSlug: $schema) === false) {
			$this->refused(call: 'read', schema: $schema, reason: 'the schema is not in the portaliq register here (run "occ maintenance:repair")');
			return [];
		}

		return $objectService->findAll(
			config: ['filters' => $filters, 'limit' => self::PAGE_SIZE, 'offset' => 0],
			_rbac: false,
			_multitenancy: false
		);
	}//end query()

	/**
	 * The rows as plain arrays.
	 *
	 * @param array<mixed> $rows The rows as read.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function plain(array $rows): array {
		$plain = [];
		foreach ($rows as $row) {
			$row = $this->normalise(row: $row);
			if ($row !== null) {
				$plain[] = $row;
			}
		}

		return $plain;
	}//end plain()

	/**
	 * Write one row and return its id, or null when the write failed.
	 *
	 * @param string               $schema The schema slug.
	 * @param array<string, mixed> $data   The row.
	 *
	 * @return string|null
	 *
	 * @spec openspec/changes/example-site-zuiddrecht/specs/example-site/spec.md#requirement-an-administrator-must-be-able-to-install-an-example-site-with-one-command
	 */
	public function create(string $schema, array $data): ?string {
		$saved = $this->writer->createAnonymousObject(
			register: PortalRegisterContext::REGISTER,
			schema: $schema,
			data: $data,
			onRefusal: fn (string $reason) => $this->refused(call: 'create', schema: $schema, reason: $reason)
		);
		if ($saved === null) {
			$this->refused(call: 'create', schema: $schema, reason: 'OpenRegister saved nothing');
			return null;
		}

		$id = $this->idOf(row: $saved);
		if ($id === '') {
			$this->refused(call: 'create', schema: $schema, reason: 'OpenRegister answered without an id');
			return null;
		}

		return $id;
	}//end create()

	/**
	 * Save one existing row again, whole, under its id.
	 *
	 * The caller passes the full row (the stored one with its changes): the
	 * store replaces the object, it does not merge.
	 *
	 * @param string               $schema The schema slug.
	 * @param string               $id     The row's id.
	 * @param array<string, mixed> $row    The row as it should be stored.
	 *
	 * @return bool True when OpenRegister saved it.
	 *
	 * @spec openspec/specs/example-site/spec.md#requirement-a-reinstall-completes-the-portal-the-site-installed-req-exs-reinstall-001
	 */
	public function update(string $schema, string $id, array $row): bool {
		$objectService = $this->objectService();
		if ($objectService === null || $id === '') {
			return false;
		}

		unset($row['@self']);
		try {
			$saved = $objectService->saveObject(
				object: $row,
				options: new ObjectSaveOptions(
					target: new ObjectFindTarget(register: PortalRegisterContext::REGISTER, schema: $schema),
					uuid: $id
				),
				_rbac: false,
				_multitenancy: false
			);
		} catch (Throwable $e) {
			$this->logger->warning('Portaliq: example site update failed', ['schema' => $schema, 'reason' => $e->getMessage()]);
			$this->refused(call: 'update', schema: $schema, reason: $e->getMessage());
			return false;
		}

		return $saved !== null && $saved !== false;
	}//end update()

	/**
	 * Delete one row by its id.
	 *
	 * @param string $schema The schema slug.
	 * @param string $id     The row's id.
	 *
	 * @return bool True when OpenRegister deleted it.
	 *
	 * @spec openspec/changes/example-site-zuiddrecht/specs/example-site/spec.md#requirement-an-administrator-must-be-able-to-remove-an-example-site
	 */
	public function delete(string $schema, string $id): bool {
		$objectService = $this->objectService();
		if ($objectService === null || $id === '') {
			return false;
		}

		try {
			$deleted = $objectService->deleteObject(
				new ObjectDeletion(
					uuid: $id,
					target: new ObjectFindTarget(register: PortalRegisterContext::REGISTER, schema: $schema)
				),
				_rbac: false,
				_multitenancy: false
			);
		} catch (Throwable $e) {
			$this->logger->warning('Portaliq: example site delete failed', ['schema' => $schema, 'reason' => $e->getMessage()]);
			return false;
		}

		return $deleted !== false;
	}//end delete()
}//end class
