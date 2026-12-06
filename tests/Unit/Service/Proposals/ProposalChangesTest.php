<?php

/**
 * ProposalChanges: the change list of a proposal, checked and compared.
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Service\Proposals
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

namespace OCA\Portaliq\Tests\Unit\Service\Proposals;

use OCA\Portaliq\Service\Proposals\ProposalChanges;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * Reads and checks the change list of a proposal.
 */
#[CoversClass(ProposalChanges::class)]
final class ProposalChangesTest extends TestCase {

	/**
	 * Only changes that name a property are kept, each with its name.
	 *
	 * @return void
	 */
	public function testOnlyChangesThatNameAPropertyAreKept(): void {
		$named = (new ProposalChanges())->namedChanges(changes: [
			['property' => 'email', 'proposedValue' => 'a@b.nl'],
			['property' => '', 'proposedValue' => 'x'],
			'junk',
			['proposedValue' => 'y'],
		]);

		$this->assertSame(expected: [['email', ['property' => 'email', 'proposedValue' => 'a@b.nl']]], actual: $named);
	}//end testOnlyChangesThatNameAPropertyAreKept()

	/**
	 * The first property the contribution does not allow is named; none when all are allowed.
	 *
	 * @return void
	 */
	public function testTheFirstUnproposablePropertyIsNamed(): void {
		$changes = new ProposalChanges();
		$named   = [['email', []], ['bsn', []], ['phone', []]];

		$this->assertSame(expected: 'bsn', actual: $changes->firstUnproposable(named: $named, proposable: ['email', 'phone']));
		$this->assertSame(expected: '', actual: $changes->firstUnproposable(named: $named, proposable: ['email', 'phone', 'bsn']));
	}//end testTheFirstUnproposablePropertyIsNamed()

	/**
	 * Each change is recorded with what the record said at that moment.
	 *
	 * @return void
	 */
	public function testTheSnapshotRecordsTheCurrentValue(): void {
		$recorded = (new ProposalChanges())->snapshot(
			named: [['email', ['proposedValue' => 'new@b.nl']], ['phone', []]],
			subjectRow: ['email' => 'old@b.nl']
		);

		$this->assertSame(
			expected: [
				['property' => 'email', 'currentValue' => 'old@b.nl', 'proposedValue' => 'new@b.nl'],
				['property' => 'phone', 'currentValue' => null, 'proposedValue' => null],
			],
			actual: $recorded
		);
	}//end testTheSnapshotRecordsTheCurrentValue()

	/**
	 * The values to apply are the proposed values of the named changes.
	 *
	 * @return void
	 */
	public function testTheProposedValuesAreKeyedByProperty(): void {
		$values = (new ProposalChanges())->proposedValues(proposal: [
			'changes' => [['property' => 'email', 'proposedValue' => 'a@b.nl'], ['property' => '', 'proposedValue' => 'x'], 'junk'],
		]);

		$this->assertSame(expected: ['email' => 'a@b.nl'], actual: $values);
		$this->assertSame(expected: [], actual: (new ProposalChanges())->proposedValues(proposal: []));
	}//end testTheProposedValuesAreKeyedByProperty()

	/**
	 * Drift lists only the properties whose value moved since the snapshot.
	 *
	 * @return void
	 */
	public function testDriftListsOnlyWhatMovedSinceTheSnapshot(): void {
		$proposal = [
			'changes' => [
				['property' => 'email', 'currentValue' => 'old@b.nl', 'proposedValue' => 'new@b.nl'],
				['property' => 'phone', 'currentValue' => '06', 'proposedValue' => '07'],
				['property' => '', 'currentValue' => 'x'],
			],
		];

		$drift = (new ProposalChanges())->drift(proposal: $proposal, subjectRow: ['email' => 'other@b.nl', 'phone' => '06']);

		$this->assertSame(
			expected: [['property' => 'email', 'snapshot' => 'old@b.nl', 'current' => 'other@b.nl', 'proposedValue' => 'new@b.nl']],
			actual: $drift
		);
	}//end testDriftListsOnlyWhatMovedSinceTheSnapshot()
}//end class
