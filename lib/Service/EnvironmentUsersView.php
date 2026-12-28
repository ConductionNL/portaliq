<?php

/**
 * Portaliq Environment Users View
 *
 * What the users page shows of a list the broker read: the counts of active
 * users, users not signed in for 90 days and open invitations, and the CSV
 * export of the filtered list with its visible columns.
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
 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-the-client-administrator-sees-the-users-and-groups-of-the-environment-req-cou-007
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service;

/**
 * Counts and export of an environment's users; pure, no I/O.
 *
 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-the-client-administrator-sees-the-users-and-groups-of-the-environment-req-cou-007
 */
class EnvironmentUsersView {
	/**
	 * Days without a sign-in after which a user counts as not signed in.
	 */
	public const INACTIVE_DAYS = 90;

	/**
	 * The counts the page shows above the list.
	 *
	 * A user counts as not signed in when their last sign-in (`lastLogin`, Unix seconds)
	 * is 90 days or more before now, or absent; an open invitation never counts there.
	 *
	 * @param list<array<string, mixed>> $users The users read through the broker.
	 * @param int                        $now   The current time, Unix seconds.
	 *
	 * @return array{total: int, active: int, notSignedIn: int, invited: int}
	 *
	 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-the-client-administrator-sees-the-users-and-groups-of-the-environment-req-cou-007
	 */
	public function counts(array $users, int $now): array {
		$counts = ['total' => count($users), 'active' => 0, 'notSignedIn' => 0, 'invited' => 0];
		foreach ($users as $user) {
			$status = (string) ($user['status'] ?? '');
			if ($status === 'invited') {
				$counts['invited']++;
				continue;
			}

			if ($status === 'active') {
				$counts['active']++;
			}

			if ($this->notSignedInSince(user: $user, now: $now) === true) {
				$counts['notSignedIn']++;
			}
		}

		return $counts;
	}//end counts()

	/**
	 * Whether the user has not signed in for the inactive period.
	 *
	 * @param array<string, mixed> $user The user.
	 * @param int                  $now  The current time, Unix seconds.
	 *
	 * @return bool
	 *
	 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-the-client-administrator-manages-licences-roles-storage-and-groups-req-cou-008
	 */
	public function notSignedInSince(array $user, int $now): bool {
		$last = (int) ($user['lastLogin'] ?? 0);
		return $last <= 0 || ($now - $last) >= self::INACTIVE_DAYS * 86400;
	}//end notSignedInSince()

	/**
	 * The filtered users as CSV with the visible columns, a header row first.
	 *
	 * A cell that a spreadsheet would read as a formula gets a leading quote.
	 *
	 * @param list<array<string, mixed>> $users   The filtered users.
	 * @param array<string, string>      $columns The visible columns: field => header.
	 *
	 * @return string
	 *
	 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-the-client-administrator-sees-the-users-and-groups-of-the-environment-req-cou-007
	 */
	public function csv(array $users, array $columns): string {
		$lines = [$this->csvLine(cells: array_values($columns))];
		foreach ($users as $user) {
			$cells = [];
			foreach (array_keys($columns) as $field) {
				$cells[] = $this->cell(value: $user[$field] ?? '');
			}

			$lines[] = $this->csvLine(cells: $cells);
		}

		return implode("\r\n", $lines) . "\r\n";
	}//end csv()

	/**
	 * One cell as text: a list joins with a comma, a formula start gets a quote.
	 *
	 * @param mixed $value The field value.
	 *
	 * @return string
	 */
	private function cell(mixed $value): string {
		if (is_array($value) === true) {
			$value = implode(', ', array_map('strval', array_filter($value, 'is_scalar')));
		}

		$text = '';
		if (is_scalar($value) === true) {
			$text = (string) $value;
		}

		if ($text !== '' && in_array($text[0], ['=', '+', '-', '@', "\t", "\r"], true) === true) {
			return "'" . $text;
		}

		return $text;
	}//end cell()

	/**
	 * One CSV line, every cell quoted and inner quotes doubled.
	 *
	 * @param list<string> $cells The cells.
	 *
	 * @return string
	 */
	private function csvLine(array $cells): string {
		return implode(',', array_map(static fn (string $c): string => '"' . str_replace('"', '""', $c) . '"', $cells));
	}//end csvLine()
}//end class
