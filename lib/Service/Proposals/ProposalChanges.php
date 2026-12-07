<?php

/**
 * Portaliq Proposal Changes
 *
 * The change list of a proposal: the changes that name a property, the
 * first one the contribution does not allow, the snapshot recorded with
 * them, the values to apply and what drifted since.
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
 * Reads and checks the change list of a proposal.
 *
 * @spec openspec/specs/change-proposal-queue/spec.md
 */
final class ProposalChanges {
	/**
	 * The changes that name a property, each with that property's name;
	 * anything else in the list is skipped.
	 *
	 * @param array<int, mixed> $changes Each `property` and `proposedValue`.
	 *
	 * @return array<int, array{0: string, 1: array<string, mixed>}> Property name and change.
	 *
	 * @spec openspec/specs/change-proposal-queue/spec.md
	 */
	public function namedChanges(array $changes): array {
		$named = [];
		foreach ($changes as $change) {
			if (is_array($change) === false) {
				continue;
			}

			$property = (string)($change['property'] ?? '');
			if ($property !== '') {
				$named[] = [$property, $change];
			}
		}

		return $named;
	}//end namedChanges()

	/**
	 * The first named property the contribution does not allow, '' when all are allowed.
	 *
	 * @param array<int, array{0: string, 1: array<string, mixed>}> $named      Property name and change.
	 * @param array<int, string>                                    $proposable The properties the contribution allows.
	 *
	 * @return string
	 *
	 * @spec openspec/specs/change-proposal-queue/spec.md
	 */
	public function firstUnproposable(array $named, array $proposable): string {
		foreach ($named as $entry) {
			if (in_array($entry[0], $proposable, true) === false) {
				return $entry[0];
			}
		}

		return '';
	}//end firstUnproposable()

	/**
	 * Each change with the snapshot: what the record said at this moment.
	 *
	 * @param array<int, array{0: string, 1: array<string, mixed>}> $named      Property name and change.
	 * @param array<string, mixed>                                  $subjectRow The record as it stands.
	 *
	 * @return array<int, array<string, mixed>>
	 *
	 * @spec openspec/specs/change-proposal-queue/spec.md
	 */
	public function snapshot(array $named, array $subjectRow): array {
		$recorded = [];
		foreach ($named as $entry) {
			$recorded[] = [
				'property' => $entry[0],
				'currentValue' => ($subjectRow[$entry[0]] ?? null),
				'proposedValue' => ($entry[1]['proposedValue'] ?? null),
			];
		}

		return $recorded;
	}//end snapshot()

	/**
	 * The proposed value of each property the proposal changes.
	 *
	 * @param array<string, mixed> $proposal The proposal.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/specs/change-proposal-queue/spec.md
	 */
	public function proposedValues(array $proposal): array {
		$values = [];
		foreach ($this->namedChanges(changes: (array)($proposal['changes'] ?? [])) as [$property, $change]) {
			$values[$property] = ($change['proposedValue'] ?? null);
		}

		return $values;
	}//end proposedValues()

	/**
	 * The properties whose current value no longer matches the snapshot.
	 *
	 * @param array<string, mixed> $proposal   The proposal.
	 * @param array<string, mixed> $subjectRow The record as it stands now.
	 *
	 * @return array<int, array<string, mixed>>
	 *
	 * @spec openspec/specs/change-proposal-queue/spec.md
	 */
	public function drift(array $proposal, array $subjectRow): array {
		$drift = [];
		foreach ($this->namedChanges(changes: (array)($proposal['changes'] ?? [])) as [$property, $change]) {
			$now = ($subjectRow[$property] ?? null);
			if ($now !== ($change['currentValue'] ?? null)) {
				$drift[] = [
					'property' => $property,
					'snapshot' => ($change['currentValue'] ?? null),
					'current' => $now,
					'proposedValue' => ($change['proposedValue'] ?? null),
				];
			}
		}

		return $drift;
	}//end drift()
}//end class
