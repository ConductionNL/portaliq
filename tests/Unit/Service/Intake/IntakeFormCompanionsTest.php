<?php

/**
 * Portaliq Intake Form Companions Test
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

use OCA\Portaliq\Kernel\Contracts\PortalApplicantPrefillInterface;
use OCA\Portaliq\Kernel\Contracts\PortalChallengeServiceInterface;
use OCA\Portaliq\Kernel\Contracts\PortalSubmissionChecksInterface;
use OCA\Portaliq\Service\Intake\IntakeApplicant;
use OCA\Portaliq\Service\Intake\IntakeFormCompanions;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/**
 * The visitor-dependent parts added to a rendered form: prefill, Yivi request,
 * statements, applicant name, browser steps and the challenge; and the
 * challenge check at submit.
 *
 * @covers \OCA\Portaliq\Service\Intake\IntakeFormCompanions
 *
 * @spec openspec/specs/portal-intake-form/spec.md
 */
class IntakeFormCompanionsTest extends TestCase {

	private PortalApplicantPrefillInterface&MockObject $prefill;

	private PortalSubmissionChecksInterface&MockObject $checks;

	private PortalChallengeServiceInterface&MockObject $challenge;

	private IntakeApplicant&MockObject $applicant;

	private IntakeFormCompanions $companions;

	protected function setUp(): void {
		$this->prefill   = $this->createMock(PortalApplicantPrefillInterface::class);
		$this->checks    = $this->createMock(PortalSubmissionChecksInterface::class);
		$this->challenge = $this->createMock(PortalChallengeServiceInterface::class);
		$this->applicant = $this->createMock(IntakeApplicant::class);

		$this->companions = new IntakeFormCompanions($this->prefill, $this->checks, $this->challenge, $this->applicant);
	}//end setUp()

	public function testResidentRenderGetsPrefillNameStatementsAndSteps(): void {
		$subject = ['id' => 'bsn-1'];
		$binding = ['form' => 'x'];
		$this->prefill->expects($this->once())->method('forSubject')
			->with($subject, [['key' => 'name']], $binding)->willReturn(['name' => 'Noor']);
		$this->prefill->method('yiviRequest')->willReturn([['attr' => 'a']]);
		$this->checks->method('askedStatements')->willReturn([['id' => 's1']]);
		$this->checks->expects($this->once())->method('stepsForTheBrowser')->with([['k' => 1]])->willReturn([['k' => 'browser']]);
		$this->applicant->method('name')->with($subject)->willReturn('Noor Yilmaz');
		$this->challenge->expects($this->never())->method('issue');

		$out = $this->companions->add(
			['fields' => [['key' => 'name']], 'steps' => [['k' => 1]]],
			['slug' => 'p'],
			$subject,
			$binding,
			null
		);

		$this->assertSame(['name' => 'Noor'], $out['prefill']);
		$this->assertNull($out['staff']);
		$this->assertSame([['attr' => 'a']], $out['yiviAttributes']);
		$this->assertSame([['id' => 's1']], $out['statements']);
		$this->assertSame('Noor Yilmaz', $out['applicantName']);
		$this->assertSame([['k' => 'browser']], $out['steps']);
		$this->assertArrayNotHasKey('challenge', $out);
	}//end testResidentRenderGetsPrefillNameStatementsAndSteps()

	public function testEmployeeNeverPrefillsOrNamesTheApplicant(): void {
		$employee = ['uid' => 'clerk'];
		$this->prefill->expects($this->never())->method('forSubject');
		$this->applicant->expects($this->never())->method('name');
		$this->prefill->method('yiviRequest')->willReturn([]);
		$this->checks->method('askedStatements')->willReturn([]);
		$this->checks->method('stepsForTheBrowser')->willReturn([]);

		$out = $this->companions->add([], [], ['id' => 'clerks-own-account'], [], $employee);

		$this->assertSame([], $out['prefill']);
		$this->assertSame($employee, $out['staff']);
		$this->assertSame('', $out['applicantName']);
	}//end testEmployeeNeverPrefillsOrNamesTheApplicant()

	public function testChallengeIsIssuedOnlyWhenTheFormAsksForOne(): void {
		$site = ['slug' => 'p'];
		$this->prefill->method('forSubject')->willReturn([]);
		$this->prefill->method('yiviRequest')->willReturn([]);
		$this->checks->method('askedStatements')->willReturn([]);
		$this->checks->method('stepsForTheBrowser')->willReturn([]);
		$this->challenge->expects($this->once())->method('issue')->with($site, 'form')->willReturn(['nonce' => 'n']);

		$out = $this->companions->add(['settings' => ['challenge' => true]], $site, null, [], null);

		$this->assertSame(['nonce' => 'n'], $out['challenge']);
	}//end testChallengeIsIssuedOnlyWhenTheFormAsksForOne()

	public function testAFormWithoutAChallengeNeverFailsIt(): void {
		$this->challenge->expects($this->never())->method('accepts');
		$proof = ['nonce' => 'n', 'solution' => 's', 'expiresAt' => 1, 'signature' => 'g'];

		$this->assertFalse($this->companions->challengeFailed([], [], [], $proof));
		$this->assertFalse($this->companions->challengeFailed([], ['settings' => ['challenge' => false]], [], $proof));
	}//end testAFormWithoutAChallengeNeverFailsIt()

	public function testChallengeFailsWhenTheProofIsNotAccepted(): void {
		$proof = ['nonce' => 'n', 'solution' => 's', 'expiresAt' => 99, 'signature' => 'g'];
		$this->challenge->expects($this->exactly(2))->method('accepts')
			->with(['slug' => 'p'], 'form', ['a' => 1], 'n', 's', 99, 'g')
			->willReturnOnConsecutiveCalls(false, true);
		$render = ['settings' => ['challenge' => true]];

		$this->assertTrue($this->companions->challengeFailed(['slug' => 'p'], $render, ['a' => 1], $proof));
		$this->assertFalse($this->companions->challengeFailed(['slug' => 'p'], $render, ['a' => 1], $proof));
	}//end testChallengeFailsWhenTheProofIsNotAccepted()
}//end class
