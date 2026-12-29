<?php

/**
 * Portaliq Account Record Shape
 *
 * What an account-record choice field reads from a subject, a declared
 * collection and a row, without reading anything itself.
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
 * @spec openspec/specs/portal-form-data/spec.md#requirement-a-choice-field-may-offer-the-accounts-own-records-req-dif-007
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Intake;

/**
 * The shape tests AccountRecordChoices makes on a subject, a collection and a row.
 *
 * @spec openspec/specs/portal-form-data/spec.md#requirement-a-choice-field-may-offer-the-accounts-own-records-req-dif-007
 */
final class AccountRecordShape {
	/**
	 * Whether there is a signed-in subject that names a subject reference.
	 *
	 * @param array<string, mixed>|null $subject The signed-in subject, or null.
	 *
	 * @return bool
	 *
	 * @psalm-assert-if-true array<string, mixed> $subject
	 *
	 * @spec openspec/specs/portal-form-data/spec.md#requirement-a-choice-field-may-offer-the-accounts-own-records-req-dif-007
	 */
	public function hasSubjectRef(?array $subject): bool {
		return $subject !== null && trim((string)($subject['subjectRef'] ?? '')) !== '';
	}//end hasSubjectRef()

	/**
	 * Whether a declared collection is the non-anonymous one with this id.
	 *
	 * @param mixed  $collection The declared collection.
	 * @param string $id         The collection id.
	 *
	 * @return bool
	 *
	 * @psalm-assert-if-true array<string, mixed> $collection
	 *
	 * @spec openspec/specs/portal-form-data/spec.md#requirement-a-choice-field-may-offer-the-accounts-own-records-req-dif-007
	 */
	public function isOffered(mixed $collection, string $id): bool {
		return is_array($collection) === true && ($collection['id'] ?? '') === $id && ($collection['anonymous'] ?? false) !== true;
	}//end isOffered()

	/**
	 * A row's id, from `id`, `uuid` or `@self.id`, or '' when it has none.
	 *
	 * @param array<string, mixed> $row The row.
	 *
	 * @return string
	 *
	 * @spec openspec/specs/portal-form-data/spec.md#requirement-a-choice-field-may-offer-the-accounts-own-records-req-dif-007
	 */
	public function idOf(array $row): string {
		return (string)($row['id'] ?? $row['uuid'] ?? ($row['@self']['id'] ?? ''));
	}//end idOf()
}//end class
