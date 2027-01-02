<?php

/**
 * Portaliq Report Controller
 *
 * The reporting surface: filing a report without an account, coming back with
 * the receipt code, and, on the staff side, asking the custodian to say who
 * filed it.
 *
 * Three refusals shape this controller. The portal edge never returns a
 * contact detail, whatever the caller sends; every answer goes through
 * ReportProjection. A wrong code and an unknown code answer identically, and
 * both cost the caller a throttled attempt. And revealing is not something a
 * handler can do by reading harder: it is a separate request with a
 * motivation, answered by the group the case type named, which an instance
 * administrator is not a member of by virtue of being an administrator.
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
 * @spec openspec/specs/report-without-an-account/spec.md
 */

declare(strict_types=1);

namespace OCA\Portaliq\Controller;

use OCA\Portaliq\Kernel\AppIdentity;
use OCA\Portaliq\Kernel\Contracts\CaseTypeReaderInterface;
use OCA\Portaliq\Kernel\Contracts\PortalChallengeServiceInterface;
use OCA\Portaliq\Kernel\Contracts\PortalObjectReaderInterface;
use OCA\Portaliq\Kernel\Contracts\PortalResolverInterface;
use OCA\Portaliq\Kernel\Contracts\ReportIntakeServiceInterface;
use OCA\Portaliq\Kernel\Contracts\ReportProjectionInterface;
use OCA\Portaliq\Kernel\Contracts\ReportTermsServiceInterface;
use OCA\Portaliq\Kernel\Contracts\ReportThreadFactsInterface;
use OCA\Portaliq\Kernel\Contracts\ReportThreadServiceInterface;
use OCA\Portaliq\Service\Reports\ReportSubmission;
use OCA\Portaliq\Kernel\Contracts\RevealServiceInterface;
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
use OCA\Portaliq\Kernel\Contracts\RequestedPortalInterface;
use OCA\Portaliq\Service\Reports\RevealDecision;

/**
 * Files a report, runs its thread, and gates the reveal.
 *
 * @spec openspec/specs/report-without-an-account/spec.md
 *
 * @SuppressWarnings(PHPMD.ExcessiveParameterList) -- one dependency per step:
 * the portal, the challenge, intake, the thread, the terms, the reveal, the
 * projection, the record, the case type and the staff user.
 * @SuppressWarnings(PHPMD.CouplingBetweenObjects)  -- see above.
 * @SuppressWarnings(PHPMD.ExcessiveClassComplexity) -- one guarded route per
 * step of a report's life, for the reporter and for the staff lists.
 * @SuppressWarnings(PHPMD.TooManyMethods) -- the total is the sum of small private steps; each method stays under the method thresholds.
 */
class ReportController extends Controller {
	/**
	 * The register reports live in.
	 */
	private const REGISTER = 'portaliq';

	/**
	 * The schema recording a report.
	 */
	private const SCHEMA = 'portalReport';

	/**
	 * The schema recording a reveal request.
	 */
	private const REQUEST_SCHEMA = 'portalRevealRequest';

	/**
	 * The most rows one list reads per portal.
	 */
	private const LIST_LIMIT = 500;

	/**
	 * What a reveal request shows to staff: never a contact detail.
	 */
	private const REQUEST_FIELDS = ['reportRef', 'requestedBy', 'motivation', 'state', 'decidedBy', 'decidedAt', 'decisionReason', 'requestedAt'];

	/**
	 * Constructor.
	 *
	 * @param IRequest $request The request.
	 * @param PortalResolverInterface $portals Resolves the portal being visited.
	 * @param PortalChallengeServiceInterface $challenge The portal's own challenge.
	 * @param ReportIntakeServiceInterface $intake Accepts a report and mints its code.
	 * @param ReportThreadServiceInterface $threads Opens a thread and carries messages.
	 * @param ReportTermsServiceInterface $terms Where the declared terms stand.
	 * @param RevealServiceInterface $reveals Requests, refusals and reveals.
	 * @param ReportProjectionInterface $projection Strips the reporter from an answer.
	 * @param PortalObjectReaderInterface $reader Reads the report and the request.
	 * @param CaseTypeReaderInterface $caseTypes Reads the declaration.
	 * @param IUserSession $userSession The staff user, when there is one.
	 * @param RequestedPortalInterface $requestedPortal The RequestedPortal helper.
	 * @param ReportThreadFactsInterface $facts What the app that took the report shows its reporter.
	 */
	public function __construct(
		IRequest $request,
		private readonly PortalResolverInterface $portals,
		private readonly PortalChallengeServiceInterface $challenge,
		private readonly ReportIntakeServiceInterface $intake,
		private readonly ReportThreadServiceInterface $threads,
		private readonly ReportTermsServiceInterface $terms,
		private readonly RevealServiceInterface $reveals,
		private readonly ReportProjectionInterface $projection,
		private readonly PortalObjectReaderInterface $reader,
		private readonly CaseTypeReaderInterface $caseTypes,
		private readonly IUserSession $userSession,
		private readonly RequestedPortalInterface $requestedPortal,
		private readonly ReportThreadFactsInterface $facts,
	) {
		parent::__construct(appName: AppIdentity::APP_ID, request: $request);
	}//end __construct()

	/**
	 * File a report. No session, no address, no verification.
	 *
	 * The request body carries `caseType` (the case type whose declaration governs
	 * it), `register` and `schema` (where the case type lives), `report` (`subject`,
	 * `body` and the answers), `contact` (what the reporter chose to give) and the
	 * challenge: `nonce`, `solution`, `expiresAt` and `signature`. See filingFields()
	 * for how a missing or wrongly typed field is read.
	 *
	 * @return JSONResponse The receipt code, once.
	 *
	 * @spec openspec/specs/report-without-an-account/spec.md
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 10, period: 60)]
	public function file(): JSONResponse {
		$fields = $this->filingFields();
		$site = $this->portals->resolve(request: $this->request, portalSlug: $this->requestedPortal->slug(request: $this->request));
		if ($site === null) {
			return new JSONResponse(['error' => 'portal_not_found'], Http::STATUS_NOT_FOUND);
		}

		$filing = new ReportFiling(site: $site, report: $fields['report']);
		$filing->contact   = $fields['contact'];
		$filing->caseType  = $fields['caseType'];
		$filing->register  = $fields['register'];
		$filing->schema    = $fields['schema'];
		$filing->challenge = $fields['challenge'];
		return $this->fileReport(filing: $filing);
	}//end file()

	/**
	 * The fields of a filing, read from the request.
	 *
	 * A missing or non-string text field reads as '', a missing or non-array
	 * `report` or `contact` as [], and `expiresAt` as its integer value when it is
	 * a whole number (as the framework cast it for the old int parameter), else 0.
	 *
	 * @return array<string, mixed> `caseType`, `register`, `schema`, `report`, `contact` and `challenge`
	 *                              (`nonce`, `solution`, `expiresAt` and `signature`).
	 */
	private function filingFields(): array {
		$text = [];
		foreach (['caseType', 'register', 'schema', 'nonce', 'solution', 'signature'] as $key) {
			$value      = $this->request->getParam($key, '');
			$text[$key] = '';
			if (is_string($value) === true) {
				$text[$key] = $value;
			}
		}

		$lists = [];
		foreach (['report', 'contact'] as $key) {
			$value       = $this->request->getParam($key, []);
			$lists[$key] = [];
			if (is_array($value) === true) {
				$lists[$key] = $value;
			}
		}

		$expiresAt = filter_var($this->request->getParam('expiresAt', 0), FILTER_VALIDATE_INT);
		if ($expiresAt === false) {
			$expiresAt = 0;
		}

		return [
			'caseType'  => $text['caseType'],
			'register'  => $text['register'],
			'schema'    => $text['schema'],
			'report'    => $lists['report'],
			'contact'   => $lists['contact'],
			'challenge' => ['nonce' => $text['nonce'], 'solution' => $text['solution'], 'expiresAt' => $expiresAt, 'signature' => $text['signature']],
		];
	}//end filingFields()

	/**
	 * File a report on a portal that exists: refused without the
	 * challenge's credential or without a body; else accepted, and its code
	 * answered once.
	 *
	 * @param ReportFiling $filing The filing.
	 *
	 * @return JSONResponse
	 */
	private function fileReport(ReportFiling $filing): JSONResponse {
		if ($this->checkReporterCredential(filing: $filing) === false) {
			return new JSONResponse(['error' => 'challenge_failed'], Http::STATUS_FORBIDDEN);
		}

		if (trim((string)($filing->report['body'] ?? '')) === '') {
			return new JSONResponse(['error' => 'report_empty'], Http::STATUS_BAD_REQUEST);
		}

		$accepted = $this->acceptedReport(filing: $filing);
		if ($accepted === null) {
			return new JSONResponse(['error' => 'not_accepted'], Http::STATUS_SERVICE_UNAVAILABLE);
		}

		// The only time the code exists outside the reporter's hands.
		return new JSONResponse([
			'code' => $accepted['code'],
			'codeShownOnce' => true,
			'recoverable' => false,
		]);
	}//end fileReport()

	/**
	 * The report the intake accepts, with its code, or null.
	 *
	 * @param ReportFiling $filing The filing.
	 *
	 * @return array{code: string, reportId: string}|null
	 */
	private function acceptedReport(ReportFiling $filing): ?array {
		return $this->intake->acceptSubmission(
			submission: new ReportSubmission(
				portal: (string)($filing->site['slug'] ?? ''),
				caseType: $filing->caseType,
				report: $filing->report,
				contact: $filing->contact,
				caseTypeRegister: $filing->register,
				caseTypeSchema: $filing->schema
			)
		);
	}//end acceptedReport()

	/**
	 * Whether the filing carries the credential this endpoint authenticates with.
	 *
	 * A report is filed with no session, no account and no address, so the only
	 * credential the request carries is the portal's own challenge: a honeypot
	 * and a proof of work, issued by this instance and checked by it. Nothing
	 * here calls a challenge vendor, because a request to one would tell that
	 * vendor somebody is on the whistleblowing page.
	 *
	 * accepts() runs the honeypot first and then the proof of work, and answers
	 * true when the operator switched the challenge off, so it is called
	 * unconditionally rather than behind isEnabled(): the honeypot costs
	 * nothing and should not be skipped with it.
	 *
	 * @param ReportFiling $filing The filing, with the challenge proof it carried.
	 *
	 * @return bool Whether the credential checks out.
	 *
	 * @spec openspec/specs/report-without-an-account/spec.md
	 */
	private function checkReporterCredential(ReportFiling $filing): bool {
		return $this->challenge->accepts(
			site: $filing->site,
			surface: 'report',
			submission: $filing->report,
			nonce: $filing->challenge['nonce'],
			solution: $filing->challenge['solution'],
			expiresAt: $filing->challenge['expiresAt'],
			signature: $filing->challenge['signature']
		);
	}//end checkReporterCredential()

	/**
	 * The report a receipt code opens, or null when it opens none.
	 *
	 * The receipt code IS the reporter's credential: it is the whole identity
	 * behind the thread, there is no session and no account to fall back on,
	 * and a wrong code is answered exactly like an unknown one so that nothing
	 * says whether a report exists.
	 *
	 * @param string $code The receipt code presented in the request.
	 * @param string $address The caller's address, which the throttle counts
	 *                        a wrong code against and nothing else keeps.
	 *
	 * @return array<string, mixed>|null The report, or null when the code opens none.
	 *
	 * @spec openspec/specs/report-without-an-account/spec.md
	 */
	private function resolveReporterCredential(string $code, string $address): ?array {
		return $this->threads->openByCode(code: $code, address: $address);
	}//end resolveReporterCredential()

	/**
	 * Open the thread behind a receipt code.
	 *
	 * @param string $code The receipt code.
	 *
	 * @return JSONResponse The report, the visible messages, the terms and the declared facts.
	 *
	 * @spec openspec/specs/report-without-an-account/spec.md
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 10, period: 60)]
	public function thread(string $code): JSONResponse {
		$report = $this->resolveReporterCredential(code: $code, address: $this->request->getRemoteAddress());
		if ($report === null) {
			// A wrong code and an unknown code are the same answer. Anything
			// else would say whether a report exists.
			return new JSONResponse(['error' => 'code_not_valid'], Http::STATUS_UNAUTHORIZED);
		}

		$view = $this->projection->one(report: $report);

		return new JSONResponse([
			'report' => $view,
			'messages' => $this->threads->messagesForReporter(reportId: (string)$view['id']),
			'terms' => $this->terms->forReport(caseType: $this->declarationFor(report: $report), report: $report),
			// What the app that took the report declares its reporter sees
			// about the case, such as where it stands (REQ-RWA-003).
			'facts' => $this->facts->forReport(report: $view),
		]);
	}//end thread()

	/**
	 * Answer on the thread, as the reporter.
	 *
	 * @param string $code The receipt code.
	 * @param string $body What they write.
	 *
	 * @return JSONResponse
	 *
	 * @spec openspec/specs/report-without-an-account/spec.md
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 20, period: 60)]
	public function answer(string $code, string $body): JSONResponse {
		$report = $this->resolveReporterCredential(code: $code, address: $this->request->getRemoteAddress());
		if ($report === null) {
			return new JSONResponse(['error' => 'code_not_valid'], Http::STATUS_UNAUTHORIZED);
		}

		$view = $this->projection->one(report: $report);
		$written = $this->threads->write(reportId: (string)$view['id'], author: 'reporter', body: $body);
		if ($written === false) {
			return new JSONResponse(['error' => 'not_written'], Http::STATUS_BAD_REQUEST);
		}

		return new JSONResponse(['written' => true]);
	}//end answer()

	/**
	 * One report as a handler reads it: everything but who filed it.
	 *
	 * @param string $id The report.
	 *
	 * @return JSONResponse
	 *
	 * @spec openspec/specs/report-without-an-account/spec.md
	 */
	#[NoAdminRequired]
	public function show(string $id): JSONResponse {
		$user = $this->userSession->getUser();
		if ($user === null) {
			return new JSONResponse(['error' => 'not_authenticated'], Http::STATUS_UNAUTHORIZED);
		}

		$report = $this->handledReport(id: $id, user: $user);
		if ($report === null) {
			return new JSONResponse(['error' => 'report_not_found'], Http::STATUS_NOT_FOUND);
		}

		return new JSONResponse([
			'report' => $this->projection->one(report: $report),
			'messages' => $this->threads->allMessages(reportId: $id),
			'terms' => $this->terms->forReport(caseType: $this->declarationFor(report: $report), report: $report),
			'revealRequests' => $this->requestsOf(reportId: $id),
		]);
	}//end show()

	/**
	 * The reports this user may handle, on every published portal, newest
	 * first, each through the projection and with its terms. A report of a
	 * case type the user does not handle is left out, so the list is no
	 * oracle for which reports there are.
	 *
	 * @return JSONResponse `{results, total}`.
	 *
	 * @spec openspec/specs/report-pages/spec.md#requirement-handlers-see-reports-through-the-projection-only-req-irp-004
	 */
	#[NoAdminRequired]
	public function index(): JSONResponse {
		$user = $this->userSession->getUser();
		if ($user === null) {
			return new JSONResponse(['error' => 'not_authenticated'], Http::STATUS_UNAUTHORIZED);
		}

		$results = [];
		foreach ($this->portals->allPublishedPortals() as $portal) {
			$slug = (string)($portal['slug'] ?? '');
			if ($slug === '') {
				continue;
			}

			$results = $this->withHandled(results: $results, user: $user, slug: $slug);
		}

		return $this->newestFirst(results: $results);
	}//end index()

	/**
	 * The list with the reports of one portal this user may handle added, each through the projection and with its terms.
	 *
	 * @param array<int, array<string, mixed>> $results The list so far.
	 * @param IUser                            $user    The handler.
	 * @param string                           $slug    The portal slug.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function withHandled(array $results, IUser $user, string $slug): array {
		$rows = $this->portalReports(slug: $slug);
		foreach ($rows as $row) {
			$caseType = $this->declarationFor(report: $row);
			if ($this->reveals->mayHandle(user: $user, caseType: $caseType) === false) {
				continue;
			}

			$results[] = $this->projection->one(report: $row) + ['terms' => $this->terms->forReport(caseType: $caseType, report: $row)];
		}

		return $results;
	}//end withHandled()

	/**
	 * One portal's reports.
	 *
	 * @param string $slug The portal slug.
	 *
	 * @return array<int|string, mixed>
	 */
	private function portalReports(string $slug): array {
		return $this->reader->readCollection(
			register: self::REGISTER,
			schema: self::SCHEMA,
			scopeField: 'portal',
			subjectRef: $slug,
			limit: self::LIST_LIMIT
		);
	}//end portalReports()

	/**
	 * The list answer, newest first.
	 *
	 * @param array<int, array<string, mixed>> $results The reports.
	 *
	 * @return JSONResponse `{results, total}`.
	 */
	private function newestFirst(array $results): JSONResponse {
		usort($results, static fn (array $one, array $two): int => strcmp((string)($two['receivedAt'] ?? ''), (string)($one['receivedAt'] ?? '')));

		return new JSONResponse(['results' => $results, 'total' => count($results)]);
	}//end newestFirst()

	/**
	 * The reveal requests waiting for this user's answer: those on reports of
	 * case types whose custodian group the user is in. An administrator
	 * outside that group gets none.
	 *
	 * @return JSONResponse `{results, total}`, each with the report's subject.
	 *
	 * @spec openspec/specs/report-pages/spec.md#requirement-the-custodian-decides-a-reveal-on-a-screen-of-their-own-req-irp-006
	 */
	#[NoAdminRequired]
	public function revealRequests(): JSONResponse {
		$user = $this->userSession->getUser();
		if ($user === null) {
			return new JSONResponse(['error' => 'not_authenticated'], Http::STATUS_UNAUTHORIZED);
		}

		$results = [];
		$pending = $this->reader->readCollection(
			register: self::REGISTER,
			schema: self::REQUEST_SCHEMA,
			scopeField: 'state',
			subjectRef: 'pending',
			limit: self::LIST_LIMIT
		);
		foreach ($pending as $request) {
			$report = $this->report(id: (string)($request['reportRef'] ?? ''));
			if ($report === null || $this->reveals->isCustodian(user: $user, caseType: $this->declarationFor(report: $report)) === false) {
				continue;
			}

			$results[] = $this->requestView(request: $request) + ['subject' => (string)($report['subject'] ?? '')];
		}

		return new JSONResponse(['results' => $results, 'total' => count($results)]);
	}//end revealRequests()

	/**
	 * Write on the thread, as a handler.
	 *
	 * @param string $id The report.
	 * @param string $body What they write.
	 * @param bool $visibleToReporter Whether the reporter may read it.
	 * @param bool $isFeedback Whether this reply is the feedback the report's
	 *                         feedback term asks for; only a reply the
	 *                         reporter may read can be.
	 *
	 * @return JSONResponse
	 *
	 * @spec openspec/specs/report-without-an-account/spec.md
	 *
	 * @SuppressWarnings(PHPMD.BooleanArgumentFlag) -- request-bound fields, not
	 * mode switches: one is stored on the message as its visibility, the other
	 * records the report's feedback moment. Splitting the method would fork the route.
	 */
	#[NoAdminRequired]
	public function reply(string $id, string $body, bool $visibleToReporter = false, bool $isFeedback = false): JSONResponse {
		$user = $this->userSession->getUser();
		if ($user === null) {
			return new JSONResponse(['error' => 'not_authenticated'], Http::STATUS_UNAUTHORIZED);
		}

		$report = $this->handledReport(id: $id, user: $user);
		if ($report === null) {
			return new JSONResponse(['error' => 'report_not_found'], Http::STATUS_NOT_FOUND);
		}

		$reply = ['body' => $body, 'visibleToReporter' => $visibleToReporter, 'isFeedback' => $isFeedback];

		return $this->writeReply(id: $id, report: $report, user: $user, reply: $reply);
	}//end reply()

	/**
	 * Write a handler's reply to a report and meet the terms it meets.
	 *
	 * @param string               $id     The report's id.
	 * @param array<string, mixed> $report The report the handler replies to.
	 * @param IUser                $user   The handler.
	 * @param array{body: string, visibleToReporter: bool, isFeedback: bool} $reply What they write and how it is marked.
	 *
	 * @return JSONResponse
	 */
	private function writeReply(string $id, array $report, IUser $user, array $reply): JSONResponse {
		// Feedback the reporter cannot read meets no term: refused before
		// anything lands, so the handler can correct the choice.
		if ($reply['isFeedback'] === true && $reply['visibleToReporter'] === false) {
			return new JSONResponse(['error' => 'feedback_must_be_visible'], Http::STATUS_BAD_REQUEST);
		}

		$written = $this->threads->write(
			reportId: $id,
			author: 'handler',
			body: $reply['body'],
			// A note is internal unless the handler says otherwise. On this
			// surface the safe default is the one that does not reach the
			// reporter.
			visibleToReporter: $reply['visibleToReporter'],
			authorName: $user->getDisplayName()
		);
		if ($written === false) {
			return new JSONResponse(['error' => 'not_written'], Http::STATUS_BAD_REQUEST);
		}

		$this->recordReplyTerms(report: $report, visibleToReporter: $reply['visibleToReporter'], isFeedback: $reply['isFeedback']);

		return new JSONResponse(['written' => true]);
	}//end writeReply()

	/**
	 * Meet the terms a written reply meets: the acknowledgement and the feedback.
	 *
	 * @param array<string, mixed> $report            The report.
	 * @param bool                 $visibleToReporter Whether the reporter may read the reply.
	 * @param bool                 $isFeedback        Whether the handler marked it as the feedback.
	 *
	 * @return void
	 */
	private function recordReplyTerms(array $report, bool $visibleToReporter, bool $isFeedback): void {
		// The first message the reporter may read acknowledges the report:
		// the acknowledgement term is met (REQ-RWA-006).
		if ($visibleToReporter === true) {
			$this->threads->acknowledge(report: $report);
		}

		// A reply the handler marked as the feedback meets the feedback term
		// (decision 3 Dec 2026: an explicit choice on the reply, Wbk art. 2a).
		if ($isFeedback === true) {
			$this->threads->recordFeedback(report: $report);
		}
	}//end recordReplyTerms()

	/**
	 * Ask to learn who filed a report.
	 *
	 * @param string $id The report.
	 * @param string $motivation Why they need to know.
	 *
	 * @return JSONResponse The recorded request, or a refusal.
	 *
	 * @spec openspec/specs/report-without-an-account/spec.md
	 */
	#[NoAdminRequired]
	public function requestReveal(string $id, string $motivation = ''): JSONResponse {
		$user = $this->userSession->getUser();
		if ($user === null) {
			return new JSONResponse(['error' => 'not_authenticated'], Http::STATUS_UNAUTHORIZED);
		}

		if ($this->handledReport(id: $id, user: $user) === null) {
			return new JSONResponse(['error' => 'report_not_found'], Http::STATUS_NOT_FOUND);
		}

		$recorded = $this->reveals->request(reportId: $id, requestedBy: $user->getUID(), motivation: $motivation);
		if ($recorded === null) {
			// No motivation, no request. Nothing is written, so nothing can
			// later be mistaken for one the custodian never saw.
			return new JSONResponse(['error' => 'motivation_required'], Http::STATUS_BAD_REQUEST);
		}

		return new JSONResponse(['state' => 'pending'], Http::STATUS_CREATED);
	}//end requestReveal()

	/**
	 * Answer a reveal request, as the custodian the case type named.
	 *
	 * @param string $id The request.
	 * @param bool $allow Whether it is allowed.
	 * @param string $reason What the custodian says about their answer.
	 *
	 * @return JSONResponse The contact details on an allowed reveal, the
	 *                      refusal otherwise.
	 *
	 * @spec openspec/specs/report-without-an-account/spec.md
	 *
	 * @SuppressWarnings(PHPMD.BooleanArgumentFlag) -- request-bound field: the
	 * custodian's answer is the payload of this endpoint, and it is recorded on
	 * the request alongside $reason. Two routes would record one decision.
	 */
	#[NoAdminRequired]
	public function decideReveal(string $id, bool $allow = false, string $reason = ''): JSONResponse {
		$user = $this->userSession->getUser();
		if ($user === null) {
			return new JSONResponse(['error' => 'not_authenticated'], Http::STATUS_UNAUTHORIZED);
		}

		$request = $this->revealRequest(id: $id);
		if ($request === null) {
			return new JSONResponse(['error' => 'request_not_found'], Http::STATUS_NOT_FOUND);
		}

		$report = $this->report(id: (string)($request['reportRef'] ?? ''));
		if ($report === null) {
			return new JSONResponse(['error' => 'report_not_found'], Http::STATUS_NOT_FOUND);
		}

		$decided = $this->reveals->decideRequest(
			decision: new RevealDecision(
				request: $request,
				report: $report,
				custodian: $user,
				caseType: $this->declarationFor(report: $report),
				allow: $allow,
				reason: $reason
			)
		);
		return $this->decisionAnswer(decided: $decided);
	}//end decideReveal()

	/**
	 * The reveal request by its id, or null.
	 *
	 * @param string $id The request.
	 *
	 * @return array<string, mixed>|null
	 */
	private function revealRequest(string $id): ?array {
		return $this->reader->readObject(
			register: self::REGISTER,
			schema: self::REQUEST_SCHEMA,
			scopeField: '',
			subjectRef: '',
			id: $id
		);
	}//end revealRequest()

	/**
	 * The answer to the custodian's decision: the decision, or its refusal.
	 * `not_custodian` covers the administrator who is not in the declared
	 * group, and it is a refusal that shows nothing at all.
	 *
	 * @param array<string, mixed> $decided What the reveal service decided.
	 *
	 * @return JSONResponse
	 */
	private function decisionAnswer(array $decided): JSONResponse {
		if (isset($decided['error']) === false) {
			return new JSONResponse($decided);
		}

		$status = Http::STATUS_CONFLICT;
		if ($decided['error'] === 'not_custodian') {
			$status = Http::STATUS_FORBIDDEN;
		}

		return new JSONResponse(['error' => $decided['error']], $status);
	}//end decisionAnswer()

	/**
	 * The reveal requests on one report, without anything the reporter gave.
	 *
	 * @param string $reportId The report.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function requestsOf(string $reportId): array {
		$rows = $this->reader->readCollection(
			register: self::REGISTER,
			schema: self::REQUEST_SCHEMA,
			scopeField: 'reportRef',
			subjectRef: $reportId,
			limit: self::LIST_LIMIT
		);

		return array_map(fn (array $request): array => $this->requestView(request: $request), array_values(array_filter($rows, 'is_array')));
	}//end requestsOf()

	/**
	 * A reveal request as staff see it: its id and the allowed fields.
	 *
	 * @param array<string, mixed> $request The stored request.
	 *
	 * @return array<string, mixed>
	 */
	private function requestView(array $request): array {
		$self = (array)($request['@self'] ?? []);
		$view = ['id' => (string)($request['uuid'] ?? $request['id'] ?? $self['id'] ?? '')];
		foreach (self::REQUEST_FIELDS as $field) {
			if (array_key_exists($field, $request) === true) {
				$view[$field] = $request[$field];
			}
		}

		return $view;
	}//end requestView()

	/**
	 * One report, for a user who may handle it. A report the user may not
	 * handle answers exactly like one that does not exist, so the staff
	 * routes are no oracle for which reports there are (REQ-IRP-005,
	 * portaliq#799).
	 *
	 * @param string $id The report.
	 * @param IUser $user The signed-in staff user.
	 *
	 * @return array<string, mixed>|null
	 */
	private function handledReport(string $id, IUser $user): ?array {
		$report = $this->report(id: $id);
		if ($report === null) {
			return null;
		}

		if ($this->reveals->mayHandle(user: $user, caseType: $this->declarationFor(report: $report)) === false) {
			return null;
		}

		return $report;
	}//end handledReport()

	/**
	 * One report row, read with no subject scoping (a report has no subject
	 * to scope it to, which is the point of it) but with OpenRegister's own
	 * authorization on, since the caller is a Nextcloud user.
	 *
	 * @param string $id The report.
	 *
	 * @return array<string, mixed>|null
	 */
	private function report(string $id): ?array {
		if ($id === '') {
			return null;
		}

		return $this->reader->readObjectAsUser(register: self::REGISTER, schema: self::SCHEMA, id: $id);
	}//end report()

	/**
	 * The case type whose declaration governs this report.
	 *
	 * @param array<string, mixed> $report The report.
	 *
	 * @return array<string, mixed> The case type, or [] when it cannot be read.
	 *                              An unreadable declaration yields no terms
	 *                              and no custodian, which refuses rather than
	 *                              allows.
	 */
	private function declarationFor(array $report): array {
		$type = $this->caseTypes->readCaseType(
			register: (string)($report['caseTypeRegister'] ?? ''),
			schema: (string)($report['caseTypeSchema'] ?? ''),
			id: (string)($report['caseType'] ?? '')
		);

		return ($type ?? []);
	}//end declarationFor()
}//end class
