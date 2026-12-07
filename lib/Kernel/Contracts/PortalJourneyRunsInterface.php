<?php

/**
 * Contract of PortalJourneyRuns
 *
 * The public surface of PortalJourneyRuns that other components call, so they
 * depend on this contract instead of the implementation.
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
 * Contract of PortalJourneyRuns.
 *
 * Every method answers `{status, body}`: the status and body the portal
 * answers the browser with.
 *
 * @category Kernel
 * @package  OCA\Portaliq\Kernel\Contracts
 * @author   Conduction b.v. <info@conduction.nl>
 * @license  EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 * @link     https://github.com/ConductionNL/portaliq
 *
 * @spec exclude Structural contract, no functional requirement.
 */
interface PortalJourneyRunsInterface {

	/**
	 * The published journey the resident may run, as CnJourney renders it.
	 *
	 * @param string $journeyId  The journey object's uuid.
	 * @param string $subjectRef The signed-in subject.
	 *
	 * @return array{status: int, body: array<string, mixed>}
	 *
	 * @spec openspec/changes/leges-step-in-the-portal-journey/specs/portal-intake-payment/spec.md#requirement-a-portal-page-runs-a-published-journey-through-a-portal-session-proxy-req-ips-009
	 */
	public function journey(string $journeyId, string $subjectRef): array;

	/**
	 * Answer a step as the signed-in subject; a writing step commits its writes.
	 *
	 * @param string               $journeyId      The journey object's uuid.
	 * @param string               $subjectRef     The signed-in subject.
	 * @param string               $stepId         The step answered.
	 * @param array<string, mixed> $answers        The answers in scope, by field name.
	 * @param string|null          $draftId        The run's draft the step leaves, or null.
	 * @param string|null          $idempotencyKey The commit's idempotency key, or null.
	 *
	 * @return array{status: int, body: array<string, mixed>}
	 *
	 * @spec openspec/changes/leges-step-in-the-portal-journey/specs/portal-intake-payment/spec.md#requirement-a-portal-page-runs-a-published-journey-through-a-portal-session-proxy-req-ips-009
	 */
	public function answer(string $journeyId, string $subjectRef, string $stepId, array $answers, ?string $draftId, ?string $idempotencyKey): array;

	/**
	 * Save the run part-way as the signed-in subject's draft.
	 *
	 * @param string               $journeyId  The journey object's uuid.
	 * @param string               $subjectRef The signed-in subject.
	 * @param string               $stepId     The step reached.
	 * @param array<string, mixed> $answers    The answers in scope, by field name.
	 * @param string|null          $draftId    The run's draft saved into, or null.
	 *
	 * @return array{status: int, body: array<string, mixed>}
	 *
	 * @spec openspec/changes/leges-step-in-the-portal-journey/specs/portal-intake-payment/spec.md#requirement-a-portal-page-runs-a-published-journey-through-a-portal-session-proxy-req-ips-009
	 */
	public function save(string $journeyId, string $subjectRef, string $stepId, array $answers, ?string $draftId): array;

	/**
	 * Read back one of the signed-in subject's own saved runs.
	 *
	 * @param string      $journeyId  The journey object's uuid.
	 * @param string      $subjectRef The signed-in subject.
	 * @param string|null $runId      The run, or null for the subject's newest.
	 *
	 * @return array{status: int, body: array<string, mixed>}
	 *
	 * @spec openspec/changes/leges-step-in-the-portal-journey/specs/portal-intake-payment/spec.md#requirement-a-portal-page-runs-a-published-journey-through-a-portal-session-proxy-req-ips-009
	 */
	public function resume(string $journeyId, string $subjectRef, ?string $runId): array;
}//end interface
