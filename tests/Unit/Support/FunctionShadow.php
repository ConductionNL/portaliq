<?php

/**
 * Answers for the namespaced function shadows in function-shadows.php.
 *
 * SPDX-License-Identifier: EUPL-1.2
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 *
 * @category  Test
 * @package   OCA\Portaliq
 * @author    Conduction <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 * @link      https://portaliq.conduction.nl
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Support;

/**
 * A test sets an answer for a PHP function (tempnam, fopen, file_get_contents...)
 * as portaliq code calls it unqualified; every call without an answer passes
 * through to the global function. Lets a test reach the branch that handles an
 * I/O failure the filesystem cannot be made to produce. Reset in tearDown.
 */
final class FunctionShadow {

	/**
	 * Answer per function name.
	 *
	 * @var array<string, callable>
	 */
	private static array $answers = [];

	/**
	 * Answer every unqualified call of a function with this callable; it gets the call's arguments.
	 *
	 * @param string   $function The global function name.
	 * @param callable $answer   The stand-in.
	 *
	 * @return void
	 */
	public static function answer(string $function, callable $answer): void {
		self::$answers[$function] = $answer;
	}

	/**
	 * Drop every answer.
	 *
	 * @return void
	 */
	public static function reset(): void {
		self::$answers = [];
	}

	/**
	 * Call the answer for a function, or the global function itself.
	 *
	 * @param string       $function The global function name.
	 * @param array<mixed> $args     The call's arguments.
	 *
	 * @return mixed
	 */
	public static function call(string $function, array $args): mixed {
		if (isset(self::$answers[$function]) === true) {
			return (self::$answers[$function])(...$args);
		}

		return ('\\' . $function)(...$args);
	}
}
