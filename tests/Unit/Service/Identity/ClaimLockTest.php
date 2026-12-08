<?php

/**
 * ClaimLock: one claim per account at a time.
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

use OCA\Portaliq\Service\Identity\ClaimLock;
use OCP\Lock\ILockingProvider;
use OCP\Lock\LockedException;
use PHPUnit\Framework\TestCase;

/**
 * Takes and releases the per-account claim lock.
 *
 * @covers \OCA\Portaliq\Service\Identity\ClaimLock
 */
final class ClaimLockTest extends TestCase {

	/**
	 * The lock is taken on the first free try.
	 *
	 * @return void
	 */
	public function testAFreeLockIsTaken(): void {
		$locks = $this->createMock(ILockingProvider::class);
		$locks->expects($this->once())->method('acquireLock')->with('portaliq/claim/acc-1', ILockingProvider::LOCK_EXCLUSIVE);
		$this->assertTrue((new ClaimLock(locks: $locks))->acquire('acc-1'));
	}//end testAFreeLockIsTaken()

	/**
	 * A held lock is retried, then taken once it frees up.
	 *
	 * @return void
	 */
	public function testAHeldLockIsRetried(): void {
		$locks = $this->createMock(ILockingProvider::class);
		$calls = 0;
		$locks->expects($this->exactly(2))->method('acquireLock')->willReturnCallback(
			static function () use (&$calls): void {
				$calls++;
				if ($calls === 1) {
					throw new LockedException('portaliq/claim/acc-1');
				}
			}
		);
		$this->assertTrue((new ClaimLock(locks: $locks, retries: 2))->acquire('acc-1'));
	}//end testAHeldLockIsRetried()

	/**
	 * A lock that stays held gives up after the retries.
	 *
	 * @return void
	 */
	public function testALockThatStaysHeldIsNotTaken(): void {
		$locks = $this->createMock(ILockingProvider::class);
		$locks->expects($this->exactly(2))->method('acquireLock')->willThrowException(new LockedException('portaliq/claim/acc-1'));
		$this->assertFalse((new ClaimLock(locks: $locks, retries: 1))->acquire('acc-1'));
	}//end testALockThatStaysHeldIsNotTaken()

	/**
	 * Releasing frees the account's exclusive lock.
	 *
	 * @return void
	 */
	public function testReleaseFreesTheLock(): void {
		$locks = $this->createMock(ILockingProvider::class);
		$locks->expects($this->once())->method('releaseLock')->with('portaliq/claim/acc-1', ILockingProvider::LOCK_EXCLUSIVE);
		(new ClaimLock(locks: $locks))->release('acc-1');
	}//end testReleaseFreesTheLock()
}//end class
