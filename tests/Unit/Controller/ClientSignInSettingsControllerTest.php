<?php
/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @category  Test
 * @package   OCA\Portaliq\Tests\Unit\Controller
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 * @link      https://github.com/ConductionNL/portaliq
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Controller;

use OCA\Portaliq\Controller\ClientSignInSettingsController;
use OCA\Portaliq\Service\ClientSignInSettings;
use OCA\Portaliq\Service\ScopedCollectionReaderInterface;
use OCA\Portaliq\Service\Tenancy\PortalAdminScope;
use OCP\IRequest;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/**
 * Only an operator administrator reads or changes a client's sign-in link,
 * and the save answers with the status its outcome deserves.
 *
 * @spec openspec/changes/client-sign-in-link-settings/specs/client-organisation-users/spec.md#requirement-an-operator-administrator-sets-each-client-organisations-sign-in-link-req-cou-007
 */
class ClientSignInSettingsControllerTest extends TestCase {

	/**
	 * The portal the slug finds.
	 */
	private const PORTAL = ['slug' => 'mijn-conduction', 'organisation' => 'conduction'];

	/**
	 * The settings service.
	 *
	 * @var ClientSignInSettings&MockObject
	 */
	private ClientSignInSettings&MockObject $settings;

	/**
	 * The controller over a reader that finds the portal and a scope that answers $mayAdminister.
	 *
	 * @param bool $mayAdminister Whether the caller administers the portal.
	 *
	 * @return ClientSignInSettingsController
	 */
	private function controller(bool $mayAdminister): ClientSignInSettingsController {
		$reader = $this->createMock(ScopedCollectionReaderInterface::class);
		$reader->method('readCollection')->willReturnCallback(
			fn (string $register, string $schema, string $scopeField, string $subjectRef): array => $subjectRef === 'mijn-conduction' ? [self::PORTAL] : []
		);
		$scope = $this->createMock(PortalAdminScope::class);
		$scope->method('mayAdminister')->willReturn($mayAdminister);
		$this->settings = $this->createMock(ClientSignInSettings::class);

		return new ClientSignInSettingsController($this->createMock(IRequest::class), $this->settings, $reader, $scope);
	}//end controller()

	/**
	 * Scenario: a staff member who is not an operator administrator cannot save; nothing is written.
	 *
	 * @return void
	 */
	public function testANonAdministratorIsRefusedAndNothingIsWritten(): void {
		$controller = $this->controller(mayAdminister: false);
		$this->settings->expects($this->never())->method('save');
		$this->settings->expects($this->never())->method('view');

		$this->assertSame(404, $controller->update(slug: 'mijn-conduction', clientOrganisation: 'zuiddrecht', provider: 'Entra ID')->getStatus());
		$this->assertSame(404, $controller->index(slug: 'mijn-conduction')->getStatus());
	}//end testANonAdministratorIsRefusedAndNothingIsWritten()

	/**
	 * An operator administrator saves, and the fields reach the service unchanged.
	 *
	 * @return void
	 */
	public function testAnAdministratorSaves(): void {
		$controller = $this->controller(mayAdminister: true);
		$this->settings->expects($this->once())->method('save')
			->with(self::PORTAL, 'zuiddrecht', 'Entra ID', 'zuiddrecht.nl', '2024-05-02')
			->willReturn(['organisation' => 'conduction', 'links' => []]);

		$response = $controller->update(slug: 'mijn-conduction', clientOrganisation: 'zuiddrecht', provider: 'Entra ID', domain: 'zuiddrecht.nl', since: '2024-05-02');
		$this->assertSame(200, $response->getStatus());
	}//end testAnAdministratorSaves()

	/**
	 * Each error of the save maps to its status, and an unknown portal is a 404.
	 *
	 * @return void
	 */
	public function testErrorsMapToTheirStatus(): void {
		$controller = $this->controller(mayAdminister: true);
		$this->settings->method('save')->willReturnOnConsecutiveCalls(
			['error' => 'invalid_domain'],
			['error' => 'no_organisation'],
			['error' => 'save_failed']
		);
		$this->settings->method('view')->willReturn(null);

		$this->assertSame(422, $controller->update(slug: 'mijn-conduction', clientOrganisation: 'zuiddrecht', provider: 'x', domain: 'bad')->getStatus());
		$this->assertSame(404, $controller->update(slug: 'mijn-conduction', clientOrganisation: 'zuiddrecht')->getStatus());
		$this->assertSame(502, $controller->update(slug: 'mijn-conduction', clientOrganisation: 'zuiddrecht')->getStatus());
		$this->assertSame(404, $controller->update(slug: 'unknown')->getStatus());
		$this->assertSame(404, $controller->index(slug: 'mijn-conduction')->getStatus(), 'a portal without an organisation');
	}//end testErrorsMapToTheirStatus()
}//end class
