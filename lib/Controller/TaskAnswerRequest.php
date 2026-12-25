<?php

/**
 * Portaliq Task Answer Request
 *
 * What a task completion request sends: its answers and its uploaded files.
 *
 * @category Controller
 * @package  OCA\Portaliq\Controller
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
 * @spec openspec/specs/portal-task-delivery/spec.md#requirement-mijn-taken-lists-details-and-completes-the-partys-open-tasks
 */

declare(strict_types=1);

namespace OCA\Portaliq\Controller;

use OCP\IRequest;

/**
 * Reads a task completion's answers and uploads. Built by PortalTaskProxyController.
 *
 * @spec openspec/specs/portal-task-delivery/spec.md#requirement-mijn-taken-lists-details-and-completes-the-partys-open-tasks
 */
final class TaskAnswerRequest {
	/**
	 * Constructor.
	 *
	 * @param IRequest $request The completion request.
	 */
	public function __construct(
		private readonly IRequest $request,
	) {
	}//end __construct()

	/**
	 * The submitted answers: a JSON object string (multipart) or an array.
	 * Anything else reads as no answers.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/specs/portal-task-delivery/spec.md#requirement-mijn-taken-lists-details-and-completes-the-partys-open-tasks
	 */
	public function answers(): array {
		$raw = $this->request->getParam('answers');
		if (is_array($raw) === true) {
			return $raw;
		}

		if (is_string($raw) === true && $raw !== '') {
			$decoded = json_decode($raw, true);
			if (is_array($decoded) === true) {
				return $decoded;
			}
		}

		return [];
	}//end answers()

	/**
	 * The uploaded files, normalised to a list of {name, type, tmp_name, size}
	 * entries whichever way PHP shaped `$_FILES` (`file` single, `files[]`
	 * multiple).
	 *
	 * @return array<int, array<string, mixed>>
	 *
	 * @spec openspec/specs/portal-task-delivery/spec.md#requirement-mijn-taken-lists-details-and-completes-the-partys-open-tasks
	 */
	public function uploads(): array {
		$uploads = [];

		$single = $this->request->getUploadedFile('file');
		if (is_array($single) === true && isset($single['tmp_name']) === true && is_string($single['tmp_name']) === true) {
			$uploads[] = $single;
		}

		return array_merge($uploads, $this->manyUploads(many: $this->request->getUploadedFile('files')));
	}//end uploads()

	/**
	 * The uploads of the `files` field: PHP's multi-upload shape, parallel
	 * arrays per field, one upload per entry; a single upload as it came.
	 *
	 * @param mixed $many The uploaded `files` field.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function manyUploads(mixed $many): array {
		if (is_array($many) === false || isset($many['tmp_name']) === false) {
			return [];
		}

		if (is_array($many['tmp_name']) === false) {
			return $this->singleUpload(upload: $many);
		}

		$uploads = [];
		foreach (array_keys($many['tmp_name']) as $key) {
			$uploads[] = [
				'name' => ($many['name'][$key] ?? 'upload'),
				'type' => ($many['type'][$key] ?? 'application/octet-stream'),
				'tmp_name' => ($many['tmp_name'][$key] ?? ''),
				'size' => ($many['size'][$key] ?? 0),
			];
		}

		return $uploads;
	}//end manyUploads()

	/**
	 * A single upload of the `files` field, when it names its temp file.
	 *
	 * @param array<string, mixed> $upload The uploaded field.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function singleUpload(array $upload): array {
		if (is_string($upload['tmp_name']) === true) {
			return [$upload];
		}

		return [];
	}//end singleUpload()
}//end class
