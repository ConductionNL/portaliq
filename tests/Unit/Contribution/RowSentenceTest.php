<?php

/**
 * RowSentence: the rule a dated row's sentence is kept by.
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
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Contribution;

use OCA\Portaliq\Contribution\RowSentence;
use PHPUnit\Framework\TestCase;

/**
 * Keeps one sentence of a `display: rows` block.
 *
 * @covers \OCA\Portaliq\Contribution\RowSentence
 */
final class RowSentenceTest extends TestCase {

	/**
	 * A sentence without places is kept trimmed.
	 *
	 * @return void
	 */
	public function testASentenceWithoutPlacesIsKeptTrimmed(): void {
		$this->assertSame('Invoice paid', (new RowSentence())->kept('  Invoice paid  ', ['fields' => ['amount']]));
	}//end testASentenceWithoutPlacesIsKeptTrimmed()

	/**
	 * Not a string, blank or too long is not kept.
	 *
	 * @return void
	 */
	public function testABadValueIsNotKept(): void {
		$sentence = new RowSentence();
		$this->assertNull($sentence->kept(42, []));
		$this->assertNull($sentence->kept('   ', []));
		$this->assertNull($sentence->kept(str_repeat('a', 201), []));
	}//end testABadValueIsNotKept()

	/**
	 * With no declared fields, any place is accepted.
	 *
	 * @return void
	 */
	public function testAnyPlaceIsKeptWhenTheCollectionListsNoFields(): void {
		$this->assertSame('{invoiceLines.0.itemName} due', (new RowSentence())->kept(' {invoiceLines.0.itemName} due', []));
	}//end testAnyPlaceIsKeptWhenTheCollectionListsNoFields()

	/**
	 * A place's first step must be a projected field.
	 *
	 * @return void
	 */
	public function testAPlaceMustNameAProjectedField(): void {
		$sentence = new RowSentence();
		$this->assertSame('{lines.0.name}', $sentence->kept('{lines.0.name}', ['fields' => ['lines']]));
		$this->assertNull($sentence->kept('{other}', ['fields' => ['lines']]));
	}//end testAPlaceMustNameAProjectedField()

	/**
	 * A `:time` place names a field like any place, so it must be a projected one.
	 *
	 * @return void
	 */
	public function testATimePlaceMustNameAProjectedField(): void {
		$sentence   = new RowSentence();
		$collection = ['fields' => ['revealedByName', 'revealedAt']];
		$this->assertSame(expected: '{revealedAt:time}', actual: $sentence->kept(declared: '{revealedAt:time}', collection: $collection));
		$this->assertSame(
			expected: '{revealedByName} · {revealedAt:time}',
			actual: $sentence->kept(declared: '{revealedByName} · {revealedAt:time}', collection: $collection)
		);
		$this->assertNull(actual: $sentence->kept(declared: '{revealedByName} · {sentAt:time}', collection: $collection));
	}//end testATimePlaceMustNameAProjectedField()

	/**
	 * Braces that form no valid place are not kept.
	 *
	 * @return void
	 */
	public function testBracesWithoutAValidPlaceAreNotKept(): void {
		$this->assertNull((new RowSentence())->kept('{1bad} and }', []));
	}//end testBracesWithoutAValidPlaceAreNotKept()
}//end class
