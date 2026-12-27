<?php

/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Controller;

use OCA\Portaliq\Controller\StaffRowWrite;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use RuntimeException;

/**
 * Staff authoring saves a new row of the controller's schema and answers it,
 * or answers a 500 that does not leak why the save failed.
 *
 * @spec exclude Shared write helper; the @spec of each calling method covers the behaviour it writes for.
 */
class StaffRowWriteTest extends TestCase {

	/**
	 * A host of the trait with a store that is absent, saves or throws.
	 *
	 * @param object|null     $store  The object service, or null for none.
	 * @param LoggerInterface $logger The logger.
	 *
	 * @return object
	 */
	private function host(?object $store, LoggerInterface $logger): object {
		return new class($store, $logger) {

			use StaffRowWrite;

			private const REGISTER = 'portaliq';

			private const SCHEMA = 'page';

			public function __construct(private readonly ?object $store, private readonly LoggerInterface $logger) {
			}

			private function objectService(): ?object {
				return $this->store;
			}

			private function normalise(mixed $row): array {
				return ['normalised' => $row];
			}

			public function create(array $object, string $failure): mixed {
				return $this->createRow($object, $failure);
			}
		};
	}//end host()

	/**
	 * Without an object store the answer is a 500 and nothing is logged.
	 *
	 * @return void
	 */
	public function testAbsentStoreIsAServerError(): void {
		$logger = $this->createMock(LoggerInterface::class);
		$logger->expects($this->never())->method('error');

		$response = $this->host(null, $logger)->create(['title' => 'x'], 'save failed');

		$this->assertSame(500, $response->getStatus());
		$this->assertSame(['error' => 'server_error'], $response->getData());
	}//end testAbsentStoreIsAServerError()

	/**
	 * A failing save is logged with its reason, and the caller sees only the generic error.
	 *
	 * @return void
	 */
	public function testFailingSaveIsLoggedAndNotEchoed(): void {
		$store = new class {

			public function saveObject(array $object, object $options, bool $_rbac, bool $_multitenancy): never {
				throw new RuntimeException('duplicate key secret');
			}
		};
		$logger = $this->createMock(LoggerInterface::class);
		$logger->expects($this->once())->method('error')->with('save failed', ['reason' => 'duplicate key secret']);

		$response = $this->host($store, $logger)->create(['title' => 'x'], 'save failed');

		$this->assertSame(500, $response->getStatus());
		$this->assertSame(['error' => 'server_error'], $response->getData());
	}//end testFailingSaveIsLoggedAndNotEchoed()

	/**
	 * A saved row is answered normalised, and was saved unscoped on the controller's schema.
	 *
	 * @return void
	 */
	public function testSavedRowIsAnsweredNormalised(): void {
		$store = new class {

			/**
			 * The arguments of the save.
			 *
			 * @var array<string, mixed>
			 */
			public array $saved = [];

			public function saveObject(array $object, object $options, bool $_rbac, bool $_multitenancy): array {
				$this->saved = ['object' => $object, 'options' => $options, 'rbac' => $_rbac, 'multitenancy' => $_multitenancy];
				return ['id' => 'row-1'] + $object;
			}
		};

		$response = $this->host($store, $this->createMock(LoggerInterface::class))->create(['title' => 'Welkom'], 'save failed');

		$this->assertSame(200, $response->getStatus());
		$this->assertSame(['normalised' => ['id' => 'row-1', 'title' => 'Welkom']], $response->getData());
		$this->assertSame(['title' => 'Welkom'], $store->saved['object']);
		$this->assertFalse($store->saved['rbac']);
		$this->assertFalse($store->saved['multitenancy']);
	}//end testSavedRowIsAnsweredNormalised()
}//end class
