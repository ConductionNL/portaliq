<?php

/**
 * Portaliq Proposal Controller
 *
 * The two ways a change proposal gets made, and the two ways it gets decided.
 *
 * A portal subject proposes through the bearer-guarded portal route, against
 * the properties their contribution lists as proposable. A colleague with read
 * but not write on the record proposes through the staff route. Both write a
 * queued proposal and nothing else: the record itself is only ever touched by
 * a reviewer accepting one, with that reviewer's own rights.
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
 * @spec openspec/specs/change-proposal-queue/spec.md
 */

declare(strict_types=1);

namespace OCA\Portaliq\Controller;

use OCA\Portaliq\Kernel\AppIdentity;
use OCA\Portaliq\Kernel\Contracts\PortalCaseAccessGuardInterface;
use OCA\Portaliq\Kernel\Contracts\PortalContributionRegistryInterface;
use OCA\Portaliq\Kernel\Contracts\PortalObjectReaderInterface;
use OCA\Portaliq\Kernel\Contracts\BearerSessionResolverInterface;
use OCA\Portaliq\Kernel\Contracts\ProposalServiceInterface;
use OCA\Portaliq\Service\Proposals\ChangeProposalRequest;
use OCA\Portaliq\Service\Proposals\DeclaredProposableProperties;
use OCA\Portaliq\Service\Proposals\ProposalViews;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\AnonRateLimit;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\Attribute\PublicPage;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;
use OCP\IUser;
use OCP\IUserSession;

/**
 * Takes proposals and decides them.
 *
 * @spec openspec/specs/change-proposal-queue/spec.md
 *
 * @SuppressWarnings(PHPMD.ExcessiveParameterList) -- one dependency per step:
 * the session, the contribution allow-list, the record, the queue, the guard.
 * @SuppressWarnings(PHPMD.CouplingBetweenObjects)  -- see above.
 */
class ProposalController extends Controller {

	/**
	 * Constructor.
	 *
	 * @param IRequest $request The request.
	 * @param ProposalServiceInterface $proposals The queue itself.
	 * @param PortalContributionRegistryInterface $registry The contribution aggregator.
	 * @param PortalObjectReaderInterface $reader Reads the record being proposed about.
	 * @param BearerSessionResolverInterface $session Resolves a portal subject.
	 * @param PortalCaseAccessGuardInterface $guard Decides who may review.
	 * @param IUserSession $userSession The staff user, when there is one.
	 */
	public function __construct(
		IRequest $request,
		private readonly ProposalServiceInterface $proposals,
		private readonly PortalContributionRegistryInterface $registry,
		private readonly PortalObjectReaderInterface $reader,
		private readonly BearerSessionResolverInterface $session,
		private readonly PortalCaseAccessGuardInterface $guard,
		private readonly IUserSession $userSession,
	) {
		parent::__construct(appName: AppIdentity::APP_ID, request: $request);
	}//end __construct()

	/**
	 * Propose a change from the portal, as the bearer's subject.
	 *
	 * The request body carries `register`, `schema` and `id` (the record), `changes`
	 * (each `property` and `proposedValue`) and `note` (what the proposer says about it);
	 * see proposalInput() for how a missing field is read.
	 *
	 * @return JSONResponse The queued proposal, or a refusal.
	 *
	 * @spec openspec/specs/change-proposal-queue/spec.md
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 20, period: 60)]
	public function proposeFromPortal(): JSONResponse {
		['register' => $register, 'schema' => $schema, 'id' => $id, 'changes' => $changes, 'note' => $note] = $this->proposalInput();

		$subject = $this->session->resolveFromBearer($this->request->getHeader('Authorization'));
		if ($subject === null) {
			return new JSONResponse(['authenticated' => false], Http::STATUS_UNAUTHORIZED);
		}

		$match = $this->proposableFor(subject: $subject, register: $register, schema: $schema);
		if ($match === null) {
			return new JSONResponse(['error' => 'not_proposable'], Http::STATUS_FORBIDDEN);
		}

		$proposal = ['record' => ['register' => $register, 'schema' => $schema, 'id' => $id], 'match' => $match];
		$row      = $this->ownRecord(subject: $subject, proposal: $proposal);
		if ($row === null) {
			return new JSONResponse(['error' => 'not_yours'], Http::STATUS_FORBIDDEN);
		}

		$edit = ['changes' => $changes, 'note' => $note, 'row' => $row, 'proposedBy' => (string)($subject['subjectRef'] ?? '')];
		return $this->respond(
			result: $this->proposed(proposal: $proposal, edit: $edit),
			statuses: ['property_not_proposable' => Http::STATUS_UNPROCESSABLE_ENTITY],
			fallback: Http::STATUS_BAD_REQUEST
		);
	}//end proposeFromPortal()

	/**
	 * Propose a change as a colleague who may read the record but not write it.
	 *
	 * The properties a colleague may propose on are the ones the owning app's
	 * contribution declares on a `propose-change` action for this register and
	 * schema, joined across audiences. A `proposable` list in the request is
	 * not a parameter and is never read: the caller does not choose its own
	 * allow-list.
	 *
	 * The request body carries `register`, `schema`, `id`, `changes` and `note`, read
	 * as in proposalInput().
	 *
	 * @return JSONResponse The queued proposal, or a refusal.
	 *
	 * @spec openspec/specs/change-proposal-queue/spec.md
	 * @spec openspec/changes/archive/2026-11-30-change-proposals-reach-the-case-page/specs/change-proposal-queue/spec.md#requirement-the-colleague-route-takes-the-allow-list-from-the-server-req-cpc-003
	 * @spec openspec/changes/archive/2026-11-30-change-proposals-reach-the-case-page/tasks.md#t07
	 */
	#[NoAdminRequired]
	public function proposeAsColleague(): JSONResponse {
		['register' => $register, 'schema' => $schema, 'id' => $id, 'changes' => $changes, 'note' => $note] = $this->proposalInput();

		$colleague = $this->colleagueOn(register: $register, schema: $schema, id: $id);
		if ($colleague instanceof JSONResponse) {
			return $colleague;
		}

		$subject = compact('register', 'schema', 'id');

		return $this->proposeStaffChange(subject: $subject, proposal: ['changes' => $changes, 'proposable' => $colleague['proposable'], 'note' => $note], uid: $colleague['uid']);
	}//end proposeAsColleague()

	/**
	 * The record and the proposed change, read from the request.
	 *
	 * A number sent for `register`, `schema`, `id` or `note` reads as its string form; a
	 * missing or other non-string value reads as an empty string and a missing or
	 * non-array `changes` as an empty list, as the old parameter defaults did.
	 *
	 * @return array{register: string, schema: string, id: string, changes: array<int, array<string, mixed>>, note: string}
	 */
	private function proposalInput(): array {
		$input = ['register' => '', 'schema' => '', 'id' => '', 'changes' => [], 'note' => ''];
		foreach ($input as $key => $default) {
			$value = $this->request->getParam($key, $default);
			if (is_string($default) === true && (is_int($value) === true || is_float($value) === true)) {
				$value = (string) $value;
			}

			if (gettype($value) === gettype($default)) {
				$input[$key] = $value;
			}
		}

		return $input;
	}//end proposalInput()

	/**
	 * The signed-in user and the properties they may propose a change on for a record they can see, or the refusal.
	 *
	 * @param string $register The register the record lives in.
	 * @param string $schema   The schema the record lives in.
	 * @param string $id       The record.
	 *
	 * @return array{uid: string, proposable: array<int, string>}|JSONResponse 401 without a user, 403 when the user may not read the record, 403 when nothing is proposable.
	 */
	private function colleagueOn(string $register, string $schema, string $id): array|JSONResponse {
		$user = $this->userSession->getUser();
		if ($user === null) {
			return new JSONResponse(['error' => 'not_authenticated'], Http::STATUS_UNAUTHORIZED);
		}

		// A colleague proposes on a record they can see. Without this any
		// account could queue a proposal on whatever id it named.
		if ($this->guard->mayRead(register: $register, schema: $schema, id: $id) === false) {
			return new JSONResponse(['error' => 'forbidden'], Http::STATUS_FORBIDDEN);
		}

		$proposable = $this->declared()->forRecord(register: $register, schema: $schema);
		if ($proposable === []) {
			return new JSONResponse(['error' => 'not_proposable'], Http::STATUS_FORBIDDEN);
		}

		return ['uid' => $user->getUID(), 'proposable' => $proposable];
	}//end colleagueOn()

	/**
	 * Queue a colleague's proposed change and answer with the proposal, or the reason it was refused.
	 *
	 * @param array{register: string, schema: string, id: string} $subject The record.
	 * @param array{changes: array<string, mixed>, proposable: array<int, string>, note: string} $proposal The changes, the properties that may change and the note.
	 * @param string $uid The proposing user.
	 *
	 * @return JSONResponse The proposal, 422 or 400.
	 */
	private function proposeStaffChange(array $subject, array $proposal, string $uid): JSONResponse {
		// The snapshot is what the record says now, read as the
		// widget's context reads it. The accept compares the record
		// with this snapshot (ProposalService::drift()): an empty
		// snapshot made every property that had a value read as
		// drifted, so no colleague's proposal could be accepted.
		$row     = $this->subjectRowOf(proposal: ['subjectRegister' => $subject['register'], 'subjectSchema' => $subject['schema'], 'subjectId' => $subject['id']]);
		$request = new ChangeProposalRequest(
			subject: $subject,
			changes: $proposal['changes'],
			proposable: $proposal['proposable'],
			subjectRow: $row,
			proposedBy: $uid,
			channel: 'staff',
			note: $proposal['note']
		);

		return $this->respond(statuses: ['property_not_proposable' => Http::STATUS_UNPROCESSABLE_ENTITY], fallback: Http::STATUS_BAD_REQUEST, result: $this->proposals->proposeChange(request: $request));
	}//end proposeStaffChange()

	/**
	 * What the queue widget shows this user on one record: whether they may
	 * review its proposals, and the properties they may propose a change on,
	 * each with its value now.
	 *
	 * A user who may not read the record gets 403 and nothing about it.
	 * `available` is the one flag a case page gates its Proposals tab on:
	 * true for a reader who may review here or may propose a change here
	 * (decision 30 Nov 02:45Z, option a), so a colleague who may only
	 * propose reaches the widget too, while the reviewer queue
	 * (`GET /api/proposals`) stays reviewers-only.
	 *
	 * @param string $register The register the record lives in.
	 * @param string $schema The schema the record lives in.
	 * @param string $id The record.
	 *
	 * @return JSONResponse `{mayReview, proposable: [{property, value}], available}`, or a refusal.
	 *
	 * @spec openspec/changes/archive/2026-11-30-change-proposals-reach-the-case-page/specs/change-proposal-queue/spec.md#requirement-a-colleague-who-may-read-a-record-proposes-from-the-queue-widget-req-cpc-001
	 * @spec openspec/changes/archive/2026-11-30-change-proposals-reach-the-case-page/tasks.md#t07
	 */
	#[NoAdminRequired]
	public function context(string $register, string $schema, string $id): JSONResponse {
		$user = $this->readerOf(register: $register, schema: $schema, id: $id);
		if ($user instanceof JSONResponse) {
			return $user;
		}

		$subject   = ['subjectRegister' => $register, 'subjectSchema' => $schema, 'subjectId' => $id];
		$mayReview = $this->mayReview(user: $user, proposal: $subject);

		$properties = $this->declared()->forRecord(register: $register, schema: $schema);
		$row        = [];
		if ($properties !== []) {
			$row = $this->subjectRowOf(proposal: $subject);
		}

		$proposable = (new ProposalViews())->proposableRows(properties: $properties, row: $row);

		return new JSONResponse(
			[
				'mayReview'  => $mayReview,
				'proposable' => $this->proposals->titled(fields: $proposable, schema: $schema),
				'available'  => ($mayReview === true || $proposable !== []),
			]
		);
	}//end context()

	/**
	 * The signed-in colleague's own proposals on one record, any state.
	 *
	 * @param string $register The register the record lives in.
	 * @param string $schema The schema the record lives in.
	 * @param string $id The record.
	 *
	 * @return JSONResponse `{proposals}`, or a refusal.
	 *
	 * @spec openspec/changes/archive/2026-11-30-change-proposals-reach-the-case-page/specs/change-proposal-queue/spec.md#requirement-a-colleague-lists-their-own-proposals-on-a-record-req-cpc-002
	 */
	#[NoAdminRequired]
	public function mineOnRecord(string $register, string $schema, string $id): JSONResponse {
		$user = $this->readerOf(register: $register, schema: $schema, id: $id);
		if ($user instanceof JSONResponse) {
			return $user;
		}

		// Scoped on the session's own uid, then narrowed to this record and to
		// the staff channel: a portal proposer's reference is never a uid,
		// and only a colleague's proposal is theirs to see here.
		$own = (new ProposalViews())->staffOnRecord(
			proposals: $this->proposals->mine(proposedBy: $user->getUID()),
			register: $register,
			schema: $schema,
			id: $id
		);

		return new JSONResponse(['proposals' => $own]);
	}//end mineOnRecord()

	/**
	 * Withdraw your own colleague proposal while it is queued.
	 *
	 * @param string $id The proposal id.
	 *
	 * @return JSONResponse
	 *
	 * @spec openspec/changes/archive/2026-11-30-change-proposals-reach-the-case-page/specs/change-proposal-queue/spec.md#requirement-a-colleague-who-may-read-a-record-proposes-from-the-queue-widget-req-cpc-001
	 */
	#[NoAdminRequired]
	public function withdrawAsColleague(string $id): JSONResponse {
		$user = $this->userSession->getUser();
		if ($user === null) {
			return new JSONResponse(['error' => 'not_authenticated'], Http::STATUS_UNAUTHORIZED);
		}

		$proposal = $this->proposalById(id: $id);
		if ($proposal === null) {
			return new JSONResponse(['error' => 'not_found'], Http::STATUS_NOT_FOUND);
		}

		// Only a colleague's own staff proposal: a portal proposal is
		// withdrawn by its proposer on the portal route.
		if (($proposal['channel'] ?? '') !== 'staff') {
			return new JSONResponse(['error' => 'forbidden'], Http::STATUS_FORBIDDEN);
		}

		return $this->respond(
			result: $this->proposals->withdraw(proposal: $proposal, proposedBy: $user->getUID()),
			statuses: [],
			fallback: Http::STATUS_FORBIDDEN
		);
	}//end withdrawAsColleague()

	/**
	 * The queued proposals on one record.
	 *
	 * @param string $register The register the record lives in.
	 * @param string $schema The schema the record lives in.
	 * @param string $id The record.
	 * @param string $state The state to list.
	 *
	 * @return JSONResponse
	 *
	 * @spec openspec/specs/change-proposal-queue/spec.md
	 */
	#[NoAdminRequired]
	public function index(string $register, string $schema, string $id, string $state = ProposalServiceInterface::STATE_QUEUED): JSONResponse {
		$user = $this->userSession->getUser();
		if ($user === null) {
			return new JSONResponse(['error' => 'not_authenticated'], Http::STATUS_UNAUTHORIZED);
		}

		// The queue is a reviewer's view of somebody's record, so it is
		// gated on the same action and the same per-object read as
		// accepting one. Being logged in settles nothing here: the
		// register, schema and id all come from the caller, so without
		// this any account on the instance could read the proposals,
		// their notes and their proposed values on any record.
		$mayReview = $this->guard->mayAct(
			user: $user,
			register: $register,
			schema: $schema,
			id: $id,
			action: PortalCaseAccessGuardInterface::ACTION_REVIEW_PROPOSAL
		);
		if ($mayReview === false) {
			return new JSONResponse(['error' => 'forbidden'], Http::STATUS_FORBIDDEN);
		}

		$proposals = $this->proposals->forSubject(
			subject: ['register' => $register, 'schema' => $schema, 'id' => $id],
			state: $state
		);

		return new JSONResponse(['proposals' => $proposals]);
	}//end index()

	/**
	 * The bearer's own proposals, any state.
	 *
	 * @return JSONResponse
	 *
	 * @spec openspec/specs/change-proposal-queue/spec.md#requirement-a-proposer-can-list-their-own-proposals-req-cpq-005
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 20, period: 60)]
	public function mine(): JSONResponse {
		$subject = $this->session->resolveFromBearer($this->request->getHeader('Authorization'));
		if ($subject === null) {
			return new JSONResponse(['authenticated' => false], Http::STATUS_UNAUTHORIZED);
		}

		return new JSONResponse(['proposals' => $this->proposals->mine(proposedBy: (string)($subject['subjectRef'] ?? ''))]);
	}//end mine()

	/**
	 * Accept a proposal, writing the record as the reviewer.
	 *
	 * Refuses with 409 when the record moved since the proposal was made. The
	 * reviewer then sees both values and decides again, on the other route.
	 *
	 * @param string $id The proposal id.
	 *
	 * @return JSONResponse
	 *
	 * @spec openspec/specs/change-proposal-queue/spec.md
	 */
	#[NoAdminRequired]
	public function accept(string $id): JSONResponse {
		$decision = $this->decidable(id: $id);
		if ($decision instanceof JSONResponse) {
			return $decision;
		}

		return $this->respond(
			statuses: ['drifted' => Http::STATUS_CONFLICT],
			fallback: Http::STATUS_BAD_REQUEST,
			result: $this->proposals->accept(
				proposal: $decision['proposal'],
				subjectRow: $decision['subjectRow'],
				reviewer: $decision['reviewer']
			)
		);
	}//end accept()

	/**
	 * Accept a proposal the reviewer has been shown drift on and confirmed.
	 *
	 * Its own route, not a flag on the one above. Overwriting a change nobody
	 * reviewed is a decision somebody takes, and it should read like one at
	 * every layer.
	 *
	 * @param string $id The proposal id.
	 *
	 * @return JSONResponse
	 *
	 * @spec openspec/specs/change-proposal-queue/spec.md
	 */
	#[NoAdminRequired]
	public function acceptConfirmingDrift(string $id): JSONResponse {
		$decision = $this->decidable(id: $id);
		if ($decision instanceof JSONResponse) {
			return $decision;
		}

		return $this->respond(
			statuses: ['drifted' => Http::STATUS_CONFLICT],
			fallback: Http::STATUS_BAD_REQUEST,
			result: $this->proposals->acceptConfirmingDrift(
				proposal: $decision['proposal'],
				reviewer: $decision['reviewer']
			)
		);
	}//end acceptConfirmingDrift()

	/**
	 * Reject a proposal, with a reason.
	 *
	 * @param string $id The proposal id.
	 * @param string $reason Why it is rejected.
	 *
	 * @return JSONResponse
	 *
	 * @spec openspec/specs/change-proposal-queue/spec.md
	 */
	#[NoAdminRequired]
	public function reject(string $id, string $reason = ''): JSONResponse {
		$decision = $this->decidable(id: $id);
		if ($decision instanceof JSONResponse) {
			return $decision;
		}

		return $this->respond(
			result: $this->proposals->reject(proposal: $decision['proposal'], reviewer: $decision['reviewer'], reason: $reason),
			statuses: [],
			fallback: Http::STATUS_BAD_REQUEST
		);
	}//end reject()

	/**
	 * Withdraw your own proposal from the portal.
	 *
	 * @param string $id The proposal id.
	 *
	 * @return JSONResponse
	 *
	 * @spec openspec/specs/change-proposal-queue/spec.md
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 20, period: 60)]
	public function withdraw(string $id): JSONResponse {
		$subject = $this->session->resolveFromBearer($this->request->getHeader('Authorization'));
		if ($subject === null) {
			return new JSONResponse(['authenticated' => false], Http::STATUS_UNAUTHORIZED);
		}

		$proposal = $this->proposalById(id: $id);
		if ($proposal === null) {
			return new JSONResponse(['error' => 'not_found'], Http::STATUS_NOT_FOUND);
		}

		return $this->respond(
			result: $this->proposals->withdraw(proposal: $proposal, proposedBy: (string)($subject['subjectRef'] ?? '')),
			statuses: [],
			fallback: Http::STATUS_FORBIDDEN
		);
	}//end withdraw()

	/**
	 * The proposal, the record and the reviewer for a decision, or the refusal
	 * that stops it.
	 *
	 * @param string $id The proposal id.
	 *
	 * @return array{proposal: array<string, mixed>, subjectRow: array<string, mixed>, reviewer: string}|JSONResponse
	 */
	private function decidable(string $id): array|JSONResponse {
		$user = $this->userSession->getUser();
		if ($user === null) {
			return new JSONResponse(['error' => 'not_authenticated'], Http::STATUS_UNAUTHORIZED);
		}

		$proposal = $this->proposalById(id: $id);
		if ($proposal === null) {
			return new JSONResponse(['error' => 'not_found'], Http::STATUS_NOT_FOUND);
		}

		// Deciding is a write on somebody's record, so it is gated before
		// anything is read or written: a reviewer without write rights gets
		// the same refusal whether the proposal exists or not.
		if ($this->mayReview(user: $user, proposal: $proposal) === false) {
			return new JSONResponse(['error' => 'forbidden'], Http::STATUS_FORBIDDEN);
		}

		return ['proposal' => $proposal, 'subjectRow' => $this->subjectRowOf(proposal: $proposal), 'reviewer' => $user->getUID()];
	}//end decidable()

	/**
	 * The signed-in user when they may read the record, else the refusal:
	 * 401 without a session, 403 when the record is not theirs to read.
	 *
	 * @param string $register The register the record lives in.
	 * @param string $schema   The schema the record lives in.
	 * @param string $id       The record.
	 *
	 * @return IUser|JSONResponse
	 *
	 * @spec openspec/changes/archive/2026-11-30-change-proposals-reach-the-case-page/specs/change-proposal-queue/spec.md#requirement-a-colleague-who-may-read-a-record-proposes-from-the-queue-widget-req-cpc-001
	 */
	private function readerOf(string $register, string $schema, string $id): IUser|JSONResponse {
		$user = $this->userSession->getUser();
		if ($user === null) {
			return new JSONResponse(['error' => 'not_authenticated'], Http::STATUS_UNAUTHORIZED);
		}

		if ($this->guard->mayRead(register: $register, schema: $schema, id: $id) === false) {
			return new JSONResponse(['error' => 'forbidden'], Http::STATUS_FORBIDDEN);
		}

		return $user;
	}//end readerOf()

	/**
	 * Whether this user may review a proposal on its record.
	 *
	 * @param IUser                $user     The signed-in user.
	 * @param array<string, mixed> $proposal The proposal.
	 *
	 * @return bool
	 */
	private function mayReview(IUser $user, array $proposal): bool {
		return $this->guard->mayAct(
			user: $user,
			register: (string)($proposal['subjectRegister'] ?? ''),
			schema: (string)($proposal['subjectSchema'] ?? ''),
			id: (string)($proposal['subjectId'] ?? ''),
			action: PortalCaseAccessGuardInterface::ACTION_REVIEW_PROPOSAL
		);
	}//end mayReview()

	/**
	 * The record a proposal is on, or an empty record when it is gone.
	 *
	 * @param array<string, mixed> $proposal The proposal.
	 *
	 * @return array<string, mixed>
	 */
	private function subjectRowOf(array $proposal): array {
		$subjectRow = $this->reader->readObject(
			register: (string)($proposal['subjectRegister'] ?? ''),
			schema: (string)($proposal['subjectSchema'] ?? ''),
			scopeField: '',
			subjectRef: '',
			id: (string)($proposal['subjectId'] ?? ''),
			organisation: '',
			scopeClaim: '',
			contributingApp: '',
			audience: ''
		);

		return (array)($subjectRow ?? []);
	}//end subjectRowOf()

	/**
	 * One proposal by id, or null.
	 *
	 * @param string $id The proposal id.
	 *
	 * @return array<string, mixed>|null
	 */
	private function proposalById(string $id): ?array {
		if ($id === '') {
			return null;
		}

		return $this->reader->readObject(
			register: 'portaliq',
			schema: 'changeProposal',
			scopeField: '',
			subjectRef: '',
			id: $id,
			organisation: '',
			scopeClaim: '',
			contributingApp: '',
			audience: ''
		);
	}//end proposalById()

	/**
	 * The proposable properties this subject's contribution declares for a
	 * register and schema, and the action that carries them.
	 *
	 * @param array<string, mixed> $subject The resolved subject.
	 * @param string $register The register.
	 * @param string $schema The schema.
	 *
	 * @return array{action: array<string, mixed>, app: string, proposable: array<int, string>}|null
	 */
	private function proposableFor(array $subject, string $register, string $schema): ?array {
		$matches = $this->declared()->matchIn(
			aggregate: $this->registry->aggregateFor($subject),
			register: $register,
			schema: $schema
		);

		return ($matches[0] ?? null);
	}//end proposableFor()

	/**
	 * The record a portal proposal is about, read through the subject's own
	 * scoping: a record that is not theirs and one that does not exist
	 * answer identically, with null.
	 *
	 * @param array<string, mixed> $subject  The bearer's subject.
	 * @param array<string, mixed> $proposal The record asked for and the matched propose action.
	 *
	 * @return array<string, mixed>|null
	 */
	private function ownRecord(array $subject, array $proposal): ?array {
		$record = $proposal['record'];
		$action = $proposal['match']['action'];
		return $this->reader->readObject(
			register: $record['register'],
			schema: $record['schema'],
			scopeField: (string)($action['scopeField'] ?? 'subjectRef'),
			subjectRef: (string)($subject['subjectRef'] ?? ''),
			id: $record['id'],
			organisation: (string)($subject['organisation'] ?? ''),
			scopeClaim: (string)($action['scopeClaim'] ?? ''),
			contributingApp: $proposal['match']['app'],
			audience: (string)($subject['audience'] ?? '')
		);
	}//end ownRecord()

	/**
	 * Queue a portal proposal on the record that was read.
	 *
	 * @param array<string, mixed> $proposal The record and the matched propose action.
	 * @param array<string, mixed> $edit     The changes, the note, the read row and the proposer.
	 *
	 * @return array<string, mixed> What the service answered.
	 */
	private function proposed(array $proposal, array $edit): array {
		return $this->proposals->proposeChange(request: new ChangeProposalRequest(
			subject: $proposal['record'],
			changes: $edit['changes'],
			proposable: $proposal['match']['proposable'],
			subjectRow: $edit['row'],
			proposedBy: $edit['proposedBy'],
			channel: 'portal',
			note: $edit['note']
		));
	}//end proposed()

	/**
	 * The propose-change declarations of the contributing apps.
	 *
	 * @return DeclaredProposableProperties
	 */
	private function declared(): DeclaredProposableProperties {
		return new DeclaredProposableProperties(registry: $this->registry);
	}//end declared()

	/**
	 * Turn a service answer into a response: the answer itself, or its
	 * refusal under the status its error code maps to.
	 *
	 * @param array<string, mixed> $result   What the service answered.
	 * @param array<string, int>   $statuses The status per error code.
	 * @param int                  $fallback The status for any other error.
	 *
	 * @return JSONResponse
	 */
	private function respond(array $result, array $statuses, int $fallback): JSONResponse {
		if (isset($result['error']) === false) {
			return new JSONResponse($result);
		}

		return new JSONResponse($result, (new ProposalViews())->statusOf(result: $result, statuses: $statuses, fallback: $fallback));
	}//end respond()
}//end class
