<?php

/**
 * PageEditorServiceTest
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
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service;

use OCA\Portaliq\Service\ActionAuthService;
use OCA\Portaliq\Service\PageEditorService;
use OCP\IAppConfig;
use OCP\IGroupManager;
use OCP\IUser;
use OCP\IUserSession;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;

/**
 * Who may edit portal pages, and whether the answer reaches the schema.
 *
 * The predicate and the schema write are tested as two separate things on
 * purpose: a UI that hides its button while the schema stays open to every
 * authenticated user is the exact failure this class exists to prevent, and it
 * looks completely correct from the interface.
 */
class PageEditorServiceTest extends TestCase {

	/**
	 * The stored config value, as the double keeps it.
	 *
	 * @var string
	 */
	private string $stored = '';

	/**
	 * Config values by key; a key listed here wins over `$stored`.
	 *
	 * @var array<string, string>
	 */
	private array $storedByKey = [];

	/**
	 * A read rule the schema doubles start with instead of the shipped one.
	 *
	 * @var array|null
	 */
	public ?array $seedRead = null;

	/**
	 * Write rules each schema double starts with, by action.
	 *
	 * @var array<string, array>
	 */
	public array $seedWrites = [];

	/**
	 * The authorization block the schema double was last given.
	 *
	 * @var array|null
	 */
	private ?array $written = null;

	/**
	 * The write rules each schema was updated with, by slug.
	 *
	 * @var array<string, array>
	 */
	private array $writtenBySlug = [];


	/**
	 * A service wired to doubles.
	 *
	 * @param bool        $isAdmin     Whether the session user is an admin.
	 * @param array       $memberships Group ids the session user belongs to.
	 * @param string|null $uid         The session uid, or null for no session.
	 * @param bool        $withMapper  Whether OpenRegister's schema mapper resolves.
	 *
	 * @return PageEditorService The service.
	 */
	private function service(
		bool $isAdmin = false,
		array $memberships = [],
		?string $uid = 'editor',
		bool $withMapper = true,
		?object $mapper = null,
		?LoggerInterface $logger = null,
	): PageEditorService {
		$appConfig = $this->createMock(IAppConfig::class);
		$appConfig->method('getValueString')->willReturnCallback(
			fn (string $app, string $key, string $default = '') => ($this->storedByKey[$key] ?? ($this->stored !== '' ? $this->stored : $default))
		);
		$appConfig->method('setValueString')->willReturnCallback(
			function (string $app, string $key, string $value): bool {
				$this->stored = $value;
				return true;
			}
		);

		$user = null;
		if ($uid !== null) {
			$user = $this->createMock(IUser::class);
			$user->method('getUID')->willReturn($uid);
		}

		$session = $this->createMock(IUserSession::class);
		$session->method('getUser')->willReturn($user);

		$groupManager = $this->createMock(IGroupManager::class);
		$groupManager->method('isAdmin')->willReturn($isAdmin);
		$groupManager->method('isInGroup')->willReturnCallback(
			static fn (string $userId, string $gid) => in_array($gid, $memberships, true)
		);

		$container = $this->createMock(ContainerInterface::class);
		if ($withMapper === true) {
			$container->method('get')->willReturn($mapper ?? $this->schemaMapper());
		} else {
			$container->method('get')->willThrowException(new \RuntimeException('no OpenRegister'));
		}

		return new PageEditorService(
			$appConfig,
			$groupManager,
			$session,
			$container,
			$logger ?? $this->createMock(LoggerInterface::class)
		);
	}//end service()


	/**
	 * A schema mapper double that records the authorization it is handed.
	 *
	 * @return object The mapper.
	 */
	private function schemaMapper(): object {
		$test = $this;

		return new class($test) {

			/**
			 * The test case, for recording.
			 *
			 * @var object
			 */
			private object $test;


			/**
			 * Constructor.
			 *
			 * @param object $test The test case.
			 */
			public function __construct(object $test) {
				$this->test = $test;
			}


			/**
			 * Resolve the app-owned schema.
			 *
			 * @param string $slug        The schema slug.
			 * @param string $application The owning app.
			 *
			 * @return object|null The schema double.
			 */
			public function findByApplicationAndSlug(string $slug, string $application): ?object {
				if (in_array($slug, ['page', 'media', 'menu', 'portalNotice', 'sharedBlock', 'portalPageGrid'], true) === false || $application !== 'portaliq') {
					return null;
				}

				$double = new class($slug) {

					/**
					 * Constructor.
					 *
					 * @param string $slug The schema slug.
					 */
					public function __construct(public string $slug) {
					}


					/**
					 * The block, seeded with the shipped read rules.
					 *
					 * @var array
					 */
					public array $authorization = [
						'read' => [
							['group' => 'public', 'match' => ['status' => 'published']],
							'portaliq-medewerkers',
						],
					];


					/**
					 * Read the block.
					 *
					 * @return array The block.
					 */
					public function getAuthorization(): array {
						return $this->authorization;
					}


					/**
					 * Write the block.
					 *
					 * @param array|null $authorization The block.
					 *
					 * @return void
					 */
					public function setAuthorization(?array $authorization): void {
						$this->authorization = ($authorization ?? []);
					}
				};

				if ($this->test->seedRead !== null) {
					$double->authorization['read'] = $this->test->seedRead;
				}

				foreach ($this->test->seedWrites as $action => $rules) {
					$double->authorization[$action] = $rules;
				}

				return $double;
			}


			/**
			 * Record what was stored.
			 *
			 * @param object $entity The schema double.
			 *
			 * @return object The entity.
			 */
			public function update(object $entity): object {
				$this->test->record($entity->getAuthorization(), $entity->slug);
				return $entity;
			}
		};
	}//end schemaMapper()


	/**
	 * Record the authorization block a schema was updated with.
	 *
	 * @param array $authorization The block.
	 *
	 * @return void
	 */
	public function record(array $authorization, string $slug='page'): void {
		$this->writtenBySlug[$slug] = $authorization;
		if ($slug === 'page') {
			$this->written = $authorization;
		}
	}//end record()


	/**
	 * Reset the doubles' state.
	 *
	 * @return void
	 */
	protected function setUp(): void {
		parent::setUp();
		$this->stored = '';
		$this->storedByKey = [];
		$this->seedRead = null;
		$this->seedWrites = [];
		$this->written = null;
		$this->writtenBySlug = [];
	}//end setUp()


	/**
	 * A visitor with no session may never edit.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-page-designer/spec.md#requirement-the-site-must-offer-an-editing-entry-point-only-to-a-visitor-who-may-edit
	 */
	public function testAnAnonymousVisitorMayNotEdit(): void {
		$this->assertFalse($this->service(uid: null)->mayEdit());
	}//end testAnAnonymousVisitorMayNotEdit()


	/**
	 * An administrator may edit without being in any configured group.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-page-designer/spec.md#requirement-who-may-edit-pages-must-be-configurable-and-enforced-at-the-write
	 */
	public function testAnAdministratorMayEdit(): void {
		$this->assertTrue($this->service(isAdmin: true)->mayEdit());
	}//end testAnAdministratorMayEdit()


	/**
	 * A member of a configured group may edit.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-page-designer/spec.md#requirement-who-may-edit-pages-must-be-configurable-and-enforced-at-the-write
	 */
	public function testAConfiguredEditorMayEdit(): void {
		$this->stored = json_encode(['redacteuren']);

		$this->assertTrue($this->service(memberships: ['redacteuren'])->mayEdit());
	}//end testAConfiguredEditorMayEdit()


	/**
	 * An authenticated user in no configured group may not edit.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-page-designer/spec.md#requirement-who-may-edit-pages-must-be-configurable-and-enforced-at-the-write
	 */
	public function testAnAuthenticatedNonEditorMayNotEdit(): void {
		$this->stored = json_encode(['redacteuren']);

		$this->assertFalse($this->service(memberships: ['gebruikers'])->mayEdit());
	}//end testAnAuthenticatedNonEditorMayNotEdit()


	/**
	 * No configured groups means administrators only — not everybody.
	 *
	 * The tempting reading of an empty list is "unrestricted". That reading is
	 * how a public portal's pages become writable by every account on the
	 * instance, so it is asserted in the direction that would be silent.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-page-designer/spec.md#requirement-who-may-edit-pages-must-be-configurable-and-enforced-at-the-write
	 */
	public function testAnEmptySettingDoesNotMeanEveryone(): void {
		$this->assertFalse($this->service(memberships: ['gebruikers'])->mayEdit());
	}//end testAnEmptySettingDoesNotMeanEveryone()


	/**
	 * Saving the groups writes them into the schema's write rules.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-page-designer/spec.md#requirement-who-may-edit-pages-must-be-configurable-and-enforced-at-the-write
	 */
	public function testSavingWritesTheSchemaWriteRules(): void {
		$service = $this->service(isAdmin: true);

		$stored = $service->setEditorGroups([['id' => 'redacteuren', 'label' => 'Redacteuren'], 'webmasters', 'redacteuren', '']);

		$this->assertSame(['redacteuren', 'webmasters'], $stored, 'Objects, duplicates and blanks must normalise to unique ids.');
		$this->assertSame(['redacteuren', 'webmasters'], $this->written['create']);
		$this->assertSame(['redacteuren', 'webmasters'], $this->written['update']);
		$this->assertSame(['redacteuren', 'webmasters'], $this->written['delete']);
	}//end testSavingWritesTheSchemaWriteRules()


	/**
	 * A portal's own administrators keep their grant on that portal's rows when
	 * the instance-wide editor groups are saved, cleared included
	 * (operate-portals-per-organisation REQ-OPO-005).
	 *
	 * @return void
	 *
	 * @spec openspec/changes/archive/2026-11-29-operate-portals-per-organisation/tasks.md#t11
	 */
	public function testSavingTheEditorGroupsKeepsThePortalAdministratorsGrants(): void {
		$grant = ['group' => 'zeist-beheer', 'match' => ['portal' => 'zeist']];
		$this->seedWrites = ['create' => ['oud', $grant], 'update' => [$grant], 'delete' => ['oud']];

		$service = $this->service(isAdmin: true);
		$service->setEditorGroups(['redacteuren']);

		$this->assertSame(['redacteuren', $grant], $this->written['create']);
		$this->assertSame(['redacteuren', $grant], $this->written['update']);
		$this->assertSame(['redacteuren'], $this->written['delete']);

		$service->setEditorGroups([]);
		$this->assertSame([$grant], $this->written['create']);
		$this->assertSame([], $this->written['delete']);
	}//end testSavingTheEditorGroupsKeepsThePortalAdministratorsGrants()


	/**
	 * The editor groups also write the media library (site-page-seo-history-
	 * and-media T06): whoever may edit pages may upload the images they use.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/site-page-seo-history-and-media/spec.md
	 */
	public function testTheEditorGroupsAlsoWriteTheMediaLibrary(): void {
		$this->service(isAdmin: true)->setEditorGroups(['redacteuren']);

		$this->assertSame(['redacteuren'], $this->writtenBySlug['media']['create'] ?? null);
		$this->assertSame(['redacteuren'], $this->writtenBySlug['media']['update'] ?? null);
		$this->assertSame(['redacteuren'], $this->writtenBySlug['media']['delete'] ?? null);
	}//end testTheEditorGroupsAlsoWriteTheMediaLibrary()


	/**
	 * The editor groups also govern the portal's menus, so an editor may
	 * edit the menu from the portal and nobody else may. The menu's read
	 * rules keep what they had and gain the editor groups.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-in-place-editing/spec.md#requirement-writes-to-the-menu-must-be-governed-by-the-editor-groups-req-pie-012
	 */
	public function testTheEditorGroupsAlsoWriteTheMenu(): void {
		$this->service(isAdmin: true)->setEditorGroups(['redactie']);

		$this->assertSame(['redactie'], $this->writtenBySlug['menu']['create'] ?? null);
		$this->assertSame(['redactie'], $this->writtenBySlug['menu']['update'] ?? null);
		$this->assertSame(['redactie'], $this->writtenBySlug['menu']['delete'] ?? null);
		$this->assertSame(
			[
				['group' => 'public', 'match' => ['status' => 'published']],
				'portaliq-medewerkers',
				'redactie',
			],
			$this->writtenBySlug['menu']['read'] ?? null
		);
	}//end testTheEditorGroupsAlsoWriteTheMenu()

	/**
	 * The editor groups also write portal notices (operate-maintenance-notice
	 * T01, REQ-OMN-003): whoever may edit pages may announce maintenance.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-notices/spec.md#requirement-page-editors-manage-notices-req-omn-003
	 */
	public function testEditorGroupsReachNotices(): void {
		$this->service(isAdmin: true)->setEditorGroups(['redacteuren']);

		$this->assertSame(['redacteuren'], $this->writtenBySlug['portalNotice']['create'] ?? null);
		$this->assertSame(['redacteuren'], $this->writtenBySlug['portalNotice']['update'] ?? null);
		$this->assertSame(['redacteuren'], $this->writtenBySlug['portalNotice']['delete'] ?? null);
	}//end testEditorGroupsReachNotices()


	/**
	 * The groups that may edit pages may edit shared blocks, and nobody else.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/site-shared-page-blocks/tasks.md#t07
	 */
	public function testEditorGroupsGovernSharedBlocks(): void {
		$this->service(isAdmin: true)->setEditorGroups(['communicatie']);

		foreach (['create', 'update', 'delete'] as $action) {
			$this->assertSame(['communicatie'], $this->writtenBySlug['sharedBlock'][$action] ?? null);
		}
	}//end testEditorGroupsGovernSharedBlocks()


	/**
	 * The editor groups reach the Mijn page grid schema's writes, and they
	 * read it beside the staff group (mijn-pages-on-grid REQ-MPG-007).
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-mijn-page-grid/spec.md#requirement-writes-to-a-mijn-pages-grid-must-be-governed-by-the-editor-groups-req-mpg-007
	 */
	public function testTheEditorGroupsReachTheMijnPageGrid(): void {
		$this->seedRead = ['portaliq-medewerkers'];
		$this->service(isAdmin: true)->setEditorGroups(['redactie', 'communicatie']);

		foreach (['create', 'update', 'delete'] as $action) {
			$this->assertSame(['redactie', 'communicatie'], $this->writtenBySlug['portalPageGrid'][$action] ?? null, $action);
		}

		$this->assertSame(['portaliq-medewerkers', 'redactie', 'communicatie'], $this->writtenBySlug['portalPageGrid']['read']);
	}//end testTheEditorGroupsReachTheMijnPageGrid()


	/**
	 * A group the setting no longer names leaves the Mijn page grid's read
	 * rule; the staff group stays and is not added twice (REQ-MPG-007).
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-mijn-page-grid/spec.md#requirement-writes-to-a-mijn-pages-grid-must-be-governed-by-the-editor-groups-req-mpg-007
	 */
	public function testAFormerEditorGroupLeavesTheMijnPageGridRead(): void {
		$this->seedRead = ['portaliq-medewerkers', 'oud'];
		$this->service(isAdmin: true)->applyToSchema(['redactie', 'portaliq-medewerkers'], ['oud']);

		$this->assertSame(['portaliq-medewerkers', 'redactie'], $this->writtenBySlug['portalPageGrid']['read']);
		foreach (['create', 'update', 'delete'] as $action) {
			$this->assertSame(['redactie', 'portaliq-medewerkers'], $this->writtenBySlug['portalPageGrid'][$action], $action);
		}
	}//end testAFormerEditorGroupLeavesTheMijnPageGridRead()


	/**
	 * A portal's administrators get no grant on a Mijn page grid of their own:
	 * only the editor groups write it (REQ-MPG-007).
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-mijn-page-grid/spec.md#requirement-writes-to-a-mijn-pages-grid-must-be-governed-by-the-editor-groups-req-mpg-007
	 */
	public function testAPortalAdministratorGrantDoesNotWriteTheMijnPageGrid(): void {
		$grant = ['group' => 'zeist-beheer', 'match' => ['portal' => 'zeist']];
		$this->seedWrites = ['create' => [$grant], 'update' => [$grant], 'delete' => [$grant]];

		$this->service(isAdmin: true)->setEditorGroups(['redactie']);

		$this->assertSame(['redactie'], $this->writtenBySlug['portalPageGrid']['update']);
		$this->assertSame(['redactie', $grant], $this->written['update'], 'the page schema keeps the grant');
	}//end testAPortalAdministratorGrantDoesNotWriteTheMijnPageGrid()


	/**
	 * Clearing the editor groups leaves the Mijn page grid to administrators
	 * only: empty write rules (REQ-MPG-007).
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-mijn-page-grid/spec.md#requirement-writes-to-a-mijn-pages-grid-must-be-governed-by-the-editor-groups-req-mpg-007
	 */
	public function testClearingTheSettingClosesTheMijnPageGrid(): void {
		$service = $this->service(isAdmin: true);
		$service->setEditorGroups(['redactie']);
		$service->setEditorGroups([]);

		foreach (['create', 'update', 'delete'] as $action) {
			$this->assertSame([], $this->writtenBySlug['portalPageGrid'][$action], $action);
		}

		$this->assertNotContains('redactie', $this->writtenBySlug['portalPageGrid']['read']);
	}//end testClearingTheSettingClosesTheMijnPageGrid()


	/**
	 * The public read rule survives a write of the editor groups.
	 *
	 * Rewriting `read` here would take every published page off the air for
	 * anonymous visitors — a portal outage caused by configuring who may edit
	 * it.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-page-designer/spec.md#requirement-who-may-edit-pages-must-be-configurable-and-enforced-at-the-write
	 */
	public function testThePublicReadRuleSurvives(): void {
		$this->service(isAdmin: true)->setEditorGroups(['redacteuren']);

		$this->assertSame(
			[
				['group' => 'public', 'match' => ['status' => 'published']],
				'portaliq-medewerkers',
				'redacteuren',
			],
			$this->written['read']
		);
	}//end testThePublicReadRuleSurvives()


	/**
	 * A group the setting no longer names leaves the read rule; the others stay.
	 *
	 * The register reads only the staff group since close-portaliq-register-to-staff,
	 * so the editor groups are added to `read` as well as to the writes. A
	 * group taken out of the setting must lose that read, while the public
	 * rule and the staff group stay.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/close-portaliq-register-to-staff/specs/admin-ui/spec.md#requirement-only-staff-may-open-portaliqs-nextcloud-app-and-read-its-register
	 */
	public function testARemovedEditorGroupLosesTheRead(): void {
		$this->stored   = json_encode(['oude-redactie']);
		$this->seedRead = [
			['group' => 'public', 'match' => ['status' => 'published']],
			'portaliq-medewerkers',
			'oude-redactie',
		];

		$this->service(isAdmin: true)->setEditorGroups(['nieuwe-redactie']);

		$this->assertSame(
			[
				['group' => 'public', 'match' => ['status' => 'published']],
				'portaliq-medewerkers',
				'nieuwe-redactie',
			],
			$this->written['read']
		);
		$this->assertNotContains('oude-redactie', $this->writtenBySlug['menu']['read']);
		$this->assertNotContains('authenticated', $this->writtenBySlug['media']['read']);
	}//end testARemovedEditorGroupLosesTheRead()


	/**
	 * An editor outside the staff group reads the drafts they edit: saving
	 * the setting puts the group in the read rule of page, media, menu,
	 * portalNotice and sharedBlock, and takes a group removed from the
	 * setting out of all five.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/admin-ui/spec.md#requirement-only-staff-may-open-portaliqs-nextcloud-app-and-read-its-register
	 */
	public function testAnEditorGroupReadsTheFiveDraftSchemasAndAFormerOneDoesNot(): void {
		$this->stored   = json_encode(['oude-redactie']);
		$this->seedRead = ['portaliq-medewerkers', 'oude-redactie'];

		$this->service(isAdmin: true)->setEditorGroups(['nieuwe-redactie']);

		foreach (['page', 'media', 'menu', 'portalNotice', 'sharedBlock'] as $slug) {
			$read = ($this->writtenBySlug[$slug]['read'] ?? []);
			$this->assertContains(needle: 'nieuwe-redactie', haystack: $read, message: $slug);
			$this->assertNotContains(needle: 'oude-redactie', haystack: $read, message: $slug);
		}
	}//end testAnEditorGroupReadsTheFiveDraftSchemasAndAFormerOneDoesNot()


	/**
	 * Clearing the setting writes empty rules, which grant to nobody.
	 *
	 * An empty rule list is not the same as no rule list: OpenRegister reads a
	 * missing write rule as default-open for authenticated users and an empty
	 * one as "nobody", with administrators bypassing either way. Clearing the
	 * setting must produce the second.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-page-designer/spec.md#requirement-who-may-edit-pages-must-be-configurable-and-enforced-at-the-write
	 */
	public function testClearingTheSettingClosesTheSchema(): void {
		$service = $this->service(isAdmin: true);
		$service->setEditorGroups(['redacteuren']);
		$service->setEditorGroups([]);

		$this->assertSame([], $this->written['create']);
		$this->assertSame([], $this->written['update']);
		$this->assertSame([], $this->written['delete']);
		$this->assertArrayHasKey('read', $this->written);
	}//end testClearingTheSettingClosesTheSchema()


	/**
	 * The picker is offered every group on the instance, id-sorted.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-page-designer/spec.md#requirement-who-may-edit-pages-must-be-configurable-and-enforced-at-the-write
	 */
	public function testAvailableGroupsAreListedForThePicker(): void {
		$appConfig = $this->createMock(IAppConfig::class);
		$appConfig->method('getValueString')->willReturn('');

		$groupManager = $this->createMock(IGroupManager::class);
		$groupManager->method('search')->willReturn(
			[
				$this->group('webmasters', 'Webmasters'),
				$this->group('Redacteuren', 'Redacteuren'),
				$this->group('ambtenaar', 'Ambtenaren'),
			]
		);

		$service = new PageEditorService(
			$appConfig,
			$groupManager,
			$this->createMock(IUserSession::class),
			$this->createMock(ContainerInterface::class),
			$this->createMock(LoggerInterface::class)
		);

		$this->assertSame(
			[
				['id' => 'ambtenaar', 'label' => 'Ambtenaren'],
				['id' => 'Redacteuren', 'label' => 'Redacteuren'],
				['id' => 'webmasters', 'label' => 'Webmasters'],
			],
			$service->availableGroups(),
			'the list is case-insensitively id-sorted, so a picker does not order '
			.'`Redacteuren` before `ambtenaar` on capitalisation alone'
		);
	}//end testAvailableGroupsAreListedForThePicker()


	/**
	 * A group double.
	 *
	 * @param string $gid   The group id.
	 * @param string $label The display name.
	 *
	 * @return \OCP\IGroup The double.
	 */
	private function group(string $gid, string $label): \OCP\IGroup {
		$group = $this->createMock(\OCP\IGroup::class);
		$group->method('getGID')->willReturn($gid);
		$group->method('getDisplayName')->willReturn($label);

		return $group;
	}//end group()


	/**
	 * A value stored by hand as a bare string configures that one group.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-page-designer/spec.md#requirement-who-may-edit-pages-must-be-configurable-and-enforced-at-the-write
	 */
	public function testABareStringValueIsReadAsOneGroup(): void {
		$this->stored = 'redacteuren';

		$this->assertSame(['redacteuren'], $this->service()->getEditorGroups());
	}//end testABareStringValueIsReadAsOneGroup()


	/**
	 * Without OpenRegister the setting still saves, and says the schema did not.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-page-designer/spec.md#requirement-who-may-edit-pages-must-be-configurable-and-enforced-at-the-write
	 */
	public function testTheSchemaWriteReportsFailureWhenOpenRegisterIsAbsent(): void {
		$service = $this->service(isAdmin: true, withMapper: false);

		$this->assertSame(['redacteuren'], $service->setEditorGroups(['redacteuren']));
		$this->assertFalse($service->applyToSchema(['redacteuren']));
		$this->assertNull($this->written);
	}//end testTheSchemaWriteReportsFailureWhenOpenRegisterIsAbsent()


	/**
	 * The action grants and the editor groups, as two config keys.
	 *
	 * @return void
	 */
	private function storeEditorsAndGrants(): void {
		$this->storedByKey = [
			PageEditorService::CONFIG_KEY => json_encode(['communicatie']),
			'actions' => json_encode(['portal.provision' => ['servicedesk']]),
		];
	}//end storeEditorsAndGrants()


	/**
	 * An action check over the same config doubles.
	 *
	 * @param bool          $isAdmin     Whether the user is an admin.
	 * @param array<string> $memberships The user's groups.
	 *
	 * @return array{0: ActionAuthService, 1: IUser} The service and the user.
	 */
	private function actions(bool $isAdmin, array $memberships): array {
		$appConfig = $this->createMock(IAppConfig::class);
		$appConfig->method('getValueString')->willReturnCallback(
			fn (string $app, string $key, string $default = '') => ($this->storedByKey[$key] ?? $default)
		);

		$groupManager = $this->createMock(IGroupManager::class);
		$groupManager->method('isAdmin')->willReturn($isAdmin);
		$groupManager->method('getUserGroupIds')->willReturn($memberships);

		$user = $this->createMock(IUser::class);
		$user->method('getUID')->willReturn('someone');

		return [new ActionAuthService($appConfig, $groupManager), $user];
	}//end actions()


	/**
	 * A group granted an action gets that action only: its members are no
	 * page editors, and saving the editor groups leaves it out of every
	 * content schema's write rules.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/operate-roles-for-content-and-actions/specs/portal-admin-roles/spec.md#requirement-content-rights-and-settings-rights-stay-apart-req-ora-007
	 */
	public function testAnActionGrantMakesNoPageEditor(): void {
		$this->storeEditorsAndGrants();

		[$actions, $user] = $this->actions(isAdmin: false, memberships: ['servicedesk']);
		$this->assertTrue($actions->can(user: $user, action: 'portal.provision'), 'The grant itself must work, or the refusal below proves nothing.');
		$this->assertFalse($this->service(memberships: ['servicedesk'])->mayEdit());

		$this->service(isAdmin: true)->setEditorGroups(['communicatie']);
		$this->assertSame(['communicatie'], $this->written['update']);
		foreach (['menu', 'media', 'portalNotice'] as $slug) {
			$this->assertNotContains('servicedesk', ($this->writtenBySlug[$slug]['update'] ?? []), $slug . ' must not be writable through an action grant.');
		}
	}//end testAnActionGrantMakesNoPageEditor()


	/**
	 * A page editor who is not an administrator may write content and holds
	 * no action, so the action-guarded settings refuse them.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/operate-roles-for-content-and-actions/specs/portal-admin-roles/spec.md#requirement-content-rights-and-settings-rights-stay-apart-req-ora-007
	 */
	public function testAPageEditorHoldsNoAction(): void {
		$this->storeEditorsAndGrants();

		$this->assertTrue($this->service(memberships: ['communicatie'])->mayEdit());
		$this->service(isAdmin: true)->setEditorGroups(['communicatie']);
		foreach (['menu', 'media', 'portalNotice'] as $slug) {
			$this->assertSame(['communicatie'], ($this->writtenBySlug[$slug]['update'] ?? null), 'An editor writes ' . $slug . '.');
		}

		[$actions, $user] = $this->actions(isAdmin: false, memberships: ['communicatie']);
		$this->assertFalse($actions->can(user: $user, action: 'portal.provision'));
		$this->assertFalse($actions->can(user: $user, action: 'portal.measure-accessibility'));
	}//end testAPageEditorHoldsNoAction()


	/**
	 * An instance administrator keeps both rights.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/operate-roles-for-content-and-actions/specs/portal-admin-roles/spec.md#requirement-content-rights-and-settings-rights-stay-apart-req-ora-007
	 */
	public function testAnAdministratorKeepsBothRights(): void {
		$this->storeEditorsAndGrants();

		$this->assertTrue($this->service(isAdmin: true)->mayEdit());
		[$actions, $user] = $this->actions(isAdmin: true, memberships: []);
		$this->assertTrue($actions->can(user: $user, action: 'portal.provision'));
	}//end testAnAdministratorKeepsBothRights()


	/**
	 * A page schema not yet imported, or a mapper that throws, reports failure.
	 *
	 * @return void
	 */
	public function testTheSchemaWriteReportsAMissingSchemaAndAFailingMapper(): void {
		$empty = new class {
			public function findByApplicationAndSlug(string $slug, string $application): ?object {
				return null;
			}
		};
		$logger = $this->createMock(LoggerInterface::class);
		$logger->expects($this->once())->method('warning')->with('Portaliq: editor groups saved but the page schema is not imported yet');
		$this->assertFalse($this->service(mapper: $empty, logger: $logger)->applyToSchema(['redacteuren']));

		$throwing = new class {
			public function findByApplicationAndSlug(string $slug, string $application): ?object {
				throw new \RuntimeException('mapper down');
			}
		};
		$logger = $this->createMock(LoggerInterface::class);
		$logger->expects($this->once())->method('error')->with('Portaliq: failed to write the page schema authorization', ['reason' => 'mapper down']);
		$this->assertFalse($this->service(mapper: $throwing, logger: $logger)->applyToSchema(['redacteuren']));
	}//end testTheSchemaWriteReportsAMissingSchemaAndAFailingMapper()


	/**
	 * A schema whose authorization is not an array starts from an empty block;
	 * without a grid schema only the page and its followers are written.
	 *
	 * @return void
	 */
	public function testANonArrayAuthorizationStartsEmptyAndAMissingGridIsSkipped(): void {
		$mapper = new class {
			/** @var array<string, mixed> */
			public array $updated = [];

			public function findByApplicationAndSlug(string $slug, string $application): ?object {
				if ($slug !== 'page') {
					return null;
				}

				return new class {
					public mixed $authorization = 'corrupt';

					public function getAuthorization(): mixed {
						return $this->authorization;
					}

					public function setAuthorization(?array $authorization): void {
						$this->authorization = $authorization;
					}
				};
			}

			public function update(object $entity): object {
				$this->updated[] = $entity->getAuthorization();
				return $entity;
			}
		};

		$this->assertTrue($this->service(mapper: $mapper)->applyToSchema(['redacteuren']));
		$this->assertCount(1, $mapper->updated);
		$this->assertSame(['redacteuren'], $mapper->updated[0]['create']);
		$this->assertArrayNotHasKey(0, $mapper->updated[0], 'the corrupt value is not kept');
	}//end testANonArrayAuthorizationStartsEmptyAndAMissingGridIsSkipped()


	/**
	 * A grid schema whose authorization is not an array gets the editor groups on a fresh block.
	 *
	 * @return void
	 */
	public function testAGridWithANonArrayAuthorizationGetsAFreshBlock(): void {
		$mapper = new class {
			/** @var array<string, mixed> */
			public array $updated = [];

			public function findByApplicationAndSlug(string $slug, string $application): ?object {
				if ($slug !== 'page' && $slug !== 'portalPageGrid') {
					return null;
				}

				return new class($slug) {
					public mixed $authorization = 'corrupt';

					public function __construct(public string $slug) {
					}

					public function getAuthorization(): mixed {
						return $this->authorization;
					}

					public function setAuthorization(?array $authorization): void {
						$this->authorization = $authorization;
					}
				};
			}

			public function update(object $entity): object {
				$this->updated[$entity->slug] = $entity->getAuthorization();
				return $entity;
			}
		};

		$this->assertTrue($this->service(mapper: $mapper)->applyToSchema(['redacteuren']));
		$this->assertSame(['redacteuren'], $mapper->updated['portalPageGrid']['update']);
		$this->assertSame(['redacteuren'], $mapper->updated['portalPageGrid']['read']);
	}//end testAGridWithANonArrayAuthorizationGetsAFreshBlock()
}//end class
