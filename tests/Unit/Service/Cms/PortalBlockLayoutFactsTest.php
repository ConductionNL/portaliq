<?php

/**
 * Unit tests for PortalBlockLayoutFacts.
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
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-detail-field-may-read-as-link-rows
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Cms;

use OCA\Portaliq\Service\Cms\PortalBlockLayoutFacts;
use PHPUnit\Framework\TestCase;

/**
 * The detail block's facts: what is kept and how many.
 */
class PortalBlockLayoutFactsTest extends TestCase {

	/**
	 * At most five joins are kept, in order, and an entry without facts keeps nothing.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-detail-field-may-read-as-link-rows
	 *
	 * @return void
	 */
	public function testAtMostFiveJoinsAreKept(): void {
		$joins = [];
		foreach (range(start: 1, end: 7) as $n) {
			$joins[] = ['field' => 'portalFacts', 'facts' => ["Van $n", "Tot $n"], 'label' => "Periode $n", 'template' => '{1} tot {2}'];
		}

		$out = (new PortalBlockLayoutFacts())->forEntry(entry: ['joinFacts' => $joins]);

		$this->assertSame(expected: ['joinFacts'], actual: array_keys($out));
		$this->assertSame(
			expected: ['Periode 1', 'Periode 2', 'Periode 3', 'Periode 4', 'Periode 5'],
			actual: array_column($out['joinFacts'], 'label')
		);
		$this->assertSame(expected: [], actual: (new PortalBlockLayoutFacts())->forEntry(entry: []));
	}//end testAtMostFiveJoinsAreKept()
}//end class
