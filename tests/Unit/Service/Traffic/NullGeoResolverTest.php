<?php

/**
 * NullGeoResolver unit test: no address resolves to a place.
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @spec openspec/changes/archive/2026-11-04-portal-traffic-analytics/specs/portal-traffic-analytics/spec.md#requirement-an-ip-address-must-not-be-stored
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Traffic;

use OCA\Portaliq\Service\Traffic\NullGeoResolver;
use PHPUnit\Framework\TestCase;

/**
 * @covers \OCA\Portaliq\Service\Traffic\NullGeoResolver
 */
class NullGeoResolverTest extends TestCase {

	public function testEveryAddressResolvesToNothing(): void {
		$resolver = new NullGeoResolver();
		$this->assertNull($resolver->resolve('203.0.113.7', 'country'));
		$this->assertNull($resolver->resolve('', 'city'));
	}//end testEveryAddressResolvesToNothing()
}//end class
