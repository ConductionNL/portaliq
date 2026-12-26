<?php

/**
 * Tests for PortalBlockLayoutValueLabels: a collection table's own words per value.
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
 * @spec openspec/changes/block-value-labels/specs/portal-contribution-contract/spec.md#requirement-a-collection-table-block-may-name-its-own-words-per-value
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Cms;

use OCA\Portaliq\Service\Cms\PortalBlockLayoutValueLabels;
use PHPUnit\Framework\TestCase;

/**
 * @spec openspec/changes/block-value-labels/specs/portal-contribution-contract/spec.md#requirement-a-collection-table-block-may-name-its-own-words-per-value
 */
class PortalBlockLayoutValueLabelsTest extends TestCase {

	/**
	 * The tickets table reads its priorities as P1 to P4; a bad field name, a blank word and a non-string word are left out.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/block-value-labels/specs/portal-contribution-contract/spec.md#requirement-a-collection-table-block-may-name-its-own-words-per-value
	 */
	public function testTheTicketsTableReadsPrioritiesAsP1ToP4(): void {
		$labels = new PortalBlockLayoutValueLabels();

		$this->assertSame(
			expected: ['valueLabels' => ['priority' => ['urgent' => 'P1', 'high' => 'P2', 'normal' => 'P3', 'low' => 'P4']]],
			actual: $labels->forEntry(entry: ['valueLabels' => [
				'priority'   => ['urgent' => ' P1 ', 'high' => 'P2', 'normal' => 'P3', 'low' => 'P4', 'none' => '  ', 'odd' => 7],
				'bad field'  => ['a' => 'b'],
				'status'     => 'Open',
				7            => ['a' => 'b'],
			],
			]),
		);
	}//end testTheTicketsTableReadsPrioritiesAsP1ToP4()

	/**
	 * Without words a table keeps none.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/block-value-labels/specs/portal-contribution-contract/spec.md#requirement-a-collection-table-block-may-name-its-own-words-per-value
	 */
	public function testWithoutWordsNothingIsKept(): void {
		$labels = new PortalBlockLayoutValueLabels();

		$this->assertSame(expected: [], actual: $labels->forEntry(entry: []));
		$this->assertSame(expected: [], actual: $labels->forEntry(entry: ['valueLabels' => 'P1']));
		$this->assertSame(expected: [], actual: $labels->forEntry(entry: ['valueLabels' => ['priority' => ['urgent' => '']]]));
	}//end testWithoutWordsNothingIsKept()

	/**
	 * A table keeps its words per language, and leaves out a language code or words that are malformed.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/tickets-page-english/specs/portal-contribution-contract/spec.md#requirement-a-collection-table-block-may-word-its-values-per-language
	 */
	public function testWordsPerLanguageAreKept(): void {
		$labels = new PortalBlockLayoutValueLabels();

		$this->assertSame(
			expected: [
				'valueLabelsByLanguage' => ['en' => ['status' => ['new' => 'Received']]],
			],
			actual: $labels->forEntry(entry: ['valueLabelsByLanguage' => [
				'en'      => ['status' => ['new' => ' Received ', 'odd' => ''], 'bad field' => ['a' => 'b']],
				'English' => ['status' => ['new' => 'x']],
				'nl'      => 'Open',
			],
			]),
		);
		$this->assertSame(expected: [], actual: $labels->forEntry(entry: ['valueLabelsByLanguage' => 'en']));
	}//end testWordsPerLanguageAreKept()
}//end class
