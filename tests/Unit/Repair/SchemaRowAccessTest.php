<?php

/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Repair;

use JsonSerializable;
use OCA\OpenRegister\Kernel\Contracts\Value\ObjectSaveOptions;
use OCA\Portaliq\Kernel\Contracts\PortalRegisterContextInterface;
use OCA\Portaliq\Repair\SchemaRowAccess;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use RuntimeException;

/**
 * The shared row reader and writer of the repair steps: paging, entity
 * serialisation, and the failure paths that log and carry on.
 *
 * @spec exclude Shared row helpers of the repair steps; the @spec of each step covers what it repairs.
 */
class SchemaRowAccessTest extends TestCase {
	private function user(PortalRegisterContextInterface $context, LoggerInterface $logger): object {
		return new class($context, $logger) {
			use SchemaRowAccess;

			private const REGISTER = 'portaliq';
			private const PAGE = 2;
			private const MAX_PAGES = 3;
			private const ROWS_UNREADABLE_LOG = 'rows unreadable';
			private const WRITE_FAILED_LOG = 'write failed';

			public function __construct(private readonly PortalRegisterContextInterface $context, private readonly LoggerInterface $logger) {
			}

			public function read(object $service, string $schema): array {
				return $this->rows($service, $schema);
			}

			public function write(object $service, string $schema, array $row, array $fields): bool {
				return $this->writeFields($service, $schema, $row, $fields);
			}
		};
	}//end user()

	private function context(bool $applies = true): PortalRegisterContextInterface {
		$context = $this->createMock(PortalRegisterContextInterface::class);
		$context->method('apply')->willReturn($applies);

		return $context;
	}//end context()

	private function pagedService(array $pages): object {
		return new class($pages) {
			public array $offsets = [];

			public function __construct(private array $pages) {
			}

			public function findAll(array $config, bool $_rbac, bool $_multitenancy): array {
				$this->offsets[] = $config['offset'];

				return array_shift($this->pages) ?? [];
			}
		};
	}//end pagedService()

	public function testEveryPageIsReadUntilAShortPageEndsIt(): void {
		$service = $this->pagedService([[['id' => 'a'], ['id' => 'b']], [['id' => 'c']]]);
		$rows    = $this->user($this->context(), $this->createMock(LoggerInterface::class))->read($service, 'x');

		$this->assertSame([['id' => 'a'], ['id' => 'b'], ['id' => 'c']], $rows);
		$this->assertSame([0, 2], $service->offsets);
	}//end testEveryPageIsReadUntilAShortPageEndsIt()

	public function testReadingStopsAtTheMaximumNumberOfPages(): void {
		$full    = [['id' => 'a'], ['id' => 'b']];
		$service = $this->pagedService([$full, $full, $full, $full, $full]);
		$rows    = $this->user($this->context(), $this->createMock(LoggerInterface::class))->read($service, 'x');

		$this->assertCount(6, $rows);
		$this->assertSame([0, 2, 4], $service->offsets);
	}//end testReadingStopsAtTheMaximumNumberOfPages()

	public function testEntitiesAreSerialisedAndOtherEntriesDropped(): void {
		$entity  = new class implements JsonSerializable {
			public function jsonSerialize(): array {
				return ['id' => 'entity'];
			}
		};
		$service = $this->pagedService([[$entity, 'junk']]);
		$rows    = $this->user($this->context(), $this->createMock(LoggerInterface::class))->read($service, 'x');

		$this->assertSame([['id' => 'entity']], $rows);
	}//end testEntitiesAreSerialisedAndOtherEntriesDropped()

	public function testASchemaThatDoesNotApplyReadsNothing(): void {
		$service = $this->pagedService([[['id' => 'a']]]);
		$rows    = $this->user($this->context(false), $this->createMock(LoggerInterface::class))->read($service, 'x');

		$this->assertSame([], $rows);
		$this->assertSame([], $service->offsets);
	}//end testASchemaThatDoesNotApplyReadsNothing()

	public function testAReadFailureIsLoggedAndTheRowsSoFarKept(): void {
		$service = new class {
			private int $calls = 0;

			public function findAll(array $config, bool $_rbac, bool $_multitenancy): array {
				if (++$this->calls === 2) {
					throw new RuntimeException('boom');
				}

				return [['id' => 'a'], ['id' => 'b']];
			}
		};
		$logger  = $this->createMock(LoggerInterface::class);
		$logger->expects($this->once())->method('info')->with('rows unreadable', ['schema' => 'x', 'reason' => 'boom']);

		$this->assertSame([['id' => 'a'], ['id' => 'b']], $this->user($this->context(), $logger)->read($service, 'x'));
	}//end testAReadFailureIsLoggedAndTheRowsSoFarKept()

	public function testAFieldIsWrittenOntoTheRowByItsUuid(): void {
		$service = new class {
			public ?array $saved = null;

			public ?ObjectSaveOptions $options = null;

			public function saveObject(array $object, ObjectSaveOptions $options, bool $_rbac, bool $_multitenancy): void {
				$this->saved   = $object;
				$this->options = $options;
			}
		};
		$user    = $this->user($this->context(), $this->createMock(LoggerInterface::class));

		$ok = $user->write($service, 'x', ['@self' => ['uuid' => 'u-1'], 'name' => 'old', 'keep' => 1], ['name' => 'new']);

		$this->assertTrue($ok);
		$this->assertSame(['name' => 'new', 'keep' => 1], $service->saved);
		$this->assertSame('u-1', $service->options->uuid);
	}//end testAFieldIsWrittenOntoTheRowByItsUuid()

	public function testARowWithoutAnIdentifierIsNotWritten(): void {
		$service = new class {
			public function saveObject(): void {
				throw new RuntimeException('must not be called');
			}
		};

		$this->assertFalse($this->user($this->context(), $this->createMock(LoggerInterface::class))->write($service, 'x', ['name' => 'a'], ['name' => 'b']));
	}//end testARowWithoutAnIdentifierIsNotWritten()

	public function testAWriteFailureIsLoggedAndReportedAsNotWritten(): void {
		$service = new class {
			public function saveObject(array $object, ObjectSaveOptions $options, bool $_rbac, bool $_multitenancy): void {
				throw new RuntimeException('denied');
			}
		};
		$logger  = $this->createMock(LoggerInterface::class);
		$logger->expects($this->once())->method('warning')->with('write failed', ['uuid' => 'u-2', 'schema' => 'x', 'reason' => 'denied']);

		$this->assertFalse($this->user($this->context(), $logger)->write($service, 'x', ['id' => 'u-2'], []));
	}//end testAWriteFailureIsLoggedAndReportedAsNotWritten()

	public function testASchemaThatDoesNotApplyIsNotWritten(): void {
		$service = new class {
			public function saveObject(): void {
				throw new RuntimeException('must not be called');
			}
		};

		$this->assertFalse($this->user($this->context(false), $this->createMock(LoggerInterface::class))->write($service, 'x', ['id' => 'u-3'], []));
	}//end testASchemaThatDoesNotApplyIsNotWritten()
}//end class
