<?php

/**
 * Tests for a desk employee filling a form on someone's behalf.
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Service\Intake
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @link https://conduction.nl
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Intake;

use OCA\Portaliq\Kernel\Contracts\OnBehalfFillingInterface;
use OCA\Portaliq\Kernel\Contracts\PortalApplicantPrefillInterface;
use OCA\Portaliq\Kernel\Contracts\PortalFormBindingResolverInterface;
use OCA\Portaliq\Service\Intake\IntakeDesk;
use OCA\Portaliq\Service\Intake\IntakeRefusals;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\JSONResponse;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/**
 * IntakeDesk: who counts as a desk employee, what a submission on behalf
 * carries, the applicant look-up and the subject after the desk.
 */
class IntakeDeskTest extends TestCase {

	/**
	 * A desk sign-in.
	 */
	private const DESK = ['provider' => 'desk', 'subjectRef' => 'e.jansen'];

	/**
	 * The on-behalf filling service.
	 *
	 * @var OnBehalfFillingInterface&MockObject
	 */
	private OnBehalfFillingInterface $onBehalf;

	/**
	 * The refusals.
	 *
	 * @var IntakeRefusals
	 */
	private IntakeRefusals $refusals;

	/**
	 * Builds the refusals and a service that knows employee e.jansen and applicant BSN 999990019.
	 *
	 * @return void
	 */
	protected function setUp(): void {
		$this->refusals = new IntakeRefusals(
			bindings: $this->createMock(PortalFormBindingResolverInterface::class),
			prefill: $this->createMock(PortalApplicantPrefillInterface::class)
		);
		$this->onBehalf = $this->createMock(OnBehalfFillingInterface::class);
		$this->onBehalf->method('employee')->willReturnCallback(
			static fn (array $site, array $binding, string $uid): ?array => $uid === 'e.jansen' ? ['uid' => 'e.jansen'] : null
		);
		$this->onBehalf->method('applicant')->willReturnCallback(
			static fn (mixed $raw): ?array => ($raw['bsn'] ?? '') === '999990019' ? ['bsn' => '999990019'] : null
		);
		$this->onBehalf->method('serverValues')->willReturn(['filledBy' => 'e.jansen', 'applicant' => '999990019']);
		$this->onBehalf->method('lookUp')->willReturn(['fields' => ['name' => 'Sanne']]);
	}//end setUp()

	/**
	 * Only a desk sign-in is an employee, and only one the service knows; another desk sign-in is refused.
	 *
	 * @return void
	 */
	public function testEmployeeOnlyFromAKnownDeskSignIn(): void {
		$desk = new IntakeDesk(refusals: $this->refusals, onBehalf: $this->onBehalf);
		$this->assertNull($desk->employee(site: [], binding: [], subject: null));
		$this->assertNull($desk->employee(site: [], binding: [], subject: ['provider' => 'digid', 'subjectRef' => 'e.jansen']));
		$this->assertSame(expected: ['uid' => 'e.jansen'], actual: $desk->employee(site: [], binding: [], subject: self::DESK));

		$stranger = $desk->employee(site: [], binding: [], subject: ['provider' => 'desk', 'subjectRef' => 'x']);
		$this->assertInstanceOf(expected: JSONResponse::class, actual: $stranger);
		$this->assertSame(expected: Http::STATUS_FORBIDDEN, actual: $stranger->getStatus());

		$withoutService = (new IntakeDesk(refusals: $this->refusals))->employee(site: [], binding: [], subject: self::DESK);
		$this->assertSame(expected: Http::STATUS_FORBIDDEN, actual: $withoutService->getStatus());
	}//end testEmployeeOnlyFromAKnownDeskSignIn()

	/**
	 * A resident submits nothing extra, but naming an applicant is refused; an employee needs a valid applicant.
	 *
	 * @return void
	 */
	public function testSubmissionOnBehalf(): void {
		$desk = new IntakeDesk(refusals: $this->refusals, onBehalf: $this->onBehalf);
		$this->assertSame(expected: [], actual: $desk->submission(site: [], binding: [], subject: ['provider' => 'digid'], onBehalf: []));
		$this->assertSame(
			expected: Http::STATUS_FORBIDDEN,
			actual: $desk->submission(site: [], binding: [], subject: ['provider' => 'digid'], onBehalf: ['bsn' => '999990019'])->getStatus()
		);
		$this->assertSame(
			expected: Http::STATUS_FORBIDDEN,
			actual: $desk->submission(site: [], binding: [], subject: ['provider' => 'desk', 'subjectRef' => 'x'], onBehalf: [])->getStatus()
		);

		$bad = $desk->submission(site: [], binding: [], subject: self::DESK, onBehalf: ['bsn' => '1']);
		$this->assertSame(expected: [Http::STATUS_BAD_REQUEST, ['error' => 'invalid_applicant']], actual: [$bad->getStatus(), $bad->getData()]);
		$this->assertSame(
			expected: ['filledBy' => 'e.jansen', 'applicant' => '999990019'],
			actual: $desk->submission(site: [], binding: [], subject: self::DESK, onBehalf: ['bsn' => '999990019'])
		);
	}//end testSubmissionOnBehalf()

	/**
	 * The look-up answers for a valid applicant only, with who fills it in.
	 *
	 * @return void
	 */
	public function testLookUpNeedsAValidApplicant(): void {
		$desk = new IntakeDesk(refusals: $this->refusals, onBehalf: $this->onBehalf);
		$this->assertNull($desk->lookUp(site: [], employee: ['uid' => 'e.jansen'], render: [], raw: ['bsn' => '1']));
		$this->assertNull((new IntakeDesk(refusals: $this->refusals))->lookUp(site: [], employee: [], render: [], raw: ['bsn' => '999990019']));
		$this->assertSame(
			expected: ['applicant' => ['bsn' => '999990019'], 'filledBy' => ['uid' => 'e.jansen'], 'fields' => ['name' => 'Sanne']],
			actual: $desk->lookUp(site: [], employee: ['uid' => 'e.jansen'], render: ['fields' => [['key' => 'name']]], raw: ['bsn' => '999990019'])
		);
	}//end testLookUpNeedsAValidApplicant()

	/**
	 * After a desk submission the employee's sign-in is not the applicant's subject.
	 *
	 * @return void
	 */
	public function testSubjectAfterTheDesk(): void {
		$desk = new IntakeDesk(refusals: $this->refusals);
		$this->assertNull($desk->subjectAfter(subject: self::DESK, desk: ['filledBy' => 'e.jansen']));
		$this->assertSame(expected: ['sub' => 's'], actual: $desk->subjectAfter(subject: ['sub' => 's'], desk: []));
	}//end testSubjectAfterTheDesk()
}//end class
