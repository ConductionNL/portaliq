<?php

/**
 * A provisioned portal's rows belong to the portal's organisation, so that
 * organisation's own editors can change its pages, whoever provisioned it.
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
 * @spec openspec/changes/archive/2026-11-29-operate-portals-per-organisation/tasks.md#t06
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Tenancy;

use OCA\Portaliq\Service\ExampleSite\ExampleSiteStore;
use OCA\Portaliq\Service\PortalOrganisationConfigService;
use OCA\Portaliq\Service\Tenancy\PortalProvisioningService;
use OCA\Portaliq\Service\Tenancy\PortalTenantContext;
use OCA\Portaliq\Tests\Doubles\ActingObjectService;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\Log\NullLogger;
use RuntimeException;

/**
 * @covers \OCA\Portaliq\Service\Tenancy\PortalProvisioningService
 * @covers \OCA\Portaliq\Service\Tenancy\PortalTenantContext
 */
class PortalProvisioningServiceTest extends TestCase {

	private const OS = 'OCA\\OpenRegister\\Service\\ObjectService';

	/**
	 * Each row written, as [schema, the organisation the write acted for].
	 *
	 * @var array<int, array{0: string, 1: string|null}>
	 */
	private array $writes = [];

	/**
	 * The portal, its menu and its home page are written for the portal's organisation.
	 *
	 * @return void
	 */
	public function testThePortalsRowsAreWrittenForItsOrganisation(): void {
		$result = $this->service()->provision(organisation: 'zuiddrecht', slug: 'woo', title: 'Woo', host: 'woo.zuiddrecht.example');

		$this->assertSame(expected: PortalProvisioningService::CREATED, actual: $result['status']);
		$this->assertSame(
			expected: [['portal', 'uuid-zuiddrecht'], ['menu', 'uuid-zuiddrecht'], ['page', 'uuid-zuiddrecht']],
			actual: $this->writes
		);
	}//end testThePortalsRowsAreWrittenForItsOrganisation()

	/**
	 * An organisation that does not resolve still gets its portal, written as before.
	 *
	 * @return void
	 */
	public function testAnOrganisationThatDoesNotResolveIsWrittenAsBefore(): void {
		$result = $this->service()->provision(organisation: 'elders', slug: 'elders', title: 'Elders', host: 'elders.example');

		$this->assertSame(expected: PortalProvisioningService::CREATED, actual: $result['status']);
		$this->assertSame(expected: [['portal', null], ['menu', null], ['page', null]], actual: $this->writes);
	}//end testAnOrganisationThatDoesNotResolveIsWrittenAsBefore()

	/**
	 * A portal row that is refused writes no menu and no home page.
	 *
	 * @return void
	 */
	public function testARefusedPortalWritesNothingElse(): void {
		$result = $this->service(failPortal: true)->provision(organisation: 'zuiddrecht', slug: 'woo', title: 'Woo', host: 'woo.zuiddrecht.example');

		$this->assertSame(expected: PortalProvisioningService::FAILED, actual: $result['status']);
		$this->assertSame(expected: [['portal', 'uuid-zuiddrecht']], actual: $this->writes);
	}//end testARefusedPortalWritesNothingElse()

	/**
	 * The service over a store that records each write with the organisation it acted for.
	 *
	 * @param bool $failPortal Whether the portal row is refused.
	 *
	 * @return PortalProvisioningService
	 */
	private function service(bool $failPortal = false): PortalProvisioningService {
		$objectService = new ActingObjectService();

		$store = $this->createMock(originalClassName: ExampleSiteStore::class);
		$store->method('available')->willReturn(true);
		$store->method('find')->willReturn([]);
		$store->method('create')->willReturnCallback(
			function (string $schema, array $data) use ($objectService, $failPortal): ?string {
				$this->writes[] = [$schema, $objectService->actingFor];
				if ($failPortal === true && $schema === 'portal') {
					return null;
				}

				return $schema.'-id';
			}
		);

		$organisations = $this->createMock(originalClassName: PortalOrganisationConfigService::class);
		$organisations->method('findOrganisationBySlug')->willReturnCallback(
			static fn (string $slug): ?array => $slug === 'zuiddrecht' ? ['uuid' => 'uuid-zuiddrecht', 'name' => 'Zuiddrecht'] : null
		);

		$container = $this->createMock(originalClassName: ContainerInterface::class);
		$container->method('get')->willReturnCallback(
			static function (string $id) use ($objectService, $organisations): object {
				if ($id === self::OS) {
					return $objectService;
				}

				if ($id === PortalOrganisationConfigService::class) {
					return $organisations;
				}

				throw new RuntimeException(message: 'no service: '.$id);
			}
		);

		return new PortalProvisioningService(
			store: $store,
			tenant: new PortalTenantContext(container: $container, logger: new NullLogger())
		);
	}//end service()
}//end class
