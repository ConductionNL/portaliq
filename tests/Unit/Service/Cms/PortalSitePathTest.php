<?php

/**
 * Unit tests for a path in the site.
 *
 * @category Test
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
 *
 * @spec openspec/changes/figure-link/specs/site-mijn-omgeving/spec.md#requirement-a-key-figure-may-open-the-page-it-summarises
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Cms;

use OCA\Portaliq\Service\Cms\PortalSitePath;
use PHPUnit\Framework\TestCase;

/**
 * Tests the path in the site a declared link may hold.
 */
class PortalSitePathTest extends TestCase {

	/**
	 * A path in the site is kept, anything else gives ''.
	 *
	 * @return void
	 */
	public function testOnlyAPathInTheSiteIsKept(): void {
		$path = new PortalSitePath();

		$this->assertSame(expected: '/mijn/apps?f=open', actual: $path->project(value: '/mijn/apps?f=open'));
		foreach (['', null, 'javascript:alert(1)', '//elsewhere.example', '/a b', "/a\n", '/\\x', 5, str_repeat('/a', 101)] as $value) {
			$this->assertSame(expected: '', actual: $path->project(value: $value), message: json_encode($value));
		}
	}//end testOnlyAPathInTheSiteIsKept()
}//end class
