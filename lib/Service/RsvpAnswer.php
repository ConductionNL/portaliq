<?php

/**
 * Portaliq Rsvp Answer
 *
 * One answer to an event, as submitted.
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
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-pupil-may-answer-an-event-for-herself-with-the-number-of-seats
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service;

/**
 * The person, event, child, response, seats and moment of one event answer.
 *
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-pupil-may-answer-an-event-for-herself-with-the-number-of-seats
 */
final class RsvpAnswer {
	/**
	 * The answering person's own subjectRef.
	 *
	 * @var string
	 */
	public string $subjectRef = '';

	/**
	 * The event id.
	 *
	 * @var string
	 */
	public string $eventId = '';

	/**
	 * The child the answer is for.
	 *
	 * @var string
	 */
	public string $childRef = '';

	/**
	 * One of `yes`, `no`, `maybe`.
	 *
	 * @var string
	 */
	public string $response = '';

	/**
	 * The seats asked, when the event asks for seats.
	 *
	 * @var int|null
	 */
	public ?int $seats = null;

	/**
	 * The moment, ISO 8601; defaults to the clock.
	 *
	 * @var string|null
	 */
	public ?string $now = null;
}//end class
