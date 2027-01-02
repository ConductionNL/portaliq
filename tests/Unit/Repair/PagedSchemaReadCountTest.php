<?php

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Repair;

use OCA\Portaliq\Repair\PagedSchemaRead;
use PHPUnit\Framework\TestCase;

/**
 * The shared repair helper counts only the rows whose write reports true.
 *
 * @spec exclude Test of a shared repair helper; the @spec of each repair step covers what it repairs.
 */
class PagedSchemaReadCountTest extends TestCase {
	/**
	 * A repair step that only exposes the helper.
	 *
	 * @return object
	 */
	private function step(): object {
		return new class {
			use PagedSchemaRead;

			/**
			 * @param array<int, array<string, mixed>> $rows  The rows.
			 * @param callable                         $write The write.
			 *
			 * @return int
			 */
			public function count(array $rows, callable $write): int {
				return $this->countWritten(rows: $rows, write: $write);
			}
		};
	}

	/**
	 * Only the rows the write accepts are counted.
	 *
	 * @return void
	 */
	public function testOnlyWrittenRowsAreCounted(): void {
		$rows = [['id' => 'a'], ['id' => 'b'], ['id' => 'c']];
		$seen = [];
		$count = $this->step()->count(
			rows: $rows,
			write: static function (array $row) use (&$seen): bool {
				$seen[] = $row['id'];

				return $row['id'] !== 'b';
			}
		);

		$this->assertSame(expected: 2, actual: $count);
		$this->assertSame(expected: ['a', 'b', 'c'], actual: $seen);
	}

	/**
	 * A page without rows counts nothing and calls nothing.
	 *
	 * @return void
	 */
	public function testAnEmptyPageCountsNothing(): void {
		$count = $this->step()->count(rows: [], write: static fn (array $row): bool => true);

		$this->assertSame(expected: 0, actual: $count);
	}
}
