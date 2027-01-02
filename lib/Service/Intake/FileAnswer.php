<?php

/**
 * Portaliq File Answer (resident-identity-in-forms)
 *
 * A `file` field on the request form (board FormMap, "Plattegrond van het
 * feest") sends each chosen file as `{name, type, size, data}`, `data` a
 * base64 data address, so the app that receives the request receives the
 * file with it. This checks that shape and keeps only those four keys.
 *
 * @category Intake
 * @package  OCA\Portaliq\Service\Intake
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
 * @spec openspec/specs/portal-form-identity/spec.md#requirement-a-request-form-may-ask-for-a-file
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Intake;

use OCP\IL10N;

/**
 * Checks and stores the answer of a `file` field.
 *
 * @spec openspec/specs/portal-form-identity/spec.md#requirement-a-request-form-may-ask-for-a-file
 */
class FileAnswer {
	/**
	 * The field type.
	 *
	 * @var string
	 */
	public const TYPE = 'file';

	/**
	 * Constructor.
	 *
	 * @param IL10N $l10n Translates the refusals.
	 *
	 * @return void
	 */
	public function __construct(
		private readonly IL10N $l10n,
	) {
	}//end __construct()

	/**
	 * Why a file answer is refused, or null: a list of at most five files,
	 * each a name and a base64 data address of at most 2 MiB.
	 *
	 * @param mixed $value The submitted files.
	 *
	 * @return string|null
	 *
	 * @spec openspec/specs/portal-form-identity/spec.md#requirement-a-request-form-may-ask-for-a-file
	 */
	public function error(mixed $value): ?string {
		if (is_array($value) === false || array_is_list($value) === false || count($value) > PortalFormValidator::MAX_FILES) {
			return $this->l10n->t('Choose the files again.');
		}

		foreach ($value as $file) {
			$error = $this->fileError(file: $file);
			if ($error !== null) {
				return $error;
			}
		}

		return null;
	}//end error()

	/**
	 * The files as stored: name, type, size and data, nothing else the browser added.
	 *
	 * @param mixed $value A checked file answer.
	 *
	 * @return mixed The stored files, or the value as it came when it is no list.
	 *
	 * @spec openspec/specs/portal-form-identity/spec.md#requirement-a-request-form-may-ask-for-a-file
	 */
	public function stored(mixed $value): mixed {
		if (is_array($value) === false) {
			return $value;
		}

		return array_map(
			static fn (array $file): array => [
				'name' => trim((string)$file['name']),
				'type' => (string)($file['type'] ?? ''),
				'size' => (int)($file['size'] ?? 0),
				'data' => (string)$file['data'],
			],
			$value
		);
	}//end stored()

	/**
	 * Why one file is refused, or null.
	 *
	 * @param mixed $file One submitted file.
	 *
	 * @return string|null
	 */
	private function fileError(mixed $file): ?string {
		$bytes = $this->decodedBytes(file: $file);
		if ($bytes === null) {
			return $this->l10n->t('Choose the files again.');
		}

		if (strlen($bytes) > PortalFormValidator::MAX_FILE_BYTES) {
			return $this->l10n->t('The file %s is larger than 2 MB. Choose a smaller file.', [(string)(((array)$file)['name'] ?? '')]);
		}

		return null;
	}//end fileError()

	/**
	 * The bytes of one submitted file, or null when it has no name or is not a base64 data URL.
	 *
	 * @param mixed $file One submitted file.
	 *
	 * @return string|null
	 */
	private function decodedBytes(mixed $file): ?string {
		if (is_array($file) === false) {
			return null;
		}

		$name = ($file['name'] ?? null);
		$data = ($file['data'] ?? null);
		if (is_string($name) === false || trim($name) === '' || is_string($data) === false
			|| preg_match('/^data:[A-Za-z0-9.+\/-]*;base64,/', $data, $match) !== 1
		) {
			return null;
		}

		$bytes = base64_decode(substr($data, strlen($match[0])), true);
		if ($bytes === false) {
			return null;
		}

		return $bytes;
	}//end decodedBytes()
}//end class
