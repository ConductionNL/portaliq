<?php

/**
 * Event RSVP Service
 *
 * Upserts a guardian's RSVP for one child on one event: a second RSVP for
 * the same guardian+child+event UPDATES the existing record rather than
 * creating a second one. The generic contribution-contract writer's plain
 * merge-update cannot express "find the existing row by a compound key,
 * else create" — hence this dedicated service, the RSVP counterpart to the
 * sibling change's `NewsReadReceiptService`.
 *
 * @category Service
 * @package  OCA\Portaliq\Service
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

namespace OCA\Portaliq\Service;

use OCA\OpenRegister\Kernel\Contracts\Value\ObjectFindTarget;
use OCA\OpenRegister\Kernel\Contracts\Value\ObjectSaveOptions;
use OCA\Portaliq\Kernel\Contracts\EventRsvpServiceInterface;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-an-event-is-authored-per-school-group-or-child-with-guardian-rsvp
 */
class EventRsvpService implements EventRsvpServiceInterface {
	use ObjectRowNormaliser;
	use ObjectServiceLookup;
	use PagedObjectReads;

	/**
	 * Finds the event a person may answer for a child.
	 *
	 * @var EventRsvpEligibility
	 */
	private readonly EventRsvpEligibility $eligibility;

	/**
	 * Tells whether the sign-up deadline has passed.
	 *
	 * @var EventDeadline
	 */
	private readonly EventDeadline $deadline;

	private const OBJECT_SERVICE = 'OCA\\OpenRegister\\Service\\ObjectService';

	private const REGISTER = 'portaliq';

	private const SCHEMA = 'eventRsvp';

	public const REASON_FULL = 'event-full';

	public const REASON_CLOSED = 'signup-closed';

	public const REASON_SEATS = 'seats-invalid';

	/**
	 * Constructor.
	 *
	 * @param ContainerInterface $container For resolving OpenRegister services.
	 * @param EventFeedReader $feedReader Re-verifies the event is in the guardian's own audience.
	 * @param LoggerInterface $logger The logger.
	 */
	public function __construct(
		private readonly ContainerInterface $container,
		EventFeedReader $feedReader,
		private readonly LoggerInterface $logger,
	) {
		$this->eligibility = new EventRsvpEligibility(feedReader: $feedReader);
		$this->deadline    = new EventDeadline();
	}//end __construct()

	/**
	 * Upsert an RSVP. Returns false for EVERY failure shape (not found,
	 * not in audience, `rsvpEnabled` false, not the guardian's own child,
	 * invalid response, closed, full) — kept for callers that need no
	 * reason; the controller uses attempt().
	 *
	 * @param string   $subjectRef The answering person's own subjectRef.
	 * @param string   $eventId    The event id.
	 * @param string   $childRef   The child the RSVP is for.
	 * @param string   $response   One of `yes`, `no`, `maybe`.
	 * @param int|null $seats      The seats asked, when the event asks for seats.
	 *
	 * @return bool
	 *
	 * @spec openspec/specs/portaliq-cms/spec.md#requirement-an-event-is-authored-per-school-group-or-child-with-guardian-rsvp
	 */
	public function rsvp(string $subjectRef, string $eventId, string $childRef, string $response, ?int $seats = null): bool {
		$answer = new RsvpAnswer();
		$answer->subjectRef = $subjectRef;
		$answer->eventId = $eventId;
		$answer->childRef = $childRef;
		$answer->response = $response;
		$answer->seats = $seats;
		$reason = $this->attempt(answer: $answer);

		return $reason === null;
	}//end rsvp()

	/**
	 * Record one answer per child per event, whoever gave it: a guardian for
	 * her own child, or the learner herself when the event allows it. A later
	 * answer replaces the earlier one. With seats asked the answer carries
	 * 1 to the event's maximum, and one that would pass the event's capacity
	 * is refused. After the deadline every answer is refused.
	 *
	 * @param RsvpAnswer $answer The person, event, child, response, seats and moment.
	 *
	 * @return string|null Null when recorded, else one of the REASON_ constants.
	 *
	 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-pupil-may-answer-an-event-for-herself-with-the-number-of-seats
	 */
	public function attempt(RsvpAnswer $answer): ?string {
		$event = $this->answerableEventFor(answer: $answer);
		if ($event === null) {
			return self::REASON_NOT_FOUND;
		}

		if ($this->deadline->hasPassed(deadline: (string)($event['signupDeadline'] ?? ''), now: $answer->now) === true) {
			return self::REASON_CLOSED;
		}

		$objectService = $this->objectService();
		if ($objectService === null) {
			return self::REASON_NOT_FOUND;
		}

		return $this->record(objectService: $objectService, ask: ['event' => $event] + self::askOf(answer: $answer));
	}//end attempt()

	/**
	 * The event this answer is for, when the person may answer it for the child.
	 *
	 * @param RsvpAnswer $answer The person, event, child and response.
	 *
	 * @return array<string, mixed>|null The event, or null when it cannot be answered.
	 */
	private function answerableEventFor(RsvpAnswer $answer): ?array {
		return $this->eligibility->answerableEvent(
			subjectRef: $answer->subjectRef,
			eventId: $answer->eventId,
			childRef: $answer->childRef,
			response: $answer->response
		);
	}//end answerableEventFor()

	/**
	 * The answer's fields as the record step reads them.
	 *
	 * @param RsvpAnswer $answer The person, event, child, response and seats.
	 *
	 * @return array<string, mixed> The subjectRef, eventId, childRef, response and seats asked.
	 */
	private static function askOf(RsvpAnswer $answer): array {
		return [
			'subjectRef' => $answer->subjectRef,
			'eventId'    => $answer->eventId,
			'childRef'   => $answer->childRef,
			'response'   => $answer->response,
			'seats'      => $answer->seats,
		];
	}//end askOf()

	/**
	 * Record an answer to an event that is open: its seats, whether they fit,
	 * and the answer itself, replacing an earlier one.
	 *
	 * @param object               $objectService OpenRegister's ObjectService.
	 * @param array<string, mixed> $ask           The `event`, and the subjectRef, eventId, childRef, response and seats asked.
	 *
	 * @return string|null Null when recorded, else one of the REASON_ constants.
	 */
	private function record(object $objectService, array $ask): ?string {
		$asked = (new EventSeatRules())->seatsToRecord(event: $ask['event'], response: $ask['response'], seats: $ask['seats']);
		if ($asked === false) {
			return self::REASON_SEATS;
		}

		$existing = $this->findExistingRsvp(objectService: $objectService, eventId: $ask['eventId'], childRef: $ask['childRef']);
		$wanted   = ['eventId' => $ask['eventId'], 'response' => $ask['response'], 'asked' => $asked];
		if ($this->isFull(objectService: $objectService, request: ['event' => $ask['event'], 'answer' => $wanted, 'existing' => $existing]) === true) {
			return self::REASON_FULL;
		}

		if ($this->saveAnswer(objectService: $objectService, existing: $existing, answer: self::answerOf(ask: $ask, seats: $asked)) === false) {
			return self::REASON_NOT_FOUND;
		}

		return null;
	}//end record()

	/**
	 * The answer as it is stored.
	 *
	 * @param array<string, mixed> $ask   The subjectRef, eventId, childRef and response asked.
	 * @param mixed                $seats The seats to record.
	 *
	 * @return array<string, mixed>
	 */
	private static function answerOf(array $ask, mixed $seats): array {
		return [
			'subjectRef' => $ask['subjectRef'],
			'eventId'    => $ask['eventId'],
			'childRef'   => $ask['childRef'],
			'response'   => $ask['response'],
			'seats'      => $seats,
		];
	}//end answerOf()

	/**
	 * Whether a `yes` answer would overfill the event (any other answer never does).
	 *
	 * @param object               $objectService OpenRegister's ObjectService.
	 * @param array<string, mixed> $request       The `event`, the `answer` (eventId, response, asked seats) and the `existing` answer or null.
	 *
	 * @return bool
	 */
	private function isFull(object $objectService, array $request): bool {
		$answer = $request['answer'];
		if ($answer['response'] !== 'yes') {
			return false;
		}

		return $this->passesCapacity(
			objectService: $objectService,
			event: $request['event'],
			eventId: $answer['eventId'],
			asked: $answer['asked'],
			existing: $request['existing']
		);
	}//end isFull()

	/**
	 * Write the answer, over the existing one when there is one.
	 *
	 * @param object                    $objectService OpenRegister's ObjectService.
	 * @param array<string, mixed>|null $existing      The child's existing answer, or null.
	 * @param array<string, mixed>      $answer        The `subjectRef`, `eventId`, `childRef`, `response` and `seats` to record.
	 *
	 * @return bool False when the save failed.
	 */
	private function saveAnswer(object $objectService, ?array $existing, array $answer): bool {
		$existingId = null;
		if ($existing !== null) {
			$existingId = $this->rowId(row: $existing);
		}

		$object = [
			'eventRef' => $answer['eventId'],
			'guardianRef' => $answer['subjectRef'],
			'childRef' => $answer['childRef'],
			'response' => $answer['response'],
			'respondedAt' => gmdate('c'),
		];
		if ($answer['seats'] !== null) {
			$object['seats'] = $answer['seats'];
		}

		try {
			$objectService->saveObject(
				object: $object,
				options: new ObjectSaveOptions(
					target: new ObjectFindTarget(register: self::REGISTER, schema: self::SCHEMA),
					uuid: $existingId
				),
				_rbac: false,
				_multitenancy: false
			);
		} catch (Throwable $e) {
			$this->logger->warning('Portaliq: event RSVP save failed', ['reason' => $e->getMessage()]);
			return false;
		}

		return true;
	}//end saveAnswer()

	/**
	 * Whether this answer would take the event past its capacity. The
	 * child's own earlier answer does not count against her new one.
	 *
	 * @param object               $objectService OpenRegister's ObjectService.
	 * @param array<string, mixed> $event         The event.
	 * @param string               $eventId       The event id.
	 * @param int|null             $asked         The seats this answer takes; null counts one per answer.
	 * @param array|null           $existing      The child's earlier answer.
	 *
	 * @return bool
	 */
	private function passesCapacity(object $objectService, array $event, string $eventId, ?int $asked, ?array $existing): bool {
		$capacity = (int)($event['capacity'] ?? 0);
		if ($capacity < 1) {
			return false;
		}

		$taken = $this->seatsOfOthers(objectService: $objectService, eventId: $eventId, asked: $asked, existing: $existing);

		return ($taken + ($asked ?? 1)) > $capacity;
	}//end passesCapacity()

	/**
	 * The seats the event's other yes answers take; the child's own earlier
	 * answer is not counted.
	 *
	 * @param object     $objectService OpenRegister's ObjectService.
	 * @param string     $eventId       The event id.
	 * @param int|null   $asked         The seats this answer takes; null counts one per answer.
	 * @param array|null $existing      The child's earlier answer.
	 *
	 * @return int
	 */
	private function seatsOfOthers(object $objectService, string $eventId, int|null $asked, array|null $existing): int {
		$taken = 0;
		foreach ($this->answersOf(objectService: $objectService, eventId: $eventId) as $row) {
			if ($existing !== null && $this->rowId(row: $row) === $this->rowId(row: $existing)) {
				continue;
			}

			if ((string)($row['response'] ?? '') !== 'yes') {
				continue;
			}

			$taken += $this->rowSeats(row: $row, asked: $asked);
		}

		return $taken;
	}//end seatsOfOthers()

	/**
	 * The seats one yes answer takes: its own seats when seats are asked, else one.
	 *
	 * @param array<string, mixed> $row   The answer.
	 * @param int|null             $asked The seats this answer takes; null counts one per answer.
	 *
	 * @return int
	 */
	private function rowSeats(array $row, int|null $asked): int {
		$rowSeats = 1;
		if ($asked !== null) {
			$rowSeats = max(1, (int)($row['seats'] ?? 1));
		}

		return $rowSeats;
	}//end rowSeats()

	/**
	 * The seats taken on an event: the seats of every yes, or one per yes
	 * when the answers carry none.
	 *
	 * @param array<int, array<string, mixed>> $answers The event's answers.
	 *
	 * @return int
	 *
	 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-pupil-may-answer-an-event-for-herself-with-the-number-of-seats
	 */
	public static function seatsTaken(array $answers): int {
		$taken = 0;
		foreach ($answers as $row) {
			if ((string)($row['response'] ?? '') === 'yes') {
				$taken += max(1, (int)($row['seats'] ?? 1));
			}
		}

		return $taken;
	}//end seatsTaken()

	/**
	 * Every answer on one event.
	 *
	 * @param object $objectService OpenRegister's ObjectService.
	 * @param string $eventId       The event id.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function answersOf(object $objectService, string $eventId): array {
		$rows = $this->everyAnswer(objectService: $objectService, eventId: $eventId);
		if (is_array($rows) === false) {
			return [];
		}

		return $this->answersFor(rows: $rows, eventId: $eventId);
	}//end answersOf()

	/**
	 * Every stored answer on one event, read page by page; [] when the read
	 * fails, which is logged.
	 *
	 * @param object $objectService OpenRegister's ObjectService.
	 * @param string $eventId       The event id.
	 *
	 * @return mixed What the read returned.
	 */
	private function everyAnswer(object $objectService, string $eventId): mixed {
		try {
			return $this->readEveryPage(objectService: $objectService, register: self::REGISTER, schema: self::SCHEMA, filters: ['eventRef' => $eventId]);
		} catch (Throwable $e) {
			$this->logger->warning('Portaliq: event RSVP count failed', ['reason' => $e->getMessage()]);
			return [];
		}
	}//end everyAnswer()

	/**
	 * The rows that are answers on this event, as arrays.
	 *
	 * @param array<int|string, mixed> $rows    The rows read.
	 * @param string                   $eventId The event id.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function answersFor(array $rows, string $eventId): array {
		$out = [];
		foreach ($rows as $row) {
			$row = $this->normalise(row: $row);
			if ($row !== null && (string)($row['eventRef'] ?? '') === $eventId) {
				$out[] = $row;
			}
		}

		return $out;
	}//end answersFor()

	/**
	 * The existing answer for this child on this event, whoever gave it.
	 *
	 * @param object $objectService OpenRegister's ObjectService.
	 * @param string $eventId       The event id.
	 * @param string $childRef      The child.
	 *
	 * @return array<string, mixed>|null
	 */
	private function findExistingRsvp(object $objectService, string $eventId, string $childRef): ?array {
		foreach ($this->answersOf(objectService: $objectService, eventId: $eventId) as $row) {
			if ((string)($row['childRef'] ?? '') === $childRef) {
				return $row;
			}
		}

		return null;
	}//end findExistingRsvp()

	/**
	 * The row's id/uuid, from a flat property or its `@self` envelope.
	 *
	 * @param array<string, mixed> $row The row.
	 *
	 * @return string|null
	 */
	private function rowId(array $row): ?string {
		if (isset($row['id']) === true) {
			return (string)$row['id'];
		}

		if (isset($row['uuid']) === true) {
			return (string)$row['uuid'];
		}

		return $this->envelopeId(envelope: ($row['@self'] ?? []));
	}//end rowId()

	/**
	 * The id, else the uuid, of a row's `@self` envelope, or null.
	 *
	 * @param mixed $envelope The `@self` envelope.
	 *
	 * @return string|null
	 */
	private function envelopeId(mixed $envelope): ?string {
		if (is_array($envelope) === false || (isset($envelope['id']) === false && isset($envelope['uuid']) === false)) {
			return null;
		}

		return (string)($envelope['id'] ?? $envelope['uuid']);
	}//end envelopeId()
}//end class
