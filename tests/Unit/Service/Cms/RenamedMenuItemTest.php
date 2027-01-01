<?php

/**
 * SPDX-FileCopyrightText: 2027 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * A renamed menu item keeps the name it places and its menu names, and
 * anything that is not one is left out.
 *
 * @spec openspec/changes/mijn-conduction-my-tickets-in-the-menu/specs/site-resident-menu/spec.md#requirement-a-portals-layout-may-name-a-placed-item-in-the-menu-only
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Cms;

use OCA\Portaliq\Service\Cms\RenamedMenuItem;
use PHPUnit\Framework\TestCase;

/**
 * Tests for RenamedMenuItem.
 */
final class RenamedMenuItemTest extends TestCase {

	/**
	 * The reader with simple rules: a name is app:page text, a text is trimmed, names keep text values.
	 *
	 * @return RenamedMenuItem
	 */
	private function reader(): RenamedMenuItem {
		return new RenamedMenuItem(
			isName: static fn (mixed $value): bool => is_string($value) === true && preg_match('/^[a-z0-9][a-z0-9:_-]*$/i', $value) === 1,
			text: self::textOf(...),
			titles: static fn (mixed $titles): array => array_filter((array)$titles, 'is_string'),
		);
	}//end reader()

	/**
	 * A scalar as trimmed text, anything else as ''.
	 *
	 * @param mixed $value The value.
	 *
	 * @return string The text.
	 */
	private static function textOf(mixed $value): string {
		if (is_scalar($value) === false) {
			return '';
		}

		return trim((string)$value);
	}//end textOf()

	/**
	 * A renamed item keeps its name, menu name and names per language.
	 *
	 * @return void
	 */
	public function testARenamedItemKeepsItsNames(): void {
		$this->assertSame(
			expected: ['item' => 'pipelinq:organisationRequests', 'name' => 'Mijn tickets', 'names' => ['en' => 'My tickets']],
			actual: $this->reader()->from(item: ['item' => ' pipelinq:organisationRequests ', 'name' => ' Mijn tickets ', 'names' => ['en' => 'My tickets']])
		);
		$this->assertSame(expected: ['item' => 'inbox'], actual: $this->reader()->from(item: ['item' => 'inbox', 'name' => '']));
	}//end testARenamedItemKeepsItsNames()

	/**
	 * A plain link, a text item, an item that is no name and a non-string item are no renamed item.
	 *
	 * @return void
	 */
	public function testAnythingElseIsNoRenamedItem(): void {
		$cases = [
			['item' => 'inbox', 'link' => '/a'],
			'inbox',
			['item' => 'not a name!'],
			['item' => ''],
			['item' => ['x']],
			['name' => 'Mijn tickets'],
		];
		foreach ($cases as $case) {
			$this->assertNull(actual: $this->reader()->from(item: $case), message: var_export($case, true));
		}
	}//end testAnythingElseIsNoRenamedItem()
}//end class
