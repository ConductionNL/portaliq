<?php

/**
 * Portaliq Uploaded File
 *
 * One multipart upload read into a sanitised name and its bytes.
 *
 * @category Service
 * @package  OCA\Portaliq\Kernel\Support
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
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-subject-must-be-able-to-upload-into-a-declared-file-field-of-an-object-they-own
 */

declare(strict_types=1);

namespace OCA\Portaliq\Kernel\Support;

use OCA\Portaliq\Kernel\Contracts\UploadedFileInterface;

/**
 * Reads an upload the way every portal upload is read: the client's path is
 * never trusted.
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-subject-must-be-able-to-upload-into-a-declared-file-field-of-an-object-they-own
 */
final class UploadedFile implements UploadedFileInterface {
	/**
	 * Read an upload into a {name, content} pair, or null when there is
	 * nothing usable: an error, no readable temporary file, or no bytes.
	 *
	 * The name is reduced to its basename, never a client path, and becomes
	 * `upload` when that leaves nothing.
	 *
	 * @param mixed $uploaded The entry from IRequest::getUploadedFile().
	 *
	 * @return array{name: string, content: string}|null
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-subject-must-be-able-to-upload-into-a-declared-file-field-of-an-object-they-own
	 */
	public function read(mixed $uploaded): ?array {
		$content = $this->contentOf(uploaded: $uploaded);
		if ($content === null) {
			return null;
		}

		return ['name' => $this->nameOf(uploaded: $uploaded), 'content' => $content];
	}//end read()

	/**
	 * The bytes of an upload that arrived without error and can be read, or null.
	 *
	 * @param mixed $uploaded The entry of `$_FILES` for the upload.
	 *
	 * @return string|null
	 */
	private function contentOf(mixed $uploaded): ?string {
		$tmpName = (string)($uploaded['tmp_name'] ?? '');
		if ((int)($uploaded['error'] ?? 1) !== 0 || $tmpName === '' || is_readable($tmpName) === false) {
			return null;
		}

		$content = file_get_contents($tmpName);
		if ($content === false) {
			return null;
		}

		return $content;
	}//end contentOf()

	/**
	 * The upload's file name without a path, `upload` when it has none.
	 *
	 * @param mixed $uploaded The entry of `$_FILES` for the upload.
	 *
	 * @return string
	 */
	private function nameOf(mixed $uploaded): string {
		$fileName = basename((string)($uploaded['name'] ?? 'upload'));
		if ($fileName === '' || $fileName === '.' || $fileName === '..') {
			return 'upload';
		}

		return $fileName;
	}//end nameOf()
}//end class
