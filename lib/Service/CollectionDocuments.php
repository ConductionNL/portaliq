<?php

/**
 * Portaliq Collection Documents
 *
 * Lists and opens the documents of one object in any contributed collection
 * that declares `documents`, with an optional fail-closed `opened` hook.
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
 * @spec openspec/changes/archive/2026-11-29-site-member-voting-record-and-confidential-papers/tasks.md#t4
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service;

use OCA\Portaliq\Kernel\Contracts\CollectionDocumentsInterface;
use OCA\Portaliq\Kernel\Contracts\PortalProviderLocatorInterface;
use OCP\AppFramework\Http\StreamResponse;
use Psr\Log\LoggerInterface;
use ReflectionMethod;
use Throwable;
use OCA\Portaliq\Kernel\Contracts\TimelineProviderMethodInterface;

/**
 * The order of an open: the caller has proven the object is the subject's in a
 * collection of the subject's aggregate; here the document is looked up again
 * in the provider's answer, the `opened` hook runs, then the bytes stream.
 *
 * @spec openspec/changes/archive/2026-11-29-site-member-voting-record-and-confidential-papers/tasks.md#t4
 */
class CollectionDocuments implements CollectionDocumentsInterface {

	/**
	 * What open() answers when the document is not listed (or cannot be read).
	 *
	 * @var string
	 */
	public const NOT_FOUND = 'not_found';

	/**
	 * Constructor.
	 *
	 * @param PortalCaseDocumentReader $published Asks the app what it lists for an object.
	 * @param PortalFileReader $files Streams a file from OpenRegister.
	 * @param PortalAuditHook $audit Records each download.
	 * @param PortalProviderLocatorInterface $locator Finds the app's provider for the hook.
	 * @param LoggerInterface $logger Records a refused hook.
	 * @param TimelineProviderMethodInterface $timelineMethod The TimelineProviderMethod helper.
	 */
	public function __construct(
		private readonly PortalCaseDocumentReader $published,
		private readonly PortalFileReader $files,
		private readonly PortalAuditHook $audit,
		private readonly PortalProviderLocatorInterface $locator,
		private readonly LoggerInterface $logger,
		private readonly TimelineProviderMethodInterface $timelineMethod,
	) {
	}//end __construct()

	/**
	 * The documents an object lists now, without where the files live.
	 *
	 * @param string $app The contributing app.
	 * @param array<string, mixed> $documents The collection's `documents` declaration.
	 * @param string $id The object id, already proven the subject's.
	 *
	 * @return array<int, array<string, mixed>> The entries.
	 *
	 * @spec openspec/changes/archive/2026-11-29-site-member-voting-record-and-confidential-papers/tasks.md#t4
	 */
	public function listFor(string $app, array $documents, string $id): array {
		$entries = $this->published->entries(appId: $app, method: (string)($documents['provider'] ?? ''), caseId: $id);

		return array_map(
			static function (array $entry): array {
				unset($entry['file']);
				return $entry;
			},
			$entries
		);
	}//end listFor()

	/**
	 * Open one listed document.
	 *
	 * @param array<string, mixed> $subject The resolved subject.
	 * @param string $app The contributing app.
	 * @param array<string, mixed> $documents The collection's `documents` declaration.
	 * @param array{register: string, schema: string, id: string} $object The proven object.
	 * @param string $documentId The listed entry's id.
	 *
	 * @return StreamResponse|string The stream, or NOT_FOUND, or REFUSED.
	 *
	 * @spec openspec/changes/archive/2026-11-29-site-member-voting-record-and-confidential-papers/tasks.md#t4
	 * @spec openspec/changes/archive/2026-11-29-site-member-voting-record-and-confidential-papers/tasks.md#t5
	 */
	public function open(array $subject, string $app, array $documents, array $object, string $documentId): StreamResponse|string {
		return $this->openListed(
			run: new DocumentOpening(subject: $subject, app: $app, documents: $documents, object: $object, documentId: $documentId)
		);
	}//end open()

	/**
	 * Open the bundle the collection's `bundle` method answers for the
	 * object: the first well-formed entry of its answer, read the same way
	 * a listed document is, and recorded as a download.
	 *
	 * @param array<string, mixed> $subject The resolved subject.
	 * @param string $app The contributing app.
	 * @param array<string, mixed> $documents The collection's `documents` declaration.
	 * @param array{register: string, schema: string, id: string} $object The proven object.
	 *
	 * @return StreamResponse|null The stream, or null when there is no bundle.
	 *
	 * @spec openspec/changes/archive/2026-11-29-documents-grouped-per-record/tasks.md#task-2
	 */
	public function bundle(array $subject, string $app, array $documents, array $object): ?StreamResponse {
		$method = ($documents['bundle'] ?? null);
		if (is_string($method) === false || $method === '') {
			return null;
		}

		$first = ($this->published->entries(appId: $app, method: $method, caseId: $object['id'])[0] ?? []);
		if (is_array($first['file'] ?? null) === false) {
			return null;
		}

		$stream = $this->streamOf(file: $first['file']);
		if ($stream !== null) {
			$this->recordDownload(run: new DocumentOpening(subject: $subject, app: $app, documents: $documents, object: $object, documentId: ''));
		}

		return $stream;
	}//end bundle()

	/**
	 * The listed entries of one proven object that may go into a many-row zip,
	 * with where their files live: an entry its `opened` hook refuses, or whose
	 * conditions still wait for acceptance, stays out. The download is recorded
	 * once for the object when any entry goes in, as opening one would.
	 *
	 * @param DocumentOpening $proven The subject, app, declaration and proven object (no document id).
	 *
	 * @return list<array<string, mixed>> The entries, each with `title` and `file`.
	 *
	 * @spec openspec/changes/table-foot-documents-zip/specs/portal-contribution-contract/spec.md#requirement-a-table-foot-may-download-the-documents-of-its-rows-as-one-zip
	 */
	public function packableEntries(DocumentOpening $proven): array {
		$method  = (string)($proven->documents['provider'] ?? '');
		$entries = $this->published->entries(appId: $proven->app, method: $method, caseId: $proven->object['id']);
		$out     = array_values(array_filter($entries, fn (array $entry): bool => $this->mayPack(proven: $proven, entry: $entry)));
		if ($out !== []) {
			$this->recordDownload(run: $proven);
		}

		return $out;
	}//end packableEntries()

	/**
	 * Whether a listed entry may go into the zip: no `opened` hook refuses it
	 * and no conditions wait for acceptance. An entry without a file is
	 * skipped later by the packer.
	 *
	 * @param DocumentOpening      $proven The proven object.
	 * @param array<string, mixed> $entry  The listed entry.
	 *
	 * @return bool
	 *
	 * @spec openspec/changes/table-foot-documents-zip/specs/portal-contribution-contract/spec.md#requirement-a-table-foot-may-download-the-documents-of-its-rows-as-one-zip
	 */
	private function mayPack(DocumentOpening $proven, array $entry): bool {
		$run = new DocumentOpening(
			subject: $proven->subject,
			app: $proven->app,
			documents: $proven->documents,
			object: $proven->object,
			documentId: (string)($entry['id'] ?? '')
		);

		return $this->refusedByHook(run: $run) === false && $this->waitsForTerms(run: $run) === false;
	}//end mayPack()

	/**
	 * Whether a declared `terms` hook says the entry may not be downloaded yet.
	 *
	 * @param DocumentOpening $run The opening.
	 *
	 * @return bool
	 *
	 * @spec openspec/changes/table-foot-documents-zip/specs/portal-contribution-contract/spec.md#requirement-a-table-foot-may-download-the-documents-of-its-rows-as-one-zip
	 */
	private function waitsForTerms(DocumentOpening $run): bool {
		if (isset($run->documents['terms']) === false) {
			return false;
		}

		return (($this->terms(opening: $run)['mayDownload'] ?? false) !== true);
	}//end waitsForTerms()

	/**
	 * The download conditions a listed document carries, from the app's
	 * `terms` hook: whether it may be opened now and, when not, the
	 * conditions in force with their version. Null when the collection
	 * declares no `terms` hook, the document is not listed, or the hook
	 * cannot answer; only `mayDownload`, `message` and `agreement` pass.
	 *
	 * @param DocumentOpening $opening The subject, app, declaration, proven object and listed entry.
	 *
	 * @return array<string, mixed>|null The conditions, or null.
	 *
	 * @spec openspec/changes/archive/2026-11-28-document-download-terms/tasks.md#task-1
	 */
	public function terms(DocumentOpening $opening): ?array {
		$provider = $this->listedHookProvider(run: $opening, hook: 'terms');
		if ($provider === null) {
			return null;
		}

		try {
			$answer = $provider->{(string)$opening->documents['terms']}(
				$opening->object['id'],
				$opening->documentId,
				$this->hookSubject(subject: $opening->subject)
			);
		} catch (Throwable $e) {
			$this->logger->warning('Portaliq: the terms hook failed', ['app' => $opening->app]);
			return null;
		}

		if (is_array($answer) === false) {
			return null;
		}

		return array_intersect_key($answer, array_flip(['mayDownload', 'message', 'agreement']));
	}//end terms()

	/**
	 * Record, through the app's `accept` hook, that the session's subject
	 * accepted the conditions in the version shown. Fail closed: no hook, an
	 * unlisted document, an empty version, a throw or anything but true
	 * answers false.
	 *
	 * @param DocumentOpening $opening The subject, app, declaration, proven object and listed entry.
	 * @param string          $version The version of the conditions shown.
	 *
	 * @return bool True when the document may now be opened.
	 *
	 * @spec openspec/changes/archive/2026-11-28-document-download-terms/tasks.md#task-1
	 */
	public function accept(DocumentOpening $opening, string $version): bool {
		$provider = $this->listedHookProvider(run: $opening, hook: 'accept');
		if ($provider === null || trim($version) === '') {
			return false;
		}

		try {
			$accepted = $provider->{(string)$opening->documents['accept']}(
				$opening->object['id'],
				$opening->documentId,
				$this->hookSubject(subject: $opening->subject),
				trim($version)
			);
		} catch (Throwable $e) {
			$this->logger->warning('Portaliq: the accept hook failed', ['app' => $opening->app]);
			return false;
		}

		return $accepted === true;
	}//end accept()

	/**
	 * The app's provider for a declared hook on a listed document, or null.
	 *
	 * @param DocumentOpening $run  The opening.
	 * @param string          $hook The declared hook.
	 *
	 * @return object|null
	 */
	private function listedHookProvider(DocumentOpening $run, string $hook): ?object {
		if (isset($run->documents[$hook]) === false || $run->documentId === '' || $this->listedFile(run: $run) === null) {
			return null;
		}

		return $this->hookProvider(run: $run, hook: $hook);
	}//end listedHookProvider()

	/**
	 * Stream a listed file from OpenRegister, or null.
	 *
	 * @param array<string, string> $file Where the file lives: register, schema, id, fileId.
	 *
	 * @return StreamResponse|null
	 */
	private function streamOf(array $file): ?StreamResponse {
		return $this->files->streamFile(register: $file['register'], schema: $file['schema'], id: $file['id'], fileId: $file['fileId']);
	}//end streamOf()

	/**
	 * Open the listed document when the app's hook, if it declares one,
	 * allows it, and record the download.
	 *
	 * @param DocumentOpening $run The opening.
	 *
	 * @return StreamResponse|string The stream, or NOT_FOUND, or REFUSED.
	 */
	private function openListed(DocumentOpening $run): StreamResponse|string {
		$file = $this->listedFile(run: $run);
		if ($file === null || $run->documentId === '') {
			return self::NOT_FOUND;
		}

		if ($this->refusedByHook(run: $run) === true) {
			return self::REFUSED;
		}

		$stream = $this->streamOf(file: $file);
		if ($stream === null) {
			return self::NOT_FOUND;
		}

		$this->recordDownload(run: $run);

		return $stream;
	}//end openListed()

	/**
	 * Where the listed entry's file lives, or null when the object lists no
	 * such entry.
	 *
	 * @param DocumentOpening $run The opening.
	 *
	 * @return array<string, mixed>|null
	 */
	private function listedFile(DocumentOpening $run): ?array {
		$entries = $this->published->entries(appId: $run->app, method: (string)($run->documents['provider'] ?? ''), caseId: $run->object['id']);
		foreach ($entries as $entry) {
			if ($entry['id'] === $run->documentId) {
				return $entry['file'];
			}
		}

		return null;
	}//end listedFile()

	/**
	 * Whether a declared `opened` hook refuses. Fail closed: anything but
	 * true, or a throw, streams nothing.
	 *
	 * @param DocumentOpening $run The opening.
	 *
	 * @return bool
	 */
	private function refusedByHook(DocumentOpening $run): bool {
		return isset($run->documents['opened']) === true && $this->hookAllows(run: $run) === false;
	}//end refusedByHook()

	/**
	 * Record the download for the session's subject and the proven object.
	 *
	 * @param DocumentOpening $run The opening.
	 *
	 * @return void
	 */
	private function recordDownload(DocumentOpening $run): void {
		$this->audit->download(
			subjectRef: (string)($run->subject['subjectRef'] ?? ''),
			organisation: (string)($run->subject['organisation'] ?? ''),
			register: $run->object['register'],
			schema: $run->object['schema'],
			id: $run->object['id']
		);
	}//end recordDownload()

	/**
	 * Call the app's `opened` hook; true only when it returned exactly true.
	 *
	 * The subject it gets is the session's, never the request's.
	 *
	 * @param DocumentOpening $run The opening.
	 *
	 * @return bool True when the hook allowed the opening.
	 */
	private function hookAllows(DocumentOpening $run): bool {
		$provider = $this->hookProvider(run: $run);
		if ($provider === null) {
			return false;
		}

		try {
			$allowed = $provider->{(string)$run->documents['opened']}(
				$run->object['id'],
				$run->documentId,
				$this->hookSubject(subject: $run->subject)
			);
		} catch (Throwable $e) {
			$this->logger->warning('Portaliq: the opened hook failed', ['app' => $run->app]);
			return false;
		}

		if ($allowed !== true) {
			$this->logger->warning('Portaliq: the opened hook refused', ['app' => $run->app]);
		}

		return $allowed === true;
	}//end hookAllows()

	/**
	 * The app's provider when its declared hook is a public instance method,
	 * else null (logged when the hook cannot be named or found).
	 *
	 * @param DocumentOpening $run  The opening.
	 * @param string          $hook The declared hook: `opened`, `terms` or `accept`.
	 *
	 * @return object|null
	 */
	private function hookProvider(DocumentOpening $run, string $hook='opened'): ?object {
		$method = (string)$run->documents[$hook];
		$provider = $this->locator->locate(appId: $run->app);
		if ($provider === null || $this->timelineMethod->accepts(name: $method) === false || method_exists($provider, $method) === false) {
			$this->logger->warning('Portaliq: the ' . $hook . ' hook cannot be called', ['app' => $run->app]);
			return null;
		}

		$reflection = new ReflectionMethod($provider, $method);
		if ($reflection->isPublic() === false || $reflection->isStatic() === true) {
			return null;
		}

		return $provider;
	}//end hookProvider()

	/**
	 * What the hook is told about the subject: the session's, and only these.
	 *
	 * @param array<string, mixed> $subject The resolved subject.
	 *
	 * @return array{subjectRef: string, trust: string, identityType: string, audience: string}
	 */
	private function hookSubject(array $subject): array {
		return [
			'subjectRef' => (string)($subject['subjectRef'] ?? ''),
			'trust' => (string)($subject['trust'] ?? ''),
			'identityType' => (string)($subject['identityType'] ?? ''),
			'audience' => (string)($subject['audience'] ?? ''),
		];
	}//end hookSubject()
}//end class
