<?php

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Contribution;

use OCA\Portaliq\Contribution\ColumnEmptyTextNormaliser;
use PHPUnit\Framework\TestCase;

/**
 * A column's `emptyText` is kept when usable and kept as a word.
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-detail-field-may-read-as-a-table-of-lines-with-totals
 */
class ColumnEmptyTextNormaliserTest extends TestCase {
	/**
	 * A usable word is kept on a column.
	 *
	 * @return void
	 */
	public function testAColumnKeepsItsEmptyText(): void {
		$out = (new ColumnEmptyTextNormaliser())->apply(entry: ['field' => 'a'], source: ['emptyText' => 'geen']);
		$this->assertSame(expected: ['field' => 'a', 'emptyText' => 'geen'], actual: $out);
	}//end testAColumnKeepsItsEmptyText()

	/**
	 * An empty word, a non-string and a word over 200 characters add nothing.
	 *
	 * @return void
	 */
	public function testAnUnusableWordIsLeftOut(): void {
		$normaliser = new ColumnEmptyTextNormaliser();
		$entry      = ['field' => 'a'];
		$this->assertSame(expected: $entry, actual: $normaliser->apply(entry: $entry, source: ['emptyText' => '']));
		$this->assertSame(expected: $entry, actual: $normaliser->apply(entry: $entry, source: ['emptyText' => 5]));
		$this->assertSame(expected: $entry, actual: $normaliser->apply(entry: $entry, source: ['emptyText' => str_repeat('x', 201)]));
	}//end testAnUnusableWordIsLeftOut()
}//end class
