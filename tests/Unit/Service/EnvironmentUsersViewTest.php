<?php

/**
 * Environment Users View Test
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Service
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
 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-the-client-administrator-sees-the-users-and-groups-of-the-environment-req-cou-007
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service;

use OCA\Portaliq\Service\EnvironmentUsersView;
use PHPUnit\Framework\TestCase;

/**
 * The counts above the users list and the CSV export of the filtered list.
 */
class EnvironmentUsersViewTest extends TestCase {
	private const NOW = 1798416000;

	private const DAY = 86400;

	public function testFilterOnOneGroupCountsActiveNotSignedInAndInvited(): void {
		$users = [];
		for ($i = 0; $i < 40; $i++) {
			$users[] = ['id' => 'u' . $i, 'status' => 'active', 'lastLogin' => self::NOW - 2 * self::DAY];
		}
		for ($i = 0; $i < 5; $i++) {
			$users[] = ['id' => 'old' . $i, 'status' => 'active', 'lastLogin' => self::NOW - 120 * self::DAY];
		}
		$users[] = ['id' => 'never', 'status' => 'inactive'];
		$users[] = ['id' => 'inv1', 'status' => 'invited'];
		$users[] = ['id' => 'inv2', 'status' => 'invited'];

		$this->assertSame(
			['total' => 48, 'active' => 45, 'notSignedIn' => 6, 'invited' => 2],
			(new EnvironmentUsersView())->counts($users, self::NOW)
		);
	}

	public function testNinetyDaysIsTheBoundary(): void {
		$view = new EnvironmentUsersView();
		$this->assertFalse($view->notSignedInSince(['lastLogin' => self::NOW - 90 * self::DAY + 1], self::NOW));
		$this->assertTrue($view->notSignedInSince(['lastLogin' => self::NOW - 90 * self::DAY], self::NOW));
		$this->assertTrue($view->notSignedInSince([], self::NOW));
	}

	public function testExportHasTheVisibleColumnsOfTheFilteredUsers(): void {
		$users = [
			['id' => 'sanne', 'displayName' => 'Sanne de Vries', 'email' => 'sanne@noorderwaard.nl', 'groups' => ['Burgerzaken', 'Admin'], 'quota' => '5 GB'],
			['id' => 'piet', 'displayName' => 'Piet "PJ" Jansen', 'email' => 'piet@noorderwaard.nl', 'groups' => ['Burgerzaken']],
		];
		$csv = (new EnvironmentUsersView())->csv($users, ['displayName' => 'Name', 'email' => 'E-mail', 'groups' => 'Groups']);

		$this->assertSame(
			"\"Name\",\"E-mail\",\"Groups\"\r\n"
			. "\"Sanne de Vries\",\"sanne@noorderwaard.nl\",\"Burgerzaken, Admin\"\r\n"
			. "\"Piet \"\"PJ\"\" Jansen\",\"piet@noorderwaard.nl\",\"Burgerzaken\"\r\n",
			$csv
		);
	}

	public function testExportNeutralisesFormulaCells(): void {
		$csv = (new EnvironmentUsersView())->csv([['displayName' => '=HYPERLINK("x")']], ['displayName' => 'Name']);

		$this->assertStringContainsString("\"'=HYPERLINK(\"\"x\"\")\"", $csv);
	}
}
