<?php

/**
 * Portaliq Record Choice Badge
 *
 * The badge of an account-record choice: the row's state in the field the
 * options declaration names as `badge`, its label and tone, and the second
 * line's template for that state.
 *
 * @category Service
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
 * @spec openspec/specs/portal-form-data/spec.md#requirement-a-choice-field-may-offer-the-accounts-own-records-req-dif-007
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Intake;

/**
 * Reads a record choice's badge state. Built by AccountRecordChoices.
 *
 * @spec openspec/specs/portal-form-data/spec.md#requirement-a-choice-field-may-offer-the-accounts-own-records-req-dif-007
 */
final class RecordChoiceBadge {
	/**
	 * The row's value in the badge field, or '' when none is named or set.
	 *
	 * @param array<string, mixed> $row    The row.
	 * @param array<string, mixed> $source The field's options declaration.
	 *
	 * @return string
	 *
	 * @spec openspec/specs/portal-form-data/spec.md#requirement-a-choice-field-may-offer-the-accounts-own-records-req-dif-007
	 */
	public function state(array $row, array $source): string {
		$badgeField = trim((string)($source['badge'] ?? ''));
		if ($badgeField !== '' && is_scalar($row[$badgeField] ?? null) === true) {
			return (string)$row[$badgeField];
		}

		return '';
	}//end state()

	/**
	 * The option with the badge label and tone declared for the state, if any.
	 *
	 * @param array<string, mixed> $option The option built so far.
	 * @param array<string, mixed> $source The field's options declaration.
	 * @param string               $state  The row's value in the badge field.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/specs/portal-form-data/spec.md#requirement-a-choice-field-may-offer-the-accounts-own-records-req-dif-007
	 */
	public function withBadge(array $option, array $source, string $state): array {
		$badge = trim((string)(((array)($source['badgeLabels'] ?? []))[$state] ?? ''));
		if ($badge === '') {
			return $option;
		}

		$option['badge'] = $badge;
		$tone = trim((string)(((array)($source['badgeTones'] ?? []))[$state] ?? ''));
		if ($tone !== '') {
			$option['badgeTone'] = $tone;
		}

		return $option;
	}//end withBadge()

	/**
	 * The second line's template: the one for the row's badge state, else the field's own.
	 *
	 * @param array<string, mixed> $source The field's options declaration.
	 * @param string               $state  The row's value in the badge field.
	 *
	 * @return string
	 *
	 * @spec openspec/specs/portal-form-data/spec.md#requirement-a-choice-field-may-offer-the-accounts-own-records-req-dif-007
	 */
	public function descriptionTemplate(array $source, string $state): string {
		$byState = (array)($source['descriptions'] ?? []);
		if ($state !== '' && is_string($byState[$state] ?? null) === true) {
			return $byState[$state];
		}

		return (string)($source['description'] ?? '');
	}//end descriptionTemplate()
}//end class
