<?php

/**
 * ContributionReadGeneration: the counter that tells readers a contribution changed.
 *
 * @category Tests
 * @package  OCA\Portaliq\Tests\Unit\Portal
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

namespace OCA\Portaliq\Tests\Unit\Portal;

use OCA\Portaliq\Portal\ContributionReadGeneration;
use PHPUnit\Framework\TestCase;

/**
 * The contribution read generation.
 */
class ContributionReadGenerationTest extends TestCase {
	/**
	 * Each advance raises the generation by one, and every instance sees the same number.
	 *
	 * @return void
	 */
	public function testAdvanceRaisesTheSharedGenerationByOne(): void {
		$first = new ContributionReadGeneration();
		$second = new ContributionReadGeneration();
		$before = $first->current();

		$first->advance();
		$this->assertSame(expected: $before + 1, actual: $first->current());
		$this->assertSame(expected: $before + 1, actual: $second->current());

		$second->advance();
		$this->assertSame(expected: $before + 2, actual: $first->current());
	}//end testAdvanceRaisesTheSharedGenerationByOne()

	/**
	 * Reading the generation does not change it.
	 *
	 * @return void
	 */
	public function testReadingDoesNotAdvance(): void {
		$generation = new ContributionReadGeneration();
		$this->assertSame(expected: $generation->current(), actual: $generation->current());
	}//end testReadingDoesNotAdvance()
}//end class
