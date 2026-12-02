<?php

/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @spec openspec/changes/archive/2026-12-02-capability-rows-said-and-planned/specs/portal-contribution-contract/spec.md#requirement-a-create-action-may-name-another-resident-by-their-citizen-service-number
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Contribution;

use OCA\Portaliq\Contribution\CreateBody;
use OCA\Portaliq\Kernel\Contracts\PortalAccountServiceInterface;
use OCA\Portaliq\Service\NamedResident;
use OCP\AppFramework\Http\JSONResponse;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * The create body hands a named resident to the step, and fails closed without it.
 */
class CreateBodyNamedTest extends TestCase {

	/**
	 * An action that names a resident.
	 */
	private const ACTION = ['namedResident' => ['bsnField' => 'coApplicantBsn', 'subjectField' => 'coApplicantSubject']];

	/**
	 * An action without the declaration gets its body back, wired or not.
	 *
	 * @return void
	 */
	public function testAnActionThatNamesNobodyKeepsItsBody(): void {
		$body = ['title' => 'T'];

		$this->assertSame(expected: $body, actual: (new CreateBody())->named(action: [], data: $body, subject: [], app: 'dossiq'));
	}//end testAnActionThatNamesNobodyKeepsItsBody()

	/**
	 * Unwired, an action that names a resident is refused, so the number is never written.
	 *
	 * @return void
	 */
	public function testUnwiredTheDeclarationIsRefused(): void {
		$out = (new CreateBody())->named(action: self::ACTION, data: ['coApplicantBsn' => '999993653'], subject: [], app: 'dossiq');

		$this->assertInstanceOf(expected: JSONResponse::class, actual: $out);
		$this->assertSame(expected: 503, actual: $out->getStatus());
	}//end testUnwiredTheDeclarationIsRefused()

	/**
	 * Wired, the step swaps the number for the subject.
	 *
	 * @return void
	 */
	public function testWiredTheStepSwapsTheNumber(): void {
		$accounts = $this->createMock(originalClassName: PortalAccountServiceInterface::class);
		$accounts->method('provision')->willReturn(['subjectRef' => 'subject-co', 'isNew' => true, 'status' => 'pending']);
		$step = new NamedResident(accounts: $accounts, logger: $this->createMock(originalClassName: LoggerInterface::class));

		$out = (new CreateBody(namedResidents: $step))->named(
			action: self::ACTION,
			data: ['coApplicantBsn' => '999993653'],
			subject: ['subjectRef' => 'subject-applicant', 'organisation' => 'o', 'audience' => 'client'],
			app: 'dossiq'
		);

		$this->assertSame(expected: ['coApplicantSubject' => 'subject-co'], actual: $out);
	}//end testWiredTheStepSwapsTheNumber()
}//end class
