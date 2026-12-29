<?php

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Repair;

use OCA\Portaliq\Repair\BackfillAvailabilityMonth;
use OCA\Portaliq\Service\PortalRegisterContext;
use OCP\Migration\IOutput;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use OCA\OpenRegister\Kernel\Contracts\Value\ObjectSaveOptions;

/**
 * availability-engine-template: a daily availability record stored before the
 * month was written takes the YYYY-MM of its date, so the report engine can
 * group it. A record with a month and one without a date stay as they are, and
 * a second run writes nothing.
 *
 * @spec openspec/changes/availability-engine-template/tasks.md#1.2
 */
class BackfillAvailabilityMonthTest extends TestCase {
	/**
	 * A store of news items that pages like OpenRegister and records each save.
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
				$register = $options->target->register;
				$schema = $options->target->schema;
				$uuid = $options->uuid;
				$this->saves[] = ['uuid' => $uuid, 'object' => $object];
				foreach ($this->rows as $index => $row) {
					if (($row['@self']['uuid'] ?? null) === $uuid) {
						$this->rows[$index] = $object + ['@self' => $row['@self']];
					}
				}

				return $object;
			}
		};
	}

	private function step(object $store, bool $schemaExists = true): BackfillAvailabilityMonth {
		$container = $this->createMock(ContainerInterface::class);
		$container->method('get')->willReturn($store);
		$context = $this->createMock(PortalRegisterContext::class);
		$context->method('apply')->willReturn($schemaExists);

		return new BackfillAvailabilityMonth(container: $container, logger: $this->createMock(LoggerInterface::class), context: $context);
	}

	public function testADayWithoutAMonthTakesTheMonthOfItsDate(): void {
		$store = $this->store(
			[
				['portal' => 'a', 'date' => '2026-09-29', 'intervals' => 3, '@self' => ['uuid' => 'd1']],
				['portal' => 'a', 'date' => '2026-10-01', 'month' => '2026-10', '@self' => ['uuid' => 'd2']],
				['portal' => 'a', '@self' => ['uuid' => 'd3']],
			]
		);

		$this->step($store)->run($this->createMock(IOutput::class));

		$this->assertCount(1, $store->saves);
		$this->assertSame('d1', $store->saves[0]['uuid']);
		$this->assertSame('2026-09', $store->saves[0]['object']['month']);
		$this->assertSame(3, $store->saves[0]['object']['intervals']);
		$this->assertArrayNotHasKey('@self', $store->saves[0]['object']);

		$this->step($store)->run($this->createMock(IOutput::class));
		$this->assertCount(1, $store->saves, 'a second run writes nothing');
	}

	public function testItReadsEveryPage(): void {
		$rows = [];
		for ($i = 0; $i < 150; $i++) {
			$rows[] = ['portal' => 'a', 'date' => '2026-09-01', '@self' => ['uuid' => 'd' . $i]];
		}

		$store = $this->store($rows);
		$this->step($store)->run($this->createMock(IOutput::class));

		$this->assertCount(150, $store->saves);
	}

	public function testWithoutTheSchemaItDoesNothing(): void {
		$store = $this->store([['portal' => 'a', 'date' => '2026-09-01', '@self' => ['uuid' => 'd1']]]);

		$this->step($store, false)->run($this->createMock(IOutput::class));

		$this->assertSame([], $store->saves);
	}
}
