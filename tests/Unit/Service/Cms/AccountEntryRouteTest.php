<?php

/**
 * Tests for the account menu's first-entry route.
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Service\Cms
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * @link https://conduction.nl
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Cms;

use OCA\Portaliq\Service\Cms\AccountEntryRoute;
use PHPUnit\Framework\TestCase;

/**
 * @spec openspec/changes/account-menu-opens-account/specs/site-chrome/spec.md#requirement-a-portal-may-name-the-route-of-the-account-menus-first-entry
 */
class AccountEntryRouteTest extends TestCase {

	/**
	 * A route passes only with the account menu on.
	 *
	 * @return void
	 */
	public function testARouteHoldsOnlyWithTheAccountMenu(): void {
		$on = (new AccountEntryRoute())->route(tools: ['accountMenu' => true, 'accountEntryRoute' => '/account']);
		$this->assertSame(expected: ['accountEntryRoute' => '/account'], actual: $on);
		$this->assertSame(expected: [], actual: (new AccountEntryRoute())->route(tools: ['accountEntryRoute' => '/account']));
	}//end testARouteHoldsOnlyWithTheAccountMenu()

	/**
	 * Anything that is not a plain route is left out, a protocol-relative address included.
	 *
	 * @return void
	 */
	public function testOnlyAPlainRoutePasses(): void {
		foreach (['account', '//evil.example', '', 5, null] as $bad) {
			$this->assertSame(expected: [], actual: (new AccountEntryRoute())->route(tools: ['accountMenu' => true, 'accountEntryRoute' => $bad]));
		}
	}//end testOnlyAPlainRoutePasses()
}//end class
