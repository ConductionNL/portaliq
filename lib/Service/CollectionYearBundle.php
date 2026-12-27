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
	 * @param array<string, mixed> $ask The request: `subject`, `app`, `collection` (the subject's own, trust
	 *                                  already met), its `register` and `schema`, and the `year`.
	 *
	 * @return string|null The zip's bytes.
	 *
	 * @spec openspec/changes/client-support-contract/tasks.md#task-7
	 */
	public function build(array $ask): ?string {
		$config = $this->yearConfig(documents: ($ask['collection']['documents'] ?? null));
		if ($config === null) {
			return null;
		}

		$ask   = ($ask + $config);
		$files = [];
		foreach ($this->idsOf(ask: $ask) as $id) {
			$files = array_merge($files, $this->packedOf(ask: $ask, id: $id));
		}

		if ($files === []) {
			return null;
		}

		return $this->archive->build(files: $files);
	}//end build()

	/**
	 * The year declaration with the provider, or null when the collection does not offer a year bundle.
	 *
	 * @param mixed $documents The collection's `documents` declaration.
	 *
	 * @return array{provider: string, dateField: string, mimeType: string}|null
	 */
	private function yearConfig(mixed $documents): ?array {
		if ($this->bundlable(documents: $documents) === false) {
			return null;
		}

		$dateField = $this->dateFieldOf(year: ($documents['year'] ?? null));
		if ($dateField === '') {
			return null;
		}

		return [
			'provider'  => (string)$documents['provider'],
			'dateField' => $dateField,
			'mimeType'  => (string)($documents['year']['mimeType'] ?? 'application/pdf'),
		];
	}//end yearConfig()

	/**
	 * Whether the documents name a provider and need no per-paper check.
	 *
	 * @param mixed $documents The collection's `documents` declaration.
	 *
	 * @return bool
	 */
	private function bundlable(mixed $documents): bool {
		if (is_array($documents) === false || is_string($documents['provider'] ?? null) === false) {
			return false;
		}

		return isset($documents['opened']) === false && isset($documents['terms']) === false;
	}//end bundlable()

	/**
	 * The year declaration's date field, or '' when it has none.
	 *
	 * @param mixed $year The `documents.year` declaration.
	 *
	 * @return string
	 */
	private function dateFieldOf(mixed $year): string {
		if (is_array($year) === false || is_string($year['dateField'] ?? null) === false) {
			return '';
		}

		return $year['dateField'];
	}//end dateFieldOf()

	/**
	 * The ids of the subject's own rows dated in the asked year.
	 *
	 * @param array<string, mixed> $ask The bundle request with its year declaration.
	 *
	 * @return array<int, string>
	 */
	private function idsOf(array $ask): array {
		return $this->archive->idsOfYear(rows: $this->rowsOf(ask: $ask), selection: ['dateField' => $ask['dateField'], 'year' => $ask['year']]);
	}//end idsOf()

	/**
	 * The subject's own rows of the collection, read with the collection's own scope.
	 *
	 * @param array<string, mixed> $ask The bundle request.
	 *
	 * @return array<int, mixed>
	 */
	private function rowsOf(array $ask): array {
		$subject    = $ask['subject'];
		$collection = $ask['collection'];
		$scope      = [
			'register'        => $ask['register'],
			'schema'          => $ask['schema'],
			'scopeField'      => (string)($collection['scopeField'] ?? 'subjectRef'),
			'subjectRef'      => (string)($subject['subjectRef'] ?? ''),
			'organisation'    => (string)($subject['organisation'] ?? ''),
			'limit'           => self::ROW_LIMIT,
			'scopeClaim'      => (string)($collection['scopeClaim'] ?? ''),
			'contributingApp' => $ask['app'],
		];

		return $this->reader->readCollection(...array_merge($scope, $this->narrowingOf(subject: $subject, collection: $collection)));
	}//end rowsOf()

	/**
	 * The collection's join, audience, projection and filter, as named arguments of the scoped read.
	 *
	 * @param array<string, mixed> $subject    The resolved subject.
	 * @param array<string, mixed> $collection The subject's own collection.
	 *
	 * @return array{via: mixed, audience: string, fields: mixed, filter: array<mixed>}
	 */
	private function narrowingOf(array $subject, array $collection): array {
		return [
			'via'      => ($collection['via'] ?? null),
			'audience' => (string)($subject['audience'] ?? ''),
			'fields'   => ($collection['fields'] ?? null),
			'filter'   => (array)($collection['filter'] ?? []),
		];
	}//end narrowingOf()

	/**
	 * The files one owned object adds to the zip; the object is audited as a download when it adds any.
	 *
	 * @param array<string, mixed> $ask The bundle request with its year declaration.
	 * @param string               $id  The owned object's id.
	 *
	 * @return array<int, array{name: string, content: string}>
	 */
	private function packedOf(array $ask, string $id): array {
		$files = [];
		foreach ($this->published->entries(appId: $ask['app'], method: $ask['provider'], caseId: $id) as $entry) {
			$read = $this->readEntry(entry: $entry, mimeType: $ask['mimeType']);
			if ($read !== null) {
				$files[] = $read;
			}
		}

		if ($files !== []) {
			$this->recordDownload(ask: $ask, id: $id);
		}

		return $files;
	}//end packedOf()

	/**
	 * Record a packed object as the subject's download in the audit trail.
	 *
	 * @param array<string, mixed> $ask The bundle request.
	 * @param string               $id  The packed object's id.
	 *
	 * @return void
	 */
	private function recordDownload(array $ask, string $id): void {
		$who = [
			'subjectRef'   => (string)($ask['subject']['subjectRef'] ?? ''),
			'organisation' => (string)($ask['subject']['organisation'] ?? ''),
		];
		$this->audit->download(...array_merge($who, ['register' => $ask['register'], 'schema' => $ask['schema'], 'id' => $id]));
	}//end recordDownload()

	/**
	 * One listed paper's name and content when it has the mime type, else null.
	 *
	 * @param array<string, mixed> $entry    The provider's entry.
	 * @param string               $mimeType The mime type to pack.
	 *
	 * @return array{name: string, content: string}|null
	 */
	private function readEntry(array $entry, string $mimeType): ?array {
		$file = ($entry['file'] ?? null);
		if (($entry['mimeType'] ?? '') !== $mimeType || is_array($file) === false) {
			return null;
		}

		return $this->files->readFile(file: $file);
	}//end readEntry()
}//end class
