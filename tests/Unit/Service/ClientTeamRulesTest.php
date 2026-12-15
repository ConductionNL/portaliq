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

	public function testTeamViewListsPeopleWithRoleAndSeatsInUse(): void {
		$team = [
			['subjectRef' => 'fatima', 'displayName' => 'Fatima', 'email' => 'f.elidrissi@zuiddrecht.nl', 'clientRole' => 'administrator', 'lastLoginAt' => '2026-12-14T08:00:00+00:00'],
			['subjectRef' => 'bram', 'displayName' => 'Bram'],
		];
		$view = $this->rules->teamView($team, 10);
		$this->assertSame(2, $view['seats']['inUse']);
		$this->assertSame(10, $view['seats']['limit']);
		$this->assertSame('administrator', $view['people'][0]['role']);
		$this->assertSame('member', $view['people'][1]['role']);
		$this->assertSame('', $view['people'][1]['lastActive']);
		$this->assertSame('f.elidrissi@zuiddrecht.nl', $view['people'][0]['email']);
		$this->assertSame('', $view['people'][1]['email']);
		$this->assertFalse($view['people'][0]['self']);
	}

	public function testTeamViewMarksTheVisitorsOwnRow(): void {
		$team = [
			['subjectRef' => 'fatima', 'clientRole' => 'administrator'],
			['subjectRef' => 'bram'],
			['displayName' => 'No reference'],
		];
		$view = $this->rules->teamView($team, null, 0, 'fatima');
		$this->assertTrue($view['people'][0]['self']);
		$this->assertFalse($view['people'][1]['self']);
		$this->assertFalse($view['people'][2]['self']);
		$this->assertFalse($this->rules->teamView($team, null, 0, '')['people'][2]['self']);
	}

	public function testOpenInvitationsCountAgainstTheSeats(): void {
		$view = $this->rules->teamView([['subjectRef' => 'fatima', 'clientRole' => 'administrator']], 3, 2);
		$this->assertSame(3, $view['seats']['inUse']);
		$this->assertSame(2, $view['seats']['invited']);
		$this->assertSame(3, $view['seats']['limit']);
		$this->assertSame(0, $this->rules->teamView([], null, -4)['seats']['inUse']);
	}
}
