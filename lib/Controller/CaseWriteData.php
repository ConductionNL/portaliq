<?php

/**
 * Portaliq Case Write Data
 *
 * What a citizen write puts on the case and announces: the data of an
 * amendment or a withdrawal, the record of the change beside the answers, and
 * the events. Split out of the case controller (phpmd class size).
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
 * @spec openspec/specs/citizen-writes-on-their-own-case/spec.md
 */

declare(strict_types=1);

namespace OCA\Portaliq\Controller;

use OCA\Portaliq\Kernel\Contracts\CitizenWriteConfigNormaliserInterface;
use OCA\Portaliq\Kernel\Contracts\CitizenWriteRecorderInterface;

/**
 * Builds the data and the events of one citizen write.
 *
 * @spec openspec/specs/citizen-writes-on-their-own-case/spec.md
 */
final class CaseWriteData {

	/**
	 * The field names a citizen write declaration may configure, with the
	 * name used when it does not.
	 *
	 * @var array<string, string>
	 */
	private const WRITE_CONFIG_DEFAULTS = [
		'statusField' => 'status',
		'recordField' => 'portalWrites',
	];

	/**
	 * Constructor.
	 *
	 * @param CitizenWriteRecorderInterface $recorder Records and announces the write.
	 */
	public function __construct(
		private readonly CitizenWriteRecorderInterface $recorder,
	) {
	}//end __construct()

	/**
	 * What a withdrawal writes: the declared status, the moment and the
	 * reason, then the record of the change beside the answers.
	 *
	 * @param CaseWriteRun   $write      The withdrawal being written.
	 * @param CaseWithdrawal $withdrawal Its status and reason.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/specs/citizen-writes-on-their-own-case/spec.md
	 */
	public function withdrawalData(CaseWriteRun $write, CaseWithdrawal $withdrawal): array {
		$statusField = $this->configField(write: $write, key: 'statusField');
		// The status is the case app's, whatever the body says: the request's
		// own `status` is never read here, so there is nothing to tamper with.
		$data = [
			$statusField => $withdrawal->status,
			'withdrawnAt' => $write->occurredAt,
			'withdrawalReason' => $withdrawal->reason,
		];
		$data[$this->configField(write: $write, key: 'recordField')] = $this->record(
			write: $write,
			changes: $this->withdrawalChanges(write: $write, withdrawal: $withdrawal)
		);

		return $data;
	}//end withdrawalData()

	/**
	 * What a withdrawal changes: the status, from the case's own to the
	 * declared one, and the reason.
	 *
	 * @param CaseWriteRun   $write      The withdrawal being written.
	 * @param CaseWithdrawal $withdrawal Its status and reason.
	 *
	 * @return array<string, array{from: mixed, to: mixed}>
	 */
	private function withdrawalChanges(CaseWriteRun $write, CaseWithdrawal $withdrawal): array {
		$statusField = $this->configField(write: $write, key: 'statusField');
		return [
			$statusField => ['from' => ($write->context['case'][$statusField] ?? null), 'to' => $withdrawal->status],
			'reason' => ['from' => null, 'to' => $withdrawal->reason],
		];
	}//end withdrawalChanges()

	/**
	 * A field name the citizen write declaration configures, or its default.
	 *
	 * @param CaseWriteRun $write The write.
	 * @param string       $key   `statusField` or `recordField`.
	 *
	 * @return string
	 */
	private function configField(CaseWriteRun $write, string $key): string {
		$config = (array)($write->context['action'][CitizenWriteConfigNormaliserInterface::KEY] ?? []);
		return (string)($config[$key] ?? self::WRITE_CONFIG_DEFAULTS[$key]);
	}//end configField()

	/**
	 * The case's write history with the record of this write appended,
	 * naming the citizen and both answers.
	 *
	 * @param CaseWriteRun                                      $write   The write.
	 * @param array<string, array{from: mixed, to: mixed}> $changes What changed.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function record(CaseWriteRun $write, array $changes): array {
		$recordField = $this->configField(write: $write, key: 'recordField');
		return $this->recorder->append(
			existing: ($write->context['case'][$recordField] ?? null),
			record: $this->recorder->buildRecord(
				act: $write->act,
				subject: $write->context['subject'],
				action: $write->context['action'],
				changes: $changes,
				occurredAt: $write->occurredAt
			)
		);
	}//end record()

	/**
	 * Raise the citizen write event naming the fields or file written.
	 *
	 * @param CaseWriteRun      $write  The write.
	 * @param array<int, string> $fields The fields or file written.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/citizen-writes-on-their-own-case/spec.md
	 */
	public function announceWrite(CaseWriteRun $write, array $fields): void {
		$this->recorder->announce(
			subject: $write->context['subject'],
			fact: [
				'register' => $write->register,
				'schema' => $write->schema,
				'caseId' => $write->id,
				'act' => $write->act,
				'fields' => $fields,
				'action' => $write->context['action'],
				'occurredAt' => $write->occurredAt,
			]
		);
	}//end announceWrite()

	/**
	 * Raise the withdrawal's own event.
	 *
	 * @param CaseWriteRun   $write      The withdrawal written.
	 * @param CaseWithdrawal $withdrawal Its status and reason.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/citizen-writes-on-their-own-case/spec.md
	 */
	public function announceWithdrawal(CaseWriteRun $write, CaseWithdrawal $withdrawal): void {
		$this->recorder->announceWithdrawal(
			subject: $write->context['subject'],
			fact: [
				'register' => $write->register,
				'schema' => $write->schema,
				'caseId' => $write->id,
				'status' => $withdrawal->status,
				'reason' => $withdrawal->reason,
				'action' => $write->context['action'],
				'occurredAt' => $write->occurredAt,
			]
		);
	}//end announceWithdrawal()

	/**
	 * What an amendment writes: the accepted fields, then the record carrying
	 * both answers of each.
	 *
	 * @param CaseWriteRun         $write     The amendment being written.
	 * @param array<string, mixed> $submitted The accepted fields.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/specs/citizen-writes-on-their-own-case/spec.md
	 */
	public function amendmentData(CaseWriteRun $write, array $submitted): array {
		$changes = [];
		foreach ($submitted as $field => $value) {
			$changes[$field] = ['from' => ($write->context['case'][$field] ?? null), 'to' => $value];
		}

		$data = $submitted;
		$data[$this->configField(write: $write, key: 'recordField')] = $this->record(write: $write, changes: $changes);

		return $data;
	}//end amendmentData()
}//end class
