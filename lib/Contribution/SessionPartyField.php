<?php

/**
 * Session Party Field
 *
 * The field a create action names in `partyField` holds the party the
 * session files for: the company of an eHerkenning sign-in that carries its
 * KVK number (`kvk:<8 digits>`), else the signed-in person
 * (`subject:<subjectRef>`). The server writes it, over anything the client
 * sent, so a case app can list a company's cases by party and a mandate can
 * reach them (dossiq `site-business-and-authorisation` D2).
 *
 * @category Contribution
 * @package  OCA\Portaliq\Contribution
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
 * @spec openspec/changes/archive/2026-12-04-session-party-reaches-the-case-app/tasks.md#1
 */

declare(strict_types=1);

namespace OCA\Portaliq\Contribution;

use OCA\Portaliq\Service\Identity\MandateParties;
use OCA\Portaliq\Service\Intake\DestinationMapping;

/**
 * Stamps the session's party into the field a create action names.
 *
 * @spec openspec/changes/archive/2026-12-04-session-party-reaches-the-case-app/tasks.md#1
 */
final class SessionPartyField {

	/**
	 * The action key naming the field the server stamps with the session's party.
	 *
	 * @var string
	 */
	public const KEY = 'partyField';

	/**
	 * A field name the stamp may write: a plain property name, never a path.
	 *
	 * @var string
	 */
	private const FIELD_NAME = '/^[A-Za-z_][A-Za-z0-9_]*$/';

	/**
	 * The body with the session's party in the field the action names.
	 *
	 * An action that names no field, or a name that is not a plain property
	 * name, leaves the body as it is. Without a party (an anonymous create)
	 * the field is dropped, so a client never chooses whose it is.
	 *
	 * @param array<string, mixed> $action  The create action.
	 * @param array<string, mixed> $subject The session, or [] when anonymous.
	 * @param array<string, mixed> $data    The body.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-create-action-may-name-the-field-that-holds-the-sessions-party
	 */
	public function stamp(array $action, array $subject, array $data): array {
		$field = ($action[self::KEY] ?? null);
		if (is_string($field) === false || preg_match(self::FIELD_NAME, $field) !== 1) {
			return $data;
		}

		$party = $this->partyOf(subject: $subject);
		if ($party === '') {
			unset($data[$field]);
			return $data;
		}

		$data[$field] = $party;

		return $data;
	}//end stamp()

	/**
	 * The session's party as the server value a form binding's
	 * `destination.partyField` reads (DestinationMapping::SESSION_PARTY);
	 * nothing without a session. A desk employee filling in for an applicant
	 * reaches here without one: the employee is not the party.
	 *
	 * @param array<string, mixed>|null $subject The signed-in subject, if any.
	 *
	 * @return array<string, string>
	 *
	 * @spec openspec/specs/portal-intake-form/spec.md#requirement-a-binding-may-name-the-field-that-holds-the-sessions-party
	 */
	public function serverValue(?array $subject): array {
		$party = $this->partyOf(subject: ($subject ?? []));
		if ($party === '') {
			return [];
		}

		return [DestinationMapping::SESSION_PARTY => $party];
	}//end serverValue()

	/**
	 * The party a session files for, or '' without one.
	 *
	 * An eHerkenning session without its company's number files as the person
	 * who signed in, so no company mandate reaches what it files.
	 *
	 * @param array<string, mixed> $subject The session, or [].
	 *
	 * @return string `kvk:<8 digits>`, `subject:<ref>` or ''.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-create-action-may-name-the-field-that-holds-the-sessions-party
	 */
	public function partyOf(array $subject): string {
		$party = (new MandateParties())->partyOf(subject: $subject);
		if ($party !== null) {
			return $party;
		}

		$ref = trim((string)($subject['subjectRef'] ?? ''));
		if ($ref === '') {
			return '';
		}

		return 'subject:' . $ref;
	}//end partyOf()
}//end class
