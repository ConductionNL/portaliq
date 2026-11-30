<?php

/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @spec openspec/changes/capability-rows-said-and-planned/specs/portal-contribution-contract/spec.md#requirement-a-create-action-may-name-another-resident-by-their-citizen-service-number
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service;

use OCA\Portaliq\Kernel\Contracts\PortalAccountServiceInterface;
use OCA\Portaliq\Service\NamedResident;
use OCP\AppFramework\Http\JSONResponse;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use RuntimeException;

/**
 * A create action that names another resident hands the write their subject, never their number.
 */
class NamedResidentTest extends TestCase {

	/**
	 * A number that passes the elfproef.
	 */
	private const BSN = '999993653';

	/**
	 * The action under test.
	 */
	private const ACTION = [
		'id' => 'startJointCase',
		'namedResident' => [
			'bsnField' => 'coApplicantBsn',
			'nameField' => 'coApplicantName',
			'emailField' => 'coApplicantEmail',
			'subjectField' => 'coApplicantSubject',
		],
	];

	/**
	 * The applicant's session.
	 */
	private const SESSION = ['subjectRef' => 'subject-applicant', 'organisation' => 'zuiddrecht', 'audience' => 'client'];

	/**
	 * The account service.
	 *
	 * @var PortalAccountServiceInterface&MockObject
	 */
	private PortalAccountServiceInterface&MockObject $accounts;

	/**
	 * The logger.
	 *
	 * @var LoggerInterface&MockObject
	 */
	private LoggerInterface&MockObject $logger;

	/**
	 * Build the step on stubs.
	 *
	 * @return void
	 */
	protected function setUp(): void {
		parent::setUp();
		$this->accounts = $this->createMock(PortalAccountServiceInterface::class);
		$this->logger   = $this->createMock(LoggerInterface::class);
	}//end setUp()

	/**
	 * The step under test.
	 *
	 * @return NamedResident
	 */
	private function step(): NamedResident {
		return new NamedResident(accounts: $this->accounts, logger: $this->logger);
	}//end step()

	/**
	 * The number is swapped for the subject of the account provisioned in the session's tenant and audience.
	 *
	 * @return void
	 */
	public function testTheNumberBecomesTheNamedPersonsSubject(): void {
		$this->accounts->expects($this->once())->method('provision')->with(
			'client',
			'zuiddrecht',
			'digid',
			self::BSN,
			'jan@example.org',
			false,
			'dossiq',
			'Jan Jansen'
		)->willReturn(['subjectRef' => 'subject-co', 'isNew' => true, 'status' => 'pending']);

		$body = ['title' => 'Samen', 'coApplicantBsn' => ' ' . self::BSN . ' ', 'coApplicantName' => 'Jan Jansen', 'coApplicantEmail' => 'jan@example.org'];

		$out = $this->step()->apply(action: self::ACTION, data: $body, subject: self::SESSION, app: 'dossiq');

		$this->assertIsArray($out);
		$this->assertArrayNotHasKey('coApplicantBsn', $out);
		$this->assertSame('subject-co', $out['coApplicantSubject']);
		$this->assertSame('Jan Jansen', $out['coApplicantName']);
		$this->assertStringNotContainsString(self::BSN, json_encode($out));
	}//end testTheNumberBecomesTheNamedPersonsSubject()

	/**
	 * A subject the client sent is dropped, with or without a number.
	 *
	 * @return void
	 */
	public function testAClientSentSubjectNeverReachesTheWrite(): void {
		$this->accounts->expects($this->never())->method('provision');

		$out = $this->step()->apply(
			action: self::ACTION,
			data: ['title' => 'Samen', 'coApplicantSubject' => 'subject-of-somebody-else', 'coApplicantBsn' => ''],
			subject: self::SESSION,
			app: 'dossiq'
		);

		$this->assertSame(['title' => 'Samen'], $out);
	}//end testAClientSentSubjectNeverReachesTheWrite()

	/**
	 * A number that fails the elfproef is refused on its field, and nobody is provisioned.
	 *
	 * @return void
	 */
	public function testANumberThatFailsTheElfproefIsRefusedOnItsField(): void {
		$this->accounts->expects($this->never())->method('provision');

		$out = $this->step()->apply(action: self::ACTION, data: ['coApplicantBsn' => '123456789'], subject: self::SESSION, app: 'dossiq');

		$this->assertInstanceOf(JSONResponse::class, $out);
		$this->assertSame(422, $out->getStatus());
		$this->assertSame(['error' => 'invalid', 'invalid' => ['coApplicantBsn' => 'invalid']], $out->getData());
	}//end testANumberThatFailsTheElfproefIsRefusedOnItsField()

	/**
	 * Naming oneself shares with nobody and is refused.
	 *
	 * @return void
	 */
	public function testNamingOneselfIsRefused(): void {
		$this->accounts->method('provision')->willReturn(['subjectRef' => 'subject-applicant', 'isNew' => false, 'status' => 'active']);

		$out = $this->step()->apply(action: self::ACTION, data: ['coApplicantBsn' => self::BSN], subject: self::SESSION, app: 'dossiq');

		$this->assertInstanceOf(JSONResponse::class, $out);
		$this->assertSame(['error' => 'invalid', 'invalid' => ['coApplicantBsn' => 'self']], $out->getData());
	}//end testNamingOneselfIsRefused()

	/**
	 * A provisioning that is refused or throws stops the write, and the log names the class only.
	 *
	 * @return void
	 */
	public function testAFailedProvisioningStopsTheWrite(): void {
		$this->accounts->method('provision')->willReturnOnConsecutiveCalls(null, $this->throwException(new RuntimeException(self::BSN)));
		$this->logger->expects($this->once())->method('error')->with(
			$this->anything(),
			['exception' => RuntimeException::class]
		);

		foreach ([1, 2] as $attempt) {
			$out = $this->step()->apply(action: self::ACTION, data: ['coApplicantBsn' => self::BSN], subject: self::SESSION, app: 'dossiq');
			$this->assertInstanceOf(JSONResponse::class, $out, 'attempt ' . $attempt);
			$this->assertSame(502, $out->getStatus());
		}
	}//end testAFailedProvisioningStopsTheWrite()

	/**
	 * Without the declaration, or with an unusable one, the body passes untouched.
	 *
	 * @return void
	 */
	public function testAnActionWithoutTheDeclarationPassesTheBodyUntouched(): void {
		$this->accounts->expects($this->never())->method('provision');
		$body = ['coApplicantBsn' => self::BSN, 'coApplicantSubject' => 'x'];

		$this->assertSame($body, $this->step()->apply(action: ['id' => 'a'], data: $body, subject: self::SESSION, app: 'dossiq'));
		$this->assertSame(
			$body,
			$this->step()->apply(action: ['namedResident' => ['bsnField' => 'coApplicantBsn', 'subjectField' => 'not a field']], data: $body, subject: self::SESSION, app: 'dossiq')
		);
	}//end testAnActionWithoutTheDeclarationPassesTheBodyUntouched()
}//end class
