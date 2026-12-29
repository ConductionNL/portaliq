<?php

/**
 * Source of the availability report document
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @category Kernel
 * @package  OCA\Portaliq\Kernel\Contracts
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * @version GIT: <git-id>
 *
 * @link https://conduction.nl
 *
 * @spec openspec/specs/portal-availability/spec.md#requirement-an-administrator-reads-a-twelve-month-report-req-oar-004
 */

declare(strict_types=1);

namespace OCA\Portaliq\Kernel\Contracts;

/**
 * Renders the `availability` report template for one portal and period and
 * gives back the engine's JSON document, decoded.
 */
interface AvailabilityDocumentSourceInterface {
	/**
	 * The engine's document for the portal between two days.
	 *
	 * @param string $portal The portal slug.
	 * @param string $from The first day, Y-m-d.
	 * @param string $until The last day, Y-m-d.
	 *
	 * @return array<string, mixed> The decoded JSON document with its sections.
	 *
	 * @spec openspec/specs/portal-availability/spec.md#requirement-an-administrator-reads-a-twelve-month-report-req-oar-004
	 */
	public function document(string $portal, string $from, string $until): array;
}//end interface
