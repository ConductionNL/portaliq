<?php

/**
 * PortalRegisteredDetailsService without OpenRegister installed: the linked
 * record of an account without a registration identifier, the direct BSN and
 * KvK lookups' refusals, and the count of residents, with plain provider
 * doubles that answer the methods the service calls by name.
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Identity;

use DateTimeImmutable;
use OCA\Portaliq\Service\ContainerService;
use OCA\Portaliq\Service\Identity\LinkedRecord;
use OCA\Portaliq\Service\Identity\PortalAccountLookup;
use OCA\Portaliq\Service\Identity\PortalRegisteredDetailsService;
use OCA\Portaliq\Service\Identity\RegisteredDetailsShape;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use RuntimeException;

/**
 * @covers \OCA\Portaliq\Service\Identity\PortalRegisteredDetailsService
 * @uses \OCA\Portaliq\Service\Identity\LinkedRecord
 * @uses \OCA\Portaliq\Service\ContainerService
 * @uses \OCA\Portaliq\Service\Identity\RegisteredDetailsShape
 */
#[CoversClass(PortalRegisteredDetailsService::class)]
#[UsesClass(LinkedRecord::class)]
#[UsesClass(ContainerService::class)]
#[UsesClass(RegisteredDetailsShape::class)]
final class PortalRegisteredDetailsLinkedAndCountTest extends TestCase {
	private const BRP = 'OCA\\OpenRegister\\Service\\Integration\\Providers\\BrpPersonProvider';

	private const OBJECTS = 'OCA\\OpenRegister\\Service\\ObjectService';

	private const BSN = '999993653';

	/**
	 * Everything the logger was told.
	 *
	 * @var array<int, array{message: string, context: array<string, mixed>}>
	 */
	private array $logged = [];

	/**
	 * An account without an identifier and without a link has nothing to show.
	 *
	 * @return void
	 */
	public function testAnAccountWithoutIdentifierOrLinkHasNone(): void {
		$result = $this->service(['identityType' => 'generic', 'identityRef' => 'x', 'claims' => ['app' => ['objectRegister' => 'r']]], [])->forSubject('s');

		$this->assertSame(['available' => false, 'reason' => 'no_registration_identifier'], $result);
	}//end testAnAccountWithoutIdentifierOrLinkHasNone()

	/**
	 * An account linked to an object sees that object as its record.
	 *
	 * @return void
	 */
	public function testAnAccountLinkedToAnObjectSeesThatObject(): void {
		$entity  = new class {
			/**
			 * @return array<string, mixed>
			 */
			public function getObject(): array {
				return ['name' => 'Bakkerij Jansen', '@self' => ['id' => 'o-1']];
			}

			/**
			 * @return DateTimeImmutable
			 */
			public function getUpdated(): DateTimeImmutable {
				return new DateTimeImmutable('2026-12-01T10:00:00+00:00');
			}
		};
		$objects = new class ($entity) {
			/**
			 * The find calls.
			 *
			 * @var array<int, array<string, mixed>>
			 */
			public array $calls = [];

			/**
			 * @param object $entity The entity to answer.
			 */
			public function __construct(private object $entity) {
			}

			/**
			 * @param string $id            The id.
			 * @param object $options       The options.
			 * @param bool   $_rbac         RBAC.
			 * @param bool   $_multitenancy Multitenancy.
			 *
			 * @return object
			 */
			public function find(string $id, object $options, bool $_rbac = true, bool $_multitenancy = true): object {
				$this->calls[] = ['id' => $id, 'rbac' => $_rbac];
				return $this->entity;
			}
		};

		$account = ['identityType' => 'generic', 'claims' => ['crm' => ['objectRegister' => 'crm', 'objectSchema' => 'company', 'objectId' => 'o-1']]];
		$result  = $this->service($account, [self::OBJECTS => $objects])->forSubject('s');

		$this->assertSame(
			['available' => true, 'kind' => 'record', 'record' => ['name' => 'Bakkerij Jansen', '_updated' => '2026-12-01T10:00:00+00:00']],
			$result
		);
		$this->assertSame([['id' => 'o-1', 'rbac' => false]], $objects->calls);
	}//end testAnAccountLinkedToAnObjectSeesThatObject()

	/**
	 * A linked object that cannot be read is not found, and the log names only the schema.
	 *
	 * @return void
	 */
	public function testALinkedObjectThatCannotBeReadIsNotFound(): void {
		$account = ['identityType' => 'generic', 'claims' => ['crm' => ['objectRegister' => 'crm', 'objectSchema' => 'company', 'objectId' => 'o-1']]];
		$result  = $this->service($account, [])->forSubject('s');

		$this->assertSame(['available' => false, 'reason' => 'not_found'], $result);
		$this->assertSame([['message' => 'Portaliq: the record an account is linked to cannot be read', 'context' => ['schema' => 'company']]], $this->logged);
	}//end testALinkedObjectThatCannotBeReadIsNotFound()

	/**
	 * A direct lookup of something that is no BSN or KvK number is refused without asking.
	 *
	 * @return void
	 */
	public function testADirectLookupOfAnInvalidIdentifierIsRefused(): void {
		$service = $this->service(null, []);

		$this->assertSame(['available' => false, 'reason' => 'no_registration_identifier'], $service->forBsn('123456789'));
		$this->assertSame(['available' => false, 'reason' => 'no_registration_identifier'], $service->forBsn('000000000'));
		$this->assertSame(['available' => false, 'reason' => 'no_registration_identifier'], $service->forKvkNumber('1234567'));
		$this->assertSame([], $this->logged, 'no provider was asked');
	}//end testADirectLookupOfAnInvalidIdentifierIsRefused()

	/**
	 * A direct KvK lookup of a number the source does not know is not found.
	 *
	 * @return void
	 */
	public function testADirectKvkLookupOfAnUnknownNumberIsNotFound(): void {
		$kvk = new class {
			/**
			 * @param string $number The KvK number.
			 *
			 * @return array<string, mixed>
			 */
			public function lookupByKvkNumber(string $number): array {
				return ['results' => [['kvkNummer' => '87654321'], 'noise']];
			}
		};

		$result = $this->service(null, ['OCA\\OpenRegister\\Service\\Integration\\Providers\\KvkProvider' => $kvk])->forKvkNumber('12345678');

		$this->assertSame(['available' => false, 'reason' => 'not_found'], $result);
	}//end testADirectKvkLookupOfAnUnknownNumberIsNotFound()

	/**
	 * A direct BSN lookup reads the person and counts the residents at the address.
	 *
	 * @return void
	 */
	public function testADirectBsnLookupCountsTheResidents(): void {
		$brp = $this->brp(['total' => 3]);

		$result = $this->service(null, [self::BRP => $brp])->forBsn(self::BSN);

		$this->assertTrue($result['available']);
		$this->assertSame('person', $result['kind']);
		$this->assertSame(3, $result['person']['residentsAtAddress']);
		$this->assertSame(['0344010000012345'], $brp->counted);
		$this->assertSame([], $this->logged);
	}//end testADirectBsnLookupCountsTheResidents()

	/**
	 * The address object nested under verblijfadres is counted too.
	 *
	 * @return void
	 */
	public function testTheNestedAddressObjectIsCounted(): void {
		$brp = $this->brp(['total' => 0], ['verblijfadres' => ['adresseerbaarObjectIdentificatie' => '0344010000099999']]);

		$result = $this->service(null, [self::BRP => $brp])->forBsn(self::BSN);

		$this->assertSame(0, $result['person']['residentsAtAddress']);
		$this->assertSame(['0344010000099999'], $brp->counted);
	}//end testTheNestedAddressObjectIsCounted()

	/**
	 * No count is claimed when the source refuses, gives a negative or no number.
	 *
	 * @return void
	 */
	public function testNoCountIsClaimedWithoutAUsableTotal(): void {
		foreach ([
			[['unavailable' => true, 'total' => 3, 'cause' => 'not_enabled'], 'not_enabled'],
			[['total' => -1], 'unavailable'],
			[['total' => '3'], 'unavailable'],
		] as [$answer, $cause]) {
			$result = $this->service(null, [self::BRP => $this->brp($answer)])->forBsn(self::BSN);

			$this->assertNull($result['person']['residentsAtAddress']);
			$this->assertSame(
				[['message' => 'Portaliq: the count of residents at an address is not available', 'context' => ['provider' => 'BrpPersonProvider', 'cause' => $cause]]],
				$this->logged
			);
		}
	}//end testNoCountIsClaimedWithoutAUsableTotal()

	/**
	 * A provider without the count, or whose count throws, claims no count either.
	 *
	 * @return void
	 */
	public function testAProviderWithoutTheCountClaimsNone(): void {
		$plain = new class {
			/**
			 * @param string $bsn The BSN.
			 *
			 * @return array<string, mixed>
			 */
			public function lookupByBsn(string $bsn): array {
				return ['results' => [['verblijfplaats' => ['adresseerbaarObjectIdentificatie' => '0344010000012345']]]];
			}
		};
		$result = $this->service(null, [self::BRP => $plain])->forBsn(self::BSN);
		$this->assertNull($result['person']['residentsAtAddress']);
		$this->assertSame('provider_missing', $this->logged[0]['context']['cause']);

		$throwing = $this->brp(new RuntimeException('down'));
		$result   = $this->service(null, [self::BRP => $throwing])->forBsn(self::BSN);
		$this->assertNull($result['person']['residentsAtAddress']);
		$this->assertSame('provider_missing', $this->logged[0]['context']['cause']);
	}//end testAProviderWithoutTheCountClaimsNone()

	/**
	 * An address object that is not sixteen digits is not counted.
	 *
	 * @return void
	 */
	public function testAMalformedAddressObjectIsNotCounted(): void {
		$brp    = $this->brp(['total' => 2], ['adresseerbaarObjectIdentificatie' => '12345']);
		$result = $this->service(null, [self::BRP => $brp])->forBsn(self::BSN);

		$this->assertNull($result['person']['residentsAtAddress']);
		$this->assertSame([], $brp->counted);
		$this->assertSame([], $this->logged);
	}//end testAMalformedAddressObjectIsNotCounted()

	/**
	 * A BRP double answering one person and the given count.
	 *
	 * @param array<string, mixed>|RuntimeException $count The count answer, or what it throws.
	 * @param array<string, mixed>|null             $place The person's verblijfplaats.
	 *
	 * @return object
	 */
	private function brp(array|RuntimeException $count, ?array $place = null): object {
		$place ??= ['adresseerbaarObjectIdentificatie' => '0344010000012345'];

		return new class ($count, $place) {
			/**
			 * The address objects counted.
			 *
			 * @var array<int, string>
			 */
			public array $counted = [];

			/**
			 * @param array<string, mixed>|RuntimeException $count The count answer.
			 * @param array<string, mixed>                  $place The verblijfplaats.
			 */
			public function __construct(private array|RuntimeException $count, private array $place) {
			}

			/**
			 * @param string $bsn The BSN.
			 *
			 * @return array<string, mixed>
			 */
			public function lookupByBsn(string $bsn): array {
				return ['results' => [['naam' => ['voornamen' => 'Jan', 'geslachtsnaam' => 'Vries'], 'verblijfplaats' => $this->place]]];
			}

			/**
			 * @param string $identifier The address object.
			 *
			 * @return array<string, mixed>
			 */
			public function countResidentsAtAddressObject(string $identifier): array {
				$this->counted[] = $identifier;
				if ($this->count instanceof RuntimeException) {
					throw $this->count;
				}

				return $this->count;
			}
		};
	}//end brp()

	/**
	 * The service over the given account and container entries.
	 *
	 * @param array<string, mixed>|null $account  The caller's account.
	 * @param array<string, object>     $services Id => service.
	 *
	 * @return PortalRegisteredDetailsService
	 */
	private function service(?array $account, array $services): PortalRegisteredDetailsService {
		$container = $this->createMock(ContainerInterface::class);
		$container->method('get')->willReturnCallback(
			static function (string $id) use ($services): object {
				if (isset($services[$id]) === false) {
					throw new RuntimeException('not installed: ' . $id);
				}

				return $services[$id];
			}
		);

		$accounts = $this->getMockBuilder(PortalAccountLookup::class)
			->disableOriginalConstructor()
			->onlyMethods(['bySubjectRef'])
			->getMock();
		$accounts->method('bySubjectRef')->willReturn($account);

		$this->logged = [];
		$logger       = $this->createMock(LoggerInterface::class);
		foreach (['warning', 'info', 'error'] as $level) {
			$logger->method($level)->willReturnCallback(
				function (string $message, array $context = []): void {
					$this->logged[] = ['message' => $message, 'context' => $context];
				}
			);
		}

		return new PortalRegisteredDetailsService($accounts, $container, $logger);
	}//end service()
}//end class
