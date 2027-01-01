<?php

/**
 * ProfilePrefillKey: keeping a known prefill source on an action field.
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
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-an-action-field-may-start-from-the-signed-in-residents-name-or-e-mail-address
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Contribution;

use OCA\Portaliq\Contribution\ProfilePrefillKey;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The profile prefill key.
 */
class ProfilePrefillKeyTest extends TestCase {
	/**
	 * The declared sources a field may start from.
	 *
	 * @return array<string, array{0: string}>
	 */
	public static function knownSources(): array {
		return ['name' => ['name'], 'email' => ['email']];
	}//end knownSources()

	/**
	 * A known source is copied onto the entry and the rest of the entry stays.
	 *
	 * @param string $source The declared prefill source.
	 *
	 * @return void
	 */
	#[DataProvider('knownSources')]
	public function testAKnownSourceIsCopiedOntoTheEntry(string $source): void {
		$entry = (new ProfilePrefillKey())->apply(entry: ['key' => 'who'], source: ['prefill' => $source]);

		$this->assertSame(expected: ['key' => 'who', 'prefill' => $source], actual: $entry);
	}//end testAKnownSourceIsCopiedOntoTheEntry()

	/**
	 * Anything else, or no prefill at all, leaves the entry as it was.
	 *
	 * @return void
	 */
	public function testAnythingElseLeavesTheEntryAsItWas(): void {
		$key   = new ProfilePrefillKey();
		$entry = ['key' => 'who'];

		$this->assertSame(expected: $entry, actual: $key->apply(entry: $entry, source: ['prefill' => 'phone']));
		$this->assertSame(expected: $entry, actual: $key->apply(entry: $entry, source: ['prefill' => 'Name']));
		$this->assertSame(expected: $entry, actual: $key->apply(entry: $entry, source: ['prefill' => ['name']]));
		$this->assertSame(expected: $entry, actual: $key->apply(entry: $entry, source: ['prefill' => null]));
		$this->assertSame(expected: $entry, actual: $key->apply(entry: $entry, source: []));
	}//end testAnythingElseLeavesTheEntryAsItWas()

	/**
	 * Only name and e-mail are sources.
	 *
	 * @return void
	 */
	public function testOnlyNameAndEmailAreSources(): void {
		$this->assertSame(expected: ['name', 'email'], actual: ProfilePrefillKey::SOURCES);
	}//end testOnlyNameAndEmailAreSources()
}//end class
