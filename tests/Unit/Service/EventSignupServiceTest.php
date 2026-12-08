<?php

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service;

use OCA\Portaliq\Service\EventFeedReader;
use OCA\Portaliq\Service\EventSignupService;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use RuntimeException;
use OCA\OpenRegister\Kernel\Contracts\Value\ObjectSaveOptions;

/**
 * @spec openspec/changes/events-and-signups/specs/portaliq-cms/spec.md#requirement-a-sign-up-role-enforces-its-capacity-server-side
 */
class EventSignupServiceTest extends TestCase {

	private const OS = 'OCA\\OpenRegister\\Service\\ObjectService';

	private function eventWithRole(int $capacity): array {
		return ['id' => 'e1', 'signupRoles' => [['id' => 'begeleiding', 'label' => 'Begeleiding', 'capacity' => $capacity]]];
	}//end eventWithRole()

	private function feedReader(?array $event, bool $ownChild = true): EventFeedReader {
		$reader = $this->createMock(EventFeedReader::class);
		$reader->method('readOwnEvent')->willReturn($event);
		$reader->method('isOwnChild')->willReturn($ownChild);
		return $reader;
	}//end feedReader()

	public function testReturnsRoleNotFoundForAnUnreachableEventOrUnknownRole(): void {
		$service = new EventSignupService($this->createMock(ContainerInterface::class), $this->feedReader(null), $this->createMock(LoggerInterface::class));
		$this->assertSame(EventSignupService::REASON_ROLE_NOT_FOUND, $service->attemptSignup('g1', 'e1', 'begeleiding'));

		$service2 = new EventSignupService($this->createMock(ContainerInterface::class), $this->feedReader($this->eventWithRole(2)), $this->createMock(LoggerInterface::class));
		$this->assertSame(EventSignupService::REASON_ROLE_NOT_FOUND, $service2->attemptSignup('g1', 'e1', 'unknown-role'));
	}//end testReturnsRoleNotFoundForAnUnreachableEventOrUnknownRole()

	/**
	 * Roles that are not a list, or entries that are not arrays, offer no
	 * role; the first role with the id is the one found, before anything is read.
	 */
	public function testOnlyADeclaredRoleWithTheIdIsFound(): void {
		$container = $this->createMock(ContainerInterface::class);
		$container->expects($this->never())->method('get');
		foreach ([['id' => 'e1', 'signupRoles' => 'begeleiding'], ['id' => 'e1', 'signupRoles' => ['begeleiding', ['label' => 'no id']]], ['id' => 'e1']] as $event) {
			$service = new EventSignupService($container, $this->feedReader($event), $this->createMock(LoggerInterface::class));
			$this->assertSame(EventSignupService::REASON_ROLE_NOT_FOUND, $service->attemptSignup('g1', 'e1', 'begeleiding'));
		}

		$store = new class {
			public function setRegister(string $register): self {
				return $this;
			}

			public function setSchema(string $schema): self {
				return $this;
			}

			public function findAll(array $config, bool $_rbac = true, bool $_multitenancy = true): array {
				return [];
			}

			public function saveObject(array $object, ObjectSaveOptions $options = new ObjectSaveOptions(), bool $_rbac = true, bool $_multitenancy = true): array {
				$register = $options->target->register;
				$schema = $options->target->schema;
				return $object;
			}
		};
		$withStore = $this->createMock(ContainerInterface::class);
		$withStore->method('get')->willReturn($store);
		$first = new EventSignupService($withStore, $this->feedReader(['id' => 'e1', 'signupRoles' => ['x', ['id' => 'begeleiding', 'capacity' => 0], ['id' => 'begeleiding', 'capacity' => 5]]]), $this->createMock(LoggerInterface::class));
		$this->assertSame(EventSignupService::REASON_ROLE_FULL, $first->attemptSignup('g1', 'e1', 'begeleiding'), 'the first role with the id, which has no room');
	}//end testOnlyADeclaredRoleWithTheIdIsFound()

	public function testASignupForAChildThatIsNotTheGuardiansOwnIsRefused(): void {
		$container = $this->createMock(ContainerInterface::class);
		$container->expects($this->never())->method('get');

		$service = new EventSignupService($container, $this->feedReader($this->eventWithRole(2), false), $this->createMock(LoggerInterface::class));
		$this->assertSame(EventSignupService::REASON_ROLE_NOT_FOUND, $service->attemptSignup('g1', 'e1', 'begeleiding', 'someone-elses-child'));
	}//end testASignupForAChildThatIsNotTheGuardiansOwnIsRefused()

	public function testASignupIsAcceptedWhileCapacityRemains(): void {
		$objectService = new class {
			/**
			 * @var array<string,mixed>
			 */
			public array $saved = [];

			public function setRegister(string $register): self {
				return $this;
			}//end setRegister()

			public function setSchema(string $schema): self {
				return $this;
			}//end setSchema()

			public function findAll(array $config, bool $_rbac = true, bool $_multitenancy = true): array {
				return [];
			}//end findAll()

			/**
			 * @param array<string,mixed> $object
			 */
			public function saveObject(array $object, ObjectSaveOptions $options = new ObjectSaveOptions(), bool $_rbac = true, bool $_multitenancy = true): array {
				$register = $options->target->register;
				$schema = $options->target->schema;
				$uuid = $options->uuid;
				$this->saved = $object;
				return $object;
			}//end saveObject()
		};

		$container = $this->createMock(ContainerInterface::class);
		$container->method('get')->willReturnCallback(fn (string $id) => ($id === self::OS) ? $objectService : throw new RuntimeException('no service'));

		$service = new EventSignupService($container, $this->feedReader($this->eventWithRole(2)), $this->createMock(LoggerInterface::class));
		$result = $service->attemptSignup('g1', 'e1', 'begeleiding');

		$this->assertNull($result);
		$this->assertSame('begeleiding', $objectService->saved['roleId']);
	}//end testASignupIsAcceptedWhileCapacityRemains()

	public function testASignupIsRefusedOnceTheRoleIsFull(): void {
		$objectService = new class {
			public bool $saveCalled = false;

			public function setRegister(string $register): self {
				return $this;
			}//end setRegister()

			public function setSchema(string $schema): self {
				return $this;
			}//end setSchema()

			public function findAll(array $config, bool $_rbac = true, bool $_multitenancy = true): array {
				// One existing sign-up, capacity is also 1 — full.
				return [['eventRef' => 'e1', 'roleId' => 'begeleiding', 'guardianRef' => 'other']];
			}//end findAll()

			/**
			 * @param array<string,mixed> $object
			 */
			public function saveObject(array $object, ObjectSaveOptions $options = new ObjectSaveOptions(), bool $_rbac = true, bool $_multitenancy = true): array {
				$register = $options->target->register;
				$schema = $options->target->schema;
				$uuid = $options->uuid;
				$this->saveCalled = true;
				return $object;
			}//end saveObject()
		};

		$container = $this->createMock(ContainerInterface::class);
		$container->method('get')->willReturnCallback(fn (string $id) => ($id === self::OS) ? $objectService : throw new RuntimeException('no service'));

		$service = new EventSignupService($container, $this->feedReader($this->eventWithRole(1)), $this->createMock(LoggerInterface::class));
		$result = $service->attemptSignup('g2', 'e1', 'begeleiding');

		$this->assertSame(EventSignupService::REASON_ROLE_FULL, $result);
		$this->assertFalse($objectService->saveCalled, 'a refused signup must never write');
	}//end testASignupIsRefusedOnceTheRoleIsFull()

	/**
	 * The count reads every sign-up of the role, not the first 500 rows of
	 * the schema: with 600 sign-ups and room for 600 the role is full, and
	 * the count asks the store for this event and role only.
	 */
	public function testTheCountReadsEverySignupOfTheRolePastTheFirstPage(): void {
		$objectService = new class {
			public bool $saveCalled = false;

			/**
			 * @var array<int, array<string, mixed>>
			 */
			public array $filters = [];

			public function setRegister(string $register): self {
				return $this;
			}//end setRegister()

			public function setSchema(string $schema): self {
				return $this;
			}//end setSchema()

			public function findAll(array $config, bool $_rbac = true, bool $_multitenancy = true): array {
				$this->filters[] = $config['filters'];
				$count = max(0, min(500, 600 - $config['offset']));
				return array_fill(0, $count, ['eventRef' => 'e1', 'roleId' => 'begeleiding', 'guardianRef' => 'other']);
			}//end findAll()

			/**
			 * @param array<string,mixed> $object
			 */
			public function saveObject(array $object, ObjectSaveOptions $options = new ObjectSaveOptions(), bool $_rbac = true, bool $_multitenancy = true): array {
				$register = $options->target->register;
				$schema = $options->target->schema;
				$uuid = $options->uuid;
				$this->saveCalled = true;
				return $object;
			}//end saveObject()
		};

		$container = $this->createMock(ContainerInterface::class);
		$container->method('get')->willReturnCallback(fn (string $id) => ($id === self::OS) ? $objectService : throw new RuntimeException('no service'));

		$service = new EventSignupService($container, $this->feedReader($this->eventWithRole(600)), $this->createMock(LoggerInterface::class));

		$this->assertSame(EventSignupService::REASON_ROLE_FULL, $service->attemptSignup('g2', 'e1', 'begeleiding'));
		$this->assertFalse($objectService->saveCalled);
		$this->assertSame([['eventRef' => 'e1', 'roleId' => 'begeleiding'], ['eventRef' => 'e1', 'roleId' => 'begeleiding']], $objectService->filters);
	}//end testTheCountReadsEverySignupOfTheRolePastTheFirstPage()

	/**
	 * A store whose findAll answers $rows (or throws) and whose save may throw.
	 *
	 * @param mixed $rows       What findAll returns.
	 * @param bool  $findThrows Whether findAll throws.
	 * @param bool  $saveThrows Whether saveObject throws.
	 */
	private function store(mixed $rows, bool $findThrows = false, bool $saveThrows = false): object {
		return new class($rows, $findThrows, $saveThrows) {
			public int $saves = 0;

			public function __construct(
				private mixed $rows,
				private bool $findThrows,
				private bool $saveThrows,
			) {
			}//end __construct()

			public function setRegister(string $register): self {
				return $this;
			}//end setRegister()

			public function setSchema(string $schema): self {
				return $this;
			}//end setSchema()

			public function findAll(array $config, bool $_rbac = true, bool $_multitenancy = true): mixed {
				if ($this->findThrows === true) {
					throw new RuntimeException('read failed');
				}

				return $this->rows;
			}//end findAll()

			public function saveObject(array $object, ObjectSaveOptions $options = new ObjectSaveOptions(), bool $_rbac = true, bool $_multitenancy = true): array {
				$this->saves++;
				if ($this->saveThrows === true) {
					throw new RuntimeException('save failed');
				}

				return $object;
			}//end saveObject()
		};
	}//end store()

	private function serviceOver(?object $objectService, int $capacity = 2, ?LoggerInterface $logger = null): EventSignupService {
		$container = $this->createMock(ContainerInterface::class);
		$container->method('get')->willReturnCallback(fn (string $id) => ($objectService !== null) ? $objectService : throw new RuntimeException('no service'));

		return new EventSignupService($container, $this->feedReader($this->eventWithRole($capacity)), $logger ?? $this->createMock(LoggerInterface::class));
	}//end serviceOver()

	public function testAnIncompleteRequestFindsNoRoleWithoutReadingTheEvent(): void {
		$reader = $this->createMock(EventFeedReader::class);
		$reader->expects($this->never())->method('readOwnEvent');
		$service = new EventSignupService($this->createMock(ContainerInterface::class), $reader, $this->createMock(LoggerInterface::class));

		foreach ([['', 'e1', 'r'], ['g1', '', 'r'], ['g1', 'e1', '']] as [$guardian, $event, $role]) {
			$this->assertSame(EventSignupService::REASON_ROLE_NOT_FOUND, $service->attemptSignup($guardian, $event, $role));
		}
	}//end testAnIncompleteRequestFindsNoRoleWithoutReadingTheEvent()

	public function testWithoutAnObjectServiceTheSignupIsRefused(): void {
		$this->assertSame(EventSignupService::REASON_ROLE_NOT_FOUND, $this->serviceOver(null)->attemptSignup('g1', 'e1', 'begeleiding'));
	}//end testWithoutAnObjectServiceTheSignupIsRefused()

	public function testACountThatCannotBeReadFailsClosedToFull(): void {
		$logger = $this->createMock(LoggerInterface::class);
		$logger->expects($this->once())->method('warning')->with($this->stringContains('count failed'));
		$store = $this->store([], findThrows: true);

		$this->assertSame(EventSignupService::REASON_ROLE_FULL, $this->serviceOver($store, logger: $logger)->attemptSignup('g1', 'e1', 'begeleiding'));
		$this->assertSame(0, $store->saves);

		$notAList = $this->store('not a list');
		$this->assertSame(EventSignupService::REASON_ROLE_FULL, $this->serviceOver($notAList)->attemptSignup('g1', 'e1', 'begeleiding'));
		$this->assertSame(0, $notAList->saves);
	}//end testACountThatCannotBeReadFailsClosedToFull()

	public function testRowsThatAreNotSignupsDoNotCount(): void {
		$store = $this->store(['junk', ['eventRef' => 'e1', 'roleId' => 'other'], ['eventRef' => 'e1', 'roleId' => 'begeleiding']]);

		$this->assertNull($this->serviceOver($store, capacity: 2)->attemptSignup('g1', 'e1', 'begeleiding'));
		$this->assertSame(1, $store->saves);
	}//end testRowsThatAreNotSignupsDoNotCount()

	public function testAFailedSaveIsLoggedAndRefused(): void {
		$logger = $this->createMock(LoggerInterface::class);
		$logger->expects($this->once())->method('warning')->with($this->stringContains('signup save failed'));
		$store = $this->store([], saveThrows: true);

		$this->assertSame(EventSignupService::REASON_ROLE_NOT_FOUND, $this->serviceOver($store, logger: $logger)->attemptSignup('g1', 'e1', 'begeleiding'));
		$this->assertSame(1, $store->saves);
	}//end testAFailedSaveIsLoggedAndRefused()
}//end class
