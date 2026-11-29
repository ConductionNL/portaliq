<?php

/**
 * Event Feed Reader
 *
 * Guardian-facing read path for `event` objects — mirrors
 * `NewsFeedReader` from the sibling `news-and-newsletter-authoring` change
 * exactly (same 3-way targeting shape, same reason a dedicated reader is
 * used instead of the generic `portal-contribution-contract` engine). Each
 * returned event is annotated with the CALLING guardian's own RSVP, never
 * another guardian's.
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
 * @spec openspec/changes/archive/2026-09-28-events-and-signups/design.md#architecture-overview
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service;

use OCA\Portaliq\Kernel\Contracts\EventFeedReaderInterface;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;

/**
 * @spec openspec/changes/archive/2026-09-28-events-and-signups/design.md#architecture-overview
 *
 * @SuppressWarnings(PHPMD.StaticAccess) -- NewsAudienceMatcher::matches() is
 * deliberately the ONE stateless match predicate every caller shares (see
 * the sibling news-and-newsletter-authoring change), so the two features'
 * audience rules can never fork.
 */
class EventFeedReader implements EventFeedReaderInterface {
	use ObjectRowNormaliser;
	use ObjectServiceLookup;
	use PagedObjectReads;
	use NormalisedRowReads;

	private const OBJECT_SERVICE = 'OCA\\OpenRegister\\Service\\ObjectService';

	private const REGISTER = 'portaliq';

	/**
	 * The warning logged when a read fails.
	 */
	private const READ_FAILED = 'Portaliq: event feed read failed';

	/**
	 * Constructor.
	 *
	 * @param ContainerInterface $container For resolving OpenRegister services.
	 * @param GuardianAudienceFixtureReader $audienceReader Resolves the guardian's own audience.
	 * @param LoggerInterface $logger The logger.
	 * @param LeafLearnerAudienceReader|null $learnerAudience A pupil's own school and groups, for a subject with no guardian audience.
	 */
	public function __construct(
		private readonly ContainerInterface $container,
		private readonly GuardianAudienceFixtureReader $audienceReader,
		private readonly LoggerInterface $logger,
		private readonly ?LeafLearnerAudienceReader $learnerAudience=null,
	) {
	}//end __construct()

	/**
	 * The audience events are matched against: the guardian's own, else,
	 * for a subject that reaches no school, group or child as a guardian,
	 * the pupil's own school and groups. Only the event feed reads the
	 * pupil's audience; news, activities and group threads keep the
	 * guardian's.
	 *
	 * @param string $subjectRef The subject's own subjectRef.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/changes/archive/2026-11-29-event-sign-up-by-a-pupil-with-seats/specs/portaliq-cms/spec.md#requirement-a-pupils-own-school-and-groups-decide-which-events-reach-her
	 */
	private function eventAudience(string $subjectRef): array {
		$audience = $this->audienceReader->resolveAudience(subjectRef: $subjectRef);
		$reachesNothing = (($audience['schoolRef'] ?? '') === '' && ($audience['groupRefs'] ?? []) === [] && ($audience['childRefs'] ?? []) === []);
		if ($reachesNothing === false || $this->learnerAudience === null) {
			return $audience;
		}

		return ($this->learnerAudience->resolveAudience(subjectRef: $subjectRef) ?? $audience);
	}//end eventAudience()

	/**
	 * Every PUBLISHED `event` in the calling guardian's own resolved
	 * audience, each carrying `myRsvp` (the guardian's own response, or null).
	 *
	 * @param string $subjectRef The guardian's own subjectRef.
	 *
	 * @return array<int, array<string, mixed>>
	 *
	 * @spec openspec/specs/portaliq-cms/spec.md#requirement-an-event-is-authored-per-school-group-or-child-with-guardian-rsvp
	 * @spec openspec/changes/archive/2026-11-29-event-sign-up-by-a-pupil-with-seats/specs/portaliq-cms/spec.md#requirement-a-pupils-own-school-and-groups-decide-which-events-reach-her
	 */
	public function feedFor(string $subjectRef): array {
		$audience = $this->eventAudience(subjectRef: $subjectRef);
		$rows = $this->findAll(schema: 'schoolEvent', filters: ['status' => 'published']);
		$rsvps = $this->findAll(schema: 'eventRsvp', filters: ['guardianRef' => $subjectRef]);
		// The learner herself sees the answer given for her, by whoever gave it.
		$own = $this->findAll(schema: 'eventRsvp', filters: ['childRef' => $subjectRef]);
		$run = new EventFeedRun(subjectRef: $subjectRef, rsvps: array_merge($rsvps, $own));

		$matched = [];
		foreach ($rows as $row) {
			if ($this->isListedEvent(row: $row, audience: $audience) === true) {
				$matched[] = $this->withRsvpState(run: $run, row: $row);
			}
		}

		return $matched;
	}//end feedFor()

	/**
	 * Whether an event is published and reaches the audience.
	 *
	 * @param array<string, mixed> $row      The event.
	 * @param array<string, mixed> $audience The guardian's resolved audience.
	 *
	 * @return bool
	 */
	private function isListedEvent(array $row, array $audience): bool {
		return ($row['status'] ?? '') === 'published' && NewsAudienceMatcher::reaches(row: $row, audience: $audience) === true;
	}//end isListedEvent()

	/**
	 * The event with the guardian's own RSVP, whether the caller may answer
	 * for herself (with the answer given for her) and, when it asks for
	 * seats, the seats taken.
	 *
	 * @param EventFeedRun         $run The feed.
	 * @param array<string, mixed> $row The event.
	 *
	 * @return array<string, mixed>
	 */
	private function withRsvpState(EventFeedRun $run, array $row): array {
		$row['myRsvp'] = $this->myRsvp(eventId: $this->rowId(row: $row), subjectRef: $run->subjectRef, rsvps: $run->rsvps);
		$row['mayAnswerSelf'] = EventRsvpEligibility::learnersMayAnswer(event: $row);
		if ($row['mayAnswerSelf'] === true) {
			// The site answers for her under her own reference.
			$row['selfRef']   = $run->subjectRef;
			$row['ownAnswer'] = $this->ownAnswer(eventId: $this->rowId(row: $row), subjectRef: $run->subjectRef, rsvps: $run->rsvps);
		}

		if (($row['askSeats'] ?? false) === true) {
			$row['seatsTaken'] = EventRsvpService::seatsTaken(answers: $this->answersTo(run: $run, eventId: $this->rowId(row: $row)));
		}

		return $row;
	}//end withRsvpState()

	/**
	 * Every RSVP to one event, read once per feed.
	 *
	 * @param EventFeedRun $run     The feed.
	 * @param string       $eventId The event id.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function answersTo(EventFeedRun $run, string $eventId): array {
		if ($run->everyRsvp === null) {
			$run->everyRsvp = $this->findAll(schema: 'eventRsvp');
		}

		return array_values(
			array_filter(
				$run->everyRsvp,
				fn (array $rsvp): bool => (string)($rsvp['eventRef'] ?? '') === $eventId
			)
		);
	}//end answersTo()

	/**
	 * One `event` by id, scoped to the calling guardian's own audience.
	 * Returns null for EVERY failure shape — an identical null in each case.
	 *
	 * @param string $subjectRef The guardian's own subjectRef.
	 * @param string $id The event id.
	 *
	 * @return array<string, mixed>|null
	 *
	 * @spec openspec/changes/archive/2026-09-28-events-and-signups/design.md#api-design
	 * @spec openspec/changes/archive/2026-11-29-event-sign-up-by-a-pupil-with-seats/specs/portaliq-cms/spec.md#requirement-a-pupils-own-school-and-groups-decide-which-events-reach-her
	 */
	public function readOwnEvent(string $subjectRef, string $id): ?array {
		if ($id === '') {
			return null;
		}

		$audience = $this->eventAudience(subjectRef: $subjectRef);
		$rows = $this->findAll(schema: 'schoolEvent', filters: ['status' => 'published']);

		$row = $this->eventById(rows: $rows, id: $id);
		if ($row === null || $this->isListedEvent(row: $row, audience: $audience) === false) {
			return null;
		}

		return $row;
	}//end readOwnEvent()

	/**
	 * The first event with the id, or null.
	 *
	 * @param array<int, array<string, mixed>> $rows The events.
	 * @param string                           $id   The event id.
	 *
	 * @return array<string, mixed>|null
	 */
	private function eventById(array $rows, string $id): ?array {
		foreach ($rows as $row) {
			if ($this->rowId(row: $row) === $id) {
				return $row;
			}
		}

		return null;
	}//end eventById()

	/**
	 * Whether a child is one of the guardian's own children, so an RSVP or a
	 * sign-up can only ever be made for the guardian's own child.
	 *
	 * @param string $subjectRef The guardian's own subjectRef.
	 * @param string $childRef The child.
	 *
	 * @return bool
	 *
	 * @spec openspec/specs/portaliq-cms/spec.md#requirement-an-event-is-authored-per-school-group-or-child-with-guardian-rsvp
	 */
	public function isOwnChild(string $subjectRef, string $childRef): bool {
		if ($subjectRef === '' || $childRef === '') {
			return false;
		}

		$audience = $this->audienceReader->resolveAudience(subjectRef: $subjectRef);
		return in_array($childRef, $audience['childRefs'], true);
	}//end isOwnChild()

	/**
	 * The answer given for the calling person herself, by whoever gave it,
	 * or null.
	 *
	 * @param string                           $eventId    The event id.
	 * @param string                           $subjectRef The calling person.
	 * @param array<int, array<string, mixed>> $rsvps      The RSVPs given by or for them.
	 *
	 * @return array{response: string, seats: int|null}|null
	 *
	 * @spec openspec/changes/archive/2026-11-29-event-sign-up-by-a-pupil-with-seats/specs/portaliq-cms/spec.md#requirement-a-pupil-may-answer-an-event-for-herself-with-the-number-of-seats
	 */
	private function ownAnswer(string $eventId, string $subjectRef, array $rsvps): ?array {
		foreach ($rsvps as $rsvp) {
			if ((string)($rsvp['eventRef'] ?? '') === $eventId && (string)($rsvp['childRef'] ?? '') === $subjectRef) {
				$seats = null;
				if (is_int($rsvp['seats'] ?? null) === true) {
					$seats = $rsvp['seats'];
				}

				return ['response' => (string)($rsvp['response'] ?? ''), 'seats' => $seats];
			}
		}

		return null;
	}//end ownAnswer()

	/**
	 * The guardian's own RSVP response for one event, or null.
	 *
	 * @param string $eventId The event id.
	 * @param string $subjectRef The guardian's own subjectRef.
	 * @param array<int, array<string, mixed>> $rsvps Every fetched RSVP row.
	 *
	 * @return string|null
	 */
	private function myRsvp(string $eventId, string $subjectRef, array $rsvps): ?string {
		foreach ($rsvps as $rsvp) {
			if ((string)($rsvp['eventRef'] ?? '') === $eventId && (string)($rsvp['guardianRef'] ?? '') === $subjectRef) {
				return (string)($rsvp['response'] ?? null);
			}
		}

		return null;
	}//end myRsvp()
}//end class
