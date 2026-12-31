<?php

/**
 * Portaliq Case Message Entries
 *
 * Holds what a contributing app's `messages` provider answers about one record
 * to the shape the case page reads: `{id, subject, body, receivedAt,
 * fromResident, senderName, senderOrganisation, read}`, plus `files` (the names of the files a
 * post came with) when it has any, newest first. The provider's own order is
 * not trusted; an entry that is not a map, or has neither a subject nor a
 * body, is dropped rather than shown as an empty message.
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
 * @spec openspec/changes/archive/2026-12-02-capability-rows-said-and-planned/tasks.md#t07
 */

declare(strict_types=1);

namespace OCA\Portaliq\Contribution;

/**
 * Shapes and orders the messages about one record.
 *
 * @spec openspec/changes/archive/2026-12-02-capability-rows-said-and-planned/tasks.md#t07
 */
class CaseMessageEntries {

	/**
	 * The direction values that mean the resident sent the message.
	 */
	private const FROM_RESIDENT = ['citizen_to_handler', 'outgoing', 'sent'];

	/**
	 * The entry kind of a system line: something that happened, not a message.
	 */
	private const SYSTEM = 'system';

	/**
	 * The tones a system line may carry: 'attention' for one that waits on the resident.
	 */
	private const TONES = ['attention'];

	/**
	 * The most file names one post shows.
	 */
	private const MAX_FILES = 10;

	/**
	 * The longest file name kept, in characters.
	 */
	private const MAX_FILE_NAME = 200;

	/**
	 * The messages, held to the case page's shape, newest first.
	 *
	 * @param array<int, mixed> $entries What the provider answered.
	 *
	 * @return array<int, array<string, mixed>> The messages.
	 *
	 * @spec openspec/changes/archive/2026-12-02-capability-rows-said-and-planned/tasks.md#t07
	 */
	public function entries(array $entries): array {
		$out = [];
		foreach ($entries as $entry) {
			$message = $this->entry(entry: $entry);
			if ($message !== null) {
				$out[] = $message;
			}
		}

		// Newest first; equal or missing dates keep the provider's order.
		$order = array_keys($out);
		array_multisort(array_column($out, 'receivedAt'), SORT_DESC, SORT_STRING, $order, SORT_ASC, $out);

		return $out;
	}//end entries()

	/**
	 * One message, or null when it is not a map or says nothing.
	 *
	 * @param mixed $entry One provider entry.
	 *
	 * @return array<string, mixed>|null The message.
	 */
	private function entry(mixed $entry): ?array {
		if (is_array($entry) === false) {
			return null;
		}

		$subject = $this->text(value: ($entry['subject'] ?? ''));
		$body    = $this->text(value: ($entry['body'] ?? ''));
		if ($subject === '' && $body === '') {
			return null;
		}

		$message = [
			'id' => $this->text(value: ($entry['id'] ?? '')),
			'subject' => $subject,
			'body' => $body,
			'receivedAt' => $this->text(value: ($entry['receivedAt'] ?? '')),
			'fromResident' => in_array(($entry['direction'] ?? null), self::FROM_RESIDENT, true),
			'senderName' => $this->text(value: ($entry['senderName'] ?? '')),
			'senderOrganisation' => $this->text(value: ($entry['senderOrganisation'] ?? '')),
			'read' => (($entry['read'] ?? false) === true),
		];

		return $this->withFiles(entry: $entry, message: $this->withSystemMark(entry: $entry, message: $message));
	}//end entry()

	/**
	 * The message with the names of the files it came with, when the provider gives any.
	 *
	 * @param array<string, mixed> $entry   The provider's entry.
	 * @param array<string, mixed> $message The message as held so far.
	 *
	 * @return array<string, mixed> The message, with `files` only when there are names.
	 */
	private function withFiles(array $entry, array $message): array {
		$files = $this->fileNames(value: ($entry['files'] ?? null));
		if ($files === []) {
			return $message;
		}

		$message['files'] = $files;

		return $message;
	}//end withFiles()

	/**
	 * A system line ('Toegewezen aan Jules Bakker', board conduction/PtTicket)
	 * keeps `system` and its tone; it is no one's message, so it counts as read.
	 *
	 * @param array<string, mixed> $entry   The provider entry.
	 * @param array<string, mixed> $message The message so far.
	 *
	 * @return array<string, mixed> The message.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-conversation-shows-the-apps-system-lines-between-the-messages
	 */
	private function withSystemMark(array $entry, array $message): array {
		if (($entry['kind'] ?? null) !== self::SYSTEM) {
			return $message;
		}

		$tone = '';
		if (in_array(($entry['tone'] ?? null), self::TONES, true) === true) {
			$tone = $entry['tone'];
		}

		return array_merge($message, ['fromResident' => false, 'read' => true, 'system' => true, 'tone' => $tone]);
	}//end withSystemMark()

	/**
	 * The names of the files a post came with: non-empty strings, at most
	 * MAX_FILES, each cut to MAX_FILE_NAME characters (board conduction/PtTicket
	 * draws them as chips under the post). Anything else is dropped.
	 *
	 * @param mixed $value The provider's `files`.
	 *
	 * @return list<string> The names.
	 */
	private function fileNames(mixed $value): array {
		if (is_array($value) === false) {
			return [];
		}

		$names = [];
		foreach ($value as $name) {
			$name = trim($this->text(value: $name));
			if ($name !== '') {
				$names[] = mb_substr($name, 0, self::MAX_FILE_NAME);
			}
		}

		return array_slice($names, 0, self::MAX_FILES);
	}//end fileNames()

	/**
	 * A scalar as text, anything else as ''.
	 *
	 * @param mixed $value The value.
	 *
	 * @return string The text.
	 */
	private function text(mixed $value): string {
		if (is_string($value) === true) {
			return $value;
		}

		if (is_int($value) === true || is_float($value) === true) {
			return (string)$value;
		}

		return '';
	}//end text()
}//end class
