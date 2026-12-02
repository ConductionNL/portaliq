<?php

/**
 * BoardKeys::keysOf: a detail card and the case screen keep their board keys; another block none.
 *
 * @category Test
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
 * @spec openspec/changes/zuiddrecht-resident-pages-match-the-boards/specs/portal-contribution-contract/spec.md#requirement-a-contribution-may-declare-the-board-displays
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Contribution;

use OCA\Portaliq\Contribution\BoardKeys;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * Picks the board keys by block type.
 */
#[CoversClass(BoardKeys::class)]
final class BoardKeysByTypeTest extends TestCase {

	/**
	 * A detail block answers its detail keys, a case screen its case keys.
	 *
	 * @return void
	 */
	public function testEachBoardBlockAnswersItsOwnKeys(): void {
		$keys   = new BoardKeys();
		$detail = ['type' => 'detail', 'collection' => 'c'];
		$case   = ['type' => 'citizenCase', 'collection' => 'c'];

		$this->assertSame(expected: $keys->detailKeys(block: $detail), actual: $keys->keysOf(block: $detail));
		$this->assertSame(expected: $keys->citizenCaseKeys(block: $case), actual: $keys->keysOf(block: $case));
	}//end testEachBoardBlockAnswersItsOwnKeys()

	/**
	 * Any other block has no board keys.
	 *
	 * @return void
	 */
	public function testAnotherBlockHasNone(): void {
		$this->assertSame(expected: [], actual: (new BoardKeys())->keysOf(block: ['type' => 'list', 'collection' => 'c']));
	}//end testAnotherBlockHasNone()
}//end class
