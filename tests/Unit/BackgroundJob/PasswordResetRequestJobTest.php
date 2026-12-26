<?php

/**
 * Portaliq Password Reset Request Job Test
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\BackgroundJob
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

namespace OCA\Portaliq\Tests\Unit\BackgroundJob;

use OCA\Portaliq\BackgroundJob\PasswordResetRequestJob;
use OCA\Portaliq\Service\Identity\ObjectAccountService;
use OCP\AppFramework\Utility\ITimeFactory;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

/**
 * A password-reset request runs off the request, so the sign-in page answers
 * the same whether or not an account exists: the job hands the portal and the
 * address to the account service, and a malformed argument becomes empty text.
 *
 * @covers \OCA\Portaliq\BackgroundJob\PasswordResetRequestJob
 *
 * @spec openspec/changes/client-password-reset-in-the-portal/specs/portal-ways-in/spec.md
 */
class PasswordResetRequestJobTest extends TestCase {

	public function testTheJobPassesPortalAndAddressToTheAccountService(): void {
		$accounts = $this->createMock(ObjectAccountService::class);
		$seen     = [];
		$accounts->expects($this->exactly(3))->method('reset')->willReturnCallback(
			function (string $portal, string $email) use (&$seen): bool {
				$seen[] = [$portal, $email];
				return true;
			}
		);
		$job = new PasswordResetRequestJob($this->createMock(ITimeFactory::class), $accounts);

		$run = new ReflectionMethod($job, 'run');
		$run->invoke($job, ['portal' => 'academie', 'address' => 'tom@example.org']);
		$run->invoke($job, null);
		$run->invoke($job, ['portal' => 5, 'unknown' => 'x']);

		$this->assertSame([['academie', 'tom@example.org'], ['', ''], ['5', '']], $seen);
	}//end testTheJobPassesPortalAndAddressToTheAccountService()
}//end class
