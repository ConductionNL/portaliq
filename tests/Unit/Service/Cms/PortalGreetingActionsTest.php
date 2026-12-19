<?php

// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Cms;

use OCA\Portaliq\Service\Cms\PortalGreetingActions;
use PHPUnit\Framework\TestCase;

/**
 * The buttons beside the greeting keep a label, an in-site route, their labels
 * and a primary mark.
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-place-buttons-beside-the-greeting-req-ga-001
 */
class PortalGreetingActionsTest extends TestCase
{

	/**
	 * Only `primary: true` marks the main action and only an icon name is kept; anything else is left out.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-place-buttons-beside-the-greeting-req-ga-001
	 *
	 * @return void
	 */
	public function testPrimaryIsKeptOnlyWhenTrue(): void {
		$actions = (new PortalGreetingActions())->project(
			actions: [
				['label' => 'Vraag een app aan', 'route' => '/aanvragen', 'primary' => 'yes', 'icon' => 'not an icon'],
				['label' => 'Nieuw ticket', 'route' => '/tickets', 'labels' => ['en' => 'New ticket'], 'primary' => true, 'icon' => 'Plus'],
			]
		);

		$this->assertSame(
			[
				['label' => 'Vraag een app aan', 'route' => '/aanvragen'],
				['label' => 'Nieuw ticket', 'route' => '/tickets', 'labels' => ['en' => 'New ticket'], 'primary' => true, 'icon' => 'Plus'],
			],
			$actions
		);
	}//end testPrimaryIsKeptOnlyWhenTrue()

	/**
	 * At most two buttons, each with a label and an in-site route.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-place-buttons-beside-the-greeting-req-ga-001
	 *
	 * @return void
	 */
	public function testKeepsTwoWellFormedButtons(): void {
		$actions = (new PortalGreetingActions())->project(
			actions: [
				['label' => 'Weg', 'route' => 'https://example.com'],
				['label' => 'Een', 'route' => '/een'],
				['label' => 'Twee', 'route' => '/twee'],
				['label' => 'Drie', 'route' => '/drie'],
			]
		);

		$this->assertSame([['label' => 'Een', 'route' => '/een'], ['label' => 'Twee', 'route' => '/twee']], $actions);
		$this->assertSame([], (new PortalGreetingActions())->project(actions: 'x'));
	}//end testKeepsTwoWellFormedButtons()
}//end class
