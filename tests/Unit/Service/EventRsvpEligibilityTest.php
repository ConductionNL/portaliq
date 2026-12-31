<?php

/**
 * EventRsvpEligibility: who may answer an event, for whom, and with what.
 *
 * @category Tests
 * @package  OCA\Portaliq\Tests\Unit\Service
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @link https://conduction.nl
 *
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-an-event-is-authored-per-school-group-or-child-with-guardian-rsvp
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service;

use OCA\Portaliq\Service\EventFeedReader;
use OCA\Portaliq\Service\EventRsvpEligibility;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The RSVP eligibility check.
 */
class EventRsvpEligibilityTest extends TestCase {
	/**
	 * The check over a feed reader that returns the given event and child answer.
	 *
	 * @param array<string, mixed>|null $event      The event the reader returns.
	 * @param bool                      $isOwnChild Whether the child is the person's own.
	 *
	 * @return EventRsvpEligibility
	 */
	private function eligibility(?array $event, bool $isOwnChild=false): EventRsvpEligibility {
		$reader = $this->createMock(originalClassName: EventFeedReader::class);
		$reader->method('readOwnEvent')->willReturn($event);
		$reader->method('isOwnChild')->willReturn($isOwnChild);
		return new EventRsvpEligibility(feedReader: $reader);
	}//end eligibility()

	/**
	 * A guardian of the child may answer an event that has RSVP on.
	 *
	 * @return void
	 */
	public function testGuardianMayAnswerForOwnChild(): void {
		$event = ['id' => 'e1', 'rsvpEnabled' => true];
		$result = $this->eligibility(event: $event, isOwnChild: true)->answerableEvent('guardian-1', 'e1', 'child-1', 'yes');
		$this->assertSame(expected: $event, actual: $result);
	}//end testGuardianMayAnswerForOwnChild()

	/**
	 * A person who is not the child's guardian gets nothing.
	 *
	 * @return void
	 */
	public function testStrangerMayNotAnswerForAChild(): void {
		$event = ['id' => 'e1', 'rsvpEnabled' => true];
		$this->assertNull(actual: $this->eligibility(event: $event, isOwnChild: false)->answerableEvent('other', 'e1', 'child-1', 'yes'));
	}//end testStrangerMayNotAnswerForAChild()

	/**
	 * A learner may answer for herself only when the event lets learners answer.
	 *
	 * @return void
	 */
	public function testLearnerAnswersForHerselfOnlyWhenAllowed(): void {
		$allowed = ['id' => 'e1', 'rsvpEnabled' => true, 'rsvpBy' => ['learner']];
		$this->assertSame(expected: $allowed, actual: $this->eligibility(event: $allowed)->answerableEvent('pupil', 'e1', 'pupil', 'maybe'));

		$guardiansOnly = ['id' => 'e1', 'rsvpEnabled' => true];
		$this->assertNull(actual: $this->eligibility(event: $guardiansOnly)->answerableEvent('pupil', 'e1', 'pupil', 'maybe'));
	}//end testLearnerAnswersForHerselfOnlyWhenAllowed()

	/**
	 * A guardian is refused when the event only lets learners answer.
	 *
	 * @return void
	 */
	public function testGuardianIsRefusedWhenOnlyLearnersMayAnswer(): void {
		$event = ['id' => 'e1', 'rsvpEnabled' => true, 'rsvpBy' => ['learner']];
		$this->assertNull(actual: $this->eligibility(event: $event, isOwnChild: true)->answerableEvent('guardian-1', 'e1', 'child-1', 'yes'));
	}//end testGuardianIsRefusedWhenOnlyLearnersMayAnswer()

	/**
	 * An unknown event, or one with RSVP off, is not answerable.
	 *
	 * @return void
	 */
	public function testMissingEventOrRsvpOffIsNotAnswerable(): void {
		$this->assertNull(actual: $this->eligibility(event: null, isOwnChild: true)->answerableEvent('g', 'e1', 'c', 'yes'));
		$this->assertNull(actual: $this->eligibility(event: ['rsvpEnabled' => false], isOwnChild: true)->answerableEvent('g', 'e1', 'c', 'yes'));
		$this->assertNull(actual: $this->eligibility(event: [], isOwnChild: true)->answerableEvent('g', 'e1', 'c', 'yes'));
	}//end testMissingEventOrRsvpOffIsNotAnswerable()

	/**
	 * An unknown response or a missing reference is refused before the feed is read.
	 *
	 * @param string $subjectRef The person.
	 * @param string $eventId    The event.
	 * @param string $childRef   The child.
	 * @param string $response   The response.
	 *
	 * @return void
	 */
	#[DataProvider('refusedInputs')]
	public function testBadInputIsRefusedWithoutReadingTheFeed(string $subjectRef, string $eventId, string $childRef, string $response): void {
		$reader = $this->createMock(originalClassName: EventFeedReader::class);
		$reader->expects(self::never())->method('readOwnEvent');
		$check = new EventRsvpEligibility(feedReader: $reader);
		$this->assertNull(actual: $check->answerableEvent($subjectRef, $eventId, $childRef, $response));
	}//end testBadInputIsRefusedWithoutReadingTheFeed()

	/**
	 * Inputs that must be refused.
	 *
	 * @return array<string, array<int, string>>
	 */
	public static function refusedInputs(): array {
		return [
			'unknown response' => ['g', 'e1', 'c', 'attending'],
			'empty response' => ['g', 'e1', 'c', ''],
			'no person' => ['', 'e1', 'c', 'yes'],
			'no event' => ['g', '', 'c', 'yes'],
			'no child' => ['g', 'e1', '', 'yes'],
		];
	}//end refusedInputs()

	/**
	 * The answerers are the event's rsvpBy strings, or guardians when it names none.
	 *
	 * @return void
	 */
	public function testAnswerersFallBackToGuardians(): void {
		$this->assertSame(expected: ['guardian'], actual: EventRsvpEligibility::answerersOf([]));
		$this->assertSame(expected: ['guardian'], actual: EventRsvpEligibility::answerersOf(['rsvpBy' => []]));
		$this->assertSame(expected: ['guardian'], actual: EventRsvpEligibility::answerersOf(['rsvpBy' => 'learner']));
		$this->assertSame(expected: ['learner', 'guardian'], actual: EventRsvpEligibility::answerersOf(['rsvpBy' => ['learner', 5, 'guardian']]));
	}//end testAnswerersFallBackToGuardians()

	/**
	 * Learners may answer only with RSVP on and learner in rsvpBy.
	 *
	 * @return void
	 */
	public function testLearnersMayAnswer(): void {
		$this->assertTrue(condition: EventRsvpEligibility::learnersMayAnswer(['rsvpEnabled' => true, 'rsvpBy' => ['learner']]));
		$this->assertFalse(condition: EventRsvpEligibility::learnersMayAnswer(['rsvpEnabled' => false, 'rsvpBy' => ['learner']]));
		$this->assertFalse(condition: EventRsvpEligibility::learnersMayAnswer(['rsvpEnabled' => true]));
	}//end testLearnersMayAnswer()
}//end class
