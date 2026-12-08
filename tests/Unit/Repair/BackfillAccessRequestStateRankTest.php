<?php

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Repair;

use OCA\OpenRegister\Kernel\Contracts\Value\ObjectSaveOptions;
use OCA\Portaliq\Repair\BackfillAccessRequestStateRank;
use OCA\Portaliq\Service\PortalRegisterContext;
use OCP\Migration\IOutput;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;

/**
 * access-requests-open-first: an access request stored before `stateRank`
 * existed takes the rank of its state, a stale rank is corrected, a right
 * one and a request with an unknown state stay as they are, and a second run
 * writes nothing.
 *
 * @spec openspec/changes/access-requests-open-first/specs/portal-identity/spec.md#requirement-open-access-requests-come-first
 */
class BackfillAccessRequestStateRankTest extends TestCase {
	/**
	 * A store of access requests that pages like OpenRegister and records each save.
	 *
	 * @param array<int, array<string, mixed>> $rows The stored rows.
	 *
	 * @return object
	 */
	private function store(array $rows): object {
		return new class($rows) {
			/**
			 * @var array<int, array{uuid: string|null, object: array<string, mixed>}>
			 */
			public array $saves = [];

			/**
			 * @param array<int, array<string, mixed>> $rows The stored rows.
			 */
			public function __construct(public array $rows) {
			}

			/**
			 * @param array<string, mixed> $config
			 *
			 * @return array<int, array<string, mixed>>
			 */
			public function findAll(array $config = [], bool $_rbac = true, bool $_multitenancy = true): array {
				return array_slice($this->rows, (int)($config['offset'] ?? 0), (int)($config['limit'] ?? 100));
			}

			/**
			 * @param array<string, mixed> $object
			 *
			 * @return array<string, mixed>
			 */
			public function saveObject(array $object, ObjectSaveOptions $options = new ObjectSaveOptions(), bool $_rbac = true, bool $_multitenancy = true): array {
				$uuid = $options->uuid;
				$this->saves[] = ['uuid' => $uuid, 'object' => $object, 'register' => $options->target->register, 'schema' => $options->target->schema];
				foreach ($this->rows as $index => $row) {
					if (($row['@self']['uuid'] ?? null) === $uuid) {
						$this->rows[$index] = $object + ['@self' => $row['@self']];
					}
				}

				return $object;
			}
		};
	}

	private function step(object $store, bool $schemaExists = true): BackfillAccessRequestStateRank {
		$container = $this->createMock(ContainerInterface::class);
		$container->method('get')->willReturn($store);
		$context = $this->createMock(PortalRegisterContext::class);
		$context->method('apply')->willReturn($schemaExists);

		return new BackfillAccessRequestStateRank($container, $context, $this->createMock(LoggerInterface::class));
	}

	public function testEveryRequestTakesTheRankOfItsState(): void {
		$store = $this->store([
			['state' => 'pending', '@self' => ['uuid' => 'a']],
			['state' => 'granted', '@self' => ['uuid' => 'b']],
			['state' => 'refused', 'stateRank' => 0, '@self' => ['uuid' => 'c']],
			['state' => 'granted', 'stateRank' => 1, '@self' => ['uuid' => 'd']],
			['state' => 'withdrawn', '@self' => ['uuid' => 'e']],
		]);

		$this->step($store)->run($this->createMock(IOutput::class));

		$this->assertSame(['a' => 0, 'b' => 1, 'c' => 2], array_column(array_map(static fn (array $save): array => ['uuid' => $save['uuid'], 'rank' => $save['object']['stateRank']], $store->saves), 'rank', 'uuid'));
		$this->assertArrayNotHasKey('@self', $store->saves[0]['object']);
		$this->assertSame(['portaliq', 'portalAccessRequest'], [$store->saves[0]['register'], $store->saves[0]['schema']]);

		$store->saves = [];
		$this->step($store)->run($this->createMock(IOutput::class));
		$this->assertSame([], $store->saves, 'a second run writes nothing');
	}//end testEveryRequestTakesTheRankOfItsState()

	public function testWithoutTheSchemaNothingIsWritten(): void {
		$store = $this->store([['state' => 'pending', '@self' => ['uuid' => 'a']]]);

		$this->step($store, schemaExists: false)->run($this->createMock(IOutput::class));

		$this->assertSame([], $store->saves);
	}//end testWithoutTheSchemaNothingIsWritten()

	public function testItNamesItselfAndSkipsWithoutOpenRegister(): void {
		$context = $this->createMock(PortalRegisterContext::class);
		$context->expects($this->never())->method('apply');
		$output = $this->createMock(IOutput::class);
		$output->expects($this->never())->method('info');
		foreach ([new \RuntimeException('no OpenRegister'), 'not-an-object'] as $answer) {
			$container = $this->createMock(ContainerInterface::class);
			if ($answer instanceof \Throwable) {
				$container->method('get')->willThrowException($answer);
			} else {
				$container->method('get')->willReturn($answer);
			}

			$step = new BackfillAccessRequestStateRank($container, $context, $this->createMock(LoggerInterface::class));
			$step->run($output);
		}

		$this->assertSame('Give access requests the sort rank of their state', $step->getName());
	}//end testItNamesItselfAndSkipsWithoutOpenRegister()

	public function testEntityRowsAreReadAndAFailedSaveIsLoggedAndNotCounted(): void {
		$entity = new class implements \JsonSerializable {
			public function jsonSerialize(): array {
				return ['state' => 'pending', '@self' => ['uuid' => 'a']];
			}
		};
		$store = new class([$entity, 'junk']) {
			public function __construct(public array $rows) {
			}

			public function findAll(array $config = [], bool $_rbac = true, bool $_multitenancy = true): array {
				return $this->rows;
			}

			public function saveObject(array $object, ObjectSaveOptions $options = new ObjectSaveOptions(), bool $_rbac = true, bool $_multitenancy = true): array {
				throw new \RuntimeException('locked');
			}
		};
		$container = $this->createMock(ContainerInterface::class);
		$container->method('get')->willReturn($store);
		$context = $this->createMock(PortalRegisterContext::class);
		$context->method('apply')->willReturn(true);
		$logger = $this->createMock(LoggerInterface::class);
		$logger->expects($this->once())->method('warning')->with('Portaliq: an access request could not be ranked', ['uuid' => 'a', 'reason' => 'locked']);
		$output = $this->createMock(IOutput::class);
		$output->expects($this->once())->method('info')->with('BackfillAccessRequestStateRank: ranked 0 access requests.');

		(new BackfillAccessRequestStateRank($container, $context, $logger))->run($output);
	}//end testEntityRowsAreReadAndAFailedSaveIsLoggedAndNotCounted()

	public function testAFailedReadRanksNothing(): void {
		$store = $this->store([['state' => 'pending', '@self' => ['uuid' => 'a']]]);
		$container = $this->createMock(ContainerInterface::class);
		$container->method('get')->willReturn($store);
		$context = $this->createMock(PortalRegisterContext::class);
		$context->method('apply')->willThrowException(new \RuntimeException('no schema'));
		$logger = $this->createMock(LoggerInterface::class);
		$logger->expects($this->once())->method('info')->with('Portaliq: no access requests to rank', ['reason' => 'no schema']);
		$output = $this->createMock(IOutput::class);
		$output->expects($this->once())->method('info')->with('BackfillAccessRequestStateRank: ranked 0 access requests.');

		(new BackfillAccessRequestStateRank($container, $context, $logger))->run($output);

		$this->assertSame([], $store->saves);
	}//end testAFailedReadRanksNothing()
}//end class
