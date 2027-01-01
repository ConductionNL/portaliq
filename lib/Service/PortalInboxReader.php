<?php

/**
 * Portaliq Portal Inbox Reader
 *
 * Aggregates every `kind: inbox` collection across a subject's aggregated
 * contributions into ONE merged, sorted, provenance-tagged inbox
 * (portal-inbox-v2). Each collection is read through the SAME per-row
 * subject + tenant + trust boundary as a normal collection read — this class
 * adds no new authorisation logic of its own, it only fans a single subject's
 * aggregate out across every inbox collection and merges the results. Rows
 * are sorted by `receivedAt` descending and tagged with their source
 * `appId`/label so the SPA can show provenance. Fails closed to an empty
 * inbox on any per-collection error (PortalObjectReader already degrades to
 * `[]` on a missing/erroring OpenRegister) — never a partial leak.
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
 * @spec openspec/changes/archive/2026-07-23-portal-inbox-v2/tasks.md#T01
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service;

use OCA\Portaliq\Contribution\InboxMessageFields;
use OCA\Portaliq\Kernel\Contracts\PortalInboxReaderInterface;
use OCA\Portaliq\Service\Notifications\MessageBoxDeliveries;
use Psr\Log\LoggerInterface;
use OCA\Portaliq\Kernel\InboxDeletion;

/**
 * Aggregates every inbox collection across a subject's contributions.
 *
 * @spec openspec/changes/archive/2026-07-23-portal-inbox-v2/tasks.md#T01
 *
 * @SuppressWarnings(PHPMD.ExcessiveClassComplexity) The total is the sum of small private steps; each method stays under the method thresholds.
 */
class PortalInboxReader implements PortalInboxReaderInterface {
	/**
	 * Row cap per inbox collection — bounds a single subject's aggregated
	 * inbox read while comfortably covering portal-scale message volumes.
	 */
	private const ROW_LIMIT = 200;

	/**
	 * Constructor.
	 *
	 * @param ScopedCollectionReaderInterface $reader The subject-scoped OR reader every
	 *                                   inbox collection is read through —
	 *                                   identical per-row tenant + trust
	 *                                   boundary as any other collection.
	 * @param LoggerInterface|null $logger Optional so the many existing
	 *                                     single-argument construction sites
	 *                                     (and their tests) keep working; NC's
	 *                                     container autowires it in production.
	 *                                     Only used to record a REFUSED
	 *                                     unscoped read, never on a normal path.
	 * @param MessageBoxDeliveries|null $deliveries Marks the messages that also reached the
	 *                                             government message box (inbox-berichtenbox-channel).
	 * @param PortalFileReader|null $files Lists a message's files for an inbox
	 *                                     collection that declares `filesDownload`
	 *                                     (inbox-reply-with-attachments REQ-IRA-004).
	 */
	public function __construct(
		private readonly ScopedCollectionReaderInterface $reader,
		private readonly ?LoggerInterface $logger = null,
		private readonly ?MessageBoxDeliveries $deliveries = null,
		private readonly ?PortalFileReader $files = null,
	) {
	}//end __construct()

	/**
	 * Merge every `kind: inbox` collection across the subject's aggregated
	 * contributions into one sorted, provenance-tagged inbox.
	 *
	 * Every collection is read through PortalObjectReader::readCollection() —
	 * the identical per-row subject + tenant boundary as a normal collection
	 * read (an inbox collection's `minTrust` was already re-checked when the
	 * aggregate was built by PortalContributionRegistry, and the caller is
	 * expected to have re-verified it as defense in depth like every other
	 * endpoint). Rows are merged across apps, sorted by `receivedAt`
	 * descending (rows without a `receivedAt` sort last), and each carries a
	 * `_source` envelope (`appId`, `label`) so the SPA can render provenance.
	 *
	 * @param array<string, mixed> $subject The resolved subject (subjectRef/
	 *                                      audience/organisation).
	 * @param array<string, mixed> $aggregate The subject's aggregated
	 *                                        contribution manifest (already
	 *                                        trust-filtered by the registry).
	 *
	 * @return array<int, array<string, mixed>> The merged inbox rows.
	 *
	 * @spec openspec/changes/archive/2026-07-23-portal-inbox-v2/tasks.md#T01
	 * @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-portaliqs-own-notices-reach-the-residents-inbox-req-nap-009
	 * @spec openspec/specs/supplier-portal/spec.md#requirement-an-inbox-collection-names-its-own-message-fields-req-imf-001
	 * @spec openspec/specs/portal-inbox-reply/spec.md#requirement-files-that-came-with-a-message-open-req-ira-004
	 */
	public function aggregateInbox(array $subject, array $aggregate): array {
		$rows = $this->declaredRows(subject: $subject, aggregate: $aggregate);

		$rows = array_merge($rows, $this->ownMessages(subject: $subject, declared: $rows));

		if ($this->deliveries !== null) {
			$rows = $this->deliveries->annotate(subject: $subject, rows: $rows);
		}

		usort(
			$rows,
			static function (array $a, array $b): int {
				return strcmp((string)($b['receivedAt'] ?? ''), (string)($a['receivedAt'] ?? ''));
			}
		);

		return $rows;
	}//end aggregateInbox()

	/**
	 * The rows of every inbox collection the subject's contributions declare.
	 *
	 * @param array<string, mixed> $subject   The resolved subject.
	 * @param array<string, mixed> $aggregate The subject's aggregated contribution manifest.
	 *
	 * @return array<int, array<string, mixed>>
	 *
	 * @spec openspec/changes/archive/2026-07-23-portal-inbox-v2/tasks.md#T01
	 */
	private function declaredRows(array $subject, array $aggregate): array {
		$rows = [];
		foreach (($aggregate['contributions'] ?? []) as $contribution) {
			if (is_array($contribution) === false) {
				continue;
			}

			$rows = array_merge($rows, $this->contributionInboxRows(subject: $subject, contribution: $contribution));
		}

		return $rows;
	}//end declaredRows()

	/**
	 * The rows of the inbox collections one contribution declares.
	 *
	 * @param array<string, mixed> $subject      The resolved subject.
	 * @param array<string, mixed> $contribution The contribution.
	 *
	 * @return array<int, array<string, mixed>>
	 *
	 * @spec openspec/changes/archive/2026-07-23-portal-inbox-v2/tasks.md#T01
	 */
	private function contributionInboxRows(array $subject, array $contribution): array {
		$rows = [];
		foreach (($contribution['collections'] ?? []) as $collection) {
			if (is_array($collection) === false || ($collection['kind'] ?? '') !== 'inbox') {
				continue;
			}

			$rows = array_merge($rows, $this->collectionRows(subject: $subject, collection: $collection, contribution: $contribution));
		}

		return $rows;
	}//end contributionInboxRows()

	/**
	 * The rows of one inbox collection, in the inbox's field names and with
	 * their provenance envelope.
	 *
	 * @param array<string, mixed> $subject      The resolved subject.
	 * @param array<string, mixed> $collection   The inbox collection.
	 * @param array<string, mixed> $contribution The contribution it belongs to.
	 *
	 * @return array<int, array<string, mixed>>
	 *
	 * @spec openspec/changes/archive/2026-07-23-portal-inbox-v2/tasks.md#T01
	 */
	private function collectionRows(array $subject, array $collection, array $contribution): array {
		$rows = [];
		foreach ($this->readInboxCollection(subject: $subject, collection: $collection, contributingApp: (string)($contribution['app'] ?? '')) as $row) {
			$rows[] = $this->projectRow(row: $row, collection: $collection, contribution: $contribution);
		}

		return $rows;
	}//end collectionRows()

	/**
	 * One VERIFIED inbox row as the inbox shows it: the collection's message
	 * fields mapped onto the inbox's, its files when opted in, and the
	 * provenance envelope with the delete and reply declarations. The list and
	 * the single message page both project through here, so a message reads
	 * the same in both.
	 *
	 * @param array<string, mixed> $row          A row the scoped read already proved the subject's own.
	 * @param array<string, mixed> $collection   The inbox collection.
	 * @param array<string, mixed> $contribution The contribution it belongs to.
	 *
	 * @return array<string, mixed> The projected row.
	 *
	 * @spec openspec/changes/archive/2026-12-02-a-resident-opens-one-message/tasks.md#T03
	 * @spec openspec/changes/archive/2026-12-04-a-message-carries-its-answer-form/tasks.md#t1
	 */
	private function projectRow(array $row, array $collection, array $contribution): array {
		$appId = (string)($contribution['app'] ?? '');

		// The app's own field names onto the inbox's (portaliq#702),
		// before the sort and the unread count read them.
		$fields = new InboxMessageFields();
		$row    = $fields->apply(row: $row, collection: $collection);
		$row    = $fields->withRecordLink(row: $row, collection: $collection, app: $appId);
		$row = $this->withFiles(row: $row, collection: $collection);

		// Provenance envelope: appId/label per spec, plus the
		// register/schema/collection id the SPA needs to address
		// this exact row through the mark-read endpoint (which is
		// parametrised on register/schema, disambiguated the SAME
		// way as every other scoped endpoint via `?collection=`).
		$row['_source'] = $this->sourceOf(collection: $collection, contribution: $contribution);
		if (self::residentMayDelete(collection: $collection) === true) {
			$row['_source']['deletable'] = true;
		}

		$reply = $this->replyOf(collection: $collection, contribution: $contribution);
		if ($reply !== null) {
			$row['_source']['reply'] = $reply;
		}

		// The app's form that answers this message in place (the normaliser
		// kept it only when it names one of the contribution's create actions).
		if (is_string($collection['formAction'] ?? null) === true) {
			$row['_source']['formAction'] = $collection['formAction'];
			// Only these of its fields are drawn in the message (the rest
			// stay on the action's own page).
			if (is_array($collection['formFields'] ?? null) === true) {
				$row['_source']['formFields'] = $collection['formFields'];
			}
		}

		return $row;
	}//end projectRow()

	/**
	 * The provenance envelope of a row: appId and label per spec, plus the
	 * register, schema and collection id the SPA needs to address this exact
	 * row through the mark-read and archive endpoints (disambiguated the same
	 * way as every other scoped endpoint, via `?collection=`). A collection
	 * that names its archive field marks the row archivable (board
	 * conduction/PtMessages "Archiveer").
	 *
	 * @param array<string, mixed> $collection   The inbox collection.
	 * @param array<string, mixed> $contribution The contribution it belongs to.
	 *
	 * @return array<string, mixed> The envelope.
	 *
	 * @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-a-resident-may-archive-a-message
	 */
	private function sourceOf(array $collection, array $contribution): array {
		$appId  = (string)($contribution['app'] ?? '');
		$source = [
			'appId'      => $appId,
			'label'      => (string)($contribution['label'] ?? $appId),
			'register'   => (string)($collection['register'] ?? ''),
			'schema'     => (string)($collection['schema'] ?? ''),
			'collection' => (string)($collection['id'] ?? ''),
		];
		$archived = ($collection['messageFields']['archived'] ?? null);
		if (is_string($archived) === true && $archived !== '') {
			$source['archivable'] = true;
		}

		return $source;
	}//end sourceOf()

	/**
	 * One inbox message, projected exactly as its row in the merged inbox.
	 *
	 * The caller has ALREADY proven the row the subject's own: it read it
	 * through the scoped single-object read after the inbox collection, trust
	 * and scope checks. This adds no authorisation and reads no other row; it
	 * only holds back a message whose moment has not passed (the same gate as
	 * the list) and projects it.
	 *
	 * @param array<string, mixed> $subject      The resolved subject.
	 * @param array<string, mixed> $row          The verified row.
	 * @param array<string, mixed> $collection   The inbox collection it was read from.
	 * @param array<string, mixed> $contribution The contribution the collection belongs to.
	 *
	 * @return array<string, mixed>|null The message, or null while it is still held back.
	 *
	 * @spec openspec/changes/archive/2026-12-02-a-resident-opens-one-message/tasks.md#T03
	 */
	public function oneMessage(array $subject, array $row, array $collection, array $contribution): ?array {
		if ((new VisibleFromGate())->rows(rows: [$row], collection: $collection) === []) {
			return null;
		}

		$message = $this->projectRow(row: $row, collection: $collection, contribution: $contribution);
		if ($this->deliveries !== null) {
			$message = ($this->deliveries->annotate(subject: $subject, rows: [$message])[0] ?? $message);
		}

		return $message;
	}//end oneMessage()

	/**
	 * What the screen needs to offer a reply under a message: the reply action
	 * (its fields and file fields), the field that prefills the subject and the
	 * fields the server carries over, which the form does not ask. Null when the
	 * collection declares no reply the contribution can serve.
	 *
	 * @param array<string, mixed> $collection The inbox collection.
	 * @param array<string, mixed> $contribution The contribution it belongs to.
	 *
	 * @return array<string, mixed>|null The reply, or null.
	 *
	 * @spec openspec/changes/archive/2026-10-09-inbox-reply-with-attachments/tasks.md#t05
	 */
	private function replyOf(array $collection, array $contribution): ?array {
		$declared = ($collection['reply'] ?? null);
		if (is_array($declared) === false) {
			return null;
		}

		$action = $this->declaredReplyAction(contribution: $contribution, declared: $declared);
		if ($action === null) {
			return null;
		}

		return $this->replyFor(action: $action, declared: $declared);
	}//end replyOf()

	/**
	 * The contribution's create action a reply declaration names, or null.
	 *
	 * @param array<string, mixed> $contribution The contribution.
	 * @param array<string, mixed> $declared     The collection's `reply` declaration.
	 *
	 * @return array<string, mixed>|null
	 *
	 * @spec openspec/changes/archive/2026-10-09-inbox-reply-with-attachments/tasks.md#t05
	 */
	private function declaredReplyAction(array $contribution, array $declared): array|null {
		foreach (($contribution['actions'] ?? []) as $action) {
			if (is_array($action) === false || ($action['id'] ?? null) !== ($declared['action'] ?? '') || ($action['type'] ?? '') !== 'create') {
				continue;
			}

			return $action;
		}

		return null;
	}//end declaredReplyAction()

	/**
	 * The reply the screen offers: the action, the carried fields and the
	 * field that prefills the subject.
	 *
	 * @param array<string, mixed> $action   The reply's create action.
	 * @param array<string, mixed> $declared The collection's `reply` declaration.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/changes/archive/2026-10-09-inbox-reply-with-attachments/tasks.md#t05
	 */
	private function replyFor(array $action, array $declared): array {
		$reply = [
			'action' => $this->replyActionShape(action: $action),
			'carried' => array_keys((array)($declared['carry'] ?? [])),
		];
		if (is_string($declared['subjectFrom'] ?? null) === true) {
			$reply['subjectFrom'] = $declared['subjectFrom'];
		}

		return $reply;
	}//end replyFor()

	/**
	 * The reply action as the screen needs it: its fields and file fields.
	 *
	 * @param array<string, mixed> $action The reply's create action.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/changes/archive/2026-10-09-inbox-reply-with-attachments/tasks.md#t05
	 */
	private function replyActionShape(array $action): array {
		return [
			'id' => (string)$action['id'],
			'label' => (string)($action['label'] ?? ''),
			'register' => (string)($action['register'] ?? ''),
			'schema' => (string)($action['schema'] ?? ''),
			'fields' => array_values((array)($action['fields'] ?? [])),
			'fieldConfigs' => (object)(array)($action['fieldConfigs'] ?? []),
			'submitLabel' => (string)($action['submitLabel'] ?? ''),
		];
	}//end replyActionShape()

	/**
	 * Whether a resident may delete their own messages from an inbox
	 * collection: portaliq's own notices always, an app's message only where
	 * the app declares `deletable: true` (inbox-delete-own-messages). Who owns
	 * a row is checked separately, on the row itself, before any delete.
	 *
	 * @param array<string, mixed> $collection The inbox collection.
	 *
	 * @return bool
	 *
	 * @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-a-resident-can-delete-their-own-inbox-messages
	 */
	public static function residentMayDelete(array $collection): bool {
		return (new InboxDeletion())->residentMayDelete(collection: $collection);
	}//end residentMayDelete()

	/**
	 * The subject's own unread count across every inbox collection —
	 * computed within the SAME aggregation pass `aggregateInbox()` uses
	 * (no separate/duplicated OR scan), so `GET /portal/api/contributions`
	 * can carry it without a second round-trip.
	 *
	 * @param array<string, mixed> $subject The resolved subject.
	 * @param array<string, mixed> $aggregate The subject's aggregated
	 *                                        contribution manifest.
	 *
	 * @return int The subject's own unread message count.
	 *
	 * @spec openspec/changes/archive/2026-07-23-portal-inbox-v2/tasks.md#T04
	 */
	public function unreadCount(array $subject, array $aggregate): int {
		$count = 0;
		foreach ($this->aggregateInbox(subject: $subject, aggregate: $aggregate) as $row) {
			// An archived row shows on the archived tab only, so it is not counted.
			if (($row['read'] ?? false) !== true && ($row['archived'] ?? false) !== true) {
				++$count;
			}
		}

		return $count;
	}//end unreadCount()

	/**
	 * The subject's own `portalMessage` notices, tagged as the built-in
	 * source. A notice a declared collection already returned is left out, so
	 * a portal that also declares an inbox over `portalMessage` shows it once,
	 * under the declared collection. A row without an id is left out too: it
	 * could not be marked read.
	 *
	 * @param array<string, mixed> $subject The resolved subject.
	 * @param array<int, array<string, mixed>> $declared The rows the declared collections returned.
	 *
	 * @return array<int, array<string, mixed>>
	 *
	 * @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-portaliqs-own-notices-reach-the-residents-inbox-req-nap-009
	 */
	private function ownMessages(array $subject, array $declared): array {
		$seen = $this->declaredOwnIds(declared: $declared);

		$rows = [];
		foreach ($this->readInboxCollection(subject: $subject, collection: self::OWN_MESSAGES, contributingApp: 'portaliq') as $row) {
			$rowId = $this->rowId(row: $row);
			if ($rowId === '' || isset($seen[$rowId]) === true) {
				continue;
			}

			$row['_source'] = $this->ownSource();
			$rows[] = $this->ownFiles(row: $row);
		}

		return $rows;
	}//end ownMessages()

	/**
	 * The ids of the declared rows that are portaliq's own notices.
	 *
	 * @param array<int, array<string, mixed>> $declared The rows the declared collections returned.
	 *
	 * @return array<string, true>
	 *
	 * @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-portaliqs-own-notices-reach-the-residents-inbox-req-nap-009
	 */
	private function declaredOwnIds(array $declared): array {
		$seen = [];
		foreach ($declared as $row) {
			if (($row['_source']['register'] ?? '') === self::OWN_MESSAGES['register'] && ($row['_source']['schema'] ?? '') === self::OWN_MESSAGES['schema']) {
				$seen[$this->rowId(row: $row)] = true;
			}
		}

		return $seen;
	}//end declaredOwnIds()

	/**
	 * The provenance envelope of portaliq's own notices.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-portaliqs-own-notices-reach-the-residents-inbox-req-nap-009
	 */
	private function ownSource(): array {
		return [
			'appId' => 'portaliq',
			'label' => '',
			'register' => self::OWN_MESSAGES['register'],
			'schema' => self::OWN_MESSAGES['schema'],
			'collection' => self::OWN_MESSAGES['id'],
			'deletable' => true,
		];
	}//end ownSource()

	/**
	 * Add the files of one of portaliq's own messages, only when the sender
	 * marked it `withFiles` (a letter, a decision): the other notices skip the
	 * file lookup. The download goes through the same own source, scoped on
	 * the subject's reference.
	 *
	 * @param array<string, mixed> $row The verified own row.
	 *
	 * @return array<string, mixed> The row, with `_files` when it says it has files.
	 *
	 * @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-portaliqs-own-message-may-carry-files
	 */
	private function ownFiles(array $row): array {
		if (($row['withFiles'] ?? false) !== true) {
			return $row;
		}

		return $this->withFiles(row: $row, collection: PortalInboxReaderInterface::OWN_MESSAGES + ['filesDownload' => true]);
	}//end ownFiles()

	/**
	 * Add the message's files when its collection declares `filesDownload`,
	 * the same opt-in the single-object read honours. The row was already
	 * proven the subject's own by the scoped read it came from.
	 *
	 * @param array<string, mixed> $row        The verified row.
	 * @param array<string, mixed> $collection The declared inbox collection.
	 *
	 * @return array<string, mixed> The row, with `_files` when opted in.
	 *
	 * @spec openspec/specs/portal-inbox-reply/spec.md#requirement-files-that-came-with-a-message-open-req-ira-004
	 */
	private function withFiles(array $row, array $collection): array {
		$rowId = $this->rowId(row: $row);
		if ($this->files === null || ($collection['filesDownload'] ?? false) !== true || $rowId === '') {
			return $row;
		}

		$row['_files'] = $this->files->listFiles(
			register: (string)($collection['register'] ?? ''),
			schema: (string)($collection['schema'] ?? ''),
			id: $rowId
		);

		return $row;
	}//end withFiles()

	/**
	 * A row's id, whichever key the reader returned it under.
	 *
	 * @param array<string, mixed> $row The row.
	 *
	 * @return string The id, or '' when the row carries none.
	 */
	private function rowId(array $row): string {
		$self = (array)($row['@self'] ?? []);

		foreach ([($row['id'] ?? null), ($row['uuid'] ?? null), ($self['id'] ?? null)] as $candidate) {
			if ((is_string($candidate) === true || is_int($candidate) === true) && (string)$candidate !== '') {
				return (string)$candidate;
			}
		}

		return '';
	}//end rowId()

	/**
	 * Read one inbox collection, subject-scoped, through the standard reader.
	 *
	 * @param array<string, mixed> $subject The resolved subject.
	 * @param array<string, mixed> $collection The declared inbox collection.
	 * @param string $contributingApp The owning app (scopeClaim namespace).
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function readInboxCollection(array $subject, array $collection, string $contributingApp): array {
		$subjectRef = (string)($subject['subjectRef'] ?? '');

		// FAIL CLOSED. An inbox collection is subject data by definition, so a
		// read with no way to scope it must return nothing rather than
		// everything.
		//
		// PortalObjectReader is unscoped-by-omission on purpose: scopedFilters()
		// adds the scope filter only `if ($scopeField !== '' && $scopeValue !== '')`,
		// verifyScope()'s per-row check is guarded by `$scopeField !== ''`, and
		// findAll() runs with `_rbac: false, _multitenancy: false` because portal
		// subjects are not Nextcloud users. That combination is correct for
		// PortalContributionProvider::activePortalPages(), which reads
		// `portalPage` CONFIGURATION objects and documents the no-op — but on
		// this path the three of them line up into an unfiltered read of another
		// subject's records.
		//
		// The registry does not close it either: nothing in lib/Contribution/
		// validates `scopeField`, and the register schema types it as a bare
		// `string` with no minLength, described as omittable "on an anonymous
		// collection". This reader has no notion of anonymous — it selects on
		// `kind === 'inbox'` alone — so a contributing app that omits the field,
		// sends `""`, or sends a non-string that casts to `""` gets every row of
		// that schema. Same shape as opencatalogi#828.
		//
		// `via` counts as scoping: it joins one hop and filters the outer rows
		// itself (readViaCollection returns before scopedFilters is reached).
		// `scopeClaim` counts too: it resolves a server-side claim and returns []
		// when the claim is absent.
		if ($this->isScoped(collection: $collection) === false || $subjectRef === '') {
			$this->refuseUnscoped(collection: $collection, contributingApp: $contributingApp, hasSubject: ($subjectRef !== ''));
			return [];
		}

		// A message waits until its moment has passed (site-school-blocks).
		$rows = $this->readScoped(
			subject: $subject,
			collection: $collection,
			contributingApp: $contributingApp,
			scope: [
				'field' => (string)($collection['scopeField'] ?? 'subjectRef'),
				'subjectRef' => $subjectRef,
				'claim' => (string)($collection['scopeClaim'] ?? ''),
				'via' => ($collection['via'] ?? null),
			]
		);

		return (new VisibleFromGate())->rows(rows: $rows, collection: $collection);
	}//end readInboxCollection()

	/**
	 * Whether the collection declares a way to scope its rows: a scope field, a scope claim or a via.
	 *
	 * @param array<string, mixed> $collection The declared inbox collection.
	 *
	 * @return bool
	 */
	private function isScoped(array $collection): bool {
		return (string)($collection['scopeField'] ?? 'subjectRef') !== ''
			|| (string)($collection['scopeClaim'] ?? '') !== ''
			|| ($collection['via'] ?? null) !== null;
	}//end isScoped()

	/**
	 * Log that an unscoped inbox read is refused.
	 *
	 * @param array<string, mixed> $collection      The declared inbox collection.
	 * @param string               $contributingApp The owning app.
	 * @param bool                 $hasSubject      Whether the subject names a reference.
	 *
	 * @return void
	 */
	private function refuseUnscoped(array $collection, string $contributingApp, bool $hasSubject): void {
		$this->logger?->warning(
			'Portaliq: refusing an unscoped inbox read — the collection declares no scopeField, scopeClaim or via',
			[
				'app' => $contributingApp,
				'collection' => (string)($collection['id'] ?? ''),
				'register' => (string)($collection['register'] ?? ''),
				'schema' => (string)($collection['schema'] ?? ''),
				'hasSubject' => $hasSubject,
			]
		);
	}//end refuseUnscoped()

	/**
	 * The scoped read of one inbox collection, before the visible-from gate.
	 *
	 * @param array<string, mixed> $subject         The subject.
	 * @param array<string, mixed> $collection      The collection.
	 * @param string               $contributingApp The contributing app.
	 * @param array<string, mixed> $scope           The scope: `field`, `subjectRef`, `claim`, `via`.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function readScoped(array $subject, array $collection, string $contributingApp, array $scope): array {
		return $this->reader->readCollection(
			register: (string)($collection['register'] ?? ''),
			schema: (string)($collection['schema'] ?? ''),
			scopeField: (string)$scope['field'],
			subjectRef: (string)$scope['subjectRef'],
			organisation: (string)($subject['organisation'] ?? ''),
			limit: self::ROW_LIMIT,
			scopeClaim: (string)$scope['claim'],
			contributingApp: $contributingApp,
			via: $scope['via'],
			audience: (string)($subject['audience'] ?? ''),
			fields: ($collection['fields'] ?? null),
			filter: (array)($collection['filter'] ?? [])
		);
	}//end readScoped()
}//end class
