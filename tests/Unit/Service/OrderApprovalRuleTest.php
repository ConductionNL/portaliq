<?php

/**
 * Order Approval Rule Test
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

use OCA\Portaliq\Service\OrderApprovalRule;
use PHPUnit\Framework\TestCase;

/**
 * Tests of the approval limit rule.
 */
class OrderApprovalRuleTest extends TestCase {
	private OrderApprovalRule $rule;

	protected function setUp(): void {
		$this->rule = new OrderApprovalRule();
	}

	public function testBelowTheLimitIsPlacedAlone(): void {
		$this->assertSame('place', $this->rule->decide(8000, 50000));
	}

	public function testAboveTheLimitWaits(): void {
		$this->assertSame('wait', $this->rule->decide(70000, 50000));
	}

	public function testEqualToTheLimitIsPlaced(): void {
		$this->assertSame('place', $this->rule->decide(50000, 50000));
	}

	public function testNoLimitPlacesEverything(): void {
		$this->assertSame('place', $this->rule->decide(9999999, null));
	}

	public function testApproversAreOtherAdministrators(): void {
		$team = [
			['subjectRef' => 'sanne', 'clientRole' => 'administrator'],
			['subjectRef' => 'kees', 'clientRole' => 'administrator'],
			['subjectRef' => 'bram', 'clientRole' => 'member'],
		];
		$this->assertSame(['kees'], $this->rule->approvers($team, 'sanne'));
		$this->assertTrue($this->rule->mayApprove($team, 'sanne', 'kees'));
		$this->assertFalse($this->rule->mayApprove($team, 'sanne', 'sanne'));
		$this->assertFalse($this->rule->mayApprove($team, 'sanne', 'bram'));
	}

	public function testNoOtherAdministratorMeansNobodyApproves(): void {
		$team = [['subjectRef' => 'sanne', 'clientRole' => 'administrator']];
		$this->assertSame([], $this->rule->approvers($team, 'sanne'));
	}
}
