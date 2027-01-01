<?php

/**
 * Tests for SessionAccountFacts (portaliq-cms: the header must never name a person by a number).
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Service\Identity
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
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-header-must-never-name-a-person-by-a-number
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Identity;

use OCA\Portaliq\Service\Identity\SessionAccountFacts;
use PHPUnit\Framework\TestCase;

/**
 * The session serves a real name, and never an identity number or reference.
 */
class SessionAccountFactsTest extends TestCase {

	/**
	 * A BSN stored as the display name is not served; the pill then reads "Ingelogd".
	 *
	 * @return void
	 */
	public function testABsnStoredAsTheDisplayNameIsNotServed(): void {
		$facts = new SessionAccountFacts();

		$this->assertSame('', $facts->displayName(account: ['displayName' => '999993653', 'identityRef' => '999993653'], subjectRef: 'acct-1'));
		$this->assertSame('', $facts->displayName(account: ['displayName' => '999993653'], subjectRef: 'acct-1'), 'digits only is never a name, even without an identity number');
		$this->assertSame('', $facts->displayName(account: ['displayName' => '12345678'], subjectRef: 'acct-1'), 'a KvK number is no name either');

	}//end testABsnStoredAsTheDisplayNameIsNotServed()

	/**
	 * The subject reference, the identity number and an empty name are no name.
	 *
	 * @return void
	 */
	public function testAReferenceOrNothingIsNotAName(): void {
		$facts = new SessionAccountFacts();

		$this->assertSame('', $facts->displayName(account: ['displayName' => 'acct-1'], subjectRef: 'acct-1'));
		$this->assertSame('', $facts->displayName(account: ['displayName' => 'NL-XY', 'identityRef' => 'NL-XY'], subjectRef: 'acct-1'));
		$this->assertSame('', $facts->displayName(account: ['displayName' => '   '], subjectRef: 'acct-1'));
		$this->assertSame('', $facts->displayName(account: null, subjectRef: 'acct-1'));

	}//end testAReferenceOrNothingIsNotAName()

	/**
	 * A real name is served, trimmed.
	 *
	 * @return void
	 */
	public function testARealNameIsServed(): void {
		$facts = new SessionAccountFacts();

		$this->assertSame('Sanne de Vries', $facts->displayName(account: ['displayName' => ' Sanne de Vries '], subjectRef: 'acct-1'));
		$this->assertSame('Sanne 2', $facts->displayName(account: ['displayName' => 'Sanne 2'], subjectRef: 'acct-1'), 'digits among letters stay');

	}//end testARealNameIsServed()

	/**
	 * The branch fields: the branch as text and the restriction only when it is true.
	 *
	 * @return void
	 */
	public function testTheBranchFieldsOfASession(): void {
		$facts = new SessionAccountFacts();

		$none = ['branch' => '', 'branchRestricted' => false];

		$this->assertSame(
			expected: ['branch' => 'Utrecht', 'branchRestricted' => true],
			actual: $facts->branch(subject: ['branch' => 'Utrecht', 'branchRestricted' => true])
		);
		$this->assertSame(expected: $none, actual: $facts->branch(subject: []));
		$this->assertSame(expected: $none, actual: $facts->branch(subject: ['branchRestricted' => 'yes']), message: 'only true restricts');
	}//end testTheBranchFieldsOfASession()
}//end class
