<?php

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Messaging;

use OCA\Portaliq\Service\GroupStaffFixtureReader;
use OCA\Portaliq\Service\GuardianAudienceFixtureReader;
use OCA\Portaliq\Service\Messaging\MessageThreadAccessGuard;
use PHPUnit\Framework\TestCase;

/**
 * @spec openspec/changes/guardian-direct-messages/design.md#participation-model
 */
class MessageThreadAccessGuardTest extends TestCase {

	/**
	 * @spec openspec/specs/guardian-direct-messaging/spec.md#scenario-a-guardian-starts-a-thread-with-their-childs-own-teacher
	 */
	public function testCanCreateDirectWhenTheOtherPartyTeachesAReachableGroup(): void {
		$staffReader = $this->createMock(GroupStaffFixtureReader::class);
		$staffReader->method('groupsTaughtBy')->willReturnMap([
			['staff-leerkracht-5a', ['groep-5a']],
			['guardian-anna-devries', []],
		]);

		$audienceReader = $this->createMock(GuardianAudienceFixtureReader::class);
		$audienceReader->method('guardianReachesGroup')->willReturnMap([
			['guardian-anna-devries', 'groep-5a', true],
		]);

		$guard = new MessageThreadAccessGuard($audienceReader, $staffReader);

		$this->assertTrue($guard->canCreateDirect(['guardian-anna-devries', 'staff-leerkracht-5a'], 'guardian-anna-devries'));
	}//end testCanCreateDirectWhenTheOtherPartyTeachesAReachableGroup()

	public function testCanCreateDirectWhenTheCreatorIsListedSecond(): void {
		$staffReader = $this->createMock(GroupStaffFixtureReader::class);
		$staffReader->method('groupsTaughtBy')->willReturnMap([
			['staff-leerkracht-5a', ['groep-5a']],
			['guardian-anna-devries', []],
		]);

		$audienceReader = $this->createMock(GuardianAudienceFixtureReader::class);
		$audienceReader->method('guardianReachesGroup')->willReturnMap([
			['guardian-anna-devries', 'groep-5a', true],
		]);

		$guard = new MessageThreadAccessGuard($audienceReader, $staffReader);

		$this->assertTrue($guard->canCreateDirect(['staff-leerkracht-5a', 'guardian-anna-devries'], 'guardian-anna-devries'));
	}//end testCanCreateDirectWhenTheCreatorIsListedSecond()

	/**
	 * @spec openspec/specs/guardian-direct-messaging/spec.md#scenario-a-thread-request-naming-an-unreachable-teacher-is-refused
	 */
	public function testCannotCreateDirectWithAStaffMemberOutsideTheGuardiansReach(): void {
		$staffReader = $this->createMock(GroupStaffFixtureReader::class);
		$staffReader->method('groupsTaughtBy')->willReturn(['groep-4c']);

		$audienceReader = $this->createMock(GuardianAudienceFixtureReader::class);
		$audienceReader->method('guardianReachesGroup')->willReturn(false);

		$guard = new MessageThreadAccessGuard($audienceReader, $staffReader);

		$this->assertFalse($guard->canCreateDirect(['guardian-anna-devries', 'staff-leerkracht-4c'], 'guardian-anna-devries'));
	}//end testCannotCreateDirectWithAStaffMemberOutsideTheGuardiansReach()

	public function testCanCreateDirectRejectsAMalformedParticipantList(): void {
		$guard = new MessageThreadAccessGuard($this->createMock(GuardianAudienceFixtureReader::class), $this->createMock(GroupStaffFixtureReader::class));

		$this->assertFalse($guard->canCreateDirect(['only-one'], 'only-one'));
		$this->assertFalse($guard->canCreateDirect(['a', 'b'], 'someone-else-entirely'));
	}//end testCanCreateDirectRejectsAMalformedParticipantList()

	public function testCanCreateGroupOnlyWhenTheStaffMemberTeachesIt(): void {
		$staffReader = $this->createMock(GroupStaffFixtureReader::class);
		$staffReader->method('staffTeachesGroup')->willReturnMap([
			['staff-leerkracht-5a', 'groep-5a', true],
			['staff-leerkracht-5a', 'groep-4c', false],
		]);

		$guard = new MessageThreadAccessGuard($this->createMock(GuardianAudienceFixtureReader::class), $staffReader);

		$this->assertTrue($guard->canCreateGroup('groep-5a', 'staff-leerkracht-5a'));
		$this->assertFalse($guard->canCreateGroup('groep-4c', 'staff-leerkracht-5a'));
	}//end testCanCreateGroupOnlyWhenTheStaffMemberTeachesIt()

	/**
	 * @spec openspec/specs/guardian-direct-messaging/spec.md#scenario-a-non-participant-cannot-post-into-a-direct-thread
	 */
	public function testIsParticipantForADirectThread(): void {
		$guard = new MessageThreadAccessGuard($this->createMock(GuardianAudienceFixtureReader::class), $this->createMock(GroupStaffFixtureReader::class));
		$thread = ['kind' => 'direct', 'participantRefs' => ['guardian-1', 'staff-1']];

		$this->assertTrue($guard->isParticipant($thread, 'guardian-1', false));
		$this->assertFalse($guard->isParticipant($thread, 'guardian-outsider', false));
	}//end testIsParticipantForADirectThread()

	/**
	 * @spec openspec/specs/guardian-direct-messaging/spec.md#scenario-a-guardian-in-the-group-can-read-and-reply
	 */
	public function testIsParticipantForAGroupThreadStaffAndGuardian(): void {
		$staffReader = $this->createMock(GroupStaffFixtureReader::class);
		$staffReader->method('staffTeachesGroup')->willReturn(true);

		$audienceReader = $this->createMock(GuardianAudienceFixtureReader::class);
		$audienceReader->method('guardianReachesGroup')->willReturn(true);

		$guard = new MessageThreadAccessGuard($audienceReader, $staffReader);
		$thread = ['kind' => 'group', 'groupRef' => 'groep-5a'];

		$this->assertTrue($guard->isParticipant($thread, 'staff-leerkracht-5a', true));
		$this->assertTrue($guard->isParticipant($thread, 'guardian-anna-devries', false));
	}//end testIsParticipantForAGroupThreadStaffAndGuardian()

	/**
	 * A guardian whose audience does not include the group is no participant.
	 *
	 * @spec openspec/specs/guardian-direct-messaging/spec.md#scenario-a-guardian-outside-the-group-cannot-read-or-post
	 */
	public function testAGuardianOutsideTheGroupIsNoParticipant(): void {
		$staffReader = $this->createMock(GroupStaffFixtureReader::class);
		$staffReader->method('staffTeachesGroup')->willReturn(false);

		$audienceReader = $this->createMock(GuardianAudienceFixtureReader::class);
		$audienceReader->method('guardianReachesGroup')->willReturn(false);

		$guard = new MessageThreadAccessGuard($audienceReader, $staffReader);

		$this->assertFalse($guard->isParticipant(['kind' => 'group', 'groupRef' => 'groep-5a'], 'guardian-outsider', false));
	}//end testAGuardianOutsideTheGroupIsNoParticipant()

	public function testIsParticipantFailsClosedForAnEmptySubjectOrGroup(): void {
		$guard = new MessageThreadAccessGuard($this->createMock(GuardianAudienceFixtureReader::class), $this->createMock(GroupStaffFixtureReader::class));

		$this->assertFalse($guard->isParticipant(['kind' => 'direct', 'participantRefs' => ['a']], '', false));
		$this->assertFalse($guard->isParticipant(['kind' => 'group', 'groupRef' => ''], 'someone', false));
	}//end testIsParticipantFailsClosedForAnEmptySubjectOrGroup()
}//end class
