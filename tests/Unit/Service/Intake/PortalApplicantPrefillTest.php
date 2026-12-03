<?php

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Intake;

use OCA\Portaliq\Service\Intake\PortalApplicantPrefill;
use OCA\Portaliq\Service\Identity\PortalAccountLookup;
use PHPUnit\Framework\TestCase;

/**
 * portal-intake-form-as-an-object REQ-PIFO-003: the applicant block is filled
 * from the signed-in identity's own claims, an anonymous visitor gets an empty
 * block with no hint that a value existed, and no other identity's claim ever
 * appears in the answer.
 *
 * @spec openspec/changes/portal-intake-form-as-an-object/specs/portal-intake-form/spec.md
 */
class PortalApplicantPrefillTest extends TestCase {

	public function testASignedInCitizenDoesNotRetypeTheirName(): void {
		$prefill = $this->prefill(['subject-1' => ['subjectRef' => 'subject-1', 'displayName' => 'Ans de Vries', 'email' => 'ans@example.org']]);

		$values = $prefill->forSubject(subject: ['subjectRef' => 'subject-1'], fields: $this->applicantFields());

		$this->assertSame('Ans de Vries', $values['applicantName']);
		$this->assertSame('ans@example.org', $values['applicantEmail']);

	}//end testASignedInCitizenDoesNotRetypeTheirName()

	public function testAnAnonymousVisitorGetsAnEmptyBlockAndNoHint(): void {
		$prefill = $this->prefill(['subject-1' => ['subjectRef' => 'subject-1', 'displayName' => 'Ans de Vries']]);

		$values = $prefill->forSubject(subject: null, fields: $this->applicantFields());

		// Empty, and empty of keys: an "available" flag would say the visitor
		// is known, which is exactly what an anonymous form must not say.
		$this->assertSame([], $values);

	}//end testAnAnonymousVisitorGetsAnEmptyBlockAndNoHint()

	public function testPrefillNeverReadsAnotherIdentity(): void {
		$prefill = $this->prefill([
			'subject-1' => ['subjectRef' => 'subject-1', 'displayName' => 'Ans de Vries'],
			'subject-2' => ['subjectRef' => 'subject-2', 'displayName' => 'Iemand anders'],
		]);

		$values = $prefill->forSubject(subject: ['subjectRef' => 'subject-1'], fields: $this->applicantFields());

		$this->assertSame(['applicantName' => 'Ans de Vries'], array_intersect_key($values, ['applicantName' => true]));
		$this->assertNotContains('Iemand anders', $values);

	}//end testPrefillNeverReadsAnotherIdentity()

	public function testAReaderThatAnswersSomebodyElseIsIgnored(): void {
		// The reader is told to answer the wrong account: the service must
		// re-check the subjectRef rather than trust what came back.
		$accounts = $this->getMockBuilder(PortalAccountLookup::class)
			->disableOriginalConstructor()
			->onlyMethods(['bySubjectRef'])
			->getMock();
		$accounts->method('bySubjectRef')->willReturn(['subjectRef' => 'subject-2', 'displayName' => 'Iemand anders']);

		$values = (new PortalApplicantPrefill($accounts))->forSubject(subject: ['subjectRef' => 'subject-1'], fields: $this->applicantFields());

		$this->assertSame([], $values);

	}//end testAReaderThatAnswersSomebodyElseIsIgnored()

	public function testOnlyTheApplicantFieldsAreEverFilled(): void {
		$prefill = $this->prefill(['subject-1' => ['subjectRef' => 'subject-1', 'displayName' => 'Ans de Vries', 'identityRef' => 'bsn-1', 'claims' => ['dossiq' => ['linkedRequesterId' => 'requester-77']]]]);

		$values = $prefill->forSubject(
			subject: ['subjectRef' => 'subject-1'],
			fields: [['name' => 'identityRef'], ['name' => 'claims'], ['name' => 'applicantName']]
		);

		$this->assertSame(['applicantName' => 'Ans de Vries'], $values);

	}//end testOnlyTheApplicantFieldsAreEverFilled()

	/**
	 * The applicant block of a form.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function applicantFields(): array {
		return [['name' => 'applicantName'], ['name' => 'applicantEmail'], ['name' => 'postcode']];
	}//end applicantFields()

	/**
	 * The service over a set of accounts.
	 *
	 * @param array<string, array<string, mixed>> $accounts The accounts by subjectRef.
	 *
	 * @return PortalApplicantPrefill
	 */
	private function prefill(array $accounts): PortalApplicantPrefill {
		$service = $this->getMockBuilder(PortalAccountLookup::class)
			->disableOriginalConstructor()
			->onlyMethods(['bySubjectRef'])
			->getMock();
		$service->method('bySubjectRef')->willReturnCallback(
			static function (string $subjectRef) use ($accounts): ?array {
				return ($accounts[$subjectRef] ?? null);
			}
		);

		return new PortalApplicantPrefill($service);
	}//end prefill()

	/**
	 * A Yivi session fills the fields its form asks attributes for, ahead of
	 * the account, and lists the attributes the form asks for
	 * (resident-identity-in-forms REQ-RIF-004).
	 *
	 * @return void
	 *
	 * @spec openspec/changes/archive/2026-12-03-resident-identity-in-forms/tasks.md#T05
	 */
	public function testAYiviSessionFillsTheFieldsItsFormAsksFor(): void {
		$prefill = $this->prefill(['yivi-1' => ['subjectRef' => 'yivi-1', 'displayName' => '', 'email' => 'account@example.org']]);
		$binding = [
			'yiviAttributes' => [
				['attribute' => 'pbdf.gemeente.personalData.fullname', 'field' => 'applicantName'],
				['attribute' => 'pbdf.sidn-pbdf.email.email', 'field' => 'applicantEmail'],
				['attribute' => 'pbdf.gemeente.address.zipcode', 'field' => 'postcode'],
			],
		];
		$subject = [
			'subjectRef' => 'yivi-1',
			'attributes' => ['pbdf.gemeente.personalData.fullname' => 'Sanne de Vries', 'pbdf.sidn-pbdf.email.email' => 'sanne@example.nl', 'bsn' => '1'],
		];

		$this->assertSame(
			['applicantName' => 'Sanne de Vries', 'applicantEmail' => 'sanne@example.nl'],
			$prefill->forSubject(subject: $subject, fields: $this->applicantFields(), binding: $binding)
		);
		$this->assertSame(
			['applicantEmail' => 'account@example.org'],
			$prefill->forSubject(subject: $subject, fields: $this->applicantFields()),
			'without yiviAttributes on the form the attributes fill nothing'
		);
		$this->assertSame([], $prefill->forSubject(subject: ['attributes' => $subject['attributes']], fields: $this->applicantFields(), binding: $binding));
		$this->assertSame(
			['pbdf.gemeente.personalData.fullname', 'pbdf.sidn-pbdf.email.email', 'pbdf.gemeente.address.zipcode'],
			$prefill->yiviRequest(binding: $binding)
		);
	}//end testAYiviSessionFillsTheFieldsItsFormAsksFor()

	/**
	 * Every subject and field reads exactly as recorded.
	 *
	 * @return void
	 */
	public function testEverySubjectAndFieldIsAsRecorded(): void {
		$prefill = $this->prefill([
			's-1' => ['subjectRef' => 's-1', 'displayName' => 'Ans', 'email' => ''],
			's-2' => ['subjectRef' => 'someone-else', 'displayName' => 'Bob', 'email' => 'bob@example.org'],
			's-3' => ['displayName' => 'No ref'],
			's-4' => ['subjectRef' => 's-4', 'displayName' => 7, 'email' => 'four@example.org'],
		]);
		$fields  = [
			['name' => 'applicantEmail'],
			'not a field',
			['name' => 'applicantName'],
			['name' => 'other'],
			['label' => 'no name'],
			['name' => 'applicantName'],
		];

		$this->assertSame(['applicantName' => 'Ans'], $prefill->forSubject(subject: ['subjectRef' => 's-1'], fields: $fields));
		$this->assertSame([], $prefill->forSubject(subject: ['subjectRef' => 's-2'], fields: $fields), 'another account is never read');
		$this->assertSame([], $prefill->forSubject(subject: ['subjectRef' => 's-3'], fields: $fields));
		$this->assertSame(['applicantEmail' => 'four@example.org', 'applicantName' => '7'], $prefill->forSubject(subject: ['subjectRef' => 's-4'], fields: $fields));
		$this->assertSame([], $prefill->forSubject(subject: ['subjectRef' => 'unknown'], fields: $fields));
		$this->assertSame([], $prefill->forSubject(subject: ['subjectRef' => ''], fields: $fields));
		$this->assertSame([], $prefill->forSubject(subject: [], fields: $fields));
		$this->assertSame([], $prefill->forSubject(subject: ['subjectRef' => 's-1'], fields: []));
	}//end testEverySubjectAndFieldIsAsRecorded()

}//end class
