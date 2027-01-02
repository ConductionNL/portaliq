<?php

/**
 * Portaliq Citizen Case Controller
 *
 * The three acts a citizen may perform on their own case: correct an answer
 * they already gave, add the document that was missing, and read what the case
 * app calls the status in public. The task answer is the fourth act and lives
 * in PortalTaskProxyController, because a task is delivered and returned
 * through the task seam, not through the case row.
 *
 * The acts are separate on purpose (D2). An amendment, a document and a task
 * answer look alike to a database and nothing alike to a citizen or to the
 * law, so each has its own route, its own refusal and its own event.
 *
 * Nothing here decides what may be written. The writable set is resolved from
 * the case type on every request, and a write to a field outside it is refused
 * with the same sentence the citizen was shown.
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
 * @spec openspec/specs/citizen-writes-on-their-own-case/spec.md
 */

declare(strict_types=1);

namespace OCA\Portaliq\Controller;

use OCA\Portaliq\Auth\PortalProtected;
use OCA\Portaliq\Contribution\CitizenWriteActionFinder;
use OCA\Portaliq\Event\PortalClientWriteEvent;
use OCA\Portaliq\Kernel\AppIdentity;
use OCA\Portaliq\Kernel\Contracts\CitizenCaseDocumentsInterface;
use OCA\Portaliq\Kernel\Contracts\CitizenDocumentUploadInterface;
use OCA\Portaliq\Kernel\Contracts\CitizenWritableSetResolverInterface;
use OCA\Portaliq\Kernel\Contracts\CitizenWriteRecorderInterface;
use OCA\Portaliq\Kernel\Contracts\CitizenWriteThrottleInterface;
use OCA\Portaliq\Kernel\Contracts\MandatedCaseReaderInterface;
use OCA\Portaliq\Kernel\Contracts\PortalBranchScopeInterface;
use OCA\Portaliq\Kernel\Contracts\PortalContributionRegistryInterface;
use OCA\Portaliq\Kernel\Contracts\PortalFileReaderInterface;
use OCA\Portaliq\Kernel\Contracts\PortalFileWriterInterface;
use OCA\Portaliq\Kernel\Contracts\PortalObjectReaderInterface;
use OCA\Portaliq\Kernel\Contracts\PortalObjectWriterInterface;
use OCA\Portaliq\Kernel\Contracts\PortalSessionServiceInterface;
use OCA\Portaliq\Kernel\Support\PortalBranchScope;
use OCA\Portaliq\Service\CasePageAnswer;
use OCA\Portaliq\Service\CasePageReaders;
use OCA\Portaliq\Service\FileAttachment;
use OCA\Portaliq\Service\Identity\CaseActingAs;
use OCA\Portaliq\Service\Identity\CaseRefusals;
use OCA\Portaliq\Service\Identity\CaseWriteContext;
use OCA\Portaliq\Service\CaseResultLink;
use OCA\Portaliq\Service\CitizenCaseProjection;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\AnonRateLimit;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\Attribute\PublicPage;
use OCP\AppFramework\Http\JSONResponse;
use OCP\AppFramework\Http\Response;
use OCP\IL10N;
use OCP\IRequest;
use Psr\Log\LoggerInterface;

/**
 * Serves and accepts the writes a citizen may make on their own case.
 *
 * @spec openspec/specs/citizen-writes-on-their-own-case/spec.md
 *
 * @SuppressWarnings(PHPMD.StaticAccess)             -- PortalSessionService::trustSatisfies
 * is the single trust comparator across every portal handler; calling it
 * statically is what keeps the ordering from forking.
 * @SuppressWarnings(PHPMD.ExcessiveParameterList)   -- one dependency per
 * distinct scoped capability (read/write/file/resolve/record/throttle),
 * ADR-022; a facade would hide which boundary each act crosses.
 * @SuppressWarnings(PHPMD.CouplingBetweenObjects)   -- see ExcessiveParameterList.
 */
class CitizenCaseController extends Controller implements PortalProtected {
	/**
	 * Builds the data and events of a write.
	 *
	 * @var CaseWriteData
	 */
	private readonly CaseWriteData $data;

	/**
	 * The refusal responses of a write.
	 *
	 * @var CaseRefusals
	 */
	private readonly CaseRefusals $refusals;

	/**
	 * Resolves the context a write runs in.
	 *
	 * @var CaseWriteContext
	 */
	private readonly CaseWriteContext $writeContext;

	/**
	 * Constructor.
	 *
	 * @param IRequest $request The request.
	 * @param PortalContributionRegistryInterface $registry The contribution aggregator.
	 * @param PortalSessionServiceInterface $session Resolves the subject from the bearer.
	 * @param PortalObjectReaderInterface $reader Subject-scoped OpenRegister reader.
	 * @param PortalObjectWriterInterface $writer Subject-scoped OpenRegister writer.
	 * @param PortalFileReaderInterface $fileReader Lists what is already on the case.
	 * @param PortalFileWriterInterface $fileWriter Adds the citizen's document.
	 * @param CitizenWritableSetResolverInterface $writableSet Reads the case type's flags.
	 * @param CitizenWriteRecorderInterface $recorder Records and announces the write.
	 * @param CitizenWriteThrottleInterface $throttle Counts writes per identity and per case.
	 * @param CitizenDocumentUploadInterface $upload Reads and names the citizen's document.
	 * @param CaseActingAs $acting Works out the mandate and entity a write acts under.
	 * @param IL10N $l10n The sentences a refusal is given with.
	 * @param LoggerInterface $logger Records the cause of a translated failure.
	 * @param CitizenCaseDocumentsInterface $documents Lists and opens the documents on the case.
	 * @param MandatedCaseReaderInterface|null $mandatedCases Reads a case listed under a
	 *                                               mandate (cases-my-cases-page).
	 *                                               Absent opens only own cases.
	 * @param PortalBranchScopeInterface $branches The branch filter of signin-eherkenning-branch.
	 * @param CasePageReaders $pages The result link filter, open questions, create actions and page layout; each optional.
	 */
	public function __construct(
		IRequest $request,
		private readonly PortalContributionRegistryInterface $registry,
		private readonly PortalSessionServiceInterface $session,
		private readonly PortalObjectReaderInterface $reader,
		private readonly PortalObjectWriterInterface $writer,
		private readonly PortalFileReaderInterface $fileReader,
		private readonly PortalFileWriterInterface $fileWriter,
		private readonly CitizenWritableSetResolverInterface $writableSet,
		private readonly CitizenWriteRecorderInterface $recorder,
		private readonly CitizenWriteThrottleInterface $throttle,
		private readonly CitizenDocumentUploadInterface $upload,
		private readonly CaseActingAs $acting,
		private readonly IL10N $l10n,
		private readonly LoggerInterface $logger,
		private readonly CitizenCaseDocumentsInterface $documents,
		private readonly ?MandatedCaseReaderInterface $mandatedCases = null,
		private readonly PortalBranchScopeInterface $branches = new PortalBranchScope(),
		private readonly CasePageReaders $pages = new CasePageReaders(),
	) {
		parent::__construct(appName: AppIdentity::APP_ID, request: $request);
		$this->data     = new CaseWriteData(recorder: $recorder);
		$this->refusals = new CaseRefusals(l10n: $l10n, logger: $logger);
		$this->writeContext = new CaseWriteContext(
			reader: $reader,
			writableSet: $writableSet,
			branches: $branches,
			actions: new CitizenWriteActionFinder(registry: $registry),
			l10n: $l10n,
			refusals: $this->refusals
		);
	}//end __construct()

	/**
	 * The citizen's own case, with the writable set that governs it.
	 *
	 * @param string $register The register the case lives in.
	 * @param string $schema The schema the case lives in.
	 * @param string $id The case id.
	 *
	 * @return JSONResponse The case and its writable set, or a refusal.
	 *
	 * @spec openspec/specs/citizen-writes-on-their-own-case/spec.md
	 * @spec openspec/changes/archive/2026-12-02-competitor-parity-2026-09/tasks.md (17.3)
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 60, period: 60)]
	public function show(string $register, string $schema, string $id): JSONResponse {
		$context = $this->context(register: $register, schema: $schema, id: $id);
		if ($context instanceof JSONResponse) {
			// Not their own case: it may be one they see under the mandate
			// they chose (cases-my-cases-page REQ-CMC-004), read-only.
			// The case comes from the same reader that lists the mandated
			// cases on "My cases", so this screen never opens a case the list
			// would not show; every write still checks ownership.
			return ($this->mandatedCases?->screenOr(
				refusal: $context,
				subject: $this->session->resolveFromBearer($this->request->getHeader('Authorization')),
				mandateId: (string)$this->request->getParam('mandate', ''),
				target: ['register' => $register, 'schema' => $schema, 'id' => $id],
				l10n: $this->l10n
			) ?? $context);
		}

		$visible = $this->projected(context: $context, case: $context['case']);
		$answer = new CasePageAnswer(
			writableSet: $this->writableSet,
			documents: $this->documents,
			registry: $this->registry,
			pages: $this->pages
		);

		return new JSONResponse($answer->build(context: $context, visible: $visible, target: ['register' => $register, 'schema' => $schema, 'id' => $id]));
	}//end show()

	/**
	 * Open one document the case screen listed. The id picks among what this
	 * case lists now; nothing in the request says where a file lives. A
	 * foreign case, a missing one and an unlisted id answer the same 404
	 * (cases-documents-on-the-case, REQ-CDC-002).
	 *
	 * @param string $register The register the case lives in.
	 * @param string $schema The schema the case lives in.
	 * @param string $id The case id.
	 * @param string $documentId The listed entry's id.
	 *
	 * @return Response The file, or 401 / 404.
	 *
	 * @spec openspec/specs/citizen-case-documents/spec.md#requirement-every-listed-document-opens-from-the-case-screen-req-cdc-002
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 60, period: 60)]
	public function document(string $register, string $schema, string $id, string $documentId): Response {
		return $this->documents->open(
			context: $this->context(register: $register, schema: $schema, id: $id),
			register: $register,
			schema: $schema,
			id: $id,
			documentId: $documentId
		);
	}//end document()

	/**
	 * Amend the answers the citizen already gave, inside the declared window.
	 *
	 * @param string $register The register the case lives in.
	 * @param string $schema The schema the case lives in.
	 * @param string $id The case id.
	 *
	 * @return JSONResponse The amended case, or a refusal with a sentence.
	 *
	 * @spec openspec/specs/citizen-writes-on-their-own-case/spec.md
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 20, period: 60)]
	public function amend(string $register, string $schema, string $id): JSONResponse {
		$write = $this->writableCase(target: ['register' => $register, 'schema' => $schema, 'id' => $id]);
		if ($write instanceof JSONResponse) {
			return $write;
		}

		$refusal = $this->refusals->amendmentWindow(set: $write->context['set']);
		if ($refusal !== null) {
			return $refusal;
		}

		$submitted = $this->changedFields(set: $write->context['set']);
		if ($submitted instanceof JSONResponse) {
			return $submitted;
		}

		return $this->applyAmendment(write: $write, submitted: $submitted);
	}//end amend()

	/**
	 * The case the route names, once the citizen may write on it: the
	 * resolved context, past the throttle. Else the refusal.
	 *
	 * @param array{register: string, schema: string, id: string} $target The case the route names.
	 *
	 * @return CaseWriteRun|JSONResponse
	 */
	private function writableCase(array $target): CaseWriteRun|JSONResponse {
		$context = $this->context(register: $target['register'], schema: $target['schema'], id: $target['id']);
		if ($context instanceof JSONResponse) {
			return $context;
		}

		$refusal = $this->guardWrite(context: $context, id: $target['id']);
		if ($refusal !== null) {
			return $refusal;
		}

		return new CaseWriteRun(context: $context, target: $target);
	}//end writableCase()

	/**
	 * The fields the request changes, or the refusal when one is not writable
	 * or none is named.
	 *
	 * @param array<string, mixed> $set The resolved writable set.
	 *
	 * @return array<string, mixed>|JSONResponse
	 */
	private function changedFields(array $set): array|JSONResponse {
		$submitted = $this->submittedFields(set: $set);
		if ($submitted !== []) {
			return $submitted;
		}

		return $this->refusals->refuse(
			message: $this->l10n->t('There is nothing to change.'),
			slug: 'nothing-to-change',
			status: Http::STATUS_BAD_REQUEST
		);
	}//end changedFields()

	/**
	 * Add a document to the running case, through the file surface the case app
	 * already declares. Nothing already on the case is replaced: a colliding
	 * name is given a suffix, so the municipality's own document survives a
	 * citizen uploading one that happens to be called the same.
	 *
	 * @param string $register The register the case lives in.
	 * @param string $schema The schema the case lives in.
	 * @param string $id The case id.
	 *
	 * @return JSONResponse The added document, or a refusal with a sentence.
	 *
	 * @spec openspec/specs/citizen-writes-on-their-own-case/spec.md
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 20, period: 60)]
	public function addDocument(string $register, string $schema, string $id): JSONResponse {
		$write = $this->writableCase(target: ['register' => $register, 'schema' => $schema, 'id' => $id]);
		if ($write instanceof JSONResponse) {
			return $write;
		}

		$refusal = $this->refusals->documentsClosed(set: $write->context['set']);
		if ($refusal !== null) {
			return $refusal;
		}

		$upload = $this->uploadedDocument();
		if ($upload instanceof JSONResponse) {
			return $upload;
		}

		return $this->attachDocument(write: $write, upload: $upload);
	}//end addDocument()

	/**
	 * The uploaded `file`, or the refusal when there is none.
	 *
	 * @return array{name: string, content: string}|JSONResponse
	 */
	private function uploadedDocument(): array|JSONResponse {
		$upload = $this->upload->read($this->request->getUploadedFile('file'));
		if ($upload !== null) {
			return $upload;
		}

		return $this->refusals->refuse(
			message: $this->l10n->t('There is no file to add.'),
			slug: 'no-file',
			status: Http::STATUS_BAD_REQUEST
		);
	}//end uploadedDocument()

	/**
	 * Attach the upload to the case and announce it.
	 *
	 * @param CaseWriteRun                        $write  The write, on a case that takes documents.
	 * @param array{name: string, content: string} $upload The uploaded file.
	 *
	 * @return JSONResponse The added document, or the refusal.
	 */
	private function attachDocument(CaseWriteRun $write, array $upload): JSONResponse {
		$attached = $this->attachedUpload(write: $write, upload: $upload);
		if ($attached === null) {
			return $this->refusals->refuse(
				message: $this->l10n->t('The document could not be added. Please try again.'),
				slug: 'document-not-added',
				status: Http::STATUS_BAD_GATEWAY
			);
		}

		$write->act        = PortalClientWriteEvent::ACT_DOCUMENT;
		$write->occurredAt = $this->recorder->now();
		$this->data->announceWrite(write: $write, fields: [(string)($attached['name'] ?? '')]);

		return new JSONResponse(['document' => $attached]);
	}//end attachDocument()

	/**
	 * Attach the upload under a name nothing on the case already has, or
	 * null when the case app does not take it.
	 *
	 * @param CaseWriteRun                        $write  The write, on a case that takes documents.
	 * @param array{name: string, content: string} $upload The uploaded file.
	 *
	 * @return array<string, mixed>|null
	 */
	private function attachedUpload(CaseWriteRun $write, array $upload): ?array {
		return $this->fileWriter->attachFile(
			attachment: new FileAttachment(
				register: $write->register,
				schema: $write->schema,
				id: $write->id,
				fileName: $this->upload->uniqueName(
					existing: $this->fileReader->listFiles(register: $write->register, schema: $write->schema, id: $write->id),
					fileName: $upload['name']
				),
				content: $upload['content'],
				// Tagged, so the case screen lists it under "Sent by you" and
				// nothing else from the folder (cases-documents-on-the-case).
				tags: [PortalFileWriterInterface::TAG_FROM_APPLICANT]
			)
		);
	}//end attachedUpload()

	/**
	 * Withdraw the citizen's own request, where the case type allows it.
	 *
	 * Nothing about the outcome comes from the request: the status is the one
	 * the case type declares, the confirmation is the client's own step, and a
	 * request already on the declared status is refused rather than withdrawn
	 * twice. A reason travels along when the applicant gave one.
	 *
	 * @param string $register The register the case lives in.
	 * @param string $schema The schema the case lives in.
	 * @param string $id The case id.
	 *
	 * @return JSONResponse The withdrawn case, or a refusal with a sentence.
	 *
	 * @spec openspec/specs/withdrawing-your-own-case/spec.md
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 10, period: 60)]
	public function withdraw(string $register, string $schema, string $id): JSONResponse {
		$write = $this->writableCase(target: ['register' => $register, 'schema' => $schema, 'id' => $id]);
		if ($write instanceof JSONResponse) {
			return $write;
		}

		$withdrawal = $this->openWithdrawal(context: $write->context);
		if ($withdrawal instanceof JSONResponse) {
			return $withdrawal;
		}

		return $this->applyWithdrawal(write: $write, withdrawal: $withdrawal);
	}//end withdraw()

	/**
	 * The case's withdrawal state when a withdrawal is open, else the refusal.
	 *
	 * @param array<string, mixed> $context The resolved context.
	 *
	 * @return array<string, mixed>|JSONResponse
	 */
	private function openWithdrawal(array $context): array|JSONResponse {
		$withdrawal = $this->writableSet->withdrawal(
			action: $context['action'],
			case: $context['case'],
			closedField: (string)($context['closedField'] ?? '')
		);
		if (($withdrawal['open'] ?? false) === true) {
			return $withdrawal;
		}

		return $this->refusals->refuse(
			message: (string)($withdrawal['reason'] ?? ''),
			slug: 'withdrawal-not-open',
			status: Http::STATUS_CONFLICT
		);
	}//end openWithdrawal()

	/**
	 * Write the withdrawal, record it beside the answers and announce it.
	 *
	 * @param CaseWriteRun         $write      The write, on a case that may be withdrawn.
	 * @param array<string, mixed> $withdrawal The resolved withdrawal state.
	 *
	 * @return JSONResponse
	 *
	 * @spec openspec/specs/withdrawing-your-own-case/spec.md
	 */
	private function applyWithdrawal(CaseWriteRun $write, array $withdrawal): JSONResponse {
		$change = $this->startWithdrawal(write: $write, withdrawal: $withdrawal);
		$data   = $this->data->withdrawalData(write: $write, withdrawal: $change);
		try {
			$updated = $this->updateCase(write: $write, data: $data);
		} catch (\Throwable $e) {
			return $this->refusals->withdrawalNotSaved(error: $e);
		}

		if ($updated === null) {
			return $this->refusals->caseNotYours();
		}

		$this->data->announceWithdrawal(write: $write, withdrawal: $change);

		return $this->withdrawnAnswer(write: $write, updated: $updated);
	}//end applyWithdrawal()

	/**
	 * Start the withdrawal now: the status the case type declares and the
	 * reason the applicant gave.
	 *
	 * @param CaseWriteRun         $write      The write, on a case that may be withdrawn.
	 * @param array<string, mixed> $withdrawal The resolved withdrawal state.
	 *
	 * @return CaseWithdrawal
	 */
	private function startWithdrawal(CaseWriteRun $write, array $withdrawal): CaseWithdrawal {
		$write->act        = 'withdrawal';
		$write->occurredAt = $this->recorder->now();
		return new CaseWithdrawal(
			status: (string)$withdrawal['targetStatus'],
			reason: trim((string)$this->request->getParam('reason', ''))
		);
	}//end startWithdrawal()

	/**
	 * The case as the resident reads it: the fields the collection declares,
	 * and a result link only when it is https on a trusted domain
	 * (woo-dossier-in-my-cases REQ-WDM-003). Without the filter no link is
	 * shown at all.
	 *
	 * @param array<string, mixed> $context The resolved case context.
	 * @param array<string, mixed> $case    The case as read or written.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/changes/archive/2026-11-24-woo-dossier-in-my-cases/specs/citizen-writes-on-their-own-case/spec.md#requirement-the-case-links-to-where-its-result-is-public-req-wdm-003
	 */
	private function projected(array $context, array $case): array {
		$visible = (new CitizenCaseProjection(logger: $this->logger))->visible(context: $context, case: $case);
		if ($this->pages->resultLinks === null) {
			unset($visible[CaseResultLink::FIELD]);
			return $visible;
		}

		return $this->pages->resultLinks->kept(case: $visible);
	}//end projected()

	/**
	 * The withdrawn case and its withdrawal state. Nothing is deleted and no
	 * undo is offered: the answers stay readable, with the withdrawal beside
	 * them.
	 *
	 * @param CaseWriteRun         $write   The withdrawal written.
	 * @param array<string, mixed> $updated The case as saved.
	 *
	 * @return JSONResponse
	 */
	private function withdrawnAnswer(CaseWriteRun $write, array $updated): JSONResponse {
		$context = $write->context;
		return new JSONResponse([
			'case' => $this->projected(context: $context, case: $updated),
			'withdrawal' => $this->writableSet->withdrawal(action: $context['action'], case: $updated, closedField: (string)($context['closedField'] ?? '')),
		]);
	}//end withdrawnAnswer()

	/**
	 * Save the write on the case under the action's scope. Null when the
	 * scoped write finds no case. Nothing is thrown here: the writer fails
	 * closed and turns an OpenRegister Exception into null.
	 *
	 * @param CaseWriteRun         $write The write.
	 * @param array<string, mixed> $data  What to write.
	 *
	 * @return array<string, mixed>|null
	 */
	private function updateCase(CaseWriteRun $write, array $data): ?array {
		$subject = $write->context['subject'];
		return $this->writer->updateObject(
			register: $write->register,
			schema: $write->schema,
			scopeField: (string)($write->context['action']['scopeField'] ?? 'subjectRef'),
			subjectRef: (string)($subject['subjectRef'] ?? ''),
			organisation: (string)($subject['organisation'] ?? ''),
			id: $write->id,
			data: $data
		);
	}//end updateCase()

	/**
	 * Resolve the subject, the citizen write action, the case and its writable
	 * set, or the refusal that stops all three acts at the same gate.
	 *
	 * @param string $register The register the case lives in.
	 * @param string $schema The schema the case lives in.
	 * @param string $id The case id.
	 *
	 * @return array<string, mixed>|JSONResponse
	 */
	private function context(string $register, string $schema, string $id): array|JSONResponse {
		$subject = $this->session->resolveFromBearer($this->request->getHeader('Authorization'));
		if ($subject === null) {
			return new JSONResponse(['authenticated' => false], Http::STATUS_UNAUTHORIZED);
		}

		// Who this write is made for, when the citizen is acting under a
		// mandate rather than for themselves. Resolved here, from the mandate
		// record and the party tree, so the request can name an entity but
		// never grant itself one (REQ-PTV-006).
		$subject = $this->acting->actingAs(
			subject: $subject,
			actingFor: (string)$this->request->getParam('actingFor', ''),
			mandateId: (string)$this->request->getParam('mandate', '')
		);

		return $this->writeContext->resolve(subject: $subject, target: ['register' => $register, 'schema' => $schema, 'id' => $id]);
	}//end context()

	/**
	 * The guard both write acts share: the throttle, counted per identity and
	 * per case rather than per address.
	 *
	 * @param array<string, mixed> $context The resolved context.
	 * @param string $id The case id.
	 *
	 * @return JSONResponse|null The refusal, or null to proceed.
	 *
	 * @spec openspec/specs/citizen-writes-on-their-own-case/spec.md#requirement-a-residents-writes-on-her-own-case-are-limited-per-case-and-per-identity-req-cwl-001
	 */
	private function guardWrite(array $context, string $id): ?JSONResponse {
		$allowed = $this->throttle->allow(
			subjectRef: (string)($context['subject']['subjectRef'] ?? ''),
			caseId: $id
		);
		if ($allowed === true) {
			return null;
		}

		return $this->refusals->refuse(
			message: $this->l10n->t('You have made a lot of changes in a short time. Please try again later.'),
			slug: 'too-many-writes',
			status: Http::STATUS_TOO_MANY_REQUESTS
		);
	}//end guardWrite()

	/**
	 * The fields the request names, each checked against the writable set, or
	 * the refusal naming the first field that is not open and why.
	 *
	 * @param array<string, mixed> $set The resolved writable set.
	 *
	 * @return array<string, mixed>|JSONResponse
	 */
	private function submittedFields(array $set): array|JSONResponse {
		$body = $this->request->getParam('fields');
		if (is_array($body) === false) {
			return [];
		}

		$submitted = [];
		foreach ($body as $field => $value) {
			$field = (string)$field;
			if ($this->writableSet->isWritable(set: $set, field: $field) === false) {
				return $this->refusals->fieldNotWritable(set: $set, field: $field);
			}

			$submitted[$field] = $value;
		}

		return $submitted;
	}//end submittedFields()

	/**
	 * Write the amendment, append the record naming the citizen, and announce
	 * it. The record carries both answers, so a case worker sees what the
	 * answer was before the correction and what it is now.
	 *
	 * @param CaseWriteRun         $write     The write, inside the amendment window.
	 * @param array<string, mixed> $submitted The accepted fields.
	 *
	 * @return JSONResponse
	 */
	private function applyAmendment(CaseWriteRun $write, array $submitted): JSONResponse {
		$write->act        = PortalClientWriteEvent::ACT_AMENDMENT;
		$write->occurredAt = $this->recorder->now();
		$data = $this->data->amendmentData(write: $write, submitted: $submitted);
		try {
			$updated = $this->updateCase(write: $write, data: $data);
		} catch (\Throwable $e) {
			return $this->refusals->amendmentNotSaved(error: $e);
		}

		if ($updated === null) {
			return $this->refusals->caseNotYours();
		}

		$this->data->announceWrite(write: $write, fields: array_map(strval(...), array_keys($submitted)));

		return new JSONResponse(['case' => $this->projected(context: $write->context, case: $updated)]);
	}//end applyAmendment()
}//end class
