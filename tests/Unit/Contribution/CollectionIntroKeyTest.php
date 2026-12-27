<?php

/**
 * Unit tests for CollectionIntroKey: the intro is trimmed, an empty or non-text intro is removed.
 *
 * @category Tests
 * @package  OCA\Portaliq\Tests\Unit\Contribution
 * @author   Conduction B.V. <info@conduction.nl>
 * @license  EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 * @link     https://github.com/ConductionNL/portaliq
 *
 * @spec exclude Pure normalisation of a declared portal contribution, no functional requirement of its own.
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Contribution;

use OCA\Portaliq\Contribution\CollectionIntroKey;
use PHPUnit\Framework\TestCase;

/**
 * The intro text of a collection.
 */
class CollectionIntroKeyTest extends TestCase {

	/**
	 * A collection without an intro is returned as it is.
	 *
	 * @return void
	 */
	public function testNoIntroIsUntouched(): void {
		$this->assertSame(['title' => 'Cases'], (new CollectionIntroKey())->normalise(['title' => 'Cases']));
	}

	/**
	 * The intro is trimmed and the other keys stay.
	 *
	 * @return void
	 */
	public function testIntroIsTrimmed(): void {
		$this->assertSame(
			['title' => 'Cases', 'intro' => 'Your open cases'],
			(new CollectionIntroKey())->normalise(['title' => 'Cases', 'intro' => "  Your open cases \n"])
		);
	}

	/**
	 * A blank intro is removed.
	 *
	 * @return void
	 */
	public function testBlankIntroIsRemoved(): void {
		$this->assertSame(['title' => 'Cases'], (new CollectionIntroKey())->normalise(['title' => 'Cases', 'intro' => "  \t"]));
	}

	/**
	 * An intro that is not text is removed.
	 *
	 * @return void
	 */
	public function testNonTextIntroIsRemoved(): void {
		$this->assertSame([], (new CollectionIntroKey())->normalise(['intro' => ['a']]));
		$this->assertSame([], (new CollectionIntroKey())->normalise(['intro' => 5]));
	}
}//end class
