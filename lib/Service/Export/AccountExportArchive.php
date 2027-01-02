<?php

/**
 * Portaliq Account Export Archive
 *
 * Packs the collections a resident's screens read as one zip: a JSON file
 * per collection and an index naming them.
 *
 * @category Service
 * @package  OCA\Portaliq\Service\Export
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
 * @spec openspec/changes/archive/2026-12-05-download-everything-we-hold/tasks.md#1
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Export;

use RuntimeException;
use ZipArchive;

/**
 * One zip of the parts, built in a temporary file and read back.
 *
 * @spec openspec/changes/archive/2026-12-05-download-everything-we-hold/tasks.md#1
 */
final class AccountExportArchive {

	/**
	 * The JSON flags of every file in the zip.
	 *
	 * @var int
	 */
	private const JSON_FLAGS = (JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

	/**
	 * The zip's bytes.
	 *
	 * @param array<int, array{app: string, collection: string, title: string, rows: array}> $parts       The collections and their rows.
	 * @param string                                                                          $generatedAt When it was made, ISO 8601.
	 *
	 * @return string
	 *
	 * @throws RuntimeException When the zip cannot be written.
	 *
	 * @spec openspec/changes/archive/2026-12-05-download-everything-we-hold/tasks.md#1
	 */
	public function build(array $parts, string $generatedAt): string {
		$path = tempnam(sys_get_temp_dir(), 'pq-export-');
		if ($path === false) {
			throw new RuntimeException('No temporary file for the export');
		}

		try {
			$this->write(path: $path, parts: $parts, generatedAt: $generatedAt);

			return (string)file_get_contents($path);
		} finally {
			if (is_file($path) === true) {
				unlink($path);
			}
		}
	}//end build()

	/**
	 * Write the zip to a file: one JSON file per part and an index.
	 *
	 * @param string                                                                          $path        The file.
	 * @param array<int, array{app: string, collection: string, title: string, rows: array}> $parts       The collections and their rows.
	 * @param string                                                                          $generatedAt When it was made, ISO 8601.
	 *
	 * @return void
	 *
	 * @throws RuntimeException When the zip cannot be opened.
	 */
	private function write(string $path, array $parts, string $generatedAt): void {
		$zip = new ZipArchive();
		if ($zip->open($path, ZipArchive::OVERWRITE) !== true) {
			throw new RuntimeException('The export zip cannot be opened');
		}

		$index = $this->addParts(zip: $zip, parts: $parts);
		$zip->addFromString('index.json', json_encode(['generatedAt' => $generatedAt, 'files' => $index], self::JSON_FLAGS));
		$zip->close();
	}//end write()

	/**
	 * Add each part's rows as its own JSON file.
	 *
	 * @param ZipArchive                                                                      $zip   The open zip.
	 * @param array<int, array{app: string, collection: string, title: string, rows: array}> $parts The collections and their rows.
	 *
	 * @return list<array{file: string, app: string, collection: string, title: string, count: int}> The index entries.
	 */
	private function addParts(ZipArchive $zip, array $parts): array {
		$index = [];
		foreach ($parts as $part) {
			$file    = $this->fileName(part: $part, taken: array_column($index, 'file'));
			$index[] = [
				'file'       => $file,
				'app'        => $part['app'],
				'collection' => $part['collection'],
				'title'      => $part['title'],
				'count'      => count($part['rows']),
			];
			$zip->addFromString($file, json_encode(array_values($part['rows']), self::JSON_FLAGS));
		}

		return $index;
	}//end addParts()

	/**
	 * A safe, unique file name for a part: <app>/<collection>.json.
	 *
	 * @param array{app: string, collection: string} $part  The part.
	 * @param array<int, string>                      $taken The names already used.
	 *
	 * @return string
	 */
	private function fileName(array $part, array $taken): string {
		$app  = $this->slug(value: $part['app'], fallback: 'app');
		$name = $this->slug(value: $part['collection'], fallback: 'collection');
		$file = $app . '/' . $name . '.json';
		$next = 2;
		while (in_array($file, $taken, true) === true) {
			$file = $app . '/' . $name . '-' . $next . '.json';
			$next++;
		}

		return $file;
	}//end fileName()

	/**
	 * Letters, digits, dash and underscore only.
	 *
	 * @param string $value    The raw name.
	 * @param string $fallback The name when nothing is left.
	 *
	 * @return string
	 */
	private function slug(string $value, string $fallback): string {
		$slug = trim((string)preg_replace('/[^A-Za-z0-9_-]+/', '-', $value), '-');
		if ($slug === '') {
			return $fallback;
		}

		return $slug;
	}//end slug()
}//end class
