<?php

/**
 * WaitingAccountClaimOutcome: the answers of redeeming an invitation secret.
 *
 * @category Tests
 * @package  OCA\Portaliq\Tests\Unit\Kernel\Contracts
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

namespace OCA\Portaliq\Tests\Unit\Kernel\Contracts;

use OCA\Portaliq\Kernel\Contracts\WaitingAccountClaimOutcome;
use OCA\Portaliq\Kernel\Contracts\WaitingAccountInvitationInterface;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

/**
 * The codes are distinct and the interface still answers with the same ones.
 */
class WaitingAccountClaimOutcomeTest extends TestCase {
	/**
	 * Every outcome code is different from the others.
	 *
	 * @return void
	 */
	public function testEveryOutcomeCodeIsDistinct(): void {
		$codes = array_values((new ReflectionClass(WaitingAccountClaimOutcome::class))->getConstants());

		$this->assertCount(expectedCount: 5, haystack: $codes);
		$this->assertSame(expected: $codes, actual: array_values(array_unique($codes)));
	}//end testEveryOutcomeCodeIsDistinct()

	/**
	 * The interface's constants are the same codes, so callers of either agree.
	 *
	 * @return void
	 */
	public function testTheInterfaceConstantsAreTheSameCodes(): void {
		foreach ((new ReflectionClass(WaitingAccountClaimOutcome::class))->getConstants() as $name => $code) {
			$this->assertSame(expected: $code, actual: constant(WaitingAccountInvitationInterface::class . '::' . $name), message: $name);
		}
	}//end testTheInterfaceConstantsAreTheSameCodes()
}//end class
