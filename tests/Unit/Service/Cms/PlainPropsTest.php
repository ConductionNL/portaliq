<?php

/**
 * PlainProps: reads of a widget placement's untyped props.
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Service\Cms
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2027 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * SPDX-FileCopyrightText: 2027 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @link https://conduction.nl
 *
 * @spec openspec/changes/site-wide-search/specs/site-search/spec.md#requirement-the-site-search-works-without-javascript
 *
 * phpcs:disable CustomSniffs.Functions.NamedParameters
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Cms;

use OCA\Portaliq\Service\Cms\PlainProps;
use PHPUnit\Framework\TestCase;

/**
 * @covers \OCA\Portaliq\Service\Cms\PlainProps
 */
class PlainPropsTest extends TestCase {

	/**
	 * A non-empty string is trimmed; anything else gives the fallback.
	 *
	 * @return void
	 */
	public function testAStringIsTrimmedAndAnythingElseFallsBack(): void {
		$props = new PlainProps();

		$this->assertSame(expected: 'Zoek', actual: $props->string(value: '  Zoek ', fallback: 'x'));
		$this->assertSame(expected: 'x', actual: $props->string(value: '   ', fallback: 'x'));
		$this->assertSame(expected: 'x', actual: $props->string(value: null, fallback: 'x'));
		$this->assertSame(expected: 'x', actual: $props->string(value: ['a'], fallback: 'x'));
		$this->assertSame(expected: 'x', actual: $props->string(value: 5, fallback: 'x'));
	}//end testAStringIsTrimmedAndAnythingElseFallsBack()
}//end class
