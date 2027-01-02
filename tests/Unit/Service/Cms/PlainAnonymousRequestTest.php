<?php

/**
 * PlainAnonymousRequest: the anonymous read of the plain page.
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Service\Cms
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2027 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * SPDX-FileCopyrightText: 2027 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @link https://conduction.nl
 *
 * @spec openspec/changes/site-wide-search/specs/site-search/spec.md#requirement-the-site-search-works-without-javascript
 *
 * phpcs:disable CustomSniffs.Functions.NamedParameters
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Cms;

use OCA\Portaliq\Service\Cms\PlainAnonymousRequest;
use OCA\Portaliq\Service\InstanceLoopback;
use OCP\Http\Client\IResponse;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * @covers \OCA\Portaliq\Service\Cms\PlainAnonymousRequest
 */
class PlainAnonymousRequestTest extends TestCase {

	/**
	 * The call carries only an Accept header, and the answer is the status and the decoded body.
	 *
	 * @return void
	 */
	public function testTheCallIsAnonymousAndAnswersStatusAndBody(): void {
		$loopback = $this->createMock(InstanceLoopback::class);
		$loopback->expects($this->once())->method('request')
			->with(
				'GET',
				'/index.php/x?a=1',
				$this->callback(fn (array $options): bool => $options['headers'] === ['Accept' => 'application/json'] && $options['http_errors'] === false)
			)
			->willReturn($this->response(status: 200, body: '{"ok":true}'));

		$answer = (new PlainAnonymousRequest($loopback))->get(path: '/index.php/x?a=1');

		$this->assertSame(expected: ['status' => 200, 'body' => ['ok' => true]], actual: $answer);
	}//end testTheCallIsAnonymousAndAnswersStatusAndBody()

	/**
	 * A body that is not JSON decodes to null, and a transport failure answers null.
	 *
	 * @return void
	 */
	public function testANonJsonBodyAndATransportFailure(): void {
		$loopback = $this->createMock(InstanceLoopback::class);
		$loopback->method('request')->willReturnOnConsecutiveCalls(
			$this->response(status: 503, body: '<html>'),
			$this->throwException(new RuntimeException('down'))
		);
		$request = new PlainAnonymousRequest($loopback);

		$this->assertSame(expected: ['status' => 503, 'body' => null], actual: $request->get(path: '/a'));
		$this->assertNull($request->get(path: '/b'));
	}//end testANonJsonBodyAndATransportFailure()

	/**
	 * A response double.
	 *
	 * @param int    $status The status.
	 * @param string $body   The body.
	 *
	 * @return IResponse
	 */
	private function response(int $status, string $body): IResponse {
		$response = $this->createMock(IResponse::class);
		$response->method('getStatusCode')->willReturn($status);
		$response->method('getBody')->willReturn($body);

		return $response;
	}//end response()
}//end class
