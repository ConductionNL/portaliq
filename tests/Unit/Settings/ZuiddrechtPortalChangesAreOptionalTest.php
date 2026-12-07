<?php

/**
 * The Zuiddrecht example set installs without the Zuiddrecht portal: no seed
 * creates portal 'zuiddrecht' (out of scope since 4 Dec), so every change of
 * portaliq's fragment that edits it is optional and is left out when the
 * portal is absent, instead of refusing the whole set.
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Settings
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * @link https://conduction.nl
 *
 * @spec exclude example-set data integrity; no requirement covers the demo fragment
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Settings;

use PHPUnit\Framework\TestCase;

/**
 * Every change on a portal in the Zuiddrecht fragment is optional.
 */
class ZuiddrechtPortalChangesAreOptionalTest extends TestCase {

	private const DIRECTORY = __DIR__ . '/../../../lib/Settings/example-sets';

	/**
	 * The changes on a portal, by file and key, across the fragment and its zuiddrecht.d parts.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	private static function portalChanges(): array {
		$files = [self::DIRECTORY . '/zuiddrecht.json'];
		$parts = glob(self::DIRECTORY . '/zuiddrecht.d/*.json');
		if ($parts !== false) {
			$files = array_merge($files, $parts);
		}

		$changes = [];
		foreach ($files as $file) {
			$fragment = json_decode((string)file_get_contents($file), true);
			foreach ((array)($fragment['changes'] ?? []) as $change) {
				if ($change['register'] === 'portaliq' && $change['schema'] === 'portal') {
					$changes[basename($file) . '#' . $change['key']] = $change;
				}
			}
		}

		return $changes;
	}//end portalChanges()

	/**
	 * Each portal change is found by slug and is left out when that portal is not there.
	 *
	 * @return void
	 */
	public function testEveryPortalChangeIsOptional(): void {
		$changes = self::portalChanges();
		$this->assertCount(expectedCount: 4, haystack: $changes);
		foreach ($changes as $where => $change) {
			$this->assertSame(expected: ['slug' => 'zuiddrecht'], actual: $change['where'], message: $where);
			$this->assertTrue(condition: $change['optional'] ?? false, message: $where . ' must be optional: no seed creates the Zuiddrecht portal');
			$this->assertArrayNotHasKey(key: 'object', array: $change, message: $where);
		}
	}//end testEveryPortalChangeIsOptional()
}//end class
