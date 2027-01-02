<?php

/**
 * Portaliq Publication Report Outcome
 *
 * The outcomes of submitting and closing a publication error report.
 *
 * @category Service
 * @package  OCA\Portaliq\Service\Publication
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
 * @spec openspec/changes/archive/2026-11-29-publication-error-reports-and-withheld-notices/tasks.md#2-error-reports
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Publication;

/**
 * The outcome codes a report submission or close answers with.
 *
 * @spec openspec/changes/archive/2026-11-29-publication-error-reports-and-withheld-notices/tasks.md#2-error-reports
 */
final class PublicationReportOutcome {
	public const OK        = 'ok';
	public const OFF       = 'off';
	public const UNKNOWN   = 'unknown';
	public const INVALID   = 'invalid';
	public const TOO_LONG  = 'too_long';
	public const TOO_MANY  = 'too_many';
	public const NOT_OWNER = 'not_owner';
	public const FAILED    = 'failed';
}//end class
