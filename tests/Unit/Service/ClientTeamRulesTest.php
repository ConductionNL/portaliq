<?php

/**
 * Client Team Rules Test
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Service
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @link https://conduction.nl
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service;

use OCA\Portaliq\Service\ClientTeamRules;
use PHPUnit\Framework\TestCase;

/**
 * Tests of the role gate, the seat check and the last-administrator guard.
 */
class ClientTeamRulesTest extends TestCase {
	private ClientTeamRules $rules;

	protected function setUp(): void {
		$this->rules = new ClientTeamRules();
	}

	public function testAdministratorOfTheOrganisationMayManage(): void {
		$actor = ['clientOrganisation' => 'zuiddrecht', 'clientRole' => 'administrator'];
		$this->assertTrue($this->rules->mayManage($actor, 'zuiddrecht'));
	}

	public function testMemberAndAbsentRoleMayNotManage(): void {
		$this->assertFalse($this->rules->mayManage(['clientOrganisation' => 'zuiddrecht', 'clientRole' => 'member'], 'zuiddrecht'));
		$this->assertFalse($this->rules->mayManage(['clientOrganisation' => 'zuiddrecht'], 'zuiddrecht'));
	}

	public function testAdministratorOfAnotherOrganisationMayNotManage(): void {
		$actor = ['clientOrganisation' => 'noorderwaard', 'clientRole' => 'administrator'];
		$this->assertFalse($this->rules->mayManage($actor, 'zuiddrecht'));
		$this->assertFalse($this->rules->mayManage($actor, ''));
	}

	public function testUnknownRoleReadsAsMember(): void {
		$this->assertSame('member', $this->rules->roleOf(['clientRole' => 'owner']));
		$this->assertSame('administrator', $this->rules->roleOf(['clientRole' => 'administrator']));
	}

	public function testSeatIsFreeOnlyBelowTheLimit(): void {
		$this->assertTrue($this->rules->seatIsFree(6, 10));
		$this->assertTrue($this->rules->seatIsFree(9, 10));
		$this->assertFalse($this->rules->seatIsFree(10, 10));
		$this->assertFalse($this->rules->seatIsFree(0, 0));
	}

	public function testLastAdministratorCannotDemoteOrWithdrawSelf(): void {
		$team = [
			['subjectRef' => 'fatima', 'clientRole' => 'administrator'],
			['subjectRef' => 'bram', 'clientRole' => 'member'],
		];
		$this->assertFalse($this->rules->keepsAnAdministrator($team, 'fatima', 'member'));
		$this->assertFalse($this->rules->keepsAnAdministrator($team, 'fatima', null));
	}

	public function testAnotherAdministratorMakesTheChangeSafe(): void {
		$team = [
			['subjectRef' => 'fatima', 'clientRole' => 'administrator'],
			['subjectRef' => 'bram', 'clientRole' => 'administrator'],
		];
		$this->assertTrue($this->rules->keepsAnAdministrator($team, 'fatima', 'member'));
		$this->assertTrue($this->rules->keepsAnAdministrator($team, 'fatima', null));
	}

	public function testPromotingKeepsAnAdministratorAndMemberChangeIsHarmless(): void {
		$team = [
			['subjectRef' => 'fatima', 'clientRole' => 'administrator'],
			['subjectRef' => 'bram', 'clientRole' => 'member'],
		];
		$this->assertTrue($this->rules->keepsAnAdministrator($team, 'bram', 'administrator'));
		$this->assertTrue($this->rules->keepsAnAdministrator($team, 'bram', null));
	}
}
