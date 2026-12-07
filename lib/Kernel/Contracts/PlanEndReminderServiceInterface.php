<?php

/**
 * Contract of PlanEndReminderService
 *
 * The public surface of PlanEndReminderService that other components call, so they depend
 * on this contract instead of the implementation.
 *
 * @category  Kernel
 * @package   OCA\Portaliq\Kernel\Contracts
 * @author    Conduction b.v. <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 * @version   GIT: <git_id>
 * @link      https://github.com/ConductionNL/portaliq
 *
 * @spec exclude Structural contract, no functional requirement.
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Kernel\Contracts;

/**
 * Contract of PlanEndReminderService.
 *
 * @category Kernel
 * @package  OCA\Portaliq\Kernel\Contracts
 * @author   Conduction b.v. <info@conduction.nl>
 * @license  EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 * @link     https://github.com/ConductionNL/portaliq
 *
 * @spec exclude Structural contract, no functional requirement.
 */
interface PlanEndReminderServiceInterface {

	/**
	 * Send every plan reminder due today.
	 *
	 * @param string|null $today Today, `Y-m-d`; defaults to the clock in Amsterdam.
	 *
	 * @return int How many plans were reminded.
	 *
	 * @spec openspec/changes/archive/2026-11-30-shared-plans-with-a-caseworker/tasks.md#t05
	 */
	public function remindDue(?string $today = null): int;
}//end interface
