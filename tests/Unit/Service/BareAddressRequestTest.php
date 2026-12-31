<?php

/**
 * BareAddressRequest: whether a request is a bare visit to the site address.
 *
 * @category Tests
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

use OCA\Portaliq\Service\BareAddressRequest;
use OCP\IRequest;
use PHPUnit\Framework\TestCase;

/**
 * The bare address request check.
 */
class BareAddressRequestTest extends TestCase {
	/**
	 * A request with the given method, script, path and accept header.
	 *
	 * @param string $method The method.
	 * @param string $script The script name.
	 * @param string $path   The raw path info.
	 * @param string $accept The Accept header.
	 *
	 * @return IRequest
	 */
	private function request(string $method='GET', string $script='/index.php', string $path='', string $accept='text/html'): IRequest {
		$request = $this->createMock(originalClassName: IRequest::class);
		$request->method('getMethod')->willReturn($method);
		$request->method('getScriptName')->willReturn($script);
		$request->method('getRawPathInfo')->willReturn($path);
		$request->method('getHeader')->willReturn($accept);
		return $request;
	}//end request()

	/**
	 * A GET or HEAD of the bare index.php that asks for a page matches.
	 *
	 * @return void
	 */
	public function testBareGetAndHeadMatch(): void {
		$check = new BareAddressRequest();
		$this->assertTrue(condition: $check->matches(request: $this->request()));
		$this->assertTrue(condition: $check->matches(request: $this->request(method: 'HEAD', script: 'index.php')));
		$this->assertTrue(condition: $check->matches(request: $this->request(script: '/nextcloud/index.php')));
	}//end testBareGetAndHeadMatch()

	/**
	 * Other methods, other scripts and a path below index.php do not match.
	 *
	 * @return void
	 */
	public function testOtherRequestsDoNotMatch(): void {
		$check = new BareAddressRequest();
		$this->assertFalse(condition: $check->matches(request: $this->request(method: 'POST')));
		$this->assertFalse(condition: $check->matches(request: $this->request(script: '/status.php')));
		$this->assertFalse(condition: $check->matches(request: $this->request(script: '/notindex.php')));
		$this->assertFalse(condition: $check->matches(request: $this->request(path: '/apps/files')));
	}//end testOtherRequestsDoNotMatch()

	/**
	 * A client that asks for JSON or XML is not a visitor.
	 *
	 * @return void
	 */
	public function testApiClientsDoNotMatch(): void {
		$check = new BareAddressRequest();
		$this->assertFalse(condition: $check->matches(request: $this->request(accept: 'application/json')));
		$this->assertFalse(condition: $check->matches(request: $this->request(accept: 'application/xml')));
	}//end testApiClientsDoNotMatch()

	/**
	 * A request whose path cannot be read does not match.
	 *
	 * @return void
	 */
	public function testUnreadablePathDoesNotMatch(): void {
		$request = $this->createMock(originalClassName: IRequest::class);
		$request->method('getMethod')->willReturn('GET');
		$request->method('getScriptName')->willReturn('/index.php');
		$request->method('getRawPathInfo')->willThrowException(new \RuntimeException('no path'));
		$this->assertFalse(condition: (new BareAddressRequest())->matches(request: $request));
	}//end testUnreadablePathDoesNotMatch()
}//end class
