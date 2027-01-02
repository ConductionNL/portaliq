<?php

/**
 * Tests the shared row store of the repair steps' paging trait.
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Repair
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
 * @spec exclude Shared paging helper of the repair steps; the @spec of each step covers what it repairs.
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Repair;

use OCA\Portaliq\Repair\PagedSchemaRead;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use RuntimeException;

class PagedSchemaReadSaveRowTest extends TestCase {

	/**
	 * A class that uses the trait the way a repair step does.
	 *
	 * @param LoggerInterface $logger The logger.
	 *
	 * @return object
	 */
	private function step(LoggerInterface $logger): object {
		return new class($logger) {
			use PagedSchemaRead;

			private const SCHEMA = 'portalPage';
			private const REGISTER = 'portaliq';
			private const PAGE = 100;
			private const MAX_PAGES = 10;
			private const EMPTY_PAGE_LOG = 'none';

			public object $context;

			/**
			 * The step.
			 *
			 * @param LoggerInterface $logger The logger.
			 */
			public function __construct(private LoggerInterface $logger) {
			}

			/**
			 * Store a row through the trait.
			 *
			 * @param object               $objectService The object service.
			 * @param array<string, mixed> $row           The row.
			 *
			 * @return bool
			 */
			public function store(object $objectService, array $row): bool {
				return $this->saveRow(objectService: $objectService, row: $row, uuid: 'u-1', failure: 'could not store');
			}

			/**
			 * Read a row's uuid through the trait.
			 *
			 * @param array<string, mixed> $row The row.
			 *
			 * @return string
			 */
			public function uuid(array $row): string {
				return $this->storedUuid(row: $row);
			}
		};
	}

	/**
	 * A stored row is saved under its uuid, in the step's register and schema.
	 *
	 * @return void
	 */
	public function testStoresTheRowUnderItsUuid(): void {
		$service = new class {
			public array $saved = [];

			public function saveObject(object|array $object, object $options, bool $_rbac, bool $_multitenancy): void {
				$this->saved[] = ['object' => $object, 'options' => $options, 'rbac' => $_rbac, 'multitenancy' => $_multitenancy];
			}
		};

		$result = $this->step($this->createMock(LoggerInterface::class))->store($service, ['title' => 'A']);

		$this->assertTrue($result);
		$this->assertCount(1, $service->saved);
		$this->assertSame(['title' => 'A'], $service->saved[0]['object']);
		$this->assertFalse($service->saved[0]['rbac']);
		$this->assertFalse($service->saved[0]['multitenancy']);
	}

	/**
	 * A refused save is logged with the uuid and the reason, and reports false.
	 *
	 * @return void
	 */
	public function testALoggedWarningNamesTheRefusedRow(): void {
		$service = new class {
			public function saveObject(object|array $object, object $options, bool $_rbac, bool $_multitenancy): void {
				throw new RuntimeException('register locked');
			}
		};
		$logger = $this->createMock(LoggerInterface::class);
		$logger->expects($this->once())
			->method('warning')
			->with('could not store', ['uuid' => 'u-1', 'reason' => 'register locked']);

		$this->assertFalse($this->step($logger)->store($service, ['title' => 'A']));
	}

	/**
	 * The uuid comes from `@self` first, then its id, then the row's id, else nothing.
	 *
	 * @return void
	 */
	public function testTheUuidIsReadFromSelfThenFromTheRow(): void {
		$step = $this->step($this->createMock(LoggerInterface::class));

		$this->assertSame('a', $step->uuid(['@self' => ['uuid' => 'a', 'id' => 'b'], 'id' => 'c']));
		$this->assertSame('b', $step->uuid(['@self' => ['id' => 'b'], 'id' => 'c']));
		$this->assertSame('c', $step->uuid(['id' => 'c']));
		$this->assertSame('', $step->uuid(['title' => 'no id']));
	}
}
