<?php

/**
 * Unit tests for BlockLead: a block keeps its lead and its per-language leads.
 *
 * @category Tests
 * @package  OCA\Portaliq\Tests\Unit\Contribution
 * @author   Conduction B.V. <info@conduction.nl>
 * @license  EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 * @link     https://github.com/ConductionNL/portaliq
 *
 * @spec exclude Pure normalisation of a declared portal contribution, no functional requirement of its own.
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Contribution;

use OCA\Portaliq\Contribution\BlockLead;
use PHPUnit\Framework\TestCase;

/**
 * The lead sentence of a block, in one language or several.
 */
class BlockLeadTest extends TestCase {

	/**
	 * A block without a lead has no keys.
	 *
	 * @return void
	 */
	public function testNoLeadNoKeys(): void {
		$this->assertSame([], (new BlockLead())->keys(['title' => 'Cases']));
	}

	/**
	 * A lead with a plain "none" text is kept.
	 *
	 * @return void
	 */
	public function testLeadIsKept(): void {
		$keys = (new BlockLead())->keys(['lead' => ['none' => ' You have no cases ']]);

		$this->assertSame(['lead' => ['none' => 'You have no cases']], $keys);
	}

	/**
	 * Per-language leads are kept for two-letter lowercase codes only.
	 *
	 * @return void
	 */
	public function testPerLanguageLeadsKeepTwoLetterCodes(): void {
		$keys = (new BlockLead())->keys(['leads' => [
			'nl' => ['none' => 'Geen zaken'],
			'EN' => ['none' => 'No cases'],
			'eng' => ['none' => 'No cases'],
			'de' => ['none' => '{braces are not plain text}'],
		]]);

		$this->assertSame(['leads' => ['nl' => ['none' => 'Geen zaken']]], $keys);
	}
}//end class
