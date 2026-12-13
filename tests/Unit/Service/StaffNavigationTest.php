<?php

/**
 * Tests for portaliq's staff-only app menu entry.
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Service
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * @version GIT: <git-id>
 *
 * @link https://conduction.nl
 *
 * @spec openspec/changes/staff-only-app-menu-entry/specs/admin-ui/spec.md#requirement-the-app-menu-must-offer-portaliq-only-to-users-who-may-open-it
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service;

use Closure;
use OCA\Portaliq\Kernel\Contracts\AdminMenuAccessInterface;
use OCA\Portaliq\Service\StaffNavigation;
use OCP\INavigationManager;
use OCP\IURLGenerator;
use OCP\IUser;
use OCP\IUserSession;
use PHPUnit\Framework\TestCase;

/**
 * Only a user the dashboard lets in gets portaliq's app menu entry.
 */
class StaffNavigationTest extends TestCase {

	/**
	 * The entries added to the navigation, resolved as Nextcloud resolves a closure.
	 *
	 * @var array<int, array<string, mixed>>
	 */
	private array $added = [];

	/**
	 * A staff member sees the entry, pointing at the dashboard.
	 *
	 * @return void
	 */
	public function testAStaffMemberSeesTheEntry(): void {
		$this->assertTrue($this->navigation(signedIn: true, staff: true));
		$this->assertCount(1, $this->added);
		$this->assertSame('portaliq', $this->added[0]['id']);
		$this->assertSame('link', $this->added[0]['type']);
		$this->assertSame('/route/portaliq.dashboard.page', $this->added[0]['href']);
	}//end testAStaffMemberSeesTheEntry()

	/**
	 * A signed-in user who is not staff (the dashboard refuses them) gets no entry.
	 *
	 * @return void
	 */
	public function testAUserWhoIsNotStaffSeesNoEntry(): void {
		$this->assertFalse($this->navigation(signedIn: true, staff: false));
		$this->assertSame([], $this->added);
	}//end testAUserWhoIsNotStaffSeesNoEntry()

	/**
	 * Nobody signed in: no entry, and nobody is asked whether they are staff.
	 *
	 * @return void
	 */
	public function testNobodySignedInAddsNothing(): void {
		$this->assertFalse($this->navigation(signedIn: false, staff: true, expectStaffCheck: false));
		$this->assertSame([], $this->added);
	}//end testNobodySignedInAddsNothing()

	/**
	 * Register the entry for one user.
	 *
	 * @param bool $signedIn         Whether a user is signed in.
	 * @param bool $staff            Whether that user is staff.
	 * @param bool $expectStaffCheck Whether the staff check may run.
	 *
	 * @return bool What register() answered.
	 */
	private function navigation(bool $signedIn, bool $staff, bool $expectStaffCheck=true): bool {
		$session = $this->createMock(IUserSession::class);
		$session->method('getUser')->willReturn($signedIn === true ? $this->createMock(IUser::class) : null);

		$access = $this->createMock(AdminMenuAccessInterface::class);
		$access->expects($expectStaffCheck === true ? $this->once() : $this->never())->method('isStaff')->willReturn($staff);

		$urls = $this->createMock(IURLGenerator::class);
		$urls->method('linkToRoute')->willReturnCallback(static fn (string $route): string => '/route/' . $route);
		$urls->method('imagePath')->willReturn('/img/app.svg');

		$navigation = $this->createMock(INavigationManager::class);
		$navigation->method('add')->willReturnCallback(
			function (array|Closure $entry): void {
				$this->added[] = ($entry instanceof Closure) ? $entry() : $entry;
			}
		);

		return (new StaffNavigation(userSession: $session, access: $access, urls: $urls))->register(navigation: $navigation);
	}//end navigation()
}//end class
