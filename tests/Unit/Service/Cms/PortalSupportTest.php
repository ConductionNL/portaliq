<?php

// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Cms;

use OCA\Portaliq\Service\Cms\PortalShell;
use OCA\Portaliq\Service\Cms\PortalSupport;
use PHPUnit\Framework\TestCase;

/**
 * client-support-contract REQ-CSP-005: the site configuration names the
 * support hours and the outage line, and the content API serves them.
 *
 * @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md#requirement-the-client-knows-when-support-answers-and-how-to-report-an-outage-req-csp-005
 */
class PortalSupportTest extends TestCase {

	public function testTheHoursAndTheOutageLineAreServedTrimmed(): void {
		$support = (new PortalSupport())->project(support: [
			'hours'  => ' ma-vr 08:30-17:00 ',
			'outage' => ['text' => ' Bel 085 303 6840 ', 'href' => 'tel:+31853036840'],
		]);

		$this->assertSame(
			['hours' => 'ma-vr 08:30-17:00', 'outage' => ['text' => 'Bel 085 303 6840', 'href' => 'tel:+31853036840']],
			$support
		);
	}

	public function testWithoutConfigurationNothingIsServed(): void {
		$projection = new PortalSupport();

		$this->assertNull($projection->project(support: null));
		$this->assertNull($projection->project(support: 'broken'));
		$this->assertNull($projection->project(support: ['hours' => '  ', 'outage' => ['text' => '']]));
		$this->assertNull($projection->project(support: ['hours' => ['x'], 'outage' => 'x']));
	}

	public function testADestinationNobodyCanFollowIsDropped(): void {
		$support = (new PortalSupport())->project(support: ['outage' => ['text' => 'Bel ons', 'href' => 'javascript:alert(1)']]);

		$this->assertSame(['hours' => '', 'outage' => ['text' => 'Bel ons', 'href' => '']], $support);
	}

	public function testTheShellServesTheSupportKey(): void {
		$shell = (new PortalShell())->project(portal: ['support' => ['hours' => 'ma-vr 08:30-17:00']]);

		$this->assertSame(['hours' => 'ma-vr 08:30-17:00', 'outage' => null], $shell['support']);
		$this->assertNull((new PortalShell())->project(portal: [])['support']);
	}
}
