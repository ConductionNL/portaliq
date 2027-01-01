<?php

/**
 * Message Staff Controller
 *
 * The minimal staff-side reply capability for `guardian-direct-messages`:
 * create a group thread for a group the caller teaches, list own threads,
 * read/post/mark-read. Requires a Nextcloud session (`#[NoAdminRequired]`),
 * same posture as `NewsController`/`EventController`. The full per-group
 * INBOX aggregation view is `teacher-inbox-per-group`, a separate, stacked
 * change — this controller is deliberately just the reply/create primitive.
 *
 * @category Controller
 * @package  OCA\Portaliq\Controller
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
 * @spec openspec/changes/archive/2026-09-28-guardian-direct-messages/design.md#api-design
 */

declare(strict_types=1);

namespace OCA\Portaliq\Controller;

use OCA\Portaliq\Kernel\AppIdentity;
use OCA\Portaliq\Kernel\Contracts\PortalAccountServiceInterface;
use OCA\Portaliq\Kernel\Contracts\TeacherInboxServiceInterface;
use OCA\Portaliq\Service\Messaging\GuardianMessagingLeafInterface;
use OCA\Portaliq\Service\Messaging\ThreadSummary;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\JSONResponse;
use OCP\AppFramework\OCS\OCSForbiddenException;
use OCP\IRequest;
use OCP\IUserSession;

/**
 * Staff read/create/post/mark-read path for message threads.
 *
 * @spec openspec/changes/archive/2026-09-28-guardian-direct-messages/design.md#api-design
 */
class MessageStaffController extends Controller {
	/**
	 * Constructor.
	 *
	 * @param IRequest $request The request.
	 * @param IUserSession $userSession Resolves the calling staff member's Nextcloud user id, used as their subjectRef.
	 * @param GuardianMessagingLeafInterface $messaging The messaging leaf.
	 * @param TeacherInboxServiceInterface $inboxService Builds the per-group inbox view (teacher-inbox-per-group).
	 * @param PortalAccountServiceInterface|null $accounts Names the resident of a thread by their portal account.
	 */
	public function __construct(
		IRequest $request,
		private readonly IUserSession $userSession,
		private readonly GuardianMessagingLeafInterface $messaging,
		private readonly TeacherInboxServiceInterface $inboxService,
		private readonly ?PortalAccountServiceInterface $accounts = null,
	) {
		parent::__construct(appName: AppIdentity::APP_ID, request: $request);
	}//end __construct()

	/**
	 * The staff member's own inbox, bucketed by group.
	 *
	 * @return JSONResponse
	 *
	 * @spec openspec/specs/guardian-direct-messaging/spec.md#requirement-a-staff-members-inbox-is-bucketed-by-group-with-an-unread-count
	 */
	#[NoAdminRequired]
	public function inbox(): JSONResponse {
		$this->requireAuthenticatedStaff();
		return new JSONResponse($this->inboxService->inboxFor(staffRef: $this->staffRef()));
	}//end inbox()

	/**
	 * Create a group thread for a group the caller teaches.
	 *
	 * @param string $groupRef The group.
	 *
	 * @return JSONResponse `{id}` on success, 403 on refusal.
	 *
	 * @spec openspec/specs/guardian-direct-messaging/spec.md#requirement-a-group-thread-reaches-every-in-audience-guardian-replies-are-two-way
	 */
	#[NoAdminRequired]
	public function createGroupThread(string $groupRef): JSONResponse {
		$this->requireAuthenticatedStaff();
		$staffRef = $this->staffRef();
		$id = $this->messaging->createThread(kind: 'group', participantRefs: [], groupRef: $groupRef, createdBy: $staffRef);
		if ($id === null) {
			return new JSONResponse(['error' => 'forbidden'], Http::STATUS_FORBIDDEN);
		}

		return new JSONResponse(['id' => $id]);
	}//end createGroupThread()

	/**
	 * Every thread the staff member participates in, newest message first,
	 * each with the resident's name, the record link and what is unread.
	 *
	 * @return JSONResponse
	 *
	 * @spec openspec/changes/archive/2026-09-28-guardian-direct-messages/design.md#api-design
	 * @spec openspec/specs/guardian-direct-messaging/spec.md#requirement-the-staff-thread-list-names-the-resident-the-record-and-what-is-unread
	 */
	#[NoAdminRequired]
	public function threads(): JSONResponse {
		$this->requireAuthenticatedStaff();
		$staffRef = $this->staffRef();
		$summary  = new ThreadSummary(messaging: $this->messaging);
		$threads  = [];
		foreach ($this->messaging->listThreads(subjectRef: $staffRef, isStaff: true) as $thread) {
			$threads[] = $thread + [
				'residentName' => $this->residentName(thread: $thread, staffRef: $staffRef),
				'recordUrl' => (string)($thread['recordUrl'] ?? ''),
				'recordLabel' => (string)($thread['recordLabel'] ?? ''),
				'summary' => $summary->summaryOf(thread: $thread, readerRef: $staffRef, isStaff: true),
			];
		}

		usort($threads, static fn (array $one, array $two): int => self::movedAt(thread: $two) <=> self::movedAt(thread: $one));

		return new JSONResponse($threads);
	}//end threads()

	/**
	 * The display name of the resident in a thread: the portal account of the
	 * participant that is not the staff member, or '' when there is none.
	 *
	 * @param array<string, mixed> $thread   The thread.
	 * @param string               $staffRef The staff member's own subjectRef.
	 *
	 * @return string
	 *
	 * @spec openspec/specs/guardian-direct-messaging/spec.md#requirement-the-staff-thread-list-names-the-resident-the-record-and-what-is-unread
	 */
	private function residentName(array $thread, string $staffRef): string {
		foreach ((array)($thread['participantRefs'] ?? []) as $ref) {
			if (is_string($ref) === false || $ref === '' || $ref === $staffRef) {
				continue;
			}

			$account = $this->accounts?->findBySubjectRef(subjectRef: $ref);
			return trim((string)($account['displayName'] ?? ''));
		}

		return '';
	}//end residentName()

	/**
	 * When a thread last moved: its newest message, else its start.
	 *
	 * @param array<string, mixed> $thread The thread with its summary.
	 *
	 * @return string
	 */
	private static function movedAt(array $thread): string {
		$last = (string)($thread['summary']['lastSentAt'] ?? '');
		if ($last !== '') {
			return $last;
		}

		return (string)($thread['createdAt'] ?? '');
	}//end movedAt()

	/**
	 * Every message in a thread the staff member participates in.
	 *
	 * @param string $id The thread id.
	 *
	 * @return JSONResponse The messages, or 404.
	 *
	 * @spec openspec/specs/guardian-direct-messaging/spec.md#requirement-every-readpostmark-read-re-verifies-participation-server-side
	 */
	#[NoAdminRequired]
	public function messages(string $id): JSONResponse {
		$this->requireAuthenticatedStaff();
		$messages = $this->messaging->listMessages(threadId: $id, subjectRef: $this->staffRef(), isStaff: true);
		if ($messages === null) {
			return new JSONResponse(['error' => 'not_found'], Http::STATUS_NOT_FOUND);
		}

		return new JSONResponse($messages);
	}//end messages()

	/**
	 * Post a reply into a thread the staff member participates in.
	 *
	 * @param string $id The thread id.
	 * @param string $body The message body.
	 *
	 * @return JSONResponse 204 on success, 404 otherwise.
	 *
	 * @spec openspec/specs/guardian-direct-messaging/spec.md#requirement-every-readpostmark-read-re-verifies-participation-server-side
	 */
	#[NoAdminRequired]
	public function post(string $id, string $body): JSONResponse {
		$this->requireAuthenticatedStaff();
		$posted = $this->messaging->postMessage(threadId: $id, senderRef: $this->staffRef(), senderIsStaff: true, body: $body);
		if ($posted === false) {
			return new JSONResponse(['error' => 'not_found'], Http::STATUS_NOT_FOUND);
		}

		return new JSONResponse([], Http::STATUS_NO_CONTENT);
	}//end post()

	/**
	 * Mark a thread's messages read for the staff member.
	 *
	 * @param string $id The thread id.
	 *
	 * @return JSONResponse 204 on success, 404 otherwise.
	 *
	 * @spec openspec/specs/guardian-direct-messaging/spec.md#requirement-a-message-tracks-who-has-read-it
	 */
	#[NoAdminRequired]
	public function markRead(string $id): JSONResponse {
		$this->requireAuthenticatedStaff();
		$marked = $this->messaging->markThreadRead(threadId: $id, subjectRef: $this->staffRef(), isStaff: true);
		if ($marked === false) {
			return new JSONResponse(['error' => 'not_found'], Http::STATUS_NOT_FOUND);
		}

		return new JSONResponse([], Http::STATUS_NO_CONTENT);
	}//end markRead()

	/**
	 * The staff threads in the shape the manifest chat page lists: `{id, title, unread}`
	 * with the resident and the record in the title, newest message first. `?filter=unread`
	 * keeps the threads with unread messages, `?filter=waiting` those whose newest message
	 * is not the staff member's.
	 *
	 * @param string $filter Empty, `unread` or `waiting`.
	 *
	 * @return JSONResponse
	 *
	 * @spec openspec/specs/guardian-direct-messaging/spec.md#requirement-the-staff-thread-list-names-the-resident-the-record-and-what-is-unread
	 */
	#[NoAdminRequired]
	public function chatThreads(string $filter=''): JSONResponse {
		$rows = [];
		foreach ((array)$this->threads()->getData() as $thread) {
			$row = self::chatRow(thread: $thread, filter: $filter);
			if ($row !== null) {
				$rows[] = $row;
			}
		}

		return new JSONResponse($rows);
	}//end chatThreads()

	/**
	 * One staff thread as a chat list row, or null when the filter leaves it out.
	 *
	 * @param array<string, mixed> $thread The thread with its resident name and summary.
	 * @param string               $filter Empty, `unread` or `waiting`.
	 *
	 * @return array{id: string, title: string, unread: int}|null
	 */
	private static function chatRow(array $thread, string $filter): ?array {
		$summary = (array)($thread['summary'] ?? []);
		if (self::passesChatFilter(summary: $summary, filter: $filter) === false) {
			return null;
		}

		$id = (string)($thread['id'] ?? '');

		return ['id' => $id, 'title' => self::chatTitle(thread: $thread, fallback: $id), 'unread' => max(0, (int)($summary['unread'] ?? 0))];
	}//end chatRow()

	/**
	 * Whether a thread's summary passes the `unread` or `waiting` filter; any other filter passes everything.
	 *
	 * @param array<string, mixed> $summary The thread summary.
	 * @param string               $filter  Empty, `unread` or `waiting`.
	 *
	 * @return bool
	 */
	private static function passesChatFilter(array $summary, string $filter): bool {
		if ($filter === 'unread') {
			return (int)($summary['unread'] ?? 0) > 0;
		}

		if ($filter === 'waiting') {
			return empty($summary['lastSentAt']) === false && empty($summary['lastFromMe']) === true;
		}

		return true;
	}//end passesChatFilter()

	/**
	 * The chat row title: the resident and the record, else the fallback.
	 *
	 * @param array<string, mixed> $thread   The thread.
	 * @param string               $fallback The title when the thread names neither.
	 *
	 * @return string
	 */
	private static function chatTitle(array $thread, string $fallback): string {
		$title = trim(implode(' - ', array_filter([(string)($thread['residentName'] ?? ''), (string)($thread['recordLabel'] ?? '')])));
		if ($title === '') {
			return $fallback;
		}

		return $title;
	}//end chatTitle()

	/**
	 * Mark every thread of the staff member read: the chat page's Mark all as read action.
	 *
	 * @return JSONResponse 204 once every thread with unread messages is marked.
	 *
	 * @spec openspec/specs/guardian-direct-messaging/spec.md#requirement-a-message-tracks-who-has-read-it
	 */
	#[NoAdminRequired]
	public function chatMarkAllRead(): JSONResponse {
		$this->requireAuthenticatedStaff();
		$staffRef = $this->staffRef();
		foreach ((array)$this->threads()->getData() as $thread) {
			if ((int)($thread['summary']['unread'] ?? 0) > 0) {
				$this->messaging->markThreadRead(threadId: (string)($thread['id'] ?? ''), subjectRef: $staffRef, isStaff: true);
			}
		}

		return new JSONResponse([], Http::STATUS_NO_CONTENT);
	}//end chatMarkAllRead()

	/**
	 * One thread's messages in the shape the manifest chat page draws:
	 * `{id, side, author, text, time}`, `us` for the staff member's own messages.
	 * Participation is re-checked by the same read as `messages()`, and opening a thread
	 * marks it read for the staff member.
	 *
	 * @param string $id The thread id.
	 *
	 * @return JSONResponse The messages, or 404.
	 *
	 * @spec openspec/specs/guardian-direct-messaging/spec.md#requirement-every-readpostmark-read-re-verifies-participation-server-side
	 */
	#[NoAdminRequired]
	public function chatMessages(string $id): JSONResponse {
		$this->requireAuthenticatedStaff();
		$staffRef = $this->staffRef();
		$messages = $this->messaging->listMessages(threadId: $id, subjectRef: $staffRef, isStaff: true);
		if ($messages === null) {
			return new JSONResponse(['error' => 'not_found'], Http::STATUS_NOT_FOUND);
		}

		$this->messaging->markThreadRead(threadId: $id, subjectRef: $staffRef, isStaff: true);

		$rows = [];
		foreach ($messages as $index => $message) {
			$rows[] = self::chatMessageRow(message: ($message + ['id' => $index]), staffRef: $staffRef);
		}

		return new JSONResponse($rows);
	}//end chatMessages()

	/**
	 * One message in the chat page's shape: `us` when the staff member sent it.
	 *
	 * @param array<string, mixed> $message  The stored message, with its position as the id when it has none.
	 * @param string               $staffRef The staff member's own subjectRef.
	 *
	 * @return array{id: string, side: string, author: string, text: string, time: string}
	 */
	private static function chatMessageRow(array $message, string $staffRef): array {
		$side = 'them';
		if ((string)($message['senderRef'] ?? '') === $staffRef) {
			$side = 'us';
		}

		return [
			'id'     => (string)($message['id'] ?? ''),
			'side'   => $side,
			'author' => '',
			'text'   => (string)($message['body'] ?? ''),
			'time'   => (string)($message['sentAt'] ?? ''),
		];
	}//end chatMessageRow()

	/**
	 * Post a reply from the manifest chat page, which sends the text as `message`.
	 *
	 * @param string $id      The thread id.
	 * @param string $message The message text.
	 *
	 * @return JSONResponse 204 on success, 404 otherwise.
	 *
	 * @spec openspec/specs/guardian-direct-messaging/spec.md#requirement-every-readpostmark-read-re-verifies-participation-server-side
	 */
	#[NoAdminRequired]
	public function chatPost(string $id, string $message): JSONResponse {
		return $this->post(id: $id, body: $message);
	}//end chatPost()

	/**
	 * The staff authorization guard every `#[NoAdminRequired]` method calls
	 * FIRST, before any read or write (see `NewsController`'s identical
	 * guard for the full rationale).
	 *
	 * @return void
	 *
	 * @throws OCSForbiddenException When no Nextcloud user is authenticated.
	 */
	private function requireAuthenticatedStaff(): void {
		if ($this->userSession->getUser() === null) {
			throw new OCSForbiddenException('Authentication required');
		}
	}//end requireAuthenticatedStaff()

	/**
	 * The calling staff member's own subjectRef — their Nextcloud user id.
	 * Callers MUST call `requireAuthenticatedStaff()` first; this method
	 * itself performs no guard.
	 *
	 * @return string
	 */
	private function staffRef(): string {
		return (string)($this->userSession->getUser()?->getUID() ?? '');
	}//end staffRef()
}//end class
