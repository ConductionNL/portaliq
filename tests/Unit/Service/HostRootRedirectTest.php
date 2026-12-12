<?php

/**
 * HostRootRedirect unit tests: the bare address of a portal host is sent on;
 * an addressing failure leaves the request to Nextcloud.
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @spec openspec/changes/archive/2026-12-02-portal-host-root-redirect/specs/portal-settings/spec.md#requirement-the-bare-address-of-a-portal-host-must-lead-to-its-site-req-hrr-001
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service;

use OCA\Portaliq\Service\HostRootRedirect;
use OCA\Portaliq\Service\HostRootRedirectSend;
use OCA\Portaliq\Service\SiteAddressing;
use OCP\IRequest;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * @covers \OCA\Portaliq\Service\HostRootRedirect
 * @uses \OCA\Portaliq\Service\BareAddressRequest
 */
class HostRootRedirectTest extends TestCase {

	private function bareRequest(): IRequest {
		$request = $this->createMock(IRequest::class);
		$request->method('getMethod')->willReturn('GET');
		$request->method('getScriptName')->willReturn('/index.php');
		$request->method('getRawPathInfo')->willReturn('');
		$request->method('getHeader')->willReturn('text/html');
		return $request;
	}//end bareRequest()

	public function testTheBareAddressIsSentWhereAddressingSays(): void {
		$request    = $this->bareRequest();
		$addressing = $this->createMock(SiteAddressing::class);
		$addressing->expects($this->once())->method('hostRoot')->with($request)->willReturn('/apps/portaliq/site/school');
		$send = $this->createMock(HostRootRedirectSend::class);
		$send->expects($this->once())->method('redirect')->with('/apps/portaliq/site/school')->willThrowException(new RuntimeException('request ended'));

		$this->expectExceptionMessage('request ended');
		(new HostRootRedirect($addressing, $send))->handle($request);
	}//end testTheBareAddressIsSentWhereAddressingSays()

	public function testAnAddressingFailureLeavesTheRequestToNextcloud(): void {
		$addressing = $this->createMock(SiteAddressing::class);
		$addressing->method('hostRoot')->willThrowException(new RuntimeException('register down'));
		$send = $this->createMock(HostRootRedirectSend::class);
		$send->expects($this->never())->method('redirect');

		$redirect = new HostRootRedirect($addressing, $send);
		$this->assertNull($redirect->target($this->bareRequest()));
		$redirect->handle($this->bareRequest());
	}//end testAnAddressingFailureLeavesTheRequestToNextcloud()

	public function testAPathInfoThatCannotBeReadIsNotTheBareAddress(): void {
		$request = $this->createMock(IRequest::class);
		$request->method('getMethod')->willReturn('HEAD');
		$request->method('getScriptName')->willReturn('index.php');
		$request->method('getRawPathInfo')->willThrowException(new \LogicException('no path'));
		$addressing = $this->createMock(SiteAddressing::class);
		$addressing->expects($this->never())->method('hostRoot');

		$this->assertNull((new HostRootRedirect($addressing, $this->createMock(HostRootRedirectSend::class)))->target($request));
	}//end testAPathInfoThatCannotBeReadIsNotTheBareAddress()
}//end class
