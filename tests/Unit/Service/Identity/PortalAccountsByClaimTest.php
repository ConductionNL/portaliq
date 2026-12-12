<?php

/**
 * Portaliq Portal Accounts By Claim Test
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Service\Identity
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

namespace OCA\Portaliq\Tests\Unit\Service\Identity;

use JsonSerializable;
use OCA\Portaliq\Service\Identity\PortalAccountsByClaim;
use OCA\Portaliq\Tests\Doubles\TenantHarness;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use RuntimeException;

/**
 * Only active accounts that hold the claim are listed; a listing that cannot
 * be read lists nobody.
 *
 * @covers \OCA\Portaliq\Service\Identity\PortalAccountsByClaim
 * @uses   \OCA\Portaliq\Service\Tenancy\PortalTenantContext
 * @uses   \OCA\Portaliq\Service\Tenancy\OrganisationScopedObjectService
 * @uses   \OCA\Portaliq\Service\Tenancy\ActsForTheOrganisation
 * @uses   \OCA\Portaliq\Service\Tenancy\ClaimScopeCheck
 * @uses   \OCA\Portaliq\Event\PortalClaimScopeEvent
 */
class PortalAccountsByClaimTest extends TestCase {
	use TenantHarness;

	public function testAnEmptyAddressListsNobody(): void {
		$container = $this->createMock(ContainerInterface::class);
		$container->expects($this->never())->method('get');
		$accounts = new PortalAccountsByClaim(container: $container, logger: new NullLogger());

		$this->assertSame([], $accounts->find(appId: '', claim: 'guardianRef', value: 'g-1'));
		$this->assertSame([], $accounts->find(appId: 'learniq', claim: '', value: 'g-1'));
		$this->assertSame([], $accounts->find(appId: 'learniq', claim: 'guardianRef', value: ''));
	}//end testAnEmptyAddressListsNobody()

	public function testWithoutOpenRegisterNobodyIsListed(): void {
		$container = $this->createMock(ContainerInterface::class);
		$container->method('get')->willThrowException(new RuntimeException('no OpenRegister'));

		$accounts = new PortalAccountsByClaim(container: $container, logger: new NullLogger());

		$this->assertSame([], $accounts->find(appId: 'learniq', claim: 'guardianRef', value: 'g-1'));
	}//end testWithoutOpenRegisterNobodyIsListed()

	public function testAFailedOrOddReadListsNobody(): void {
		$throwing = $this->objectService(rows: static fn () => throw new RuntimeException('db down'));
		$logger   = $this->createMock(LoggerInterface::class);
		$logger->expects($this->once())->method('warning')->with('Portaliq: account listing by claim failed', ['reason' => 'db down']);
		$this->assertSame([], (new PortalAccountsByClaim(container: $this->tenantContainer(objectService: $throwing), logger: $logger))->find(appId: 'learniq', claim: 'guardianRef', value: 'g-1'));

		$odd = $this->objectService(rows: static fn () => 'not rows');
		$this->assertSame([], (new PortalAccountsByClaim(container: $this->tenantContainer(objectService: $odd), logger: new NullLogger()))->find(appId: 'learniq', claim: 'guardianRef', value: 'g-1'));
	}//end testAFailedOrOddReadListsNobody()

	public function testOnlyActiveAccountsWithASubjectAndClaimsAreListed(): void {
		$entity = new class implements JsonSerializable {
			public function jsonSerialize(): array {
				return ['id' => 'acc-entity', 'subjectRef' => 's2', 'status' => 'active', 'claims' => ['learniq' => ['guardianRef' => 'g-1']]];
			}
		};
		$rows   = [
			['id' => 'acc-1', 'subjectRef' => 's1', 'status' => 'active', 'claims' => ['learniq' => ['guardianRef' => 'g-1']]],
			$entity,
			['id' => 'acc-blocked', 'subjectRef' => 's3', 'status' => 'blocked', 'claims' => ['learniq' => ['guardianRef' => 'g-1']]],
			['id' => 'acc-nobody', 'subjectRef' => '', 'status' => 'active', 'claims' => ['learniq' => ['guardianRef' => 'g-1']]],
			['id' => 'acc-noclaims', 'subjectRef' => 's4', 'status' => 'active', 'claims' => 'g-1'],
			['id' => 'acc-other', 'subjectRef' => 's5', 'status' => 'active', 'claims' => ['learniq' => ['guardianRef' => 'g-2']]],
			'junk',
		];
		$accounts = new PortalAccountsByClaim(container: $this->tenantContainer(objectService: $this->objectService(rows: static fn () => $rows)), logger: new NullLogger());

		$this->assertSame(['acc-1', 'acc-entity'], array_column($accounts->find(appId: 'learniq', claim: 'guardianRef', value: 'g-1'), 'id'));
		$this->assertSame(['acc-other'], array_column($accounts->find(appId: 'learniq', claim: 'guardianRef', value: 'g-2'), 'id'));
	}//end testOnlyActiveAccountsWithASubjectAndClaimsAreListed()

	/**
	 * An ObjectService whose findAll answers what the callable gives.
	 *
	 * @param callable $rows Gives findAll's answer.
	 *
	 * @return object
	 */
	private function objectService(callable $rows): object {
		return new class ($rows) {
			public function __construct(private $rows) {
			}

			public function setRegister(mixed $register): static {
				return $this;
			}

			public function setSchema(mixed $schema): static {
				return $this;
			}

			public function findAll(array $config = [], bool $_rbac = true, bool $_multitenancy = true): mixed {
				return ($this->rows)();
			}
		};
	}//end objectService()
}//end class
