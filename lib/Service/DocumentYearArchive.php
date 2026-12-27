<?php

/**
 * Portaliq Document Year Archive
 *
 * Picks the rows of one year by a declared date field and packs their files
 * as one zip, so a visitor can download a year's papers (for example a
 * year's invoices) at once.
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

use RuntimeException;
use ZipArchive;

/**
 * The year selection and the zip of a year's files; reads nothing itself.
 *
 * @spec openspec/changes/client-support-contract/tasks.md#task-7
 */
final class DocumentYearArchive {

	/**
	 * The ids of the rows whose date field falls in the year, in row order.
	 *
	 * A row without an id, or whose date does not start with a four-digit
	 * year, is left out.
	 *
	 * @param array<int, mixed> $rows      The visitor's own rows, already scoped.
	 * @param string            $dateField The row field that carries the date.
	 * @param int               $year      The year asked for.
	 *
	 * @return array<int, string>
	 *
	 * @spec openspec/changes/client-support-contract/tasks.md#task-7
	 */
	public function idsOfYear(array $rows, string $dateField, int $year): array {
		$ids = [];
		foreach ($rows as $row) {
			if (is_array($row) === false) {
				continue;
			}

			$id   = $this->idOf(row: $row);
			$date = ($row[$dateField] ?? null);
			if ($id === '' || is_string($date) === false || preg_match('/^(\d{4})-/', $date, $match) !== 1) {
				continue;
			}

			if ((int)$match[1] === $year) {
				$ids[] = $id;
			}
		}

		return $ids;
	}//end idsOfYear()

	/**
	 * The zip of the files, each under its own name; a repeated name gets a number.
	 *
	 * @param array<int, array{name: string, content: string}> $files The files to pack.
	 *
	 * @return string The zip's bytes.
	 *
	 * @throws RuntimeException When no temporary file or zip can be made.
	 *
	 * @spec openspec/changes/client-support-contract/tasks.md#task-7
	 */
	public function build(array $files): string {
		$path = tempnam(sys_get_temp_dir(), 'pq-year-');
		if ($path === false) {
			throw new RuntimeException('No temporary file for the year archive');
		}

		try {
			$zip = new ZipArchive();
			if ($zip->open($path, ZipArchive::OVERWRITE) !== true) {
				throw new RuntimeException('The year archive cannot be opened');
			}

			$taken = [];
			foreach ($files as $file) {
				$name    = $this->freeName(name: $this->safeName(name: $file['name']), taken: $taken);
				$taken[] = $name;
				$zip->addFromString($name, $file['content']);
			}

			$zip->close();

			return (string)file_get_contents($path);
		} finally {
			if (is_file($path) === true) {
				unlink($path);
			}
		}
	}//end build()

	/**
	 * The row's id: `id`, else `uuid`, else `@self.id`.
	 *
	 * @param array<string, mixed> $row The row.
	 *
	 * @return string The id, or '' when the row has none.
	 */
	private function idOf(array $row): string {
		$self = ($row['@self'] ?? []);
		if (is_array($self) === false) {
			$self = [];
		}

		foreach ([($row['id'] ?? null), ($row['uuid'] ?? null), ($self['id'] ?? null)] as $candidate) {
			if ((is_string($candidate) === true || is_int($candidate) === true) && (string)$candidate !== '') {
				return (string)$candidate;
			}
		}

		return '';
	}//end idOf()

	/**
	 * A file name without folders or control characters, never empty.
	 *
	 * @param string $name The name as the file carries it.
	 *
	 * @return string
	 */
	private function safeName(string $name): string {
		$base = basename(str_replace('\\', '/', $name));
		$base = (string)preg_replace('/[\x00-\x1F\x7F]/', '', $base);
		if ($base === '' || $base === '.' || $base === '..') {
			return 'document';
		}

		return $base;
	}//end safeName()

	/**
	 * The name, or the name with " (2)", " (3)" before its extension when taken.
	 *
	 * @param string             $name  The wanted name.
	 * @param array<int, string> $taken The names already in the zip.
	 *
	 * @return string
	 */
	private function freeName(string $name, array $taken): string {
		if (in_array($name, $taken, true) === false) {
			return $name;
		}

		$dot  = strrpos($name, '.');
		$stem = $name;
		$ext  = '';
		if ($dot !== false && $dot > 0) {
			$stem = substr($name, 0, $dot);
			$ext  = substr($name, $dot);
		}

		$next = 2;
		while (in_array($stem . ' (' . $next . ')' . $ext, $taken, true) === true) {
			$next++;
		}

		return $stem . ' (' . $next . ')' . $ext;
	}//end freeName()
}//end class
