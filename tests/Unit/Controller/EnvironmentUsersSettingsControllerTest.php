<?php

/**
 * Environment Users Settings Controller Test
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

use OCA\Portaliq\Controller\EnvironmentUsersSettingsController;
use OCA\Portaliq\Service\EnvironmentUsersSettings;
use OCP\IRequest;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

/**
 * The staff settings over HTTP: read, write, 400 on a refused field, and admin-only.
 */
class EnvironmentUsersSettingsControllerTest extends TestCase {
	public function testIndexAnswersTheSettings(): void {
		$settings = $this->createMock(EnvironmentUsersSettings::class);
		$settings->method('read')->willReturn(['brokerUrl' => 'https://broker.example', 'tokenSet' => true]);

		$response = (new EnvironmentUsersSettingsController($this->createMock(IRequest::class), $settings))->index();

		$this->assertSame(200, $response->getStatus());
		$this->assertSame(['brokerUrl' => 'https://broker.example', 'tokenSet' => true], $response->getData());
	}

	public function testUpdateStoresAndAnswersWhatIsStored(): void {
		$request = $this->createMock(IRequest::class);
		$request->method('getParams')->willReturn(['timeout' => 15]);
		$settings = $this->createMock(EnvironmentUsersSettings::class);
		$settings->expects($this->once())->method('write')->with(['timeout' => 15])->willReturn([]);
		$settings->method('read')->willReturn(['timeout' => 15]);

		$response = (new EnvironmentUsersSettingsController($request, $settings))->update();

		$this->assertSame(200, $response->getStatus());
		$this->assertSame(['timeout' => 15], $response->getData());
	}

	public function testUpdateAnswers400NamingTheRefusedFields(): void {
		$request = $this->createMock(IRequest::class);
		$request->method('getParams')->willReturn(['brokerUrl' => 'ftp://x']);
		$settings = $this->createMock(EnvironmentUsersSettings::class);
		$settings->method('write')->willReturn(['brokerUrl']);
		$settings->expects($this->never())->method('read');

		$response = (new EnvironmentUsersSettingsController($request, $settings))->update();

		$this->assertSame(400, $response->getStatus());
		$this->assertSame(['refused' => ['brokerUrl']], $response->getData());
	}

	public function testNeitherMethodOptsOutOfTheAdministratorCheck(): void {
		foreach (['index', 'update'] as $method) {
			$reflection = new ReflectionMethod(EnvironmentUsersSettingsController::class, $method);
			$names      = array_map(static fn ($attribute): string => $attribute->getName(), $reflection->getAttributes());
			$this->assertSame([], array_values(array_filter($names, static fn (string $name): bool => str_contains($name, 'NoAdminRequired') || str_contains($name, 'PublicPage'))));
			$this->assertStringNotContainsString('@NoAdminRequired', (string) $reflection->getDocComment());
		}
	}
}
