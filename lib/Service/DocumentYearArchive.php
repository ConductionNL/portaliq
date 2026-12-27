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
	 * @param array<int, mixed>                    $rows      The visitor's own rows, already scoped.
	 * @param array{dateField: string, year: int} $selection The row field that carries the date, and the year asked for.
	 *
	 * @return array<int, string>
	 *
	 * @spec openspec/changes/client-support-contract/tasks.md#task-7
	 */
	public function idsOfYear(array $rows, array $selection): array {
		$ids = [];
		foreach ($rows as $row) {
			$id = $this->idInYear(row: $row, selection: $selection);
			if ($id !== '') {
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
		$path = $this->temporaryPath();
		try {
			$this->pack(path: $path, files: $files);
			return (string)file_get_contents($path);
		} finally {
			$this->removeFile(path: $path);
		}
	}//end build()

	/**
	 * The row's id when its date falls in the year, else ''.
	 *
	 * @param mixed                                $row       The row.
	 * @param array{dateField: string, year: int} $selection The date field and the year.
	 *
	 * @return string
	 */
	private function idInYear(mixed $row, array $selection): string {
		if (is_array($row) === false || $this->yearOf(date: ($row[$selection['dateField']] ?? null)) !== $selection['year']) {
			return '';
		}

		return $this->idOf(row: $row);
	}//end idInYear()

	/**
	 * The year a date starts with, or null when it does not start with four digits and a dash.
	 *
	 * @param mixed $date The date as the row carries it.
	 *
	 * @return integer|null
	 */
	private function yearOf(mixed $date): ?int {
		if (is_string($date) === false || preg_match('/^(\d{4})-/', $date, $match) !== 1) {
			return null;
		}

		return (int)$match[1];
	}//end yearOf()

	/**
	 * The row's id: `id`, else `uuid`, else `@self.id`, else ''.
	 *
	 * @param array<string, mixed> $row The row.
	 *
	 * @return string
	 */
	private function idOf(array $row): string {
		$self       = ($row['@self'] ?? []);
		$candidates = [($row['id'] ?? null), ($row['uuid'] ?? null)];
		if (is_array($self) === true) {
			$candidates[] = ($self['id'] ?? null);
		}

		foreach ($candidates as $candidate) {
			$text = $this->textOf(value: $candidate);
			if ($text !== '') {
				return $text;
			}
		}

		return '';
	}//end idOf()

	/**
	 * A string or integer as text, anything else as ''.
	 *
	 * @param mixed $value The value.
	 *
	 * @return string
	 */
	private function textOf(mixed $value): string {
		if (is_string($value) === false && is_int($value) === false) {
			return '';
		}

		return (string)$value;
	}//end textOf()

	/**
	 * A fresh temporary file to build the zip in.
	 *
	 * @return string The path.
	 *
	 * @throws RuntimeException When none can be made.
	 */
	private function temporaryPath(): string {
		$path = tempnam(sys_get_temp_dir(), 'pq-year-');
		if ($path === false) {
			throw new RuntimeException('No temporary file for the year archive');
		}

		return $path;
	}//end temporaryPath()

	/**
	 * Write the files into a zip at the path.
	 *
	 * @param string                                           $path  The temporary file.
	 * @param array<int, array{name: string, content: string}> $files The files.
	 *
	 * @return void
	 *
	 * @throws RuntimeException When the zip cannot be opened.
	 */
	private function pack(string $path, array $files): void {
		$zip = new ZipArchive();
		if ($zip->open($path, ZipArchive::OVERWRITE) !== true) {
			throw new RuntimeException('The year archive cannot be opened');
		}

		$taken = [];
		foreach ($files as $file) {
			$taken[] = $this->freeName(name: $this->safeName(name: $file['name']), taken: $taken);
			$zip->addFromString(end($taken), $file['content']);
		}

		$zip->close();
	}//end pack()

	/**
	 * Remove the temporary file when it is still there.
	 *
	 * @param string $path The temporary file.
	 *
	 * @return void
	 */
	private function removeFile(string $path): void {
		if (is_file($path) === true) {
			unlink($path);
		}
	}//end removeFile()

	/**
	 * A file name without folders or control characters, never empty.
	 *
	 * @param string $name The name as the file carries it.
	 *
	 * @return string
	 */
	private function safeName(string $name): string {
		$base = (string)preg_replace('/[\x00-\x1F\x7F]/', '', basename(str_replace('\\', '/', $name)));
		if (in_array($base, ['', '.', '..'], true) === true) {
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
		[$stem, $ext] = $this->nameParts(name: $name);
		$candidate    = $name;
		$next         = 2;
		while (in_array($candidate, $taken, true) === true) {
			$candidate = $stem . ' (' . $next . ')' . $ext;
			$next++;
		}

		return $candidate;
	}//end freeName()

	/**
	 * The name's stem and its extension (with the dot); a leading dot is part of the stem.
	 *
	 * @param string $name The name.
	 *
	 * @return array{0: string, 1: string}
	 */
	private function nameParts(string $name): array {
		$dot = strrpos($name, '.');
		if ($dot === false || $dot === 0) {
			return [$name, ''];
		}

		return [substr($name, 0, $dot), substr($name, $dot)];
	}//end nameParts()
}//end class
