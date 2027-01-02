<?php

/**
 * Portaliq Portal Contact Service
 *
 * A resident's own contacts: the list, invitations by e-mail, requests that
 * both sides approve, and removal.
 *
 * @category Service
 * @package  OCA\Portaliq\Service\Identity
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
 * @spec openspec/changes/archive/2026-11-25-own-contacts-and-invitations/tasks.md#t03
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Identity;

use DateInterval;
use DateTimeImmutable;
use OCA\Portaliq\Kernel\Contracts\PortalContactServiceInterface;
use OCA\Portaliq\Service\PortalObjectWriter;
use OCA\Portaliq\Service\ScopedCollectionReaderInterface;
use OCP\Security\ISecureRandom;

/**
 * A link is two rows, one per side, so each side reads only its own. Approval
 * sets both rows to `approved`. A contact sees a name and messages, never a
 * case: this service reads and writes `portalContact` and nothing else of the
 * resident's.
 *
 * @SuppressWarnings(PHPMD.CouplingBetweenObjects) -- reader, writer, mailer and the random source.
 * @SuppressWarnings(PHPMD.TooManyPublicMethods) -- one method per action a resident takes on a contact.
 * @SuppressWarnings(PHPMD.ExcessiveClassComplexity) -- The total is the sum of small private steps; each method stays under the method thresholds.
 *
 * @spec openspec/changes/archive/2026-11-25-own-contacts-and-invitations/tasks.md#t03
 */
class PortalContactService implements PortalContactServiceInterface {

	public const REGISTER = 'portaliq';

	public const SCHEMA = 'portalContact';

	public const FAILED = 'failed';

	/**
	 * How many invitations a resident may send in one day.
	 *
	 * @var int
	 */
	public const DAILY_LIMIT = 10;

	/**
	 * How long an invitation link works.
	 *
	 * @var string
	 */
	private const TTL = 'P14D';

	/**
	 * The longest message sent with an invitation.
	 *
	 * @var int
	 */
	private const MAX_MESSAGE = 500;

	/**
	 * The contact rows of a resident and the questions asked of them.
	 *
	 * @var ContactRows
	 */
	private readonly ContactRows $rows;

	/**
	 * The read side of a resident's contacts.
	 *
	 * @var ContactOverview
	 */
	private readonly ContactOverview $overview;

	/**
	 * Following an invitation link: accept, hold for a registration, join.
	 *
	 * @var ContactInvitationLink
	 */
	private readonly ContactInvitationLink $link;

	/**
	 * Constructor.
	 *
	 * @param ScopedCollectionReaderInterface $reader Reads contact rows and accounts.
	 * @param PortalObjectWriter $writer Writes contact rows.
	 * @param ISecureRandom $random Mints the one-time secret.
	 * @param PortalIdentityMailer $mailer Mails the invitation.
	 * @param PortalAccountLookup $accounts Reads an account's name.
	 */
	public function __construct(
		ScopedCollectionReaderInterface $reader,
		private readonly PortalObjectWriter $writer,
		private readonly ISecureRandom $random,
		private readonly PortalIdentityMailer $mailer,
		PortalAccountLookup $accounts,
	) {
		$this->rows     = new ContactRows(reader: $reader);
		$this->overview = new ContactOverview(rows: $this->rows);
		$this->link     = new ContactInvitationLink(reader: $reader, rows: $this->rows, writer: $writer, accounts: $accounts);
	}//end __construct()

	/**
	 * Invite someone by e-mail address.
	 *
	 * An address with an account gets an approval request, an address without
	 * one a mailed link valid for 14 days. The caller learns only that it was
	 * sent, so the answer does not say whether the address has an account.
	 *
	 * @param array<string, mixed> $subject The resident's session subject.
	 * @param string $email The address.
	 * @param string $message An optional short message.
	 * @param DateTimeImmutable|null $now The moment, for the daily limit and the expiry.
	 *
	 * @return string One of SENT, INVALID, LIMIT, DUPLICATE or FAILED.
	 *
	 * @spec openspec/changes/archive/2026-11-25-own-contacts-and-invitations/tasks.md#t03
	 */
	public function invite(array $subject, string $email, string $message, ?DateTimeImmutable $now=null): string {
		$owner        = (string)($subject['subjectRef'] ?? '');
		$organisation = (string)($subject['organisation'] ?? '');
		$email        = strtolower(trim($email));
		$message      = trim($message);
		if ($this->inviteFits(owner: $owner, organisation: $organisation, email: $email, message: $message) === false) {
			return self::INVALID;
		}

		$now     = ($now ?? new DateTimeImmutable());
		$rows    = $this->rows->rowsOf(owner: $owner, organisation: $organisation);
		$checked = $this->inviteRefusal(subject: $subject, rows: $rows, email: $email, now: $now);
		if ($checked['refusal'] !== '') {
			return $checked['refusal'];
		}

		if ($checked['account'] !== null) {
			return $this->request(subject: $subject, account: $checked['account'], message: $message, now: $now);
		}

		return $this->mailInvitation(subject: $subject, email: $email, message: $message, now: $now, row: null);
	}//end invite()

	/**
	 * The refusal of an invitation past the daily limit, to the resident's own
	 * account or to someone already invited or linked; else '' with the
	 * account the address has, if any.
	 *
	 * @param array<string, mixed>             $subject The resident's session subject.
	 * @param array<int, array<string, mixed>> $rows    The resident's contact rows.
	 * @param string                           $email   The normalised address.
	 * @param DateTimeImmutable                $now     The moment, for the daily limit.
	 *
	 * @return array{refusal: string, account: array<string, mixed>|null}
	 *
	 * @spec openspec/changes/archive/2026-11-25-own-contacts-and-invitations/tasks.md#t03
	 */
	private function inviteRefusal(array $subject, array $rows, string $email, DateTimeImmutable $now): array {
		if ($this->rows->sentToday(rows: $rows, now: $now) >= self::DAILY_LIMIT) {
			return ['refusal' => self::LIMIT, 'account' => null];
		}

		$account = $this->rows->accountByEmail(email: $email, organisation: (string)($subject['organisation'] ?? ''));
		if ($account !== null && (string)($account['subjectRef'] ?? '') === (string)($subject['subjectRef'] ?? '')) {
			return ['refusal' => self::INVALID, 'account' => null];
		}

		if ($this->rows->alreadyOpenOrLinked(rows: $rows, email: $email, account: $account) === true) {
			return ['refusal' => self::DUPLICATE, 'account' => null];
		}

		return ['refusal' => '', 'account' => $account];
	}//end inviteRefusal()

	/**
	 * Send an invitation again with a new link and a new 14 days.
	 *
	 * @param array<string, mixed> $subject The resident's session subject.
	 * @param string $id The invitation row.
	 * @param DateTimeImmutable|null $now The moment.
	 *
	 * @return string SENT, NOT_FOUND or FAILED.
	 *
	 * @spec openspec/changes/archive/2026-11-25-own-contacts-and-invitations/tasks.md#t03
	 */
	public function resend(array $subject, string $id, ?DateTimeImmutable $now=null): string {
		$row = $this->rows->ownRow(subject: $subject, id: $id, states: ['invited']);
		if ($row === null) {
			return self::NOT_FOUND;
		}

		$now = ($now ?? new DateTimeImmutable());
		if ((string)($row['email'] ?? '') === '') {
			// An approval request to an account has no link to send again.
			$this->update(subject: $subject, id: $id, data: ['sentAt' => $now->format(DATE_ATOM)]);
			return self::SENT;
		}

		return $this->mailInvitation(subject: $subject, email: (string)$row['email'], message: (string)($row['message'] ?? ''), now: $now, row: $row);
	}//end resend()

	/**
	 * Take an invitation or request back.
	 *
	 * @param array<string, mixed> $subject The resident's session subject.
	 * @param string $id The row.
	 *
	 * @return string SENT when done, else NOT_FOUND.
	 *
	 * @spec openspec/changes/archive/2026-11-25-own-contacts-and-invitations/tasks.md#t03
	 */
	public function withdraw(array $subject, string $id): string {
		return $this->endLink(subject: $subject, ending: ['id' => $id, 'from' => ['invited'], 'to' => 'withdrawn', 'theirs' => 'requested']);
	}//end withdraw()

	/**
	 * Remove an approved contact: both rows end, earlier messages stay.
	 *
	 * @param array<string, mixed> $subject The resident's session subject.
	 * @param string $id The row.
	 *
	 * @return string SENT when done, else NOT_FOUND.
	 *
	 * @spec openspec/changes/archive/2026-11-25-own-contacts-and-invitations/tasks.md#t03
	 */
	public function remove(array $subject, string $id): string {
		return $this->endLink(subject: $subject, ending: ['id' => $id, 'from' => ['approved'], 'to' => 'withdrawn', 'theirs' => 'approved']);
	}//end remove()

	/**
	 * Answer a request from another account.
	 *
	 * Accepting sets both rows to `approved`; declining sets both to
	 * `declined`, which the requester reads only as "not accepted".
	 *
	 * @param array<string, mixed> $subject The resident's session subject.
	 * @param string $id The request row.
	 * @param bool $accept Whether to accept.
	 *
	 * @return string SENT when done, else NOT_FOUND.
	 *
	 * @spec openspec/changes/archive/2026-11-25-own-contacts-and-invitations/tasks.md#t03
	 */
	public function respond(array $subject, string $id, bool $accept): string {
		if ($accept === true) {
			return $this->endLink(subject: $subject, ending: ['id' => $id, 'from' => ['requested'], 'to' => 'approved', 'theirs' => 'invited']);
		}

		return $this->endLink(
			subject: $subject,
			ending: ['id' => $id, 'from' => ['requested'], 'to' => 'withdrawn', 'theirs' => 'invited', 'theirTo' => 'declined']
		);
	}//end respond()

	/**
	 * A person who followed an invitation link and has an account now becomes
	 * the inviter's contact on both sides, without a second approval.
	 *
	 * @param array<string, mixed> $subject The new account's session subject.
	 * @param string $token The secret from the mail.
	 * @param string $displayName The new account's name.
	 * @param DateTimeImmutable|null $now The moment, for the expiry.
	 *
	 * @return string SENT when joined, else NOT_FOUND (also for an expired or used link).
	 *
	 * @spec openspec/changes/archive/2026-11-25-own-contacts-and-invitations/tasks.md#t05
	 */
	public function acceptInvitation(array $subject, string $token, string $displayName, ?DateTimeImmutable $now=null): string {
		return $this->link->accept(subject: $subject, token: $token, displayName: $displayName, now: $now);
	}//end acceptInvitation()

	/**
	 * A visitor who registers through an invitation link: the open
	 * invitation is held for the new account.
	 *
	 * @param string $token The secret from the invitation mail.
	 * @param string $newRef The new, not yet active account.
	 * @param string $organisation The tenant.
	 * @param DateTimeImmutable|null $now The moment to judge expiry against.
	 *
	 * @return bool Whether an open invitation was held.
	 *
	 * @spec openspec/changes/archive/2026-11-25-own-contacts-and-invitations/tasks.md#t05
	 */
	public function holdForRegistration(string $token, string $newRef, string $organisation, ?DateTimeImmutable $now=null): bool {
		return $this->link->holdForRegistration(token: $token, newRef: $newRef, organisation: $organisation, now: $now);
	}//end holdForRegistration()

	/**
	 * An account was activated: every invitation held for it joins both sides.
	 *
	 * @param array<string, mixed> $account The activated account: `subjectRef`, `organisation`, `displayName`.
	 * @param DateTimeImmutable|null $now The moment to judge expiry against.
	 *
	 * @return int How many invitations joined.
	 *
	 * @spec openspec/changes/archive/2026-11-25-own-contacts-and-invitations/tasks.md#t05
	 */
	public function joinOnActivation(array $account, ?DateTimeImmutable $now=null): int {
		return $this->link->joinOnActivation(account: $account, now: $now);
	}//end joinOnActivation()

	/**
	 * The address an open invitation went to, or ''.
	 *
	 * @param string $token The secret from the invitation mail.
	 * @param string $organisation The tenant of the portal being visited.
	 * @param DateTimeImmutable|null $now The moment to judge expiry against.
	 *
	 * @return string The address, or ''.
	 *
	 * @spec openspec/changes/archive/2026-11-25-own-contacts-and-invitations/tasks.md#t05
	 */
	public function invitationEmail(string $token, string $organisation, ?DateTimeImmutable $now=null): string {
		return $this->link->invitationEmail(token: $token, organisation: $organisation, now: $now);
	}//end invitationEmail()

	/**
	 * The resident's contacts, and what waits for an answer.
	 *
	 * @param string $owner The resident's subject reference.
	 * @param string $organisation The tenant.
	 *
	 * @return array<string, mixed> `incoming`, `outgoing` and `contacts` lists of rows, and `counts` per role.
	 *
	 * @spec openspec/changes/archive/2026-11-25-own-contacts-and-invitations/tasks.md#t03
	 */
	public function overview(string $owner, string $organisation): array {
		return $this->overview->overview(owner: $owner, organisation: $organisation);
	}//end overview()

	/**
	 * The approved contacts of a resident, each with the other account's
	 * reference, for choosing who takes part in a plan.
	 *
	 * @param string $owner The resident.
	 * @param string $organisation The tenant.
	 *
	 * @return array<int, array{id: string, ref: string, displayName: string, role: string, line: string}> The contacts.
	 *
	 * @spec openspec/changes/archive/2026-11-30-shared-plans-with-a-caseworker/tasks.md#t02
	 */
	public function approvedContacts(string $owner, string $organisation): array {
		return $this->overview->approvedContacts(owner: $owner, organisation: $organisation);
	}//end approvedContacts()

	/**
	 * The approved contacts' references of a resident, for a message thread.
	 *
	 * @param string $owner The resident.
	 * @param string $organisation The tenant.
	 *
	 * @return array<int, string> The other accounts' subject references.
	 *
	 * @spec openspec/changes/archive/2026-11-25-own-contacts-and-invitations/tasks.md#t07
	 */
	public function approvedRefs(string $owner, string $organisation): array {
		return $this->overview->approvedRefs(owner: $owner, organisation: $organisation);
	}//end approvedRefs()

	/**
	 * One approved contact of a resident by its row id, or null: the only
	 * people "Bericht sturen" may start a conversation with (REQ-ROC-001).
	 *
	 * @param string $owner The resident.
	 * @param string $organisation The tenant.
	 * @param string $id The resident's own contact row.
	 *
	 * @return array{id: string, ref: string, displayName: string, role: string, line: string}|null The contact.
	 *
	 * @spec openspec/changes/archive/2026-11-25-own-contacts-and-invitations/tasks.md#t07
	 */
	public function approvedContact(string $owner, string $organisation, string $id): ?array {
		return $this->overview->approvedContact(owner: $owner, organisation: $organisation, id: $id);
	}//end approvedContact()

	/**
	 * The names a resident knows their contacts by, per reference, so a
	 * conversation shows the other person's name on each side.
	 *
	 * @param string $owner The resident.
	 * @param string $organisation The tenant.
	 *
	 * @return array<string, string> Name by subject reference.
	 *
	 * @spec openspec/changes/archive/2026-11-25-own-contacts-and-invitations/tasks.md#t07
	 */
	public function contactNames(string $owner, string $organisation): array {
		return $this->overview->namesByRef(owner: $owner, organisation: $organisation);
	}//end contactNames()

	/**
	 * Ask an existing account to become a contact: two rows, one per side.
	 *
	 * @param array<string, mixed> $subject The inviter.
	 * @param array<string, mixed> $account The other account.
	 * @param string $message The message.
	 * @param DateTimeImmutable $now The moment.
	 *
	 * @return string SENT or FAILED.
	 */
	private function request(array $subject, array $account, string $message, DateTimeImmutable $now): string {
		$mine = $this->createMine(subject: $subject, account: $account, message: $message, now: $now);
		if ($mine === null) {
			return self::FAILED;
		}

		$this->createTheirs(subject: $subject, account: $account, message: $message, now: $now);

		return self::SENT;
	}//end request()

	/**
	 * The inviter's row: the other account, invited.
	 *
	 * @param array<string, mixed> $subject The inviter.
	 * @param array<string, mixed> $account The other account.
	 * @param string               $message The message.
	 * @param DateTimeImmutable    $now     The moment.
	 *
	 * @return array<string, mixed>|null The created row, or null when the write failed.
	 */
	private function createMine(array $subject, array $account, string $message, DateTimeImmutable $now): array|null {
		return $this->createSide(
			owner: (string)$subject['subjectRef'],
			organisation: (string)$subject['organisation'],
			data: [
				'contactRef'  => (string)$account['subjectRef'],
				'role'        => 'contact',
				'displayName' => (string)($account['displayName'] ?? ''),
				'state'       => 'invited',
				'message'     => $message,
				'sentAt'      => $now->format(DATE_ATOM),
			]
		);
	}//end createMine()

	/**
	 * The other account's row: the inviter, requested.
	 *
	 * @param array<string, mixed> $subject The inviter.
	 * @param array<string, mixed> $account The other account.
	 * @param string               $message The message.
	 * @param DateTimeImmutable    $now     The moment.
	 *
	 * @return void
	 */
	private function createTheirs(array $subject, array $account, string $message, DateTimeImmutable $now): void {
		$this->createSide(
			owner: (string)$account['subjectRef'],
			organisation: (string)$subject['organisation'],
			data: [
				'contactRef'  => (string)$subject['subjectRef'],
				'role'        => 'contact',
				'displayName' => (string)($subject['displayName'] ?? ''),
				'state'       => 'requested',
				'message'     => $message,
				'sentAt'      => $now->format(DATE_ATOM),
			]
		);
	}//end createTheirs()

	/**
	 * Write one side's contact row.
	 *
	 * @param string               $owner        The row's owner.
	 * @param string               $organisation The tenant.
	 * @param array<string, mixed> $data         The row.
	 *
	 * @return array<string, mixed>|null The created row, or null when the write failed.
	 */
	private function createSide(string $owner, string $organisation, array $data): array|null {
		return $this->writer->createObject(
			register: self::REGISTER,
			schema: self::SCHEMA,
			scopeField: 'owner',
			subjectRef: $owner,
			organisation: $organisation,
			data: $data
		);
	}//end createSide()

	/**
	 * Mint a link, store its hash and mail it. A mail that did not leave
	 * leaves the invitation in place to send again.
	 *
	 * @param array<string, mixed> $subject The inviter.
	 * @param string $email The address.
	 * @param string $message The message.
	 * @param DateTimeImmutable $now The moment.
	 * @param array<string, mixed>|null $row The existing invitation to renew, or null for a new one.
	 *
	 * @return string SENT or FAILED.
	 */
	private function mailInvitation(array $subject, string $email, string $message, DateTimeImmutable $now, ?array $row): string {
		$organisation = (string)$subject['organisation'];
		$token        = $this->random->generate(48, (ISecureRandom::CHAR_LOWER . ISecureRandom::CHAR_DIGITS));
		$data         = [
			'tokenHash' => hash('sha256', $token),
			'sentAt'    => $now->format(DATE_ATOM),
			'expiresAt' => $now->add(new DateInterval(self::TTL))->format(DATE_ATOM),
		];

		$saved = $this->storeInvitation(subject: $subject, details: ['email' => $email, 'message' => $message], data: $data, row: $row);

		if ($saved === null) {
			return self::FAILED;
		}

		$sent = $this->mailer->send(
			template: PortalIdentityMailer::TEMPLATE_CONTACT_INVITATION,
			email: $email,
			secret: $token,
			organisation: $organisation,
			portal: null,
			details: ['inviter' => (string)($subject['displayName'] ?? ''), 'message' => $message]
		);
		if ($sent === false) {
			return self::FAILED;
		}

		return self::SENT;
	}//end mailInvitation()

	/**
	 * Whether an invitation names an owner, a tenant, a valid address and a message that is not too long.
	 *
	 * @param string $owner        The inviter's subject reference.
	 * @param string $organisation The tenant.
	 * @param string $email        The address.
	 * @param string $message      The message.
	 *
	 * @return bool
	 */
	private function inviteFits(string $owner, string $organisation, string $email, string $message): bool {
		return $owner !== '' && $organisation !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) !== false && mb_strlen($message) <= self::MAX_MESSAGE;
	}//end inviteFits()

	/**
	 * Create the invitation row, or renew the existing one.
	 *
	 * @param array<string, mixed>      $subject The inviter.
	 * @param array<string, string>     $details The address and the message.
	 * @param array<string, string>     $data    The new link's hash and dates.
	 * @param array<string, mixed>|null $row     The existing invitation to renew, or null for a new one.
	 *
	 * @return array<string, mixed>|null The stored row, or null when it could not be stored.
	 */
	private function storeInvitation(array $subject, array $details, array $data, ?array $row): ?array {
		if ($row !== null) {
			return $this->update(subject: $subject, id: $this->rows->idOf(row: $row), data: $data);
		}

		return $this->writer->createObject(
			register: self::REGISTER,
			schema: self::SCHEMA,
			scopeField: 'owner',
			subjectRef: (string)$subject['subjectRef'],
			organisation: (string)$subject['organisation'],
			data: $data + [
				'role' => 'contact',
				'displayName' => $details['email'],
				'state' => 'invited',
				'email' => $details['email'],
				'message' => $details['message'],
			]
		);
	}//end storeInvitation()

	/**
	 * End both sides of a link: the resident's row and the other side's.
	 *
	 * @param array<string, mixed> $subject The resident.
	 * @param array{id: string, from: array<int, string>, to: string, theirs: string, theirTo?: string} $ending How the
	 *        link ends: the resident's row (`id`), the states it may be in (`from`), the state both rows end in
	 *        (`to`), the state the other side's row is expected to hold (`theirs`) and the state it ends in when
	 *        that is not `to` (`theirTo`).
	 *
	 * @return string SENT or NOT_FOUND.
	 */
	private function endLink(array $subject, array $ending): string {
		$id  = $ending['id'];
		$to  = $ending['to'];
		$row = $this->rows->ownRow(subject: $subject, id: $id, states: $ending['from']);
		if ($row === null) {
			return self::NOT_FOUND;
		}

		$this->update(subject: $subject, id: $id, data: ['state' => $to, 'tokenHash' => '']);
		$other   = (string)($row['contactRef'] ?? '');
		$theirTo = (string)($ending['theirTo'] ?? '');
		if ($theirTo === '') {
			$theirTo = $to;
		}


		$this->endCounterparts(subject: $subject, other: $other, theirs: $ending['theirs'], theirTo: $theirTo);

		return self::SENT;
	}//end endLink()

	/**
	 * Move the other side's rows about the resident from `$theirs` to `$theirTo`;
	 * nothing when there is no other side.
	 *
	 * @param array<string, mixed> $subject The resident.
	 * @param string               $other   The other side, or ''.
	 * @param string               $theirs  The state the other side's row is expected to hold.
	 * @param string               $theirTo The state the other side's row ends in.
	 *
	 * @return void
	 */
	private function endCounterparts(array $subject, string $other, string $theirs, string $theirTo): void {
		if ($other === '') {
			return;
		}

		foreach ($this->rows->rowsOf(owner: $other, organisation: (string)$subject['organisation']) as $counterpart) {
			if ($this->isCounterpart(counterpart: $counterpart, subject: $subject, theirs: $theirs) === true) {
				$this->setCounterpart(subject: $subject, other: $other, counterpart: $counterpart, theirTo: $theirTo);
			}
		}
	}//end endCounterparts()

	/**
	 * Whether the other side's row is about the resident and holds `$theirs`.
	 *
	 * @param array<string, mixed> $counterpart The other side's row.
	 * @param array<string, mixed> $subject     The resident.
	 * @param string               $theirs      The state the row is expected to hold.
	 *
	 * @return bool
	 */
	private function isCounterpart(array $counterpart, array $subject, string $theirs): bool {
		return (string)($counterpart['contactRef'] ?? '') === (string)$subject['subjectRef'] && (string)($counterpart['state'] ?? '') === $theirs;
	}//end isCounterpart()

	/**
	 * Write the other side's row in its new state.
	 *
	 * @param array<string, mixed> $subject     The resident.
	 * @param string               $other       The other side.
	 * @param array<string, mixed> $counterpart The other side's row.
	 * @param string               $theirTo     The state it ends in.
	 *
	 * @return void
	 */
	private function setCounterpart(array $subject, string $other, array $counterpart, string $theirTo): void {
		$this->writer->updateObject(
			register: self::REGISTER,
			schema: self::SCHEMA,
			scopeField: 'owner',
			subjectRef: $other,
			organisation: (string)$subject['organisation'],
			id: $this->rows->idOf(row: $counterpart),
			data: ['state' => $theirTo]
		);
	}//end setCounterpart()

	/**
	 * Write fields on one of the resident's own rows.
	 *
	 * @param array<string, mixed> $subject The resident.
	 * @param string $id The row.
	 * @param array<string, mixed> $data The fields.
	 *
	 * @return array<string, mixed>|null The written row, or null.
	 */
	private function update(array $subject, string $id, array $data): ?array {
		return $this->writer->updateObject(
			register: self::REGISTER,
			schema: self::SCHEMA,
			scopeField: 'owner',
			subjectRef: (string)$subject['subjectRef'],
			organisation: (string)$subject['organisation'],
			id: $id,
			data: $data
		);
	}//end update()

}//end class
