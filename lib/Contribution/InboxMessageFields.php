<?php

/**
 * Portaliq Inbox Message Fields
 *
 * The inbox screen reads one row shape: `subject`, `body`, `receivedAt`,
 * `read` and optionally `attachments`, the names of portaliq's own
 * `portalMessage`. A contributing app keeps its messages under its own
 * names (dossiq's `portaalBericht` has `content`, `sentAt` and
 * `readByRecipientAt`), so an inbox collection may declare `messageFields`:
 * which of its own fields carry each of those. Portaliq copies them onto the
 * row it serves, and mark-read writes the app's own read field (portaliq#702).
 *
 * The names come from a manifest, so only a plain field name travels on.
 * Anything else drops the entry, and a collection that is not an inbox drops
 * the whole key.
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
 * @spec openspec/specs/supplier-portal/spec.md#requirement-an-inbox-collection-names-its-own-message-fields-req-imf-001
 */

declare(strict_types=1);

namespace OCA\Portaliq\Contribution;

use OCA\Portaliq\Kernel\Contracts\InboxMessageFieldsInterface;

/**
 * Normalises and applies an inbox collection's `messageFields`.
 *
 * @spec openspec/specs/supplier-portal/spec.md#requirement-an-inbox-collection-names-its-own-message-fields-req-imf-001
 */
class InboxMessageFields implements InboxMessageFieldsInterface {
	/**
	 * The inbox fields an app may name, as the inbox row calls them.
	 * `readAt` is the one exception: the row gets `read`, true when the
	 * named field holds a value. `archived` names the app's own boolean the
	 * resident archives a message with; the row gets `archived`, true only
	 * when that field holds true (board conduction/PtMessages).
	 */
	public const KEYS = ['subject', 'body', 'receivedAt', 'readAt', 'attachments', 'readReceiptRequested', 'archived'];

	/**
	 * The field of a message row that holds the id of the record it is
	 * about (`recordField`, such as dossiq's `caseId`), and the collection of
	 * the contribution that record lives in (`recordCollection`). Together
	 * they give the message a `recordLink`, as a task names its case.
	 */
	public const RECORD = ['recordField', 'recordCollection'];

	/**
	 * The named fields that set a row flag instead of copying their value,
	 * by the row key they set.
	 */
	private const FLAGS = ['readAt' => 'read', 'archived' => 'archived'];

	/**
	 * The extra message fields a collection names at its top level, and the
	 * row key each one is served under. `threadField` names the field that
	 * holds the id of the message that opened the conversation.
	 * `aboutTitleField` names the field with the record's own title, so the
	 * open message reads 'hoort bij LM-2026-00871, Verhuizing doorgeven'
	 * (board frankendesk/PtMessages). `directionField` names the field that says
	 * who wrote the message, `inbound` for the client and `outbound` for the
	 * organisation, so the open thread draws the client's own posts apart
	 * (board conduction/PtMessages).
	 *
	 * @spec openspec/changes/archive/2026-12-05-an-inbox-shows-a-conversation-once/tasks.md#task-1
	 * @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-the-open-thread-draws-the-clients-own-posts-apart
	 */
	public const EXTRA = [
		'senderRoleField' => 'senderRole',
		'aboutField'      => 'about',
		'aboutTitleField' => 'aboutTitle',
		'aboutLinkField'  => 'aboutLink',
		'actionField'     => 'action',
		'tabField'        => 'tab',
		'threadField'     => 'thread',
		'directionField'  => 'direction',
	];

	/**
	 * Keep a well-formed `messageFields` on an inbox collection; drop each
	 * malformed entry, and the whole key anywhere else.
	 *
	 * @param array<string, mixed> $collection The collection.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/specs/supplier-portal/spec.md#requirement-an-inbox-collection-names-its-own-message-fields-req-imf-001
	 */
	public function normalise(array $collection): array {
		$collection = $this->normaliseExtra(collection: $collection);
		if (array_key_exists('messageFields', $collection) === false) {
			return $collection;
		}

		$declared = $collection['messageFields'];
		unset($collection['messageFields']);

		return $this->withKeptFields(collection: $collection, declared: $declared);
	}//end normalise()

	/**
	 * The collection with the plain field names its declaration keeps, on an
	 * inbox only; without them when none is kept.
	 *
	 * @param array<string, mixed> $collection The collection without its `messageFields`.
	 * @param mixed                $declared   The declared `messageFields`.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/changes/inbox-reads-each-apps-message-fields/specs/supplier-portal/spec.md#requirement-an-inbox-collection-names-its-own-message-fields-req-imf-001
	 */
	private function withKeptFields(array $collection, mixed $declared): array {
		if (($collection['kind'] ?? null) !== 'inbox' || is_array($declared) === false) {
			return $collection;
		}

		$kept = $this->keptFields(declared: $declared);
		if ($kept !== []) {
			$collection['messageFields'] = $kept;
		}

		return $collection;
	}//end withKeptFields()

	/**
	 * The inbox fields a declaration names with a plain field name.
	 *
	 * @param array<string, mixed> $declared The declared `messageFields`.
	 *
	 * @return array<string, string> The kept field names, by inbox key.
	 *
	 * @spec openspec/changes/inbox-reads-each-apps-message-fields/specs/supplier-portal/spec.md#requirement-an-inbox-collection-names-its-own-message-fields-req-imf-001
	 */
	private function keptFields(array $declared): array {
		$kept = [];
		foreach (self::KEYS as $key) {
			$field = ($declared[$key] ?? null);
			if ($this->isFieldName(value: $field) === true) {
				$kept[$key] = $field;
			}
		}

		return $kept;
	}//end keptFields()

	/**
	 * Whether a declared value is a plain field name.
	 *
	 * @param mixed $value The declared value.
	 *
	 * @return bool
	 */
	private function isFieldName(mixed $value): bool {
		return is_string($value) === true && preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $value) === 1;
	}//end isFieldName()

	/**
	 * Keep the plain field names of `senderRoleField`, `aboutField`,
	 * `aboutTitleField`, `aboutLinkField`, `actionField`, `tabField`, `threadField`, `directionField`,
	 * `recordField` and `recordCollection` on an inbox collection; drop each malformed one, and
	 * all of them anywhere else.
	 *
	 * @param array<string, mixed> $collection The collection.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/changes/archive/2026-12-02-a-message-names-its-record-and-links-its-action/tasks.md#task-1
	 * @spec openspec/changes/archive/2026-12-05-an-inbox-shows-a-conversation-once/tasks.md#task-1
	 */
	private function normaliseExtra(array $collection): array {
		$isInbox = (($collection['kind'] ?? null) === 'inbox');
		foreach ([...array_keys(self::EXTRA), ...self::RECORD] as $key) {
			if (array_key_exists($key, $collection) === false) {
				continue;
			}

			$field = $collection[$key];
			unset($collection[$key]);
			if ($isInbox === true && $this->isValidExtra(key: $key, value: $field) === true) {
				$collection[$key] = $field;
			}
		}

		return $collection;
	}//end normaliseExtra()

	/**
	 * Whether a declared extra key holds a usable value: a collection id for
	 * `recordCollection` (it may carry hyphens), a field name for the others.
	 *
	 * @param string $key   The key.
	 * @param mixed  $value The declared value.
	 *
	 * @return bool
	 *
	 * @spec openspec/changes/archive/2026-12-02-a-resident-opens-one-message/specs/portal-message-detail/spec.md#requirement-a-message-may-name-the-record-it-is-about-by-a-field
	 */
	private function isValidExtra(string $key, mixed $value): bool {
		if ($key === 'recordCollection') {
			return is_string($value) === true && preg_match('/^[A-Za-z0-9_-]{1,64}$/', $value) === 1;
		}

		return $this->isFieldName(value: $value);
	}//end isValidExtra()

	/**
	 * The row with a `recordLink` to the record it is about, when the
	 * collection names `recordField` and `recordCollection` and the row holds
	 * an id there. A link the app projected itself is kept; so "Naar uw zaak"
	 * and the case card open the record page that lists that record.
	 *
	 * @param array<string, mixed> $row        The projected row.
	 * @param array<string, mixed> $collection The inbox collection.
	 * @param string               $app        The contributing app.
	 *
	 * @return array<string, mixed> The row.
	 *
	 * @spec openspec/changes/archive/2026-12-02-a-resident-opens-one-message/specs/portal-message-detail/spec.md#requirement-a-message-may-name-the-record-it-is-about-by-a-field
	 */
	public function withRecordLink(array $row, array $collection, string $app): array {
		return (new InboxRecordLink())->link(row: $row, collection: $collection, app: $app);
	}//end withRecordLink()

	/**
	 * An action as the app projected it, kept only when it is a label and a
	 * path inside this portal.
	 *
	 * An absolute address, a protocol-relative one and a script address all
	 * return null, so the site never draws a button that leaves the portal.
	 *
	 * @param mixed $action The projected value.
	 *
	 * @return array{label: string, href: string}|null
	 *
	 * @spec openspec/changes/archive/2026-12-02-a-message-names-its-record-and-links-its-action/tasks.md#task-1
	 */
	public static function sameSiteAction(mixed $action): ?array {
		return (new InboxActionLink())->sameSite(action: $action);
	}//end sameSiteAction()

	/**
	 * Copy the app's own fields onto the inbox row, under the inbox's names.
	 *
	 * A field the row does not carry changes nothing. With `readAt` named,
	 * `read` follows that field alone: a date means read, nothing means
	 * unread.
	 *
	 * @param array<string, mixed> $row        The row as the collection read returned it.
	 * @param array<string, mixed> $collection The normalised collection.
	 *
	 * @return array<string, mixed> The row in the inbox's shape.
	 *
	 * @spec openspec/specs/supplier-portal/spec.md#requirement-an-inbox-collection-names-its-own-message-fields-req-imf-001
	 */
	public function apply(array $row, array $collection): array {
		$row = $this->applyExtra(row: $row, collection: $collection);

		$fields = ($collection['messageFields'] ?? null);
		if (is_array($fields) === false) {
			return $row;
		}

		return $this->withMessageFields(row: $row, fields: $fields);
	}//end apply()

	/**
	 * Copy each named field onto the row under its inbox name, in the
	 * declared order; `readAt` sets `read` from that field alone.
	 *
	 * @param array<string, mixed> $row    The row.
	 * @param array<string, mixed> $fields The collection's `messageFields`.
	 *
	 * @return array<string, mixed> The row.
	 *
	 * @spec openspec/changes/inbox-reads-each-apps-message-fields/specs/supplier-portal/spec.md#requirement-an-inbox-collection-names-its-own-message-fields-req-imf-001
	 */
	private function withMessageFields(array $row, array $fields): array {
		foreach ($fields as $key => $field) {
			if (array_key_exists($key, self::FLAGS) === true) {
				$row[self::FLAGS[$key]] = $this->flagOf(key: $key, value: ($row[$field] ?? null));
				continue;
			}

			if (is_string($field) === true && array_key_exists($field, $row) === true) {
				$row[$key] = $row[$field];
			}
		}

		return $row;
	}//end withMessageFields()

	/**
	 * The row flag a named field sets: `read` when the read date holds a
	 * value, `archived` only when the archive field holds true.
	 *
	 * @param string $key   `readAt` or `archived`.
	 * @param mixed  $value The app's own field value.
	 *
	 * @return bool
	 *
	 * @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-a-resident-may-archive-a-message
	 */
	private function flagOf(string $key, mixed $value): bool {
		if ($key === 'archived') {
			return $value === true;
		}

		return $this->filled(value: $value);
	}//end flagOf()

	/**
	 * Copy the extra fields onto the row; the action only when it stays in the portal.
	 *
	 * @param array<string, mixed> $row        The row.
	 * @param array<string, mixed> $collection The normalised collection.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/changes/archive/2026-12-02-a-message-names-its-record-and-links-its-action/tasks.md#task-1
	 * @spec openspec/changes/archive/2026-12-05-an-inbox-shows-a-conversation-once/tasks.md#task-1
	 */
	private function applyExtra(array $row, array $collection): array {
		foreach (self::EXTRA as $key => $rowKey) {
			$field = ($collection[$key] ?? null);
			if (is_string($field) === false || array_key_exists($field, $row) === false) {
				continue;
			}

			if ($rowKey === 'action') {
				$row = $this->withAction(row: $row, value: $row[$field]);
				continue;
			}

			$row[$rowKey] = $row[$field];
		}

		return $row;
	}//end applyExtra()

	/**
	 * The row with the projected action, only when it stays in the portal.
	 *
	 * @param array<string, mixed> $row   The row.
	 * @param mixed                $value The projected action.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/changes/archive/2026-12-02-a-message-names-its-record-and-links-its-action/tasks.md#task-1
	 */
	private function withAction(array $row, mixed $value): array {
		$action = self::sameSiteAction(action: $value);
		if ($action !== null) {
			$row['action'] = $action;
		}

		return $row;
	}//end withAction()

	/**
	 * The literal payload of a mark-read.
	 *
	 * Never the request body: the client cannot write a field through this
	 * path. Rules:
	 *  1. An app's inbox that names `messageFields.readAt` gets the current
	 *     time in that field, unless it already holds a value (the first
	 *     moment stays).
	 *  2. Portaliq's own message with `readReceiptRequested` and no `readAt`
	 *     gets `read: true` and the current time in `readAt`.
	 *  3. Any other message gets `read: true` only. The moment of opening is
	 *     personal data and is kept only when the sender asked.
	 *
	 * @param array<string, mixed> $collection The normalised inbox collection.
	 * @param string               $now        The current time, ISO 8601.
	 * @param array<string, mixed> $row        The stored message, as the owner reads it.
	 *
	 * @return array<string, mixed> The fields to write; empty when nothing changes.
	 *
	 * @spec openspec/changes/inbox-read-receipt-on-request/tasks.md#t03
	 */
	public function readPayload(array $collection, string $now, array $row=[]): array {
		$field = ($collection['messageFields']['readAt'] ?? null);
		if (is_string($field) === true && $field !== '') {
			if ($this->filled(value: ($row[$field] ?? null)) === true) {
				return [];
			}

			return [$field => $now];
		}

		return $this->ownReadPayload(row: $row, now: $now);
	}//end readPayload()

	/**
	 * The mark-read payload of a message that names no read field: the
	 * moment only when the sender asked for a receipt and none is kept yet.
	 *
	 * @param array<string, mixed> $row The stored message.
	 * @param string               $now The current time, ISO 8601.
	 *
	 * @return array<string, mixed> The fields to write.
	 *
	 * @spec openspec/changes/inbox-read-receipt-on-request/tasks.md#t03
	 */
	private function ownReadPayload(array $row, string $now): array {
		if (($row['readReceiptRequested'] ?? false) === true && $this->filled(value: ($row['readAt'] ?? null)) === false) {
			return ['read' => true, 'readAt' => $now];
		}

		return ['read' => true];
	}//end ownReadPayload()

	/**
	 * Whether a stored value is set.
	 *
	 * @param mixed $value The value.
	 *
	 * @return bool
	 */
	private function filled(mixed $value): bool {
		return $value !== null && $value !== '' && $value !== false;
	}//end filled()
}//end class
