<?php

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Contribution;

use OCA\Portaliq\Contribution\SessionPartyField;
use PHPUnit\Framework\TestCase;

/**
 * session-party-reaches-the-case-app: the field a create action names in
 * `partyField` holds the party the session files for, written by the server.
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-create-action-may-name-the-field-that-holds-the-sessions-party
 */
class SessionPartyFieldTest extends TestCase {

	private const ACTION = ['type' => 'create', 'partyField' => 'portalParty'];

	public function testAPersonFilesAsThemselves(): void {
		$data = (new SessionPartyField())->stamp(action: self::ACTION, subject: ['subjectRef' => 'abc', 'provider' => 'digid'], data: ['title' => 'x']);

		$this->assertSame(['title' => 'x', 'portalParty' => 'subject:abc'], $data);
	}//end testAPersonFilesAsThemselves()

	public function testACompanySessionFilesAsItsCompany(): void {
		$subject = ['subjectRef' => 'abc', 'provider' => 'eherkenning', 'kvk' => '12345678'];
		$data    = (new SessionPartyField())->stamp(action: self::ACTION, subject: $subject, data: []);

		$this->assertSame('kvk:12345678', $data['portalParty']);
	}//end testACompanySessionFilesAsItsCompany()

	public function testACompanySessionWithoutItsNumberFilesAsThePerson(): void {
		$data = (new SessionPartyField())->stamp(action: self::ACTION, subject: ['subjectRef' => 'abc', 'provider' => 'eherkenning', 'kvk' => '123'], data: []);

		$this->assertSame('subject:abc', $data['portalParty']);
	}//end testACompanySessionWithoutItsNumberFilesAsThePerson()

	public function testTheClientCannotChooseTheParty(): void {
		$data = (new SessionPartyField())->stamp(action: self::ACTION, subject: ['subjectRef' => 'abc'], data: ['portalParty' => 'kvk:99999999']);

		$this->assertSame('subject:abc', $data['portalParty']);
	}//end testTheClientCannotChooseTheParty()

	public function testWithoutASessionTheFieldIsDropped(): void {
		$data = (new SessionPartyField())->stamp(action: self::ACTION, subject: [], data: ['portalParty' => 'kvk:99999999', 'title' => 'x']);

		$this->assertSame(['title' => 'x'], $data);
	}//end testWithoutASessionTheFieldIsDropped()

	public function testAnActionThatNamesNoFieldOrAPathStampsNothing(): void {
		$field = new SessionPartyField();
		$body  = ['portalParty' => 'kept'];

		$this->assertSame($body, $field->stamp(action: ['type' => 'create'], subject: ['subjectRef' => 'abc'], data: $body));
		$this->assertSame($body, $field->stamp(action: ['partyField' => 'a.b'], subject: ['subjectRef' => 'abc'], data: $body));
	}//end testAnActionThatNamesNoFieldOrAPathStampsNothing()
}//end class
