<?php

/**
 * Portaliq Poll Draft
 *
 * What a staff member submits to create a poll, carried as one value.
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
 * @spec openspec/specs/parent-polls/spec.md#requirement-a-poll-is-created-by-staff-addressed-to-one-audience-and-organisation
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service;

/**
 * The question, options, audience, organisation, close date and creator of a new poll.
 *
 * @spec openspec/specs/parent-polls/spec.md#requirement-a-poll-is-created-by-staff-addressed-to-one-audience-and-organisation
 */
final class PollDraft {

	/**
	 * What is being asked.
	 *
	 * @var string
	 */
	public string $question = '';

	/**
	 * Each `{id, label}`.
	 *
	 * @var array<int, array<string, string>>
	 */
	public array $options = [];

	/**
	 * Which portal audience this poll addresses.
	 *
	 * @var string
	 */
	public string $audience = '';

	/**
	 * The tenant this poll is addressed within.
	 *
	 * @var string
	 */
	public string $organisation = '';

	/**
	 * ISO 8601, or '' for no close date.
	 *
	 * @var string
	 */
	public string $closesAt = '';

	/**
	 * The calling staff member's Nextcloud uid.
	 *
	 * @var string
	 */
	public string $createdBy = '';
}//end class
