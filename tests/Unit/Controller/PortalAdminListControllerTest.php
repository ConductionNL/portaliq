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
 * @spec openspec/changes/operate-portals-per-organisation/tasks.md#t12
 */
#[CoversClass(PortalAdminListController::class)]
class PortalAdminListControllerTest extends TestCase {

	/**
	 * A request with these parameters.
	 *
	 * @param array<string, mixed> $params The parameters.
	 *
	 * @return IRequest
	 */
	private function request(array $params): IRequest {
		$request = $this->createMock(IRequest::class);
		$request->method('getParam')->willReturnCallback(static fn (string $key, mixed $default = null): mixed => ($params[$key] ?? $default));
		return $request;
	}

	public function testIndexAnswersTheRowsAndTheirTotal(): void {
		$portals = $this->createMock(AdministrablePortals::class);
		$portals->expects($this->once())->method('forCurrentUser')->with('draft', 'noord')
			->willReturn([['slug' => 'noord-test']]);

		$response = (new PortalAdminListController('portaliq', $this->request(['status' => ' draft ', '_search' => 'noord']), $portals))->index();

		$this->assertSame(200, $response->getStatus());
		$this->assertSame(['results' => [['slug' => 'noord-test']], 'total' => 1], $response->getData());
	}

	public function testANonTextParameterIsIgnored(): void {
		$portals = $this->createMock(AdministrablePortals::class);
		$portals->expects($this->once())->method('forCurrentUser')->with('', '')->willReturn([]);

		$response = (new PortalAdminListController('portaliq', $this->request(['status' => ['x'], '_search' => 5]), $portals))->index();

		$this->assertSame(['results' => [], 'total' => 0], $response->getData());
	}
}
