<?php

/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Controller;

use OCA\Portaliq\Controller\PortalAdminListController;
use OCA\Portaliq\Service\Tenancy\AdministrablePortals;
use OCP\IRequest;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * The Portals admin list endpoint answers rows and their total.
 *
 * @spec openspec/changes/archive/2026-11-29-operate-portals-per-organisation/tasks.md#t12
 */
#[CoversClass(PortalAdminListController::class)]
class PortalAdminListControllerTest extends TestCase {

	/**
	 * The controller over a request with these parameters.
	 *
	 * @param array<string, mixed> $params  The request parameters.
	 * @param AdministrablePortals $portals The portals service.
	 *
	 * @return PortalAdminListController
	 */
	private function controller(array $params, AdministrablePortals $portals): PortalAdminListController {
		$request = $this->createMock(originalClassName: IRequest::class);
		$request->method('getParam')->willReturnCallback(
			static fn (string $key, mixed $default = null): mixed => ($params[$key] ?? $default)
		);

		return new PortalAdminListController(appName: 'portaliq', request: $request, portals: $portals);
	}//end controller()

	/**
	 * The trimmed status and search reach the service; rows and total come back.
	 *
	 * @return void
	 */
	public function testIndexAnswersTheRowsAndTheirTotal(): void {
		$portals = $this->createMock(originalClassName: AdministrablePortals::class);
		$portals->expects($this->once())->method('forCurrentUser')->with('draft', 'noord')
			->willReturn([['slug' => 'noord-test']]);

		$response = $this->controller(params: ['status' => ' draft ', '_search' => 'noord'], portals: $portals)->index();

		$this->assertSame(expected: 200, actual: $response->getStatus());
		$this->assertSame(expected: ['results' => [['slug' => 'noord-test']], 'total' => 1], actual: $response->getData());
	}//end testIndexAnswersTheRowsAndTheirTotal()

	/**
	 * A parameter that is not text is ignored.
	 *
	 * @return void
	 */
	public function testANonTextParameterIsIgnored(): void {
		$portals = $this->createMock(originalClassName: AdministrablePortals::class);
		$portals->expects($this->once())->method('forCurrentUser')->with('', '')->willReturn([]);

		$response = $this->controller(params: ['status' => ['x'], '_search' => 5], portals: $portals)->index();

		$this->assertSame(expected: ['results' => [], 'total' => 0], actual: $response->getData());
	}//end testANonTextParameterIsIgnored()
}//end class
