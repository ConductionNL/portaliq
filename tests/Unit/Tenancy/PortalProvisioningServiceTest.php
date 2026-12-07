<?php

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Tenancy;

use OCA\Portaliq\Command\PortalProvision;
use OCA\Portaliq\Service\ExampleSite\ExampleSiteStore;
use OCA\Portaliq\Service\PortalOrganisationConfigService;
use OCA\Portaliq\Service\Tenancy\PortalProvisioningService;
use OCA\Portaliq\Service\Tenancy\PortalTenantContext;
use OCA\Portaliq\Tests\Doubles\ActingObjectService;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\Log\NullLogger;
use RuntimeException;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;

/**
 * operate-portals-per-organisation REQ-OPO-004: a draft portal in one step, and
 * a slug or host another portal holds is refused before anything is written.
 *
 * @spec openspec/changes/archive/2026-11-29-operate-portals-per-organisation/tasks.md#t06
 */
class PortalProvisioningServiceTest extends TestCase {

	/**
	 * What was written, in order.
	 *
	 * @var array<int, array{schema: string, data: array<string, mixed>}>
	 */
	private array $written = [];

	private MockObject $store;

	/**
	 * A service over a store holding some portals.
	 *
	 * @param array<int, array<string, mixed>> $portals The portals already there.
	 * @param bool $available Whether OpenRegister is there.
	 *
	 * @return PortalProvisioningService
	 */
	private function service(array $portals=[], bool $available=true): PortalProvisioningService {
		$this->written = [];
		$this->store   = $this->createMock(ExampleSiteStore::class);
		$this->store->method('available')->willReturn($available);
		$this->store->method('find')->willReturn($portals);
		$this->store->method('create')->willReturnCallback(
			function (string $schema, array $data): string {
				$this->written[] = ['schema' => $schema, 'data' => $data];
				return 'id-'.count($this->written);
			}
		);

		return new PortalProvisioningService(store: $this->store, tenant: $this->tenant());
	}

	private function zeist(): array {
		return ['org-b', 'zeist', 'Gemeente Zeist', 'mijn.zeist.example'];
	}

	public function testSlugTakenIsRefused(): void {
		$service = $this->service([['slug' => 'zeist', 'organisation' => 'org-a']]);

		$result = $service->provision(...$this->zeist());

		$this->assertSame(PortalProvisioningService::SLUG_TAKEN, $result['status']);
		$this->assertSame([], $this->written);

	}//end testSlugTakenIsRefused()

	public function testHostTakenIsRefused(): void {
		$service = $this->service([['slug' => 'other', 'organisation' => 'org-c', 'domains' => [['hostname' => 'MIJN.zeist.example', 'verified' => false]]]]);

		$result = $service->provision(...$this->zeist());

		$this->assertSame(PortalProvisioningService::HOST_TAKEN, $result['status'], 'whichever organisation holds it, however it is spelled');
		$this->assertSame([], $this->written);

	}//end testHostTakenIsRefused()

	public function testProvisionedPortalIsDraft(): void {
		$service = $this->service([['slug' => 'a', 'organisation' => 'org-a', 'domains' => [['hostname' => 'mijn.a.example']]]]);

		$result = $service->provision(...$this->zeist());

		$this->assertSame(PortalProvisioningService::CREATED, $result['status']);
		$portal = $this->written[0]['data'];
		$this->assertSame('portal', $this->written[0]['schema']);
		$this->assertSame('draft', $portal['status']);
		$this->assertSame('org-b', $portal['organisation']);
		$this->assertSame(['public'], $portal['authentication']['modes']);
		$this->assertSame('mijn.zeist.example', $portal['domains'][0]['hostname']);
		$this->assertFalse($portal['domains'][0]['verified']);
		$this->assertSame(['portal', 'menu', 'page'], array_column($this->written, 'schema'));
		$this->assertSame('zeist', $this->written[1]['data']['portal']);
		$this->assertSame('/', $this->written[2]['data']['route']);
		$this->assertSame('_portaliq-verify.mijn.zeist.example', $result['dns']['name']);
		$this->assertSame($portal['domains'][0]['verificationToken'], $result['dns']['value']);

	}//end testProvisionedPortalIsDraft()

	public function testInvalidInputAndAMissingStoreWriteNothing(): void {
		foreach ([['', 'zeist', 'T', 'mijn.zeist.example'], ['o', 'Bad Slug', 'T', 'mijn.zeist.example'], ['o', 'zeist', '', 'mijn.zeist.example'], ['o', 'zeist', 'T', 'https://zeist.example'], ['o', 'zeist', 'T', 'zeist.example:8080'], ['o', 'zeist', 'T', 'localhost']] as $args) {
			$result = $this->service()->provision(...$args);
			$this->assertSame(PortalProvisioningService::INVALID, $result['status'], json_encode($args));
			$this->assertSame([], $this->written);
		}

		$this->assertSame(PortalProvisioningService::UNAVAILABLE, $this->service(available: false)->provision(...$this->zeist())['status']);
		$this->assertSame([], $this->written);

	}//end testInvalidInputAndAMissingStoreWriteNothing()

	public function testACreateThatFailsStopsBeforeTheMenuAndPage(): void {
		$service = $this->service();
		$store   = $this->createMock(ExampleSiteStore::class);
		$store->method('available')->willReturn(true);
		$store->method('find')->willReturn([]);
		$store->expects($this->once())->method('create')->willReturn(null);

		$service = new PortalProvisioningService(store: $store, tenant: $this->tenant());

		$this->assertSame(expected: PortalProvisioningService::FAILED, actual: $service->provision(...$this->zeist())['status']);

	}//end testACreateThatFailsStopsBeforeTheMenuAndPage()

	public function testTheCommandPrintsTheDnsRecordOrTheRefusal(): void {
		$command = new PortalProvision($this->service());
		$output  = new BufferedOutput();
		$code    = $command->run(new ArrayInput(['organisation' => 'org-b', 'slug' => 'zeist', 'title' => 'Gemeente Zeist', 'host' => 'mijn.zeist.example']), $output);

		$this->assertSame(0, $code);
		$this->assertStringContainsString('_portaliq-verify.mijn.zeist.example', $output->fetch());

		$taken   = new PortalProvision($this->service([['slug' => 'x', 'domains' => [['hostname' => 'mijn.zeist.example']]]]));
		$output  = new BufferedOutput();
		$refused = $taken->run(new ArrayInput(['organisation' => 'org-c', 'slug' => 'zeist2', 'title' => 'Zeist', 'host' => 'mijn.zeist.example']), $output);

		$this->assertSame(1, $refused);
		$this->assertStringContainsString('This web address is already used by another portal.', $output->fetch());
		$this->assertSame([], $this->written);

	}//end testTheCommandPrintsTheDnsRecordOrTheRefusal()

	/**
	 * Every input is refused or written exactly as recorded, with the token
	 * of the DNS record the one the domain carries.
	 *
	 * @return void
	 */
	public function testEveryProvisionIsAsRecorded(): void {
		$refusals = [
			[['', 'zeist', 'Zeist', 'mijn.zeist.example'], PortalProvisioningService::INVALID],
			[['org', 'zeist', '  ', 'mijn.zeist.example'], PortalProvisioningService::INVALID],
			[['org', 'Zeist', 'Zeist', 'mijn.zeist.example'], PortalProvisioningService::INVALID],
			[['org', 'z', 'Zeist', 'mijn.zeist.example'], PortalProvisioningService::INVALID],
			[['org', '-zeist', 'Zeist', 'mijn.zeist.example'], PortalProvisioningService::INVALID],
			[['org', 'zeist', 'Zeist', 'localhost'], PortalProvisioningService::INVALID],
			[['org', 'zeist', 'Zeist', 'https://mijn.zeist.example'], PortalProvisioningService::INVALID],
			[['org', 'zeist', 'Zeist', 'mijn.zeist.example:8080'], PortalProvisioningService::INVALID],
		];
		foreach ($refusals as [$input, $status]) {
			$this->assertSame(['status' => $status, 'dns' => null], $this->service()->provision(...$input));
			$this->assertSame([], $this->written);
		}

		$taken = [['slug' => 'other', 'domains' => 'not a list'], ['slug' => 'zeist', 'domains' => [['hostname' => 'mijn.zeist.example']]]];
		$this->assertSame(['status' => PortalProvisioningService::HOST_TAKEN, 'dns' => null], $this->service(portals: [['slug' => 'x', 'domains' => [['hostname' => 'MIJN.ZEIST.EXAMPLE']]], $taken[1]])->provision('org', 'zeist', 'Zeist', 'mijn.zeist.example'));
		$this->assertSame(['status' => PortalProvisioningService::SLUG_TAKEN, 'dns' => null], $this->service(portals: $taken)->provision('org', 'zeist', 'Zeist', 'other.example'));
		$this->assertSame(['status' => PortalProvisioningService::UNAVAILABLE, 'dns' => null], $this->service(portals: $taken, available: false)->provision('org', 'zeist', 'Zeist', 'mijn.zeist.example'));

		$result = $this->service(portals: [['slug' => 'other', 'domains' => [[], ['hostname' => 'b.example']]]])->provision(' org ', ' zeist ', ' Zeist ', ' Mijn.Zeist.Example ');
		$this->assertSame(PortalProvisioningService::CREATED, $result['status']);
		$token = $result['dns']['value'];
		$this->assertMatchesRegularExpression('/^portaliq-site-verification=[0-9a-f]{32}$/', $token);
		$this->assertSame(\OCA\Portaliq\Service\Cms\PortalDomainVerifier::PREFIX . 'mijn.zeist.example', $result['dns']['name']);
		$this->assertSame(
			[
				[
					'schema' => 'portal',
					'data' => [
						'title' => 'Zeist',
						'slug' => 'zeist',
						'status' => 'draft',
						'kind' => 'site',
						'organisation' => 'org',
						'domains' => [['hostname' => 'mijn.zeist.example', 'verified' => false, 'verificationToken' => $token]],
						'authentication' => ['modes' => ['public']],
						'locales' => ['nl'],
					],
				],
				['schema' => 'menu', 'data' => ['title' => 'Hoofdmenu', 'position' => 0, 'items' => [], 'portal' => 'zeist']],
				[
					'schema' => 'page',
					'data' => ['title' => 'Zeist', 'route' => '/', 'status' => 'published', 'locale' => 'nl', 'body' => ['type' => 'grid', 'widgets' => []], 'portal' => 'zeist'],
				],
			],
			$this->written
		);
	}//end testEveryProvisionIsAsRecorded()
	/**
	 * The portal, its menu and its home page are written for the portal's
	 * organisation, so its own editors may change them.
	 *
	 * @return void
	 */
	public function testThePortalsRowsAreWrittenForItsOrganisation(): void {
		$acting = new ActingObjectService();
		$seen   = [];
		$store  = $this->createMock(originalClassName: ExampleSiteStore::class);
		$store->method('available')->willReturn(true);
		$store->method('find')->willReturn([]);
		$store->method('create')->willReturnCallback(
			static function (string $schema) use ($acting, &$seen): string {
				$seen[] = [$schema, $acting->actingFor];
				return $schema.'-id';
			}
		);
		$service = new PortalProvisioningService(store: $store, tenant: $this->tenant(objectService: $acting));

		$service->provision(organisation: 'zuiddrecht', slug: 'woo', title: 'Woo', host: 'woo.zuiddrecht.example');

		$this->assertSame(
			expected: [['portal', 'uuid-zuiddrecht'], ['menu', 'uuid-zuiddrecht'], ['page', 'uuid-zuiddrecht']],
			actual: $seen
		);
	}//end testThePortalsRowsAreWrittenForItsOrganisation()

	/**
	 * An organisation that does not resolve still gets its portal, written as before.
	 *
	 * @return void
	 */
	public function testAnOrganisationThatDoesNotResolveIsWrittenAsBefore(): void {
		$acting = new ActingObjectService();
		$seen   = [];
		$store  = $this->createMock(originalClassName: ExampleSiteStore::class);
		$store->method('available')->willReturn(true);
		$store->method('find')->willReturn([]);
		$store->method('create')->willReturnCallback(
			static function (string $schema) use ($acting, &$seen): string {
				$seen[] = [$schema, $acting->actingFor];
				return $schema.'-id';
			}
		);
		$service = new PortalProvisioningService(store: $store, tenant: $this->tenant(objectService: $acting));

		$service->provision(organisation: 'elders', slug: 'elders', title: 'Elders', host: 'elders.example');

		$this->assertSame(expected: [['portal', null], ['menu', null], ['page', null]], actual: $seen);
	}//end testAnOrganisationThatDoesNotResolveIsWrittenAsBefore()

	/**
	 * The tenant context: over an object service that acts for organisations,
	 * where only `zuiddrecht` resolves; without one, it runs every write as is.
	 *
	 * @param object|null $objectService The object service, or null for none.
	 *
	 * @return PortalTenantContext
	 */
	private function tenant(?object $objectService = null): PortalTenantContext {
		$organisations = $this->createMock(originalClassName: PortalOrganisationConfigService::class);
		$organisations->method('findOrganisationBySlug')->willReturnCallback(
			static function (string $slug): ?array {
				if ($slug !== 'zuiddrecht') {
					return null;
				}

				return ['uuid' => 'uuid-zuiddrecht', 'name' => 'Zuiddrecht'];
			}
		);

		$container = $this->createMock(originalClassName: ContainerInterface::class);
		$container->method('get')->willReturnCallback(
			static function (string $id) use ($objectService, $organisations): object {
				if ($id === PortalOrganisationConfigService::class) {
					return $organisations;
				}

				if ($objectService !== null && $id === 'OCA\\OpenRegister\\Service\\ObjectService') {
					return $objectService;
				}

				throw new RuntimeException(message: 'no service: '.$id);
			}
		);

		return new PortalTenantContext(container: $container, logger: new NullLogger());
	}//end tenant()
}//end class
