<?php

/**
 * Portaliq Password Set Attempt Test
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
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Identity;

use OCA\Portaliq\Service\Identity\PasswordSetAttempt;
use PHPUnit\Framework\TestCase;

/**
 * The attempt is complete only when the token and the password were sent.
 */
class PasswordSetAttemptTest extends TestCase {

	/**
	 * An empty token or password makes the attempt incomplete.
	 *
	 * @return void
	 */
	public function testTheAttemptIsCompleteOnlyWithTokenAndPassword(): void {
		$this->assertTrue((new PasswordSetAttempt(userId: 'fenna', token: 'tok', password: 'secret'))->isComplete());
		$this->assertFalse((new PasswordSetAttempt(userId: 'fenna', token: '', password: 'secret'))->isComplete());
		$this->assertFalse((new PasswordSetAttempt(userId: 'fenna', token: 'tok', password: ''))->isComplete());
	}//end testTheAttemptIsCompleteOnlyWithTokenAndPassword()
}//end class
