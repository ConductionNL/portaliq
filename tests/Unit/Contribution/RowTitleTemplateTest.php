<?php

/**
 * RowTitleTemplate: the sentence a rows block titles its rows with.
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
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Contribution;

use OCA\Portaliq\Contribution\RowTitleTemplate;
use PHPUnit\Framework\TestCase;

/**
 * The badges of a record head.
 */
class RowTitleTemplateTest extends TestCase {
	/**
	 * A rows block keeps a sentence that names only fields the collection projects.
	 *
	 * @return void
	 */
	public function testKeepsASentenceOfKnownFields(): void {
		$block = ['titleTemplate' => ' Ticket {reference} van {requester.name} '];

		$keys = (new RowTitleTemplate())->keys(display: 'rows', block: $block, collection: ['fields' => ['reference', 'requester']]);

		$this->assertSame(expected: ['titleTemplate' => 'Ticket {reference} van {requester.name}'], actual: $keys);
	}//end testKeepsASentenceOfKnownFields()

	/**
	 * Any display but rows keeps no sentence.
	 *
	 * @return void
	 */
	public function testKeepsNothingOutsideRows(): void {
		$block = ['titleTemplate' => 'Ticket {reference}'];

		$this->assertSame(expected: [], actual: (new RowTitleTemplate())->keys(display: 'table', block: $block, collection: null));
	}//end testKeepsNothingOutsideRows()

	/**
	 * A sentence naming a field the collection does not project, or no field at all
	 * between braces, is dropped so the row title stays its fields joined.
	 *
	 * @return void
	 */
	public function testDropsASentenceItCannotFill(): void {
		$template = new RowTitleTemplate();
		$known    = ['fields' => ['reference']];

		$this->assertSame(expected: [], actual: $template->keys(display: 'rows', block: ['titleTemplate' => 'Ticket {other}'], collection: $known));
		$this->assertSame(expected: [], actual: $template->keys(display: 'rows', block: ['titleTemplate' => 'Ticket {}'], collection: $known));
		$this->assertSame(expected: [], actual: $template->keys(display: 'rows', block: ['titleTemplate' => '   '], collection: $known));
		$this->assertSame(expected: [], actual: $template->keys(display: 'rows', block: [], collection: $known));
	}//end testDropsASentenceItCannotFill()

	/**
	 * Without a known collection the sentence is kept, and a plain sentence needs no field.
	 *
	 * @return void
	 */
	public function testKeepsASentenceWhenTheCollectionIsUnknown(): void {
		$template = new RowTitleTemplate();

		$this->assertSame(
			expected: ['titleTemplate' => 'Ticket {reference}'],
			actual: $template->keys(display: 'rows', block: ['titleTemplate' => 'Ticket {reference}'], collection: null)
		);
		$this->assertSame(
			expected: ['titleTemplate' => 'Ticket'],
			actual: $template->keys(display: 'rows', block: ['titleTemplate' => 'Ticket'], collection: ['fields' => []])
		);
	}//end testKeepsASentenceWhenTheCollectionIsUnknown()

	/**
	 * A sentence over two hundred characters is dropped.
	 *
	 * @return void
	 */
	public function testDropsASentenceOverTwoHundredCharacters(): void {
		$block = ['titleTemplate' => str_repeat('x', 201)];

		$this->assertSame(expected: [], actual: (new RowTitleTemplate())->keys(display: 'rows', block: $block, collection: null));
	}//end testDropsASentenceOverTwoHundredCharacters()
}//end class
