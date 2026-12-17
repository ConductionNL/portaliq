<?php

/**
 * Portaliq Proposal Views
 *
 * The pure shaping steps behind the proposal controller: which of a
 * colleague's proposals sit on one record, how a record's proposable
 * properties become rows, and which HTTP status a service refusal maps to.
 *
 * @category Service
 * @package  OCA\Portaliq\Service\Proposals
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
 * @spec openspec/specs/change-proposal-queue/spec.md
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Proposals;

/**
 * Shapes proposal data for the controller, with no dependencies.
 *
 * @spec openspec/specs/change-proposal-queue/spec.md
 */
final class ProposalViews {

	/**
	 * A colleague's staff-channel proposals that are on one record.
	 *
	 * A portal proposer's reference is never a uid, and only a colleague's
	 * proposal is theirs to see on the record page.
	 *
	 * @param array<int, array<string, mixed>> $proposals The proposer's proposals.
	 * @param string                           $register  The register of the record.
	 * @param string                           $schema    The schema of the record.
	 * @param string                           $id        The record.
	 *
	 * @return array<int, array<string, mixed>>
	 *
	 * @spec openspec/specs/change-proposal-queue/spec.md
	 */
	public function staffOnRecord(array $proposals, string $register, string $schema, string $id): array {
		$wanted = ['staff', $register, $schema, $id];
		$own    = [];
		foreach ($proposals as $proposal) {
			$have = [
				($proposal['channel'] ?? ''),
				($proposal['subjectRegister'] ?? ''),
				($proposal['subjectSchema'] ?? ''),
				($proposal['subjectId'] ?? ''),
			];
			if ($have === $wanted) {
				$own[] = $proposal;
			}
		}

		return $own;
	}//end staffOnRecord()

	/**
	 * One row per proposable property, with the record's current value.
	 *
	 * @param array<int, string>   $properties The proposable properties.
	 * @param array<string, mixed> $row        The record as it reads now.
	 *
	 * @return array<int, array{property: string, value: mixed}>
	 *
	 * @spec openspec/specs/change-proposal-queue/spec.md
	 */
	public function proposableRows(array $properties, array $row): array {
		return array_map(
			fn ($property): array => ['property' => $property, 'value' => ($row[$property] ?? null)],
			$properties
		);
	}//end proposableRows()

	/**
	 * The HTTP status for a service answer.
	 *
	 * @param array<string, mixed> $result   What the service answered.
	 * @param array<string, int>   $statuses The status per error code.
	 * @param int                  $fallback The status for any other error.
	 *
	 * @return int
	 *
	 * @spec openspec/specs/change-proposal-queue/spec.md
	 */
	public function statusOf(array $result, array $statuses, int $fallback): int {
		return $statuses[(string)($result['error'] ?? '')] ?? $fallback;
	}//end statusOf()
}//end class
