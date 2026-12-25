<?php

/**
 * Portaliq Portal File Reader
 *
 * Resolves and streams a file attached to a contribution object through
 * OpenRegister's existing object-file store, on behalf of an authenticated
 * portal subject (portal-document-download — the read-side counterpart of
 * `PortalFileWriter`). OpenRegister already owns per-object file storage
 * (`FileService::getFile()` / `getFiles()` / `streamFile()`); this reader
 * reuses those services in-process so a download comes from the SAME object
 * folder an upload lands in — no new storage path, no duplicated file
 * plumbing, and no re-implementation of OpenRegister's RFC 6266
 * Content-Disposition sanitisation (`FileService::streamFile()` already
 * builds it — duplicating that logic here would risk drifting out of sync
 * with a security-sensitive header builder).
 *
 * SECURITY: like the object reader/writer and the file writer, this bypasses
 * OpenRegister's NC-user RBAC (portal subjects are not NC users) because
 * Portaliq is the trusted intermediary. The per-subject OWNERSHIP check is the
 * caller's responsibility and MUST have passed BEFORE either method here runs
 * (the controller re-reads the object through the scoped reader and only
 * calls this when the subject owns it) — this class never sees a subject it
 * should refuse, it only resolves/streams once ownership is proven. A file
 * that does not exist inside the OWNED object's own folder resolves to null
 * (`FileService::getFile()` looks up strictly within that folder), so a
 * foreign `fileId` can never resolve here — no existence oracle.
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
 * @spec openspec/specs/supplier-portal/spec.md#scoped-file-download-re-verifies-ownership-before-serving-a-byte
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service;

use OCA\Portaliq\Kernel\Contracts\PortalFileReaderInterface;
use OCP\AppFramework\Http\StreamResponse;
use OCP\Files\File;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Resolves and streams files attached to an object the subject already owns.
 *
 * @spec openspec/specs/supplier-portal/spec.md#scoped-file-download-re-verifies-ownership-before-serving-a-byte
 */
class PortalFileReader implements PortalFileReaderInterface {
	use ObjectFileLookup;

	/**
	 * OpenRegister's file service.
	 */
	private const FILE_SERVICE = 'OCA\\OpenRegister\\Service\\FileService';

	/**
	 * OpenRegister's object service — resolves an object UUID to a full
	 * ObjectEntity so the file service can locate its folder (see listFiles()).
	 */
	private const OBJECT_SERVICE = 'OCA\\OpenRegister\\Service\\ObjectService';

	/**
	 * Logged when the owned object cannot be resolved.
	 */
	private const ENTITY_LOOKUP_WARNING = 'Portaliq: object resolve for file read failed';

	/**
	 * Constructor.
	 *
	 * @param ContainerInterface $container For resolving OpenRegister's FileService.
	 * @param LoggerInterface $logger The logger.
	 */
	public function __construct(
		private readonly ContainerInterface $container,
		private readonly LoggerInterface $logger,
	) {
	}//end __construct()

	/**
	 * List the files attached to an object the subject already owns, as safe
	 * metadata only (id/name/size — the raw stored path is never included).
	 *
	 * This is EVERY file in the object's folder, including what staff added and
	 * never released. It is for the server's own use (finding a free name for an
	 * upload) and for a collection that opted into `filesDownload` on an object
	 * the subject wrote; a screen that shows a resident the organisation's
	 * files uses listReleasedFiles() instead (portaliq#798).
	 *
	 * The caller MUST have re-verified ownership through the scoped reader
	 * before calling this. Degrades to an empty list on any OR error or when
	 * OpenRegister is unavailable — a listing failure never surfaces as an
	 * error to the client, it simply shows no files.
	 *
	 * @param string $register The register slug/id.
	 * @param string $schema The schema slug/id.
	 * @param string $id The owned object's id (ownership already verified).
	 *
	 * @return array<int, array<string, mixed>> The attached files' safe metadata.
	 *
	 * @spec openspec/specs/supplier-portal/spec.md#identical-404-discipline-no-existence-oracle
	 */
	public function listFiles(string $register, string $schema, string $id): array {
		return $this->listing(register: $register, schema: $schema, id: $id, sharedFilesOnly: false);
	}//end listFiles()

	/**
	 * List only the files the organisation released on an object the subject
	 * already owns: the ones OpenRegister holds a share for, which is what
	 * publishing a file creates. An internal note or advice in the same folder
	 * is never listed (portaliq#798).
	 *
	 * The filter is OpenRegister's own (`FileService::getFiles(sharedFilesOnly:
	 * true)`), so the portal keeps no second publication rule of its own. The
	 * caller MUST have re-verified ownership before calling this, and degrades
	 * the same way listFiles() does.
	 *
	 * @param string $register The register slug/id.
	 * @param string $schema The schema slug/id.
	 * @param string $id The owned object's id (ownership already verified).
	 *
	 * @return array<int, array<string, mixed>> The released files' safe metadata.
	 *
	 * @spec openspec/specs/citizen-case-documents/spec.md
	 */
	public function listReleasedFiles(string $register, string $schema, string $id): array {
		return $this->listing(register: $register, schema: $schema, id: $id, sharedFilesOnly: true);
	}//end listReleasedFiles()

	/**
	 * List only the files carrying a tag on an object the subject already
	 * owns: the resident's own uploads (PortalFileWriter::TAG_FROM_APPLICANT),
	 * never what staff put in the same folder (cases-documents-on-the-case,
	 * REQ-CDC-004). Tags are OpenRegister's (`FileService::getFileTags()`).
	 * The caller MUST have re-verified ownership before calling this.
	 *
	 * @param string $register The register slug/id.
	 * @param string $schema The schema slug/id.
	 * @param string $id The owned object's id (ownership already verified).
	 * @param string $tag The tag a file must carry.
	 *
	 * @return array<int, array<string, mixed>> The tagged files' safe metadata.
	 *
	 * @spec openspec/specs/citizen-case-documents/spec.md#requirement-the-residents-own-uploads-stay-visible-and-nothing-else-from-the-folder-req-cdc-004
	 */
	public function listTaggedFiles(string $register, string $schema, string $id, string $tag): array {
		$fileService = $this->fileService();
		if ($fileService === null) {
			return [];
		}

		$tagged = [];
		foreach ($this->listFiles(register: $register, schema: $schema, id: $id) as $file) {
			try {
				$tags = $fileService->getFileTags((string)($file['id'] ?? ''));
			} catch (Throwable $e) {
				continue;
			}

			if (is_array($tags) === true && in_array($tag, $tags, true) === true) {
				$tagged[] = $file;
			}
		}

		return $tagged;
	}//end listTaggedFiles()

	/**
	 * The listing both public readers share.
	 *
	 * @param string $register The register slug/id.
	 * @param string $schema The schema slug/id.
	 * @param string $id The owned object's id (ownership already verified).
	 * @param bool $sharedFilesOnly Handed to OpenRegister unchanged.
	 *
	 * @return array<int, array<string, mixed>>
	 *
	 * @SuppressWarnings(PHPMD.BooleanArgumentFlag) -- mirrors OpenRegister's own
	 * getFiles(sharedFilesOnly) toggle, which it hands on as it is; the two
	 * public methods above are the named entry points.
	 */
	private function listing(string $register, string $schema, string $id, bool $sharedFilesOnly): array {
		$fileService = $this->fileService();
		if ($fileService === null) {
			return [];
		}

		$entity = $this->resolveObjectEntity(register: $register, schema: $schema, id: $id);
		if ($entity === null) {
			return [];
		}

		return $this->listedFiles(fileService: $fileService, entity: $entity, sharedFilesOnly: $sharedFilesOnly);
	}//end listing()

	/**
	 * The entity's files from OpenRegister, normalised; [] when the list fails.
	 *
	 * @param object $fileService     OpenRegister's file service.
	 * @param object $entity          The owned object's entity.
	 * @param bool   $sharedFilesOnly Handed to OpenRegister unchanged.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function listedFiles(object $fileService, object $entity, bool $sharedFilesOnly): array {
		try {
			$files = $fileService->getFiles(object: $entity, sharedFilesOnly: $sharedFilesOnly);
		} catch (Throwable $e) {
			$this->logger->warning('Portaliq: OR file list failed', ['reason' => $e->getMessage()]);
			return [];
		}

		if (is_array($files) === false) {
			return [];
		}

		$out = [];
		foreach ($files as $file) {
			$out[] = $this->normalise(file: $file);
		}

		return $out;
	}//end listedFiles()

	/**
	 * Stream a file attached to an object the subject already owns.
	 *
	 * The caller MUST have re-verified ownership through the scoped reader
	 * before calling this (a foreign or non-existent object id must never
	 * reach here). The file is resolved STRICTLY within the owned object's own
	 * folder (`FileService::getFile()`), so a `fileId` belonging to a
	 * different object's folder — or no file at all — resolves to null, never
	 * a stream. Fails closed to null on any OR error.
	 *
	 * @param string $register The register slug/id.
	 * @param string $schema The schema slug/id.
	 * @param string $id The owned object's id (ownership already verified).
	 * @param string $fileId The requested file's id (never trusted as a
	 *                       capability; scoped to the owned object's folder).
	 *
	 * @return StreamResponse|null The stream response, or null when the file
	 *                             cannot be resolved (identical to "does not
	 *                             exist" — no existence oracle).
	 *
	 * @spec openspec/specs/supplier-portal/spec.md#scoped-file-download-re-verifies-ownership-before-serving-a-byte
	 */
	public function streamFile(string $register, string $schema, string $id, string $fileId): ?StreamResponse {
		$fileService = $this->fileService();
		if ($fileService === null) {
			return null;
		}

		$entity = $this->resolveObjectEntity(register: $register, schema: $schema, id: $id);
		if ($entity === null) {
			return null;
		}

		return $this->streamOf(fileService: $fileService, entity: $entity, fileId: $fileId);
	}//end streamFile()

	/**
	 * The stream of one of the entity's files, or null when it is not a file or cannot be resolved.
	 *
	 * @param object $fileService OpenRegister's file service.
	 * @param object $entity      The owned object's entity.
	 * @param string $fileId      The requested file's id.
	 *
	 * @return StreamResponse|null
	 *
	 * @spec openspec/specs/supplier-portal/spec.md#scoped-file-download-re-verifies-ownership-before-serving-a-byte
	 */
	private function streamOf(object $fileService, object $entity, string $fileId): StreamResponse|null {
		try {
			$file = $fileService->getFile(object: $entity, file: $fileId);
			if ($file instanceof File === false) {
				return null;
			}

			return $fileService->streamFile($file);
		} catch (Throwable $e) {
			$this->logger->warning('Portaliq: OR file resolve failed', ['reason' => $e->getMessage()]);
			return null;
		}
	}//end streamOf()

	/**
	 * One of an owned object's files itself, for packing several into one zip
	 * (table-foot-documents-zip). The caller proves ownership first, as for
	 * streamFile.
	 *
	 * @param array<string, mixed> $where Where the file lives: `register`, `schema`, `id`, `fileId`.
	 *
	 * @return File|null The file, or null when it is not one or cannot be resolved.
	 *
	 * @spec openspec/changes/table-foot-documents-zip/specs/portal-contribution-contract/spec.md#requirement-a-table-foot-may-download-the-documents-of-its-rows-as-one-zip
	 */
	public function fileOf(array $where): ?File {
		$fileService = $this->fileService();
		if ($fileService === null) {
			return null;
		}

		try {
			return $this->resolvedFile(fileService: $fileService, where: $where);
		} catch (Throwable $e) {
			$this->logger->warning('Portaliq: OR file resolve failed', ['reason' => $e->getMessage()]);
			return null;
		}
	}//end fileOf()

	/**
	 * The file at `where` in the owned object's own folder, or null.
	 *
	 * @param object               $fileService OpenRegister's file service.
	 * @param array<string, mixed> $where       Where the file lives.
	 *
	 * @return File|null
	 *
	 * @spec openspec/changes/table-foot-documents-zip/specs/portal-contribution-contract/spec.md#requirement-a-table-foot-may-download-the-documents-of-its-rows-as-one-zip
	 */
	private function resolvedFile(object $fileService, array $where): ?File {
		$entity = $this->resolveObjectEntity(
			register: (string) ($where['register'] ?? ''),
			schema: (string) ($where['schema'] ?? ''),
			id: (string) ($where['id'] ?? '')
		);
		if ($entity === null) {
			return null;
		}

		$file = $fileService->getFile(object: $entity, file: (string) ($where['fileId'] ?? ''));
		if ($file instanceof File === false) {
			return null;
		}

		return $file;
	}//end resolvedFile()
}//end class
