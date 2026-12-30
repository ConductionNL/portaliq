<?php

/**
 * ChangeProposalRequest: a proposal someone asks to queue.
 *
 * @category Tests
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

use OCA\Portaliq\Service\Proposals\ChangeProposalRequest;
use PHPUnit\Framework\TestCase;

/**
 * The request carries what was asked, and defaults to a portal proposal without a note.
 */
class ChangeProposalRequestTest extends TestCase {
	/**
	 * A request without a channel or note is a portal proposal with no note.
	 *
	 * @return void
	 */
	public function testAPortalProposalWithoutANoteIsTheDefault(): void {
		$request = new ChangeProposalRequest(
			subject: ['register' => 'r', 'schema' => 's', 'id' => '1'],
			changes: [['property' => 'phone', 'proposedValue' => '0612345678']],
			proposable: ['phone'],
			subjectRow: ['phone' => '0600000000'],
			proposedBy: 'resident-1'
		);

		$this->assertSame(expected: 'portal', actual: $request->channel);
		$this->assertSame(expected: '', actual: $request->note);
	}//end testAPortalProposalWithoutANoteIsTheDefault()

	/**
	 * Everything the caller gives is kept as given.
	 *
	 * @return void
	 */
	public function testEverythingGivenIsKept(): void {
		$subject = ['register' => 'r', 'schema' => 's', 'id' => '2'];
		$changes = [['property' => 'email', 'proposedValue' => 'a@example.org']];
		$row     = ['email' => 'old@example.org'];

		$request = new ChangeProposalRequest(
			subject: $subject,
			changes: $changes,
			proposable: ['email'],
			subjectRow: $row,
			proposedBy: 'staff-1',
			channel: 'staff',
			note: 'Per telefoon doorgegeven'
		);

		$this->assertSame(expected: $subject, actual: $request->subject);
		$this->assertSame(expected: $changes, actual: $request->changes);
		$this->assertSame(expected: ['email'], actual: $request->proposable);
		$this->assertSame(expected: $row, actual: $request->subjectRow);
		$this->assertSame(expected: 'staff-1', actual: $request->proposedBy);
		$this->assertSame(expected: 'staff', actual: $request->channel);
		$this->assertSame(expected: 'Per telefoon doorgegeven', actual: $request->note);
	}//end testEverythingGivenIsKept()
}//end class
