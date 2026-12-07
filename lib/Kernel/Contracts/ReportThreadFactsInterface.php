<?php

/**
 * Contract of ReportThreadFacts
 *
 * The public surface of ReportThreadFacts that other components call, so they depend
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
 * Contract of ReportThreadFacts.
 *
 * @category Kernel
 * @package  OCA\Portaliq\Kernel\Contracts
 * @author   Conduction b.v. <info@conduction.nl>
 * @license  EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 * @link     https://github.com/ConductionNL/portaliq
 *
 * @spec exclude Structural contract, no functional requirement.
 */
interface ReportThreadFactsInterface {

	/**
	 * What the app that took the report shows its reporter on the thread.
	 *
	 * @param array<string, mixed> $report The report, with its `id` and `caseType`.
	 *
	 * @return array<int, array{key: string, label: string, value: string, kind: string}>
	 *
	 * @spec openspec/specs/report-without-an-account/spec.md#requirement-the-conversation-runs-against-the-code-both-ways-req-rwa-003
	 */
	public function forReport(array $report): array;
}//end interface
