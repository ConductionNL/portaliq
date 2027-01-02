<?php

/**
 * Portaliq availability store
 *
 * Reads and writes the availability records (`portalAvailabilityDaily`,
 * `portalAvailabilityOutage`) in OpenRegister.
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @category Service
 * @package  OCA\Portaliq\Service\Availability
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * @version GIT: <git-id>
 *
 * @link https://conduction.nl
 *
 * @spec openspec/specs/portal-availability/spec.md#requirement-each-published-portal-is-checked-every-five-minutes-req-oar-001
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Availability;

use OCA\OpenRegister\Kernel\Contracts\Value\ObjectDeletion;
use OCA\OpenRegister\Kernel\Contracts\Value\ObjectFindTarget;
use OCA\OpenRegister\Kernel\Contracts\Value\ObjectSaveOptions;
use OCA\Portaliq\Kernel\Contracts\AvailabilityStoreInterface;
use OCA\Portaliq\Service\ObjectServiceLookup;
use OCA\Portaliq\Service\PortalRegisterContext;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * The availability records, through OpenRegister's object service with RBAC
 * off: the probe job runs without a user, and the schemas are readable by
 * administrators only.
 *
 * @spec openspec/specs/portal-availability/spec.md#requirement-each-published-portal-is-checked-every-five-minutes-req-oar-001
 */
class AvailabilityStore implements AvailabilityStoreInterface {
	use ObjectServiceLookup;

	private const OBJECT_SERVICE = 'OCA\\OpenRegister\\Service\\ObjectService';

	private const REGISTER = 'portaliq';

	/**
	 * Rows per page, and the most one read returns.
	 */
	private const PAGE = 500;

	/**
	 * Constructor.
	 *
	 * @param ContainerInterface $container For the lazy OpenRegister lookup.
	 * @param LoggerInterface $logger The logger.
	 * @param PortalRegisterContext $context Points the shared service at this app's schemas.
	 */
	public function __construct(
		private readonly ContainerInterface $container,
		private readonly LoggerInterface $logger,
		private readonly PortalRegisterContext $context,
	) {
	}//end __construct()

	/**
	 * A portal's daily records between two dates, inclusive, keyed by date.
	 *
	 * @param string $portal The portal slug.
	 * @param string $from The first date, YYYY-MM-DD.
	 * @param string $until The last date, YYYY-MM-DD.
	 *
	 * @return array<string, array<string, mixed>>
	 *
	 * @spec openspec/specs/portal-availability/spec.md#requirement-an-administrator-reads-a-twelve-month-report-req-oar-004
	 */
	public function dailyBetween(string $portal, string $from, string $until): array {
		$days = [];
		foreach ($this->findAll(schema: self::DAILY_SCHEMA, filters: ['portal' => $portal, 'date' => ['gte' => $from, 'lte' => $until]]) as $row) {
			if (($row['portal'] ?? '') === $portal && isset($row['date']) === true) {
				$days[(string)$row['date']] = $row;
			}
		}

		ksort($days);

		return $days;
	}//end dailyBetween()

	/**
	 * A portal's outages that started between two moments.
	 *
	 * @param string $portal The portal slug.
	 * @param string $from ISO 8601 start.
	 * @param string $until ISO 8601 end.
	 *
	 * @return array<int, array<string, mixed>>
	 *
	 * @spec openspec/specs/portal-availability/spec.md#requirement-an-administrator-reads-a-twelve-month-report-req-oar-004
	 */
	public function outagesBetween(string $portal, string $from, string $until): array {
		$rows = $this->findAll(schema: self::OUTAGE_SCHEMA, filters: ['portal' => $portal, 'startedAt' => ['gte' => $from, 'lte' => $until]]);
		$rows = array_values(array_filter($rows, static fn (array $row): bool => ($row['portal'] ?? '') === $portal));
		usort($rows, static fn (array $first, array $second): int => strcmp((string)($first['startedAt'] ?? ''), (string)($second['startedAt'] ?? '')));

		return $rows;
	}//end outagesBetween()

	/**
	 * The daily records of several portals between two dates, inclusive: one
	 * date-window read of the schema (every page of it) instead of one read
	 * per portal, keyed by portal and then by date. A portal without records
	 * is present with none; records of portals not asked for are dropped.
	 *
	 * @param array<int, string> $portals The portal slugs.
	 * @param string             $from    The first date, YYYY-MM-DD.
	 * @param string             $until   The last date, YYYY-MM-DD.
	 *
	 * @return array<string, array<string, array<string, mixed>>>
	 *
	 * @spec openspec/specs/dashboard-page/spec.md#requirement-the-dashboard-shows-traffic-and-availability-of-all-portals-together-req-dfp-001
	 */
	public function dailyBetweenFor(array $portals, string $from, string $until): array {
		$days = array_fill_keys(keys: $portals, value: []);
		foreach ($this->everyPage(schema: self::DAILY_SCHEMA, filters: ['date' => ['gte' => $from, 'lte' => $until]]) as $row) {
			$portal = (string)($row['portal'] ?? '');
			if (isset($days[$portal]) === true && isset($row['date']) === true) {
				$days[$portal][(string)$row['date']] = $row;
			}
		}

		foreach (array_keys($days) as $portal) {
			ksort($days[$portal]);
		}

		return $days;
	}//end dailyBetweenFor()

	/**
	 * The outages of several portals that started between two moments: one
	 * window read of the schema (every page of it) instead of one read per
	 * portal, keyed by portal, each list oldest first.
	 *
	 * @param array<int, string> $portals The portal slugs.
	 * @param string             $from    ISO 8601 start.
	 * @param string             $until   ISO 8601 end.
	 *
	 * @return array<string, array<int, array<string, mixed>>>
	 *
	 * @spec openspec/specs/dashboard-page/spec.md#requirement-the-dashboard-shows-traffic-and-availability-of-all-portals-together-req-dfp-001
	 */
	public function outagesBetweenFor(array $portals, string $from, string $until): array {
		$outages = array_fill_keys(keys: $portals, value: []);
		foreach ($this->everyPage(schema: self::OUTAGE_SCHEMA, filters: ['startedAt' => ['gte' => $from, 'lte' => $until]]) as $row) {
			$portal = (string)($row['portal'] ?? '');
			if (isset($outages[$portal]) === true) {
				$outages[$portal][] = $row;
			}
		}

		$oldestFirst = static fn (array $first, array $second): int => strcmp((string)($first['startedAt'] ?? ''), (string)($second['startedAt'] ?? ''));
		foreach (array_keys($outages) as $portal) {
			usort($outages[$portal], $oldestFirst);
		}

		return $outages;
	}//end outagesBetweenFor()

	/**
	 * Every page of a filtered read of a schema, so a window holding more
	 * than one page of records is read whole.
	 *
	 * @param string               $schema  The schema.
	 * @param array<string, mixed> $filters The filters.
	 *
	 * @return array<int, array<string, mixed>>
	 *
	 * @spec openspec/specs/dashboard-page/spec.md#requirement-the-dashboard-shows-traffic-and-availability-of-all-portals-together-req-dfp-001
	 */
	private function everyPage(string $schema, array $filters): array {
		$rows   = [];
		$offset = 0;
		do {
			$page     = $this->findAll(schema: $schema, filters: $filters, offset: $offset);
			$rows     = array_merge($rows, $page);
			$offset  += self::PAGE;
			$pageSize = count($page);
		} while ($pageSize === self::PAGE);

		return $rows;
	}//end everyPage()

	/**
	 * A portal's open outage, or null. Every page of the portal's outages is
	 * read, so an open one behind the first page is still found rather than
	 * opened a second time.
	 *
	 * @param string $portal The portal slug.
	 *
	 * @return array<string, mixed>|null
	 *
	 * @spec openspec/specs/portal-availability/spec.md#requirement-each-published-portal-is-checked-every-five-minutes-req-oar-001
	 */
	public function openOutage(string $portal): ?array {
		$offset = 0;
		do {
			$rows = $this->findAll(schema: self::OUTAGE_SCHEMA, filters: ['portal' => $portal], offset: $offset);
			foreach ($rows as $row) {
				if (($row['portal'] ?? '') === $portal && trim((string)($row['endedAt'] ?? '')) === '') {
					return $row;
				}
			}

			$offset += self::PAGE;
			$pageSize = count($rows);
		} while ($pageSize === self::PAGE);

		return null;
	}//end openOutage()

	/**
	 * Create or update one record.
	 *
	 * @param string $schema DAILY_SCHEMA or OUTAGE_SCHEMA.
	 * @param array<string, mixed> $row The record; its `uuid` (or `@self.id`) updates in place.
	 *
	 * @return bool True when saved.
	 *
	 * @spec openspec/specs/portal-availability/spec.md#requirement-each-published-portal-is-checked-every-five-minutes-req-oar-001
	 */
	public function save(string $schema, array $row): bool {
		$objectService = $this->objectService();
		if ($objectService === null) {
			return false;
		}

		$uuid = $this->uuidOf(row: $row);
		unset($row['@self'], $row['uuid'], $row['id']);

		try {
			return $this->write(objectService: $objectService, save: ['schema' => $schema, 'row' => $row, 'uuid' => $uuid]);
		} catch (Throwable $e) {
			$this->logger->error('Portaliq: availability save failed', ['schema' => $schema, 'reason' => $e->getMessage()]);

			return false;
		}
	}//end save()

	/**
	 * Save one record in the tenant context: a new one without a uuid, else
	 * the one it names.
	 *
	 * @param object                                                   $objectService OpenRegister's object service.
	 * @param array{schema: string, row: array<string, mixed>, uuid: string} $save          The schema, the record without
	 *                                                                                      its ids, and the record to
	 *                                                                                      update ('' for a new one).
	 *
	 * @return bool False when the tenant context cannot be applied.
	 */
	private function write(object $objectService, array $save): bool {
		['schema' => $schema, 'row' => $row, 'uuid' => $uuid] = $save;
		if ($this->context->apply(objectService: $objectService, schemaSlug: $schema) === false) {
			return false;
		}

		$objectService->saveObject(
			object: $row,
			options: new ObjectSaveOptions(target: new ObjectFindTarget(register: self::REGISTER, schema: $schema), uuid: $this->existing(uuid: $uuid)),
			_rbac: false,
			_multitenancy: false
		);

		return true;
	}//end write()

	/**
	 * A uuid to update in place, or null to create a new record.
	 *
	 * @param string $uuid The record's uuid, or ''.
	 *
	 * @return string|null
	 */
	private function existing(string $uuid): ?string {
		if ($uuid === '') {
			return null;
		}

		return $uuid;
	}//end existing()

	/**
	 * Delete every daily record before a date and every outage that started
	 * before it.
	 *
	 * @param string $cutoff The first date kept, YYYY-MM-DD.
	 *
	 * @return int How many records were removed.
	 *
	 * @spec openspec/specs/portal-availability/spec.md#requirement-thirteen-months-are-kept-and-no-more-req-oar-003
	 */
	public function purgeBefore(string $cutoff): int {
		$removed = 0;
		foreach ([self::DAILY_SCHEMA => 'date', self::OUTAGE_SCHEMA => 'startedAt'] as $schema => $field) {
			foreach ($this->findAll(schema: $schema, filters: [$field => ['lt' => $cutoff]]) as $row) {
				if ((string)($row[$field] ?? '') < $cutoff && $this->delete(schema: $schema, uuid: $this->uuidOf(row: $row)) === true) {
					$removed++;
				}
			}
		}

		return $removed;
	}//end purgeBefore()

	/**
	 * Delete one record.
	 *
	 * @param string $schema The schema.
	 * @param string $uuid The record's uuid.
	 *
	 * @return bool
	 */
	private function delete(string $schema, string $uuid): bool {
		$objectService = $this->objectService();
		if ($objectService === null || $uuid === '') {
			return false;
		}

		try {
			$this->context->apply(objectService: $objectService, schemaSlug: $schema);
			$objectService->deleteObject(
				new ObjectDeletion(uuid: $uuid, target: new ObjectFindTarget(register: self::REGISTER, schema: $schema)),
				_rbac: false,
				_multitenancy: false
			);

			return true;
		} catch (Throwable $e) {
			$this->logger->error('Portaliq: availability delete failed', ['schema' => $schema, 'reason' => $e->getMessage()]);

			return false;
		}
	}//end delete()

	/**
	 * A record's uuid, wherever OpenRegister put it.
	 *
	 * @param array<string, mixed> $row The record.
	 *
	 * @return string
	 */
	private function uuidOf(array $row): string {
		return (string)($row['@self']['uuid'] ?? $row['uuid'] ?? $row['@self']['id'] ?? $row['id'] ?? '');
	}//end uuidOf()

	/**
	 * One read of a schema, normalised to arrays.
	 *
	 * @param string $schema The schema.
	 * @param array<string, mixed> $filters The filters.
	 * @param int $offset Records to skip, for the next page.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function findAll(string $schema, array $filters, int $offset = 0): array {
		$objectService = $this->objectService();
		if ($objectService === null) {
			return [];
		}

		$rows = $this->read(objectService: $objectService, schema: $schema, filters: $filters, offset: $offset);

		return $this->arrays(rows: $rows);
	}//end findAll()

	/**
	 * One page of a schema as OpenRegister returns it; none when the read failed.
	 *
	 * @param object               $objectService OpenRegister's object service.
	 * @param string               $schema        The schema.
	 * @param array<string, mixed> $filters       The filters.
	 * @param int                  $offset        Records to skip, for the next page.
	 *
	 * @return mixed
	 */
	private function read(object $objectService, string $schema, array $filters, int $offset): mixed {
		try {
			if ($this->context->apply(objectService: $objectService, schemaSlug: $schema) === false) {
				return [];
			}

			$rows = $objectService->findAll(config: ['filters' => $filters, 'limit' => self::PAGE, 'offset' => $offset], _rbac: false, _multitenancy: false);
		} catch (Throwable $e) {
			$this->logger->error('Portaliq: availability read failed', ['schema' => $schema, 'reason' => $e->getMessage()]);

			return [];
		}

		return $rows;
	}//end read()

	/**
	 * The rows normalised to arrays.
	 *
	 * @param mixed $rows The rows as read.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function arrays(mixed $rows): array {
		$out = [];
		foreach ((array)$rows as $row) {
			if (is_object($row) === true && method_exists($row, 'jsonSerialize') === true) {
				$row = $row->jsonSerialize();
			}

			if (is_array($row) === true) {
				$out[] = $row;
			}
		}

		return $out;
	}//end arrays()
}//end class
