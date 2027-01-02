<?php

/**
 * Portaliq Guarded Geo Refresh
 *
 * The run body both geography jobs share: call the refresh, log a failure,
 * never let anything escape to the cron runner.
 *
 * @category BackgroundJob
 * @package  OCA\Portaliq\BackgroundJob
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
 * @spec openspec/specs/portal-traffic-visitors-and-geo/spec.md#requirement-the-geography-database-must-be-refreshed-without-an-operator-and-on-demand
 */

declare(strict_types=1);

namespace OCA\Portaliq\BackgroundJob;

use OCA\Portaliq\Kernel\Contracts\GeoRefreshServiceInterface;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Runs the geography refresh and logs a failure instead of throwing.
 */
trait GuardedGeoRefresh {

	/**
	 * Refresh the database, catching everything.
	 *
	 * @param GeoRefreshServiceInterface $refresh Does the work.
	 * @param LoggerInterface            $logger  The logger.
	 * @param string                     $label   Log prefix naming the job and what failed.
	 *
	 * @return void
	 */
	private function refreshGuarded(GeoRefreshServiceInterface $refresh, LoggerInterface $logger, string $label): void {
		try {
			$refresh->refresh();
		} catch (Throwable $failure) {
			$logger->error($label . ': ' . $failure->getMessage(), ['exception' => $failure]);
		}
	}//end refreshGuarded()
}//end trait
