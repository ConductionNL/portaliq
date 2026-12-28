<?php

/**
 * PortalOverviewShell: the overview parts a portal projects for the shell.
 *
 * @category Tests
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
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Cms;

use OCA\Portaliq\Service\Cms\PortalOverviewShell;
use PHPUnit\Framework\TestCase;

/**
 * The badges of a record head.
 */
class PortalOverviewShellTest extends TestCase {
	/**
	 * A portal that declares nothing still projects every part, empty.
	 *
	 * @return void
	 */
	public function testProjectsEveryPartForAnEmptyPortal(): void {
		$out = (new PortalOverviewShell())->project(portal: []);

		$expected = [
			'detailsCards',
			'greetingActions',
			'greetingOrganisation',
			'greetingCounts',
			'organisationCard',
			'factsCheck',
			'overviewAside',
			'blockNotes',
			'blockLayout',
			'overview',
			'recordHeads',
			'pageHeads',
		];
		$this->assertSame(expected: $expected, actual: array_keys($out));
		$this->assertNull(actual: $out['greetingOrganisation']);
	}//end testProjectsEveryPartForAnEmptyPortal()

	/**
	 * The greeting organisation is projected as one greeting action, and the lists as lists.
	 *
	 * @return void
	 */
	public function testProjectsTheGreetingOrganisationAsOneAction(): void {
		$action = ['label' => 'Mijn organisatie', 'route' => '/mijn/details'];
		$out    = (new PortalOverviewShell())->project(portal: ['greetingOrganisation' => $action, 'greetingActions' => [$action]]);

		$this->assertSame(expected: $out['greetingActions'][0], actual: $out['greetingOrganisation']);
		$this->assertIsArray(actual: $out['pageHeads']);
		$this->assertIsArray(actual: $out['recordHeads']);
	}//end testProjectsTheGreetingOrganisationAsOneAction()
}//end class
