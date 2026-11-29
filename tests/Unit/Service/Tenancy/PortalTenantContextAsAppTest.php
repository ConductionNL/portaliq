<?php

/**
 * A write runs for the portal's organisation with an app acting only when
 * OpenRegister offers it and the organisation resolves; otherwise nothing runs.
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Service\Tenancy
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @link https://conduction.nl
 *
 * @spec openspec/changes/submit-onto-a-closed-destination/specs/portal-intake-form/spec.md
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Tenancy;

use OCA\Portaliq\Service\PortalOrganisationConfigService;
use OCA\Portaliq\Service\Tenancy\CannotActAsApp;
use OCA\Portaliq\Service\Tenancy\PortalTenantContext;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\Log\NullLogger;
use RuntimeException;

/**
 * @covers \OCA\Portaliq\Service\Tenancy\PortalTenantContext
 */
class PortalTenantContextAsAppTest extends TestCase {

	private const OS = 'OCA\\OpenRegister\\Service\\ObjectService';

	public function testTheOperationRunsForTheOrganisationUuidWithTheAppActing(): void {
		$objectService = self::actingAsApp();
		$context       = $this->context(objectService: $objectService);

		$this->assertTrue($context->canActAsApp());
		$answer = $context->runAsAppFor(appId: 'portaliq', organisation: 'gemeente-a', operation: static fn (): array => ['reference' => 'R-1']);

		$this->assertSame(['reference' => 'R-1'], $answer);
		$this->assertSame([['portaliq', 'uuid-a']], $objectService->calls);
	}//end testTheOperationRunsForTheOrganisationUuidWithTheAppActing()

	public function testAnOpenRegisterWithoutTheAppPrincipalRunsNothing(): void {
		$context = $this->context(objectService: new class {
			public function runForOrganisation(string $organisationUuid, callable $operation): mixed {
				return $operation();
			}
		});
		$ran = false;

		$this->assertFalse($context->canActAsApp());
		try {
			$context->runAsAppFor(appId: 'portaliq', organisation: 'gemeente-a', operation: static function () use (&$ran): void {
				$ran = true;
			});
			$this->fail('expected CannotActAsApp');
		} catch (CannotActAsApp) {
			$this->assertFalse($ran);
		}
	}//end testAnOpenRegisterWithoutTheAppPrincipalRunsNothing()

	public function testAnOrganisationThatDoesNotResolveRunsNothing(): void {
		$objectService = self::actingAsApp();
		$context       = $this->context(objectService: $objectService);

		foreach (['unknown', ''] as $organisation) {
			try {
				$context->runAsAppFor(appId: 'portaliq', organisation: $organisation, operation: static fn (): bool => true);
				$this->fail('expected CannotActAsApp for "' . $organisation . '"');
			} catch (CannotActAsApp) {
				$this->assertSame([], $objectService->calls);
			}
		}
	}//end testAnOrganisationThatDoesNotResolveRunsNothing()

	/**
	 * An object service with OpenRegister's app-acting run, recording each call.
	 *
	 * @return object
	 */
	private static function actingAsApp(): object {
		return new class {
			public array $calls = [];

			public function runForOrganisationAsApp(string $appId, string $organisationUuid, callable $operation): mixed {
				$this->calls[] = [$appId, $organisationUuid];
				return $operation();
			}
		};
	}//end actingAsApp()

	/**
	 * The context over this object service and two known organisations.
	 *
	 * @param object $objectService The object service.
	 *
	 * @return PortalTenantContext
	 */
	private function context(object $objectService): PortalTenantContext {
		$organisations = $this->createMock(originalClassName: PortalOrganisationConfigService::class);
		$organisations->method('findOrganisationBySlug')->willReturnCallback(
			static fn (string $slug): ?array => ['gemeente-a' => ['uuid' => 'uuid-a']][$slug] ?? null
		);

		$container = $this->createMock(originalClassName: ContainerInterface::class);
		$container->method('get')->willReturnCallback(
			static function (string $id) use ($objectService, $organisations): object {
				return match ($id) {
					self::OS => $objectService,
					PortalOrganisationConfigService::class => $organisations,
					default => throw new RuntimeException('no service: ' . $id),
				};
			}
		);

		return new PortalTenantContext(container: $container, logger: new NullLogger());
	}//end context()
}//end class
