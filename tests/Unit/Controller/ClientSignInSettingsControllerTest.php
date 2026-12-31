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
use OCA\Portaliq\Service\ClientSignInEntry;
use OCA\Portaliq\Service\ClientSignInSettings;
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
	 * The controller over a request holding $params and a service that finds
	 * the portal only for an administrator.
	 *
	 * @param bool                 $mayAdminister Whether the caller administers the portal.
	 * @param array<string, mixed> $params        The request's fields.
	 *
	 * @return ClientSignInSettingsController
	 */
	private function controller(bool $mayAdminister, array $params = []): ClientSignInSettingsController {
		$request = $this->createMock(IRequest::class);
		$request->method('getParams')->willReturn($params);
		$this->settings = $this->createMock(ClientSignInSettings::class);
		$this->settings->method('portalBySlug')->willReturnCallback(
			fn (string $slug): ?array => $slug === 'mijn-conduction' ? self::PORTAL : null
		);
		$scope = $this->createMock(PortalAdminScope::class);
		$scope->method('mayAdminister')->willReturn($mayAdminister);

		return new ClientSignInSettingsController($request, $scope, $this->settings);
	}//end controller()

	/**
	 * Scenario: a staff member who is not an operator administrator cannot save; nothing is read or written.
	 *
	 * @return void
	 */
	public function testANonAdministratorIsRefusedAndNothingIsWritten(): void {
		$controller = $this->controller(mayAdminister: false, params: ['clientOrganisation' => 'zuiddrecht', 'provider' => 'Entra ID']);
		$this->settings->expects($this->never())->method('save');
		$this->settings->expects($this->never())->method('view');

		$this->assertSame(404, $controller->update(slug: 'mijn-conduction')->getStatus());
		$this->assertSame(404, $controller->index(slug: 'mijn-conduction')->getStatus());
	}//end testANonAdministratorIsRefusedAndNothingIsWritten()

	/**
	 * An operator administrator saves, and the request's fields reach the service as one entry.
	 *
	 * @return void
	 */
	public function testAnAdministratorSaves(): void {
		$controller = $this->controller(
			mayAdminister: true,
			params: ['slug' => 'mijn-conduction', 'clientOrganisation' => 'zuiddrecht', 'provider' => 'Entra ID', 'domain' => 'zuiddrecht.nl', 'since' => '2024-05-02']
		);
		$this->settings->expects($this->once())->method('save')
			->with(
				self::PORTAL,
				$this->callback(
					fn (ClientSignInEntry $entry): bool => $entry->clientOrganisation === 'zuiddrecht'
						&& $entry->link === ['provider' => 'Entra ID', 'domain' => 'zuiddrecht.nl', 'since' => '2024-05-02']
				)
			)
			->willReturn(['organisation' => 'conduction', 'links' => []]);

		$this->assertSame(200, $controller->update(slug: 'mijn-conduction')->getStatus());
	}//end testAnAdministratorSaves()

	/**
	 * An invalid field is a 422 naming it, and nothing is saved.
	 *
	 * @return void
	 */
	public function testAnInvalidFieldIsA422(): void {
		$controller = $this->controller(mayAdminister: true, params: ['clientOrganisation' => 'zuiddrecht', 'provider' => 'Entra ID', 'domain' => 'bad domain']);
		$this->settings->expects($this->never())->method('save');

		$response = $controller->update(slug: 'mijn-conduction');
		$this->assertSame(422, $response->getStatus());
		$this->assertSame(['error' => 'invalid_domain'], $response->getData());
	}//end testAnInvalidFieldIsA422()

	/**
	 * Each error of the save maps to its status, and a portal without an organisation is a 404.
	 *
	 * @return void
	 */
	public function testSaveErrorsMapToTheirStatus(): void {
		$controller = $this->controller(mayAdminister: true, params: ['clientOrganisation' => 'zuiddrecht']);
		$this->settings->method('save')->willReturnOnConsecutiveCalls(['error' => 'no_organisation'], ['error' => 'save_failed']);
		$this->settings->method('view')->willReturn(null);

		$this->assertSame(404, $controller->update(slug: 'mijn-conduction')->getStatus());
		$this->assertSame(502, $controller->update(slug: 'mijn-conduction')->getStatus());
		$this->assertSame(404, $controller->update(slug: 'unknown')->getStatus());
		$this->assertSame(404, $controller->index(slug: 'mijn-conduction')->getStatus(), 'a portal without an organisation');
	}//end testSaveErrorsMapToTheirStatus()
}//end class
