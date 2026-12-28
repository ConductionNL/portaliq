<?php

/**
 * Tests for BlockNoteFigures::filling: how a side-column note is filled from the open record.
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Service\Cms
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
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-note-in-the-side-column-may-be-filled-from-the-open-record
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Cms;

use OCA\Portaliq\Service\Cms\BlockNoteFigures;
use PHPUnit\Framework\TestCase;

/**
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-note-in-the-side-column-may-be-filled-from-the-open-record
 */
class BlockNoteFiguresFillingTest extends TestCase {

	/**
	 * A term keeps at most four `from` fields, in order, with its until and ended field.
	 *
	 * @return void
	 */
	public function testATermKeepsAtMostFourFromFieldsInOrder(): void {
		$filling = (new BlockNoteFigures())->filling(
			note: [
				'fromRecord'    => true,
				'figureDisplay' => 'bar',
				'term'          => ['from' => ['a', 'b', 'bad field', 'c', 'd', 'e'], 'until' => 'deadline', 'endedField' => 'isFinalStatus'],
			]
		);

		$this->assertSame(
			expected: [
				'fromRecord'    => true,
				'figureDisplay' => 'bar',
				'term'          => ['from' => ['a', 'b', 'c', 'd'], 'until' => 'deadline', 'endedField' => 'isFinalStatus'],
			],
			actual: $filling
		);
	}//end testATermKeepsAtMostFourFromFieldsInOrder()

	/**
	 * A malformed ended field is left out; a malformed until drops the whole term.
	 *
	 * @return void
	 */
	public function testAMalformedTermPartIsLeftOut(): void {
		$figures = new BlockNoteFigures();

		$this->assertSame(
			expected: ['fromRecord' => true, 'term' => ['from' => ['startDate'], 'until' => 'deadline']],
			actual: $figures->filling(note: ['fromRecord' => true, 'term' => ['from' => 'startDate', 'until' => 'deadline', 'endedField' => '../x']])
		);
		$this->assertSame(
			expected: ['fromRecord' => true],
			actual: $figures->filling(note: ['fromRecord' => true, 'term' => ['from' => 'startDate', 'until' => 'bad field']])
		);
		$this->assertSame(expected: [], actual: $figures->filling(note: ['term' => ['from' => 'startDate', 'until' => 'deadline']]));
	}//end testAMalformedTermPartIsLeftOut()
}//end class
