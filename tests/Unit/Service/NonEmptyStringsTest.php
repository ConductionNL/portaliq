<?php

/**
 * NonEmptyStrings: a stored value becomes the list of its non-empty strings.
 *
 * @category Tests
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

use OCA\Portaliq\Service\NonEmptyStrings;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The non-empty strings helper.
 */
class NonEmptyStringsTest extends TestCase {
	/**
	 * Strings are kept in order and everything else is dropped, with the keys renumbered.
	 *
	 * @return void
	 */
	public function testKeepsOnlyNonEmptyStringsInOrder(): void {
		$result = (new NonEmptyStrings())->from(value: ['a', '', 7, null, 'b', ['c'], true, 'c']);

		$this->assertSame(expected: ['a', 'b', 'c'], actual: $result);
	}//end testKeepsOnlyNonEmptyStringsInOrder()

	/**
	 * An associative array gives its string values as a plain list.
	 *
	 * @return void
	 */
	public function testAssociativeArrayGivesAPlainList(): void {
		$result = (new NonEmptyStrings())->from(value: ['x' => 'one', 'y' => '', 'z' => 'two']);

		$this->assertSame(expected: ['one', 'two'], actual: $result);
	}//end testAssociativeArrayGivesAPlainList()

	/**
	 * A value that is not an array gives an empty list.
	 *
	 * @param mixed $value The raw value.
	 *
	 * @return void
	 */
	#[DataProvider('notArrays')]
	public function testAValueThatIsNotAnArrayGivesAnEmptyList(mixed $value): void {
		$this->assertSame(expected: [], actual: (new NonEmptyStrings())->from(value: $value));
	}//end testAValueThatIsNotAnArrayGivesAnEmptyList()

	/**
	 * Values that are not arrays, strings included.
	 *
	 * @return array<string, array{0: mixed}>
	 */
	public static function notArrays(): array {
		return [
			'null'   => [null],
			'string' => ['a'],
			'int'    => [3],
			'object' => [new \stdClass()],
		];
	}//end notArrays()
}//end class
