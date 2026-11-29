<?php

/**
 * Portaliq Cannot Act As App
 *
 * Thrown when portaliq cannot write as its own app for a portal's
 * organisation: OpenRegister has no app principal for organisation writes,
 * or the organisation does not resolve. Nothing was written.
 *
 * @category Service
 * @package  OCA\Portaliq\Service\Tenancy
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
 * @spec openspec/changes/submit-onto-a-closed-destination/specs/portal-intake-form/spec.md#requirement-a-closed-destination-is-written-as-portaliq-for-the-portals-organisation-req-pcd-001
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Tenancy;

use RuntimeException;

/**
 * Portaliq could not act as its app for an organisation; nothing was written.
 *
 * @spec openspec/changes/submit-onto-a-closed-destination/specs/portal-intake-form/spec.md#requirement-a-closed-destination-is-written-as-portaliq-for-the-portals-organisation-req-pcd-001
 */
final class CannotActAsApp extends RuntimeException {
}//end class
