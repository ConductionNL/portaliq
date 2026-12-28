<?php

/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Controller;

use OCA\Portaliq\Controller\ClientSignInController;
use OCA\Portaliq\Service\ClientSignInReader;
use OCP\IRequest;
use PHPUnit\Framework\TestCase;

/**
 * @covers \OCA\Portaliq\Controller\ClientSignInController
 */
class ClientSignInControllerTest extends TestCase {

	public function testTheReadersStatusAndDataAreAnsweredForTheRequestsBearer(): void {
		$request = $this->createMock(IRequest::class);
		$request->method('getHeader')->with('Authorization')->willReturn('Bearer token');
		$reader = $this->createMock(ClientSignInReader::class);
		$reader->expects($this->once())->method('forBearer')->with('Bearer token')->willReturn(
			['status' => 403, 'data' => ['result' => 'forbidden']]
		);

		$response = (new ClientSignInController($request, $reader))->show();

		$this->assertSame(403, $response->getStatus());
		$this->assertSame(['result' => 'forbidden'], $response->getData());
	}
}
