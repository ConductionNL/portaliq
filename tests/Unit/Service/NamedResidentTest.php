<?php

/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @spec openspec/changes/archive/2026-12-02-capability-rows-said-and-planned/specs/portal-contribution-contract/spec.md#requirement-a-create-action-may-name-another-resident-by-their-citizen-service-number
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service;

use OCA\Portaliq\Service\AccountProvisionRun;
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
		$this->accounts->expects($this->once())->method('provision')->with($this->equalTo(new AccountProvisionRun(audience: 'client', organisation: 'zuiddrecht', identityType: 'digid', identityRef: self::BSN, email: 'jan@example.org', verifiedEmail: false, provisionedBy: 'dossiq', displayName: 'Jan Jansen')))->willReturn(['subjectRef' => 'subject-co', 'isNew' => true, 'status' => 'pending']);

		$body = ['title' => 'Samen', 'coApplicantBsn' => ' ' . self::BSN . ' ', 'coApplicantName' => 'Jan Jansen', 'coApplicantEmail' => 'jan@example.org'];

		$out = $this->step()->apply(action: self::ACTION, data: $body, subject: self::SESSION, app: 'dossiq');

		$this->assertIsArray(actual: $out);
		$this->assertArrayNotHasKey(key: 'coApplicantBsn', array: $out);
		$this->assertSame(expected: 'subject-co', actual: $out['coApplicantSubject']);
		$this->assertSame(expected: 'Jan Jansen', actual: $out['coApplicantName']);
		$this->assertStringNotContainsString(needle: self::BSN, haystack: (string)json_encode(value: $out));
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

		$this->assertSame(expected: ['title' => 'Samen'], actual: $out);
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
		$this->assertSame(expected: 422, actual: $out->getStatus());
		$this->assertSame(expected: ['error' => 'invalid', 'invalid' => ['coApplicantBsn' => 'invalid']], actual: $out->getData());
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
		$this->assertSame(expected: ['error' => 'invalid', 'invalid' => ['coApplicantBsn' => 'self']], actual: $out->getData());
	}//end testNamingOneselfIsRefused()

	/**
	 * A provisioning that is refused or throws stops the write, and the log names the class only.
	 *
	 * @return void
	 */
	public function testAFailedProvisioningStopsTheWrite(): void {
		$failure = $this->throwException(exception: new RuntimeException(message: self::BSN));
		$this->accounts->method('provision')->willReturnOnConsecutiveCalls(null, $failure);
		$this->logger->expects($this->once())->method('error')->with(
			$this->anything(),
			['exception' => RuntimeException::class]
		);

		foreach ([1, 2] as $attempt) {
			$out = $this->step()->apply(action: self::ACTION, data: ['coApplicantBsn' => self::BSN], subject: self::SESSION, app: 'dossiq');
			$this->assertInstanceOf(JSONResponse::class, $out, message: 'attempt ' . $attempt);
			$this->assertSame(expected: 502, actual: $out->getStatus());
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

		$this->assertSame(expected: $body, actual: $this->step()->apply(action: ['id' => 'a'], data: $body, subject: self::SESSION, app: 'dossiq'));
		$unusable = ['namedResident' => ['bsnField' => 'coApplicantBsn', 'subjectField' => 'not a field']];
		$this->assertSame(
			expected: $body,
			actual: $this->step()->apply(action: $unusable, data: $body, subject: self::SESSION, app: 'dossiq')
		);
	}//end testAnActionWithoutTheDeclarationPassesTheBodyUntouched()
}//end class
