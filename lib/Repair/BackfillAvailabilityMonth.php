<?php

/**
 * Portaliq repair step: give each daily availability record its month
 *
 * The report engine groups the daily availability counters by `month`, a field
 * the rollup writes from now on. A day stored before that carries only its
 * `date`, so this step stamps the YYYY-MM of the date on it. A record that has
 * its month already, and one without a readable date, stay as they are, so the
 * step is safe to run on every upgrade.
 *
 * @category Repair
 * @package  OCA\Portaliq\Repair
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
 * @spec openspec/changes/availability-engine-template/tasks.md#1.2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Repair;

use OCA\OpenRegister\Kernel\Contracts\Value\ObjectFindTarget;
use OCA\OpenRegister\Kernel\Contracts\Value\ObjectSaveOptions;
use OCA\Portaliq\Kernel\Contracts\PortalRegisterContextInterface;
use OCA\Portaliq\Service\ObjectServiceLookup;
use OCP\Migration\IOutput;
use OCP\Migration\IRepairStep;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Stamps `month` on daily availability records that have none.
 *
 * @spec openspec/changes/availability-engine-template/tasks.md#1.2
 */
class BackfillAvailabilityMonth implements IRepairStep {
	use PagedSchemaRead;
	use ObjectServiceLookup;

	/**
	 * The daily availability schema.
	 */
	private const SCHEMA = 'portalAvailabilityDaily';

	/**
	 * The register it lives in.
	 */
	private const REGISTER = 'portaliq';

	/**
	 * The OpenRegister object service, resolved lazily.
	 */
	private const OBJECT_SERVICE = 'OCA\\OpenRegister\\Service\\ObjectService';

	/**
	 * Rows read per page.
	 */
	private const PAGE = 100;

	/**
	 * A hard cap on pages, so a store that ignores the offset cannot loop forever.
	 */
	private const MAX_PAGES = 10000;

	/**
	 * Logged when the schema has no rows to read.
	 */
	private const EMPTY_PAGE_LOG = 'Portaliq: no daily availability records to stamp';

	/**
	 * Constructor.
	 *
	 * @param ContainerInterface              $container DI container.
	 * @param PortalRegisterContextInterface  $context   Register context.
	 * @param LoggerInterface                 $logger    Logger.
	 *
	 * @return void
	 */
	public function __construct(
		private readonly ContainerInterface $container,
		private readonly PortalRegisterContextInterface $context,
		private readonly LoggerInterface $logger,
	) {
	}//end __construct()

	/**
	 * The step's name.
	 *
	 * @return string
	 */
	public function getName(): string {
		return 'Give daily availability records their month';
	}//end getName()

	/**
	 * Stamp every record that has a date and no month.
	 *
	 * @param IOutput $output The repair output.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/availability-engine-template/tasks.md#1.2
	 */
	public function run(IOutput $output): void {
		$objectService = $this->objectService();
		if ($objectService === null) {
			return;
		}

		$stamped = $this->stampAll(objectService: $objectService);
		$output->info('BackfillAvailabilityMonth: stamped ' . $stamped . ' daily availability records.');
	}//end run()

	/**
	 * Stamp every page of rows.
	 *
	 * @param object $objectService The object service.
	 *
	 * @return int How many were stamped.
	 */
	private function stampAll(object $objectService): int {
		$stamped = 0;
		$offset  = 0;
		$pages   = 0;
		do {
			$pages++;
			$page     = $this->page(objectService: $objectService, offset: $offset);
			$offset  += $page['read'];
			$stamped += $this->stampRows(objectService: $objectService, rows: $page['rows']);
		} while ($page['read'] === self::PAGE && $pages < self::MAX_PAGES);

		return $stamped;
	}//end stampAll()

	/**
	 * Stamp one page of rows.
	 *
	 * @param object                          $objectService The object service.
	 * @param list<array<string, mixed>>      $rows          The rows.
	 *
	 * @return int How many were stamped.
	 */
	private function stampRows(object $objectService, array $rows): int {
		$stamped = 0;
		foreach ($rows as $row) {
			if ($this->stamp(objectService: $objectService, row: $row) === true) {
				$stamped++;
			}
		}

		return $stamped;
	}//end stampRows()

	/**
	 * The uuid of a stored row.
	 *
	 * @param array<string, mixed> $row The stored row.
	 *
	 * @return string The uuid, empty when the row has none.
	 */
	private function uuidOf(array $row): string {
		$self = $row['@self'] ?? null;
		if (is_array($self) === false) {
			$self = [];
		}

		return (string)($self['uuid'] ?? $self['id'] ?? $row['id'] ?? '');
	}//end uuidOf()

	/**
	 * The month a row should carry, or null when it has one or has no readable date.
	 *
	 * @param array<string, mixed> $row The stored row.
	 *
	 * @return string|null YYYY-MM, or null to leave the row alone.
	 */
	private function missingMonth(array $row): ?string {
		$date = $row['date'] ?? null;
		if (empty($row['month']) === false || is_string($date) === false) {
			return null;
		}

		if (preg_match('/^\d{4}-\d{2}-\d{2}/', $date) !== 1) {
			return null;
		}

		return substr($date, 0, 7);
	}//end missingMonth()

	/**
	 * Stamp one row when it has a date and no month.
	 *
	 * @param object               $objectService The object service.
	 * @param array<string, mixed> $row           The stored row.
	 *
	 * @return bool True when the row was saved.
	 */
	private function stamp(object $objectService, array $row): bool {
		$uuid  = $this->uuidOf(row: $row);
		$month = $this->missingMonth(row: $row);
		if ($uuid === '' || $month === null) {
			return false;
		}

		unset($row['@self']);
		$row['month'] = $month;
		return $this->save(objectService: $objectService, row: $row, uuid: $uuid);
	}//end stamp()

	/**
	 * Save one stamped row, logging instead of failing the upgrade.
	 *
	 * @param object               $objectService The object service.
	 * @param array<string, mixed> $row           The row with its month.
	 * @param string               $uuid          The row's uuid.
	 *
	 * @return bool True when the row was saved.
	 */
	private function save(object $objectService, array $row, string $uuid): bool {
		try {
			$target  = new ObjectFindTarget(register: self::REGISTER, schema: self::SCHEMA);
			$options = new ObjectSaveOptions(target: $target, uuid: $uuid);
			$objectService->saveObject(object: $row, options: $options, _rbac: false, _multitenancy: false);
		} catch (Throwable $e) {
			$this->logger->warning('Portaliq: a daily availability record could not be given its month', ['uuid' => $uuid, 'reason' => $e->getMessage()]);
			return false;
		}

		return true;
	}//end save()
}//end class
