<?php

/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * Matched File Name: the name of the attached file a search hit was found
 * through, and nothing else about that file.
 *
 * @category Service
 * @package  OCA\Portaliq\Service
 * @author   Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license  EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 * @link     https://conduction.nl
 *
 * @spec openspec/changes/archive/2026-11-30-portal-public-search/specs/portal-public-search/spec.md#requirement-search-must-reach-text-extracted-from-attached-files
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service;

/**
 * Reads the matched file's base name from a search row's `@self`.
 *
 * @spec openspec/changes/archive/2026-11-30-portal-public-search/specs/portal-public-search/spec.md#requirement-search-must-reach-text-extracted-from-attached-files
 */
class MatchedFileName {

	/**
	 * The longest matched file name a result carries.
	 */
	public const MAX_LENGTH = 255;

	/**
	 * The name of the attached file a row was found through, or null.
	 *
	 * OpenRegister answers a hit in a file's extracted text as the object
	 * that owns the file, and names that file in `@self.matchedFile`. The
	 * result carries the name only: never the file's id, its text, the
	 * chunk's score or a path inside an archive, so the answer says where
	 * the term was found without handing out a way to the file itself.
	 *
	 * @param array<string, mixed> $self The row's `@self` envelope.
	 *
	 * @return string|null
	 *
	 * @spec openspec/changes/archive/2026-11-30-portal-public-search/specs/portal-public-search/spec.md#requirement-search-must-reach-text-extracted-from-attached-files
	 */
	public function nameIn(array $self): ?string {
		$name = $self['matchedFile'] ?? null;
		if (is_string($name) === false) {
			return null;
		}

		$name = trim(basename(str_replace('\\', '/', $name)));
		if ($name === '') {
			return null;
		}

		return mb_substr($name, 0, self::MAX_LENGTH);
	}//end nameIn()
}//end class
