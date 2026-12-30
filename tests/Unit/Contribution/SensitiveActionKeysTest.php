<?php

/**
 * SensitiveActionKeys: keeping a well-formed sensitive flag and its timer.
 *
 * @category Tests
 * @package  OCA\Portaliq\Tests\Unit\Contribution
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
 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Contribution;

use OCA\Portaliq\Contribution\SensitiveActionKeys;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The sensitive action keys.
 */
class SensitiveActionKeysTest extends TestCase {
	/**
	 * A sensitive local action keeps the flag, drops `anonymous` and gets the default timer.
	 *
	 * @return void
	 */
	public function testASensitiveLocalActionGetsTheDefaultTimer(): void {
		$action = (new SensitiveActionKeys())->apply(
			action: ['endpoint' => '/apps/x/reveal', 'sensitive' => true, 'anonymous' => true]
		);

		$this->assertSame(
			expected: ['endpoint' => '/apps/x/reveal', 'sensitive' => true, 'hideAfterSeconds' => SensitiveActionKeys::DEFAULT_SECONDS],
			actual: $action
		);
	}//end testASensitiveLocalActionGetsTheDefaultTimer()

	/**
	 * The timer is kept from 10 to 600 seconds, as an integer.
	 *
	 * @param mixed $seconds  The declared timer.
	 * @param int   $expected The timer kept.
	 *
	 * @return void
	 */
	#[DataProvider('timers')]
	public function testTheTimerIsKeptWithinItsBounds(mixed $seconds, int $expected): void {
		$action = (new SensitiveActionKeys())->apply(
			action: ['endpoint' => '/a', 'sensitive' => true, 'hideAfterSeconds' => $seconds]
		);

		$this->assertSame(expected: $expected, actual: $action['hideAfterSeconds']);
	}//end testTheTimerIsKeptWithinItsBounds()

	/**
	 * Declared timers and the timer that results.
	 *
	 * @return array<string, array{0: mixed, 1: int}>
	 */
	public static function timers(): array {
		return [
			'shortest' => [10, 10],
			'longest' => [600, 600],
			'too short' => [9, 60],
			'too long' => [601, 60],
			'a string' => ['30', 60],
			'a float' => [30.0, 60],
		];
	}//end timers()

	/**
	 * A sensitive flag on an action that is not local, or not exactly true, is dropped with its timer.
	 *
	 * @return void
	 */
	public function testAMalformedFlagIsDropped(): void {
		$keys = new SensitiveActionKeys();

		$this->assertSame(
			expected: ['endpoint' => 'https://elsewhere.example/x'],
			actual: $keys->apply(action: ['endpoint' => 'https://elsewhere.example/x', 'sensitive' => true, 'hideAfterSeconds' => 30])
		);
		$this->assertSame(
			expected: ['endpoint' => '/a', 'anonymous' => true],
			actual: $keys->apply(action: ['endpoint' => '/a', 'sensitive' => 'yes', 'hideAfterSeconds' => 30, 'anonymous' => true])
		);
	}//end testAMalformedFlagIsDropped()

	/**
	 * Only an action whose flag is exactly true is sensitive.
	 *
	 * @return void
	 */
	public function testOnlyATrueFlagIsSensitive(): void {
		$this->assertTrue(condition: SensitiveActionKeys::isSensitive(action: ['sensitive' => true]));
		$this->assertFalse(condition: SensitiveActionKeys::isSensitive(action: ['sensitive' => 1]));
		$this->assertFalse(condition: SensitiveActionKeys::isSensitive(action: []));
	}//end testOnlyATrueFlagIsSensitive()
}//end class
