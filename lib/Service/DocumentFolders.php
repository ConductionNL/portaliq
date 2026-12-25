<?php

/**
 * Document folders
 *
 * Groups an organisation's documents in the folders of the documents page,
 * with a count each, newest first.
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
 * @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md#requirement-documents-are-grouped-in-folders-req-csp-008
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service;

/**
 * Folder counts and folder contents for the documents page.
 */
class DocumentFolders {
	public const ALL = 'all';

	private const FOLDERS = ['contracts', 'serviceLevels', 'privacy', 'invoices', 'reports'];

	/**
	 * The folders with a count each, "all" first. A document with a missing
	 * or unknown folder counts only in "all".
	 *
	 * @param array<int, array<string, mixed>> $documents The documents.
	 *
	 * @return array<string, int>
	 */
	public function counts(array $documents): array {
		$counts = [self::ALL => count($documents)];
		foreach (self::FOLDERS as $folder) {
			$counts[$folder] = 0;
		}

		foreach ($documents as $document) {
			$folder = (string)($document['folder'] ?? '');
			if (isset($counts[$folder]) === true && $folder !== self::ALL) {
				$counts[$folder]++;
			}
		}

		return $counts;
	}//end counts()

	/**
	 * The documents of one folder, newest first; "all" returns every document.
	 *
	 * @param array<int, array<string, mixed>> $documents The documents.
	 * @param string                           $folder    The folder.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function inFolder(array $documents, string $folder): array {
		$picked = array_values(
			array_filter(
				$documents,
				static fn (array $document): bool => $folder === self::ALL || ($document['folder'] ?? '') === $folder
			)
		);

		usort(
			$picked,
			static fn (array $a, array $b): int => strcmp((string)($b['date'] ?? ''), (string)($a['date'] ?? ''))
		);

		return $picked;
	}//end inFolder()
}//end class
