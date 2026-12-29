<?php

/**
 * Builds an availability report whose engine is a stand-in over stored days.
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Service\Availability
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * @link https://conduction.nl
 *
 * @spec exclude Test support, no requirement of its own.
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Availability;

use OCA\Portaliq\Service\Availability\AvailabilityReport;
use OCA\Portaliq\Service\Availability\AvailabilityStore;
use OCA\Portaliq\Service\Availability\EngineAvailabilityDocument;
use OCA\Portaliq\Service\Availability\EngineAvailabilityMonths;
use Psr\Container\ContainerInterface;

/**
 * An {@see AvailabilityReport} whose engine document is built from the days a
 * store mock returns: one grouped section per counter, summed per month, only
 * for months with a stored day, which is what the engine's json writer gives.
 *
 * @spec exclude Test support, no requirement of its own.
 */
final class AvailabilityReportFixture {
	/**
	 * The report over a store mock.
	 *
	 * @param AvailabilityStore $store The store whose daily rows the stand-in engine renders.
	 *
	 * @return AvailabilityReport The report.
	 */
	public static function over(AvailabilityStore $store): AvailabilityReport {
		$document = new class ($store) extends EngineAvailabilityDocument {
			/**
			 * Constructor.
			 *
			 * @param AvailabilityStore $store The store.
			 */
			public function __construct(private readonly AvailabilityStore $store) {
				parent::__construct(container: new class () implements ContainerInterface {
					/** {@inheritDoc} */
					public function get(string $id): mixed {
						return null;
					}

					/** {@inheritDoc} */
					public function has(string $id): bool {
						return false;
					}
				});
			}

			/** {@inheritDoc} */
			public function document(string $portal, array $days): array {
				$perMonth = [];
				foreach ($this->store->dailyBetween($portal, $days['from'], $days['until']) as $date => $day) {
					foreach (EngineAvailabilityMonths::COUNTERS as $counter) {
						$month = substr((string)$date, 0, 7);
						$perMonth[$counter][$month] = (($perMonth[$counter][$month] ?? 0) + (int)($day[$counter] ?? 0));
					}
				}

				$sections = [];
				foreach ($perMonth as $counter => $months) {
					$groups = [];
					foreach ($months as $month => $value) {
						$groups[] = ['key' => $month, 'value' => $value];
					}

					$sections[] = ['key' => $counter, 'type' => 'grouped', 'groups' => $groups];
				}

				return ['version' => 1, 'sections' => $sections];
			}
		};

		return new AvailabilityReport(store: $store, document: $document, monthRows: new EngineAvailabilityMonths());
	}//end over()
}//end class
