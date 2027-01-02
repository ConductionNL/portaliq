<?php

/**
 * Portaliq Task Completion Ledger
 *
 * What a confirmed portal task answer leaves behind: the audit fact, the
 * WMEBV receipt and proof log, and the announcement of a client's write.
 *
 * @category Controller
 * @package  OCA\Portaliq\Controller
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
 * @spec openspec/specs/supplier-portal/spec.md#proof-of-receipt-log-satisfying-the-wmebv-burden-of-proof
 */

declare(strict_types=1);

namespace OCA\Portaliq\Controller;

use OCA\Portaliq\Event\PortalClientWriteEvent;
use OCA\Portaliq\Kernel\AppIdentity;
use OCA\Portaliq\Kernel\Contracts\AuditTrailServiceInterface;
use OCA\Portaliq\Kernel\Contracts\CitizenWriteRecorderInterface;
use OCA\Portaliq\Kernel\Contracts\SubmissionReceiptServiceInterface;
use OCP\AppFramework\Http;

/**
 * Audits, acknowledges and announces a confirmed task completion.
 *
 * @spec openspec/specs/supplier-portal/spec.md#proof-of-receipt-log-satisfying-the-wmebv-burden-of-proof
 */
class TaskCompletionLedger {

	/**
	 * The audit verb recorded for a confirmed task completion.
	 */
	public const VERB_COMPLETE = 'complete';

	/**
	 * The proof-log `actionId` a task completion is logged under (WMEBV). A
	 * task has no declared manifest action to name, so a fixed id names the
	 * deed — in the `noun.verb` dialect of the notification rule keys.
	 */
	public const ACTION_COMPLETE = 'task.complete';

	/**
	 * The audit target's stand-in register. A portal task is openregister's
	 * own row, not an object in a register, so the owning app names the
	 * namespace — the same convention a forwarded action uses (its appId
	 * rides in the register slot).
	 */
	private const TASK_REGISTER = 'openregister';

	/**
	 * The audit target's stand-in schema for a portal task.
	 */
	private const TASK_SCHEMA = 'portalTask';

	/**
	 * Constructor.
	 *
	 * @param AuditTrailServiceInterface       $auditor        Records the `complete` audit fact (fail-safe, never throws).
	 * @param SubmissionReceiptServiceInterface $receiptService Acknowledges the completion and logs the proof.
	 * @param CitizenWriteRecorderInterface    $recorder       Announces a client's write.
	 */
	public function __construct(
		private readonly AuditTrailServiceInterface $auditor,
		private readonly SubmissionReceiptServiceInterface $receiptService,
		private readonly CitizenWriteRecorderInterface $recorder,
	) {
	}//end __construct()

	/**
	 * Raise the citizen write event for a task the CLIENT audience answered.
	 * A partner or supplier answering a task of their own is not a citizen
	 * write, so it raises nothing here; `partner-tasks-in-the-portal` owns that
	 * audience's path.
	 *
	 * @param TaskCompletionRun                                   $run    The answer, with its answers relayed.
	 * @param array{status: int, body: array<string, mixed>}|null $answer The seam's answer.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/citizen-writes-on-their-own-case/spec.md
	 */
	public function announce(TaskCompletionRun $run, ?array $answer): void {
		if ($answer === null
			|| $answer['status'] >= Http::STATUS_BAD_REQUEST
			|| (string)($run->subject['audience'] ?? '') !== 'client'
		) {
			return;
		}

		$task = $answer['body'];
		$this->recorder->announce(
			subject: $run->subject,
			fact: [
				'register' => (string)($task['objectRegister'] ?? ''),
				'schema' => (string)($task['objectSchema'] ?? ''),
				'caseId' => (string)($task['objectId'] ?? $run->uuid),
				'act' => PortalClientWriteEvent::ACT_TASK_ANSWER,
				'fields' => array_map(strval(...), array_keys($run->answers)),
				'action' => ['id' => 'portal-task', 'minTrust' => ''],
				'occurredAt' => $this->recorder->now(),
			]
		);
	}//end announce()

	/**
	 * Audit and acknowledge a CONFIRMED completion — the
	 * ContributionController::create() pattern: one proof record in
	 * OpenRegister's audit trail (verb `complete`, target the task; a fact,
	 * never payload) and the WMEBV ontvangstbevestiging + proof log through
	 * SubmissionReceiptService. Fired only after the seam answered 2xx, so
	 * the audited/acknowledged deed has already happened.
	 *
	 * @param TaskCompletionRun    $run  The confirmed answer.
	 * @param array<string, mixed> $task The seam's completed task row.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/supplier-portal/spec.md#append-only-portal-audit-trail-on-every-mutation-download-and-session-event
	 * @spec openspec/specs/supplier-portal/spec.md#automatic-ontvangstbevestiging-on-a-successful-create-action
	 * @spec openspec/specs/supplier-portal/spec.md#proof-of-receipt-log-satisfying-the-wmebv-burden-of-proof
	 * @spec openspec/specs/supplier-portal/spec.md#requirement-a-proof-log-record-names-the-submitted-action-as-the-resident-read-it
	 */
	public function record(TaskCompletionRun $run, array $task): void {
		$run->taskUuid = (string)($task['uuid'] ?? $run->uuid);
		if ($run->taskUuid === '') {
			$run->taskUuid = $run->uuid;
		}

		$this->auditor->record(
			verb: self::VERB_COMPLETE,
			fact: [
				'subjectRef' => (string)($run->subject['subjectRef'] ?? ''),
				'organisation' => (string)($run->subject['organisation'] ?? ''),
				'register' => self::TASK_REGISTER,
				'schema' => self::TASK_SCHEMA,
				'id' => $run->taskUuid,
				'jti' => (string)($run->subject['jti'] ?? ''),
			],
		);

		$this->receiptCompletion(run: $run, task: $task);
	}//end record()

	/**
	 * The WMEBV ontvangstbevestiging and proof log of a confirmed completion,
	 * named by the task's title.
	 *
	 * @param TaskCompletionRun    $run  The confirmed answer, with its completed uuid.
	 * @param array<string, mixed> $task The seam's completed task row.
	 *
	 * @return void
	 */
	private function receiptCompletion(TaskCompletionRun $run, array $task): void {
		$this->receiptService->record(
			subjectRef: (string)($run->subject['subjectRef'] ?? ''),
			organisation: (string)($run->subject['organisation'] ?? ''),
			appId: AppIdentity::APP_ID,
			actionId: self::ACTION_COMPLETE,
			whitelistedData: $this->completionCopy(run: $run, task: $task),
			audience: (string)($run->subject['audience'] ?? ''),
			actionTitle: ($task['displayTitle'] ?? $task['title'] ?? '')
		);
	}//end receiptCompletion()

	/**
	 * The WMEBV copy of the completion for the receipt and proof log.
	 *
	 * @param TaskCompletionRun    $run  The confirmed answer, with its completed uuid.
	 * @param array<string, mixed> $task The seam's completed task row.
	 *
	 * @return array<string, mixed>
	 */
	private function completionCopy(TaskCompletionRun $run, array $task): array {
		return $this->receiptService->taskCompletionCopy(
			taskUuid: $run->taskUuid,
			task: $task,
			answers: $run->answers,
			comment: $run->comment,
			outcome: $run->outcome,
			files: $run->files
		);
	}//end completionCopy()
}//end class
