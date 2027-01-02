<?php

/**
 * Unit tests for TrafficPathController.
 *
 * SPDX-License-Identifier: EUPL-1.2
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 *
 * @category  Test
 * @package   OCA\Portaliq
 * @author    Conduction <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 * @link      https://portaliq.conduction.nl
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Controller;

use OCA\Portaliq\Controller\TrafficPathController;
use OCA\Portaliq\Service\Traffic\TrafficPathService;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\PublicPage;
use OCP\AppFramework\Http\Response;
use OCP\IRequest;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionProperty;

/**
 * The paths endpoint hands a good request to the service, refuses a bad
 * one with a reason, and stays admin-only.
 */
class TrafficPathControllerTest extends TestCase {

	/**
	 * The query fields the next paths call reads.
	 *
	 * @var array<string, mixed>
	 */
	private array $params = [];


	/**
	 * The arguments the service was called with.
	 *
	 * @var array<int, array<string, mixed>>
	 */
	private array $calls = [];


	/**
	 * The controller over a service that echoes its arguments, or answers
	 * the given error.
	 *
	 * @param string|null $error The error the service answers, or null.
	 *
	 * @return TrafficPathController The controller.
	 */
	private function controller(?string $error = null): TrafficPathController {
		$service = $this->createMock(TrafficPathService::class);
		$service->method('explore')->willReturnCallback(
			function (string $portal, array $request) use ($error): array {
				$this->calls[] = ['portal' => $portal] + $request;
				if ($error !== null) {
					return ['error' => $error];
				}

				return ['portal' => $portal, 'sessions' => 4, 'columns' => [], 'links' => []];
			}
		);

		return new TrafficPathController('portaliq', $this->request(), $service);
	}//end controller()


	/**
	 * The headers a response was given.
	 *
	 * @param Response $response The response.
	 *
	 * @return array<string, string> The headers.
	 */
	private function headers(Response $response): array {
		return (new ReflectionProperty(Response::class, 'headers'))->getValue($response);
	}//end headers()


	/**
	 * A good request reaches the service with the defaults filled in and
	 * the trail parsed, and the answer is not cached.
	 *
	 * @return void
	 */
	public function testAGoodRequestReachesTheServiceAndIsNotCached(): void {
		$controller = $this->controller();

		$response = $this->withParams(controller: $controller, params: ['portal' => 'open-tilburg', 'from' => '2026-09-01', 'to' => '2026-09-23'])->paths();
		$this->assertSame(Http::STATUS_OK, $response->getStatus());
		$this->assertSame(4, $response->getData()['sessions']);
		$this->assertSame('private, no-store', $this->headers($response)['Cache-Control']);
		$this->assertSame(
			['portal' => 'open-tilburg', 'from' => '2026-09-01', 'to' => '2026-09-23', 'segment' => '', 'mode' => 'start', 'anchor' => '', 'steps' => 3, 'trail' => []],
			$this->calls[0]
		);

		$this->withParams(controller: $controller, params: ['portal' => 'open-tilburg', 'from' => '2026-09-01', 'to' => '2026-09-23', 'segment' => 'mobile', 'mode' => 'end', 'anchor' => '/contact', 'steps' => '10', 'trail' => '[null, "/news", ""]'])->paths();
		$this->assertSame(['mode' => 'end', 'anchor' => '/contact', 'steps' => 10, 'trail' => [null, '/news', '']], array_intersect_key($this->calls[1], ['mode' => 0, 'anchor' => 0, 'steps' => 0, 'trail' => 0]));
	}//end testAGoodRequestReachesTheServiceAndIsNotCached()

	/**
	 * A query field that is not a string reads as empty, so it takes its default:
	 * a list sent as `steps` and `mode` reaches the service as 3 steps from the start.
	 *
	 * @return void
	 */
	public function testANonStringFieldTakesItsDefault(): void {
		$params   = ['portal' => 'open-tilburg', 'from' => '2026-09-01', 'to' => '2026-09-23', 'steps' => ['12'], 'mode' => ['end']];
		$response = $this->withParams(controller: $this->controller(), params: $params)->paths();

		$this->assertSame(Http::STATUS_OK, $response->getStatus());
		$this->assertSame(['mode' => 'start', 'steps' => 3], array_intersect_key($this->calls[0], ['mode' => 0, 'steps' => 0]));
	}//end testANonStringFieldTakesItsDefault()


	/**
	 * Scenario: a malformed request is refused with a reason, and the
	 * service is never asked.
	 *
	 * @return void
	 */
	public function testAMalformedRequestIsRefusedWithAReason(): void {
		$good = ['portal' => 'open-tilburg', 'from' => '2026-09-01', 'to' => '2026-09-23'];
		$cases = [
			'missing-portal' => ['portal' => 'bad slug!'],
			'invalid-range' => ['from' => '2026-09-24'],
			'range-too-long' => ['from' => '2025-01-01'],
			'invalid-segment' => ['segment' => 'no spaces'],
			'invalid-mode' => ['mode' => 'sideways'],
			'invalid-anchor' => ['anchor' => 'contact'],
			'invalid-steps' => ['steps' => '12'],
			'invalid-trail' => ['trail' => '["/a", 3]'],
		];
		foreach ($cases as $reason => $override) {
			$response = $this->withParams(controller: $this->controller(), params: array_merge($good, $override))->paths();
			$this->assertSame(Http::STATUS_BAD_REQUEST, $response->getStatus(), $reason);
			$this->assertSame(['error' => $reason], $response->getData(), $reason);
			$this->assertSame('private, no-store', $this->headers($response)['Cache-Control'], $reason);
		}

		foreach (['0', 'x', '-1'] as $steps) {
			$this->assertSame(['error' => 'invalid-steps'], $this->withParams(controller: $this->controller(), params: array_merge($good, ['steps' => $steps]))->paths()->getData(), $steps);
		}

		foreach (['{"a": "/x"}', 'not json', '["/a", "/b", "/c", "/d", "/e"]', '["/a\nb"]'] as $trail) {
			$this->assertSame(['error' => 'invalid-trail'], $this->withParams(controller: $this->controller(), params: array_merge($good, ['trail' => $trail]))->paths()->getData(), $trail);
		}

		$this->assertSame([], $this->calls);
	}//end testAMalformedRequestIsRefusedWithAReason()


	/**
	 * An unknown portal is a 404; a segment the portal lacks is a 400.
	 *
	 * @return void
	 */
	public function testTheServicesRefusalsKeepTheirReason(): void {
		$missing = $this->withParams(controller: $this->controller(error: 'unknown-portal'), params: ['portal' => 'open-breda', 'from' => '2026-09-01', 'to' => '2026-09-23'])->paths();
		$this->assertSame(Http::STATUS_NOT_FOUND, $missing->getStatus());
		$this->assertSame(['error' => 'unknown-portal'], $missing->getData());

		$segment = $this->withParams(controller: $this->controller(error: 'unknown-segment'), params: ['portal' => 'open-tilburg', 'from' => '2026-09-01', 'to' => '2026-09-23', 'segment' => 'gone'])->paths();
		$this->assertSame(Http::STATUS_BAD_REQUEST, $segment->getStatus());
		$this->assertSame(['error' => 'unknown-segment'], $segment->getData());
	}//end testTheServicesRefusalsKeepTheirReason()


	/**
	 * Admin-only by omission: no public or no-admin attribute, and the
	 * posture is declared where the route-auth gate reads it.
	 *
	 * @return void
	 */
	public function testThePathsStayAdminOnly(): void {
		$method = (new ReflectionClass(TrafficPathController::class))->getMethod('paths');

		$this->assertEmpty($method->getAttributes(PublicPage::class));
		$this->assertEmpty($method->getAttributes(NoAdminRequired::class));
		$this->assertMatchesRegularExpression('/@auth admin-only .{20,}/', (string)$method->getDocComment());
	}//end testThePathsStayAdminOnly()

	/**
	 * A request whose query fields are whatever the next paths call was given.
	 *
	 * @return IRequest
	 */
	private function request(): IRequest {
		$request = $this->createMock(IRequest::class);
		$request->method('getParam')->willReturnCallback(fn (string $key, mixed $default = null): mixed => ($this->params[$key] ?? $default));
		return $request;
	}//end request()

	/**
	 * Give the next paths call these query fields, as the route's request would.
	 *
	 * @param TrafficPathController $controller The controller to call.
	 * @param array<string, mixed>  $params     The query fields.
	 *
	 * @return TrafficPathController The same controller.
	 */
	private function withParams(TrafficPathController $controller, array $params): TrafficPathController {
		$this->params = $params;
		return $controller;
	}//end withParams()
}//end class
