<?php

/**
 * The declaration and rows one action field takes its options from.
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @category  Contribution
 * @package   OCA\Portaliq\Contribution
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 * @link      https://conduction.nl
 *
 * @spec openspec/changes/action-field-options-from-collection/specs/portal-contribution-contract/spec.md#requirement-an-action-field-may-take-its-options-from-a-collection-the-subject-reads
 */

declare(strict_types=1);

namespace OCA\Portaliq\Contribution;

/**
 * A well-formed `optionsFrom`, the rows the signed-in subject reads and, for a
 * dependent field, the row id its `dependsOn` field holds.
 *
 * @spec openspec/changes/action-field-options-from-collection/specs/portal-contribution-contract/spec.md#requirement-an-action-field-may-take-its-options-from-a-collection-the-subject-reads
 */
final class OptionSource {

	/**
	 * Constructor.
	 *
	 * @param array<string, mixed>     $optionsFrom The normalised declaration.
	 * @param array<int|string, mixed> $rows        The rows the subject reads.
	 * @param string|null              $chosen      The row id the `dependsOn` field holds, if any.
	 */
	public function __construct(
		public readonly array $optionsFrom,
		public readonly array $rows,
		public readonly ?string $chosen=null,
	) {
	}//end __construct()

	/**
	 * The `list` field of each row, or empty when the options are the rows themselves.
	 *
	 * @return string The field name, or empty.
	 *
	 * @spec openspec/changes/action-field-options-from-collection/specs/portal-contribution-contract/spec.md#requirement-an-action-field-may-take-its-options-from-a-collection-the-subject-reads
	 */
	public function listField(): string {
		return (string) ($this->optionsFrom['list'] ?? '');
	}//end listField()
}//end class
