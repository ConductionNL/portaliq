<?php

/**
 * Tests for RemoteFormDestinationsController
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Controller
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

namespace OCA\Portaliq\Tests\Unit\Controller;

use OCA\Portaliq\Controller\RemoteFormDestinationsController;
use OCA\Portaliq\Service\Intake\RemoteFormDestinations;
use OCP\IAppConfig;
use OCP\IRequest;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

/**
 * The administrator reads and stores the allowlist; invalid entries store nothing.
 */
class RemoteFormDestinationsControllerTest extends TestCase {

	public function testIndexAnswersTheStoredAllowlist(): void {
		$config = $this->createMock(IAppConfig::class);
		$config->method('getValueString')->willReturn('{"conduction":"https://cloud.conduction.nl"}');

		$response = $this->controller(params: [], config: $config)->index();

		$this->assertSame(200, $response->getStatus());
		$this->assertEquals((object)['conduction' => 'https://cloud.conduction.nl'], $response->getData()['remotes']);
	}//end testIndexAnswersTheStoredAllowlist()

	public function testUpdateStoresAValidAllowlist(): void {
		$config = $this->createMock(IAppConfig::class);
		$config->expects($this->once())->method('setValueString')->with('portaliq', RemoteFormDestinations::KEY, '{"conduction":"https://cloud.conduction.nl"}');

		$response = $this->controller(params: ['remotes' => ['conduction' => 'https://cloud.conduction.nl/']], config: $config)->update();

		$this->assertSame(200, $response->getStatus());
	}//end testUpdateStoresAValidAllowlist()

	public function testUpdateRefusesAnEntryThatIsNotHttpsAndStoresNothing(): void {
		$config = $this->createMock(IAppConfig::class);
		$config->expects($this->never())->method('setValueString');

		$response = $this->controller(
			params: ['remotes' => ['conduction' => 'https://cloud.conduction.nl', 'plain' => 'http://example.org']],
			config: $config
		)->update();

		$this->assertSame(422, $response->getStatus());
		$this->assertSame(['plain'], $response->getData()['refused']);
	}//end testUpdateRefusesAnEntryThatIsNotHttpsAndStoresNothing()

	public function testUpdateRefusesABodyWithoutRemotes(): void {
		$config = $this->createMock(IAppConfig::class);
		$config->expects($this->never())->method('setValueString');

		$this->assertSame(422, $this->controller(params: ['remotes' => 'x'], config: $config)->update()->getStatus());
	}//end testUpdateRefusesABodyWithoutRemotes()

	public function testBothMethodsAreForAdministratorsOnly(): void {
		foreach (['index', 'update'] as $method) {
			$attributes = (new ReflectionMethod(RemoteFormDestinationsController::class, $method))->getAttributes();
			$names      = array_map(static fn ($attribute): string => $attribute->getName(), $attributes);
			$this->assertNotContains('OCP\AppFramework\Http\Attribute\NoAdminRequired', $names);
			$this->assertNotContains('OCP\AppFramework\Http\Attribute\PublicPage', $names);
		}
	}//end testBothMethodsAreForAdministratorsOnly()

	/**
	 * A controller over a request with these parameters.
	 *
	 * @param array<string, mixed> $params The request parameters.
	 * @param IAppConfig           $config The app config.
	 *
	 * @return RemoteFormDestinationsController
	 */
	private function controller(array $params, IAppConfig $config): RemoteFormDestinationsController {
		$request = $this->createMock(IRequest::class);
		$request->method('getParam')->willReturnCallback(static fn (string $key, mixed $default = null): mixed => ($params[$key] ?? $default));

		return new RemoteFormDestinationsController(request: $request, remotes: new RemoteFormDestinations(appConfig: $config));
	}//end controller()
}//end class
