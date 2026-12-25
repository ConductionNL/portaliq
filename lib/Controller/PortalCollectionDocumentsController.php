<?php

/**
 * Portaliq Portal Collection Documents Controller
 *
 * The documents of one object in any contributed collection that declares
 * `documents`: the list, and one download.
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
 * @spec openspec/changes/archive/2026-11-29-site-member-voting-record-and-confidential-papers/tasks.md#t4
 */

declare(strict_types=1);

namespace OCA\Portaliq\Controller;

use OCA\Portaliq\Auth\PortalProtected;
use OCA\Portaliq\Kernel\AppIdentity;
use OCA\Portaliq\Kernel\Contracts\CollectionDocumentsInterface;
use OCA\Portaliq\Kernel\Contracts\PortalContributionRegistryInterface;
use OCA\Portaliq\Kernel\Contracts\PortalObjectReaderInterface;
use OCA\Portaliq\Kernel\Contracts\PortalSessionServiceInterface;
use OCA\Portaliq\Kernel\Support\SessionTrust;
use OCA\Portaliq\Service\CollectionDocumentsZip;
use OCA\Portaliq\Service\DocumentOpening;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\AnonRateLimit;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\Attribute\PublicPage;
use OCP\AppFramework\Http\DataDownloadResponse;
use OCP\AppFramework\Http\JSONResponse;
use OCP\AppFramework\Http\Response;
use OCP\IL10N;
use OCP\IRequest;

/**
 * Serves the papers of one object to the subject it is scoped to.
 *
 * Order: the session (401), the collection in the subject's own aggregate (a
 * collection the trust does not reach is absent there, so 404), the scoped read
 * of the object (404), the listed document (404), the `opened` hook (503), the
 * stream. No refusal carries more than its status.
 *
 * @spec openspec/changes/archive/2026-11-29-site-member-voting-record-and-confidential-papers/tasks.md#t4
 *
 * @SuppressWarnings(PHPMD.CouplingBetweenObjects) -- the count includes the route attributes
 *   (NoAdminRequired, NoCSRFRequired, ...) a controller declares.
 */
class PortalCollectionDocumentsController extends Controller implements PortalProtected {

	/**
	 * Constructor.
	 *
	 * @param IRequest $request The request.
	 * @param PortalContributionRegistryInterface $registry The subject's contributions.
	 * @param PortalSessionServiceInterface $session Resolves the subject from the bearer.
	 * @param PortalObjectReaderInterface $reader The scoped single-object read.
	 * @param CollectionDocumentsInterface $documents Lists and opens the documents.
	 * @param IL10N $l10n The sentence a refused opening is given with.
	 * @param CollectionDocumentsZip|null $zip Packs the documents of several rows into one zip.
	 */
	public function __construct(
		IRequest $request,
		private readonly PortalContributionRegistryInterface $registry,
		private readonly PortalSessionServiceInterface $session,
		private readonly PortalObjectReaderInterface $reader,
		private readonly CollectionDocumentsInterface $documents,
		private readonly IL10N $l10n,
		private readonly ?CollectionDocumentsZip $zip=null,
	) {
		parent::__construct(appName: AppIdentity::APP_ID, request: $request);
	}//end __construct()

	/**
	 * The papers one object lists.
	 *
	 * @param string $register The register of the collection.
	 * @param string $schema The schema of the collection.
	 * @param string $id The object id (never trusted; scope proven first).
	 *
	 * @return JSONResponse `{label, documents}`, or 401 / 404.
	 *
	 * @spec openspec/changes/archive/2026-11-29-site-member-voting-record-and-confidential-papers/tasks.md#t4
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 60, period: 60)]
	public function list(string $register, string $schema, string $id): JSONResponse {
		$proven = $this->proven(register: $register, schema: $schema, id: $id);
		if ($proven instanceof JSONResponse) {
			return $proven;
		}

		return new JSONResponse(
			[
				'label'     => (string)($proven['documents']['label'] ?? ''),
				'documents' => $this->documents->listFor(app: $proven['app'], documents: $proven['documents'], id: $id),
			]
		);
	}//end list()

	/**
	 * Open one paper the list holds.
	 *
	 * @param string $register The register of the collection.
	 * @param string $schema The schema of the collection.
	 * @param string $id The object id.
	 * @param string $documentId The listed entry's id.
	 *
	 * @return Response The file, or 401 / 404 / 503.
	 *
	 * @spec openspec/changes/archive/2026-11-29-site-member-voting-record-and-confidential-papers/tasks.md#t5
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 60, period: 60)]
	public function open(string $register, string $schema, string $id, string $documentId): Response {
		$proven = $this->proven(register: $register, schema: $schema, id: $id);
		if ($proven instanceof JSONResponse) {
			return $proven;
		}

		$result = $this->documents->open(
			subject: $proven['subject'],
			app: $proven['app'],
			documents: $proven['documents'],
			object: ['register' => $register, 'schema' => $schema, 'id' => $id],
			documentId: $documentId
		);
		if ($result === CollectionDocumentsInterface::REFUSED) {
			$message = $this->l10n->t('The paper cannot be opened right now');
			return new JSONResponse(['error' => 'paper_unavailable', 'message' => $message], Http::STATUS_SERVICE_UNAVAILABLE);
		}

		if (is_string($result) === true) {
			return new JSONResponse(['error' => 'not_found'], Http::STATUS_NOT_FOUND);
		}

		return $result;
	}//end open()

	/**
	 * The download conditions one listed paper carries, so they can be shown
	 * with an Accept button before it is opened. An app that declares no
	 * `terms` hook, or a paper it cannot decide on, answers `terms: null`.
	 *
	 * @param string $register   The register of the collection.
	 * @param string $schema     The schema of the collection.
	 * @param string $id         The object id.
	 * @param string $documentId The listed entry's id.
	 *
	 * @return JSONResponse `{terms}`, or 401 / 404.
	 *
	 * @spec openspec/changes/archive/2026-11-28-document-download-terms/tasks.md#task-2
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 60, period: 60)]
	public function terms(string $register, string $schema, string $id, string $documentId): JSONResponse {
		$proven = $this->proven(register: $register, schema: $schema, id: $id);
		if ($proven instanceof JSONResponse) {
			return $proven;
		}

		$object = ['register' => $register, 'schema' => $schema, 'id' => $id];
		$terms  = $this->documents->terms(opening: $this->opening(proven: $proven, object: $object, documentId: $documentId));

		return new JSONResponse(['terms' => $terms]);
	}//end terms()

	/**
	 * Accept the conditions of one listed paper in the version shown. The
	 * acceptance is the session subject's; only the version travels, in the
	 * body as `version`.
	 *
	 * @param string $register   The register of the collection.
	 * @param string $schema     The schema of the collection.
	 * @param string $id         The object id.
	 * @param string $documentId The listed entry's id.
	 *
	 * @return JSONResponse `{accepted: true}`, or 401 / 404 / 409.
	 *
	 * @spec openspec/changes/archive/2026-11-28-document-download-terms/tasks.md#task-2
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 20, period: 60)]
	public function acceptTerms(string $register, string $schema, string $id, string $documentId): JSONResponse {
		$proven = $this->proven(register: $register, schema: $schema, id: $id);
		if ($proven instanceof JSONResponse) {
			return $proven;
		}

		$version = $this->request->getParam('version', '');
		if (is_string($version) === false) {
			$version = '';
		}

		$object   = ['register' => $register, 'schema' => $schema, 'id' => $id];
		$accepted = $this->documents->accept(
			opening: $this->opening(proven: $proven, object: $object, documentId: $documentId),
			version: $version
		);
		if ($accepted === false) {
			$message = $this->l10n->t('The conditions could not be accepted. Read them again and try once more.');
			return new JSONResponse(['accepted' => false, 'message' => $message], Http::STATUS_CONFLICT);
		}

		return new JSONResponse(['accepted' => true]);
	}//end acceptTerms()

	/**
	 * The bundle of an object's papers its app answers through the
	 * collection's `bundle` method (documents-grouped-per-record).
	 *
	 * @param string $register The register of the collection.
	 * @param string $schema   The schema of the collection.
	 * @param string $id       The object id.
	 *
	 * @return Response The file, or 401 / 404.
	 *
	 * @spec openspec/changes/archive/2026-11-29-documents-grouped-per-record/tasks.md#task-2
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 60, period: 60)]
	public function bundle(string $register, string $schema, string $id): Response {
		$proven = $this->proven(register: $register, schema: $schema, id: $id);
		if ($proven instanceof JSONResponse) {
			return $proven;
		}

		$stream = $this->documents->bundle(
			subject: $proven['subject'],
			app: $proven['app'],
			documents: $proven['documents'],
			object: ['register' => $register, 'schema' => $schema, 'id' => $id]
		);
		if ($stream === null) {
			return new JSONResponse(['error' => 'not_found'], Http::STATUS_NOT_FOUND);
		}

		return $stream;
	}//end bundle()

	/**
	 * The documents of the rows a table holds, as one zip (board
	 * commonground/PtInvoices "alles downloaden (zip)"). The body names the
	 * rows as `rows: [{id, title}]`; every id is proven on its own and a row
	 * that is not the subject's own is left out, as opening it alone answers 404.
	 *
	 * @param string $register The register of the collection.
	 * @param string $schema   The schema of the collection.
	 *
	 * @return Response The zip, or 401 / 404 / 413.
	 *
	 * @spec openspec/changes/table-foot-documents-zip/specs/portal-contribution-contract/spec.md#requirement-a-table-foot-may-download-the-documents-of-its-rows-as-one-zip
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 10, period: 60)]
	public function zip(string $register, string $schema): Response {
		$rows = $this->request->getParam('rows', []);
		if (is_array($rows) === false || $this->zip === null) {
			return new JSONResponse(['error' => 'not_found'], Http::STATUS_NOT_FOUND);
		}

		if (count($rows) > CollectionDocumentsZip::MAX_ROWS) {
			return $this->zipAnswer(path: CollectionDocumentsZip::TOO_LARGE);
		}

		$target = ['register' => $register, 'schema' => $schema];
		$packed = $this->packedRows(target: $target, rows: $rows);
		if ($packed instanceof JSONResponse) {
			return $packed;
		}

		return $this->zipAnswer(path: $this->zip->pack(rows: $packed));
	}//end zip()

	/**
	 * The answer for a packed zip: the download, 413 with its sentence, or 404 when nothing was packed.
	 *
	 * @param string $path The zip's path, '' or TOO_LARGE.
	 *
	 * @return Response
	 *
	 * @spec openspec/changes/table-foot-documents-zip/specs/portal-contribution-contract/spec.md#requirement-a-table-foot-may-download-the-documents-of-its-rows-as-one-zip
	 */
	private function zipAnswer(string $path): Response {
		if ($path === CollectionDocumentsZip::TOO_LARGE) {
			$message = $this->l10n->t('Too many documents for one zip; choose a shorter period.');
			return new JSONResponse(['error' => 'too_large', 'message' => $message], Http::STATUS_REQUEST_ENTITY_TOO_LARGE);
		}

		if ($path === '') {
			return new JSONResponse(['error' => 'not_found'], Http::STATUS_NOT_FOUND);
		}

		$bytes = (string) file_get_contents($path);
		unlink($path);

		return new DataDownloadResponse($bytes, 'documenten-'.gmdate('Y-m-d').'.zip', 'application/zip');
	}//end zipAnswer()

	/**
	 * The proven rows with their packable entries; a row not the subject's own is left out.
	 *
	 * @param array{register: string, schema: string} $target The collection's register and schema.
	 * @param array<int, mixed>                       $rows   The requested rows.
	 *
	 * @return JSONResponse|list<array{title: string, entries: list<array<string, mixed>>}> The 401 without a session, or the rows.
	 *
	 * @spec openspec/changes/table-foot-documents-zip/specs/portal-contribution-contract/spec.md#requirement-a-table-foot-may-download-the-documents-of-its-rows-as-one-zip
	 */
	private function packedRows(array $target, array $rows): JSONResponse|array {
		$out = [];
		foreach (array_filter($rows, 'is_array') as $row) {
			$one = $this->packedRow(target: $target, row: $row);
			if ($one instanceof JSONResponse) {
				return $one;
			}

			if ($one !== null) {
				$out[] = $one;
			}
		}

		return $out;
	}//end packedRows()

	/**
	 * One requested row with its packable entries, the 401 without a session, or null when it is not the subject's own.
	 *
	 * @param array{register: string, schema: string} $target The collection's register and schema.
	 * @param array<string, mixed>                    $row    The requested row: `id`, `title`.
	 *
	 * @return JSONResponse|array{title: string, entries: list<array<string, mixed>>}|null
	 *
	 * @spec openspec/changes/table-foot-documents-zip/specs/portal-contribution-contract/spec.md#requirement-a-table-foot-may-download-the-documents-of-its-rows-as-one-zip
	 */
	private function packedRow(array $target, array $row): JSONResponse|array|null {
		$object = array_merge($target, ['id' => (string)($row['id'] ?? '')]);
		$proven = $this->proven(register: $object['register'], schema: $object['schema'], id: $object['id']);
		if ($proven instanceof JSONResponse) {
			return $this->refusalOf(answer: $proven);
		}

		$opening = new DocumentOpening(subject: $proven['subject'], app: $proven['app'], documents: $proven['documents'], object: $object, documentId: '');

		return ['title' => (string)($row['title'] ?? ''), 'entries' => $this->documents->packableEntries(proven: $opening)];
	}//end packedRow()

	/**
	 * A 401 stops the zip; any other refusal (404) only leaves the row out.
	 *
	 * @param JSONResponse $answer The refusal.
	 *
	 * @return JSONResponse|null The 401, or null.
	 *
	 * @spec openspec/changes/table-foot-documents-zip/specs/portal-contribution-contract/spec.md#requirement-a-table-foot-may-download-the-documents-of-its-rows-as-one-zip
	 */
	private function refusalOf(JSONResponse $answer): ?JSONResponse {
		if ($answer->getStatus() === Http::STATUS_UNAUTHORIZED) {
			return $answer;
		}

		return null;
	}//end refusalOf()

	/**
	 * One listed document of a proven object, as the documents service takes it.
	 *
	 * @param array{subject: array<string, mixed>, app: string, documents: array<string, mixed>} $proven     The proven match.
	 * @param array{register: string, schema: string, id: string}                                $object     The proven object.
	 * @param string                                                                             $documentId The listed entry's id.
	 *
	 * @return DocumentOpening
	 */
	private function opening(array $proven, array $object, string $documentId): DocumentOpening {
		return new DocumentOpening(
			subject: $proven['subject'],
			app: $proven['app'],
			documents: $proven['documents'],
			object: $object,
			documentId: $documentId
		);
	}//end opening()

	/**
	 * Prove the object is the subject's, in a collection of the subject's own
	 * aggregate that declares `documents`.
	 *
	 * @param string $register The register of the collection.
	 * @param string $schema The schema of the collection.
	 * @param string $id The object id.
	 *
	 * @return JSONResponse|array{subject: array<string, mixed>, app: string, documents: array<string, mixed>} The refusal, or the proven match.
	 */
	private function proven(string $register, string $schema, string $id): JSONResponse|array {
		$subject = $this->session->resolveFromBearer($this->request->getHeader('Authorization'));
		if ($subject === null) {
			return new JSONResponse(['authenticated' => false], Http::STATUS_UNAUTHORIZED);
		}

		$match = $this->trustedCollection(subject: $subject, register: $register, schema: $schema);
		$notFound = new JSONResponse(['error' => 'not_found'], Http::STATUS_NOT_FOUND);
		if ($match === null) {
			return $notFound;
		}

		$collection = $match['collection'];
		$documents  = $this->documentsOf(collection: $collection);
		if ($documents === null) {
			return $notFound;
		}

		$owned = $this->reader->readObject(
			register: $register,
			schema: $schema,
			scopeField: (string)($collection['scopeField'] ?? 'subjectRef'),
			subjectRef: (string)($subject['subjectRef'] ?? ''),
			id: $id,
			organisation: (string)($subject['organisation'] ?? ''),
			scopeClaim: (string)($collection['scopeClaim'] ?? ''),
			contributingApp: $match['app'],
			via: ($collection['via'] ?? null),
			audience: (string)($subject['audience'] ?? ''),
			fields: ($collection['fields'] ?? null)
		);
		if ($owned === null) {
			return $notFound;
		}

		return ['subject' => $subject, 'app' => $match['app'], 'documents' => $documents];
	}//end proven()

	/**
	 * The subject's own collection for a register and schema, when the session meets its trust level.
	 *
	 * @param array<string, mixed> $subject  The resolved subject.
	 * @param string               $register The requested register.
	 * @param string               $schema   The requested schema.
	 *
	 * @return array{collection: array<string, mixed>, app: string}|null
	 *
	 * @SuppressWarnings(PHPMD.StaticAccess) -- PortalSessionService::trustSatisfies, the one trust ordering.
	 */
	private function trustedCollection(array $subject, string $register, string $schema): array|null {
		$match = $this->collectionOf(subject: $subject, register: $register, schema: $schema);
		if ($match === null || (new SessionTrust())->trustSatisfies(($subject['trust'] ?? ''), ($match['collection']['minTrust'] ?? null)) === false) {
			return null;
		}

		return $match;
	}//end trustedCollection()

	/**
	 * The collection's `documents` declaration when it names a provider.
	 *
	 * @param array<string, mixed> $collection The collection.
	 *
	 * @return array<string, mixed>|null
	 */
	private function documentsOf(array $collection): array|null {
		$documents = ($collection['documents'] ?? null);
		if (is_array($documents) === false || is_string($documents['provider'] ?? null) === false) {
			return null;
		}

		return $documents;
	}//end documentsOf()

	/**
	 * The subject's own collection for a register and schema, with its app.
	 *
	 * @param array<string, mixed> $subject The resolved subject.
	 * @param string $register The requested register.
	 * @param string $schema The requested schema.
	 *
	 * @return array{collection: array<string, mixed>, app: string}|null
	 */
	private function collectionOf(array $subject, string $register, string $schema): ?array {
		return (new SubjectCollectionFinder(registry: $this->registry))->find(
			subject: $subject,
			requested: ['register' => $register, 'schema' => $schema, 'collection' => (string)$this->request->getParam('collection', '')]
		);
	}//end collectionOf()
}//end class
