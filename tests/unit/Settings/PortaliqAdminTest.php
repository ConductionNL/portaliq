<?php

/**
 * Tests for the delegated-admin marker guarding the setup wizard's endpoints.
 *
 * WHY THIS EXISTS. `PortaliqAdmin` renders nothing and holds no logic, so a
 * test that only instantiated it would assert that PHP can construct a class.
 * The thing worth protecting is the AUTH POSTURE it encodes, and that posture
 * lives in two places which can drift apart independently:
 *
 *   1. `SetupController::status()` and `runAction()` must actually CARRY
 *      `#[AuthorizedAdminSetting(...)]`. Deleting an attribute is a one-line
 *      change that no behavioural test notices — the endpoints keep working,
 *      for everyone, which is precisely the regression.
 *   2. The class the attribute names must grant NOTHING. An empty
 *      `getAuthorizedAppConfig()` is what keeps these endpoints full-admin-only;
 *      adding a single entry silently opens them to a group-restricted
 *      sub-admin, and again nothing else in the suite would fail.
 *
 * Both are asserted by REFLECTION over the real controller rather than against
 * a copy of the attribute list, so the test reads the same source the framework
 * does. A hand-maintained list of "endpoints that should be protected" would
 * pass while pointing at a method that no longer exists.
 *
 * @category Tests
 * @package  OCA\Portaliq\Tests\Unit\Settings
 * @author   Conduction B.V. <info@conduction.nl>
 * @license  EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 * @link     https://www.conduction.nl
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Settings;

use OCA\Portaliq\Controller\SetupController;
use OCA\Portaliq\Settings\PortaliqAdmin;
use OCP\AppFramework\Http\Attribute\AuthorizedAdminSetting;
use OCP\Settings\IDelegatedSettings;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

/**
 * Auth-posture tests for PortaliqAdmin and the endpoints that name it.
 *
 * @category Tests
 * @package  OCA\Portaliq\Tests\Unit\Settings
 * @author   Conduction B.V. <info@conduction.nl>
 * @license  EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 * @link     https://www.conduction.nl
 *
 * @covers \OCA\Portaliq\Settings\PortaliqAdmin
 */
final class PortaliqAdminTest extends TestCase {
	/**
	 * The setup endpoints whose access this marker is responsible for.
	 *
	 * @var string[]
	 */
	private const GUARDED_ENDPOINTS = ['status', 'runAction'];

	/**
	 * A marker instance built without running the inherited constructor.
	 *
	 * `PortaliqAdmin` extends `AdminSettings`, whose constructor requires an
	 * `IAppManager` and a `PortalSessionService`. Neither is reachable from the
	 * two methods under test — both return a constant — so constructing the
	 * real collaborators, or mocks of them, would add failure modes (mock
	 * generation against app services) to assertions that do not depend on
	 * them. The dependencies stay uninitialised on purpose: any future method
	 * that starts using them will fail loudly here rather than silently read a
	 * stub.
	 *
	 * @return PortaliqAdmin The marker under test.
	 */
	private function marker(): PortaliqAdmin {
		return (new ReflectionClass(PortaliqAdmin::class))->newInstanceWithoutConstructor();
	}

	/**
	 * The marker must satisfy the attribute's own type constraint.
	 *
	 * `AuthorizedAdminSetting` takes a `class-string<IDelegatedSettings>`. The
	 * app's `AdminSettings` implements `ISettings`, which does NOT satisfy it —
	 * that mismatch is the entire reason this subclass exists, so a change that
	 * dropped the interface would make the attribute unresolvable at runtime.
	 *
	 * Asserted on the CLASS rather than an instance: the type constraint the
	 * attribute carries is about the class-string, and checking it that way
	 * needs no constructor at all.
	 *
	 * @return void
	 */
	public function testMarkerImplementsDelegatedSettings(): void {
		$this->assertTrue(
			condition: (new ReflectionClass(PortaliqAdmin::class))->implementsInterface(IDelegatedSettings::class),
			message: 'PortaliqAdmin must implement IDelegatedSettings or AuthorizedAdminSetting cannot name it.',
		);
	}

	/**
	 * The marker must grant no delegated config access at all.
	 *
	 * This is the auth-critical assertion. An empty map is what keeps every
	 * endpoint scoped to this class full-admin-only; any entry here hands a
	 * group-restricted sub-admin the setup wizard.
	 *
	 * @return void
	 */
	public function testMarkerGrantsNothingToDelegatedAdmins(): void {
		$this->assertSame(
			expected: [],
			actual: $this->marker()->getAuthorizedAppConfig(),
			message: 'A non-empty grant map opens the setup endpoints to group-restricted sub-admins.',
		);
	}

	/**
	 * The section keeps its own default name.
	 *
	 * @return void
	 */
	public function testMarkerDefersItsName(): void {
		$this->assertNull(actual: $this->marker()->getName());
	}

	/**
	 * Every guarded setup endpoint still carries the attribute, naming this class.
	 *
	 * Read off the controller by reflection: this fails the moment an attribute
	 * is removed, renamed, or repointed at a class that grants something.
	 *
	 * @return void
	 */
	public function testGuardedSetupEndpointsDeclareTheMarker(): void {
		$controller = new ReflectionClass(SetupController::class);

		foreach (self::GUARDED_ENDPOINTS as $endpoint) {
			$this->assertTrue(
				condition: $controller->hasMethod($endpoint),
				message: sprintf('SetupController::%s() no longer exists — update this test with the endpoint.', $endpoint),
			);

			$attributes = $controller->getMethod($endpoint)->getAttributes(AuthorizedAdminSetting::class);

			$this->assertCount(
				expectedCount: 1,
				haystack: $attributes,
				message: sprintf('SetupController::%s() must carry exactly one #[AuthorizedAdminSetting].', $endpoint),
			);

			$this->assertSame(
				expected: [PortaliqAdmin::class],
				actual: $attributes[0]->getArguments(),
				message: sprintf('SetupController::%s() must name PortaliqAdmin, whose grant map is empty.', $endpoint),
			);
		}
	}

	/**
	 * The admin page Nextcloud registers is this delegated class, so an
	 * administrator can delegate the page under Administration privileges
	 * (hydra admin-settings-tabs row 4, ADR-004 Settings).
	 *
	 * @return void
	 *
	 * @spec openspec/changes/archive/2026-11-29-admin-settings-tabs/specs/admin-ui/spec.md#requirement-the-admin-page-splits-into-tabs-and-can-be-delegated-req-ui-003
	 */
	public function testInfoXmlRegistersTheDelegatedAdminPage(): void {
		// Read as a string: Nextcloud's bootstrap installs an external entity
		// loader that refuses every URI, so simplexml_load_file() answers
		// false under the server while the file itself is well-formed.
		$xml  = file_get_contents(dirname(__DIR__, 3) . '/appinfo/info.xml');
		$this->assertIsString(actual: $xml);
		$info = simplexml_load_string(data: $xml);

		$this->assertNotFalse(condition: $info);
		$this->assertSame(expected: PortaliqAdmin::class, actual: (string) $info->settings->admin);
	}
}
