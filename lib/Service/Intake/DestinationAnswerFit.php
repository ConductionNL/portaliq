<?php

/**
 * Portaliq Destination Answer Fit (answers-the-destination-has-no-place-for)
 *
 * Fits a form's answers to a destination that declares only some of them. A
 * binding whose destination names `summaryAt` writes each answer its
 * destination schema declares as before, and every other answer as one line
 * "Label: answer" in the `summaryAt` property, so a work item keeps what the
 * client wrote without a property per question. A file answer that lands on
 * a file property is sent as the data address OpenRegister stores as a file.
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
 * @spec openspec/specs/portal-intake-form/spec.md#requirement-a-destination-may-keep-the-answers-it-has-no-place-for-as-one-summary-req-das-001
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Intake;

/**
 * Splits the answers into the destination's own properties and one summary.
 *
 * @spec openspec/specs/portal-intake-form/spec.md#requirement-a-destination-may-keep-the-answers-it-has-no-place-for-as-one-summary-req-das-001
 */
final class DestinationAnswerFit {
	/**
	 * The binding key naming the property that holds the summary.
	 */
	public const SUMMARY_AT = 'summaryAt';

	/**
	 * The fields and answers to send.
	 *
	 * Without `summaryAt`, or without the destination's properties, the
	 * fields and answers come back as they are, so the destination judges
	 * them as before.
	 *
	 * @param array<string, mixed>             $binding    The binding.
	 * @param array<int, array<string, mixed>> $fields     The form's fields (gathered).
	 * @param array<string, mixed>             $answers    The answers (gathered).
	 * @param array<string, mixed>             $properties The destination schema's properties; [] when unread.
	 *
	 * @return array{fields: array<int, array<string, mixed>>, answers: array<string, mixed>}
	 *
	 * @spec openspec/specs/portal-intake-form/spec.md#requirement-a-destination-may-keep-the-answers-it-has-no-place-for-as-one-summary-req-das-001
	 */
	public function fitted(array $binding, array $fields, array $answers, array $properties): array {
		$destination = (array)($binding['destination'] ?? []);
		$at          = trim((string)($destination[self::SUMMARY_AT] ?? ''));
		if ($properties === []) {
			return ['fields' => $fields, 'answers' => $answers];
		}

		$renames = (array)($destination['fields'] ?? []);
		$kept    = [];
		$elsewhere = [];
		foreach ($fields as $field) {
			$name = $this->nameOf(field: $field);
			$property = $this->propertyOf(field: (array)$field, name: $name, renames: $renames);
			if ($at !== '' && $name !== '' && array_key_exists($property, $properties) === false) {
				$elsewhere[] = $field;
				continue;
			}

			[$field, $answers] = $this->withFileData(field: (array)$field, answers: $answers, property: (array)($properties[$property] ?? []));
			$kept[] = $field;
		}

		if ($at === '' || $elsewhere === []) {
			return ['fields' => $kept, 'answers' => $answers];
		}

		return $this->withSummary(split: ['kept' => $kept, 'elsewhere' => $elsewhere], answers: $answers, at: $at);
	}//end fitted()

	/**
	 * A field's trimmed name, or '' for a field that is no object.
	 *
	 * @param mixed $field The field.
	 *
	 * @return string
	 */
	private function nameOf(mixed $field): string {
		if (is_array($field) === false) {
			return '';
		}

		return trim((string)($field['name'] ?? ''));
	}//end nameOf()

	/**
	 * The kept fields plus one summary field, holding the answers the destination has no place for.
	 *
	 * @param array{kept: array<int, mixed>, elsewhere: array<int, mixed>} $split   The fields the destination has a place for, and the rest.
	 * @param array<string, mixed>                                         $answers The answers.
	 * @param string                                                       $at      The property the summary is written to.
	 *
	 * @return array{fields: array<int, mixed>, answers: array<string, mixed>}
	 */
	private function withSummary(array $split, array $answers, string $at): array {
		$kept      = $split['kept'];
		$elsewhere = $split['elsewhere'];
		$names   = array_flip(array_map(static fn (array $field): string => (string)$field['name'], $elsewhere));
		$summary = $this->summary(fields: $elsewhere, answers: $answers);
		$answers = array_diff_key($answers, $names);
		$kept[]  = ['name' => $at, 'type' => 'textarea'];
		if ($summary !== '') {
			$answers[$at] = $summary;
		}

		return ['fields' => $kept, 'answers' => $answers];
	}//end withSummary()

	/**
	 * The destination property a field writes into.
	 *
	 * @param array<string, mixed> $field   The field.
	 * @param string               $name    The field's name.
	 * @param array<string, mixed> $renames Field name => property, from the binding.
	 *
	 * @return string
	 */
	private function propertyOf(array $field, string $name, array $renames): string {
		$property = trim((string)($renames[$name] ?? $field['property'] ?? ''));

		if ($property !== '') {
			return $property;
		}

		return $name;
	}//end propertyOf()

	/**
	 * A file answer bound for a file property, as the data address(es) OpenRegister stores.
	 *
	 * A single-file property takes the first file; a list of files takes
	 * them all, and the field then says it produces a list.
	 *
	 * @param array<string, mixed> $field    The field.
	 * @param array<string, mixed> $answers  The answers.
	 * @param array<string, mixed> $property The destination property.
	 *
	 * @return array{0: array<string, mixed>, 1: array<string, mixed>}
	 */
	private function withFileData(array $field, array $answers, array $property): array {
		$name = (string)($field['name'] ?? '');
		if (($field['type'] ?? '') !== FileAnswer::TYPE) {
			return [$field, $answers];
		}

		$toList = (($property['type'] ?? '') === 'array' && (($property['items']['type'] ?? '') === 'file'));
		if ($toList === true) {
			// The field produces a list of files, also for the publish check, which sends no answers.
			$field['type'] = 'files';
		}

		if (is_array($answers[$name] ?? null) === false || ($toList === false && ($property['type'] ?? '') !== 'file')) {
			return [$field, $answers];
		}

		$data = $this->fileData(files: $answers[$name]);

		$answers[$name] = $data;
		if ($toList === false) {
			$answers[$name] = ($data[0] ?? null);
		}

		return [$field, $answers];
	}//end withFileData()

	/**
	 * The data addresses of the uploaded files, skipping entries without one.
	 *
	 * @param array<mixed> $files The file answer.
	 *
	 * @return array<int, string>
	 */
	private function fileData(array $files): array {
		$data = [];
		foreach ($files as $file) {
			if (is_array($file) === true && is_string($file['data'] ?? null) === true) {
				$data[] = $file['data'];
			}
		}

		return $data;
	}//end fileData()

	/**
	 * The answers as "Label: answer" lines, a file answer as its file names.
	 *
	 * @param array<int, array<string, mixed>> $fields  The fields the destination has no place for.
	 * @param array<string, mixed>             $answers The answers.
	 *
	 * @return string
	 */
	private function summary(array $fields, array $answers): string {
		$lines = [];
		foreach ($fields as $field) {
			$name = (string)$field['name'];
			if (($field['type'] ?? '') === FileAnswer::TYPE) {
				$files = array_filter(array_map(fn (mixed $file): string => $this->fileNameOf(file: $file), (array)($answers[$name] ?? [])));
				if ($files !== []) {
					$lines[] = $this->labelOf(field: $field) . ': ' . implode(', ', $files);
				}

				continue;
			}

			foreach ((new FormConfirmationSummary())->build(fields: [$field], answers: $answers) as $line) {
				$lines[] = $line['label'] . ': ' . $line['value'];
			}
		}

		return implode("\n", $lines);
	}//end summary()

	/**
	 * A field's label, else its name.
	 *
	 * @param array<string, mixed> $field The field.
	 *
	 * @return string
	 */
	private function labelOf(array $field): string {
		$label = trim((string)($field['label'] ?? ''));

		if ($label !== '') {
			return $label;
		}

		return (string)$field['name'];
	}//end labelOf()

	/**
	 * The name of one uploaded file answer, or an empty string.
	 *
	 * @param mixed $file One entry of a file answer.
	 *
	 * @return string
	 */
	private function fileNameOf(mixed $file): string {
		if (is_array($file) === false) {
			return '';
		}

		return trim((string)($file['name'] ?? ''));
	}//end fileNameOf()
}//end class
