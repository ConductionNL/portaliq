<?php

// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Cms;

use OCA\Portaliq\Service\Cms\PortalFigureLink;
use PHPUnit\Framework\TestCase;

/**
 * A figure links to a path inside the portal or an https address, nothing else.
 *
 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-overview-shows-one-tile-per-subject-each-from-its-own-source-req-ces-013
 */
class PortalFigureLinkTest extends TestCase {

	public function testAPortalPathAndAnHttpsAddressAreKept(): void {
		$link = new PortalFigureLink();

		$this->assertSame(['href' => '/mijn/stackiq/clientEnvironments'], $link->project(figure: ['href' => ' /mijn/stackiq/clientEnvironments ']));
		$this->assertSame(['href' => 'https://example.org/a?b=1'], $link->project(figure: ['href' => 'https://example.org/a?b=1']));
	}//end testAPortalPathAndAnHttpsAddressAreKept()

	public function testAnythingElseIsDropped(): void {
		$link = new PortalFigureLink();

		foreach (['javascript:alert(1)', '//evil.example/x', 'http://example.org', '/mijn/a b', '/x"onclick=', '', 12, null, ['/mijn']] as $bad) {
			$this->assertSame([], $link->project(figure: ['href' => $bad]), json_encode($bad));
		}

		$this->assertSame([], $link->project(figure: []));
	}//end testAnythingElseIsDropped()
}//end class
