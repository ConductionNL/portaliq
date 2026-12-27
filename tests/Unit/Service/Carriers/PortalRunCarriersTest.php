<?php

/**
 * The value carriers of the portal reports, notices, address and path lookups, and rollups.
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Carriers;

use DateTimeImmutable;
use OCA\Portaliq\Controller\PathQuery;
use OCA\Portaliq\Service\DayRollup;
use OCA\Portaliq\Service\Identity\ReferenceLinkRequest;
use OCA\Portaliq\Service\Intake\AddressQuery;
use OCA\Portaliq\Service\NoticeQuery;
use OCA\Portaliq\Service\NotificationTrigger;
use OCA\Portaliq\Service\Reports\ReportSubmission;
use OCA\Portaliq\Service\Reports\RevealDecision;
use OCA\Portaliq\Service\Reports\RevealOutcome;
use OCP\IUser;
use PHPUnit\Framework\TestCase;

/**
 * Each carrier hands back what it was built with, and its optional parts default to empty.
 *
 * @covers \OCA\Portaliq\Controller\PathQuery
 * @covers \OCA\Portaliq\Service\DayRollup
 * @covers \OCA\Portaliq\Service\Identity\ReferenceLinkRequest
 * @covers \OCA\Portaliq\Service\Intake\AddressQuery
 * @covers \OCA\Portaliq\Service\NoticeQuery
 * @covers \OCA\Portaliq\Service\NotificationTrigger
 * @covers \OCA\Portaliq\Service\Reports\ReportSubmission
 * @covers \OCA\Portaliq\Service\Reports\RevealDecision
 * @covers \OCA\Portaliq\Service\Reports\RevealOutcome
 */
class PortalRunCarriersTest extends TestCase {
	/**
	 * A report submission starts without a contact or case type location.
	 *
	 * @return void
	 */
	public function testReportSubmissionDefaults(): void {
		$submission = new ReportSubmission(portal: 'mijn', caseType: 'melding', report: ['text' => 'hole']);

		$this->assertSame(expected: 'mijn', actual: $submission->portal);
		$this->assertSame(expected: 'melding', actual: $submission->caseType);
		$this->assertSame(expected: ['text' => 'hole'], actual: $submission->report);
		$this->assertSame(expected: [], actual: $submission->contact);
		$this->assertSame(expected: '', actual: $submission->caseTypeRegister);
		$this->assertSame(expected: '', actual: $submission->caseTypeSchema);
	}

	/**
	 * A reveal decision keeps the custodian and the verdict, and gives no reason unless one is set.
	 *
	 * @return void
	 */
	public function testRevealDecisionKeepsCustodianAndVerdict(): void {
		$custodian = $this->createMock(originalClassName: IUser::class);
		$allowed   = new RevealDecision(request: ['id' => 1], report: ['id' => 2], custodian: $custodian, caseType: ['key' => 'k'], allow: true);
		$refused   = new RevealDecision(request: [], report: [], custodian: $custodian, caseType: [], allow: false, reason: 'not the custodian');

		$this->assertSame(expected: $custodian, actual: $allowed->custodian);
		$this->assertTrue(condition: $allowed->allow);
		$this->assertSame(expected: '', actual: $allowed->reason);
		$this->assertFalse(condition: $refused->allow);
		$this->assertSame(expected: 'not the custodian', actual: $refused->reason);
	}

	/**
	 * A reveal outcome keeps its state, fields and moment.
	 *
	 * @return void
	 */
	public function testRevealOutcomeKeepsItsParts(): void {
		$outcome = new RevealOutcome(state: 'revealed', fields: ['name'], occurredAt: '2026-12-27T10:00:00Z');

		$this->assertSame(expected: 'revealed', actual: $outcome->state);
		$this->assertSame(expected: ['name'], actual: $outcome->fields);
		$this->assertSame(expected: '2026-12-27T10:00:00Z', actual: $outcome->occurredAt);
	}

	/**
	 * A reference link request keeps the case and person and defaults the register location.
	 *
	 * @return void
	 */
	public function testReferenceLinkRequestDefaults(): void {
		$request = new ReferenceLinkRequest(caseType: ['key' => 'k'], caseReference: 'Z-1', email: 'a@example.nl', organisation: 'Acme');

		$this->assertSame(expected: 'Z-1', actual: $request->caseReference);
		$this->assertSame(expected: 'a@example.nl', actual: $request->email);
		$this->assertSame(expected: 'Acme', actual: $request->organisation);
		$this->assertSame(expected: '', actual: $request->caseRegister);
		$this->assertSame(expected: '', actual: $request->caseSchema);
	}

	/**
	 * The query carriers keep the parts they were built with.
	 *
	 * @return void
	 */
	public function testQueryCarriersKeepTheirParts(): void {
		$now     = new DateTimeImmutable('2026-12-27T10:00:00Z');
		$notice  = new NoticeQuery(portal: 'mijn', surface: 'home', now: $now);
		$address = new AddressQuery(postcode: '1234AB', number: '12', letter: 'a', addition: '2');
		$path    = new PathQuery(
			portal: 'mijn',
			from: '2026-01-01',
			to: '2026-02-01',
			segment: 'all',
			mode: 'steps',
			anchor: 'start',
			steps: '3',
			trail: null,
		);

		$this->assertSame(expected: $now, actual: $notice->now);
		$this->assertSame(expected: 'home', actual: $notice->surface);
		$this->assertSame(expected: '1234AB', actual: $address->postcode);
		$this->assertSame(expected: '12', actual: $address->number);
		$this->assertSame(expected: 'a', actual: $address->letter);
		$this->assertSame(expected: '2', actual: $address->addition);
		$this->assertSame(expected: 'steps', actual: $path->mode);
		$this->assertSame(expected: '3', actual: $path->steps);
		$this->assertNull(actual: $path->trail);
	}

	/**
	 * A day rollup and a notification trigger keep their parts.
	 *
	 * @return void
	 */
	public function testRollupAndTriggerKeepTheirParts(): void {
		$rollup  = new DayRollup(portal: 'mijn', date: '2026-12-26', aggregatedAt: '2026-12-27T00:05:00Z', options: ['pseudonymise' => true]);
		$trigger = new NotificationTrigger(ruleKey: 'case.closed', appId: 'dossiq', subject: ['id' => 1], record: ['status' => 'closed']);

		$this->assertSame(expected: '2026-12-26', actual: $rollup->date);
		$this->assertSame(expected: ['pseudonymise' => true], actual: $rollup->options);
		$this->assertSame(expected: 'case.closed', actual: $trigger->ruleKey);
		$this->assertSame(expected: 'dossiq', actual: $trigger->appId);
		$this->assertSame(expected: ['status' => 'closed'], actual: $trigger->record);
	}
}
