<?php

/**
 * Contract of TrafficPathService
 *
 * The public surface of TrafficPathService that other components call, so they depend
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
 * Contract of TrafficPathService.
 *
 * @category Kernel
 * @package  OCA\Portaliq\Kernel\Contracts
 * @author   Conduction b.v. <info@conduction.nl>
 * @license  EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 * @link     https://github.com/ConductionNL/portaliq
 *
 * @spec exclude Structural contract, no functional requirement.
 */
interface TrafficPathServiceInterface {

	/**
	 * The explorer for a portal, a period and a segment.
	 *
	 * @param string $portal  The portal slug.
	 * @param array<string, mixed> $request The request, each value validated by the controller:
	 *                                      from and to (first and last day, YYYY-MM-DD), segment
	 *                                      (id, '' for all visits), mode (`start` or `end`), anchor
	 *                                      (the page, '' for a visit's start or end), steps (int,
	 *                                      after step 0) and trail (the chosen page per step).
	 *
	 * @return array<string, mixed> The explorer and what it covers, or `['error' => reason]`.
	 *
	 * @spec openspec/specs/portal-traffic-path-explorer/spec.md#requirement-the-explorer-must-say-when-it-shows-less-than-the-chosen-period
	 * @spec openspec/specs/portal-traffic-path-explorer/spec.md#requirement-the-explorer-must-follow-the-pages-portal-period-and-segment
	 */
	public function explore(string $portal, array $request): array;
}//end interface
