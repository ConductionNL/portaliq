<?php

/**
 * SPDX-FileCopyrightText: 2027 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service;

use OCA\Portaliq\Service\EventFeedReader;
use OCA\Portaliq\Service\EventRsvpEligibility;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * Which event a person may answer an RSVP for, and when the answer is refused.
 *
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-an-event-is-authored-per-school-group-or-child-with-guardian-rsvp
 */
#[CoversClass(EventRsvpEligibility::class)]
class EventRsvpEligibilityTest extends TestCase {

	/**
	 * The service over a feed that holds one event and one child of guardian g-1.
	 *
	 * @param array<string, mixed>|null $event The event the feed returns.
	 *
	 * @return EventRsvpEligibility
	 */
	private function eligibility(?array $event): EventRsvpEligibility {
		$feed = $this->createStub(EventFeedReader::class);
		$feed->method('readOwnEvent')->willReturn($event);
		$feed->method('isOwnChild')->willReturnCallback(
			static fn (string $subjectRef, string $childRef): bool => ($subjectRef === 'g-1' && $childRef === 'c-1')
		);

		return new EventRsvpEligibility(feedReader: $feed);
	}//end eligibility()

	/**
	 * A guardian answers for their own child on an event with RSVP on.
	 *
	 * @return void
	 */
	public function testAGuardianAnswersForTheirOwnChild(): void {
		$event = ['id' => 'e-1', 'rsvpEnabled' => true];

		$this->assertSame($event, $this->eligibility(event: $event)->answerableEvent('g-1', 'e-1', 'c-1', 'yes'));
		$this->assertNull($this->eligibility(event: $event)->answerableEvent('g-1', 'e-1', 'c-2', 'yes'), 'not for another child');
	}//end testAGuardianAnswersForTheirOwnChild()

	/**
	 * A learner answers for themselves only when the event lets learners answer.
	 *
	 * @return void
	 */
	public function testALearnerAnswersForThemselvesWhenTheEventAllowsIt(): void {
		$learners = ['id' => 'e-1', 'rsvpEnabled' => true, 'rsvpBy' => ['learner']];

		$this->assertSame($learners, $this->eligibility(event: $learners)->answerableEvent('c-1', 'e-1', 'c-1', 'no'));
		$this->assertNull($this->eligibility(event: ['id' => 'e-1', 'rsvpEnabled' => true])->answerableEvent('c-1', 'e-1', 'c-1', 'no'), 'guardians alone by default');
	}//end testALearnerAnswersForThemselvesWhenTheEventAllowsIt()

	/**
	 * An unknown response, a missing name, RSVP off or an unknown event is refused.
	 *
	 * @return void
	 */
	public function testAnIncompleteOrUnknownAnswerIsRefused(): void {
		$event = ['id' => 'e-1', 'rsvpEnabled' => true];

		$this->assertNull($this->eligibility(event: $event)->answerableEvent('g-1', 'e-1', 'c-1', 'perhaps'), 'unknown response');
		$this->assertNull($this->eligibility(event: $event)->answerableEvent('g-1', 'e-1', '', 'yes'), 'no child named');
		$this->assertNull($this->eligibility(event: $event)->answerableEvent('', 'e-1', 'c-1', 'yes'), 'no person named');
		$this->assertNull($this->eligibility(event: ['id' => 'e-1', 'rsvpEnabled' => false])->answerableEvent('g-1', 'e-1', 'c-1', 'yes'), 'RSVP off');
		$this->assertNull($this->eligibility(event: null)->answerableEvent('g-1', 'e-1', 'c-1', 'yes'), 'not their event');
	}//end testAnIncompleteOrUnknownAnswerIsRefused()
}//end class
