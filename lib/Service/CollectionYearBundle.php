<?php

/**
 * Portaliq Collection Year Bundle
 *
 * The papers of one year of a visitor's own collection as one zip, for
 * example every invoice of 2026. The rows come from the scoped collection
 * read, so only the visitor's own objects are packed; each object's files
 * come from the collection's own documents provider.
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
 * @spec openspec/changes/client-support-contract/tasks.md#task-7
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service;

use OCA\Portaliq\Kernel\Contracts\PortalAuditHookInterface;
use OCA\Portaliq\Kernel\Contracts\PortalFileReaderInterface;
use OCA\Portaliq\Kernel\Contracts\PortalObjectReaderInterface;

/**
 * Reads, selects and packs a year's papers; null when there is nothing to pack.
 *
 * @spec openspec/changes/client-support-contract/tasks.md#task-7
 */
class CollectionYearBundle {

	/**
	 * The most rows one year bundle reads.
	 */
	private const ROW_LIMIT = 500;

	/**
	 * Constructor.
	 *
	 * @param PortalObjectReaderInterface $reader    The scoped collection read.
	 * @param PortalCaseDocumentReader    $published The collection's documents provider.
	 * @param PortalFileReaderInterface   $files     Reads one file of an owned object.
	 * @param PortalAuditHookInterface    $audit     Records each packed object as a download.
	 * @param DocumentYearArchive         $archive   The year selection and the zip.
	 */
	public function __construct(
		private readonly PortalObjectReaderInterface $reader,
		private readonly PortalCaseDocumentReader $published,
		private readonly PortalFileReaderInterface $files,
		private readonly PortalAuditHookInterface $audit,
		private readonly DocumentYearArchive $archive,
	) {
	}//end __construct()

	/**
	 * The zip of the year's papers, or null when the collection offers none or the year has none.
	 *
	 * The collection opts in with `documents.year: {dateField, mimeType?}`. A
	 * collection whose papers need a per-paper check (`opened` or `terms`) is
	 * never bundled, because a zip would skip that check.
	 *
	 * @param array<string, mixed> $subject    The resolved subject.
	 * @param string               $app        The contributing app.
	 * @param array<string, mixed> $collection The subject's own collection, trust already met.
	 * @param string               $register   The register of the collection.
	 * @param string               $schema     The schema of the collection.
	 * @param int                  $year       The year asked for.
	 *
	 * @return string|null The zip's bytes.
	 *
	 * @spec openspec/changes/client-support-contract/tasks.md#task-7
	 */
	public function build(array $subject, string $app, array $collection, string $register, string $schema, int $year): ?string {
		$documents = ($collection['documents'] ?? null);
		$config    = $this->yearConfig(documents: $documents);
		if ($config === null) {
			return null;
		}

		$rows = $this->reader->readCollection(
			register: $register,
			schema: $schema,
			scopeField: (string)($collection['scopeField'] ?? 'subjectRef'),
			subjectRef: (string)($subject['subjectRef'] ?? ''),
			organisation: (string)($subject['organisation'] ?? ''),
			limit: self::ROW_LIMIT,
			scopeClaim: (string)($collection['scopeClaim'] ?? ''),
			contributingApp: $app,
			via: ($collection['via'] ?? null),
			audience: (string)($subject['audience'] ?? ''),
			fields: ($collection['fields'] ?? null),
			filter: (array)($collection['filter'] ?? [])
		);

		$files = [];
		foreach ($this->archive->idsOfYear(rows: $rows, dateField: $config['dateField'], year: $year) as $id) {
			$packed = $this->filesOf(app: $app, provider: (string)$documents['provider'], id: $id, mimeType: $config['mimeType']);
			if ($packed === []) {
				continue;
			}

			$files = array_merge($files, $packed);
			$this->audit->download(
				subjectRef: (string)($subject['subjectRef'] ?? ''),
				organisation: (string)($subject['organisation'] ?? ''),
				register: $register,
				schema: $schema,
				id: $id
			);
		}

		if ($files === []) {
			return null;
		}

		return $this->archive->build(files: $files);
	}//end build()

	/**
	 * The year declaration, or null when the collection does not offer a year bundle.
	 *
	 * @param mixed $documents The collection's `documents` declaration.
	 *
	 * @return array{dateField: string, mimeType: string}|null
	 */
	private function yearConfig(mixed $documents): ?array {
		if (is_array($documents) === false || is_string($documents['provider'] ?? null) === false
			|| isset($documents['opened']) === true || isset($documents['terms']) === true
		) {
			return null;
		}

		$year = ($documents['year'] ?? null);
		if (is_array($year) === false || is_string($year['dateField'] ?? null) === false || $year['dateField'] === '') {
			return null;
		}

		return ['dateField' => $year['dateField'], 'mimeType' => (string)($year['mimeType'] ?? 'application/pdf')];
	}//end yearConfig()

	/**
	 * The listed files of one owned object that have the mime type.
	 *
	 * @param string $app      The contributing app.
	 * @param string $provider The declared documents provider.
	 * @param string $id       The owned object's id.
	 * @param string $mimeType The mime type to pack.
	 *
	 * @return array<int, array{name: string, content: string}>
	 */
	private function filesOf(string $app, string $provider, string $id, string $mimeType): array {
		$files = [];
		foreach ($this->published->entries(appId: $app, method: $provider, caseId: $id) as $entry) {
			$file = ($entry['file'] ?? null);
			if (($entry['mimeType'] ?? '') !== $mimeType || is_array($file) === false) {
				continue;
			}

			$read = $this->files->readFile(
				register: (string)($file['register'] ?? ''),
				schema: (string)($file['schema'] ?? ''),
				id: (string)($file['id'] ?? ''),
				fileId: (string)($file['fileId'] ?? '')
			);
			if ($read !== null) {
				$files[] = $read;
			}
		}

		return $files;
	}//end filesOf()
}//end class
