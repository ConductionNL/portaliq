<?php

/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Tenancy;

use OCA\Portaliq\Service\ExampleSite\ExampleSiteStore;
use OCA\Portaliq\Service\ScopedCollectionReaderInterface;
use OCA\Portaliq\Service\Tenancy\AdministrablePortals;
use OCA\Portaliq\Service\Tenancy\PortalAdminGroups;
use OCA\Portaliq\Service\Tenancy\PortalAdminScope;
use OCP\IGroupManager;
use OCP\IUser;
use OCP\IUserSession;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * The Portals admin list keeps only the portals the user may administer.
 *
 * @spec openspec/changes/archive/2026-11-29-operate-portals-per-organisation/tasks.md#t12
 */
#[CoversClass(AdministrablePortals::class)]
#[UsesClass(PortalAdminScope::class)]
#[UsesClass(PortalAdminGroups::class)]
class AdministrablePortalsTest extends TestCase {

	/**
	 * Three portals of two organisations.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function portals(): array {
		return [
			['slug' => 'noord', 'title' => 'Noord', 'organisation' => 'noord-gem', 'status' => 'published', 'adminGroups' => ['noord-beheer']],
			['slug' => 'noord-test', 'title' => 'Noord test', 'organisation' => 'noord-gem', 'status' => 'draft', 'adminGroups' => ['noord-beheer']],
			['slug' => 'zuid', 'title' => 'Zuid', 'organisation' => 'zuid-gem', 'status' => 'published', 'adminGroups' => ['zuid-beheer']],
		];
	}//end portals()

	/**
	 * The admin scope for a user with these groups.
	 *
	 * @param array<int, string> $groups The user's groups.
	 * @param bool               $admin  Whether the user is an instance administrator.
	 *
	 * @return PortalAdminScope
	 */
	private function scope(array $groups, bool $admin): PortalAdminScope {
		$user = $this->createMock(originalClassName: IUser::class);
		$user->method('getUID')->willReturn('anne');
		$session = $this->createMock(originalClassName: IUserSession::class);
		$session->method('getUser')->willReturn($user);
		$groupManager = $this->createMock(originalClassName: IGroupManager::class);
		$groupManager->method('isAdmin')->willReturn($admin);
		$groupManager->method('isInGroup')->willReturnCallback(
			static fn (string $uid, string $gid): bool => in_array($gid, $groups, true)
		);

		return new PortalAdminScope(
			userSession: $session,
			groupManager: $groupManager,
			reader: $this->createMock(originalClassName: ScopedCollectionReaderInterface::class)
		);
	}//end scope()

	/**
	 * The service for a user with these groups, over the three portals.
	 *
	 * @param array<int, string> $groups  The user's groups.
	 * @param bool               $admin   Whether the user is an instance administrator.
	 * @param array<string, mixed> $filters The store filters the read must carry.
	 *
	 * @return AdministrablePortals
	 */
	private function service(array $groups, bool $admin = false, array $filters = []): AdministrablePortals {
		$store = $this->createMock(originalClassName: ExampleSiteStore::class);
		$store->expects($this->once())->method('find')->with('portal', $filters)->willReturn($this->portals());

		return new AdministrablePortals(store: $store, scope: $this->scope(groups: $groups, admin: $admin));
	}//end service()

	/**
	 * A member of one organisation's admin group lists only that organisation's portals.
	 *
	 * @return void
	 */
	public function testAGroupMemberListsOnlyTheirOrganisationsPortals(): void {
		$rows = $this->service(groups: ['noord-beheer'])->forCurrentUser();
		$this->assertSame(expected: ['noord', 'noord-test'], actual: array_column($rows, 'slug'));
	}//end testAGroupMemberListsOnlyTheirOrganisationsPortals()

	/**
	 * An instance administrator lists every portal.
	 *
	 * @return void
	 */
	public function testAnInstanceAdministratorListsEveryPortal(): void {
		$rows = $this->service(groups: [], admin: true)->forCurrentUser();
		$this->assertSame(expected: ['noord', 'noord-test', 'zuid'], actual: array_column($rows, 'slug'));
	}//end testAnInstanceAdministratorListsEveryPortal()

	/**
	 * A user who administers no portal lists none.
	 *
	 * @return void
	 */
	public function testAUserWhoAdministersNoPortalListsNone(): void {
		$this->assertSame(expected: [], actual: $this->service(groups: ['other'])->forCurrentUser());
	}//end testAUserWhoAdministersNoPortalListsNone()

	/**
	 * A status narrows both the read and the rows kept.
	 *
	 * @return void
	 */
	public function testStatusNarrowsTheReadAndTheRows(): void {
		$rows = $this->service(groups: ['noord-beheer'], filters: ['status' => 'draft'])->forCurrentUser(status: 'draft');
		$this->assertSame(expected: ['noord-test'], actual: array_column($rows, 'slug'));
	}//end testStatusNarrowsTheReadAndTheRows()

	/**
	 * A search term matches title, slug or organisation, ignoring case.
	 *
	 * @return void
	 */
	public function testSearchMatchesTitleSlugOrOrganisation(): void {
		$rows = $this->service(groups: [], admin: true)->forCurrentUser(search: 'ZUID');
		$this->assertSame(expected: ['zuid'], actual: array_column($rows, 'slug'));
	}//end testSearchMatchesTitleSlugOrOrganisation()

	/**
	 * An empty term matches every row; a non-text field never matches.
	 *
	 * @return void
	 */
	public function testMatchesTreatsAnEmptyTermAsEveryRow(): void {
		$this->assertTrue(condition: AdministrablePortals::matches(portal: ['title' => 'Noord'], search: '  '));
		$this->assertFalse(condition: AdministrablePortals::matches(portal: ['title' => 7], search: 'noord'));
	}//end testMatchesTreatsAnEmptyTermAsEveryRow()
}//end class
