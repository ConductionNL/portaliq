<?php

/**
 * Files a resident sends with an endpoint row action.
 *
 * @category Contribution
 * @package  OCA\Portaliq\Contribution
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
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-an-endpoint-row-action-may-carry-the-files-the-resident-adds-req-raf-001
 */

declare(strict_types=1);

namespace OCA\Portaliq\Contribution;

use OCA\Portaliq\Kernel\Contracts\RowActionFilesInterface;
use OCP\IRequest;

/**
 * The `files` declaration of an endpoint row action, and the uploads it lets through.
 *
 * A row action forwarded only its whitelisted text fields, so a resident who
 * answered a question on their case could not attach the document the answer
 * was about. An action may now declare `files: {field, max?, maxBytes?}`: the
 * dialog offers a file input, the portal reads the uploads under `field`,
 * checks their number and size, and forwards them multipart beside the
 * fields. Nothing else changes: an action without `files` forwards JSON as
 * before, and uploads sent to one are never read.
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-an-endpoint-row-action-may-carry-the-files-the-resident-adds-req-raf-001
 */
class RowActionFiles implements RowActionFilesInterface {

	private const FIELD_NAME = '/^[a-zA-Z][a-zA-Z0-9_]*$/';

	/**
	 * Files per forward when the action names no `max`.
	 */
	public const DEFAULT_MAX = 5;

	/**
	 * The most files any action may ask for.
	 */
	public const HARD_MAX = 10;

	/**
	 * Bytes per file when the action names no `maxBytes` (10 MiB).
	 */
	public const DEFAULT_MAX_BYTES = 10485760;

	/**
	 * The most bytes per file any action may allow (25 MiB).
	 */
	public const HARD_MAX_BYTES = 26214400;

	/**
	 * The longest `label` over a file input.
	 */
	private const MAX_LABEL_LENGTH = 200;

	/**
	 * Keep a well-formed `files` declaration on an endpoint row action, drop it otherwise.
	 *
	 * The field must be a plain name that is not a whitelisted text field and
	 * not the row field, so a file part can never stand in for the row id.
	 *
	 * @param array<string, mixed> $action    The action.
	 * @param list<string>         $whitelist The action's text fields.
	 *
	 * @return array<string, mixed> The action, `files` as `{field, max, maxBytes}` or absent.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-an-endpoint-row-action-may-carry-the-files-the-resident-adds-req-raf-001
	 */
	public function normalise(array $action, array $whitelist): array {
		$declared = ($action['files'] ?? null);
		unset($action['files']);
		if (is_array($declared) === false) {
			return $action;
		}

		$field = $this->fileField(declared: $declared, action: $action, whitelist: $whitelist);
		if ($field === null) {
			return $action;
		}

		$action['files'] = $this->filesOf(declared: $declared, field: $field);

		return $action;
	}//end normalise()

	/**
	 * The declared file field when it is a plain name that is neither a text field nor the row field.
	 *
	 * @param array<string, mixed> $declared  The declared `files`.
	 * @param array<string, mixed> $action    The action, without `files`.
	 * @param list<string>         $whitelist The action's text fields.
	 *
	 * @return string|null
	 */
	private function fileField(array $declared, array $action, array $whitelist): string|null {
		$field = ($declared['field'] ?? null);
		if (is_string($field) === false
			|| preg_match(self::FIELD_NAME, $field) !== 1
			|| in_array($field, $whitelist, true) === true
			|| $field === ($action['rowField'] ?? null)
		) {
			return null;
		}

		return $field;
	}//end fileField()

	/**
	 * The `files` declaration: the field and its bounded count and size.
	 *
	 * @param array<string, mixed> $declared The declared `files`.
	 * @param string               $field    The file field.
	 *
	 * @return array{field: string, max: int, maxBytes: int, label?: string}
	 */
	private function filesOf(array $declared, string $field): array {
		$files = [
			'field' => $field,
			'max' => $this->bounded(value: ($declared['max'] ?? null), default: self::DEFAULT_MAX, ceiling: self::HARD_MAX),
			'maxBytes' => $this->bounded(value: ($declared['maxBytes'] ?? null), default: self::DEFAULT_MAX_BYTES, ceiling: self::HARD_MAX_BYTES),
		];

		// The words over the file input of an endpoint form (an-endpoint-form-may-carry-files).
		$label = ($declared['label'] ?? null);
		if (is_string($label) === true && trim($label) !== '' && mb_strlen($label) <= self::MAX_LABEL_LENGTH) {
			$files['label'] = trim($label);
		}

		return $files;
	}//end filesOf()

	/**
	 * The uploads under the declared field, or the reason they are refused.
	 *
	 * @param array<string, mixed> $action  The normalised action.
	 * @param IRequest             $request The portal request.
	 *
	 * @return array{files: list<array{name: string, type: string, tmp_name: string, size: int}>, error: string|null}
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-an-endpoint-row-action-may-carry-the-files-the-resident-adds-req-raf-001
	 */
	public function collect(array $action, IRequest $request): array {
		$declared = ($action['files'] ?? null);
		if (is_array($declared) === false || is_string($declared['field'] ?? null) === false) {
			return ['files' => [], 'error' => null];
		}

		$files = $this->uploads(uploaded: $request->getUploadedFile($declared['field']));
		$error = $this->refusal(files: $files, declared: $declared);
		if ($error !== null) {
			return ['files' => [], 'error' => $error];
		}

		return ['files' => $files, 'error' => null];
	}//end collect()

	/**
	 * Why the uploads are refused: more files, or a larger one, than the
	 * declaration allows; null when they fit.
	 *
	 * @param list<array{name: string, type: string, tmp_name: string, size: int}> $files    The uploads.
	 * @param array<string, mixed>                                               $declared The `files` declaration.
	 *
	 * @return string|null
	 */
	private function refusal(array $files, array $declared): ?string {
		if (count($files) > (int)$declared['max']) {
			return 'too_many_files';
		}

		foreach ($files as $file) {
			if ($file['size'] > (int)$declared['maxBytes']) {
				return 'file_too_large';
			}
		}

		return null;
	}//end refusal()

	/**
	 * Flatten one upload or PHP's parallel-array shape into a list; unreadable entries are left out.
	 *
	 * @param mixed $uploaded What `IRequest::getUploadedFile()` answered.
	 *
	 * @return list<array{name: string, type: string, tmp_name: string, size: int}>
	 */
	private function uploads(mixed $uploaded): array {
		if (is_array($uploaded) === false || isset($uploaded['tmp_name']) === false) {
			return [];
		}

		$files = [];
		foreach ($this->entriesOf(uploaded: $uploaded) as $entry) {
			$file = $this->readableFile(entry: $entry);
			if ($file !== null) {
				$files[] = $file;
			}
		}

		return $files;
	}//end uploads()

	/**
	 * One upload as a list of itself, or PHP's parallel-array shape as one
	 * entry per key.
	 *
	 * @param array<string, mixed> $uploaded An upload with a `tmp_name`.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function entriesOf(array $uploaded): array {
		if (is_array($uploaded['tmp_name']) === false) {
			return [$uploaded];
		}

		$entries = [];
		foreach (array_keys($uploaded['tmp_name']) as $key) {
			$entries[] = [
				'name' => ($uploaded['name'][$key] ?? ''),
				'type' => ($uploaded['type'][$key] ?? ''),
				'tmp_name' => ($uploaded['tmp_name'][$key] ?? ''),
				'size' => ($uploaded['size'][$key] ?? 0),
				'error' => ($uploaded['error'][$key] ?? UPLOAD_ERR_OK),
			];
		}

		return $entries;
	}//end entriesOf()

	/**
	 * One entry as a file, or null when it has no temporary file or an error.
	 *
	 * @param array<string, mixed> $entry The entry.
	 *
	 * @return array{name: string, type: string, tmp_name: string, size: int}|null
	 */
	private function readableFile(array $entry): ?array {
		$tmpName = (string)($entry['tmp_name'] ?? '');
		if ($tmpName === '' || (int)($entry['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
			return null;
		}

		return [
			'name' => basename((string)($entry['name'] ?? 'upload')),
			'type' => (string)($entry['type'] ?? 'application/octet-stream'),
			'tmp_name' => $tmpName,
			'size' => (int)($entry['size'] ?? 0),
		];
	}//end readableFile()

	/**
	 * A positive integer up to a ceiling, or the default.
	 *
	 * @param mixed $value   The declared value.
	 * @param int   $default The default.
	 * @param int   $ceiling The ceiling.
	 *
	 * @return int
	 */
	private function bounded(mixed $value, int $default, int $ceiling): int {
		if (is_int($value) === false || $value < 1) {
			return $default;
		}

		return min($value, $ceiling);
	}//end bounded()
}//end class
