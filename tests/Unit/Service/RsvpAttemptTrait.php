<?php

/**
 * Answers an event through an RsvpAnswer built from loose arguments.
 *
 * @category Test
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
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service;

use OCA\Portaliq\Service\EventRsvpService;
use OCA\Portaliq\Service\RsvpAnswer;

trait RsvpAttemptTrait {

	/**
	 * Answer an event as the given person.
	 *
	 * @param EventRsvpService $service    The service under test.
	 * @param string           $subjectRef The answering person's subjectRef.
	 * @param string           $eventId    The event id.
	 * @param string           $childRef   The child the answer is for.
	 * @param string           $response   `yes`, `no` or `maybe`.
	 * @param int|null         $seats      The seats asked.
	 * @param string|null      $now        The moment, ISO 8601.
	 *
	 * @return string|null Null when recorded, else a REASON_ constant.
	 */
	private function answerEvent(
		EventRsvpService $service,
		string $subjectRef,
		string $eventId,
		string $childRef,
		string $response,
		?int $seats = null,
		?string $now = null,
	): ?string {
		$answer = new RsvpAnswer();
		$answer->subjectRef = $subjectRef;
		$answer->eventId = $eventId;
		$answer->childRef = $childRef;
		$answer->response = $response;
		$answer->seats = $seats;
		$answer->now = $now;

		return $service->attempt(answer: $answer);
	}//end answerEvent()
}//end trait
