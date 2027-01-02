<?php

/**
 * Portaliq Own Sessions
 *
 * The signed-in person's own live sessions, for "Inloggen en veiligheid" on
 * Mijn gegevens (board zuidwaard/PtAccount): where they are signed in, signing
 * one device out, and signing out everywhere. Only rows whose subject is the
 * caller's are read or revoked; the id the page sends back is checked against
 * that list, never trusted.
 *
 * @category Service
 * @package  OCA\Portaliq\Service\Session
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
 * @spec openspec/changes/archive/2026-12-05-sign-out-on-a-device/tasks.md#2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Session;

use DateTimeImmutable;
use OCA\Portaliq\Kernel\Contracts\OwnSessionsInterface;
use OCA\Portaliq\Kernel\Contracts\PortalSessionServiceInterface;
use OCA\Portaliq\Service\PortalObjectReader;
use OCA\Portaliq\Service\PortalSessionService;
use OCA\Portaliq\Service\RowIdLookup;
use Throwable;

/**
 * Lists and signs out the caller's own sessions.
 *
 * @spec openspec/changes/archive/2026-12-05-sign-out-on-a-device/specs/portal-ways-in/spec.md#requirement-a-resident-sees-where-they-are-signed-in-and-signs-a-device-out-req-iwi-015
 */
final class OwnSessions implements OwnSessionsInterface {

	/**
	 * The most session rows one person's list reads.
	 */
	private const PAGE = 200;

	/**
	 * Constructor.
	 *
	 * @param PortalObjectReader            $reader   Reads the session rows.
	 * @param PortalSessionServiceInterface $sessions Revokes a session (recorded as `logout`).
	 */
	public function __construct(
		private readonly PortalObjectReader $reader,
		private readonly PortalSessionServiceInterface $sessions,
	) {
	}//end __construct()

	/**
	 * The person's live sessions, this one first, then the most recently used.
	 *
	 * @param array<string, mixed> $subject The resolved session.
	 *
	 * @return array<int, array{id: string, device: array<string, string>, lastActive: string, signedIn: string, current: bool, way: string}>|null
	 *
	 * @spec openspec/changes/archive/2026-12-05-sign-out-on-a-device/specs/portal-ways-in/spec.md#requirement-a-resident-sees-where-they-are-signed-in-and-signs-a-device-out-req-iwi-015
	 */
	public function listFor(array $subject): ?array {
		$rows = $this->liveRows(subject: $subject);
		if ($rows === null) {
			return null;
		}

		$jti  = (string)($subject['jti'] ?? '');
		$list = [];
		foreach ($rows as $row) {
			$list[] = [
				'id'         => $row['id'],
				'device'     => $this->deviceOf(row: $row['row']),
				'lastActive' => (string)($row['row']['issuedAt'] ?? ''),
				'signedIn'   => (string)($row['row']['authTime'] ?? ($row['row']['issuedAt'] ?? '')),
				'current'    => ($jti !== '' && ($row['row']['jti'] ?? null) === $jti),
				'way'        => (string)($row['row']['way'] ?? ''),
			];
		}

		usort(
			$list,
			static fn (array $a, array $b): int => [$b['current'], $b['lastActive']] <=> [$a['current'], $a['lastActive']]
		);

		return $list;
	}//end listFor()

	/**
	 * Sign one of the person's own live sessions out.
	 *
	 * @param array<string, mixed> $subject The resolved session.
	 * @param string               $id      The session's id from listFor().
	 *
	 * @return bool False when no live session of theirs has that id.
	 *
	 * @spec openspec/changes/archive/2026-12-05-sign-out-on-a-device/specs/portal-ways-in/spec.md#requirement-a-resident-sees-where-they-are-signed-in-and-signs-a-device-out-req-iwi-015
	 */
	public function signOut(array $subject, string $id): bool {
		if ($id === '') {
			return false;
		}

		foreach ($this->liveRows(subject: $subject) ?? [] as $row) {
			if ($row['id'] === $id) {
				return $this->sessions->revoke(jti: (string)($row['row']['jti'] ?? ''));
			}
		}

		return false;
	}//end signOut()

	/**
	 * Sign every live session of the person out, this one last.
	 *
	 * @param array<string, mixed> $subject The resolved session.
	 *
	 * @return array{revoked: int, complete: bool}
	 *
	 * @spec openspec/changes/archive/2026-12-05-sign-out-on-a-device/specs/portal-ways-in/spec.md#requirement-a-resident-sees-where-they-are-signed-in-and-signs-a-device-out-req-iwi-015
	 */
	public function signOutEverywhere(array $subject): array {
		$rows = $this->liveRows(subject: $subject);
		if ($rows === null) {
			return ['revoked' => 0, 'complete' => false];
		}

		$jti  = (string)($subject['jti'] ?? '');
		$jtis = [];
		foreach ($rows as $row) {
			$rowJti = (string)($row['row']['jti'] ?? '');
			if ($rowJti !== '' && $rowJti !== $jti) {
				$jtis[] = $rowJti;
			}
		}

		// This session last, so a failure part-way leaves them signed in here
		// to try again.
		if ($jti !== '') {
			$jtis[] = $jti;
		}

		$revoked = 0;
		foreach ($jtis as $one) {
			if ($this->sessions->revoke(jti: $one) === true) {
				$revoked++;
			}
		}

		return ['revoked' => $revoked, 'complete' => $revoked === count($jtis)];
	}//end signOutEverywhere()

	/**
	 * The person's not revoked, not expired session rows with their ids, or
	 * null when they cannot be read. A row of another subject or tenant never
	 * passes, whatever the reader returned.
	 *
	 * @param array<string, mixed> $subject The resolved session.
	 *
	 * @return array<int, array{id: string, row: array<string, mixed>}>|null
	 */
	private function liveRows(array $subject): ?array {
		$subjectRef   = (string)($subject['subjectRef'] ?? '');
		$organisation = (string)($subject['organisation'] ?? '');
		if ($subjectRef === '') {
			return null;
		}

		$page = $this->sessionPage(subjectRef: $subjectRef, organisation: $organisation);
		if ($page === null) {
			return null;
		}

		return $this->liveIn(rows: $page['rows'], owner: ['subjectRef' => $subjectRef, 'organisation' => $organisation, 'now' => time()]);
	}//end liveRows()

	/**
	 * One page of the person's not revoked session rows, or null when they cannot be read.
	 *
	 * @param string $subjectRef   The person's reference.
	 * @param string $organisation The person's organisation.
	 *
	 * @return array<string, mixed>|null The page.
	 */
	private function sessionPage(string $subjectRef, string $organisation): ?array {
		return $this->reader->readScopedPage(
			target: [
				'register'     => PortalSessionService::SESSION_REGISTER,
				'schema'       => PortalSessionService::SESSION_SCHEMA,
				'scopeField'   => 'subjectRef',
				'scopeValue'   => $subjectRef,
				'organisation' => $organisation,
			],
			page: ['filter' => ['revoked' => false], 'limit' => self::PAGE, 'offset' => 0]
		);
	}//end sessionPage()

	/**
	 * The rows that are live for the owner, with their ids.
	 *
	 * @param array<int, array<string, mixed>> $rows  The session rows.
	 * @param array<string, mixed>             $owner The subject, organisation and the moment.
	 *
	 * @return array<int, array{id: string, row: array<string, mixed>}> The live rows.
	 */
	private function liveIn(array $rows, array $owner): array {
		$live = [];
		foreach ($rows as $row) {
			$id = (new RowIdLookup())->firstUuidOrId(row: $row);
			if ($id !== null && $this->isLive(row: $row, owner: $owner) === true) {
				$live[] = ['id' => $id, 'row' => $row];
			}
		}

		return $live;
	}//end liveIn()

	/**
	 * Whether a session row belongs to the subject (and organisation), is not revoked and has not expired.
	 *
	 * @param array<string, mixed>                                      $row   The session row.
	 * @param array{subjectRef: string, organisation: string, now: int} $owner The subject, the organisation ('' for any) and the current time.
	 *
	 * @return bool
	 */
	private function isLive(array $row, array $owner): bool {
		if (($row['subjectRef'] ?? null) !== $owner['subjectRef']) {
			return false;
		}

		if ($owner['organisation'] !== '' && ($row['organisation'] ?? null) !== $owner['organisation']) {
			return false;
		}

		return $this->isRevoked(row: $row) === false && $this->expiresAt(row: $row) > $owner['now'];
	}//end isLive()

	/**
	 * Whether a row is revoked; any truthy shape counts (fail closed).
	 *
	 * @param array<string, mixed> $row The session row.
	 *
	 * @return bool
	 */
	private function isRevoked(array $row): bool {
		$flag = ($row['revoked'] ?? false);
		if (is_bool($flag) === true) {
			return $flag;
		}

		return in_array(strtolower(trim((string)$flag)), ['1', 'true', 'yes', 'on'], true);
	}//end isRevoked()

	/**
	 * When a row's bearer expires, as a unix time; 0 when unreadable.
	 *
	 * @param array<string, mixed> $row The session row.
	 *
	 * @return int
	 */
	private function expiresAt(array $row): int {
		try {
			return (new DateTimeImmutable((string)($row['expiresAt'] ?? '')))->getTimestamp();
		} catch (Throwable) {
			return 0;
		}
	}//end expiresAt()

	/**
	 * The device a row was signed in on, three strings ('' when unknown).
	 *
	 * @param array<string, mixed> $row The session row.
	 *
	 * @return array{kind: string, system: string, browser: string}
	 */
	private function deviceOf(array $row): array {
		$device = $row['device'] ?? [];
		if (is_array($device) === false) {
			$device = [];
		}

		return [
			'kind'    => (string)($device['kind'] ?? ''),
			'system'  => (string)($device['system'] ?? ''),
			'browser' => (string)($device['browser'] ?? ''),
		];
	}//end deviceOf()
}//end class
