<?php

/**
 * Unit tests for PortalTextWords: the text steps the portal's worded values share.
 *
 * SPDX-FileCopyrightText: 2027 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Cms;

use OCA\Portaliq\Service\Cms\PortalTextWords;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * A text is trimmed and cut, and texts per language keep only well formed tags and usable text.
 *
 * @spec openspec/changes/detail-field-words/specs/portal-contribution-contract/spec.md#requirement-a-detail-block-may-word-and-render-its-own-fields
 */
#[CoversClass(PortalTextWords::class)]
class PortalTextWordsTest extends TestCase {

	/**
	 * A scalar is trimmed and cut; a boolean, a list or null gives nothing.
	 *
	 * @return void
	 */
	public function testCutTrimsAndCutsAScalar(): void {
		$this->assertSame(expected: 'Open', actual: PortalTextWords::cut(value: '  Open ', max: 10));
		$this->assertSame(expected: 'Ope', actual: PortalTextWords::cut(value: 'Open', max: 3));
		$this->assertSame(expected: '12', actual: PortalTextWords::cut(value: 12, max: 5));
		$this->assertSame(expected: '', actual: PortalTextWords::cut(value: true, max: 5));
		$this->assertSame(expected: '', actual: PortalTextWords::cut(value: ['a'], max: 5));
		$this->assertSame(expected: '', actual: PortalTextWords::cut(value: null, max: 5));
	}//end testCutTrimsAndCutsAScalar()

	/**
	 * Only well formed language tags with usable text are kept.
	 *
	 * @return void
	 */
	public function testByLanguageKeepsWellFormedTagsWithText(): void {
		$clean  = static fn (mixed $text): string => PortalTextWords::cut(value: $text, max: 5);
		$result = PortalTextWords::byLanguage(
			texts: ['en' => ' Open ', 'nl-NL' => 'Geopend!!', 'EN' => 'no', 'fr' => '  ', 0 => 'zero', 'de-de-x' => 'x'],
			clean: $clean
		);

		$this->assertSame(expected: ['en' => 'Open', 'nl-NL' => 'Geope'], actual: $result);
	}//end testByLanguageKeepsWellFormedTagsWithText()

	/**
	 * Values the entry skips are left out, and the list stops at the maximum.
	 *
	 * @return void
	 */
	public function testCappedSkipsEntriesAndStopsAtTheMaximum(): void {
		$entry = static function (mixed $value, mixed $stored): ?array {
			if ($stored === '') {
				return null;
			}

			return ['key' => (string)$value, 'word' => $stored];
		};

		$this->assertSame(
			expected: ['a' => 'A', 'c' => 'C'],
			actual: PortalTextWords::capped(values: ['a' => 'A', 'b' => '', 'c' => 'C', 'd' => 'D'], max: 2, entry: $entry)
		);
		$this->assertSame(expected: [], actual: PortalTextWords::capped(values: [], max: 2, entry: $entry));
	}//end testCappedSkipsEntriesAndStopsAtTheMaximum()

	/**
	 * A repeated key overwrites its entry and does not use up the maximum.
	 *
	 * @return void
	 */
	public function testCappedCountsDistinctKeys(): void {
		$entry = static fn (mixed $value, mixed $stored): array => ['key' => 'k', 'word' => (string)$stored];

		$this->assertSame(expected: ['k' => 'z'], actual: PortalTextWords::capped(values: ['x', 'y', 'z'], max: 2, entry: $entry));
	}//end testCappedCountsDistinctKeys()
}//end class
