<?php

/**
 * Portaliq Traffic Event Store.
 *
 * SPDX-License-Identifier: EUPL-1.2
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 *
 * @category  Service
 * @package   OCA\Portaliq
 * @author    Conduction <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 * @link      https://portaliq.conduction.nl
 *
 * @spec openspec/changes/archive/2026-11-04-portal-traffic-analytics/specs/portal-traffic-analytics/spec.md#requirement-raw-events-must-be-retained-for-a-finite-configured-period
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Traffic;

use OCA\OpenRegister\Kernel\Contracts\Value\BulkBatchDefaults;
use OCA\OpenRegister\Kernel\Contracts\Value\BulkSaveOptions;
use OCA\OpenRegister\Kernel\Contracts\Value\ObjectDeletion;
use OCA\OpenRegister\Kernel\Contracts\Value\ObjectFindTarget;
use OCA\OpenRegister\Kernel\Contracts\Value\ObjectSaveOptions;
use OCA\Portaliq\Kernel\Contracts\TrafficEventStoreInterface;
use OCA\Portaliq\Service\ObjectServiceLookup;
use OCA\Portaliq\Service\PortalRegisterContext;
use OCA\Portaliq\Service\RowAsArray;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Every read and write of the two traffic schemas, in one place.
 *
 * TWO WRITE PATHS, ONE OF WHICH IS THE POINT. Raw events go through
 * OpenRegister's `appendObjectsRaw()`, which skips the audit trail, RBAC,
 * validation, events and the search index. A traffic collector that ran the
 * full object pipeline would write an audit row for every page view, which
 * is both a cost and a second copy of the data under a different retention.
 * When the running OpenRegister predates that entry point, `saveObjects()`
 * with everything switched off is the fallback, and it is logged ONCE so an
 * operator can see which path they are on. Nothing is silently dropped.
 *
 * The daily rollup takes the ORDINARY path on purpose: it is a record
 * someone may subscribe to, export or wire a flow to, and it is rewritten
 * ninety-six times a day at most, so the pipeline's cost is irrelevant.
 *
 * OpenRegister is reached by duck typing through the container, the same
 * way every other reader in this app does it, so a missing OpenRegister
 * degrades to "nothing stored, nothing read" rather than a fatal.
 *
 * @spec openspec/changes/archive/2026-11-04-portal-traffic-analytics/specs/portal-traffic-analytics/spec.md#requirement-raw-events-must-be-retained-for-a-finite-configured-period
 *
 * @SuppressWarnings(PHPMD.ExcessiveClassComplexity) -- every read and
 * write of the two traffic schemas lives here on purpose (the class
 * comment says why); the segment reads and the delete that
 * portal-traffic-reporting added put it one over the threshold, and a
 * second store would be a second place for the raw-versus-ordinary
 * write decision.
 * @SuppressWarnings(PHPMD.TooManyPublicMethods) -- the bounded read the
 * path explorer needs (portal-traffic-path-explorer) is the eleventh
 * entry point, and it pages through the same helper as the other reads.
 */
class TrafficEventStore implements TrafficEventStoreInterface {
	use ObjectServiceLookup;
	use ExpiredRowPurge;
	use RowAsArray;

	/**
	 * OpenRegister's ObjectService FQCN, resolved lazily from the container.
	 */
	private const OBJECT_SERVICE = 'OCA\\OpenRegister\\Service\\ObjectService';

	/**
	 * The register both schemas live in.
	 */
	public const REGISTER = 'portaliq';

	/**
	 * The raw event schema.
	 */
	public const EVENT_SCHEMA = 'portalTrafficEvent';

	/**
	 * The daily rollup schema.
	 */
	public const DAILY_SCHEMA = 'portalTrafficDaily';

	/**
	 * Rows per page when reading raw events.
	 */
	private const PAGE = 1000;

	/**
	 * The most rows one read will page through. A day of a very busy portal
	 * is tens of thousands; a hundred thousand is a bound, not a target.
	 */
	private const MAX_ROWS = 100000;

	/**
	 * Whether the "which write path" line has been logged this process.
	 *
	 * @var bool
	 */
	private bool $pathLogged = false;

	/**
	 * Constructor.
	 *
	 * @param ContainerInterface    $container For the lazy OpenRegister lookup.
	 * @param LoggerInterface       $logger    The logger.
	 * @param PortalRegisterContext $context   Points the shared ObjectService at this app's schemas.
	 *
	 * @return void
	 */
	public function __construct(
		private readonly ContainerInterface $container,
		private readonly LoggerInterface $logger,
		private readonly PortalRegisterContext $context,
	) {
	}

	/**
	 * Append accepted events, raw.
	 *
	 * @param array<int, array<string, mixed>> $records The normalised events.
	 *
	 * @return int How many were written.
	 *
	 * @spec openspec/changes/archive/2026-11-04-portal-traffic-analytics/specs/portal-traffic-analytics/spec.md#requirement-a-page-view-must-be-reported-by-the-client-never-inferred-from-a-server-side-read
	 */
	public function append(array $records): int {
		if ($records === []) {
			return 0;
		}

		$objectService = $this->objectService();
		if ($objectService === null) {
			return 0;
		}

		try {
			return $this->writeRecords(objectService: $objectService, records: $records);
		} catch (Throwable $e) {
			$this->logger->error('Portaliq: traffic append failed', ['reason' => $e->getMessage()]);

			return 0;
		}
	}

	/**
	 * Write the events through the raw append when the platform has it, else through saveObjects.
	 *
	 * @param object                           $objectService OpenRegister's ObjectService.
	 * @param array<int, array<string, mixed>> $records       The normalised events.
	 *
	 * @return int How many were written.
	 *
	 * @spec openspec/changes/archive/2026-11-04-portal-traffic-analytics/specs/portal-traffic-analytics/spec.md#requirement-a-page-view-must-be-reported-by-the-client-never-inferred-from-a-server-side-read
	 */
	private function writeRecords(object $objectService, array $records): int {
		if (method_exists($objectService, 'appendObjectsRaw') === true) {
			$this->logPath(path: 'appendObjectsRaw');

			return (int)$objectService->appendObjectsRaw($records, self::REGISTER, self::EVENT_SCHEMA);
		}

		$this->logPath(path: 'saveObjects');
		if ($this->context->apply(objectService: $objectService, schemaSlug: self::EVENT_SCHEMA) === false) {
			return 0;
		}

		return $this->saveRecords(objectService: $objectService, records: $records);
	}

	/**
	 * Save the events through saveObjects with every side path off.
	 *
	 * @param object                           $objectService OpenRegister's ObjectService.
	 * @param array<int, array<string, mixed>> $records       The normalised events.
	 *
	 * @return int How many were written.
	 *
	 * @spec openspec/changes/archive/2026-11-04-portal-traffic-analytics/specs/portal-traffic-analytics/spec.md#requirement-a-page-view-must-be-reported-by-the-client-never-inferred-from-a-server-side-read
	 */
	private function saveRecords(object $objectService, array $records): int {
		$saved = $objectService->saveObjects(
			objects: $records,
			options: new BulkSaveOptions(
				defaults: new BulkBatchDefaults(register: self::REGISTER, schema: self::EVENT_SCHEMA),
				validation: false,
				events: false,
				audit: false
			),
			_rbac: false,
			_multitenancy: false
		);

		if (is_array($saved) === true) {
			return count($saved);
		}

		return count($records);
	}

	/**
	 * Delete raw events past their `expires`.
	 *
	 * @return int How many were removed, or 0 when the platform cannot say.
	 *
	 * @spec openspec/changes/archive/2026-11-04-portal-traffic-analytics/specs/portal-traffic-analytics/spec.md#requirement-raw-events-must-be-retained-for-a-finite-configured-period
	 */
	public function purgeExpired(): int {
		return $this->purgeExpiredOf(schema: self::EVENT_SCHEMA, failure: 'Portaliq: traffic purge failed');
	}

	/**
	 * Delete expired raw events one by one through the ordinary path. Slow,
	 * but retention is a promise and "the platform is old" is not a reason
	 * to break it.
	 *
	 * @param object $objectService OpenRegister's ObjectService.
	 *
	 * @return int How many were removed.
	 *
	 * @spec openspec/changes/archive/2026-11-04-portal-traffic-analytics/specs/portal-traffic-analytics/spec.md#requirement-raw-events-must-be-retained-for-a-finite-configured-period
	 */
	protected function deleteExpired(object $objectService): int {
		$now = gmdate('Y-m-d\TH:i:s\Z');
		$rows = $this->findAll(schema: self::EVENT_SCHEMA, filters: ['expires' => ['lt' => $now]], limit: self::PAGE);
		$removed = 0;
		foreach ($rows as $row) {
			$uuid = (string)($row['@self']['uuid'] ?? $row['uuid'] ?? $row['@self']['id'] ?? $row['id'] ?? '');
			if ($uuid === '') {
				continue;
			}

			$objectService->deleteObject(
				new ObjectDeletion(
					uuid: $uuid,
					target: new ObjectFindTarget(register: self::REGISTER, schema: self::EVENT_SCHEMA)
				),
				_rbac: false,
				_multitenancy: false
			);
			$removed++;
		}

		return $removed;
	}

	/**
	 * A portal's raw events in a window, oldest first.
	 *
	 * @param string $portal The portal slug.
	 * @param string $from   Inclusive lower bound, ISO 8601.
	 * @param string $to     Exclusive upper bound, ISO 8601.
	 *
	 * @return array<int, array<string, mixed>> The events.
	 *
	 * @spec openspec/changes/archive/2026-11-04-portal-traffic-analytics/specs/portal-traffic-analytics/spec.md#requirement-daily-rollups-must-be-readable-through-the-ordinary-object-api
	 */
	public function eventsBetween(string $portal, string $from, string $to): array {
		return $this->findAll(
			schema: self::EVENT_SCHEMA,
			filters: ['portal' => $portal, 'occurredAt' => ['gte' => $from, 'lt' => $to]],
			limit: self::MAX_ROWS,
			order: ['occurredAt' => 'ASC']
		);
	}

	/**
	 * A portal's raw events in a window, oldest first, read no further than
	 * a limit, and saying when the limit stopped the read
	 * (portal-traffic-path-explorer).
	 *
	 * `eventsBetween()` stops at MAX_ROWS without a word, which is right
	 * for a job that recomputes one day but wrong for a reader who must be
	 * told the picture is partial. One more row than the limit is asked
	 * for, so "exactly the limit" and "more than the limit" differ.
	 *
	 * The rows are LEAN: OpenRegister's `@self` block and every empty field
	 * are dropped as each page arrives. Measured on 2026-09-23, a full row
	 * held about 8.5 KB in PHP; the path explorer holds a day of them at a
	 * time and reads none of that metadata.
	 *
	 * @param string $portal The portal slug.
	 * @param string $from   Inclusive lower bound, ISO 8601.
	 * @param string $to     Exclusive upper bound, ISO 8601.
	 * @param int    $limit  The most events wanted.
	 *
	 * @return array{events: array<int, array<string, mixed>>, truncated: bool} The events, and whether more existed.
	 *
	 * @spec openspec/specs/portal-traffic-path-explorer/spec.md#requirement-the-explorer-must-say-when-it-shows-less-than-the-chosen-period
	 */
	public function eventsForPaths(string $portal, string $from, string $to, int $limit): array {
		if ($limit <= 0) {
			return ['events' => [], 'truncated' => true];
		}

		$rows = $this->findAll(
			schema: self::EVENT_SCHEMA,
			filters: ['portal' => $portal, 'occurredAt' => ['gte' => $from, 'lt' => $to]],
			limit: $limit + 1,
			order: ['occurredAt' => 'ASC'],
			shape: $this->lean(...)
		);

		if (count($rows) > $limit) {
			return ['events' => array_slice($rows, 0, $limit), 'truncated' => true];
		}

		return ['events' => $rows, 'truncated' => false];
	}

	/**
	 * Every raw event received since a moment, across portals.
	 *
	 * Used to find which portal-days the aggregation must recompute.
	 *
	 * @param string $since Inclusive lower bound on `receivedAt`, ISO 8601.
	 *
	 * @return array<int, array<string, mixed>> The events.
	 *
	 * @spec openspec/changes/archive/2026-11-04-portal-traffic-analytics/specs/portal-traffic-analytics/spec.md#requirement-daily-rollups-must-be-readable-through-the-ordinary-object-api
	 */
	public function receivedSince(string $since): array {
		return $this->findAll(
			schema: self::EVENT_SCHEMA,
			filters: ['receivedAt' => ['gte' => $since]],
			limit: self::MAX_ROWS
		);
	}

	/**
	 * The existing "all sessions" rollup for a portal-day, or null.
	 *
	 * @param string $portal The portal slug.
	 * @param string $date   The UTC day, YYYY-MM-DD.
	 *
	 * @return array<string, mixed>|null The rollup object.
	 *
	 * @spec openspec/changes/archive/2026-11-04-portal-traffic-analytics/specs/portal-traffic-analytics/spec.md#requirement-daily-rollups-must-be-readable-through-the-ordinary-object-api
	 */
	public function findDaily(string $portal, string $date): ?array {
		foreach ($this->findDailyRows(portal: $portal, date: $date) as $row) {
			if (trim((string)($row['segment'] ?? '')) === '') {
				return $row;
			}
		}

		return null;
	}

	/**
	 * Every rollup of a portal-day: the "all sessions" one and one per
	 * segment (portal-traffic-reporting).
	 *
	 * Read by portal and date only, and told apart by `segment` here: a
	 * record written before segments existed has no such property, and a
	 * filter on an absent property is not a filter the object API promises
	 * to answer the same way on every version.
	 *
	 * @param string $portal The portal slug.
	 * @param string $date   The UTC day, YYYY-MM-DD.
	 *
	 * @return array<int, array<string, mixed>> The rollups.
	 *
	 * @spec openspec/specs/portal-traffic-reporting/spec.md#requirement-a-segment-must-be-a-saved-filter-over-sessions
	 */
	public function findDailyRows(string $portal, string $date): array {
		return $this->findAll(schema: self::DAILY_SCHEMA, filters: ['portal' => $portal, 'date' => $date], limit: self::PAGE);
	}

	/**
	 * A portal's rollups over a span of days, for one segment, oldest first.
	 *
	 * @param string $portal  The portal slug.
	 * @param string $from    The first day, inclusive.
	 * @param string $to      The last day, inclusive.
	 * @param string $segment The segment id, '' for all sessions.
	 *
	 * @return array<int, array<string, mixed>> The rollups.
	 *
	 * @spec openspec/specs/portal-traffic-reporting/spec.md#requirement-the-daily-records-must-be-exportable
	 */
	public function dailyBetween(string $portal, string $from, string $to, string $segment = ''): array {
		$rows = $this->findAll(
			schema: self::DAILY_SCHEMA,
			filters: ['portal' => $portal, 'date' => ['gte' => $from, 'lte' => $to]],
			limit: self::MAX_ROWS,
			order: ['date' => 'ASC']
		);

		return array_values(array_filter(
			$rows,
			static fn (array $row): bool => trim((string)($row['segment'] ?? '')) === $segment
		));
	}

	/**
	 * Remove one rollup: a segment's record after the segment was deleted.
	 *
	 * @param string $uuid The rollup's uuid.
	 *
	 * @return bool True when removed.
	 *
	 * @spec openspec/specs/portal-traffic-reporting/spec.md#requirement-a-segment-must-be-a-saved-filter-over-sessions
	 */
	public function deleteDaily(string $uuid): bool {
		if ($uuid === '') {
			return false;
		}

		return $this->inDailySchema(
			act: static function (object $objectService) use ($uuid): void {
				$objectService->deleteObject(
					new ObjectDeletion(
						uuid: $uuid,
						target: new ObjectFindTarget(register: self::REGISTER, schema: self::DAILY_SCHEMA)
					),
					_rbac: false,
					_multitenancy: false
				);
			},
			failedLog: 'Portaliq: traffic rollup delete failed',
			logContext: ['uuid' => $uuid]
		);
	}

	/**
	 * Create or replace a rollup.
	 *
	 * With a uuid the save is an UPDATE of that object, which is what makes
	 * recomputing a day idempotent: the numbers are replaced, never added.
	 *
	 * @param array<string, mixed> $rollup The rollup fields.
	 * @param string|null          $uuid   The existing object's uuid, or null to create.
	 *
	 * @return bool True when saved.
	 *
	 * @spec openspec/changes/archive/2026-11-04-portal-traffic-analytics/specs/portal-traffic-analytics/spec.md#requirement-daily-rollups-must-be-readable-through-the-ordinary-object-api
	 */
	public function saveDaily(array $rollup, ?string $uuid): bool {
		return $this->inDailySchema(
			act: static function (object $objectService) use ($rollup, $uuid): void {
				$objectService->saveObject(
					object: $rollup,
					options: new ObjectSaveOptions(
						target: new ObjectFindTarget(register: self::REGISTER, schema: self::DAILY_SCHEMA),
						uuid: $uuid
					),
					_rbac: false,
					_multitenancy: false
				);
			},
			failedLog: 'Portaliq: traffic rollup save failed',
			logContext: ['portal' => $rollup['portal'] ?? '']
		);
	}

	/**
	 * Run a write on the daily rollup schema: true when it ran, false when OpenRegister or the schema is not there or the write failed.
	 *
	 * @param callable(object): void $act        The write, given OpenRegister's object service.
	 * @param string                 $failedLog  The line logged when the write throws.
	 * @param array<string, mixed>   $logContext What the log line says besides the reason.
	 *
	 * @return bool True when the write ran.
	 */
	private function inDailySchema(callable $act, string $failedLog, array $logContext): bool {
		$objectService = $this->objectService();
		if ($objectService === null) {
			return false;
		}

		try {
			if ($this->context->apply(objectService: $objectService, schemaSlug: self::DAILY_SCHEMA) === false) {
				return false;
			}

			$act($objectService);

			return true;
		} catch (Throwable $e) {
			$this->logger->error($failedLog, $logContext + ['reason' => $e->getMessage()]);

			return false;
		}
	}

	/**
	 * A paged read of one schema, normalised to arrays.
	 *
	 * @param string               $schema  The schema slug.
	 * @param array<string, mixed> $filters The filters.
	 * @param int                  $limit   The most rows wanted.
	 * @param array<string, string> $order  Sort, field => ASC|DESC.
	 * @param ?\Closure             $shape  Reshapes each row as it arrives, or null to keep it.
	 *
	 * @return array<int, array<string, mixed>> The rows.
	 */
	private function findAll(string $schema, array $filters, int $limit, array $order = [], ?\Closure $shape = null): array {
		$objectService = $this->objectService();
		if ($objectService === null) {
			return [];
		}

		try {
			if ($this->context->apply(objectService: $objectService, schemaSlug: $schema) === false) {
				return [];
			}

			return $this->pages(
				objectService: $objectService,
				read: ['schema' => $schema, 'filters' => $filters, 'limit' => $limit, 'order' => $order, 'shape' => $shape]
			);
		} catch (Throwable $e) {
			$this->logger->error('Portaliq: traffic read failed', ['schema' => $schema, 'reason' => $e->getMessage()]);

			return [];
		}
	}

	/**
	 * Page through a query until it runs dry or the limit is reached.
	 *
	 * @param object $objectService OpenRegister's object service.
	 * @param array{schema: string, filters: array<string, mixed>, limit: int, order: array<string, string>, shape?: ?\Closure} $read The
	 *        schema slug, the filters, the most rows wanted, the sort (field => ASC|DESC) and, optionally, a closure that
	 *        reshapes each row as it arrives.
	 *
	 * @return array<int, array<string, mixed>> The rows, as arrays.
	 */
	private function pages(object $objectService, array $read): array {
		['schema' => $schema, 'filters' => $filters, 'limit' => $limit, 'order' => $order] = $read;
		$shape = ($read['shape'] ?? null);
		$out   = [];
		for ($offset = 0; $offset < $limit; $offset += self::PAGE) {
			$config = $this->pageConfig(filters: $filters, limit: $limit, offset: $offset, order: $order);
			$rows   = $this->page(objectService: $objectService, schema: $schema, config: $config);
			if ($rows === []) {
				break;
			}

			array_push($out, ...$this->shapedRows(rows: $rows, shape: $shape));

			if (count($rows) < self::PAGE) {
				break;
			}
		}

		return $out;
	}

	/**
	 * The findAll config of the page at an offset.
	 *
	 * @param array<string, mixed>  $filters The filters.
	 * @param int                   $limit   The most rows wanted.
	 * @param int                   $offset  The page's offset.
	 * @param array<string, string> $order   Sort, field => ASC|DESC.
	 *
	 * @return array<string, mixed> The config.
	 */
	private function pageConfig(array $filters, int $limit, int $offset, array $order): array {
		$config = ['filters' => $filters, 'limit' => min(self::PAGE, $limit - $offset), 'offset' => $offset];
		if ($order !== []) {
			$config['sort'] = $order;
		}

		return $config;
	}

	/**
	 * Read one page, or [] when the read returned no list.
	 *
	 * @param object               $objectService OpenRegister's object service.
	 * @param string               $schema        The schema slug.
	 * @param array<string, mixed> $config        The page's findAll config.
	 *
	 * @return array<int, mixed> The page's raw rows.
	 */
	private function page(object $objectService, string $schema, array $config): array {
		// The shared service's schema ref is re-applied before EVERY
		// page: a nested read elsewhere in the process may have moved
		// it, and a page read against the wrong schema is an empty
		// page, not an error.
		$this->context->apply(objectService: $objectService, schemaSlug: $schema);
		$rows = $objectService->findAll(config: $config, _rbac: false, _multitenancy: false);
		if (is_array($rows) === false) {
			return [];
		}

		return $rows;
	}

	/**
	 * The page's rows as arrays, each reshaped when a shape is given.
	 *
	 * @param array<int, mixed> $rows  The page's raw rows.
	 * @param \Closure|null     $shape Reshapes each row, or null to keep it.
	 *
	 * @return array<int, array<string, mixed>> The rows, as arrays.
	 */
	private function shapedRows(array $rows, \Closure|null $shape): array {
		$out = [];
		foreach ($rows as $row) {
			$shaped = $this->asArray(row: $row);
			if ($shape !== null) {
				$shaped = $shape($shaped);
			}

			$out[] = $shaped;
		}

		return $out;
	}

	/**
	 * A row without `@self` and without its empty fields.
	 *
	 * @param array<string, mixed> $row The row.
	 *
	 * @return array<string, mixed> The lean row.
	 */
	private function lean(array $row): array {
		unset($row['@self']);

		return array_filter($row, static fn (mixed $value): bool => $value !== null && $value !== '' && $value !== []);
	}

	/**
	 * Say once per process which write path is in use.
	 *
	 * @param string $path The method name.
	 *
	 * @return void
	 */
	private function logPath(string $path): void {
		if ($this->pathLogged === true) {
			return;
		}

		$this->pathLogged = true;
		if ($path === 'appendObjectsRaw') {
			$this->logger->info('Portaliq: traffic events are written through ObjectService::appendObjectsRaw');

			return;
		}

		$this->logger->warning(
			'Portaliq: this OpenRegister has no appendObjectsRaw; traffic events take saveObjects '
			. 'with audit, validation and events off. Upgrade OpenRegister for the raw path.'
		);
	}
}
