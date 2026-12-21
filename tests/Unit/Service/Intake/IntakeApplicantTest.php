<?php

/**
 * Tests for what an intake form knows of its applicant.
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

use OCA\Portaliq\Kernel\Contracts\PortalAccountServiceInterface;
use OCA\Portaliq\Kernel\Contracts\PortalFamilyMembersInterface;
use OCA\Portaliq\Service\Intake\AccountRecordChoices;
use OCA\Portaliq\Service\Intake\IntakeApplicant;
use PHPUnit\Framework\TestCase;

/**
 * IntakeApplicant: the account's records in the render, the applicant's
 * shown name, and the family members with the home address.
 */
class IntakeApplicantTest extends TestCase {

	/**
	 * Without the records service the render stays; with it, the service fills it.
	 *
	 * @return void
	 */
	public function testWithAccountRecordsFillsOnlyWithTheService(): void {
		$this->assertSame(expected: ['fields' => []], actual: (new IntakeApplicant())->withAccountRecords(render: ['fields' => []], subject: null));

		$records = $this->createMock(AccountRecordChoices::class);
		$records->expects($this->once())->method('filled')->with(['fields' => []], ['subjectRef' => 's'])->willReturn(['fields' => ['filled']]);
		$this->assertSame(
			expected: ['fields' => ['filled']],
			actual: (new IntakeApplicant(accountRecords: $records))->withAccountRecords(render: ['fields' => []], subject: ['subjectRef' => 's'])
		);
	}//end testWithAccountRecordsFillsOnlyWithTheService()

	/**
	 * The account's display name, but never its subject or identity reference, a number, or a blank.
	 *
	 * @return void
	 */
	public function testNameIsAShownNameOnly(): void {
		$accounts = $this->createMock(PortalAccountServiceInterface::class);
		$accounts->method('findBySubjectRef')->willReturnCallback(
			static fn (string $subjectRef): ?array => [
				'real'   => ['displayName' => ' Sanne de Vries ', 'identityRef' => 'id-1'],
				'self'   => ['displayName' => 'self'],
				'ident'  => ['displayName' => 'id-2', 'identityRef' => 'id-2'],
				'digits' => ['displayName' => '999990019'],
				'blank'  => ['displayName' => '  '],
			][$subjectRef] ?? null
		);
		$applicant = new IntakeApplicant(accounts: $accounts);

		$this->assertSame(expected: 'Sanne de Vries', actual: $applicant->name(subject: ['subjectRef' => 'real']));
		foreach (['self', 'ident', 'digits', 'blank', 'missing'] as $ref) {
			$this->assertSame(expected: '', actual: $applicant->name(subject: ['subjectRef' => $ref]), message: $ref);
		}

		$this->assertSame(expected: '', actual: $applicant->name(subject: null));
		$this->assertSame(expected: '', actual: (new IntakeApplicant())->name(subject: ['subjectRef' => 'real']));
	}//end testNameIsAShownNameOnly()

	/**
	 * Family members: none without the service; the same address only, or everyone; the home only with the same-address list.
	 *
	 * @return void
	 */
	public function testFamilyMembersAndTheirAddress(): void {
		$this->assertNull((new IntakeApplicant())->familyMembers(subjectRef: 's', sameAddressOnly: true));
		$this->assertNull((new IntakeApplicant())->familyAnswer(subjectRef: 's', sameAddressOnly: true));

		$family = $this->createMock(PortalFamilyMembersInterface::class);
		$family->method('forSubject')->willReturn([['name' => 'Kind']]);
		$family->method('allForSubject')->willReturn([['name' => 'Kind'], ['name' => 'Elders']]);
		$family->method('homeOf')->willReturn('Dorpsstraat 1');
		$applicant = new IntakeApplicant(family: $family);

		$this->assertSame(expected: [['name' => 'Kind']], actual: $applicant->familyMembers(subjectRef: 's', sameAddressOnly: true));
		$this->assertSame(
			expected: ['members' => [['name' => 'Kind']], 'address' => 'Dorpsstraat 1'],
			actual: $applicant->familyAnswer(subjectRef: 's', sameAddressOnly: true)
		);
		$this->assertSame(
			expected: ['members' => [['name' => 'Kind'], ['name' => 'Elders']]],
			actual: $applicant->familyAnswer(subjectRef: 's', sameAddressOnly: false)
		);
	}//end testFamilyMembersAndTheirAddress()

	/**
	 * When the service knows no family, there is no answer.
	 *
	 * @return void
	 */
	public function testNoFamilyIsNoAnswer(): void {
		$family = $this->createMock(PortalFamilyMembersInterface::class);
		$family->method('allForSubject')->willReturn(null);
		$this->assertNull((new IntakeApplicant(family: $family))->familyAnswer(subjectRef: 's', sameAddressOnly: false));
	}//end testNoFamilyIsNoAnswer()
}//end class
