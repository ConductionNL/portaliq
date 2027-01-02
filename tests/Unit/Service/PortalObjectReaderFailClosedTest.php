<?php

/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service;

use OCA\Portaliq\Event\PortalClaimScopeEvent;
use OCA\Portaliq\Kernel\Support\VerifiedSessionClaims;
use OCA\Portaliq\Service\OuterRowsQuery;
use OCA\Portaliq\Service\PortalFieldProjector;
use OCA\Portaliq\Service\PortalFilteredRows;
use OCA\Portaliq\Service\PortalObjectReader;
use OCA\Portaliq\Service\PortalRowRefs;
use OCA\Portaliq\Service\Tenancy\SchemaTenancy;
use OCA\Portaliq\Service\Tenancy\ClaimScopeCheck;
use OCA\Portaliq\Service\Tenancy\PortalTenantContext;
use OCA\Portaliq\Service\ViaJoinRowFilter;
use OCA\OpenRegister\Kernel\Contracts\Value\ObjectFindOptions;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use OCP\EventDispatcher\IEventDispatcher;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use RuntimeException;

/**
 * Every fail-closed branch of the reader: an absent OpenRegister, a store
 * that throws, a store that answers something other than a list, and rows
 * that are not rows. Each yields no rows (or null), never a wider read.
 */
#[CoversClass(PortalObjectReader::class)]
#[UsesClass(PortalFieldProjector::class)]
#[UsesClass(PortalFilteredRows::class)]
#[UsesClass(PortalRowRefs::class)]
#[UsesClass(PortalTenantContext::class)]
#[UsesClass(ViaJoinRowFilter::class)]
#[UsesClass(VerifiedSessionClaims::class)]
#[UsesClass(OuterRowsQuery::class)]
#[UsesClass(SchemaTenancy::class)]
#[UsesClass(ClaimScopeCheck::class)]
#[UsesClass(PortalClaimScopeEvent::class)]
class PortalObjectReaderFailClosedTest extends TestCase {

	private const OS = 'OCA\\OpenRegister\\Service\\ObjectService';

	/**
	 * The via declaration the join tests use.
	 */
	private const VIA = [
		'register' => 'zaken',
		'schema' => 'rol',
		'scopeField' => 'bsn',
		'targetField' => 'zaak',
	];

	/**
	 * An empty or non-string scope field is skipped; the others still read.
	 *
	 * @return void
	 */
	public function testAnyScopeSkipsAnEmptyOrNonStringScopeField(): void {
		$store = $this->store(rows: ['portalAction' => [['id' => 'a1', 'owner' => 's1']]]);

		$rows = $this->reader(store: $store)->readCollectionByAnyScope(
			target: ['register' => 'portaliq', 'schema' => 'portalAction', 'scopeFields' => ['', 7, 'owner']],
			subject: ['subjectRef' => 's1']
		);

		$this->assertSame(['a1'], array_column($rows, 'id'));
		$this->assertSame([['owner' => 's1']], array_column($store->calls, 'filters'));
	}//end testAnyScopeSkipsAnEmptyOrNonStringScopeField()

	/**
	 * Without OpenRegister a public read is empty.
	 *
	 * @return void
	 */
	public function testAPublicReadWithoutOpenRegisterIsEmpty(): void {
		$this->assertSame([], $this->absentReader()->readPublicCollection(target: ['register' => 'portaliq', 'schema' => 'faq']));
	}//end testAPublicReadWithoutOpenRegisterIsEmpty()

	/**
	 * A container that answers something other than an object is no OpenRegister.
	 *
	 * @return void
	 */
	public function testAPublicReadWithANonObjectServiceIsEmpty(): void {
		$container = $this->createMock(ContainerInterface::class);
		$container->method('get')->willReturn('not a service');
		$reader = new PortalObjectReader($container, $this->createMock(LoggerInterface::class), $this->projector());

		$this->assertSame([], $reader->readPublicCollection(target: ['register' => 'portaliq', 'schema' => 'faq']));
		$this->assertNull($reader->readObjectAsUser(register: 'portaliq', schema: 'faq', id: 'f-1'));
	}//end testAPublicReadWithANonObjectServiceIsEmpty()

	/**
	 * A failing public read is logged by schema and yields no rows.
	 *
	 * @return void
	 */
	public function testAFailingPublicReadIsLoggedAndEmpty(): void {
		$store = $this->store(rows: [], throwOn: ['faq']);
		$logger = $this->createMock(LoggerInterface::class);
		$logger->expects($this->once())->method('warning')
			->with('Portaliq: OR public read failed', ['schema' => 'faq', 'reason' => 'store down']);

		$reader = new PortalObjectReader($this->container(service: $store), $logger, $this->projector());

		$this->assertSame([], $reader->readPublicCollection(target: ['register' => 'portaliq', 'schema' => 'faq']));
	}//end testAFailingPublicReadIsLoggedAndEmpty()

	/**
	 * A public read answering no list yields no rows.
	 *
	 * @return void
	 */
	public function testAPublicReadAnsweringNoListIsEmpty(): void {
		$store = $this->store(rows: ['faq' => 'not rows']);

		$this->assertSame([], $this->reader(store: $store)->readPublicCollection(target: ['register' => 'portaliq', 'schema' => 'faq']));
	}//end testAPublicReadAnsweringNoListIsEmpty()

	/**
	 * A staff read without OpenRegister is null.
	 *
	 * @return void
	 */
	public function testAStaffReadWithoutOpenRegisterIsNull(): void {
		$this->assertNull($this->absentReader()->readObjectAsUser(register: 'portaliq', schema: 'portalReport', id: 'r-1'));
	}//end testAStaffReadWithoutOpenRegisterIsNull()

	/**
	 * A single read that throws is logged by schema and null.
	 *
	 * @return void
	 */
	public function testAFailingSingleReadIsLoggedAndNull(): void {
		$store = $this->store(rows: [], throwOn: ['portalReport']);
		$logger = $this->createMock(LoggerInterface::class);
		$logger->expects($this->once())->method('warning')
			->with('Portaliq: OR single read failed', ['schema' => 'portalReport', 'reason' => 'store down']);

		$reader = new PortalObjectReader($this->container(service: $store), $logger, $this->projector());

		$this->assertNull($reader->readObjectAsUser(register: 'portaliq', schema: 'portalReport', id: 'r-1'));
	}//end testAFailingSingleReadIsLoggedAndNull()

	/**
	 * A fetched entity that is no row, or that carries another id, is null.
	 *
	 * @return void
	 */
	public function testASingleReadOfANonRowOrAnotherIdIsNull(): void {
		$scalar = $this->store(rows: [], found: 'just text');
		$this->assertNull($this->reader(store: $scalar)->readObjectAsUser(register: 'portaliq', schema: 'portalReport', id: 'r-1'));

		$opaque = $this->store(rows: [], found: new \stdClass());
		$this->assertNull($this->reader(store: $opaque)->readObjectAsUser(register: 'portaliq', schema: 'portalReport', id: 'r-1'));

		$other = $this->store(rows: [], found: ['id' => 'r-2', 'subject' => 'Not asked for']);
		$this->assertNull($this->reader(store: $other)->readObjectAsUser(register: 'portaliq', schema: 'portalReport', id: 'r-1'));
	}//end testASingleReadOfANonRowOrAnotherIdIsNull()

	/**
	 * An entity that serialises to a row is read as that row; one that serialises to no array is not.
	 *
	 * @return void
	 */
	public function testASerialisableEntityIsReadAsItsRow(): void {
		$entity = new class {
			/**
			 * The row.
			 *
			 * @return array<string, string>
			 */
			public function jsonSerialize(): array {
				return ['id' => 'r-1', 'subject' => 'Melding'];
			}//end jsonSerialize()
		};
		$store = $this->store(rows: [], found: $entity);

		$this->assertSame(
			['id' => 'r-1', 'subject' => 'Melding'],
			$this->reader(store: $store)->readObjectAsUser(register: 'portaliq', schema: 'portalReport', id: 'r-1')
		);

		$noArray = new class {
			/**
			 * Not a row.
			 *
			 * @return string
			 */
			public function jsonSerialize(): string {
				return 'text';
			}//end jsonSerialize()
		};
		$this->assertNull($this->reader(store: $this->store(rows: [], found: $noArray))->readObjectAsUser(register: 'portaliq', schema: 'portalReport', id: 'r-1'));
	}//end testASerialisableEntityIsReadAsItsRow()

	/**
	 * A single read through an invalid via is logged by schema and null.
	 *
	 * @return void
	 */
	public function testASingleReadThroughAnInvalidViaIsLoggedAndNull(): void {
		$store = $this->store(rows: [], found: ['id' => 'z-1', '@self' => ['schema' => 'zaak']]);
		$logger = $this->createMock(LoggerInterface::class);
		$logger->expects($this->once())->method('warning')
			->with('Portaliq: invalid via declaration on single read — failing closed', ['schema' => 'zaak']);

		$reader = new PortalObjectReader($this->container(service: $store), $logger, $this->projector());

		$this->assertNull($reader->readObject(register: 'zaken', schema: 'zaak', scopeField: 'bsn', subjectRef: 'bsn-1', id: 'z-1', via: 'not a via'));
	}//end testASingleReadThroughAnInvalidViaIsLoggedAndNull()

	/**
	 * Without a scope claim the scope value is the subject's own reference.
	 *
	 * @return void
	 */
	public function testAScopeValueWithoutAClaimIsTheSubjectRef(): void {
		$this->assertSame('s1', $this->absentReader()->resolveScopeValue(scopeClaim: '', contributingApp: 'procest', subject: ['subjectRef' => 's1']));
		$this->assertSame('', $this->absentReader()->resolveScopeValue(scopeClaim: '', contributingApp: 'procest', subject: []));
	}//end testAScopeValueWithoutAClaimIsTheSubjectRef()

	/**
	 * An account claim without OpenRegister resolves to nothing.
	 *
	 * @return void
	 */
	public function testAnAccountClaimWithoutOpenRegisterIsNull(): void {
		$this->assertNull($this->absentReader()->resolveScopeValue(scopeClaim: 'supplierId', contributingApp: 'procest', subject: ['subjectRef' => 's1']));
	}//end testAnAccountClaimWithoutOpenRegisterIsNull()

	/**
	 * An account claim for an empty subject reference resolves to nothing, without a read.
	 *
	 * @return void
	 */
	public function testAnAccountClaimForAnEmptySubjectIsNullWithoutARead(): void {
		$store = $this->store(rows: []);

		$this->assertNull($this->reader(store: $store)->resolveScopeValue(scopeClaim: 'supplierId', contributingApp: 'procest', subject: ['subjectRef' => '']));
		$this->assertSame([], $store->calls);
	}//end testAnAccountClaimForAnEmptySubjectIsNullWithoutARead()

	/**
	 * A subject without its own account, or with only another subject's, has no claim.
	 *
	 * @return void
	 */
	public function testAnAccountClaimWithoutTheSubjectsOwnAccountIsNull(): void {
		$own = $this->store(rows: ['portalAccount' => [['subjectRef' => 's1', 'claims' => ['procest' => ['supplierId' => 'sup-1']]]]]);
		$this->assertSame('sup-1', $this->reader(store: $own)->resolveScopeValue(scopeClaim: 'supplierId', contributingApp: 'procest', subject: ['subjectRef' => 's1']));

		$none = $this->store(rows: ['portalAccount' => []]);
		$this->assertNull($this->reader(store: $none)->resolveScopeValue(scopeClaim: 'supplierId', contributingApp: 'procest', subject: ['subjectRef' => 's1', 'audience' => 'supplier']));
		$this->assertSame(
			['subjectRef' => 's1', 'audience' => 'supplier'],
			$none->calls[0]['filters']
		);
		$this->assertSame('portalAccount', $none->calls[0]['schema']);

		$foreign = $this->store(rows: ['portalAccount' => [['subjectRef' => 's2', 'claims' => ['procest' => ['supplierId' => 'sup-9']]]]]);
		$this->assertNull($this->reader(store: $foreign)->resolveScopeValue(scopeClaim: 'supplierId', contributingApp: 'procest', subject: ['subjectRef' => 's1']));

		$noList = $this->store(rows: ['portalAccount' => 'not rows']);
		$this->assertNull($this->reader(store: $noList)->resolveScopeValue(scopeClaim: 'supplierId', contributingApp: 'procest', subject: ['subjectRef' => 's1']));
	}//end testAnAccountClaimWithoutTheSubjectsOwnAccountIsNull()

	/**
	 * A failing account lookup is logged and resolves to nothing.
	 *
	 * @return void
	 */
	public function testAFailingAccountLookupIsLoggedAndNull(): void {
		$store = $this->store(rows: [], throwOn: ['portalAccount']);
		$logger = $this->createMock(LoggerInterface::class);
		$logger->expects($this->once())->method('warning')
			->with('Portaliq: portalAccount lookup failed', ['reason' => 'store down']);

		$reader = new PortalObjectReader($this->container(service: $store), $logger, $this->projector());

		$this->assertNull($reader->resolveScopeValue(scopeClaim: 'supplierId', contributingApp: 'procest', subject: ['subjectRef' => 's1']));
	}//end testAFailingAccountLookupIsLoggedAndNull()

	/**
	 * A failing join read is logged by join schema and yields no rows, without an outer read.
	 *
	 * @return void
	 */
	public function testAFailingJoinReadIsLoggedAndEmpty(): void {
		$store = $this->store(rows: ['zaak' => [['id' => 'z-1']]], throwOn: ['rol']);
		$logger = $this->createMock(LoggerInterface::class);
		$logger->expects($this->once())->method('warning')
			->with('Portaliq: via join read failed', ['schema' => 'rol', 'reason' => 'store down']);

		$reader = new PortalObjectReader($this->container(service: $store), $logger, $this->projector());

		$this->assertSame([], $this->readVia(reader: $reader));
		$this->assertSame([], $store->calls);
	}//end testAFailingJoinReadIsLoggedAndEmpty()

	/**
	 * A join read answering no list yields no rows, without an outer read.
	 *
	 * @return void
	 */
	public function testAJoinReadAnsweringNoListIsEmpty(): void {
		$store = $this->store(rows: ['rol' => 'not rows', 'zaak' => [['id' => 'z-1']]]);

		$this->assertSame([], $this->readVia(reader: $this->reader(store: $store)));
		$this->assertSame(['rol'], array_column($store->calls, 'schema'));
	}//end testAJoinReadAnsweringNoListIsEmpty()

	/**
	 * Join rows that are no rows, or belong to another tenant, grant nothing.
	 *
	 * @return void
	 */
	public function testNonRowAndForeignTenantJoinRowsGrantNothing(): void {
		$store = $this->store(
			rows: [
				'rol' => [
					'not a row',
					['bsn' => 'bsn-1', 'zaak' => 'z-2', 'organisation' => 'org-2'],
					['bsn' => 'bsn-1', 'zaak' => 'z-1', 'organisation' => 'org-1'],
				],
				'zaak' => [['id' => 'z-1', 'title' => 'Mine'], ['id' => 'z-2', 'title' => 'Other tenant']],
			]
		);

		$rows = $this->readVia(reader: $this->reader(store: $store), organisation: 'org-1');

		$this->assertSame(['Mine'], array_column($rows, 'title'));
	}//end testNonRowAndForeignTenantJoinRowsGrantNothing()

	/**
	 * An outer row that is no row is dropped; the real rows stay.
	 *
	 * @return void
	 */
	public function testANonRowOuterRowIsDropped(): void {
		$store = $this->store(
			rows: [
				'rol' => [['bsn' => 'bsn-1', 'zaak' => 'z-1']],
				'zaak' => ['not a row', ['id' => 'z-1', 'title' => 'Mine']],
			]
		);

		$this->assertSame(['Mine'], array_column($this->readVia(reader: $this->reader(store: $store)), 'title'));
	}//end testANonRowOuterRowIsDropped()

	/**
	 * Setting the outer register failing is logged and yields no rows.
	 *
	 * @return void
	 */
	public function testAFailingOuterContextIsLoggedAndEmpty(): void {
		$store = $this->store(rows: ['rol' => [['bsn' => 'bsn-1', 'zaak' => 'z-1']]], throwOnRegister: 'outer');
		$logger = $this->createMock(LoggerInterface::class);
		$logger->expects($this->once())->method('warning')
			->with('Portaliq: OR read failed', ['schema' => 'zaak', 'reason' => 'no register outer']);

		$reader = new PortalObjectReader($this->container(service: $store), $logger, $this->projector());

		$this->assertSame([], $this->readVia(reader: $reader, register: 'outer'));
		$this->assertSame(['rol'], array_column($store->calls, 'schema'));
	}//end testAFailingOuterContextIsLoggedAndEmpty()

	/**
	 * A failing outer read yields no rows.
	 *
	 * @return void
	 */
	public function testAFailingOuterReadIsEmpty(): void {
		$store = $this->store(rows: ['rol' => [['bsn' => 'bsn-1', 'zaak' => 'z-1']]], throwOn: ['zaak']);

		$this->assertSame([], $this->readVia(reader: $this->reader(store: $store)));
	}//end testAFailingOuterReadIsEmpty()

	/**
	 * A direct read's row that is no row is dropped by the scope check.
	 *
	 * @return void
	 */
	public function testADirectReadDropsANonRow(): void {
		$store = $this->store(rows: ['exampleDocument' => [42, ['id' => 'd-1', 'subjectRef' => 's1']]]);

		$rows = $this->reader(store: $store)->readCollection(register: 'portaliq', schema: 'exampleDocument', scopeField: 'subjectRef', subjectRef: 's1');

		$this->assertSame(['d-1'], array_column($rows, 'id'));
	}//end testADirectReadDropsANonRow()

	/**
	 * A forward via read of zaken for bsn-1.
	 *
	 * @param PortalObjectReader $reader       The reader.
	 * @param string             $organisation The tenant.
	 * @param string             $register     The outer register.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function readVia(PortalObjectReader $reader, string $organisation='', string $register='zaken'): array {
		return $reader->readCollection(
			register: $register,
			schema: 'zaak',
			scopeField: 'bsn',
			subjectRef: 'bsn-1',
			organisation: $organisation,
			via: self::VIA
		);
	}//end readVia()

	/**
	 * A reader over the given store.
	 *
	 * @param object $store The fake object service.
	 *
	 * @return PortalObjectReader
	 */
	private function reader(object $store): PortalObjectReader {
		return new PortalObjectReader($this->container(service: $store), $this->createMock(LoggerInterface::class), $this->projector());
	}//end reader()

	/**
	 * A reader whose container has no OpenRegister.
	 *
	 * @return PortalObjectReader
	 */
	private function absentReader(): PortalObjectReader {
		$container = $this->createMock(ContainerInterface::class);
		$container->method('get')->willThrowException(new RuntimeException('OR not installed'));

		return new PortalObjectReader($container, $this->createMock(LoggerInterface::class), $this->projector());
	}//end absentReader()

	/**
	 * A container answering the object service.
	 *
	 * @param object $service The fake object service.
	 *
	 * @return ContainerInterface
	 */
	private function container(object $service): ContainerInterface {
		$dispatcher = $this->createMock(IEventDispatcher::class);
		$mock       = $this->createMock(ContainerInterface::class);
		$mock->method('get')->willReturnCallback(
			static function (string $id) use ($service, $dispatcher): object {
				if ($id === self::OS) {
					return $service;
				}

				if ($id === IEventDispatcher::class) {
					return $dispatcher;
				}

				throw new RuntimeException('no service: '.$id);
			}
		);

		return $mock;
	}//end container()

	/**
	 * A scripted object service.
	 *
	 * @param array<string, mixed> $rows            What findAll answers, per schema.
	 * @param array<int, string>   $throwOn         Schemas whose reads throw.
	 * @param mixed                $found           What find answers.
	 * @param string               $throwOnRegister A register that cannot be selected.
	 *
	 * @return object
	 */
	private function store(array $rows, array $throwOn=[], mixed $found=null, string $throwOnRegister=''): object {
		return new class($rows, $throwOn, $found, $throwOnRegister) {

			/**
			 * Every findAll call: schema and filters.
			 *
			 * @var array<int, array<string, mixed>>
			 */
			public array $calls = [];

			private string $schema = '';

			/**
			 * Constructor.
			 *
			 * @param array<string, mixed> $rows            What findAll answers, per schema.
			 * @param array<int, string>   $throwOn         Schemas whose reads throw.
			 * @param mixed                $found           What find answers.
			 * @param string               $throwOnRegister A register that cannot be selected.
			 */
			public function __construct(
				private array $rows,
				private array $throwOn,
				private mixed $found,
				private string $throwOnRegister,
			) {
			}//end __construct()

			/**
			 * Selects the register.
			 *
			 * @param string $register The register.
			 *
			 * @return self
			 */
			public function setRegister(string $register): self {
				if ($register === $this->throwOnRegister) {
					throw new RuntimeException('no register '.$register);
				}

				return $this;
			}//end setRegister()

			/**
			 * Selects the schema.
			 *
			 * @param string $schema The schema.
			 *
			 * @return self
			 */
			public function setSchema(string $schema): self {
				$this->schema = $schema;
				return $this;
			}//end setSchema()

			/**
			 * Reads rows.
			 *
			 * @param array<string, mixed> $config        The read configuration.
			 * @param bool                 $_rbac         Whether RBAC applies.
			 * @param bool                 $_multitenancy Whether multitenancy applies.
			 *
			 * @return mixed
			 */
			public function findAll(array $config, bool $_rbac=true, bool $_multitenancy=true): mixed {
				if (in_array($this->schema, $this->throwOn, true) === true) {
					throw new RuntimeException('store down');
				}

				$this->calls[] = ['schema' => $this->schema, 'filters' => ($config['filters'] ?? [])];
				return ($this->rows[$this->schema] ?? []);
			}//end findAll()

			/**
			 * Reads one row.
			 *
			 * @param string                 $id            The id.
			 * @param ObjectFindOptions|null $options       The read options.
			 * @param bool                   $_rbac         Whether RBAC applies.
			 * @param bool                   $_multitenancy Whether multitenancy applies.
			 *
			 * @return mixed
			 */
			public function find(string $id, ?ObjectFindOptions $options=null, bool $_rbac=true, bool $_multitenancy=true): mixed {
				if (in_array(($options?->schema ?? ''), $this->throwOn, true) === true) {
					throw new RuntimeException('store down');
				}

				return $this->found;
			}//end find()
		};
	}//end store()

	/**
	 * The real field projector.
	 *
	 * @return PortalFieldProjector
	 */
	private function projector(): PortalFieldProjector {
		return new PortalFieldProjector($this->createMock(LoggerInterface::class));
	}//end projector()
}//end class
