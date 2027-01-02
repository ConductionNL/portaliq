<?php

/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Repair;

use OCA\Portaliq\Kernel\Contracts\PortalRegisterContextInterface;
use OCA\Portaliq\Repair\RegisterRepairStep;
use OCP\Migration\IOutput;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use RuntimeException;

/**
 * The shared write of the repair steps: one row back to its schema, a warning instead of an exception.
 *
 * @spec exclude Shared base of the repair steps; the @spec of each step covers what it repairs.
 */
class RegisterRepairStepStoreRowTest extends TestCase {

	private function step(LoggerInterface $logger): object {
		return new class (
			$this->createMock(ContainerInterface::class),
			$this->createMock(PortalRegisterContextInterface::class),
			$logger
		) extends RegisterRepairStep {
			public function getName(): string {
				return 'save row probe';
			}

			public function run(IOutput $output): void {
			}

			public function save(object $objectService, array $row, string $uuid): bool {
				return $this->storeRow(
					objectService: $objectService,
					row: $row,
					uuid: $uuid,
					target: ['register' => 'portaliq', 'schema' => 'portalPage'],
					failureLog: 'probe failed'
				);
			}
		};
	}

	public function testRowIsSavedToItsRegisterAndSchemaWithoutRbac(): void {
		$logger = $this->createMock(LoggerInterface::class);
		$logger->expects($this->never())->method('warning');

		$saved = null;
		$objectService = new class ($saved) {
			public function __construct(public mixed &$saved) {
			}

			public function saveObject(object|array $object, object $options, bool $_rbac, bool $_multitenancy): void {
				$this->saved = ['object' => $object, 'options' => $options, 'rbac' => $_rbac, 'tenancy' => $_multitenancy];
			}
		};

		$this->assertTrue($this->step($logger)->save($objectService, ['title' => 'Page'], 'uuid-1'));
		$this->assertSame(['title' => 'Page'], $saved['object']);
		$this->assertFalse($saved['rbac']);
		$this->assertFalse($saved['tenancy']);
		$this->assertSame('uuid-1', $saved['options']->uuid);
	}

	public function testFailedWriteIsLoggedWithTheUuidAndReportedAsNotSaved(): void {
		$logger = $this->createMock(LoggerInterface::class);
		$logger->expects($this->once())
			->method('warning')
			->with('probe failed', ['uuid' => 'uuid-2', 'reason' => 'disk full']);

		$objectService = new class {
			public function saveObject(object|array $object, object $options, bool $_rbac, bool $_multitenancy): void {
				throw new RuntimeException('disk full');
			}
		};

		$this->assertFalse($this->step($logger)->save($objectService, ['title' => 'Page'], 'uuid-2'));
	}
}
