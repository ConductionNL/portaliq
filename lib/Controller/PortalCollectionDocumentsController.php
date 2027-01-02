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
use OCA\Portaliq\Service\CollectionYearBundle;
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
	 * @param CollectionYearBundle $yearBundle Packs a year's papers of the collection.
	 */
	public function __construct(
		IRequest $request,
		private readonly PortalContributionRegistryInterface $registry,
		private readonly PortalSessionServiceInterface $session,
		private readonly PortalObjectReaderInterface $reader,
		private readonly CollectionDocumentsInterface $documents,
		private readonly IL10N $l10n,
		private readonly CollectionYearBundle $yearBundle,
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
	 * The papers of one year of the subject's own collection, as one zip
	 * (client-support-contract, "The year in one download"). The year is the
	 * route's `{year}`.
	 *
	 * @param string $register The register of the collection.
	 * @param string $schema   The schema of the collection.
	 *
	 * @return Response The zip, or 401 / 404.
	 *
	 * @spec openspec/changes/client-support-contract/tasks.md#task-7
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 10, period: 60)]
	public function year(string $register, string $schema): Response {
		$subject = $this->session->resolveFromBearer($this->request->getHeader('Authorization'));
		if ($subject === null) {
			return new JSONResponse(['authenticated' => false], Http::STATUS_UNAUTHORIZED);
		}

		$target = ['register' => $register, 'schema' => $schema, 'year' => (int)$this->request->getParam('year', 0)];
		$zip    = $this->yearZip(subject: $subject, target: $target);
		if ($zip === null) {
			return new JSONResponse(['error' => 'not_found'], Http::STATUS_NOT_FOUND);
		}

		return new DataDownloadResponse($zip, $schema . '-' . $target['year'] . '.zip', 'application/zip');
	}//end year()

	/**
	 * The year's zip of the subject's own collection, or null when the collection, its trust or the year does not allow one.
	 *
	 * @param array<string, mixed>                          $subject The resolved subject.
	 * @param array{register: string, schema: string, year: int} $target  The collection and the year.
	 *
	 * @return string|null
	 */
	private function yearZip(array $subject, array $target): ?string {
		$match = $this->trustedCollection(subject: $subject, register: $target['register'], schema: $target['schema']);
		if ($match === null || $target['year'] < 1900 || $target['year'] > 9999) {
			return null;
		}

		return $this->yearBundle->build(ask: ['subject' => $subject, 'app' => $match['app'], 'collection' => $match['collection']] + $target);
	}//end yearZip()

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
		if ($match === null) {
			return new JSONResponse(['error' => 'not_found'], Http::STATUS_NOT_FOUND);
		}

		return $this->provenMatch(subject: $subject, match: $match, ask: ['register' => $register, 'schema' => $schema, 'id' => $id]);
	}//end proven()

	/**
	 * The proven match when its collection declares documents and the subject owns the object.
	 *
	 * @param array<string, mixed> $subject The bearer's subject.
	 * @param array<string, mixed> $match   The trusted collection and its contributing app.
	 * @param array<string, string> $ask    The register, schema and object id asked for.
	 *
	 * @return JSONResponse|array{subject: array<string, mixed>, app: string, documents: array<string, mixed>} The 404, or the proven match.
	 */
	private function provenMatch(array $subject, array $match, array $ask): JSONResponse|array {
		$documents = $this->documentsOf(collection: $match['collection']);
		if ($documents === null || $this->readOwned(subject: $subject, match: $match, ask: $ask) === null) {
			return new JSONResponse(['error' => 'not_found'], Http::STATUS_NOT_FOUND);
		}

		return ['subject' => $subject, 'app' => $match['app'], 'documents' => $documents];
	}//end provenMatch()

	/**
	 * Read the object by id within the subject's own scope.
	 *
	 * @param array<string, mixed> $subject The bearer's subject.
	 * @param array<string, mixed> $match   The trusted collection and its contributing app.
	 * @param array<string, string> $ask    The register, schema and object id asked for.
	 *
	 * @return mixed The object, or null when the subject does not own it.
	 */
	private function readOwned(array $subject, array $match, array $ask): mixed {
		$collection = $match['collection'];

		return $this->reader->readObject(
			register: $ask['register'],
			schema: $ask['schema'],
			scopeField: (string)($collection['scopeField'] ?? 'subjectRef'),
			subjectRef: (string)($subject['subjectRef'] ?? ''),
			id: $ask['id'],
			organisation: (string)($subject['organisation'] ?? ''),
			scopeClaim: (string)($collection['scopeClaim'] ?? ''),
			contributingApp: $match['app'],
			via: ($collection['via'] ?? null),
			audience: (string)($subject['audience'] ?? ''),
			fields: ($collection['fields'] ?? null)
		);
	}//end readOwned()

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
