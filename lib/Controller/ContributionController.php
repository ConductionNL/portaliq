<?php

/**
 * Portaliq Contribution Controller
 *
 * Protected portal API: returns the aggregated portal contributions the
 * authenticated subject may see (the declarative manifest — collections +
 * actions each contributing app registered), reads collection objects, creates
 * whitelisted objects, and forwards declared endpoint actions server-to-server
 * (contract v2, A6). Guarded by PortalAuthMiddleware via the PortalProtected
 * marker, so it fails closed (401) without a valid session; the subject is read
 * from the validated bearer, never from a client param. Every handler
 * authorises against the subject's OWN aggregated manifest — already
 * trust-filtered by the registry — and re-checks the matched entry's minTrust
 * as defense in depth (ADR-005).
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
 * @spec openspec/changes/archive/2026-12-02-supplier-portal/tasks.md#T04
 * @spec openspec/changes/archive/2026-09-07-contract-v2/tasks.md#T3
 * @spec openspec/changes/archive/2026-09-07-contract-v2/tasks.md#T5
 * @spec openspec/changes/archive/2026-09-07-contract-v2/tasks.md#T8
 * @spec openspec/changes/archive/2026-07-23-portal-inbox-v2/tasks.md#T02
 * @spec openspec/changes/archive/2026-07-23-portal-inbox-v2/tasks.md#T03
 * @spec openspec/changes/archive/2026-07-23-portal-inbox-v2/tasks.md#T04
 * @spec openspec/changes/archive/2026-07-24-portal-session-hardening-v2/tasks.md#T06
 * @spec openspec/changes/archive/2026-07-24-portal-session-hardening-v2/tasks.md#T09
 * @spec openspec/specs/supplier-portal/spec.md#automatic-ontvangstbevestiging-on-a-successful-create-action
 * @spec openspec/specs/supplier-portal/spec.md#manifest-notification-rule-keys-drive-an-out-of-band-email
 * @spec openspec/specs/portal-page-provisioning/spec.md#requirement-anonymous-submission-must-be-available-without-an-identity-provider
 * @spec openspec/specs/portal-page-provisioning/spec.md#requirement-anonymous-submission-must-be-available-without-an-identity-provider
 */

declare(strict_types=1);

namespace OCA\Portaliq\Controller;

use Closure;
use OCA\Portaliq\Contribution\SensitiveActionKeys;
use OCA\Portaliq\Contribution\PortalHiddenFields;
use OCA\Portaliq\Service\AppStoreLines;
use OCA\Portaliq\Contribution\EndpointDraftSchema;
use OCA\Portaliq\Auth\PortalProtected;
use OCA\Portaliq\Contribution\ActionChoice;
use OCA\Portaliq\Contribution\ActionFieldOptions;
use OCA\Portaliq\Contribution\ActionScopeResolver;
use OCA\Portaliq\Contribution\FieldMap;
use OCA\Portaliq\Contribution\SessionPartyField;
use OCA\Portaliq\Contribution\SubjectCollectionRows;
use OCA\Portaliq\Service\FileAttachment;
use OCA\Portaliq\Service\FirstOpenMark;
use OCA\Portaliq\Service\Identity\MandatedFiling;
use OCA\Portaliq\Contribution\RowActionFiles;
use OCA\Portaliq\Http\PdfDownloadResponse;
use OCA\Portaliq\Kernel\AppIdentity;
use OCA\Portaliq\Kernel\Contracts\ActionDraftInterface;
use OCA\Portaliq\Kernel\Contracts\AuditTrailServiceInterface;
use OCA\Portaliq\Kernel\Contracts\CaseTypeNamesInterface;
use OCA\Portaliq\Kernel\Contracts\CaseTypeVisibilityInterface;
use OCA\Portaliq\Kernel\Contracts\ColumnOverridesInterface;
use OCA\Portaliq\Kernel\Contracts\ContactConfirmationMailerInterface;
use OCA\Portaliq\Kernel\Contracts\DestinationDraftInterface;
use OCA\Portaliq\Kernel\Contracts\DestinationIntakeInterface;
use OCA\Portaliq\Kernel\Contracts\FormUploadGrantsInterface;
use OCA\Portaliq\Kernel\Contracts\FileFieldConfigNormaliserInterface;
use OCA\Portaliq\Kernel\Contracts\NotificationDispatchServiceInterface;
use OCA\Portaliq\Kernel\Contracts\PortalActionForwarderInterface;
use OCA\Portaliq\Kernel\Contracts\PortalAuditHookInterface;
use OCA\Portaliq\Kernel\Contracts\PortalBranchScopeInterface;
use OCA\Portaliq\Kernel\Contracts\PortalContributionRegistryInterface;
use OCA\Portaliq\Kernel\Contracts\PortalCrossRefGuardInterface;
use OCA\Portaliq\Kernel\Contracts\PortalFileReaderInterface;
use OCA\Portaliq\Kernel\Contracts\PortalFileWriterInterface;
use OCA\Portaliq\Kernel\Contracts\PortalInboxReaderInterface;
use OCA\Portaliq\Kernel\Contracts\PortalObjectReaderInterface;
use OCA\Portaliq\Kernel\Contracts\PortalObjectWriterInterface;
use OCA\Portaliq\Kernel\Contracts\PortalPdfExportInterface;
use OCA\Portaliq\Kernel\Contracts\AccountExportInterface;
use OCA\Portaliq\Kernel\Contracts\PortalRateLimitInterface;
use OCA\Portaliq\Kernel\Contracts\PortalResolverInterface;
use OCA\Portaliq\Kernel\Contracts\PortalSessionServiceInterface;
use OCA\Portaliq\Kernel\Contracts\PortalTaskGatewayInterface;
use OCA\Portaliq\Kernel\Contracts\PortalUserDisplayNamesInterface;
use OCA\Portaliq\Kernel\Contracts\SubmissionReceiptServiceInterface;
use OCA\Portaliq\Kernel\Support\PortalBranchScope;
use OCA\Portaliq\Service\OnCaseCreate;
use OCA\Portaliq\Service\NamedResident;
use OCA\Portaliq\Service\Cms\PortalPageGrids;
use OCA\Portaliq\Service\PortalCrossRefGuard;
use OCA\Portaliq\Service\PortalUserDisplayNames;
use OCA\Portaliq\Kernel\Support\SessionTrust;
use OCA\Portaliq\Service\Tenancy\SchemaTenancy;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\AnonRateLimit;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\Attribute\PublicPage;
use OCP\AppFramework\Http\DataDownloadResponse;
use OCP\AppFramework\Http\JSONResponse;
use OCP\AppFramework\Http\Response;
use OCP\Http\Client\IResponse;
use OCP\IRequest;
use Psr\Log\LoggerInterface;
use OCA\Portaliq\Kernel\DestinationRefusal;
use OCA\Portaliq\Service\Intake\EndpointFormSubmit;
use OCA\Portaliq\Kernel\InboxDeletion;
use OCA\Portaliq\Kernel\Contracts\CaseRowMarkerInterface;
use OCA\Portaliq\Kernel\Contracts\CreateActionMatcherInterface;
use OCA\Portaliq\Kernel\Contracts\CreateBodyInterface;
use OCA\Portaliq\Kernel\Contracts\InboxMessageFieldsInterface;
use OCA\Portaliq\Kernel\Contracts\PageChoiceInterface;
use OCA\Portaliq\Kernel\Contracts\RequestedPortalInterface;
use OCA\Portaliq\Kernel\Contracts\RequiredFieldsGuardInterface;
use OCA\Portaliq\Kernel\Contracts\RowIdentifierInterface;
use OCA\Portaliq\Kernel\Contracts\ThemeChoiceInterface;
use OCA\Portaliq\Kernel\Contracts\VisibleFromGateInterface;
use OCA\Portaliq\Kernel\Contracts\WriteRefusalInterface;
use OCA\Portaliq\Kernel\Contracts\NotificationRuleNormaliserInterface;
use OCA\Portaliq\Kernel\Contracts\PublicDetailShapeInterface;
use OCA\Portaliq\Kernel\Contracts\PublicIndexKindsInterface;

/**
 * Serves the authenticated subject's aggregated portal contributions.
 *
 * @spec openspec/changes/archive/2026-12-02-supplier-portal/tasks.md#T04
 *
 * @SuppressWarnings(PHPMD.StaticAccess)             -- SessionTrust::trustSatisfies
 * is deliberately THE single trust comparator (contract-v2 design decision);
 * every re-check calls it statically so the ordering can never fork.
 * @SuppressWarnings(PHPMD.ExcessiveClassComplexity) -- the complexity is
 * fail-closed authorisation guards on an auth edge (ADR-005), one per attack
 * surface; collapsing them would trade auditability for a score.
 * @SuppressWarnings(PHPMD.ExcessiveParameterList)   -- one dependency per
 * distinct scoped OpenRegister capability (read/write/file/inbox/audit),
 * ADR-022; folding them into a facade would hide which security boundary each
 * handler actually exercises.
 * @SuppressWarnings(PHPMD.ExcessiveClassLength)     -- one handler per public
 * portal endpoint, each carrying its own IDOR/trust rationale inline (ADR-005);
 * splitting would scatter one security boundary across classes.
 * @SuppressWarnings(PHPMD.TooManyPublicMethods)     -- one method per routed
 * endpoint (appinfo/routes.php); the count tracks the API surface, not
 * incidental complexity.
 * @SuppressWarnings(PHPMD.CouplingBetweenObjects)   -- see ExcessiveParameterList.
 * @SuppressWarnings(PHPMD.TooManyMethods)           -- see TooManyPublicMethods: each
 * routed endpoint keeps its own guard beside it.
 */
class ContributionController extends Controller implements PortalProtected {
	use SessionSubjectAccess;

	/**
	 * HTTP methods an endpoint action may declare (contract v2, A6).
	 */
	private const ALLOWED_METHODS = ['GET', 'POST', 'PUT', 'PATCH', 'DELETE'];

	/**
	 * Constructor.
	 *
	 * @param IRequest $request The request object.
	 * @param PortalContributionRegistryInterface $registry The contribution aggregator.
	 * @param PortalSessionServiceInterface $session Resolves the subject from the bearer.
	 * @param PortalObjectReaderInterface $reader Subject-scoped OR reader.
	 * @param PortalObjectWriterInterface $writer Subject-scoped OR writer.
	 * @param PortalFileWriterInterface $fileWriter Subject-scoped OR file attach.
	 * @param PortalFileReaderInterface $fileReader Subject-scoped OR file list/download.
	 * @param PortalInboxReaderInterface $inboxReader Cross-app inbox aggregation + unread count (portal-inbox-v2).
	 * @param PortalAuditHookInterface $auditHook Fail-safe audit-record call site (download).
	 * @param PortalActionForwarderInterface $forwarder Transport half of the A6 action forward
	 *                                         (signed assertion, instance-local URL,
	 *                                         502-on-transport-failure).
	 * @param AuditTrailServiceInterface $auditor Records create/update/forward mutations
	 *                                   (portal-session-hardening-v2).
	 * @param SubmissionReceiptServiceInterface $receiptService WMEBV ontvangstbevestiging + proof-log
	 *                                                 generator, called after every
	 *                                                 successful create (fail-safe; never
	 *                                                 affects the response).
	 * @param NotificationDispatchServiceInterface $notificationDispatch Fires the `status.changed` trigger
	 *                                                          (portal-notifications-dispatch) on a
	 *                                                          successful transition; fail-safe,
	 *                                                          never affects the response.
	 * @param LoggerInterface $logger Records the CAUSE of a translated storage
	 *                                failure. The cause is logged and never
	 *                                returned — see writeScoped().
	 * @param CaseRowMarkerInterface $caseRowMarker The CaseRowMarker helper.
	 * @param CreateActionMatcherInterface $createActionMatcher The CreateActionMatcher helper.
	 * @param CreateBodyInterface $createBody The CreateBody helper.
	 * @param InboxMessageFieldsInterface $inboxMessageFields The InboxMessageFields helper.
	 * @param PageChoiceInterface $pageChoice The PageChoice helper.
	 * @param RequestedPortalInterface $requestedPortal The RequestedPortal helper.
	 * @param RequiredFieldsGuardInterface $requiredFieldsGuard The RequiredFieldsGuard helper.
	 * @param RowIdentifierInterface $rowIdentifier The RowIdentifier helper.
	 * @param ThemeChoiceInterface $themeChoice The ThemeChoice helper.
	 * @param VisibleFromGateInterface $visibleFromGate The VisibleFromGate helper.
	 * @param WriteRefusalInterface $writeRefusal The WriteRefusal helper.
	 * @param PortalTaskGatewayInterface|null $taskGateway Answers whether the portal task
	 *                                            seam is reachable, so index() can
	 *                                            announce the "Mijn taken" surface
	 *                                            (portal-task-delivery). Optional so
	 *                                            existing construction sites and
	 *                                            tests keep working; absent reads
	 *                                            as "no tasks surface".
	 * @param PortalCrossRefGuardInterface|null $crossRefs Checks that a declared cross
	 *                                            reference resolves inside the
	 *                                            subject's own scope
	 *                                            (portal-create-cross-refs).
	 *                                            Optional at the construction
	 *                                            site only: absent is built in
	 *                                            crossRefGuard(), never skipped,
	 *                                            because it is a guard.
	 * @param CaseTypeVisibilityInterface|null $caseTypes The case types the serving
	 *                                           portal hides from a `cases`
	 *                                           collection
	 *                                           (operate-show-per-case-type).
	 *                                           Absent hides nothing.
	 * @param PortalBranchScopeInterface $branches The branch filter of signin-eherkenning-branch.
	 * @param PortalUserDisplayNamesInterface $userNames Reads a `render: "user"` column as the user's name.
	 * @param CaseTypeNamesInterface|null $typeNames Names each case's type on a `cases` collection
	 *                                      (site-mijn-omgeving-components REQ-SMO-030).
	 * @param PortalResolverInterface|null $portals Finds the serving portal, for its navigation choice.
	 *                                     Absent leaves the navigation as the aggregate has it.
	 * @param ContactConfirmationMailerInterface|null $confirmation Mails the resident that a question arrived, after
	 *                                                     a create whose action asks for it; fail-safe.
	 * @param PortalPdfExportInterface|null $pdf Renders a list or a record the resident can see as a PDF through
	 *                                  OpenRegister (cases-export-own-data-pdf). Absent offers no export.
	 * @param PortalRateLimitInterface|null $rateLimit Limits a portal session per subject and a call
	 *                                        without one per IP (portal-subject-rate-limit).
	 * @param ActionDraftInterface|null $drafts Finds the subject's live draft of a create action, which a
	 *                                 create then sends instead of writing a new object (decision 180).
	 *                                 Absent writes a new object as before.
	 * @param DestinationDraftInterface|null $destinations Sends that draft through OpenRegister's submit service.
	 * @param DestinationIntakeInterface|null $intake Submits a landing-page form straight into its destination
	 *                                       (decision 179). Absent answers 503 for such a form.
	 * @param OnCaseCreate|null $onCase The case a create filed from a case page is about (REQ-COC-004).
	 * @param FormUploadGrantsInterface|null $uploadGrants Mints the one-time upload token of a landing-page
	 *                                                   form with file fields. Absent, such a form sends no files.
	 * @param MandatedFiling|null $mandatedFiling The party a create sent under a mandate files for
	 *                                           (a-new-case-filed-under-a-mandate). Absent, a create that
	 *                                           names a mandate is refused.
	 * @param AccountExportInterface|null $accountExport Packs everything the resident's screens read as one zip
	 *                                                   behind a mailed one-time link. Absent answers 404.
	 * @param PortalPageGrids|null        $pageGrids     The published grids of the serving portal's Mijn pages, read server-side.
	 * @param AppStoreLines|null          $appStoreLines Marks installed apps against the app store (client-environment-status).
	 */
	public function __construct(
		IRequest $request,
		private readonly PortalContributionRegistryInterface $registry,
		private readonly PortalSessionServiceInterface $session,
		private readonly PortalObjectReaderInterface $reader,
		private readonly PortalObjectWriterInterface $writer,
		private readonly PortalFileWriterInterface $fileWriter,
		private readonly PortalFileReaderInterface $fileReader,
		private readonly PortalInboxReaderInterface $inboxReader,
		private readonly PortalAuditHookInterface $auditHook,
		private readonly PortalActionForwarderInterface $forwarder,
		private readonly AuditTrailServiceInterface $auditor,
		private readonly SubmissionReceiptServiceInterface $receiptService,
		private readonly NotificationDispatchServiceInterface $notificationDispatch,
		private readonly LoggerInterface $logger,
		private readonly CaseRowMarkerInterface $caseRowMarker,
		private readonly CreateActionMatcherInterface $createActionMatcher,
		private readonly CreateBodyInterface $createBody,
		private readonly InboxMessageFieldsInterface $inboxMessageFields,
		private readonly PageChoiceInterface $pageChoice,
		private readonly RequestedPortalInterface $requestedPortal,
		private readonly RequiredFieldsGuardInterface $requiredFieldsGuard,
		private readonly RowIdentifierInterface $rowIdentifier,
		private readonly ThemeChoiceInterface $themeChoice,
		private readonly VisibleFromGateInterface $visibleFromGate,
		private readonly WriteRefusalInterface $writeRefusal,
		private readonly ?PortalTaskGatewayInterface $taskGateway = null,
		private readonly ?PortalCrossRefGuardInterface $crossRefs = null,
		private readonly ?CaseTypeVisibilityInterface $caseTypes = null,
		private readonly PortalBranchScopeInterface $branches = new PortalBranchScope(),
		private readonly PortalUserDisplayNamesInterface $userNames = new PortalUserDisplayNames(),
		private readonly ?CaseTypeNamesInterface $typeNames = null,
		private readonly ?PortalResolverInterface $portals = null,
		private readonly ?ContactConfirmationMailerInterface $confirmation = null,
		private readonly ?PortalPdfExportInterface $pdf = null,
		private readonly ?PortalRateLimitInterface $rateLimit = null,
		private readonly ?ActionDraftInterface $drafts = null,
		private readonly ?DestinationDraftInterface $destinations = null,
		private readonly ?DestinationIntakeInterface $intake = null,
		private readonly ?OnCaseCreate $onCase = null,
		private readonly ?FormUploadGrantsInterface $uploadGrants = null,
		private readonly ?MandatedFiling $mandatedFiling = null,
		private readonly ?AccountExportInterface $accountExport = null,
		private readonly ?PortalPageGrids $pageGrids = null,
		private readonly ?AppStoreLines $appStoreLines = null,
	) {
		parent::__construct(appName: AppIdentity::APP_ID, request: $request);
	}//end __construct()

	/**
	 * The cross-reference guard, built here when it was not injected.
	 *
	 * It is never skipped when absent, unlike the other optional collaborators
	 * on this controller. This one IS a guard: an instance that did not inject
	 * it would otherwise write unchecked references, which is the defect the
	 * guard exists to close. Its two dependencies are already held here.
	 *
	 * @return PortalCrossRefGuardInterface The guard.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md
	 */
	private function crossRefGuard(): PortalCrossRefGuardInterface {
		return ($this->crossRefs ?? new PortalCrossRefGuard(reader: $this->reader, logger: $this->logger));
	}//end crossRefGuard()

	/**
	 * Perform an ownership-scoped write and translate every way it can fail.
	 *
	 * The callers are `#[PublicPage]`. An untranslated throw from the storage
	 * layer becomes a framework 500 carrying a stack trace, and that response
	 * reaches an ANONYMOUS caller — so the throw is caught here rather than
	 * left to the dispatcher.
	 *
	 * \Throwable is deliberate, not lazy. It is a superset of the storage
	 * exceptions; a catch naming only the known ones would leave every
	 * unlisted failure to become that same 500. The CAUSE is logged and never
	 * returned: a storage message can name a register, a schema or an id
	 * belonging to another tenant, which is precisely what the 404 below
	 * exists to withhold.
	 *
	 * Returning `array|JSONResponse` keeps both failure paths — the refusal
	 * and the fault — on one branch at each call site. That matters beyond
	 * tidiness: inlining the try/catch pushed `update()` past three phpmd
	 * thresholds at once (cyclomatic 10, NPath 288, length 100), and a guard
	 * that cannot be added without tripping the complexity budget is a guard
	 * that gets left out.
	 *
	 * @param array{register: string, schema: string, scopeField: string, subjectRef: string, organisation: string} $scope The register and schema to write to, the field carrying the ownership scope, its resolved value and the subject's organisation.
	 * @param string $id The object id (never trusted; ownership re-checked in the writer).
	 * @param array<string, mixed>|\Closure $data The literal fields to write, or a closure that returns them from the verified row.
	 * @param string $context Short label naming the caller, for the log line only.
	 *
	 * @return array<string, mixed>|JSONResponse The updated object, or the response to return.
	 * @spec openspec/specs/site-forms/spec.md#requirement-a-refused-answer-must-say-in-plain-words-which-field-to-change
	 */
	private function writeScoped(array $scope, string $id, array|\Closure $data, string $context): array|JSONResponse {
		$updated = $this->attemptUpdate(scope: $scope, id: $id, data: $data, context: $context);

		// Null = ownership re-verification failed OR the row does not exist —
		// a single 404, indistinguishable, and nothing was written. Only a
		// value the store refused on the owned row names its field
		// (site-action-forms).
		if ($updated === null) {
			return $this->refusedWrite(data: $data);
		}

		return $updated;
	}//end writeScoped()

	/**
	 * Write through the scoped writer, answering a 500 when it throws.
	 *
	 * @param array{register: string, schema: string, scopeField: string, subjectRef: string, organisation: string} $scope Where to write and the ownership scope.
	 * @param string $id The object id (never trusted; ownership re-checked in the writer).
	 * @param array<string, mixed>|\Closure $data The literal fields to write, or a closure that returns them from the verified row.
	 * @param string $context Short label naming the caller, for the log line only.
	 *
	 * @return array<string, mixed>|JSONResponse|null The updated object, the 500, or null when nothing was written.
	 */
	private function attemptUpdate(array $scope, string $id, array|\Closure $data, string $context): array|JSONResponse|null {
		try {
			return $this->writer->updateObject(...$scope, id: $id, data: $data);
		} catch (\Throwable $e) {
			$this->logger->error($context . ' failed: ' . $e->getMessage(), ['exception' => $e]);
			return new JSONResponse(['error' => 'server_error'], Http::STATUS_INTERNAL_SERVER_ERROR);
		}
	}//end attemptUpdate()

	/**
	 * The answer for a write the store did not take: the field it refused, else a 404.
	 *
	 * @param array<string, mixed>|\Closure $data The literal fields that were to be written, or a closure.
	 *
	 * @return JSONResponse The refusal naming the field, or 404.
	 */
	private function refusedWrite(array|\Closure $data): JSONResponse {
		// A closure names no fields up front, so nothing can be reported invalid.
		$named = [];
		if (is_array($data) === true) {
			$named = $data;
		}

		return $this->writeRefusal->response(failure: $this->writer->lastFailure(), data: $named)
			?? new JSONResponse(['error' => 'not_found'], Http::STATUS_NOT_FOUND);
	}//end refusedWrite()

	/**
	 * List the contributions the authenticated subject may see — or, when no
	 * bearer resolves, the anonymous-reachable surface (portal-page-provisioning).
	 *
	 * The route is marked #[PublicPage] because portal subjects are not
	 * Nextcloud users; PortalAuthMiddleware enforces the bearer session and
	 * fails closed before this method runs UNLESS at least one anonymous
	 * entry exists anywhere in the fleet, in which case a no-bearer request
	 * reaches here with `subject() === null` and gets the anonymous
	 * aggregate instead of a page-shaped 401 — the anonymous visitor's SPA
	 * needs the page layout (labels, richText, field configs) before it can
	 * submit anything.
	 *
	 * @return JSONResponse The aggregated contribution manifest (subject or
	 *                      anonymous), carrying the subject's own unread
	 *                      inbox count when authenticated (portal-inbox-v2 T04;
	 *                      always `0` on the anonymous path — there is no
	 *                      inbox without a subject).
	 *
	 * @spec openspec/changes/archive/2026-12-02-supplier-portal/tasks.md#T04
	 * @spec openspec/changes/archive/2026-07-23-portal-inbox-v2/tasks.md#T04
	 * @spec openspec/specs/portal-page-provisioning/spec.md#requirement-anonymous-submission-must-be-available-without-an-identity-provider
	 * @spec openspec/specs/portal-task-delivery/spec.md#requirement-mijn-taken-lists-details-and-completes-the-partys-open-tasks
	 * @spec openspec/specs/portal-my-cases/spec.md#requirement-your-cases-from-every-app-in-one-list-req-cmc-001
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 60, period: 60)]
	public function index(): JSONResponse {
		$subject = $this->subject();
		if ($subject === null) {
			// Reached only when PortalAuthMiddleware already confirmed at
			// least one anonymous entry exists (fail-closed gate); a direct
			// re-check would just repeat the same aggregation, so the
			// anonymous aggregate is served straight away.
			$aggregate = $this->registry->aggregateAnonymous();
			$aggregate['unreadCount'] = 0;
			return new JSONResponse($aggregate);
		}

		$aggregate = $this->registry->aggregateFor($subject);
		// Action fields that take their options from a collection the subject reads
		// (action-field-options-from-collection).
		$aggregate = $this->withFieldOptions(aggregate: $this->withPortalNavigation(aggregate: $aggregate), subject: $subject);
		$aggregate = $this->withPageGrids(aggregate: $aggregate);
		$aggregate = $this->hiddenFields()->aggregate(aggregate: $aggregate);
		$aggregate = $this->withExportAvailability(aggregate: $aggregate);
		$aggregate['unreadCount'] = $this->inboxReader->unreadCount(subject: $subject, aggregate: $aggregate);
		// Announce the "Mijn taken" surface (portal-task-delivery) for
		// AUTHENTICATED subjects only — the anonymous aggregate above never
		// carries it. Enabled only when the seam is actually reachable
		// (openregister installed + signing secret configured), so the SPA
		// never shows a task entry that can only answer unavailable.
		$aggregate['tasks'] = ['enabled' => ($this->taskGateway?->isAvailable() === true)];
		// Announce "My cases" (cases-my-cases-page REQ-CMC-001) and whether
		// any case collection can tell a closed case from an open one.
		$aggregate['cases'] = $this->caseRowMarker->announce(aggregate: $aggregate);
		$aggregate = $this->withThemes(aggregate: $aggregate);
		// The pages of the resident's own area the serving portal switched on
		// (own-contacts-and-invitations, shared-plans-with-a-caseworker).
		$aggregate['areaPages'] = $this->areaPages();

		return new JSONResponse($aggregate);
	}//end index()

	/**
	 * The 422 for a submitted value outside the options an `optionsFrom`
	 * field offers, or null when every such value is offered or empty.
	 *
	 * @param array<string, mixed> $subject The resolved subject.
	 * @param array<string, mixed> $action  The authorised action.
	 *
	 * @return JSONResponse|null
	 *
	 * @spec openspec/changes/action-field-options-from-collection/specs/portal-contribution-contract/spec.md#requirement-an-action-field-may-take-its-options-from-a-collection-the-subject-reads
	 */
	private function optionRefusal(array $subject, array $action): ?JSONResponse {
		$options = new ActionFieldOptions(rowsOf: $this->optionRows(subject: $subject, aggregate: $this->registry->aggregateFor($subject)));
		$field   = $options->refusedField(action: $action, body: (array)$this->request->getParams());
		if ($field === null) {
			return null;
		}

		return new JSONResponse(['error' => 'option_not_offered', 'field' => $field], Http::STATUS_UNPROCESSABLE_ENTITY);
	}//end optionRefusal()

	/**
	 * The reader of the subject's own rows of `(app, collection)` for action
	 * field options: the collection must be in the subject's aggregate and its
	 * trust met, else null (the field stays free text). A failed read is null too.
	 *
	 * @param array<string, mixed> $subject   The resolved subject.
	 * @param array<string, mixed> $aggregate The subject's aggregate.
	 *
	 * @return Closure(string, string): (array<int|string, mixed>|null)
	 *
	 * @spec openspec/changes/action-field-options-from-collection/specs/portal-contribution-contract/spec.md#requirement-an-action-field-may-take-its-options-from-a-collection-the-subject-reads
	 */
	private function optionRows(array $subject, array $aggregate): Closure {
		return function (string $app, string $collectionId) use ($subject, $aggregate): ?array {
			$contribution = $this->optionContribution(aggregate: $aggregate, app: $app);
			$collection   = $this->optionCollection(contribution: $contribution, collectionId: $collectionId);
			if ($collection === null
				|| (new SessionTrust())->trustSatisfies(($subject['trust'] ?? ''), ($collection['minTrust'] ?? null)) === false
			) {
				return null;
			}

			return $this->readOptionRows(subject: $subject, match: ['collection' => $collection, 'app' => $app]);
		};
	}//end optionRows()

	/**
	 * The subject's rows of one offered collection, or null when the read fails.
	 *
	 * @param array<string, mixed> $subject The resolved subject.
	 * @param array<string, mixed> $match   The collection and its app.
	 *
	 * @return array<int|string, mixed>|null The rows.
	 *
	 * @spec openspec/changes/action-field-options-from-collection/specs/portal-contribution-contract/spec.md#requirement-an-action-field-may-take-its-options-from-a-collection-the-subject-reads
	 */
	private function readOptionRows(array $subject, array $match): ?array {
		try {
			return $this->screenRows(
				subject: $subject,
				match: $match,
				register: (string)($match['collection']['register'] ?? ''),
				schema: (string)($match['collection']['schema'] ?? '')
			);
		} catch (\Throwable $e) {
			$this->logger->warning('[ContributionController] action field options unread: '.$e->getMessage());
			return null;
		}
	}//end readOptionRows()

	/**
	 * The contribution of `app` in the subject's aggregate, or an empty array.
	 *
	 * @param array<string, mixed> $aggregate The subject's aggregate.
	 * @param string               $app       The contributing app.
	 *
	 * @return array<string, mixed> The contribution.
	 *
	 * @spec openspec/changes/action-field-options-from-collection/specs/portal-contribution-contract/spec.md#requirement-an-action-field-may-take-its-options-from-a-collection-the-subject-reads
	 */
	private function optionContribution(array $aggregate, string $app): array {
		foreach ((array)($aggregate['contributions'] ?? []) as $contribution) {
			if (is_array($contribution) === true && (string)($contribution['app'] ?? '') === $app) {
				return $contribution;
			}
		}

		return [];
	}//end optionContribution()

	/**
	 * The collection `collectionId` as a contribution offers it, or null.
	 *
	 * @param array<string, mixed> $contribution The contribution.
	 * @param string               $collectionId The collection id.
	 *
	 * @return array<string, mixed>|null The collection.
	 *
	 * @spec openspec/changes/action-field-options-from-collection/specs/portal-contribution-contract/spec.md#requirement-an-action-field-may-take-its-options-from-a-collection-the-subject-reads
	 */
	private function optionCollection(array $contribution, string $collectionId): ?array {
		foreach ((array)($contribution['collections'] ?? []) as $collection) {
			if (is_array($collection) === true && (string)($collection['id'] ?? '') === $collectionId) {
				return $collection;
			}
		}

		return null;
	}//end optionCollection()

	/**
	 * The aggregate with the options of every `optionsFrom` action field filled in.
	 *
	 * @param array<string, mixed> $aggregate The subject's aggregate.
	 * @param array<string, mixed> $subject   The resolved subject.
	 *
	 * @return array<string, mixed> The aggregate.
	 *
	 * @spec openspec/changes/action-field-options-from-collection/specs/portal-contribution-contract/spec.md#requirement-an-action-field-may-take-its-options-from-a-collection-the-subject-reads
	 */
	private function withFieldOptions(array $aggregate, array $subject): array {
		return (new ActionFieldOptions(rowsOf: $this->optionRows(subject: $subject, aggregate: $aggregate)))->fill(aggregate: $aggregate);
	}//end withFieldOptions()

	/**
	 * Each converted contribution page with the published grid of the serving
	 * portal, read server-side and arranged against what this resident gets
	 * (mijn-pages-on-grid REQ-MPG-003, REQ-MPG-004). Without the reader the
	 * pages render through blockLayout as before.
	 *
	 * @param array<string, mixed> $aggregate The aggregate after the portal's navigation.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/changes/archive/2026-12-10-mijn-pages-on-grid/tasks.md#task-2
	 */
	private function withPageGrids(array $aggregate): array {
		if ($this->pageGrids === null) {
			return $aggregate;
		}

		// A request that names no portal reads as '' (no grids), not null: the
		// aggregate of a resident outside any portal still answers 200.
		return $this->pageGrids->withGrids(aggregate: $aggregate, portal: ($this->requestedPortal->slug(request: $this->request) ?? ''));
	}//end withPageGrids()

	/**
	 * The portal's life domains with something for this resident
	 * (life-domain-theme-pages): tags the portal does not declare are dropped.
	 *
	 * @param array<string, mixed> $aggregate The subject's aggregate.
	 *
	 * @return array<string, mixed> The aggregate with `themes`.
	 *
	 * @spec openspec/changes/archive/2026-12-03-life-domain-theme-pages/tasks.md#t02
	 */
	private function withThemes(array $aggregate): array {
		$declared = [];
		if ($this->portals !== null) {
			$slug = $this->requestedPortal->slug(request: $this->request);

			$declared = ($this->portals->resolve(request: $this->request, portalSlug: $slug)['themes'] ?? []);
		}

		return $this->themeChoice->arrange(aggregate: $aggregate, themes: $declared);
	}//end withThemes()

	/**
	 * The own-area pages the serving portal switched on, each with the label
	 * and icon of its menu item.
	 *
	 * @return array<int, array{special: string, label: string, icon: string}> The pages, in menu order.
	 *
	 * @spec openspec/changes/archive/2026-11-25-own-contacts-and-invitations/tasks.md#t06
	 * @spec openspec/changes/archive/2026-11-30-shared-plans-with-a-caseworker/tasks.md#t08
	 * @spec openspec/changes/archive/2026-11-25-personal-action-list/tasks.md#t05
	 */
	private function areaPages(): array {
		if ($this->portals === null) {
			return [];
		}

		$slug = $this->requestedPortal->slug(request: $this->request);

		$portal = $this->portals->resolve(request: $this->request, portalSlug: $slug);
		$pages  = [];
		if (($portal['contactsEnabled'] ?? false) === true) {
			$pages[] = ['special' => 'contacts', 'label' => 'My contacts', 'icon' => 'AccountMultiple'];
		}

		if (($portal['plansEnabled'] ?? false) === true) {
			// The menu item reads "Mijn plannen" under the group "Samenwerken" (board Plannen); the page keeps its title,
			// and the breadcrumb names it by that title ("Home › Mijn Zuiddrecht › Samenwerken", boards Plannen and Plan).
			$pages[] = ['special' => 'samenwerken', 'label' => 'My plans', 'crumb' => 'Collaborate', 'icon' => 'ClipboardCheckOutline'];
		}

		if (($portal['actionsEnabled'] ?? false) === true) {
			$pages[] = ['special' => 'acties', 'label' => 'My actions', 'icon' => 'CheckboxMarkedOutline'];
		}

		return $pages;
	}//end areaPages()

	/**
	 * Apply the serving portal's navigation choice for the subject's audience:
	 * hidden pages dropped, listed pages ordered, and the actions the portal
	 * leaves out removed. This is presentation only, so
	 * it sits here, where the request and so the portal are known, and not in
	 * the aggregate the collection routes authorise against.
	 *
	 * @param array<string, mixed> $aggregate The subject's aggregate.
	 *
	 * @return array<string, mixed> The aggregate as this portal shows it.
	 *
	 * @spec openspec/changes/operate-pages-per-portal-and-client/specs/portal-page-choice/spec.md#requirement-a-portal-shows-the-pages-its-administrator-chose-in-the-chosen-order-req-pgc-001
	 * @spec openspec/specs/portal-page-choice/spec.md#requirement-a-portal-leaves-out-actions-it-does-not-offer-req-pgc-004
	 */
	private function withPortalNavigation(array $aggregate): array {
		if ($this->portals === null) {
			return $aggregate;
		}

		$slug = $this->requestedPortal->slug(request: $this->request);

		$portal = $this->portals->resolve(request: $this->request, portalSlug: $slug);
		// The actions this portal leaves out (a-portal-leaves-out-actions).
		$aggregate = (new ActionChoice())->arrange(aggregate: $aggregate, hidden: ($portal['hiddenActions'] ?? null));
		$navigation = $portal['navigation'][(string)($aggregate['audience'] ?? '')] ?? null;
		if (is_array($navigation) === false) {
			return $aggregate;
		}

		return $this->pageChoice->arrange(aggregate: $aggregate, navigation: $navigation);
	}//end withPortalNavigation()

	/**
	 * The subject's unified inbox: every `kind: inbox` collection across ALL
	 * their contributions, merged, sorted by `receivedAt` descending, and
	 * tagged with its source app/label (portal-inbox-v2 T02). Each row passes
	 * through the IDENTICAL per-row subject + tenant + trust boundary as a
	 * normal collection read — PortalInboxReader adds no authorisation of its
	 * own, it only fans the subject's own (already trust-filtered) aggregate
	 * out across every inbox collection. Fails closed to an empty inbox on
	 * any per-collection OR error.
	 *
	 * @return JSONResponse The merged inbox rows, or 401.
	 *
	 * @spec openspec/changes/archive/2026-07-23-portal-inbox-v2/tasks.md#T02
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 60, period: 60)]
	public function inbox(): JSONResponse {
		$subject = $this->subject();
		if ($subject === null) {
			return new JSONResponse(['authenticated' => false], Http::STATUS_UNAUTHORIZED);
		}

		$aggregate = $this->registry->aggregateFor($subject);
		$messages = $this->inboxReader->aggregateInbox(subject: $subject, aggregate: $aggregate);

		return new JSONResponse(['messages' => $messages]);
	}//end inbox()

	/**
	 * Read ONE of the resident's inbox messages, for its own page
	 * (a-resident-opens-one-message REQ-ROM-002).
	 *
	 * In order, before any read: a portal session (401), a `kind: inbox`
	 * collection with this register and schema in the subject's own
	 * contributions (404), that collection's minTrust re-checked against the
	 * session (403), and the scope value resolved from its scopeClaim the way
	 * mark-read does (404). Only then is the object read, through the same
	 * scoped single-object read as object(), with the scope and the
	 * organisation as filters. A message of another resident or organisation
	 * is never returned, so it answers the same 404 as an id that does not
	 * exist. The row is projected exactly as its inbox row. Nothing is written:
	 * opening an unread message marks it read through markRead().
	 *
	 * @param string $register The register of the inbox collection.
	 * @param string $schema   The schema of the inbox collection.
	 * @param string $id       The message id (never trusted; ownership re-checked server-side).
	 *
	 * @return JSONResponse The message, or 401 / 403 / 404.
	 *
	 * @spec openspec/changes/archive/2026-12-02-a-resident-opens-one-message/tasks.md#T02
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 60, period: 60)]
	public function message(string $register, string $schema, string $id): JSONResponse {
		$subject = $this->subject();
		if ($subject === null) {
			return new JSONResponse(['authenticated' => false], Http::STATUS_UNAUTHORIZED);
		}

		$notFound     = new JSONResponse(['error' => 'not_found'], Http::STATUS_NOT_FOUND);
		$collectionId = (string)$this->request->getParam('collection', '');
		$match        = $this->authorisedInboxCollection(subject: $subject, register: $register, schema: $schema, collectionId: $collectionId);
		if ($match === null) {
			return $notFound;
		}

		$collection = $match['collection'];
		if (self::sessionMeetsCollectionTrust(subject: $subject, collection: $collection) === false) {
			return new JSONResponse(['error' => 'forbidden'], Http::STATUS_FORBIDDEN);
		}

		$ref     = ['register' => $register, 'schema' => $schema, 'id' => $id];
		$message = $this->inboxMessage(ref: $ref, inbox: ['subject' => $subject, 'match' => $match]);
		if ($message === null) {
			return $notFound;
		}

		return new JSONResponse(['message' => $message]);
	}//end message()

	/**
	 * One inbox message, as its inbox row is projected, or null when the row is not the subject's.
	 *
	 * @param array{register: string, schema: string, id: string} $ref The register and schema of the inbox collection, and the message id.
	 * @param array{subject: array<string, mixed>, match: array<string, mixed>} $inbox The portal subject, and the authorised inbox
	 *        collection with its app.
	 *
	 * @return array<string, mixed>|null The message, or null when it is not the subject's.
	 */
	private function inboxMessage(array $ref, array $inbox): ?array {
		$row = $this->inboxRow(ref: $ref, inbox: $inbox);
		if ($row === null) {
			return null;
		}

		return $this->inboxReader->oneMessage(
			subject: $inbox['subject'],
			row: $row,
			collection: $inbox['match']['collection'],
			contribution: $this->contributionOf(subject: $inbox['subject'], app: $inbox['match']['app'])
		);
	}//end inboxMessage()

	/**
	 * One inbox row, read through the same scoped single-object read as
	 * object(), narrowed by the collection's own filter as the inbox list is.
	 * Null when the subject cannot be scoped to the collection, or the row is not theirs.
	 *
	 * @param array{register: string, schema: string, id: string} $ref The register and schema of the inbox collection, and the message id.
	 * @param array{subject: array<string, mixed>, match: array<string, mixed>} $inbox The portal subject, and the authorised inbox
	 *        collection with its app.
	 *
	 * @return array<string, mixed>|null The row, or null when it is not the subject's.
	 */
	private function inboxRow(array $ref, array $inbox): ?array {
		['subject' => $subject, 'match' => $match] = $inbox;
		if ($this->messageScopeResolves(subject: $subject, collection: $match['collection'], app: $match['app'], schema: $ref['schema']) === false) {
			return null;
		}

		return $this->reader->readObject(
			...$this->inboxScope(subject: $subject, collection: $match['collection']),
			register: $ref['register'],
			schema: $ref['schema'],
			id: $ref['id'],
			contributingApp: $match['app']
		);
	}//end inboxRow()

	/**
	 * The scope arguments of an inbox collection's read: its scope field and claim, the subject's reference,
	 * organisation and audience, and the collection's own via, fields and filter.
	 *
	 * @param array<string, mixed> $subject    The portal subject.
	 * @param array<string, mixed> $collection The inbox collection.
	 *
	 * @return array{
	 *     scopeField: string,
	 *     subjectRef: string,
	 *     organisation: string,
	 *     scopeClaim: string,
	 *     via: mixed,
	 *     audience: string,
	 *     fields: mixed,
	 *     filter: array<mixed>
	 * } The named arguments for readObject().
	 */
	private function inboxScope(array $subject, array $collection): array {
		return [
			'scopeField' => (string)($collection['scopeField'] ?? 'subjectRef'),
			'subjectRef' => (string)($subject['subjectRef'] ?? ''),
			'organisation' => (string)($subject['organisation'] ?? ''),
			'scopeClaim' => (string)($collection['scopeClaim'] ?? ''),
			'via' => ($collection['via'] ?? null),
			'audience' => (string)($subject['audience'] ?? ''),
			'fields' => ($collection['fields'] ?? null),
			'filter' => (array)($collection['filter'] ?? []),
		];
	}//end inboxScope()

	/**
	 * Whether the session's trust meets the collection's minTrust.
	 *
	 * @param array<string, mixed> $subject    The portal subject.
	 * @param array<string, mixed> $collection The inbox collection.
	 *
	 * @return bool
	 *
	 * @spec openspec/changes/archive/2026-12-02-a-resident-opens-one-message/tasks.md#T02
	 */
	private static function sessionMeetsCollectionTrust(array $subject, array $collection): bool {
		return (new SessionTrust())->trustSatisfies(($subject['trust'] ?? ''), ($collection['minTrust'] ?? null));
	}//end sessionMeetsCollectionTrust()

	/**
	 * Whether a single inbox message read can be scoped to the subject: the
	 * collection declares a scope, the scope value resolves from its
	 * scopeClaim, and the subject has a tenant for the schema. An inbox
	 * collection that declares no scopeField, scopeClaim or via is refused,
	 * as the inbox list refuses it: a message is subject data.
	 *
	 * @param array<string, mixed> $subject    The portal subject.
	 * @param array<string, mixed> $collection The inbox collection.
	 * @param string               $app        The contributing app.
	 * @param string               $schema     The schema of the inbox collection.
	 *
	 * @return bool
	 *
	 * @spec openspec/changes/archive/2026-12-02-a-resident-opens-one-message/tasks.md#T02
	 */
	private function messageScopeResolves(array $subject, array $collection, string $app, string $schema): bool {
		if (self::inboxDeclaresNoScope(collection: $collection) === true) {
			return false;
		}

		$scopeValue = $this->reader->resolveScopeValue(
			scopeClaim: (string)($collection['scopeClaim'] ?? ''),
			contributingApp: $app,
			subject: $subject
		);
		if ($scopeValue === null || $scopeValue === '') {
			return false;
		}

		return $this->withoutTenant(subject: $subject, schema: $schema) === false;
	}//end messageScopeResolves()

	/**
	 * Whether an inbox collection declares no way to scope a read to the
	 * subject: no scopeField, no scopeClaim and no via. The inbox list
	 * (PortalInboxReader::readInboxCollection) refuses such a collection; the
	 * single message read refuses it the same way.
	 *
	 * @param array<string, mixed> $collection The inbox collection.
	 *
	 * @return bool True when the collection carries no subject scope.
	 *
	 * @spec openspec/changes/archive/2026-12-02-a-resident-opens-one-message/tasks.md#T02
	 */
	private static function inboxDeclaresNoScope(array $collection): bool {
		return (string)($collection['scopeField'] ?? 'subjectRef') === ''
			&& (string)($collection['scopeClaim'] ?? '') === ''
			&& ($collection['via'] ?? null) === null;
	}//end inboxDeclaresNoScope()

	/**
	 * The subject's own contribution of one app, for the message's provenance
	 * and reply declaration. Portaliq's own notices have no contribution and
	 * get a bare one with an empty label, as in the inbox list.
	 *
	 * @param array<string, mixed> $subject The resolved subject.
	 * @param string               $app     The contributing app.
	 *
	 * @return array<string, mixed> The contribution.
	 *
	 * @spec openspec/changes/archive/2026-12-02-a-resident-opens-one-message/tasks.md#T02
	 */
	private function contributionOf(array $subject, string $app): array {
		foreach (($this->registry->aggregateFor($subject)['contributions'] ?? []) as $contribution) {
			if (is_array($contribution) === true && ($contribution['app'] ?? null) === $app) {
				return $contribution;
			}
		}

		return ['app' => $app, 'label' => ''];
	}//end contributionOf()

	/**
	 * Mark ONE inbox message read (portal-inbox-v2 T03) — tamper-proof: the
	 * (register, schema) must resolve to a `kind: inbox` collection in the
	 * subject's own contributions (the same IDOR guard as collection()/
	 * object()), the matched collection's minTrust is re-checked (403 before
	 * any write), and the write goes through PortalObjectWriter::updateObject()
	 * with a LITERAL `['read' => true]` payload — never the request body — so
	 * no other field can ever be written through this endpoint regardless of
	 * what a client sends. A collection that names its own read date in
	 * `messageFields.readAt` gets the current time in that one field instead. updateObject() re-verifies ownership (scopeField +
	 * tenant) against OpenRegister BEFORE writing, so a foreign-owned or
	 * non-existent id yields the SAME 404 as every other scoped write — no
	 * existence oracle.
	 *
	 * @param string $register The register of the inbox collection.
	 * @param string $schema The schema of the inbox collection.
	 * @param string $id The message id (never trusted; ownership re-checked server-side).
	 *
	 * @return JSONResponse The updated message, or 401 / 403 / 404.
	 *
	 * @spec openspec/changes/archive/2026-07-23-portal-inbox-v2/tasks.md#T03
	 * @spec openspec/specs/supplier-portal/spec.md#requirement-mark-read-writes-the-collections-own-read-field-req-imf-002
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 60, period: 60)]
	public function markRead(string $register, string $schema, string $id): JSONResponse {
		$subject = $this->subject();
		if ($subject === null) {
			return new JSONResponse(['authenticated' => false], Http::STATUS_UNAUTHORIZED);
		}

		$match = $this->trustedInboxCollection(subject: $subject, register: $register, schema: $schema);
		if ($match instanceof JSONResponse) {
			return $match;
		}

		$target = ['register' => $register, 'schema' => $schema, 'id' => $id];

		return $this->markOwnedRead(subject: $subject, inbox: $match, target: $target);
	}//end markRead()

	/**
	 * Mark ONE inbox message unread again, with the same guards as markRead():
	 * an inbox the subject may read, its trust level, and a write that is the
	 * LITERAL `['read' => false]`, scoped on the subject's own row (another
	 * resident's message, or none, is the same 404). A collection that keeps
	 * its own read date (`messageFields.readAt`) refuses with 409: clearing
	 * that date would take back a read receipt its sender already has. A read
	 * receipt on portaliq's own message (`readAt`) stays as it is.
	 *
	 * @param string $register The register of the inbox collection.
	 * @param string $schema   The schema of the inbox collection.
	 * @param string $id       The message id (never trusted; ownership re-checked server-side).
	 *
	 * @return JSONResponse The updated message, or 401 / 403 / 404 / 409.
	 *
	 * @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-a-resident-may-mark-a-message-unread-again
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 60, period: 60)]
	public function markUnread(string $register, string $schema, string $id): JSONResponse {
		$subject = $this->subject();
		if ($subject === null) {
			return new JSONResponse(['authenticated' => false], Http::STATUS_UNAUTHORIZED);
		}

		$match = $this->trustedInboxCollection(subject: $subject, register: $register, schema: $schema);
		if ($match instanceof JSONResponse) {
			return $match;
		}

		return $this->unreadMarked(subject: $subject, match: $match, ask: ['register' => $register, 'schema' => $schema, 'id' => $id]);
	}//end markUnread()

	/**
	 * Mark the subject's own inbox message unread, when the inbox can.
	 *
	 * @param array<string, mixed>  $subject The bearer's subject.
	 * @param array<string, mixed>  $match   The trusted inbox collection.
	 * @param array<string, string> $ask     The register, schema and message id.
	 *
	 * @return JSONResponse `{object}`, 409 when the inbox keeps no read time, or 404.
	 */
	private function unreadMarked(array $subject, array $match, array $ask): JSONResponse {
		$readAt = ($match['collection']['messageFields']['readAt'] ?? null);
		if (is_string($readAt) === true && $readAt !== '') {
			return new JSONResponse(['error' => 'unread_not_supported'], Http::STATUS_CONFLICT);
		}

		$scopeValue = $this->inboxScopeValue(subject: $subject, inbox: $match);
		if ($scopeValue === null || $scopeValue === '') {
			return new JSONResponse(['error' => 'not_found'], Http::STATUS_NOT_FOUND);
		}

		$updated = $this->writeUnread(subject: $subject, match: $match, scopeValue: $scopeValue, ask: $ask);
		if ($updated instanceof JSONResponse) {
			return $updated;
		}

		return new JSONResponse(['object' => $updated]);
	}//end unreadMarked()

	/**
	 * Write `read: false` on the subject's own message row.
	 *
	 * @param array<string, mixed>  $subject    The bearer's subject.
	 * @param array<string, mixed>  $match      The trusted inbox collection.
	 * @param string                $scopeValue The subject's value of the inbox scope field.
	 * @param array<string, string> $ask        The register, schema and message id.
	 *
	 * @return array<string, mixed>|JSONResponse The updated row, or the refusal.
	 */
	private function writeUnread(array $subject, array $match, string $scopeValue, array $ask): array|JSONResponse {
		return $this->writeScoped(
			scope: [
				'register'     => $ask['register'],
				'schema'       => $ask['schema'],
				'scopeField'   => (string)($match['collection']['scopeField'] ?? 'subjectRef'),
				'subjectRef'   => $scopeValue,
				'organisation' => (string)($subject['organisation'] ?? ''),
			],
			id: $ask['id'],
			data: ['read' => false],
			context: 'markUnread'
		);
	}//end writeUnread()

	/**
	 * Archive ONE inbox message (board conduction/PtMessages "Archiveer"), with
	 * the guards of markRead(): an inbox the subject may read, its trust level,
	 * and a write that is the LITERAL `[<archived field> => true]` on the
	 * subject's own row. Only a collection that names its archive field in
	 * `messageFields.archived` can archive; any other answers 409 and writes
	 * nothing. Another resident's message, or none, is the same 404. The
	 * register and schema come from the route, as for markRead().
	 *
	 * @param string $id The message id (never trusted; ownership re-checked server-side).
	 *
	 * @return JSONResponse The updated message, or 401 / 403 / 404 / 409.
	 *
	 * @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-a-resident-may-archive-a-message
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 60, period: 60)]
	public function archiveMessage(string $id): JSONResponse {
		return $this->setArchived(id: $id, archived: true);
	}//end archiveMessage()

	/**
	 * Take ONE inbox message out of the archive again, with the same guards
	 * as archiveMessage(); the write is the LITERAL `[<archived field> => false]`.
	 *
	 * @param string $id The message id (never trusted; ownership re-checked server-side).
	 *
	 * @return JSONResponse The updated message, or 401 / 403 / 404 / 409.
	 *
	 * @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-a-resident-may-archive-a-message
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 60, period: 60)]
	public function unarchiveMessage(string $id): JSONResponse {
		return $this->setArchived(id: $id, archived: false);
	}//end unarchiveMessage()

	/**
	 * Write the archive flag of ONE of the subject's own inbox messages.
	 *
	 * @param string $id       The message id.
	 * @param bool   $archived The value to write.
	 *
	 * @return JSONResponse The updated message, or 401 / 403 / 404 / 409.
	 *
	 * @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-a-resident-may-archive-a-message
	 */
	private function setArchived(string $id, bool $archived): JSONResponse {
		$subject = $this->subject();
		if ($subject === null) {
			return new JSONResponse(['authenticated' => false], Http::STATUS_UNAUTHORIZED);
		}

		$target = $this->routedMessage(id: $id);
		$match  = $this->archivableInbox(subject: $subject, target: $target);
		if ($match instanceof JSONResponse) {
			return $match;
		}

		$target['data'] = [$match['archiveField'] => $archived];
		return $this->writeOwnMessage(owner: ['subject' => $subject, 'inbox' => $match], target: $target);
	}//end setArchived()

	/**
	 * The message a route names: its register and schema from the route,
	 * its id as given.
	 *
	 * @param string $id The message id.
	 *
	 * @return array{register: string, schema: string, id: string}
	 *
	 * @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-a-resident-may-archive-a-message
	 */
	private function routedMessage(string $id): array {
		return [
			'register' => (string)$this->request->getParam('register', ''),
			'schema'   => (string)$this->request->getParam('schema', ''),
			'id'       => $id,
		];
	}//end routedMessage()

	/**
	 * The inbox collection the subject may archive a message in, with its
	 * archive field under `archiveField`; 403 when the subject may not read it
	 * or its trust level is not met, 409 when it names no archive field.
	 *
	 * @param array<string, mixed>  $subject The resolved subject.
	 * @param array<string, string> $target  The message: register, schema and id.
	 *
	 * @return array<string, mixed>|JSONResponse
	 *
	 * @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-a-resident-may-archive-a-message
	 */
	private function archivableInbox(array $subject, array $target): array|JSONResponse {
		$match = $this->trustedInboxCollection(subject: $subject, register: $target['register'], schema: $target['schema']);
		if ($match instanceof JSONResponse) {
			return $match;
		}

		$field = ($match['collection']['messageFields']['archived'] ?? null);
		if (is_string($field) === false || $field === '') {
			return new JSONResponse(['error' => 'archive_not_supported'], Http::STATUS_CONFLICT);
		}

		$match['archiveField'] = $field;
		return $match;
	}//end archivableInbox()

	/**
	 * Write a literal payload on ONE of the subject's own inbox messages,
	 * scoped on the inbox's scope field; another resident's message, or
	 * none, is the same 404.
	 *
	 * @param array<string, mixed> $owner  The subject and its matched inbox.
	 * @param array<string, mixed> $target The message (register, schema, id) and the `data` to write.
	 *
	 * @return JSONResponse The updated message, or 404 / 422 / 500.
	 *
	 * @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-a-resident-may-archive-a-message
	 */
	private function writeOwnMessage(array $owner, array $target): JSONResponse {
		$scopeValue = $this->inboxScopeValue(subject: $owner['subject'], inbox: $owner['inbox']);
		if ($scopeValue === null || $scopeValue === '') {
			return new JSONResponse(['error' => 'not_found'], Http::STATUS_NOT_FOUND);
		}

		$scope = [
			'register'     => $target['register'],
			'schema'       => $target['schema'],
			'scopeField'   => (string)($owner['inbox']['collection']['scopeField'] ?? 'subjectRef'),
			'subjectRef'   => $scopeValue,
			'organisation' => (string)($owner['subject']['organisation'] ?? ''),
		];
		$written = $this->writeScoped(scope: $scope, id: $target['id'], data: $target['data'], context: 'archiveMessage');

		return $this->objectResponse(updated: $written);
	}//end writeOwnMessage()

	/**
	 * A scoped write's answer: the refusal as it is, else the updated object.
	 *
	 * @param array<string, mixed>|JSONResponse $updated What writeScoped() returned.
	 *
	 * @return JSONResponse
	 *
	 * @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-a-resident-may-archive-a-message
	 */
	private function objectResponse(array|JSONResponse $updated): JSONResponse {
		if ($updated instanceof JSONResponse) {
			return $updated;
		}

		return new JSONResponse(['object' => $updated]);
	}//end objectResponse()

	/**
	 * The inbox collection the subject may mark messages read in, or the 403
	 * refusal when none is authorised or its trust level is not met.
	 *
	 * @param array<string, mixed> $subject  The resolved subject.
	 * @param string               $register The register of the inbox collection.
	 * @param string               $schema   The schema of the inbox collection.
	 *
	 * @return array<string, mixed>|JSONResponse
	 *
	 * @spec openspec/changes/archive/2026-07-23-portal-inbox-v2/tasks.md#T03
	 */
	private function trustedInboxCollection(array $subject, string $register, string $schema): array|JSONResponse {
		$collectionId = (string)$this->request->getParam('collection', '');
		$match = $this->authorisedInboxCollection(subject: $subject, register: $register, schema: $schema, collectionId: $collectionId);
		if ($match === null) {
			return new JSONResponse(['error' => 'forbidden'], Http::STATUS_FORBIDDEN);
		}

		$collection = $match['collection'];

		// Defense in depth (contract v2, A3): re-check the matched collection's
		// minTrust — 403 before any OpenRegister write.
		if ((new SessionTrust())->trustSatisfies(($subject['trust'] ?? ''), ($collection['minTrust'] ?? null)) === false) {
			return new JSONResponse(['error' => 'forbidden'], Http::STATUS_FORBIDDEN);
		}

		return $match;
	}//end trustedInboxCollection()

	/**
	 * The ownership scope value of an inbox collection, resolved the SAME way
	 * every scoped write does: a declared scopeClaim resolves server-side; an
	 * absent/malformed claim gives null or '' and the caller fails closed.
	 *
	 * @param array<string, mixed> $subject The resolved subject.
	 * @param array<string, mixed> $inbox   The authorised inbox collection and its app.
	 *
	 * @return string|null
	 *
	 * @spec openspec/changes/archive/2026-07-23-portal-inbox-v2/tasks.md#T03
	 */
	private function inboxScopeValue(array $subject, array $inbox): string|null {
		$collection = $inbox['collection'];

		return $this->reader->resolveScopeValue(
			scopeClaim: (string)($collection['scopeClaim'] ?? ''),
			contributingApp: $inbox['app'],
			subject: $subject
		);
	}//end inboxScopeValue()

	/**
	 * Mark one message read under the inbox's ownership scope, and answer it.
	 * An absent or malformed scope claim fails closed to 404 with no write.
	 *
	 * @param array<string, mixed>                                $subject The resolved subject.
	 * @param array<string, mixed>                                $inbox   The authorised inbox collection and its app.
	 * @param array{register: string, schema: string, id: string} $target  The message.
	 *
	 * @return JSONResponse The updated message, or 404.
	 *
	 * @spec openspec/specs/supplier-portal/spec.md#requirement-mark-read-writes-the-collections-own-read-field-req-imf-002
	 */
	private function markOwnedRead(array $subject, array $inbox, array $target): JSONResponse {
		$scopeValue = $this->inboxScopeValue(subject: $subject, inbox: $inbox);
		if ($scopeValue === null || $scopeValue === '') {
			return new JSONResponse(['error' => 'not_found'], Http::STATUS_NOT_FOUND);
		}

		$updated = $this->writeReadMark(subject: $subject, collection: $inbox['collection'], target: $target, scopeValue: $scopeValue);
		if ($updated instanceof JSONResponse) {
			return $updated;
		}

		return new JSONResponse(['object' => $updated]);
	}//end markOwnedRead()

	/**
	 * Write the read mark through the scoped writer.
	 *
	 * @param array<string, mixed>                                $subject    The resolved subject.
	 * @param array<string, mixed>                                $collection The inbox collection.
	 * @param array{register: string, schema: string, id: string} $target     The message.
	 * @param string                                              $scopeValue The ownership scope value.
	 *
	 * @return array<string, mixed>|JSONResponse
	 *
	 * @spec openspec/specs/supplier-portal/spec.md#requirement-mark-read-writes-the-collections-own-read-field-req-imf-002
	 */
	private function writeReadMark(array $subject, array $collection, array $target, string $scopeValue): array|JSONResponse {
		$payload = $this->readMarkPayload(collection: $collection);

		return $this->writeScoped(
			scope: [
				'register'     => $target['register'],
				'schema'       => $target['schema'],
				'scopeField'   => (string)($collection['scopeField'] ?? 'subjectRef'),
				'subjectRef'   => $scopeValue,
				'organisation' => (string)($subject['organisation'] ?? ''),
			],
			id: $target['id'],
			data: $payload,
			context: 'markRead'
		);
	}//end writeReadMark()

	/**
	 * The LITERAL read payload — never the request body. Whatever extra fields
	 * a client sends are simply never read, so `read` (or the collection's own
	 * read date, messageFields.readAt) is the only field markRead can change.
	 *
	 * @param array<string, mixed> $collection The inbox collection.
	 *
	 * @return \Closure The payload, decided from the row the writer has just
	 *                  proven the subject's own.
	 *
	 * @spec openspec/specs/supplier-portal/spec.md#requirement-mark-read-writes-the-collections-own-read-field-req-imf-002
	 */
	private function readMarkPayload(array $collection): \Closure {
		$fields = $this->inboxMessageFields;
		$normalised = $fields->normalise(collection: $collection);
		$now = gmdate(format: 'Y-m-d\TH:i:s\Z');
		// Decided from the row the writer has just proven the subject's own.
		return static fn (array $row): array => $fields->readPayload(collection: $normalised, now: $now, row: $row);
	}//end readMarkPayload()

	/**
	 * Delete ONE of the resident's own inbox messages. The (register, schema)
	 * must resolve to an inbox the subject may read (the same guard as
	 * markRead()). Portaliq's own notices may always be deleted; an app's
	 * inbox only when its collection declares `deletable: true`, because the
	 * message is that app's record. The trust level is re-checked, and the
	 * writer deletes the row only when it is the subject's alone (scope field
	 * and tenant, never a row shared with someone else), so another
	 * resident's message answers the same 404 as one that does not exist.
	 *
	 * @param string $register The register of the inbox collection.
	 * @param string $schema The schema of the inbox collection.
	 * @param string $id The message id (never trusted; ownership re-checked server-side).
	 *
	 * @return JSONResponse `{deleted: true}`, or 401 / 403 / 404.
	 *
	 * @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-a-resident-can-delete-their-own-inbox-messages
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 60, period: 60)]
	public function deleteMessage(string $register, string $schema, string $id): JSONResponse {
		$subject = $this->subject();
		if ($subject === null) {
			return new JSONResponse(['authenticated' => false], Http::STATUS_UNAUTHORIZED);
		}

		$match = $this->deletableInboxCollection(subject: $subject, register: $register, schema: $schema);
		if ($match instanceof JSONResponse) {
			return $match;
		}

		$target = ['register' => $register, 'schema' => $schema, 'id' => $id];

		return $this->deleteOwnedMessage(subject: $subject, inbox: $match, target: $target);
	}//end deleteMessage()

	/**
	 * The inbox collection the subject may delete messages from, or the 403
	 * refusal when none is authorised, it does not allow deleting, or its
	 * trust level is not met.
	 *
	 * @param array<string, mixed> $subject  The resolved subject.
	 * @param string               $register The register of the inbox collection.
	 * @param string               $schema   The schema of the inbox collection.
	 *
	 * @return array<string, mixed>|JSONResponse
	 *
	 * @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-a-resident-can-delete-their-own-inbox-messages
	 */
	private function deletableInboxCollection(array $subject, string $register, string $schema): array|JSONResponse {
		$collectionId = (string)$this->request->getParam('collection', '');
		$match = $this->authorisedInboxCollection(subject: $subject, register: $register, schema: $schema, collectionId: $collectionId);
		if ($match === null) {
			return new JSONResponse(['error' => 'forbidden'], Http::STATUS_FORBIDDEN);
		}

		$collection = $match['collection'];
		if ((new InboxDeletion())->residentMayDelete(collection: $collection) === false
			|| (new SessionTrust())->trustSatisfies(($subject['trust'] ?? ''), ($collection['minTrust'] ?? null)) === false
		) {
			return new JSONResponse(['error' => 'forbidden'], Http::STATUS_FORBIDDEN);
		}

		return $match;
	}//end deletableInboxCollection()

	/**
	 * Delete one message under the inbox's ownership scope, and answer it.
	 * An absent or malformed scope claim fails closed to 404 with no write.
	 *
	 * @param array<string, mixed>                                $subject The resolved subject.
	 * @param array<string, mixed>                                $inbox   The authorised inbox collection and its app.
	 * @param array{register: string, schema: string, id: string} $target  The message.
	 *
	 * @return JSONResponse `{deleted: true}`, or 404 / 500.
	 *
	 * @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-a-resident-can-delete-their-own-inbox-messages
	 */
	private function deleteOwnedMessage(array $subject, array $inbox, array $target): JSONResponse {
		$scopeValue = $this->inboxScopeValue(subject: $subject, inbox: $inbox);
		if ($scopeValue === null || $scopeValue === '') {
			return new JSONResponse(['error' => 'not_found'], Http::STATUS_NOT_FOUND);
		}

		$deleted = $this->deleteScopedMessage(subject: $subject, collection: $inbox['collection'], target: $target, scopeValue: $scopeValue);
		if ($deleted instanceof JSONResponse) {
			return $deleted;
		}

		if ($deleted === false) {
			return new JSONResponse(['error' => 'not_found'], Http::STATUS_NOT_FOUND);
		}

		return new JSONResponse(['deleted' => true]);
	}//end deleteOwnedMessage()

	/**
	 * Delete the message through the scoped writer; a failure is logged and
	 * answered 500.
	 *
	 * @param array<string, mixed>                                $subject    The resolved subject.
	 * @param array<string, mixed>                                $collection The inbox collection.
	 * @param array{register: string, schema: string, id: string} $target     The message.
	 * @param string                                              $scopeValue The ownership scope value.
	 *
	 * @return bool|JSONResponse Whether a row was deleted, or the 500 answer.
	 *
	 * @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-a-resident-can-delete-their-own-inbox-messages
	 */
	private function deleteScopedMessage(array $subject, array $collection, array $target, string $scopeValue): bool|JSONResponse {
		try {
			return $this->writer->deleteObject(
				register: $target['register'],
				schema: $target['schema'],
				scopeField: (string)($collection['scopeField'] ?? 'subjectRef'),
				subjectRef: $scopeValue,
				organisation: (string)($subject['organisation'] ?? ''),
				id: $target['id']
			);
		} catch (\Throwable $e) {
			$this->logger->error('deleteMessage failed: ' . $e->getMessage(), ['exception' => $e]);
			return new JSONResponse(['error' => 'server_error'], Http::STATUS_INTERNAL_SERVER_ERROR);
		}
	}//end deleteScopedMessage()

	/**
	 * Answer one of the resident's inbox messages through the create action its
	 * collection declares as `reply`.
	 *
	 * The message is proven the resident's with the checks `markRead()` makes. The
	 * fields the declaration carries are set on the server from the original
	 * message, over anything the client sent; the rest of the body is the
	 * action's whitelist. The reply is written through the pipeline every portal
	 * create uses. The answer names the new reply and its action, so the screen
	 * can upload files into it.
	 *
	 * @param string $register The register of the inbox collection.
	 * @param string $schema The schema of the inbox collection.
	 * @param string $id The message id (never trusted; ownership proven first).
	 *
	 * @return JSONResponse `{object, action, register, schema}`, or 401 / 403 / 404 / 400 / 502.
	 *
	 * @spec openspec/changes/archive/2026-10-09-inbox-reply-with-attachments/tasks.md#t03
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 10, period: 60)]
	public function reply(string $register, string $schema, string $id): JSONResponse {
		$subject = $this->subject();
		if ($subject === null) {
			return new JSONResponse(['authenticated' => false], Http::STATUS_UNAUTHORIZED);
		}

		$match = $this->trustedReplyInbox(subject: $subject, register: $register, schema: $schema);
		if ($match === null) {
			return new JSONResponse(['error' => 'forbidden'], Http::STATUS_FORBIDDEN);
		}

		return $this->answerMessage(subject: $subject, inbox: $match, target: ['register' => $register, 'schema' => $schema, 'id' => $id]);
	}//end reply()

	/**
	 * The inbox collection the subject may reply from, or null when none is
	 * authorised or its trust level is not met.
	 *
	 * @param array<string, mixed> $subject  The resolved subject.
	 * @param string               $register The register of the inbox collection.
	 * @param string               $schema   The schema of the inbox collection.
	 *
	 * @return array<string, mixed>|null
	 *
	 * @spec openspec/changes/archive/2026-10-09-inbox-reply-with-attachments/tasks.md#t03
	 */
	private function trustedReplyInbox(array $subject, string $register, string $schema): array|null {
		$collectionId = (string)$this->request->getParam('collection', '');
		$match = $this->authorisedInboxCollection(subject: $subject, register: $register, schema: $schema, collectionId: $collectionId);
		if ($match === null || (new SessionTrust())->trustSatisfies(($subject['trust'] ?? ''), ($match['collection']['minTrust'] ?? null)) === false) {
			return null;
		}

		return $match;
	}//end trustedReplyInbox()

	/**
	 * Answer the message through the collection's declared reply, once the
	 * message is proven the resident's.
	 *
	 * @param array<string, mixed>                                $subject The resolved subject.
	 * @param array<string, mixed>                                $inbox   The authorised inbox collection and its app.
	 * @param array{register: string, schema: string, id: string} $target  The requested register, schema and message id.
	 *
	 * @return JSONResponse
	 *
	 * @spec openspec/changes/archive/2026-10-09-inbox-reply-with-attachments/tasks.md#t03
	 */
	private function answerMessage(array $subject, array $inbox, array $target): JSONResponse {
		$collection = $inbox['collection'];
		$declared   = ($collection['reply'] ?? null);
		if (is_array($declared) === false) {
			return new JSONResponse(['error' => 'not_found'], Http::STATUS_NOT_FOUND);
		}

		$message = $this->readReplyMessage(subject: $subject, match: $inbox, target: $target);
		// Not the resident's, or not there: one 404, and nothing is written.
		if ($message === null) {
			return new JSONResponse(['error' => 'not_found'], Http::STATUS_NOT_FOUND);
		}

		return $this->replyThroughAction(subject: $subject, inbox: $inbox, declared: $declared, message: $message);
	}//end answerMessage()

	/**
	 * Write the reply through the declared reply action, when the resident
	 * may use it.
	 *
	 * @param array<string, mixed> $subject  The resolved subject.
	 * @param array<string, mixed> $inbox    The authorised inbox collection and its app.
	 * @param array<string, mixed> $declared The collection's `reply` declaration.
	 * @param array<string, mixed> $message  The original message.
	 *
	 * @return JSONResponse
	 *
	 * @spec openspec/changes/archive/2026-10-09-inbox-reply-with-attachments/tasks.md#t03
	 */
	private function replyThroughAction(array $subject, array $inbox, array $declared, array $message): JSONResponse {
		$action = $this->replyAction(subject: $subject, app: $inbox['app'], actionId: (string)($declared['action'] ?? ''));
		if ($action === null) {
			return new JSONResponse(['error' => 'not_found'], Http::STATUS_NOT_FOUND);
		}

		if ((new SessionTrust())->trustSatisfies(($subject['trust'] ?? ''), ($action['minTrust'] ?? null)) === false) {
			return new JSONResponse(['error' => 'forbidden'], Http::STATUS_FORBIDDEN);
		}

		$carried = $this->carriedFields(declared: $declared, message: $message);

		return $this->createReply(subject: $subject, match: ['action' => $action, 'app' => $inbox['app']], carried: $carried);
	}//end replyThroughAction()

	/**
	 * Write the reply through the create pipeline and name it in the answer.
	 *
	 * @param array<string, mixed> $subject The resolved subject.
	 * @param array{action: array<string, mixed>, app: string} $match The reply action and its app.
	 * @param array<string, string|int> $carried The values set from the original message.
	 *
	 * @return JSONResponse The created reply with its action, register and schema, or the pipeline's refusal.
	 */
	private function createReply(array $subject, array $match, array $carried): JSONResponse {
		$action   = $match['action'];
		$response = $this->createFrom(
			subject: $subject,
			match: $match,
			register: (string)($action['register'] ?? ''),
			schema: (string)($action['schema'] ?? ''),
			carried: $carried
		);
		if ($response->getStatus() !== Http::STATUS_OK) {
			return $response;
		}

		$named = [
			'action' => (string)($action['id'] ?? ''),
			'register' => (string)($action['register'] ?? ''),
			'schema' => (string)($action['schema'] ?? ''),
		];

		return new JSONResponse($response->getData() + $named);
	}//end createReply()

	/**
	 * The resident's inbox message, read through the scope of its collection.
	 *
	 * @param array<string, mixed> $subject The resolved subject.
	 * @param array<string, mixed> $match The authorised inbox collection and its app.
	 * @param array{register: string, schema: string, id: string} $target The requested register, schema and message id.
	 *
	 * @return array<string, mixed>|null The message, or null when it is not the resident's or not there.
	 */
	private function readReplyMessage(array $subject, array $match, array $target): ?array {
		$collection = $match['collection'];

		return $this->reader->readObject(
			register: $target['register'],
			schema: $target['schema'],
			scopeField: (string)($collection['scopeField'] ?? 'subjectRef'),
			subjectRef: (string)($subject['subjectRef'] ?? ''),
			id: $target['id'],
			organisation: (string)($subject['organisation'] ?? ''),
			scopeClaim: (string)($collection['scopeClaim'] ?? ''),
			contributingApp: $match['app'],
			via: ($collection['via'] ?? null),
			audience: (string)($subject['audience'] ?? ''),
			fields: ($collection['fields'] ?? null)
		);
	}//end readReplyMessage()

	/**
	 * The reply fields set from the original message, as the declaration carries them.
	 *
	 * @param array<string, mixed> $declared The collection's `reply` declaration.
	 * @param array<string, mixed> $message The original message.
	 *
	 * @return array<string, string|int> The values to set on the reply.
	 */
	private function carriedFields(array $declared, array $message): array {
		$carried = [];
		foreach ((array)($declared['carry'] ?? []) as $replyField => $messageField) {
			$value = ($message[$messageField] ?? null);
			if (is_string($value) === true || is_int($value) === true) {
				$carried[(string)$replyField] = $value;
			}
		}

		return $carried;
	}//end carriedFields()

	/**
	 * The create action of one contribution the subject holds, by id.
	 *
	 * @param array<string, mixed> $subject The resolved subject.
	 * @param string $app The contributing app.
	 * @param string $actionId The action id a reply declaration names.
	 *
	 * @return array<string, mixed>|null The action, or null when the subject does not hold it.
	 */
	private function replyAction(array $subject, string $app, string $actionId): ?array {
		foreach (($this->registry->aggregateFor($subject)['contributions'] ?? []) as $contribution) {
			if (($contribution['app'] ?? null) !== $app) {
				continue;
			}

			$action = $this->createActionNamed(actions: ($contribution['actions'] ?? []), actionId: $actionId);
			if ($action !== null) {
				return $action;
			}
		}

		return null;
	}//end replyAction()

	/**
	 * The `create` action with the given id among a contribution's actions.
	 *
	 * @param mixed  $actions  The contribution's declared actions.
	 * @param string $actionId The action id to find.
	 *
	 * @return array<string, mixed>|null The action, or null when none matches.
	 */
	private function createActionNamed(mixed $actions, string $actionId): ?array {
		foreach ($actions as $action) {
			if (is_array($action) === true && ($action['id'] ?? null) === $actionId && ($action['type'] ?? '') === 'create') {
				return $action;
			}
		}

		return null;
	}//end createActionNamed()

	/**
	 * Find a `kind: inbox` collection matching (register, schema) in the
	 * subject's aggregated contributions — the SAME IDOR guard as
	 * authorisedCollection(), narrowed to inbox collections only, so mark-read
	 * can never be pointed at an arbitrary non-inbox collection/schema.
	 *
	 * @param array<string, mixed> $subject The resolved subject.
	 * @param string $register The requested register.
	 * @param string $schema The requested schema.
	 * @param string $collectionId Optional collection id disambiguating a shared register+schema.
	 *
	 * @return array{collection: array<string, mixed>, app: string}|null
	 *
	 * @spec openspec/changes/archive/2026-07-23-portal-inbox-v2/tasks.md#T03
	 * @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-portaliqs-own-notices-reach-the-residents-inbox-req-nap-009
	 */
	private function authorisedInboxCollection(array $subject, string $register, string $schema, string $collectionId = ''): ?array {
		$match = $this->authorisedCollection(subject: $subject, register: $register, schema: $schema, collectionId: $collectionId);
		if ($match !== null && ($match['collection']['kind'] ?? '') === 'inbox') {
			return $match;
		}

		if ($match === null) {
			return $this->ownInboxCollection(register: $register, schema: $schema, collectionId: $collectionId);
		}

		return null;
	}//end authorisedInboxCollection()

	/**
	 * Portaliq's own notices as an inbox collection, when the request names them.
	 *
	 * They are an inbox source of every resident (PortalInboxReaderInterface::OWN_MESSAGES),
	 * declared or not. The write that follows is still scoped on the bearer's own subjectRef.
	 *
	 * @param string $register     The requested register.
	 * @param string $schema       The requested schema.
	 * @param string $collectionId The requested collection id, or '' for none.
	 *
	 * @return array{collection: array<string, mixed>, app: string}|null
	 */
	private function ownInboxCollection(string $register, string $schema, string $collectionId): ?array {
		$own = PortalInboxReaderInterface::OWN_MESSAGES;
		if ($register !== $own['register'] || $schema !== $own['schema']) {
			return null;
		}

		if (in_array($collectionId, ['', $own['id']], true) === false) {
			return null;
		}

		return ['collection' => $own, 'app' => 'portaliq'];
	}//end ownInboxCollection()

	/**
	 * Read the objects in one contribution collection, scoped to the subject.
	 *
	 * Authorises first: the (register, schema) must appear in one of the
	 * subject's own contributions, so a subject can only read collections its
	 * apps granted it. The subject reference is derived from the bearer,
	 * never the client. A declared `fields` whitelist (any collection kind,
	 * including inbox) is forwarded to the reader untouched — `null` means
	 * "no projection, full rows" (field-projection change).
	 *
	 * @param string $register The register of the collection.
	 * @param string $schema The schema of the collection.
	 *
	 * @return JSONResponse The subject's rows, or 401 / 403.
	 *
	 * @spec openspec/changes/archive/2026-12-02-supplier-portal/tasks.md#T05
	 * @spec openspec/changes/archive/2026-09-07-contract-v2/tasks.md#T3
	 * @spec openspec/changes/archive/2026-09-07-contract-v2/tasks.md#T5
	 * @spec openspec/changes/archive/2026-09-07-field-projection/tasks.md#T2
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-signed-in-portal-session-must-be-rate-limited-per-subject
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 600, period: 60)]
	public function collection(string $register, string $schema): JSONResponse {
		$subject = $this->subject();
		// A page reads many collections at once: a session is limited per
		// subject, a call without one per IP (portal-subject-rate-limit). The
		// attribute above is only the outer bound per IP.
		$limited = $this->rateLimit?->refusal(endpoint: 'collection', subject: $subject);
		if ($limited !== null) {
			return $limited;
		}

		if ($subject === null) {
			return new JSONResponse(['authenticated' => false], Http::STATUS_UNAUTHORIZED);
		}

		return $this->collectionRows(subject: $subject, target: ['register' => $register, 'schema' => $schema]);
	}//end collection()

	/**
	 * The rows of the subject's own collection, or 403 when it is not theirs.
	 *
	 * @param array<string, mixed>                    $subject The resolved subject.
	 * @param array{register: string, schema: string} $target  The requested register and schema.
	 *
	 * @return JSONResponse
	 */
	private function collectionRows(array $subject, array $target): JSONResponse {
		$match = $this->trustedCollection(subject: $subject, target: $target);
		if ($match === null) {
			return new JSONResponse(['error' => 'forbidden'], Http::STATUS_FORBIDDEN);
		}

		$objects = $this->screenRows(subject: $subject, match: $match, register: $target['register'], schema: $target['schema']);
		$objects = ($this->appStoreLines?->enrich(collection: $match['collection'], rows: $objects) ?? $objects);

		return new JSONResponse(['register' => $target['register'], 'schema' => $target['schema'], 'objects' => $objects]);
	}//end collectionRows()

	/**
	 * The subject's own collection for (register, schema), or null (403).
	 *
	 * The optional `collection` query param disambiguates multiple
	 * collections that share a register+schema (contract v2 — scopeClaim /
	 * via views over the same schema). Absent → first-by-(register,schema),
	 * preserving the pre-existing behaviour. Defense in depth (contract v2,
	 * A3): the aggregate is already trust-filtered, but the matched entry's
	 * minTrust is re-checked here so a direct request can never slip below
	 * the threshold — refused before any OpenRegister call.
	 *
	 * @param array<string, mixed>                  $subject The resolved subject.
	 * @param array{register: string, schema: string} $target  The requested register and schema.
	 *
	 * @return array{collection: array<string, mixed>, app: string}|null
	 */
	private function trustedCollection(array $subject, array $target): ?array {
		$collectionId = (string)$this->request->getParam('collection', '');
		$match        = $this->authorisedCollection(
			subject: $subject,
			register: $target['register'],
			schema: $target['schema'],
			collectionId: $collectionId
		);
		if ($match === null || (new SessionTrust())->trustSatisfies(($subject['trust'] ?? ''), ($match['collection']['minTrust'] ?? null)) === false) {
			return null;
		}

		return $match;
	}//end trustedCollection()

	/**
	 * The rows a collection's screen shows this subject: the scoped read, then
	 * the branch, the waiting-row, the hidden-case-type, the user-name and the
	 * case-type-name passes. The list, and the PDF of the list, both read here,
	 * so the file can hold nothing the screen does not.
	 *
	 * @param array<string, mixed> $subject The resolved subject.
	 * @param array{collection: array<string, mixed>, app: string} $match The subject's own collection.
	 * @param string $register The register of the collection.
	 * @param string $schema The schema of the collection.
	 *
	 * @return array<int, mixed> The rows.
	 *
	 * @spec openspec/changes/archive/2026-10-09-cases-export-own-data-pdf/tasks.md#t02
	 */
	private function screenRows(array $subject, array $match, string $register, string $schema): array {
		$rows = $this->collectionRowsReader()->rows(
			request: $this->request,
			subject: $subject,
			match: $match,
			target: ['register' => $register, 'schema' => $schema]
		);

		// A field the serving portal hides never leaves the server, in the list or its PDF.
		return $this->hiddenFields()->rows(app: (string)$match['app'], collection: $match['collection'], rows: $rows);
	}//end screenRows()

	/**
	 * The serving portal's column settings per case type, or none when the
	 * controller has no case type service.
	 *
	 * @param array<string, mixed> $subject The resolved subject.
	 *
	 * @return ColumnOverridesInterface
	 *
	 * @spec openspec/specs/portal-case-type-visibility/spec.md#requirement-a-case-row-reads-with-its-case-types-columns
	 */
	private function columnsFor(array $subject): ColumnOverridesInterface {
		return $this->collectionRowsReader()->columns(request: $this->request, subject: $subject);
	}//end columnsFor()


	/**
	 * The screen's row passes over this controller's own collaborators
	 * (SubjectCollectionRows), shared with the Mijn page preview.
	 *
	 * @return SubjectCollectionRows
	 */
	private function collectionRowsReader(): SubjectCollectionRows {
		return new SubjectCollectionRows(
			reader: $this->reader,
			visibleFromGate: $this->visibleFromGate,
			branches: $this->branches,
			userNames: $this->userNames,
			caseTypes: $this->caseTypes,
			typeNames: $this->typeNames
		);
	}//end collectionRowsReader()


	/**
	 * Find the collection matching (register, schema) in the subject's
	 * aggregated contributions, or null when the subject is not entitled to it.
	 *
	 * @param array<string, mixed> $subject The resolved subject.
	 * @param string $register The requested register.
	 * @param string $schema The requested schema.
	 * @param string $collectionId Optional collection id disambiguating a shared register+schema.
	 *
	 * @return array{collection: array<string, mixed>, app: string}|null
	 */
	private function authorisedCollection(array $subject, string $register, string $schema, string $collectionId = ''): ?array {
		return (new SubjectCollectionFinder(registry: $this->registry))->find(
			subject: $subject,
			requested: ['register' => $register, 'schema' => $schema, 'collection' => $collectionId]
		);
	}//end authorisedCollection()

	/**
	 * Read a SINGLE object in a contribution collection, scoped to the subject
	 * (portal-scoped-crud, ADR-062 Phase 1).
	 *
	 * Authorises identically to collection(): the (register, schema) must
	 * appear in one of the subject's own contributions (honouring the
	 * `?collection=` disambiguation), and the matched collection's minTrust is
	 * re-checked as defense in depth — 403 before any OpenRegister call. The
	 * reader re-verifies per-subject ownership of the fetched object, so a
	 * null result (foreign owner OR non-existent id, indistinguishable) yields
	 * 404 — NO existence oracle.
	 *
	 * When the collection declares `filesDownload: true` (portal-document-download),
	 * the ALREADY-owned object is enriched with a safe `_files` listing (id/name/size
	 * only — no stored path) so the SPA detail view can render download links for a
	 * row it just proved the subject owns; a collection that has not opted in never
	 * gets a `_files` key, and the listing itself degrades to `[]` on any OR error.
	 *
	 * @param string $register The register of the collection.
	 * @param string $schema The schema of the collection.
	 * @param string $id The object id (never trusted; ownership re-checked server-side).
	 *
	 * @return JSONResponse The subject's object, or 401 / 403 / 404.
	 *
	 * @spec openspec/changes/archive/2026-09-07-portal-scoped-crud/tasks.md#T3
	 * @spec openspec/specs/supplier-portal/spec.md#scoped-file-download-re-verifies-ownership-before-serving-a-byte
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 60, period: 60)]
	public function object(string $register, string $schema, string $id): JSONResponse {
		$subject = $this->subject();
		if ($subject === null) {
			return new JSONResponse(['authenticated' => false], Http::STATUS_UNAUTHORIZED);
		}

		// Defense in depth (contract v2, A3): the matched collection's minTrust
		// is re-checked — 403 before any OpenRegister call.
		$match = $this->trustedCollection(subject: $subject, target: ['register' => $register, 'schema' => $schema]);
		if ($match === null) {
			return new JSONResponse(['error' => 'forbidden'], Http::STATUS_FORBIDDEN);
		}

		// Null = not the subject's OR does not exist, or a case of a type the serving
		// portal hides: a single 404, no oracle (operate-show-per-case-type REQ-OSC-002).
		$object = $this->screenRow(subject: $subject, match: $match, register: $register, schema: $schema, id: $id);
		if ($object === null) {
			return new JSONResponse(['error' => 'not_found'], Http::STATUS_NOT_FOUND);
		}

		$target = ['register' => $register, 'schema' => $schema, 'id' => $id];
		// The first open of a collection that records it (openedAtField).
		$object = (new FirstOpenMark(writer: $this->writer, reader: $this->reader, logger: $this->logger))
			->stamp(subject: $subject, match: $match, target: $target, object: $object);

		return $this->objectAnswer(collection: $match['collection'], object: $object, target: $target);
	}//end object()

	/**
	 * The fields the serving portal leaves out of contributed collections
	 * (client-environment-status: mijn.commonground.nu names no hosting party).
	 *
	 * @return PortalHiddenFields
	 *
	 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md
	 */
	private function hiddenFields(): PortalHiddenFields {
		if ($this->portals === null) {
			return new PortalHiddenFields();
		}

		$slug = $this->requestedPortal->slug(request: $this->request);

		return PortalHiddenFields::fromPortal(portal: $this->portals->resolve(request: $this->request, portalSlug: $slug));
	}//end hiddenFields()

	/**
	 * The answer for one owned object: its files when the collection opts in,
	 * and the user names the screen shows.
	 *
	 * @param array<string, mixed>                                $collection The subject's own collection.
	 * @param array<string, mixed>                                $object     The object, already proven the subject's.
	 * @param array{register: string, schema: string, id: string} $target     The object's register, schema and id.
	 *
	 * @return JSONResponse
	 */
	private function objectAnswer(array $collection, array $object, array $target): JSONResponse {
		// Opt-in only, and only after ownership is already proven above — the
		// listing itself never widens which ROWS are visible, only what a row
		// the subject already owns additionally shows.
		if (($collection['filesDownload'] ?? false) === true) {
			$object['_files'] = $this->filesOf(collection: $collection, target: $target);
		}

		$object = $this->userNames->row(row: $object, collection: $collection);

		return new JSONResponse(['object' => $object]);
	}//end objectAnswer()

	/**
	 * Whether a session has no organisation while the schema is declared
	 * organisation-scoped, which leaves it nothing to read there.
	 *
	 * @param array<string, mixed> $subject The resolved subject.
	 * @param string $schema The schema read.
	 *
	 * @return bool True when the session names no tenant for an organisation-scoped schema.
	 *
	 * @spec openspec/changes/archive/2026-11-29-operate-portals-per-organisation/tasks.md#t04
	 */
	private function withoutTenant(array $subject, string $schema): bool {
		return (string)($subject['organisation'] ?? '') === '' && SchemaTenancy::isOrganisationScoped(schema: $schema) === true;
	}//end withoutTenant()

	/**
	 * The one row this subject may see under an id: the scoped read, then the
	 * waiting-row, branch and hidden-case-type passes. A foreign, missing,
	 * waiting, other-branch or hidden row is null. The record, and the PDF of
	 * the record, both read here.
	 *
	 * @param array<string, mixed> $subject The resolved subject.
	 * @param array{collection: array<string, mixed>, app: string} $match The subject's own collection.
	 * @param string $register The register of the collection.
	 * @param string $schema The schema of the collection.
	 * @param string $id The object id (never trusted).
	 *
	 * @return array<string, mixed>|null The row.
	 *
	 * @spec openspec/changes/archive/2026-10-09-cases-export-own-data-pdf/tasks.md#t03
	 */
	private function screenRow(array $subject, array $match, string $register, string $schema, string $id): ?array {
		$collection = $match['collection'];
		if ($this->withoutTenant(subject: $subject, schema: $schema) === true) {
			return null;
		}

		$object = $this->readScreenObject(subject: $subject, own: $match, target: ['register' => $register, 'schema' => $schema, 'id' => $id]);
		if ($this->rowIsWithheld(subject: $subject, collection: $collection, object: $object) === true) {
			return null;
		}

		$row = $this->columnsFor(subject: $subject)->row(row: $object, collection: $collection);

		return $this->hiddenFields()->rows(app: (string)$match['app'], collection: $collection, rows: [$row])[0];
	}//end screenRow()

	/**
	 * The object read through the collection's full scope, or null.
	 *
	 * @param array<string, mixed>                                 $subject The resolved subject.
	 * @param array{collection: array<string, mixed>, app: string} $own     The subject's own collection.
	 * @param array{register: string, schema: string, id: string}  $target  The requested object.
	 *
	 * @return array<string, mixed>|null
	 */
	private function readScreenObject(array $subject, array $own, array $target): array|null {
		$collection = $own['collection'];
		return $this->reader->readObject(
			register: $target['register'],
			schema: $target['schema'],
			scopeField: (string)($collection['scopeField'] ?? 'subjectRef'),
			subjectRef: (string)($subject['subjectRef'] ?? ''),
			id: $target['id'],
			organisation: (string)($subject['organisation'] ?? ''),
			scopeClaim: (string)($collection['scopeClaim'] ?? ''),
			contributingApp: $own['app'],
			via: ($collection['via'] ?? null),
			audience: (string)($subject['audience'] ?? ''),
			fields: ($collection['fields'] ?? null),
			filter: (array)($collection['filter'] ?? [])
		);
	}//end readScreenObject()

	/**
	 * Whether the screen withholds an object read: absent, not visible from
	 * the gate, outside the subject's branch, or of a case type the portal hides.
	 *
	 * @param array<string, mixed>      $subject    The resolved subject.
	 * @param array<string, mixed>      $collection The subject's own collection.
	 * @param array<string, mixed>|null $object     The object read, or null.
	 *
	 * @return bool
	 */
	private function rowIsWithheld(array $subject, array $collection, array|null $object): bool {
		$hidden = ($this->caseTypes?->hiddenForCollection(request: $this->request, subject: $subject, collection: $collection) ?? []);
		return $object === null
			|| $this->visibleFromGate->rows(rows: [$object], collection: $collection) === []
			|| $this->branches->admits(subject: $subject, collection: $collection, row: $object) === false
			|| $this->caseTypes?->rowIsHidden(row: $object, collection: $collection, hidden: $hidden) === true;
	}//end rowIsWithheld()

	/**
	 * Attach an uploaded file to an object the subject owns (the file-upload
	 * block, ADR-063). The collection MUST declare `filesUpload: true`, and
	 * ownership is re-verified through the SAME scoped reader as the single-object
	 * read (scopeField / scopeClaim / via) BEFORE the file is accepted — a foreign
	 * or absent id is a single 404 with nothing written. The file lands in the
	 * object's OpenRegister folder via the shared FileService (RBAC bypassed;
	 * Portaliq is the trusted scoper). Multipart field name: `file`.
	 *
	 * @param string $register The register of the collection.
	 * @param string $schema The schema of the collection.
	 * @param string $id The object to attach to.
	 *
	 * @return JSONResponse The attached file metadata, or 401 / 403 / 404 / 400 / 502.
	 *
	 * The rate limit below is tighter than the read paths: an upload costs
	 * storage, not just a query.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#scoped-file-attachment-on-a-subject-owned-object
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 20, period: 60)]
	public function uploadFile(string $register, string $schema, string $id): JSONResponse {
		$subject = $this->subject();
		if ($subject === null) {
			return new JSONResponse(['authenticated' => false], Http::STATUS_UNAUTHORIZED);
		}

		$match = $this->uploadableCollection(subject: $subject, register: $register, schema: $schema);
		if ($match instanceof JSONResponse) {
			return $match;
		}

		// Re-verify ownership with the full scope resolution — 404 (no oracle)
		// when the object is not the subject's or does not exist.
		$target = ['register' => $register, 'schema' => $schema, 'id' => $id];
		if ($this->ownsDownloadObject(subject: $subject, match: $match, target: $target) === false) {
			return new JSONResponse(['error' => 'not_found'], Http::STATUS_NOT_FOUND);
		}

		return $this->attachUpload(register: $register, schema: $schema, id: $id);
	}//end uploadFile()

	/**
	 * The collection the subject may upload files to, or the 403 refusal when
	 * no collection is authorised, it has not opted in to uploads, or its
	 * trust level is not met.
	 *
	 * @param array<string, mixed> $subject  The resolved subject.
	 * @param string               $register The register.
	 * @param string               $schema   The schema.
	 *
	 * @return array{collection: array<string, mixed>, app: string}|JSONResponse
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#scoped-file-attachment-on-a-subject-owned-object
	 */
	private function uploadableCollection(array $subject, string $register, string $schema): array|JSONResponse {
		$collectionId = (string)$this->request->getParam('collection', '');
		$match = $this->authorisedCollection(subject: $subject, register: $register, schema: $schema, collectionId: $collectionId);
		if ($match === null) {
			return new JSONResponse(['error' => 'forbidden'], Http::STATUS_FORBIDDEN);
		}

		$collection = $match['collection'];

		// The collection must explicitly opt in to file uploads.
		if (($collection['filesUpload'] ?? false) !== true) {
			return new JSONResponse(['error' => 'forbidden'], Http::STATUS_FORBIDDEN);
		}

		if ((new SessionTrust())->trustSatisfies(($subject['trust'] ?? ''), ($collection['minTrust'] ?? null)) === false) {
			return new JSONResponse(['error' => 'forbidden'], Http::STATUS_FORBIDDEN);
		}

		return $match;
	}//end uploadableCollection()

	/**
	 * Attach the multipart upload to an object already proven the subject's.
	 *
	 * @param string $register The register of the collection.
	 * @param string $schema   The schema of the collection.
	 * @param string $id       The object to attach to.
	 *
	 * @return JSONResponse The attached file metadata, or 400 / 502.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#scoped-file-attachment-on-a-subject-owned-object
	 */
	private function attachUpload(string $register, string $schema, string $id): JSONResponse {
		$upload = $this->readUploadedFile();
		if ($upload === null) {
			return new JSONResponse(['error' => 'no_file'], Http::STATUS_BAD_REQUEST);
		}

		return $this->attachedFile(register: $register, schema: $schema, id: $id, upload: $upload);
	}//end attachUpload()

	/**
	 * Write the read upload into the object's folder and answer its metadata.
	 *
	 * @param string                               $register The register of the collection.
	 * @param string                               $schema   The schema of the collection.
	 * @param string                               $id       The object to attach to.
	 * @param array{name: string, content: string} $upload   The sanitised upload.
	 *
	 * @return JSONResponse The attached file metadata, or 502.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#scoped-file-attachment-on-a-subject-owned-object
	 */
	private function attachedFile(string $register, string $schema, string $id, array $upload): JSONResponse {
		$result = $this->fileWriter->attachFile(
			attachment: new FileAttachment(
				register: $register,
				schema: $schema,
				id: $id,
				fileName: $upload['name'],
				content: $upload['content']
			)
		);
		if ($result === null) {
			return new JSONResponse(['error' => 'upload_failed'], Http::STATUS_BAD_GATEWAY);
		}

		return new JSONResponse(['file' => $result]);
	}//end attachedFile()

	/**
	 * Read the multipart upload (`file`) into a sanitised {name, content} pair,
	 * or null when there is nothing usable to attach (the caller answers 400).
	 *
	 * `IRequest::getUploadedFile()` returns `[]` when the field is absent, so
	 * the error/tmp_name checks also cover the missing case. Readability is
	 * probed BEFORE the read so the read itself needs no error-control
	 * operator; the `false` check remains as the residual guard.
	 *
	 * The filename is reduced to a basename — a client path is never trusted —
	 * and degrades to `upload` when that leaves nothing usable.
	 *
	 * @return array{name: string, content: string}|null
	 */
	private function readUploadedFile(): ?array {
		$uploaded = $this->request->getUploadedFile('file');
		$content  = $this->uploadedContent(uploaded: $uploaded);
		if ($content === null) {
			return null;
		}

		return ['name' => $this->uploadedName(uploaded: $uploaded), 'content' => $content];
	}//end readUploadedFile()

	/**
	 * The uploaded file's bytes, or null when the upload failed, is absent,
	 * or cannot be read.
	 *
	 * @param mixed $uploaded What `IRequest::getUploadedFile()` returned.
	 *
	 * @return string|null
	 */
	private function uploadedContent(mixed $uploaded): ?string {
		$tmpName = $this->readableUpload(uploaded: $uploaded);
		if ($tmpName === '') {
			return null;
		}

		$content = file_get_contents($tmpName);
		if ($content === false) {
			return null;
		}

		return $content;
	}//end uploadedContent()

	/**
	 * The temp file of an upload without an error that can be read, else ''.
	 *
	 * @param mixed $uploaded What `IRequest::getUploadedFile()` returned.
	 *
	 * @return string The temp file's path, or ''.
	 */
	private function readableUpload(mixed $uploaded): string {
		$tmpName = (string)($uploaded['tmp_name'] ?? '');
		if ((int)($uploaded['error'] ?? 1) !== 0 || $tmpName === '' || is_readable($tmpName) === false) {
			return '';
		}

		return $tmpName;
	}//end readableUpload()

	/**
	 * The upload's file name reduced to a basename, `upload` when that
	 * leaves nothing usable: a client path is never trusted.
	 *
	 * @param mixed $uploaded What `IRequest::getUploadedFile()` returned.
	 *
	 * @return string
	 */
	private function uploadedName(mixed $uploaded): string {
		$fileName = basename((string)($uploaded['name'] ?? 'upload'));
		if ($fileName === '' || $fileName === '.' || $fileName === '..') {
			return 'upload';
		}

		return $fileName;
	}//end uploadedName()

	/**
	 * Stream a file attached to an object the subject owns
	 * (portal-document-download — the read-side counterpart of uploadFile()).
	 *
	 * The collection MUST declare `filesDownload: true`, and ownership is
	 * re-verified through the SAME scoped reader as the single-object read
	 * (scopeField / scopeClaim / via) BEFORE the file is resolved. Per the
	 * identical-404 discipline, a non-opted-in collection, a foreign/absent
	 * object, and a `fileId` that does not resolve inside the owned object's
	 * folder ALL return the exact same 404 body — no existence oracle can
	 * distinguish "not opted in" from "not yours" from "does not exist", and
	 * the raw stored path is never exposed. A successful download invokes the
	 * audit hook (verb `download`) — a hook failure never affects the
	 * response already being streamed.
	 *
	 * @param string $register The register of the collection.
	 * @param string $schema The schema of the collection.
	 * @param string $id The object the file hangs off (never trusted; ownership re-checked server-side).
	 * @param string $fileId The requested file's id (never trusted as a capability).
	 *
	 * @return Response The streamed file, or a 401 / 403 / 404 JSON error.
	 *
	 * @spec openspec/specs/supplier-portal/spec.md#scoped-file-download-re-verifies-ownership-before-serving-a-byte
	 * @spec openspec/specs/supplier-portal/spec.md#download-is-opt-in-per-collection-fail-closed
	 * @spec openspec/specs/supplier-portal/spec.md#identical-404-discipline-no-existence-oracle
	 * @spec openspec/specs/supplier-portal/spec.md#download-emits-an-audit-hook
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 60, period: 60)]
	public function downloadFile(string $register, string $schema, string $id, string $fileId): Response {
		$subject = $this->subject();
		if ($subject === null) {
			return new JSONResponse(['authenticated' => false], Http::STATUS_UNAUTHORIZED);
		}

		$match = $this->downloadableCollection(subject: $subject, register: $register, schema: $schema);
		if ($match instanceof JSONResponse) {
			return $match;
		}

		// Re-verify ownership with the full scope resolution BEFORE the file is
		// ever resolved — a foreign or non-existent object never reaches the
		// file layer.
		$target = ['register' => $register, 'schema' => $schema, 'id' => $id];
		if ($this->ownsDownloadObject(subject: $subject, match: $match, target: $target) === false) {
			return new JSONResponse(['error' => 'not_found'], Http::STATUS_NOT_FOUND);
		}

		// A collection that serves only the files shared with the subject
		// streams nothing else, with the same 404 as a file that is not there.
		$sharedIds = [];
		if (($match['collection']['filesShared'] ?? false) === true) {
			$sharedIds = array_map('strval', array_column($this->filesOf(collection: $match['collection'], target: $target), 'id'));
		}

		if (($match['collection']['filesShared'] ?? false) === true && in_array($fileId, $sharedIds, true) === false) {
			return new JSONResponse(['error' => 'not_found'], Http::STATUS_NOT_FOUND);
		}

		return $this->streamOwnedFile(subject: $subject, target: $target, fileId: $fileId);
	}//end downloadFile()

	/**
	 * The files a subject sees on an object already proven theirs: every file
	 * in its folder, or, for a collection that declares `filesShared`, only
	 * the ones shared with the subject: what they uploaded themselves
	 * (TAG_FROM_APPLICANT) and what the organisation released. An internal
	 * file a handler keeps on the same object is never listed.
	 *
	 * @param array<string, mixed>                                $collection The collection.
	 * @param array{register: string, schema: string, id: string} $target     The owned object.
	 *
	 * @return array<int, array<string, mixed>> The files' safe metadata.
	 *
	 * @spec openspec/specs/supplier-portal/spec.md#requirement-a-collection-may-list-and-serve-only-the-files-shared-with-the-subject
	 */
	private function filesOf(array $collection, array $target): array {
		if (($collection['filesShared'] ?? false) !== true) {
			return $this->fileReader->listFiles(register: $target['register'], schema: $target['schema'], id: $target['id']);
		}

		[$register, $schema, $objectId] = [$target['register'], $target['schema'], $target['id']];
		$files = array_merge(
			$this->fileReader->listTaggedFiles(register: $register, schema: $schema, id: $objectId, tag: PortalFileWriterInterface::TAG_FROM_APPLICANT),
			$this->fileReader->listReleasedFiles(register: $register, schema: $schema, id: $objectId)
		);

		$shared = [];
		foreach ($files as $file) {
			$shared[(string)($file['id'] ?? '')] ??= $file;
		}

		unset($shared['']);

		return array_values($shared);
	}//end filesOf()

	/**
	 * Stream a file of an object already proven the subject's, and audit the
	 * download; a file that does not resolve in the object's folder is 404.
	 *
	 * @param array<string, mixed>                                $subject The resolved subject.
	 * @param array{register: string, schema: string, id: string} $target  The owned object.
	 * @param string                                              $fileId  The requested file's id.
	 *
	 * @return Response
	 */
	private function streamOwnedFile(array $subject, array $target, string $fileId): Response {
		$stream = $this->fileReader->streamFile(register: $target['register'], schema: $target['schema'], id: $target['id'], fileId: $fileId);
		if ($stream === null) {
			return new JSONResponse(['error' => 'not_found'], Http::STATUS_NOT_FOUND);
		}

		$this->auditHook->download(
			subjectRef: (string)($subject['subjectRef'] ?? ''),
			organisation: (string)($subject['organisation'] ?? ''),
			register: $target['register'],
			schema: $target['schema'],
			id: $target['id']
		);

		return $stream;
	}//end streamOwnedFile()

	/**
	 * The collection the subject may download files from, or the refusal: 403
	 * when no collection is authorised or its trust level is not met, 404 when
	 * the collection has not opted in to downloads.
	 *
	 * @param array<string, mixed> $subject  The resolved subject.
	 * @param string               $register The register.
	 * @param string               $schema   The schema.
	 *
	 * @return array{collection: array<string, mixed>, app: string}|JSONResponse
	 */
	private function downloadableCollection(array $subject, string $register, string $schema): array|JSONResponse {
		$collectionId = (string)$this->request->getParam('collection', '');
		$match = (
			$this->authorisedCollection(subject: $subject, register: $register, schema: $schema, collectionId: $collectionId)
			?? $this->ownMessageFiles(register: $register, schema: $schema, collectionId: $collectionId)
		);
		if ($match === null) {
			return new JSONResponse(['error' => 'forbidden'], Http::STATUS_FORBIDDEN);
		}

		$collection = $match['collection'];

		if ((new SessionTrust())->trustSatisfies(($subject['trust'] ?? ''), ($collection['minTrust'] ?? null)) === false) {
			return new JSONResponse(['error' => 'forbidden'], Http::STATUS_FORBIDDEN);
		}

		// From here on every refusal is the IDENTICAL 404 — opt-in, ownership,
		// and file resolution are indistinguishable to the client (no oracle).
		if (($collection['filesDownload'] ?? false) !== true) {
			return new JSONResponse(['error' => 'not_found'], Http::STATUS_NOT_FOUND);
		}

		return $match;
	}//end downloadableCollection()

	/**
	 * Portaliq's own messages as a download source: every resident's inbox
	 * reads them (PortalInboxReaderInterface::OWN_MESSAGES), declared or not,
	 * and a message the sender marked `withFiles` lists its files there. The
	 * object is still proven the bearer's own on its subjectRef before a byte
	 * is served.
	 *
	 * @param string $register     The requested register.
	 * @param string $schema       The requested schema.
	 * @param string $collectionId The requested collection id, or ''.
	 *
	 * @return array{collection: array<string, mixed>, app: string}|null
	 *
	 * @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-portaliqs-own-message-may-carry-files
	 */
	private function ownMessageFiles(string $register, string $schema, string $collectionId): ?array {
		$own = PortalInboxReaderInterface::OWN_MESSAGES;
		if ($register !== $own['register'] || $schema !== $own['schema'] || in_array($collectionId, ['', $own['id']], true) === false) {
			return null;
		}

		return ['collection' => $own + ['filesDownload' => true], 'app' => 'portaliq'];
	}//end ownMessageFiles()

	/**
	 * Whether the object a file hangs on is the subject's, read with the
	 * collection's full scope resolution.
	 *
	 * @param array<string, mixed>                                   $subject The resolved subject.
	 * @param array{collection: array<string, mixed>, app: string}   $match   The download collection.
	 * @param array{register: string, schema: string, id: string}    $target  The object.
	 *
	 * @return bool
	 */
	private function ownsDownloadObject(array $subject, array $match, array $target): bool {
		$collection = $match['collection'];

		return $this->reader->readObject(
			register: $target['register'],
			schema: $target['schema'],
			scopeField: (string)($collection['scopeField'] ?? 'subjectRef'),
			subjectRef: (string)($subject['subjectRef'] ?? ''),
			id: $target['id'],
			organisation: (string)($subject['organisation'] ?? ''),
			scopeClaim: (string)($collection['scopeClaim'] ?? ''),
			contributingApp: $match['app'],
			via: ($collection['via'] ?? null),
			audience: (string)($subject['audience'] ?? ''),
			fields: ($collection['fields'] ?? null)
		) !== null;
	}//end ownsDownloadObject()

	/**
	 * Create an object in a collection, owned by the subject.
	 *
	 * Authorises against the subject's own contributions: there must be a
	 * declared `type: create` action for this (register, schema). Only the
	 * fields that action whitelists are accepted; the subject ref and tenant are
	 * stamped server-side. A subject can therefore only create records it is
	 * entitled to, owned by itself.
	 *
	 * On a SUCCESSFUL create, `SubmissionReceiptService::record()` fires the
	 * WMEBV ontvangstbevestiging + burden-of-proof log (wmebv-submission-
	 * receipts) with the SAME whitelisted field map just persisted (never the
	 * raw request body). The call is fail-safe by construction — it never
	 * throws and never affects this response — so a receipt/log side-effect
	 * can never turn a successful submission into a failed one. The receipt
	 * write itself, when successful, fires the `message.created` notification
	 * trigger (portal-notifications-dispatch, inside SubmissionReceiptService).
	 *
	 * @param string $register The register of the collection.
	 * @param string $schema The schema of the collection.
	 *
	 * @return JSONResponse The created object, or 401 / 403 / 502.
	 *
	 * @spec openspec/changes/archive/2026-12-02-supplier-portal/tasks.md#T06
	 * @spec openspec/changes/archive/2026-09-07-contract-v2/tasks.md#T3
	 * @spec openspec/changes/archive/2026-07-24-portal-session-hardening-v2/tasks.md#T09
	 * @spec openspec/specs/supplier-portal/spec.md#automatic-ontvangstbevestiging-on-a-successful-create-action
	 * @spec openspec/specs/supplier-portal/spec.md#manifest-notification-rule-keys-drive-an-out-of-band-email
	 * @spec openspec/specs/site-forms/spec.md#requirement-a-refused-answer-must-say-in-plain-words-which-field-to-change
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 60, period: 60)]
	public function create(string $register, string $schema): JSONResponse {
		$subject = $this->subject();
		if ($subject === null) {
			return $this->createAnonymous(register: $register, schema: $schema);
		}

		$match = $this->authorisedCreateAction(subject: $subject, register: $register, schema: $schema);
		if ($match === CreateActionMatcherInterface::AMBIGUOUS) {
			// Two or more create actions write this schema and the client
			// named none: refuse rather than guess (create-names-its-action).
			return new JSONResponse(['error' => 'action_required'], Http::STATUS_BAD_REQUEST);
		}

		if ($match === null) {
			return new JSONResponse(['error' => 'forbidden'], Http::STATUS_FORBIDDEN);
		}

		// Defense in depth (contract v2, A3): re-check the matched action's
		// minTrust, and refuse a value outside the options a field offers,
		// before any OpenRegister write.
		$refused = $this->actionRefusal(subject: $subject, action: $match['action']);
		if ($refused !== null) {
			return $refused;
		}

		// Filed from a case page: the server names the case, over the body
		// (case-page-objection-and-complaint REQ-COC-003/004).
		$carried = $this->onCaseFields(subject: $subject, match: $match);
		if ($carried instanceof JSONResponse) {
			return $carried;
		}

		// Sent under a mandate: the case is filed for the mandate's party
		// (a-new-case-filed-under-a-mandate), or refused.
		$party = $this->mandatedParty(subject: $subject, action: $match['action']);
		if ($party instanceof JSONResponse) {
			return $party;
		}

		return $this->createFrom(subject: $subject, match: $match, register: $register, schema: $schema, carried: $carried, party: $party);
	}//end create()

	/**
	 * The refusal of a matched create action: 403 when the session's trust is
	 * below the action's minTrust, 422 for a value outside the options a field
	 * offers, else null.
	 *
	 * @param array<string, mixed> $subject The resolved subject.
	 * @param array<string, mixed> $action  The matched create action.
	 *
	 * @return JSONResponse|null The refusal.
	 *
	 * @spec openspec/changes/action-field-options-from-collection/specs/portal-contribution-contract/spec.md#requirement-an-action-field-may-take-its-options-from-a-collection-the-subject-reads
	 */
	private function actionRefusal(array $subject, array $action): ?JSONResponse {
		if ((new SessionTrust())->trustSatisfies(($subject['trust'] ?? ''), ($action['minTrust'] ?? null)) === false) {
			return new JSONResponse(['error' => 'forbidden'], Http::STATUS_FORBIDDEN);
		}

		return $this->optionRefusal(subject: $subject, action: $action);
	}//end actionRefusal()

	/**
	 * The party a create sent under a mandate files for: null without a
	 * mandate (the session's own party), else the mandate's party, or the
	 * refusal.
	 *
	 * @param array<string, mixed> $subject The resolved subject.
	 * @param array<string, mixed> $action  The matched create action.
	 *
	 * @return string|JSONResponse|null
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-create-sent-under-a-mandate-files-for-the-mandates-party
	 */
	private function mandatedParty(array $subject, array $action): string|JSONResponse|null {
		$mandate = trim((string)$this->request->getParam('mandate', ''));
		if ($mandate === '' || $mandate === MandatedFiling::SELF) {
			return null;
		}

		if ($this->mandatedFiling === null) {
			return new JSONResponse(['error' => 'mandate_refused'], Http::STATUS_FORBIDDEN);
		}

		return $this->mandatedFiling->partyFor(
			action: $action,
			subject: $subject,
			mandateId: $mandate,
			actingFor: (string)$this->request->getParam('actingFor', '')
		);
	}//end mandatedParty()

	/**
	 * The fields a create filed from a case page sets on the server: none
	 * without `onCase`, else the case id in the action's cross-reference
	 * field, or the refusal.
	 *
	 * @param array<string, mixed>                             $subject The resolved subject.
	 * @param array{action: array<string, mixed>, app: string} $match   The matched create action.
	 *
	 * @return array<string, string>|JSONResponse
	 *
	 * @spec openspec/changes/archive/2026-11-24-case-page-objection-and-complaint/specs/citizen-case-objection-and-complaint/spec.md#requirement-the-server-fills-in-the-case-and-the-guard-still-runs-req-coc-004
	 */
	private function onCaseFields(array $subject, array $match): array|JSONResponse {
		$target = (string)$this->request->getParam('onCase', '');
		if ($target === '') {
			return [];
		}

		if ($this->onCase === null) {
			return new JSONResponse(['error' => 'forbidden'], Http::STATUS_FORBIDDEN);
		}

		return $this->onCase->carried(target: $target, action: $match['action'], subject: $subject, app: $match['app']);
	}//end onCaseFields()

	/**
	 * Run the create pipeline for a matched create action: the whitelist, the
	 * defaults, the required fields and cross references, the scope stamp, the
	 * write, the audit entry, the receipt and the confirmation. `create()` and
	 * `reply()` both write through here, so there is one write pipeline.
	 *
	 * @param array<string, mixed> $subject The resolved subject.
	 * @param array{action: array<string, mixed>, app: string} $match The matched create action.
	 * @param string $register The action's register.
	 * @param string $schema The action's schema.
	 * @param array<string, mixed> $carried Fields set on the server over the client's body (a reply's carried fields).
	 * @param string|null $party The party a create under a mandate files for; null files for the session.
	 *
	 * @return JSONResponse The created object, or the refusal.
	 *
	 * @spec openspec/changes/archive/2026-10-09-inbox-reply-with-attachments/tasks.md#t02
	 * @spec openspec/specs/supplier-portal/spec.md#requirement-a-proof-log-record-names-the-submitted-action-as-the-resident-read-it
	 * @spec openspec/specs/site-forms/spec.md#requirement-a-refusal-by-the-records-own-app-must-read-as-no-longer-possible-req-orr-001
	 */
	private function createFrom(array $subject, array $match, string $register, string $schema, array $carried=[], ?string $party=null): JSONResponse {
		$data = $this->checkedBody(subject: $subject, match: $match + ['carried' => $carried]);
		if ($data instanceof JSONResponse) {
			return $data;
		}

		$stamped = $this->withParty(subject: $subject, action: $match['action'], data: $data, party: $party);

		return $this->createScoped(subject: $subject, match: $match, target: ['register' => $register, 'schema' => $schema], data: $stamped);
	}//end createFrom()

	/**
	 * The body with the party the session files for, over the client's own values.
	 *
	 * @param array<string, mixed> $subject The resolved subject.
	 * @param array<string, mixed> $action  The matched create action.
	 * @param array<string, mixed> $data    The checked body.
	 * @param string|null          $party   The party a create under a mandate files for; null files for the session.
	 *
	 * @return array<string, mixed> The body with the party stamped.
	 */
	private function withParty(array $subject, array $action, array $data, ?string $party): array {
		// The party the session files for lands in the field the action names,
		// over the client's body (session-party-reaches-the-case-app).
		$data = (new SessionPartyField())->stamp(action: $action, subject: $subject, data: $data);
		if ($party !== null && $this->mandatedFiling !== null) {
			$data = $this->mandatedFiling->stamp(action: $action, data: $data, party: $party);
		}

		return $data;
	}//end withParty()

	/**
	 * Resolve the scope value of a create and write it, or refuse when the scope claim is absent.
	 *
	 * @param array<string, mixed> $subject The resolved subject.
	 * @param array{action: array<string, mixed>, app: string} $match The matched create action.
	 * @param array{register: string, schema: string} $target Where to write.
	 * @param array<string, mixed> $data The checked body with the session party stamped.
	 *
	 * @return JSONResponse The created object, or the refusal.
	 */
	private function createScoped(array $subject, array $match, array $target, array $data): JSONResponse {
		// The scope field carries the declared `scopeClaim` resolved server
		// side, else the subjectRef; an absent claim refuses the write
		// (claim-scoped-create-stamps-the-claim).
		$stamp = (new ActionScopeResolver(reader: $this->reader))->createStamp(action: $match['action'], subject: $subject, appId: $match['app']);
		if ($stamp === null) {
			return new JSONResponse(['error' => 'forbidden'], Http::STATUS_FORBIDDEN);
		}

		return $this->createStamped(subject: $subject, match: $match, target: $target + ['stamp' => $stamp], data: $data);
	}//end createScoped()

	/**
	 * Write a checked, stamped create: land it on the branch, send a live draft or create the object, then audit it.
	 *
	 * @param array<string, mixed> $subject The resolved subject.
	 * @param array{action: array<string, mixed>, app: string} $match The matched create action.
	 * @param array{register: string, schema: string, stamp: string} $target Where to write and the scope value to stamp.
	 * @param array<string, mixed> $data The checked body with the session party stamped.
	 *
	 * @return JSONResponse The created object, or the refusal.
	 */
	private function createStamped(array $subject, array $match, array $target, array $data): JSONResponse {
		$action = $match['action'];

		// Change signin-eherkenning-branch D2: a case filed in a branch session
		// lands on that branch.
		$branched = $this->branches->stamp(subject: $subject, action: $action, data: $data);

		// A saved draft of this action is the object itself, in status draft:
		// sending it moves it out of draft instead of writing a second object.
		$sent = $this->sendLiveDraft(subject: $subject, action: $action, stamp: $target['stamp'], data: $branched);
		if ($sent instanceof JSONResponse) {
			return $sent;
		}

		$created = ($sent ?? $this->storeCreate(subject: $subject, action: $action, target: $target, data: $branched));
		if ($created === null) {
			return $this->failedCreate(data: $data);
		}

		return $this->confirmCreated(subject: $subject, match: $match, target: $target, created: ['row' => $created, 'data' => $data]);
	}//end createStamped()

	/**
	 * Create the object in the action's register and schema, stamped with the scope value.
	 *
	 * @param array<string, mixed> $subject The resolved subject.
	 * @param array<string, mixed> $action  The matched create action.
	 * @param array{register: string, schema: string, stamp: string} $target Where to write and the scope value to stamp.
	 * @param array<string, mixed> $data    The body, on its branch.
	 *
	 * @return array<string, mixed>|null The created object, or null when the store did not take it.
	 */
	private function storeCreate(array $subject, array $action, array $target, array $data): ?array {
		return $this->writer->createObject(
			register: $target['register'],
			schema: $target['schema'],
			scopeField: (string)($action['scopeField'] ?? 'subjectRef'),
			subjectRef: $target['stamp'],
			organisation: (string)($subject['organisation'] ?? ''),
			data: $data
		);
	}//end storeCreate()

	/**
	 * Audit and acknowledge a create that was taken.
	 *
	 * @param array<string, mixed> $subject The resolved subject.
	 * @param array{action: array<string, mixed>, app: string} $match The matched create action.
	 * @param array{register: string, schema: string, stamp: string} $target Where it was written.
	 * @param array{row: array<string, mixed>, data: array<string, mixed>} $created The object that was created and the body it came from.
	 *
	 * @return JSONResponse The created object.
	 */
	private function confirmCreated(array $subject, array $match, array $target, array $created): JSONResponse {
		$this->afterCreate(
			subject: $subject,
			match: $match,
			target: ['register' => $target['register'], 'schema' => $target['schema'], 'id' => $this->extractId(row: $created['row'])],
			data: $created['data']
		);

		return new JSONResponse(['object' => $created['row']]);
	}//end confirmCreated()

	/**
	 * The answer for a create the store did not take.
	 *
	 * @param array<string, mixed> $data The body that was refused.
	 *
	 * @return JSONResponse The refusal.
	 */
	private function failedCreate(array $data): JSONResponse {
		// The record's own app refused it before it was stored (a reaction
		// on a closed consultation): no longer possible, not a store
		// failure. Its text stays on the server.
		if ($this->writer->lastRefusedByOwner() === true) {
			return new JSONResponse(['error' => 'refused'], Http::STATUS_CONFLICT);
		}

		// A value the store refused names its field (site-action-forms).
		return $this->writeRefusal->response(failure: $this->writer->lastFailure(), data: $data)
			?? new JSONResponse(['error' => 'write_failed'], Http::STATUS_BAD_GATEWAY);
	}//end failedCreate()

	/**
	 * The create body after its own checks: the required fields, the
	 * cross-reference guard, the named resident and the field map.
	 *
	 * @param array<string, mixed>                                                            $subject The resolved subject.
	 * @param array{action: array<string, mixed>, app: string, carried: array<string, mixed>} $match   The matched create
	 *        action, its app, and the fields set on the server over the client's body.
	 *
	 * @return array<string, mixed>|JSONResponse The body, or the refusal.
	 */
	private function checkedBody(array $subject, array $match): array|JSONResponse {
		$action = $match['action'];
		$data   = $this->createBodyOf(action: $action, carried: $match['carried']);

		// The body's own checks, before the stamp and any write. First the
		// action's required fields (REQ-SMF-024): an empty one answers 400
		// before anything reads the store. Then the cross-reference guard
		// (portal-create-cross-refs): every field the action declares as a
		// reference has to resolve inside the subject's own scope, else a uuid
		// in a create body is accepted as typed, which is how a citizen could
		// file an objection against somebody else's case.
		$refused = ($this->requiredFieldsGuard->refusal(action: $action, body: $data)
			?? $this->crossRefGuard()->refusal(action: $action, data: $data, subject: $subject, app: $match['app']));
		if ($refused !== null) {
			return $refused;
		}

		// A resident the body names by citizen service number reaches the
		// write as their portal subject only; the number never does.
		$data = $this->createBody->named(action: $action, data: $data, subject: $subject, app: $match['app']);
		if ($data instanceof JSONResponse) {
			return $data;
		}

		// Each answer moves to where the action says it lands, after the
		// checks that read it by its own name (create-action-field-map).
		return (new FieldMap())->apply(action: $action, body: $data);
	}//end checkedBody()

	/**
	 * The body a create action writes: the whitelisted client fields minus the
	 * carried ones, with the action's defaults, then the carried fields on top.
	 *
	 * @param array<string, mixed> $action  The matched create action.
	 * @param array<string, mixed> $carried Fields set on the server over the client's body.
	 *
	 * @return array<string, mixed> The body.
	 */
	private function createBodyOf(array $action, array $carried): array {
		$leftOut     = array_keys($carried);
		$whitelisted = $this->withoutFileFields(
			action: $action,
			data: $this->whitelist(fields: array_values(array_diff((array)($action['fields'] ?? []), $leftOut)))
		);
		$data = $this->createBody->build(action: $action, whitelisted: $whitelisted);

		// A carried field is set from the message the resident owns, over anything the client sent.
		return array_merge($data, $carried);
	}//end createBodyOf()

	/**
	 * The follow-ons of a successful create: the audit entry, the receipt and
	 * the confirmation mail. None of them changes the answer.
	 *
	 * @param array<string, mixed>                              $subject The resolved subject.
	 * @param array{action: array<string, mixed>, app: string}  $match   The matched create action.
	 * @param array{register: string, schema: string, id: string} $target  Where the object was written, and its id.
	 * @param array<string, mixed>                              $data    The body that was written.
	 *
	 * @return void
	 */
	private function afterCreate(array $subject, array $match, array $target, array $data): void {
		$action   = $match['action'];
		$register = $target['register'];
		$schema   = $target['schema'];

		$this->auditor->record(
			verb: 'create',
			fact: [
				'subjectRef' => (string)($subject['subjectRef'] ?? ''),
				'organisation' => (string)($subject['organisation'] ?? ''),
				'register' => $register,
				'schema' => $schema,
				'id' => $target['id'],
				'jti' => (string)($subject['jti'] ?? ''),
			],
		);

		// WMEBV (wmebv-submission-receipts): the domain create is already
		// authoritative and has already succeeded above — this is a fail-safe
		// follow-on, never a gate. $data is the exact whitelisted+defaults map
		// just persisted (never the raw request body). An action that declares
		// `receipt: false` writes none (create-action-may-write-no-receipt).
		if ($this->writesReceipt(action: $action) === true) {
			$this->receiptService->record(
				subjectRef: (string)($subject['subjectRef'] ?? ''),
				organisation: (string)($subject['organisation'] ?? ''),
				appId: $match['app'],
				actionId: (string)($action['id'] ?? ''),
				whitelistedData: $data,
				audience: (string)($subject['audience'] ?? ''),
				actionTitle: ($action['label'] ?? '')
			);
		}

		// The question is stored; the confirmation mail is a follow-on that
		// never changes the answer (contact-page-question-form-and-not-found).
		$this->confirmation?->afterCreate(subject: $subject, action: $action, data: $data);
	}//end afterCreate()

	/**
	 * Send the subject's live draft of a create action, when there is one.
	 *
	 * The draft is the destination object in status `draft` (decision 180),
	 * owned by `portal:<subjectRef>` (decision 195). Sending it runs
	 * OpenRegister's full validation and stamps its reference; only then
	 * does it count as received. The body carries the same stamps a new
	 * object would.
	 *
	 * @param array<string, mixed> $subject The resolved subject.
	 * @param array<string, mixed> $action  The matched create action.
	 * @param string               $stamp   The scope stamp.
	 * @param array<string, mixed> $data    The body a create would write.
	 *
	 * @return array<string, mixed>|JSONResponse|null The sent object; the refusal; or null when there is no draft.
	 *
	 * @spec openspec/changes/archive/2026-12-07-submit-creates-the-case-directly/specs/portal-intake-form/spec.md#requirement-a-saved-form-is-a-draft-of-its-destination-object-req-pifo-008
	 */
	private function sendLiveDraft(array $subject, array $action, string $stamp, array $data): array|JSONResponse|null {
		$subjectRef = (string)($subject['subjectRef'] ?? '');
		if ($this->drafts === null || $this->destinations === null) {
			return null;
		}

		$draft = $this->liveDraftOf(action: $action, subjectRef: $subjectRef);
		if ($draft === null) {
			return null;
		}

		$payload = $this->draftPayload(subject: $subject, action: $action, stamp: $stamp, data: $data);

		return $this->sendDraftPayload(action: $action, draft: $draft, payload: $payload, subjectRef: $subjectRef);
	}//end sendLiveDraft()

	/**
	 * The saved draft of an action, or null when there is none or it could not
	 * be looked up.
	 *
	 * @param array<string, mixed> $action     The create action.
	 * @param string               $subjectRef The subject's reference.
	 *
	 * @return array<string, mixed>|null
	 */
	private function liveDraftOf(array $action, string $subjectRef): array|null {
		try {
			$draft = $this->drafts->existing(action: $action, subjectRef: $subjectRef);
		} catch (\Throwable) {
			// The draft could not be looked up: the answers are written as a new object, as before.
			$draft = null;
		}

		return $draft;
	}//end liveDraftOf()

	/**
	 * The draft's answers stamped with the scope and tenant, as the store
	 * receives them.
	 *
	 * @param array<string, mixed> $subject The resolved subject.
	 * @param array<string, mixed> $action  The create action.
	 * @param string               $stamp   The scope value the object carries.
	 * @param array<string, mixed> $data    The answers.
	 *
	 * @return array<string, mixed>
	 */
	private function draftPayload(array $subject, array $action, string $stamp, array $data): array {
		return $this->writer->stamp(
			schema: (string)($action['schema'] ?? ''),
			scopeField: (string)($action['scopeField'] ?? 'subjectRef'),
			subjectRef: $stamp,
			organisation: (string)($subject['organisation'] ?? ''),
			data: $data
		);
	}//end draftPayload()

	/**
	 * Send a stamped draft to its destination.
	 *
	 * @param array<string, mixed> $action     The create action.
	 * @param array<string, mixed> $draft      The saved draft.
	 * @param array<string, mixed> $payload    The stamped answers.
	 * @param string               $subjectRef The subject's reference.
	 *
	 * @return array<string, mixed>|JSONResponse The sent object, or the destination's refusal.
	 */
	private function sendDraftPayload(array $action, array $draft, array $payload, string $subjectRef): array|JSONResponse {
		$sent = $this->destinations->sendDraft(
			destination: $this->drafts->destinationOf(action: $action),
			payload: $payload,
			subjectRef: $subjectRef,
			draftId: (string)$draft['id'],
			idempotencyKey: (string)$this->request->getHeader('Idempotency-Key')
		);
		return $this->sentDraft(sent: $sent, draft: $draft, payload: $payload);
	}//end sendDraftPayload()

	/**
	 * The object a sent draft became, or the destination's refusal.
	 *
	 * @param array<string, mixed> $sent    What the destination answered.
	 * @param array<string, mixed> $draft   The saved draft.
	 * @param array<string, mixed> $payload The stamped answers.
	 *
	 * @return array<string, mixed>|JSONResponse
	 */
	private function sentDraft(array $sent, array $draft, array $payload): array|JSONResponse {
		if ($sent['ok'] === false) {
			return new JSONResponse(['error' => 'invalid', 'errors' => $this->destinations->errorsOf(findings: $sent['findings'])], $sent['status']);
		}

		$id = (string)($sent['answer']['id'] ?? $draft['id']);
		return array_merge(
			$payload,
			['id' => $id, 'uuid' => $id, 'reference' => ($sent['answer']['reference'] ?? null), 'receivedAt' => ($sent['answer']['receivedAt'] ?? null)]
		);
	}//end sentDraft()


	/**
	 * Find the subject's `type: create` action for (register, schema), by the
	 * id the client sends as `actionId`.
	 *
	 * Two create actions may write one schema (a request form and a complaint
	 * form both writing `ticket`), so the first declared one is never taken
	 * for granted (create-names-its-action). A named id must be one of the
	 * subject's create actions on this register and schema, else null (403).
	 * Without an id, a single candidate is used as before, and two or more
	 * answer CreateActionMatcherInterface::AMBIGUOUS (400) rather than a guess.
	 *
	 * @param array<string, mixed> $subject The resolved subject.
	 * @param string $register The requested register.
	 * @param string $schema The requested schema.
	 *
	 * @return array{action: array<string, mixed>, app: string}|string|null The matched
	 *                                                                      action and its contributing app (the
	 *                                                                      WMEBV receipt's `appId`), 'ambiguous',
	 *                                                                      or null.
	 *
	 * @spec openspec/changes/archive/2026-10-07-create-names-its-action/tasks.md#T1
	 */
	private function authorisedCreateAction(array $subject, string $register, string $schema): array|string|null {
		return $this->createActionMatcher->match(
			aggregate: $this->registry->aggregateFor($subject),
			register: $register,
			schema: $schema,
			actionId: $this->request->getParam('actionId', '')
		);
	}//end authorisedCreateAction()

	/**
	 * Create an object with NO subject at all (portal-page-provisioning) —
	 * the anonymous sibling of the bearer-authenticated create() path.
	 * Reached only when `subject()` is null; PortalAuthMiddleware has
	 * already confirmed an anonymous `type: create` action exists for this
	 * exact `(register, schema)` before letting the request through, but
	 * this re-derives the match independently (defense in depth, the SAME
	 * discipline `authorisedCreateAction()` applies for a bearer subject) —
	 * a mismatch here means 403, not a write. Whitelisting and `defaults`
	 * are applied identically to the authenticated path; the write goes
	 * through `PortalObjectWriter::createAnonymousObject()`, which stamps NO
	 * subject/organisation ownership. There is no subject to audit or issue
	 * a WMEBV receipt against — an anonymous submission is, by definition,
	 * unowned.
	 *
	 * @param string $register The register of the collection.
	 * @param string $schema The schema of the collection.
	 *
	 * @return JSONResponse The created object, or 403 / 502.
	 *
	 * @spec openspec/specs/portal-page-provisioning/spec.md#requirement-anonymous-submission-must-be-available-without-an-identity-provider
	 */
	private function createAnonymous(string $register, string $schema): JSONResponse {
		$match = $this->authorisedAnonymousCreateAction(register: $register, schema: $schema);
		if ($match === CreateActionMatcherInterface::AMBIGUOUS) {
			// Two or more landing-page forms write this schema and the client
			// named none: refuse rather than file it under the first form.
			return new JSONResponse(['error' => 'action_required'], Http::STATUS_BAD_REQUEST);
		}

		if ($match === null) {
			return new JSONResponse(['error' => 'forbidden'], Http::STATUS_FORBIDDEN);
		}

		return $this->writeAnonymous(action: $match['action'], register: $register, schema: $schema);
	}//end createAnonymous()

	/**
	 * Write an anonymous create for its matched action: to the app endpoint
	 * or into the destination it names, else as an anonymous object.
	 *
	 * @param array<string, mixed> $action   The matched landing-page action.
	 * @param string               $register The register written to.
	 * @param string               $schema   The schema written to.
	 *
	 * @return JSONResponse
	 *
	 * @spec openspec/changes/archive/2026-11-30-landing-form-posts-to-an-app-endpoint/specs/landing-page-provisioning/spec.md#requirement-a-landing-page-form-may-post-to-an-app-endpoint-on-this-instance-req-lfe-001
	 */
	private function writeAnonymous(array $action, string $register, string $schema): JSONResponse {
		// Naming another resident needs a session to provision them in.
		if (array_key_exists(NamedResident::KEY, $action) === true) {
			return new JSONResponse(['error' => 'forbidden'], Http::STATUS_FORBIDDEN);
		}

		// Server-forced defaults ride over the whitelist, identical discipline
		// to the authenticated path (e.g. a placeholder ownership marker a
		// schema's `required` set may mandate, since an anonymous write
		// carries no real subjectRef).
		$whitelisted = $this->withoutFileFields(action: $action, data: $this->whitelist(fields: (array)($action['fields'] ?? [])));
		$data = $this->createBody->build(action: $action, whitelisted: $whitelisted);

		$missing = $this->requiredFieldsGuard->refusal(action: $action, body: $data);
		if ($missing !== null) {
			return $missing;
		}

		$data = (new FieldMap())->apply(action: $action, body: $data);

		// No session, no party: a client never names whose it is.
		$data = (new SessionPartyField())->stamp(action: $action, subject: [], data: $data);

		// A form that posts to an app endpoint, on this instance or an allowed
		// remote, is forwarded there; nothing is written here (REQ-LFE-001).
		$endpointAnswer = $this->endpointFormAnswer(action: $action, answers: $whitelisted);
		if ($endpointAnswer !== null) {
			return $endpointAnswer;
		}

		if (is_array($action['destination'] ?? null) === true) {
			return $this->submitIntoDestination(action: $action, answers: $whitelisted);
		}

		return $this->anonymousObject(register: $register, schema: $schema, data: $data);
	}//end writeAnonymous()

	/**
	 * The answer of a form whose destination is an app endpoint, or null when
	 * it is not one. A filled honeypot is a bot: it reads a success and
	 * nothing is sent.
	 *
	 * @param array<string, mixed> $action  The matched landing-page action.
	 * @param array<string, mixed> $answers The whitelisted answers.
	 *
	 * @return JSONResponse|null
	 *
	 * @spec openspec/changes/site-form-posts-to-an-allowed-remote-endpoint/specs/landing-page-provisioning/spec.md#requirement-a-site-form-may-post-to-an-allowed-remote-endpoint-req-lfe-004
	 */
	private function endpointFormAnswer(array $action, array $answers): ?JSONResponse {
		$localForm = new EndpointFormSubmit(forwarder: $this->forwarder, rateLimit: $this->rateLimit);
		if ($localForm->isEndpointDestination(action: $action) === false) {
			return null;
		}

		if (trim((string)$this->request->getParam(key: '_hp', default: '')) !== '') {
			return new JSONResponse(['object' => []]);
		}

		// The intake carries the allowlist of remote destinations (REQ-LFE-004);
		// without it only this instance's endpoints are reached.
		return ($this->intake?->submitToEndpoint(action: $action, answers: $answers) ?? $localForm->submit(action: $action, answers: $answers));
	}//end endpointFormAnswer()

	/**
	 * Write the anonymous body as an object and answer it.
	 *
	 * @param string               $register The register written to.
	 * @param string               $schema   The schema written to.
	 * @param array<string, mixed> $data     The body, defaults applied.
	 *
	 * @return JSONResponse The created object, or 502.
	 */
	private function anonymousObject(string $register, string $schema, array $data): JSONResponse {
		$created = $this->writer->createAnonymousObject(register: $register, schema: $schema, data: $data);
		if ($created === null) {
			return new JSONResponse(['error' => 'write_failed'], Http::STATUS_BAD_GATEWAY);
		}

		return new JSONResponse(['object' => $created]);
	}//end anonymousObject()

	/**
	 * Submit an anonymous form straight into its destination (decision 179).
	 *
	 * A landing-page form names the object it creates; OpenRegister's submit
	 * service validates the answers against that schema and creates it in
	 * this request, under RBAC as an anonymous write. The form's `server`
	 * values (form, page, portal, campaign, moment) are written where the
	 * destination declares them and can never be overridden by an answer.
	 * Nothing is stored in portaliq on the way.
	 *
	 * @param array<string, mixed> $action  The synthesised form action.
	 * @param array<string, mixed> $answers The whitelisted answers.
	 *
	 * @return JSONResponse The created object, or the refusal (422 per field, 403/404, 503).
	 *
	 * @spec openspec/changes/archive/2026-12-07-submit-creates-the-case-directly/specs/landing-page-provisioning/spec.md#requirement-a-landing-pages-form-is-submittable-with-no-portal-session
	 */
	private function submitIntoDestination(array $action, array $answers): JSONResponse {
		$submitted = $this->intakeSubmission(action: $action, answers: $answers);
		if ($submitted['ok'] === false) {
			return $this->intakeRefusal(submitted: $submitted);
		}

		$answer = ['object' => $submitted['answer']];
		$token  = $this->uploadToken(action: $action, created: (array)$submitted['answer']);
		if ($token !== '') {
			$answer['uploadToken'] = $token;
		}

		return new JSONResponse($answer);
	}//end submitIntoDestination()

	/**
	 * The one-time token a form with file fields uploads its files with,
	 * bound to the object this submission just became; '' without file
	 * fields, without the grant store or without an object id.
	 *
	 * @param array<string, mixed> $action  The matched landing-page action.
	 * @param array<string, mixed> $created What the destination answered.
	 *
	 * @return string
	 *
	 * @spec openspec/changes/archive/2026-11-28-anonymous-form-file-upload/specs/landing-page-provisioning/spec.md
	 */
	private function uploadToken(array $action, array $created): string {
		$uploads = [];
		foreach ((array)($action['fieldConfigs'] ?? []) as $field => $config) {
			if (is_array($config) === true && ($config['type'] ?? null) === FileFieldConfigNormaliserInterface::TYPE_FILE) {
				$uploads[(string)$field] = $config;
			}
		}

		if ($uploads === [] || $this->uploadGrants === null) {
			return '';
		}

		$destination = (array)($action['destination'] ?? []);

		return $this->uploadGrants->mint(
			target: [
				'register' => (string)($destination['register'] ?? ''),
				'schema' => (string)($destination['schema'] ?? ''),
				'id' => (string)($created['id'] ?? ''),
			],
			uploads: $uploads
		);
	}//end uploadToken()

	/**
	 * What the destination intake answers for the action's answers; a
	 * refusal without a status (try again later) when the intake is not wired.
	 *
	 * @param array<string, mixed> $action  The matched action.
	 * @param array<string, mixed> $answers The whitelisted answers.
	 *
	 * @return array<string, mixed>
	 */
	private function intakeSubmission(array $action, array $answers): array {
		if ($this->intake === null) {
			return ['ok' => false];
		}

		return $this->intake->submit(
			binding: $this->intakeBinding(action: $action),
			render: ['fields' => $this->intakeFields(action: $action)],
			answers: $answers,
			server: (array)($action['server'] ?? []),
			idempotencyKey: (string)$this->request->getHeader('Idempotency-Key')
		);
	}//end intakeSubmission()

	/**
	 * The destination intake's refusal as a response.
	 *
	 * @param array<string, mixed> $submitted What the intake answered.
	 *
	 * @return JSONResponse
	 */
	private function intakeRefusal(array $submitted): JSONResponse {
		$refusal = (new DestinationRefusal())->forSubmission(submitted: $submitted);

		return new JSONResponse($refusal['body'], $refusal['status']);
	}//end intakeRefusal()

	/**
	 * The binding an action submits through: its destination, and its
	 * `intakeScope` split into the portal and the route.
	 *
	 * @param array<string, mixed> $action The matched action.
	 *
	 * @return array{destination: mixed, portal: string, route: string}
	 */
	private function intakeBinding(array $action): array {
		$scope = explode('/', (string)($action['intakeScope'] ?? ''), 2);

		return ['destination' => $action['destination'], 'portal' => $scope[0], 'route' => ($scope[1] ?? '')];
	}//end intakeBinding()

	/**
	 * The action's field names as the form's fields.
	 *
	 * @param array<string, mixed> $action The matched action.
	 *
	 * @return array<int, array{name: string}>
	 */
	private function intakeFields(array $action): array {
		$fields = [];
		foreach ((array)($action['fields'] ?? []) as $field) {
			if (is_string($field) === true && $field !== '') {
				$fields[] = ['name' => $field];
			}
		}

		return $fields;
	}//end intakeFields()

	/**
	 * Find the `anonymous: true`, `type: create` action for (register, schema)
	 * in the fleet-wide anonymous aggregate (portal-page-provisioning), by the
	 * id the client sends as `actionId`.
	 *
	 * Every active landing-page form is its own anonymous create action on
	 * `landingPageSubmission`, so the first match is never taken for granted
	 * (create-names-its-action): a named id must be one of the anonymous create
	 * actions on this target, else null (403), and two or more without an id
	 * answer CreateActionMatcherInterface::AMBIGUOUS (400).
	 *
	 * @param string $register The requested register.
	 * @param string $schema   The requested schema.
	 *
	 * @return array{action: array<string, mixed>, app: string}|string|null The match, 'ambiguous', or null.
	 *
	 * @spec openspec/specs/portal-page-provisioning/spec.md#requirement-anonymous-submission-must-be-available-without-an-identity-provider
	 * @spec openspec/changes/archive/2026-10-07-create-names-its-action/tasks.md#T3
	 */
	private function authorisedAnonymousCreateAction(string $register, string $schema): array|string|null {
		return $this->createActionMatcher->matchAnonymous(
			aggregate: $this->registry->aggregateAnonymous(),
			register: $register,
			schema: $schema,
			actionId: $this->request->getParam('actionId', '')
		);
	}//end authorisedAnonymousCreateAction()


	/**
	 * The write body with the action's server-enforced transition target applied.
	 *
	 * Server-enforced transition target (contribution-manifest-v3): an update
	 * action MAY declare `set` — fixed field values the SERVER applies OVER the
	 * client input, so an approve/reject/close transition can never be tampered
	 * with by the client. Only whitelisted fields are honoured (defence in
	 * depth; the normaliser already dropped non-whitelisted keys).
	 *
	 * @param array $action The matched update action.
	 * @param array $data   The whitelisted client body.
	 *
	 * @return array The body to write.
	 *
	 * @spec openspec/changes/archive/2026-09-07-portal-scoped-crud/tasks.md#T3
	 */
	private function withTransitionSet(array $action, array $data): array {
		$whitelist = (array)($action['fields'] ?? []);
		foreach ((array)($action['set'] ?? []) as $field => $value) {
			if (in_array($field, $whitelist, true) === true) {
				$data[$field] = $value;
			}
		}

		return $data;
	}//end withTransitionSet()

	/**
	 * Update an object in a collection, owned by the subject (portal-scoped-crud,
	 * ADR-062 Phase 1 — closes the write-IDOR concern, Conduction/portaliq#16).
	 *
	 * Mirrors create()'s authorisation discipline: there must be a declared
	 * `type: update` action for this (register, schema); only the fields that
	 * action whitelists are accepted (the scope field is never whitelisted);
	 * the matched action's minTrust is re-checked (403 before any write). The
	 * writer re-verifies ownership of the client-supplied id against
	 * OpenRegister BEFORE writing, so a null result (not the subject's OR
	 * non-existent, indistinguishable) yields 404 — no existence oracle and no
	 * write.
	 *
	 * On a SUCCESSFUL update, `NotificationDispatchService::dispatch()` fires
	 * the `status.changed` trigger (portal-notifications-dispatch) — a
	 * fail-safe follow-on, never a gate; the matched app's manifest opts in
	 * per rule key.
	 *
	 * @param string $register The register of the collection.
	 * @param string $schema The schema of the collection.
	 * @param string $id The object id (never trusted; ownership re-checked server-side).
	 *
	 * @return JSONResponse The updated object, or 401 / 403 / 404.
	 *
	 * @spec openspec/changes/archive/2026-09-07-portal-scoped-crud/tasks.md#T3
	 * @spec openspec/changes/archive/2026-07-24-portal-session-hardening-v2/tasks.md#T09
	 * @spec openspec/specs/supplier-portal/spec.md#manifest-notification-rule-keys-drive-an-out-of-band-email
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 60, period: 60)]
	public function update(string $register, string $schema, string $id): JSONResponse {
		$subject = $this->subject();
		if ($subject === null) {
			return new JSONResponse(['authenticated' => false], Http::STATUS_UNAUTHORIZED);
		}

		$target = $this->updateTarget(subject: $subject, register: $register, schema: $schema);
		if ($target instanceof JSONResponse) {
			return $target;
		}

		$data = $this->updateBody(subject: $subject, resolved: $target);
		if ($data instanceof JSONResponse) {
			return $data;
		}

		return $this->writeUpdate(subject: $subject, resolved: $target, object: ['register' => $register, 'schema' => $schema, 'id' => $id], data: $data);
	}//end update()

	/**
	 * The update body: the action's whitelist without file fields, with the
	 * declared transition set, or the 403 when a reference in it is not the
	 * subject's to name.
	 *
	 * @param array<string, mixed> $subject  The resolved subject.
	 * @param array<string, mixed> $resolved What updateTarget() resolved: match, action and scopeValue.
	 *
	 * @return array<string, mixed>|JSONResponse
	 */
	private function updateBody(array $subject, array $resolved): array|JSONResponse {
		['match' => $match, 'action' => $action] = $resolved;

		$data = $this->withoutFileFields(action: $action, data: $this->whitelist(fields: (array)($action['fields'] ?? [])));

		$data = $this->withTransitionSet(action: $action, data: $data);

		$refused = $this->crossRefRefusal(subject: $subject, app: $match['app'], action: $action, data: $data);
		if ($refused !== null) {
			return $refused;
		}

		return $data;
	}//end updateBody()

	/**
	 * The 403 for an update body that names another party's object, or null.
	 *
	 * @param array<string, mixed> $subject The resolved subject.
	 * @param string               $app     The matched app.
	 * @param array<string, mixed> $action  The update action.
	 * @param array<string, mixed> $data    The update body.
	 *
	 * @return JSONResponse|null
	 */
	private function crossRefRefusal(array $subject, string $app, array $action, array $data): JSONResponse|null {
		// The same guard as on create, for the same reason: an update body can
		// name another party's object just as a create body can.
		$refused = $this->crossRefGuard()->refusedField(
			action: $action,
			data: $data,
			subject: $subject,
			app: $app
		);
		if ($refused !== '') {
			return new JSONResponse(
				['error' => 'cross_ref_refused', 'field' => $refused],
				Http::STATUS_FORBIDDEN
			);
		}

		return null;
	}//end crossRefRefusal()

	/**
	 * Write the update, audit it and dispatch the status-changed notification.
	 *
	 * @param array<string, mixed>                                $subject  The resolved subject.
	 * @param array<string, mixed>                                $resolved What updateTarget() resolved: match, action and scopeValue.
	 * @param array{register: string, schema: string, id: string} $object   The object updated.
	 * @param array<string, mixed>                                $data     The update body.
	 *
	 * @return JSONResponse
	 */
	private function writeUpdate(array $subject, array $resolved, array $object, array $data): JSONResponse {
		$updated = $this->scopedUpdate(subject: $subject, resolved: $resolved, object: $object, data: $data);
		if ($updated instanceof JSONResponse) {
			return $updated;
		}

		$this->recordUpdate(subject: $subject, object: $object);

		// Portal-notifications-dispatch: the update ALREADY succeeded above —
		// this is a fail-safe follow-on (dispatch() never throws), never a
		// gate. The matched app's manifest opts in per rule key, so a plain
		// (non-status) update action that declares no `status.changed` key
		// simply enqueues nothing.
		$this->notificationDispatch->dispatch(
			ruleKey: NotificationDispatchServiceInterface::RULE_STATUS_CHANGED,
			appId: $resolved['match']['app'],
			subject: $subject
		);

		return new JSONResponse(['object' => $updated]);
	}//end writeUpdate()

	/**
	 * Write the update body through the scoped writer.
	 *
	 * @param array<string, mixed>                                $subject  The resolved subject.
	 * @param array<string, mixed>                                $resolved What updateTarget() resolved: match, action and scopeValue.
	 * @param array{register: string, schema: string, id: string} $object   The object updated.
	 * @param array<string, mixed>                                $data     The update body.
	 *
	 * @return array<string, mixed>|JSONResponse
	 */
	private function scopedUpdate(array $subject, array $resolved, array $object, array $data): array|JSONResponse {
		['action' => $action, 'scopeValue' => $scopeValue] = $resolved;
		return $this->writeScoped(
			scope: [
				'register'     => $object['register'],
				'schema'       => $object['schema'],
				'scopeField'   => (string)($action['scopeField'] ?? 'subjectRef'),
				'subjectRef'   => $scopeValue,
				'organisation' => (string)($subject['organisation'] ?? ''),
			],
			id: $object['id'],
			data: $data,
			context: 'update'
		);
	}//end scopedUpdate()

	/**
	 * Audit an update that succeeded.
	 *
	 * @param array<string, mixed>                                $subject The resolved subject.
	 * @param array{register: string, schema: string, id: string} $object  The object updated.
	 *
	 * @return void
	 */
	private function recordUpdate(array $subject, array $object): void {
		$this->auditor->record(
			verb: 'update',
			fact: [
				'subjectRef' => (string)($subject['subjectRef'] ?? ''),
				'organisation' => (string)($subject['organisation'] ?? ''),
				'register' => $object['register'],
				'schema' => $object['schema'],
				'id' => $object['id'],
				'jti' => (string)($subject['jti'] ?? ''),
			],
		);
	}//end recordUpdate()

	/**
	 * The update action the subject may run on this collection and the
	 * ownership scope value it writes under, or the 403/404 refusal.
	 *
	 * @param array<string,mixed> $subject  The session subject.
	 * @param string              $register The register.
	 * @param string              $schema   The schema.
	 *
	 * @return array{match: array<string,mixed>, action: array<string,mixed>, scopeValue: string}|JSONResponse
	 */
	private function updateTarget(array $subject, string $register, string $schema): array|JSONResponse {
		$actionId = (string)$this->request->getParam('action', '');
		$match = $this->authorisedUpdateAction(subject: $subject, register: $register, schema: $schema, actionId: $actionId);
		if ($match === null) {
			return new JSONResponse(['error' => 'forbidden'], Http::STATUS_FORBIDDEN);
		}

		$action = $match['action'];

		// Defense in depth (contract v2, A3): re-check the matched action's
		// minTrust — 403 before any OpenRegister write.
		if ((new SessionTrust())->trustSatisfies(($subject['trust'] ?? ''), ($action['minTrust'] ?? null)) === false) {
			return new JSONResponse(['error' => 'forbidden'], Http::STATUS_FORBIDDEN);
		}

		// Resolve the OWNERSHIP scope value the SAME way the read path does: a
		// declared `scopeClaim` resolves server-side from the subject's
		// portalAccount, else it is the subjectRef. This lets a transition run on
		// a claim-scoped collection (e.g. a manager approving timesheets scoped
		// by their costCenter claim) while still re-verifying ownership by the
		// resolved value. A declared claim that cannot resolve → 404, no write.
		$scopeValue = $this->reader->resolveScopeValue(
			scopeClaim: (string)($action['scopeClaim'] ?? ''),
			contributingApp: $match['app'],
			subject: $subject
		);
		if ($scopeValue === null || $scopeValue === '') {
			return new JSONResponse(['error' => 'not_found'], Http::STATUS_NOT_FOUND);
		}

		return ['match' => $match, 'action' => $action, 'scopeValue' => $scopeValue];
	}//end updateTarget()

	/**
	 * Find a `type: update` action for (register, schema) in the subject's
	 * contributions, or null when the subject is not entitled to update there.
	 *
	 * @param array<string, mixed> $subject The resolved subject.
	 * @param string $register The requested register.
	 * @param string $schema The requested schema.
	 * @param string $actionId Optional action id to match exactly
	 *                         (`?action=`); empty = first update action.
	 *
	 * @return array{action: array<string, mixed>, app: string}|null The matched
	 *                                                               action and its contributing app (the
	 *                                                               scopeClaim namespace), or null.
	 *
	 * @spec openspec/changes/archive/2026-09-07-portal-scoped-crud/tasks.md#T3
	 */
	private function authorisedUpdateAction(array $subject, string $register, string $schema, string $actionId = ''): ?array {
		$aggregate = $this->registry->aggregateFor($subject);
		foreach (($aggregate['contributions'] ?? []) as $contribution) {
			foreach (($contribution['actions'] ?? []) as $action) {
				if ($this->isUpdateAction(action: $action, wanted: ['register' => $register, 'schema' => $schema, 'id' => $actionId]) === true) {
					return ['action' => $action, 'app' => (string)($contribution['app'] ?? '')];
				}
			}
		}

		return null;
	}//end authorisedUpdateAction()

	/**
	 * Whether a contributed action is the update action asked for.
	 *
	 * When the caller names an action (`?action=`), it matches exactly, so a
	 * specific status transition (e.g. `closeExample` with its server-enforced
	 * `set`) is applied, not just the first update action for the schema. No
	 * `actionId` keeps the v1 behaviour.
	 *
	 * @param array<string, mixed>                              $action The contributed action.
	 * @param array{register: string, schema: string, id: string} $wanted The requested register and schema,
	 *                                                                    and an optional action id to match exactly.
	 *
	 * @return bool
	 */
	private function isUpdateAction(array $action, array $wanted): bool {
		if (($action['type'] ?? '') !== 'update'
			|| ($action['register'] ?? '') !== $wanted['register']
			|| ($action['schema'] ?? '') !== $wanted['schema']
		) {
			return false;
		}

		return $wanted['id'] === '' || (string)($action['id'] ?? '') === $wanted['id'];
	}//end isUpdateAction()

	/**
	 * Read the request body and keep only the whitelisted fields.
	 *
	 * `claims` is server-managed (contract v2, A4) and is dropped here even if
	 * a contribution mistakenly whitelists it — a client-supplied claim map
	 * must never reach an OpenRegister write.
	 *
	 * @param array<int, string> $fields The permitted field names.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/changes/archive/2026-09-07-contract-v2/tasks.md#T5
	 */
	private function whitelist(array $fields): array {
		$data = [];
		foreach ($fields as $field) {
			if ($field === 'claims') {
				continue;
			}

			$value = $this->request->getParam($field);
			if ($value !== null) {
				$data[$field] = $value;
			}
		}

		return $data;
	}//end whitelist()

	/**
	 * Remove every declared file field from a write body.
	 *
	 * A file field (`fieldConfigs.<field>.type: file`) holds references to
	 * files in the object's own folder, and only the scoped field upload
	 * writes it, with a reference portaliq produced itself. A value typed into
	 * a create or update body could name any file, including another
	 * person's, so it never reaches the writer.
	 *
	 * @param array<string, mixed> $action The matched action (normalised).
	 * @param array<string, mixed> $data The whitelisted body.
	 *
	 * @return array<string, mixed> The body without file fields.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-file-field-must-never-be-written-from-a-request-body
	 */
	private function withoutFileFields(array $action, array $data): array {
		foreach ((array)($action['fieldConfigs'] ?? []) as $field => $config) {
			if (is_array($config) === true && ($config['type'] ?? null) === FileFieldConfigNormaliserInterface::TYPE_FILE) {
				unset($data[$field]);
			}
		}

		return $data;
	}//end withoutFileFields()

	/**
	 * Extract a saved row's identifier (`id`/`uuid`, flat or in `@self`) for
	 * the audit trail's target id — the same identifier candidates every
	 * other reader/writer in this app checks.
	 *
	 * @param array<string, mixed> $row The saved/normalised row.
	 *
	 * @return string The identifier, or '' when the row carries none.
	 *
	 * @spec openspec/changes/archive/2026-07-24-portal-session-hardening-v2/tasks.md#T09
	 */
	private function extractId(array $row): string {
		return $this->rowIdentifier->idFor(row: $row, fallback: '');
	}//end extractId()

	/**
	 * Forward a declared endpoint action server-to-server (contract v2, A6).
	 *
	 * Authorises against the subject's OWN aggregated (already trust-filtered)
	 * manifest: the contribution for {appId} must declare an action with
	 * {actionId}, a non-empty instance-local endpoint path, and an allowed
	 * method, and its minTrust is re-checked — otherwise 403 with NO outbound
	 * request. The forward attaches a short-lived signed `X-Portal-Subject`
	 * assertion; the client's own Authorization header is NEVER forwarded, and
	 * full http(s) URLs are rejected (SSRF guard). The domain app's status and
	 * JSON body are relayed as-is; transport failure yields 502.
	 *
	 * When the matched action declares `type: create` and the domain endpoint
	 * relays a 2xx status, `SubmissionReceiptService::record()` fires the SAME
	 * WMEBV ontvangstbevestiging + proof-log follow-on as the direct create()
	 * path (wmebv-submission-receipts) — rebuilding the whitelisted field map
	 * from `$action['fields']` the SAME way whitelist() does, never the raw
	 * relayed body. Fail-safe; never affects this response.
	 *
	 * @param string $appId The contributing app the action belongs to.
	 * @param string $actionId The declared action id.
	 *
	 * @return JSONResponse The relayed response, or 401 / 403 / 422 (files that do not fit) / 502.
	 *
	 * @spec openspec/changes/archive/2026-09-07-contract-v2/tasks.md#T8
	 * @spec openspec/changes/an-endpoint-form-may-carry-files/specs/portal-contribution-contract/spec.md#requirement-an-endpoint-form-may-carry-the-files-the-resident-adds
	 * @spec openspec/changes/archive/2026-07-24-portal-session-hardening-v2/tasks.md#T09
	 * @spec openspec/specs/supplier-portal/spec.md#automatic-ontvangstbevestiging-on-a-successful-create-action
	 * @spec openspec/specs/supplier-portal/spec.md#manifest-notification-rule-keys-drive-an-out-of-band-email
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-an-endpoint-action-must-be-able-to-receive-the-subjects-scope-from-the-server
	 * @spec openspec/specs/supplier-portal/spec.md#requirement-a-proof-log-record-names-the-submitted-action-as-the-resident-read-it
	 *
	 * @SuppressWarnings(PHPMD.CyclomaticComplexity) -- the audit fact-record
	 * (portal-session-hardening-v2), the WMEBV receipt follow-on
	 * (wmebv-submission-receipts), and the notification dispatch follow-on
	 * (portal-notifications-dispatch) all hang off this ONE authorised-forward
	 * handler by design — each is a single fail-safe branch guarding a
	 * distinct compliance duty; splitting them would separate three
	 * side-effects of the SAME forward from the single 403 gate above them.
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 60, period: 60)]
	public function action(string $appId, string $actionId): JSONResponse {
		$subject = $this->subject();
		if ($subject === null) {
			return new JSONResponse(['authenticated' => false], Http::STATUS_UNAUTHORIZED);
		}

		$action = $this->authorisedEndpointAction(subject: $subject, appId: $appId, actionId: $actionId);
		if ($action === null) {
			return new JSONResponse(['error' => 'forbidden'], Http::STATUS_FORBIDDEN);
		}

		// The files an endpoint form lets the resident add, and the values of
		// fields that take their options from a collection, checked before the
		// audit and the forward (an-endpoint-form-may-carry-files,
		// action-field-options-from-collection).
		$files = $this->checkedForm(subject: $subject, action: $action);
		if ($files instanceof JSONResponse) {
			return $files;
		}

		$scoped = $this->preparedForward(subject: $subject, action: $action, appId: $appId, actionId: $actionId);
		if ($scoped instanceof JSONResponse) {
			return $scoped;
		}

		$scoped['files'] = $files;

		return $this->forwardAndAnswer(subject: $subject, action: $action, scoped: $scoped, target: ['appId' => $appId, 'actionId' => $actionId]);
	}//end action()

	/**
	 * The files an endpoint form carries, or the 422 for a file error or for
	 * a value outside the options a field offers.
	 *
	 * @param array<string, mixed> $subject The resolved subject.
	 * @param array<string, mixed> $action  The authorised endpoint action.
	 *
	 * @return array<int, mixed>|JSONResponse The files, or the refusal.
	 *
	 * @spec openspec/changes/action-field-options-from-collection/specs/portal-contribution-contract/spec.md#requirement-an-action-field-may-take-its-options-from-a-collection-the-subject-reads
	 */
	private function checkedForm(array $subject, array $action): array|JSONResponse {
		$files = (new RowActionFiles())->collect(action: $action, request: $this->request);
		if ($files['error'] !== null) {
			return new JSONResponse(['error' => $files['error']], Http::STATUS_UNPROCESSABLE_ENTITY);
		}

		$notOffered = $this->optionRefusal(subject: $subject, action: $action);
		if ($notOffered !== null) {
			return $notOffered;
		}

		return $files['files'];
	}//end checkedForm()

	/**
	 * The forwarded body after whitelisting and server-side scoping, or the
	 * refusal that stops the forward; an authorised forward is audited here.
	 *
	 * @param array<string, mixed> $subject  The resolved subject.
	 * @param array<string, mixed> $action   The authorised endpoint action.
	 * @param string               $appId    The requested contributing app.
	 * @param string               $actionId The requested action id.
	 *
	 * @return array<string, mixed>|JSONResponse The scoped `body` and `scopeValue`, or the refusal.
	 */
	private function preparedForward(array $subject, array $action, string $appId, string $actionId): array|JSONResponse {
		$whitelisted = $this->declaredWhitelist(action: $action);

		// A declared `subjectField` (portal-take-assessment) receives the
		// subject's resolved scope from the server, over any client value, and
		// a declared `scopeClaim` rides server-resolved inside the signed
		// assertion (case-actions-sign-a-document D3). Either one that does
		// not resolve stops the forward before it is audited or made.
		// The action's required fields (REQ-SMF-024) are checked on that same
		// body: an unresolved scope is 403, an empty required field 400, and
		// either stops the forward before it is audited or made.
		$scoped = (new ActionScopeResolver(reader: $this->reader))
			->prepare(action: $action, subject: $subject, appId: $appId, body: $whitelisted);
		$refused = $this->requiredFieldsGuard->forwardRefusal(action: $action, scoped: $scoped, declaresFields: $whitelisted !== null);
		if ($refused !== null || $scoped === null) {
			// The guard already answers an unresolved scope with 403; the
			// second test only tells the analysers the body is there.
			return $refused ?? new JSONResponse(['error' => 'forbidden'], Http::STATUS_FORBIDDEN);
		}

		$this->recordForward(subject: $subject, appId: $appId, actionId: $actionId);

		return $scoped;
	}//end preparedForward()

	/**
	 * The forwarded body a declared `fields` whitelist rebuilds, or null.
	 *
	 * @param array<string, mixed> $action The authorised endpoint action.
	 *
	 * @return array<string, mixed>|null
	 */
	private function declaredWhitelist(array $action): array|null {
		// A declared `fields` whitelist rebuilds the forwarded body server-side
		// from ONLY those request params; an action that declares none relays
		// the raw request body as-is (contract v2, A6).
		$whitelisted = null;
		if (array_key_exists('fields', $action) === true) {
			$whitelisted = $this->whitelist(fields: $this->declaredFields(action: $action));
		}

		return $whitelisted;
	}//end declaredWhitelist()

	/**
	 * The fields an endpoint action declares, with the field it takes a task's
	 * uuid in (`taskField`) when it names one. The task page presets that field
	 * when it opens the action from a task; left off the whitelist it never
	 * reached the app, which then refused the completion ("taskId is
	 * required"). The app checks the uuid against the task's own party.
	 *
	 * @param array<string, mixed> $action The endpoint action.
	 *
	 * @return array<int, mixed> The fields to keep.
	 *
	 * @spec openspec/changes/archive/2026-12-02-a-task-opens-the-app-action-that-completes-it/specs/site-portal-parity/spec.md#requirement-a-task-that-names-its-app-action-must-open-that-action
	 */
	private function declaredFields(array $action): array {
		$fields    = (array)$action['fields'];
		$taskField = ($action['taskField'] ?? null);
		if (is_string($taskField) === true && $taskField !== '' && in_array($taskField, $fields, true) === false) {
			$fields[] = $taskField;
		}

		return $fields;
	}//end declaredFields()

	/**
	 * Audit an authorised forward.
	 *
	 * @param array<string, mixed> $subject  The resolved subject.
	 * @param string               $appId    The requested contributing app.
	 * @param string               $actionId The requested action id.
	 *
	 * @return void
	 */
	private function recordForward(array $subject, string $appId, string $actionId): void {
		// Recorded once the forward is AUTHORISED — regardless of the domain
		// app's own response status or a transport failure below — because the
		// fact being audited is "the subject invoked this forward", not
		// whether the downstream call happened to succeed. `register`/`schema`
		// have no natural analogue for a forward, so the appId/actionId ride
		// in their place (design.md).
		$this->auditor->record(
			verb: 'forward',
			fact: [
				'subjectRef' => (string)($subject['subjectRef'] ?? ''),
				'organisation' => (string)($subject['organisation'] ?? ''),
				'register' => $appId,
				'schema' => $actionId,
				'id' => '',
				'jti' => (string)($subject['jti'] ?? ''),
			],
		);
	}//end recordForward()

	/**
	 * Forward the action and relay the domain app's answer.
	 *
	 * @param array<string, mixed>                   $subject The resolved subject.
	 * @param array<string, mixed>                   $action  The authorised endpoint action.
	 * @param array<string, mixed>                   $scoped  The scoped `body` and `scopeValue`, and the checked `files`.
	 * @param array{appId: string, actionId: string} $target  The requested app and action id.
	 *
	 * @return JSONResponse
	 *
	 * @spec openspec/changes/endpoint-forward-draft-schema/tasks.md#T3
	 * @spec openspec/changes/an-endpoint-form-may-carry-files/specs/portal-contribution-contract/spec.md#requirement-an-endpoint-form-may-carry-the-files-the-resident-adds
	 */
	private function forwardAndAnswer(array $subject, array $action, array $scoped, array $target): JSONResponse {
		$response = $this->forwarded(subject: $subject, action: $action, scoped: $scoped);
		if ($response === null) {
			// Transport failure: 502, or 504 when the app did not answer in
			// time (action-forward-survives-a-slow-answer).
			return $this->forwarder->failureResponse();
		}

		$decoded = $this->forwarder->decodeBody(response: $response);
		$status  = $response->getStatusCode();
		$this->afterForward(subject: $subject, action: $action, status: $status, target: $target);

		return $this->forwardAnswer(action: $action, decoded: $decoded, status: $status);
	}//end forwardAndAnswer()

	/**
	 * Forward the scoped body of an action to its domain app.
	 *
	 * @param array<string, mixed> $subject The subject.
	 * @param array<string, mixed> $action  The action.
	 * @param array<string, mixed> $scoped  The whitelisted body, the scope value and any checked files.
	 *
	 * @return IResponse|null The domain app's response, or null on transport failure.
	 */
	private function forwarded(array $subject, array $action, array $scoped): ?IResponse {
		return $this->forwarder->forward(
			action: $action,
			subject: $subject,
			whitelisted: $scoped['body'],
			scopeValue: $scoped['scopeValue'],
			files: ($scoped['files'] ?? [])
		);
	}//end forwarded()

	/**
	 * The fail-safe follow-ons of an accepted forward: the submission receipt and the discarded draft.
	 *
	 * @param array<string, mixed> $subject The subject.
	 * @param array<string, mixed> $action  The action.
	 * @param int                  $status  The domain app's status code.
	 * @param array<string, mixed> $target  The register, schema and id the action wrote.
	 *
	 * @return void
	 */
	private function afterForward(array $subject, array $action, int $status, array $target): void {
		if ($status < 200 || $status >= 300) {
			return;
		}

		// WMEBV (wmebv-submission-receipts) — the create branch of action():
		// the domain endpoint is authoritative and has already succeeded (2xx)
		// by the time this fires; fail-safe follow-on only, never a gate.
		if (($action['type'] ?? '') === 'create' && $this->writesReceipt(action: $action) === true) {
			$this->recordReceipt(subject: $subject, action: $action, target: $target);
		}

		// The endpoint took the final body: the draft kept elsewhere is done
		// (endpoint-forward-draft-schema). Fail-safe, never a gate.
		$this->discardForwardedDraft(subject: $subject, action: $action);
	}//end afterForward()

	/**
	 * The answer to a forwarded action: the domain app's body and status, kept out of every cache for a sensitive action.
	 *
	 * @param array<string, mixed> $action  The action.
	 * @param array<mixed>         $decoded The decoded body.
	 * @param int                  $status  The domain app's status code.
	 *
	 * @return JSONResponse
	 */
	private function forwardAnswer(array $action, array $decoded, int $status): JSONResponse {
		$answer = new JSONResponse($decoded, $status);
		if (SensitiveActionKeys::isSensitive(action: $action) === true) {
			// A value shown once is kept by no cache on the way (keepiq portal-handover).
			$answer->addHeader('Cache-Control', 'no-store, max-age=0');
			$answer->addHeader('Pragma', 'no-cache');
		}

		return $answer;
	}//end forwardAnswer()

	/**
	 * Discard the subject's draft of an endpoint action that keeps its draft
	 * on a declared `draftSchema`, once the endpoint accepted the final body.
	 *
	 * A draft that cannot be found or discarded stays until its retention
	 * ends; the answer to the resident never changes.
	 *
	 * @param array<string, mixed> $subject The subject.
	 * @param array<string, mixed> $action  The endpoint action.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/endpoint-forward-draft-schema/tasks.md#T3
	 */
	private function discardForwardedDraft(array $subject, array $action): void {
		if ($this->drafts === null || $this->destinations === null
			|| (new EndpointDraftSchema())->keepsDraftElsewhere(action: $action) === false
		) {
			return;
		}

		$subjectRef = (string)($subject['subjectRef'] ?? '');
		$draft      = $this->liveDraftOf(action: $action, subjectRef: $subjectRef);
		if ($draft === null) {
			return;
		}

		try {
			$this->destinations->discardDraft(
				destination: $this->drafts->destinationOf(action: $action),
				subjectRef: $subjectRef,
				draftId: (string)$draft['id']
			);
		} catch (\Throwable) {
			// Kept until its retention ends.
			return;
		}
	}//end discardForwardedDraft()

	/**
	 * Whether a successful create of this action writes the receipt message
	 * and its proof-log record. Every create does, unless its declaration
	 * says `receipt: false`: a booking or a pupil's hand-in is no submission
	 * to a government body, and its own record is the proof. Anything but
	 * the boolean false keeps the receipt.
	 *
	 * @param array<string, mixed> $action The matched create action.
	 *
	 * @return bool
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-create-action-may-write-no-receipt
	 */
	private function writesReceipt(array $action): bool {
		return ($action['receipt'] ?? true) !== false;
	}//end writesReceipt()

	/**
	 * Record the submission receipt of a create forward that succeeded.
	 *
	 * @param array<string, mixed>                   $subject The resolved subject.
	 * @param array<string, mixed>                   $action  The authorised endpoint action.
	 * @param array{appId: string, actionId: string} $target  The requested app and action id.
	 *
	 * @return void
	 */
	private function recordReceipt(array $subject, array $action, array $target): void {
		$this->receiptService->record(
			subjectRef: (string)($subject['subjectRef'] ?? ''),
			organisation: (string)($subject['organisation'] ?? ''),
			appId: $target['appId'],
			actionId: $target['actionId'],
			whitelistedData: $this->whitelist(fields: (array)($action['fields'] ?? [])),
			audience: (string)($subject['audience'] ?? ''),
			actionTitle: ($action['label'] ?? '')
		);
	}//end recordReceipt()

	/**
	 * Find an authorised endpoint action {appId, actionId} in the subject's
	 * OWN aggregated manifest, or null (fail-closed 403, no outbound call).
	 *
	 * Requirements (contract v2, A6): the action id matches, the endpoint is a
	 * non-empty INSTANCE-LOCAL absolute path (starts with `/`, no scheme, no
	 * protocol-relative `//` — SSRF guard), the method is allowed, and the
	 * entry's minTrust is satisfied (defense in depth on top of the
	 * trust-filtered aggregate).
	 *
	 * @param array<string, mixed> $subject The resolved subject.
	 * @param string $appId The requested contributing app.
	 * @param string $actionId The requested action id.
	 *
	 * @return array<string, mixed>|null
	 */
	private function authorisedEndpointAction(array $subject, string $appId, string $actionId): ?array {
		$aggregate = $this->registry->aggregateFor($subject);
		foreach (($aggregate['contributions'] ?? []) as $contribution) {
			if (($contribution['app'] ?? '') !== $appId) {
				continue;
			}

			foreach (($contribution['actions'] ?? []) as $action) {
				if (($action['id'] ?? '') !== $actionId) {
					continue;
				}

				if ($this->isForwardableAction(action: $action, subject: $subject) === false) {
					return null;
				}

				return $action;
			}//end foreach

			return null;
		}//end foreach

		return null;
	}//end authorisedEndpointAction()

	/**
	 * Whether a matched action is safe to forward: non-empty INSTANCE-LOCAL
	 * endpoint path (SSRF guard: no scheme, no protocol-relative `//`), an
	 * allowed method, and satisfied minTrust — all fail-closed.
	 *
	 * @param array<string, mixed> $action The matched action declaration.
	 * @param array<string, mixed> $subject The resolved subject.
	 *
	 * @return bool
	 */
	private function isForwardableAction(array $action, array $subject): bool {
		// An action that asks a client role is forwarded only row-scoped,
		// where PortalRowActionController proves the role (REQ-CSA-001).
		if (array_key_exists('clientRole', $action) === true
			|| $this->isLocalEndpoint(endpoint: ($action['endpoint'] ?? null)) === false
		) {
			return false;
		}

		$method = strtoupper((string)($action['method'] ?? 'POST'));
		if (in_array($method, self::ALLOWED_METHODS, true) === false) {
			return false;
		}

		return (new SessionTrust())->trustSatisfies(($subject['trust'] ?? ''), ($action['minTrust'] ?? null));
	}//end isForwardableAction()

	/**
	 * Whether an endpoint is a non-empty instance-local absolute path. SSRF
	 * guard: full http(s):// URLs and protocol-relative // paths are rejected.
	 *
	 * @param mixed $endpoint The declared endpoint.
	 *
	 * @return bool
	 */
	private function isLocalEndpoint(mixed $endpoint): bool {
		return is_string($endpoint) === true
			&& $endpoint !== ''
			&& str_starts_with($endpoint, '/') === true
			&& str_starts_with($endpoint, '//') === false
			&& str_contains($endpoint, '://') === false;
	}//end isLocalEndpoint()

	/**
	 * Report `exportPdf` on a collection only when OpenRegister's rows renderer is there,
	 * so the button is never shown for an export that can only answer 503.
	 *
	 * @param array<string, mixed> $aggregate The subject's aggregate.
	 *
	 * @return array<string, mixed> The aggregate.
	 *
	 * @spec openspec/changes/archive/2026-10-09-cases-export-own-data-pdf/tasks.md#t01
	 */
	private function withExportAvailability(array $aggregate): array {
		if ($this->pdf?->available() === true) {
			return $aggregate;
		}

		foreach ((array)($aggregate['contributions'] ?? []) as $i => $contribution) {
			foreach ($this->pdfExportKeys(contribution: $contribution) as $j) {
				$aggregate['contributions'][$i]['collections'][$j]['exportPdf'] = false;
			}
		}

		return $aggregate;
	}//end withExportAvailability()

	/**
	 * The keys of a contribution's collections that declare `exportPdf`.
	 *
	 * @param mixed $contribution The contribution.
	 *
	 * @return array<int, int|string>
	 */
	private function pdfExportKeys(mixed $contribution): array {
		$keys = [];
		foreach ((array)($contribution['collections'] ?? []) as $j => $collection) {
			if (is_array($collection) === true && array_key_exists('exportPdf', $collection) === true) {
				$keys[] = $j;
			}
		}

		return $keys;
	}//end pdfExportKeys()

	/**
	 * Download the subject's own list as a PDF: the same authorisation and the same
	 * scoped read as `collection()`, projected to the columns the screen shows.
	 *
	 * @param string $register The register of the collection.
	 * @param string $schema The schema of the collection.
	 *
	 * @return Response The PDF, or 401 / 403 / 404 / 400 / 502 / 503.
	 *
	 * @spec openspec/changes/archive/2026-10-09-cases-export-own-data-pdf/tasks.md#t02
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 10, period: 60)]
	public function exportCollectionPdf(string $register, string $schema): Response {
		$subject = $this->subject();
		if ($subject === null) {
			return new JSONResponse(['authenticated' => false], Http::STATUS_UNAUTHORIZED);
		}

		$match = $this->trustedCollection(subject: $subject, target: ['register' => $register, 'schema' => $schema]);
		if ($match === null) {
			return new JSONResponse(['error' => 'forbidden'], Http::STATUS_FORBIDDEN);
		}

		return $this->collectionPdf(subject: $subject, own: $match, register: $register, schema: $schema);
	}//end exportCollectionPdf()

	/**
	 * The PDF of a collection the subject may read, when it declares `exportPdf`.
	 *
	 * @param array<string, mixed>                                 $subject  The resolved subject.
	 * @param array{collection: array<string, mixed>, app: string} $own      The subject's own collection.
	 * @param string                                               $register The register of the collection.
	 * @param string                                               $schema   The schema of the collection.
	 *
	 * @return Response The PDF, or 404 / 400 / 502 / 503.
	 *
	 * @spec openspec/changes/archive/2026-10-09-cases-export-own-data-pdf/tasks.md#t02
	 */
	private function collectionPdf(array $subject, array $own, string $register, string $schema): Response {
		$collection = $own['collection'];
		if (($collection['exportPdf'] ?? false) !== true) {
			return new JSONResponse(['error' => 'not_found'], Http::STATUS_NOT_FOUND);
		}

		$columns = ($this->pdf?->listColumns(collection: $collection) ?? []);
		$rows    = $this->screenRows(subject: $subject, match: $own, register: $register, schema: $schema);

		return $this->pdfResponse(
			subject: $subject,
			collection: $collection,
			columns: $columns,
			rows: $rows,
			target: ['register' => $register, 'schema' => $schema, 'id' => (string)($collection['id'] ?? '')]
		);
	}//end collectionPdf()

	/**
	 * Download one of the subject's own records as a PDF: the same authorisation and
	 * scoped read as `object()`. A foreign or missing record is one 404.
	 *
	 * @param string $register The register of the collection.
	 * @param string $schema The schema of the collection.
	 * @param string $id The object id (never trusted; ownership re-checked server-side).
	 *
	 * @return Response The PDF, or 401 / 403 / 404 / 400 / 502 / 503.
	 *
	 * @spec openspec/changes/archive/2026-10-09-cases-export-own-data-pdf/tasks.md#t03
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 10, period: 60)]
	public function exportObjectPdf(string $register, string $schema, string $id): Response {
		$subject = $this->subject();
		if ($subject === null) {
			return new JSONResponse(['authenticated' => false], Http::STATUS_UNAUTHORIZED);
		}

		$match = $this->trustedCollection(subject: $subject, target: ['register' => $register, 'schema' => $schema]);
		if ($match === null) {
			return new JSONResponse(['error' => 'forbidden'], Http::STATUS_FORBIDDEN);
		}

		return $this->objectPdf(subject: $subject, own: $match, target: ['register' => $register, 'schema' => $schema, 'id' => $id]);
	}//end exportObjectPdf()

	/**
	 * The PDF of one record the subject owns; a foreign or missing record, or
	 * a collection without `exportPdf`, is one 404.
	 *
	 * @param array<string, mixed>                                 $subject The resolved subject.
	 * @param array{collection: array<string, mixed>, app: string} $own     The subject's own collection.
	 * @param array{register: string, schema: string, id: string}  $target  The requested record.
	 *
	 * @return Response The PDF, or 404 / 400 / 502 / 503.
	 *
	 * @spec openspec/changes/archive/2026-10-09-cases-export-own-data-pdf/tasks.md#t03
	 */
	private function objectPdf(array $subject, array $own, array $target): Response {
		$collection = $own['collection'];
		$object     = $this->exportableRow(subject: $subject, own: $own, target: $target);
		if ($object === null) {
			return new JSONResponse(['error' => 'not_found'], Http::STATUS_NOT_FOUND);
		}

		return $this->pdfResponse(
			subject: $subject,
			collection: $collection,
			columns: ($this->pdf?->recordColumns(collection: $collection) ?? []),
			rows: [$this->userNames->row(row: $object, collection: $collection)],
			target: $target
		);
	}//end objectPdf()

	/**
	 * The screen row of a record when its collection declares `exportPdf`, else null.
	 *
	 * @param array<string, mixed>                                 $subject The resolved subject.
	 * @param array{collection: array<string, mixed>, app: string} $own     The subject's own collection.
	 * @param array{register: string, schema: string, id: string}  $target  The requested record.
	 *
	 * @return array<string, mixed>|null
	 *
	 * @spec openspec/changes/archive/2026-10-09-cases-export-own-data-pdf/tasks.md#t03
	 */
	private function exportableRow(array $subject, array $own, array $target): array|null {
		$object = null;
		if (($own['collection']['exportPdf'] ?? false) === true) {
			$object = $this->screenRow(subject: $subject, match: $own, register: $target['register'], schema: $target['schema'], id: $target['id']);
		}

		return $object;
	}//end exportableRow()

	/**
	 * Render the rows and answer with the file, or with the reason there is none.
	 *
	 * @param array<string, mixed> $subject The resolved subject.
	 * @param array<string, mixed> $collection The collection.
	 * @param array<int, array<string, mixed>> $columns The columns.
	 * @param array<int, mixed> $rows The rows the screen shows.
	 * @param array{register: string, schema: string, id: string} $target What the audit entry names.
	 *
	 * @return Response The PDF, or 400 (too long) / 502 / 503.
	 *
	 * @spec openspec/changes/archive/2026-10-09-cases-export-own-data-pdf/tasks.md#t04
	 * @spec openspec/changes/archive/2026-10-09-cases-export-own-data-pdf/tasks.md#t05
	 */
	private function pdfResponse(array $subject, array $collection, array $columns, array $rows, array $target): Response {
		if ($this->pdf === null || $this->pdf->available() === false) {
			return new JSONResponse(['error' => 'pdf_unavailable'], Http::STATUS_SERVICE_UNAVAILABLE);
		}

		$bytes = $this->renderedPdf(subject: $subject, collection: $collection, columns: $columns, rows: $rows);
		if ($bytes === PortalPdfExportInterface::TOO_LARGE) {
			return new JSONResponse(['error' => 'too_large'], Http::STATUS_BAD_REQUEST);
		}

		if ($bytes === null) {
			return new JSONResponse(['error' => 'pdf_failed'], Http::STATUS_BAD_GATEWAY);
		}

		$this->auditDownload(subject: $subject, target: $target);

		return new PdfDownloadResponse(bytes: $bytes, name: (string)($collection['label'] ?? 'export'));
	}//end pdfResponse()

	/**
	 * Record that the subject downloaded the row.
	 *
	 * @param array<string, mixed> $subject The resolved subject.
	 * @param array{register: string, schema: string, id: string} $target What the audit entry names.
	 *
	 * @return void
	 */
	private function auditDownload(array $subject, array $target): void {
		$this->auditHook->download(
			subjectRef: (string)($subject['subjectRef'] ?? ''),
			organisation: (string)($subject['organisation'] ?? ''),
			register: $target['register'],
			schema: $target['schema'],
			id: $target['id']
		);
	}//end auditDownload()

	/**
	 * Render the collection's rows as a PDF titled with its label, the organisation and today's date.
	 *
	 * @param array<string, mixed>              $subject    The bearer's subject.
	 * @param array<string, mixed>              $collection The collection.
	 * @param array<int, array<string, string>> $columns    The exported columns.
	 * @param array<int, mixed>                 $rows       The rows.
	 *
	 * @return string|null The PDF bytes, the too-large marker, or null when rendering failed.
	 */
	private function renderedPdf(array $subject, array $collection, array $columns, array $rows): ?string {
		$title = $this->pdf->title(
			label: (string)($collection['label'] ?? ''),
			organisation: (string)($subject['organisation'] ?? ''),
			date: gmdate('Y-m-d')
		);

		return $this->pdf->render(
			title: $title,
			columns: array_map(static fn (array $c): array => ['key' => $c['key'], 'label' => $c['label']], $columns),
			rows: $this->pdf->textRows(columns: $columns, rows: array_values(array_filter($rows, 'is_array')))
		);
	}//end renderedPdf()
	/**
	 * Ask for everything the portal shows this resident, as one zip behind a
	 * link mailed to the account (board zuidwaard/PtAccount, "Alles
	 * downloaden"). Every collection of the subject's own aggregate, except
	 * the public `anonymous` ones, is read through the same screen passes as
	 * its list, so the zip holds nothing the screens do not. The answer never
	 * carries the token: only the mail does.
	 *
	 * @return JSONResponse 202 `{sent: true}`, or 401 / 404 / 409 / 429 / 503.
	 *
	 * @spec openspec/changes/archive/2026-12-05-download-everything-we-hold/tasks.md#1
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 10, period: 600)]
	public function exportAll(): JSONResponse {
		$subject = $this->subject();
		if ($subject === null) {
			return new JSONResponse(['authenticated' => false], Http::STATUS_UNAUTHORIZED);
		}

		if ($this->accountExport === null) {
			return new JSONResponse(['error' => 'not_found'], Http::STATUS_NOT_FOUND);
		}

		// Asked within the hour: refused before anything is read.
		if ($this->accountExport->tooSoon(subject: $subject) === true) {
			return new JSONResponse(['error' => 'too_soon'], Http::STATUS_TOO_MANY_REQUESTS);
		}

		$status = $this->accountExport->request(subject: $subject, parts: $this->exportParts(subject: $subject));

		return match ($status) {
			AccountExportInterface::SENT => new JSONResponse(['sent' => true], Http::STATUS_ACCEPTED),
			AccountExportInterface::TOO_SOON => new JSONResponse(['error' => 'too_soon'], Http::STATUS_TOO_MANY_REQUESTS),
			AccountExportInterface::NO_ADDRESS => new JSONResponse(['error' => 'no_address'], Http::STATUS_CONFLICT),
			default => new JSONResponse(['error' => 'unavailable'], Http::STATUS_SERVICE_UNAVAILABLE),
		};
	}//end exportAll()

	/**
	 * Every collection of the subject's own aggregate with the rows its screen
	 * shows; a collection the session's trust does not reach, or one the app
	 * declares `anonymous` (what the public reads), is left out.
	 *
	 * @param array<string, mixed> $subject The resolved subject.
	 *
	 * @return array<int, array{app: string, collection: string, title: string, rows: array}>
	 *
	 * @spec openspec/changes/archive/2026-12-05-download-everything-we-hold/tasks.md#1
	 */
	private function exportParts(array $subject): array {
		$parts = [];
		foreach (($this->registry->aggregateFor($subject)['contributions'] ?? []) as $contribution) {
			$app = (string)($contribution['app'] ?? '');
			foreach (($contribution['collections'] ?? []) as $collection) {
				$part = $this->exportPart(subject: $subject, app: $app, collection: $collection);
				if ($part !== null) {
					$parts[] = $part;
				}
			}
		}

		return $parts;
	}//end exportParts()

	/**
	 * One collection of the export, or null when it is not the subject's to take.
	 *
	 * @param array<string, mixed> $subject    The resolved subject.
	 * @param string               $app        The contributing app.
	 * @param mixed                $collection The declared collection.
	 *
	 * @return array{app: string, collection: string, title: string, rows: array}|null
	 */
	private function exportPart(array $subject, string $app, mixed $collection): ?array {
		$target = self::exportTarget(subject: $subject, collection: $collection);
		if ($target === null) {
			return null;
		}

		[$register, $schema] = $target;
		return [
			'app'        => $app,
			'collection' => (string)($collection['id'] ?? $schema),
			'title'      => (string)($collection['label'] ?? $collection['title'] ?? ''),
			'rows'       => $this->screenRows(subject: $subject, match: ['collection' => $collection, 'app' => $app], register: $register, schema: $schema),
		];
	}//end exportPart()

	/**
	 * The register and schema of a collection the subject may take in the
	 * export, or null: an anonymous collection, one without a register or
	 * schema, or one above the session's trust is left out.
	 *
	 * @param array<string, mixed> $subject    The resolved subject.
	 * @param mixed                $collection The declared collection.
	 *
	 * @return array{string, string}|null The register and the schema.
	 */
	private static function exportTarget(array $subject, mixed $collection): ?array {
		if (is_array($collection) === false || ($collection['anonymous'] ?? false) === true) {
			return null;
		}

		$target = [(string)($collection['register'] ?? ''), (string)($collection['schema'] ?? '')];
		if (in_array('', $target, true) === true) {
			return null;
		}

		if ((new SessionTrust())->trustSatisfies(($subject['trust'] ?? ''), ($collection['minTrust'] ?? null)) === false) {
			return null;
		}

		return $target;
	}//end exportTarget()

	/**
	 * The zip behind a mailed link, once, to a session of the resident who
	 * asked. An unknown, expired, used or foreign token is one 404.
	 *
	 * @param string $token The token from the link.
	 *
	 * @return Response The zip, or 401 / 404.
	 *
	 * @spec openspec/changes/archive/2026-12-05-download-everything-we-hold/tasks.md#1
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 20, period: 600)]
	public function downloadExport(string $token): Response {
		$subject = $this->subject();
		if ($subject === null) {
			return new JSONResponse(['authenticated' => false], Http::STATUS_UNAUTHORIZED);
		}

		$bytes = $this->accountExport?->take(subject: $subject, token: $token);
		if ($bytes === null) {
			return new JSONResponse(['error' => 'not_found'], Http::STATUS_NOT_FOUND);
		}

		return new DataDownloadResponse($bytes, 'export-' . gmdate('Y-m-d') . '.zip', 'application/zip');
	}//end downloadExport()
}//end class
