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

use OCA\Portaliq\Kernel\Contracts\PortalRegisterContextInterface;
use OCA\Portaliq\Service\ObjectServiceLookup;
use OCP\Migration\IOutput;
use OCP\Migration\IRepairStep;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;

/**
 * Stamps `month` on daily availability records that have none.
 *
 * @spec openspec/changes/availability-engine-template/tasks.md#1.2
 */
class BackfillAvailabilityMonth implements IRepairStep {
	use SchemaRowAccess;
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
	 * The object service, resolved lazily.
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
	 * Logged when the schema cannot be read.
	 */
	private const ROWS_UNREADABLE_LOG = 'Portaliq: no daily availability records to stamp';

	/**
	 * Logged when a record cannot be written.
	 */
	private const WRITE_FAILED_LOG = 'Portaliq: a daily availability record could not be given its month';

	/**
	 * Constructor.
	 *
	 * @param ContainerInterface             $container DI container.
	 * @param PortalRegisterContextInterface $context   Register context.
	 * @param LoggerInterface                $logger    Logger.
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

		$stamped = 0;
		foreach ($this->rows(objectService: $objectService, schema: self::SCHEMA) as $row) {
			$month = $this->missingMonth(row: $row);
			if ($month !== null && $this->writeFields(objectService: $objectService, schema: self::SCHEMA, row: $row, fields: ['month' => $month]) === true) {
				$stamped++;
			}
		}

		$output->info('BackfillAvailabilityMonth: stamped ' . $stamped . ' daily availability records.');
	}//end run()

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

		if (preg_match('/^\\d{4}-\\d{2}-\\d{2}/', $date) !== 1) {
			return null;
		}

		return substr($date, 0, 7);
	}//end missingMonth()
}//end class
