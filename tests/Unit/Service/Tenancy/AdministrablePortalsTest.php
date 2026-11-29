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
use OCA\Portaliq\Service\Tenancy\PortalAdminScope;
use OCP\IGroupManager;
use OCP\IUser;
use OCP\IUserSession;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * The Portals admin list keeps only the portals the user may administer.
 *
 * @spec openspec/changes/operate-portals-per-organisation/tasks.md#t12
 */
#[CoversClass(AdministrablePortals::class)]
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
	}

	/**
	 * The service for a user with these groups.
	 *
	 * @param array<int, string> $groups  The user's groups.
	 * @param bool               $admin   Whether the user is an instance administrator.
	 * @param array<string, mixed>|null $filters Expected store filters, or null to skip the check.
	 *
	 * @return AdministrablePortals
	 */
	private function service(array $groups, bool $admin = false, ?array $filters = null): AdministrablePortals {
		$user = $this->createMock(IUser::class);
		$user->method('getUID')->willReturn('anne');
		$session = $this->createMock(IUserSession::class);
		$session->method('getUser')->willReturn($user);
		$gm = $this->createMock(IGroupManager::class);
		$gm->method('isAdmin')->willReturn($admin);
		$gm->method('isInGroup')->willReturnCallback(static fn (string $uid, string $gid): bool => in_array($gid, $groups, true));
		$scope = new PortalAdminScope($session, $gm, $this->createMock(ScopedCollectionReaderInterface::class));

		$store = $this->createMock(ExampleSiteStore::class);
		$expectation = $store->expects($this->once())->method('find');
		if ($filters !== null) {
			$expectation->with('portal', $filters);
		}
		$expectation->willReturn($this->portals());

		return new AdministrablePortals($store, $scope);
	}

	public function testAGroupMemberListsOnlyTheirOrganisationsPortals(): void {
		$rows = $this->service(groups: ['noord-beheer'])->forCurrentUser();
		$this->assertSame(['noord', 'noord-test'], array_column($rows, 'slug'));
	}

	public function testAnInstanceAdministratorListsEveryPortal(): void {
		$rows = $this->service(groups: [], admin: true)->forCurrentUser();
		$this->assertSame(['noord', 'noord-test', 'zuid'], array_column($rows, 'slug'));
	}

	public function testAUserWhoAdministersNoPortalListsNone(): void {
		$this->assertSame([], $this->service(groups: ['other'])->forCurrentUser());
	}

	public function testStatusNarrowsTheReadAndTheRows(): void {
		$rows = $this->service(groups: ['noord-beheer'], filters: ['status' => 'draft'])->forCurrentUser(status: 'draft');
		$this->assertSame(['noord-test'], array_column($rows, 'slug'));
	}

	public function testSearchMatchesTitleSlugOrOrganisation(): void {
		$rows = $this->service(groups: [], admin: true)->forCurrentUser(search: 'ZUID');
		$this->assertSame(['zuid'], array_column($rows, 'slug'));
	}

	public function testMatchesTreatsAnEmptyTermAsEveryRow(): void {
		$this->assertTrue(AdministrablePortals::matches(portal: ['title' => 'Noord'], search: '  '));
		$this->assertFalse(AdministrablePortals::matches(portal: ['title' => 7], search: 'noord'));
	}
}
