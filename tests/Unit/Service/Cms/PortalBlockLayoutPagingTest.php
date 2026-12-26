<?php

/**
 * PortalBlockLayoutPaging: a collection table's paging held to a fixed shape.
 *
 * @category Tests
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
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Cms;

use OCA\Portaliq\Service\Cms\PortalBlockLayoutPaging;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The paging of a collection table.
 */
class PortalBlockLayoutPagingTest extends TestCase {
	/**
	 * A whole size with its words is kept, the words trimmed.
	 *
	 * @return void
	 */
	public function testKeepsASizeWithItsWords(): void {
		$lines = ['en' => 'Show {from}-{to}', 'x' => 'bad locale code', 'nl' => ''];
		$out   = (new PortalBlockLayoutPaging())->forEntry(entry: ['paging' => ['size' => 10, 'line' => ' Toon {from}-{to} ', 'lines' => $lines]]);

		$this->assertSame(expected: 10, actual: $out['paging']['size']);
		$this->assertSame(expected: 'Toon {from}-{to}', actual: $out['paging']['line']);
		$this->assertSame(expected: ['en' => 'Show {from}-{to}'], actual: $out['paging']['lines']);
	}//end testKeepsASizeWithItsWords()

	/**
	 * Words that are empty are left out, not kept as empty strings.
	 *
	 * @return void
	 */
	public function testLeavesOutEmptyWords(): void {
		$out = (new PortalBlockLayoutPaging())->forEntry(entry: ['paging' => ['size' => 2, 'line' => '   ']]);

		$this->assertSame(expected: ['paging' => ['size' => 2]], actual: $out);
	}//end testLeavesOutEmptyWords()

	/**
	 * Anything but a whole size from two to a hundred drops the paging.
	 *
	 * @param array<string, mixed> $entry The entry as stored.
	 *
	 * @return void
	 */
	#[DataProvider('unpagedEntries')]
	public function testDropsPagingWithoutAFitSize(array $entry): void {
		$this->assertSame(expected: [], actual: (new PortalBlockLayoutPaging())->forEntry(entry: $entry));
	}//end testDropsPagingWithoutAFitSize()

	/**
	 * Entries whose paging does not hold.
	 *
	 * @return array<string, array<int, array<string, mixed>>>
	 */
	public static function unpagedEntries(): array {
		return [
			'no paging'      => [[]],
			'not an array'   => [['paging' => 'yes']],
			'no size'        => [['paging' => ['line' => 'x']]],
			'too small'      => [['paging' => ['size' => 1]]],
			'too large'      => [['paging' => ['size' => 101]]],
			'not whole'      => [['paging' => ['size' => '10']]],
		];
	}//end unpagedEntries()

	/**
	 * The edges two and a hundred are kept.
	 *
	 * @return void
	 */
	public function testKeepsTheEdgeSizes(): void {
		$paging = new PortalBlockLayoutPaging();

		$this->assertSame(expected: 2, actual: $paging->forEntry(entry: ['paging' => ['size' => 2]])['paging']['size']);
		$this->assertSame(expected: 100, actual: $paging->forEntry(entry: ['paging' => ['size' => 100]])['paging']['size']);
	}//end testKeepsTheEdgeSizes()
}//end class
