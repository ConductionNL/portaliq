<?php

/**
 * Portaliq Collection Documents Zip
 *
 * Packs the documents of several rows into one zip (board
 * commonground/PtInvoices "alles downloaden (zip)"), bounded in rows and
 * bytes. The caller proves every row is the subject's own and hands over the
 * listed entries with where their files live; this class only reads and packs.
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
 * @spec openspec/changes/table-foot-documents-zip/specs/portal-contribution-contract/spec.md#requirement-a-table-foot-may-download-the-documents-of-its-rows-as-one-zip
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service;

use OCA\Portaliq\Kernel\Contracts\PortalFileReaderInterface;
use ZipArchive;

/**
 * One zip from the listed documents of several proven rows.
 *
 * @spec openspec/changes/table-foot-documents-zip/specs/portal-contribution-contract/spec.md#requirement-a-table-foot-may-download-the-documents-of-its-rows-as-one-zip
 */
class CollectionDocumentsZip {

	/**
	 * The most rows one zip packs.
	 */
	public const MAX_ROWS = 100;

	/**
	 * The most bytes of files one zip packs (50 MB).
	 */
	public const MAX_BYTES = 52428800;

	/**
	 * The answer when the rows or their files pass the bounds.
	 */
	public const TOO_LARGE = 'too_large';

	/**
	 * Constructor.
	 *
	 * @param PortalFileReaderInterface $files Reads an owned object's file.
	 */
	public function __construct(
		private readonly PortalFileReaderInterface $files,
	) {
	}//end __construct()

	/**
	 * Pack the rows' documents into a temporary zip file.
	 *
	 * @param list<array{title?: string, entries: list<array<string, mixed>>}> $rows The proven rows, each with its listed entries (`title`, `file`).
	 *
	 * @return string The zip's path, '' when no row holds a file, or TOO_LARGE.
	 *
	 * @spec openspec/changes/table-foot-documents-zip/specs/portal-contribution-contract/spec.md#requirement-a-table-foot-may-download-the-documents-of-its-rows-as-one-zip
	 */
	public function pack(array $rows): string {
		if (count($rows) > self::MAX_ROWS) {
			return self::TOO_LARGE;
		}

		$files = $this->named(found: $this->filesOf(rows: $rows));
		if (is_string($files) === true || $files === []) {
			return $this->emptyOr(files: $files);
		}

		return $this->written(files: $files);
	}//end pack()

	/**
	 * TOO_LARGE as it is, '' for no files.
	 *
	 * @param array<string, \OCP\Files\File>|string $files The named files, or TOO_LARGE.
	 *
	 * @return string TOO_LARGE or ''.
	 *
	 * @spec openspec/changes/table-foot-documents-zip/specs/portal-contribution-contract/spec.md#requirement-a-table-foot-may-download-the-documents-of-its-rows-as-one-zip
	 */
	private function emptyOr(array|string $files): string {
		if (is_string($files) === true) {
			return $files;
		}

		return '';
	}//end emptyOr()

	/**
	 * Write the named files into a temporary zip.
	 *
	 * @param array<string, \OCP\Files\File> $files The files by their name in the zip.
	 *
	 * @return string The zip's path.
	 *
	 * @spec openspec/changes/table-foot-documents-zip/specs/portal-contribution-contract/spec.md#requirement-a-table-foot-may-download-the-documents-of-its-rows-as-one-zip
	 */
	private function written(array $files): string {
		$path = (string) tempnam(sys_get_temp_dir(), 'portaliq-zip-');
		$zip  = new ZipArchive();
		$zip->open($path, ZipArchive::OVERWRITE);
		foreach ($files as $name => $file) {
			$zip->addFromString($name, (string) $file->getContent());
		}

		$zip->close();

		return $path;
	}//end written()

	/**
	 * Every file the rows' entries point at, with the titles that name it.
	 *
	 * @param list<array{title?: string, entries: list<array<string, mixed>>}> $rows The rows.
	 *
	 * @return list<array{file: \OCP\Files\File, titles: list<mixed>}> The found files.
	 *
	 * @spec openspec/changes/table-foot-documents-zip/specs/portal-contribution-contract/spec.md#requirement-a-table-foot-may-download-the-documents-of-its-rows-as-one-zip
	 */
	private function filesOf(array $rows): array {
		$found = [];
		foreach ($rows as $row) {
			foreach ($row['entries'] as $entry) {
				$file = $this->fileOfEntry(entry: $entry);
				if ($file !== null) {
					$found[] = ['file' => $file, 'titles' => [($row['title'] ?? ''), ($entry['title'] ?? '')]];
				}
			}
		}

		return $found;
	}//end filesOf()

	/**
	 * The found files keyed by their unique name in the zip, or TOO_LARGE past the byte bound.
	 *
	 * @param list<array{file: \OCP\Files\File, titles: list<mixed>}> $found The found files.
	 *
	 * @return array<string, \OCP\Files\File>|string The files, or TOO_LARGE.
	 *
	 * @spec openspec/changes/table-foot-documents-zip/specs/portal-contribution-contract/spec.md#requirement-a-table-foot-may-download-the-documents-of-its-rows-as-one-zip
	 */
	private function named(array $found): array|string {
		$out   = [];
		$bytes = 0;
		foreach ($found as $one) {
			$bytes += (int) $one['file']->getSize();
			if ($bytes > self::MAX_BYTES) {
				return self::TOO_LARGE;
			}

			$out[$this->uniqueName(taken: $out, name: $this->nameOf(titles: $one['titles'], file: $one['file']))] = $one['file'];
		}

		return $out;
	}//end named()

	/**
	 * The file an entry points at, or null.
	 *
	 * @param array<string, mixed> $entry The listed entry.
	 *
	 * @return \OCP\Files\File|null
	 *
	 * @spec openspec/changes/table-foot-documents-zip/specs/portal-contribution-contract/spec.md#requirement-a-table-foot-may-download-the-documents-of-its-rows-as-one-zip
	 */
	private function fileOfEntry(array $entry): ?\OCP\Files\File {
		$where = ($entry['file'] ?? null);
		if (is_array($where) === false) {
			return null;
		}

		return $this->files->fileOf(where: $where);
	}//end fileOfEntry()

	/**
	 * `<row title> - <document title>.<ext>`, safe for a file name.
	 *
	 * @param list<mixed>     $titles The row's and the entry's title.
	 * @param \OCP\Files\File $file   The file.
	 *
	 * @return string The name.
	 *
	 * @spec openspec/changes/table-foot-documents-zip/specs/portal-contribution-contract/spec.md#requirement-a-table-foot-may-download-the-documents-of-its-rows-as-one-zip
	 */
	private function nameOf(array $titles, \OCP\Files\File $file): string {
		$own   = (string) $file->getName();
		$trimmed = array_map(static fn (mixed $title): string => trim((string) $title), $titles);
		$parts   = array_filter($trimmed, static fn (string $part): bool => $part !== '');
		$base  = implode(' - ', $parts);
		if ($base === '') {
			$base = pathinfo($own, PATHINFO_FILENAME);
		}

		$safe = trim((string) preg_replace('/[\\\\\/:*?"<>|\x00-\x1f]+/', '-', $base));
		if ($safe === '') {
			$safe = 'document';
		}

		return $safe.$this->dotted(ext: pathinfo($own, PATHINFO_EXTENSION));
	}//end nameOf()

	/**
	 * An extension with its dot, or '' for none.
	 *
	 * @param string $ext The extension.
	 *
	 * @return string Such as '.pdf', or ''.
	 *
	 * @spec openspec/changes/table-foot-documents-zip/specs/portal-contribution-contract/spec.md#requirement-a-table-foot-may-download-the-documents-of-its-rows-as-one-zip
	 */
	private function dotted(string $ext): string {
		if ($ext === '') {
			return '';
		}

		return '.'.$ext;
	}//end dotted()

	/**
	 * The name, with " (2)", " (3)" before the extension when it is taken.
	 *
	 * @param array<string, mixed> $taken The names taken so far, as keys.
	 * @param string               $name  The wanted name.
	 *
	 * @return string The free name.
	 *
	 * @spec openspec/changes/table-foot-documents-zip/specs/portal-contribution-contract/spec.md#requirement-a-table-foot-may-download-the-documents-of-its-rows-as-one-zip
	 */
	private function uniqueName(array $taken, string $name): string {
		$dot  = $this->dotted(ext: pathinfo($name, PATHINFO_EXTENSION));
		$stem = substr($name, 0, (strlen($name) - strlen($dot)));
		$free = $name;
		for ($n = 2; isset($taken[$free]) === true; $n++) {
			$free = $stem.' ('.$n.')'.$dot;
		}

		return $free;
	}//end uniqueName()
}//end class
