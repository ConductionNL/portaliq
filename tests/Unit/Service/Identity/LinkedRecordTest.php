<?php

/**
 * Tests for LinkedRecord (details-from-linked-record T1).
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Service\Identity
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @link https://conduction.nl
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Identity;

use DateTimeImmutable;
use OCA\Portaliq\Service\Identity\LinkedRecord;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use RuntimeException;

class LinkedRecordTest extends TestCase {

	public function testTheLinkComesFromTheFirstNamespaceThatNamesAllThree(): void {
		$records = new LinkedRecord(container: $this->emptyContainer());

		$this->assertNull(actual: $records->linkOf(account: []));
		$this->assertNull(actual: $records->linkOf(account: ['claims' => ['dossiq' => ['objectRegister' => 'dossiq', 'objectId' => 'x']]]));
		$this->assertSame(
			expected: ['register' => 'dossiq', 'schema' => 'kvkCompany', 'id' => 'abc'],
			actual: $records->linkOf(account: ['claims' => [
				'other'  => ['organisationName' => 'Ander'],
				'dossiq' => ['objectRegister' => ' dossiq ', 'objectSchema' => 'kvkCompany', 'objectId' => 'abc'],
			]])
		);
	}//end testTheLinkComesFromTheFirstNamespaceThatNamesAllThree()

	public function testWithoutOpenRegisterTheRecordCannotBeRead(): void {
		$records = new LinkedRecord(container: $this->emptyContainer());

		$this->assertNull(actual: $records->read(link: ['register' => 'r', 'schema' => 's', 'id' => 'i']));
	}//end testWithoutOpenRegisterTheRecordCannotBeRead()

	public function testAnEntitysDataLeavesItsSelfOutAndSaysWhenItChanged(): void {
		$entity = new class {
			public function getObject(): array {
				return ['tradeName' => 'Bakkerij', '@self' => ['owner' => 'admin']];
			}

			public function getUpdated(): DateTimeImmutable {
				return new DateTimeImmutable('2026-12-06T09:14:00+00:00');
			}
		};

		$this->assertSame(
			expected: ['tradeName' => 'Bakkerij', '_updated' => '2026-12-06T09:14:00+00:00'],
			actual: LinkedRecord::dataOf(entity: $entity)
		);
		$this->assertNull(actual: LinkedRecord::dataOf(entity: null));
	}//end testAnEntitysDataLeavesItsSelfOutAndSaysWhenItChanged()

	public function testWithoutItsOwnMomentTheRecordTakesTheOneItsSelfNames(): void {
		$entity = new class {
			public function getObject(): array {
				return ['tradeName' => 'Bakkerij', '@self' => ['updated' => '2026-12-06T09:14:00+00:00']];
			}

			public function getUpdated(): ?DateTimeImmutable {
				return null;
			}
		};

		$this->assertSame(
			expected: ['tradeName' => 'Bakkerij', '_updated' => '2026-12-06T09:14:00+00:00'],
			actual: LinkedRecord::dataOf(entity: $entity)
		);
	}//end testWithoutItsOwnMomentTheRecordTakesTheOneItsSelfNames()

	public function testAMomentGivenAsTextIsKeptAndNoMomentAddsNone(): void {
		$text = new class {
			public function getObject(): array {
				return ['a' => 1];
			}

			public function getUpdated(): string {
				return '2026-12-06 09:14:00';
			}
		};
		$none = new class {
			public function getObject(): array {
				return ['a' => 1, '@self' => ['updated' => 'not a moment']];
			}
		};

		$this->assertSame(expected: ['a' => 1, '_updated' => '2026-12-06 09:14:00'], actual: LinkedRecord::dataOf(entity: $text));
		$this->assertSame(expected: ['a' => 1], actual: LinkedRecord::dataOf(entity: $none));
	}//end testAMomentGivenAsTextIsKeptAndNoMomentAddsNone()

	public function testANamespaceThatIsNotAListIsPassedOver(): void {
		$records = new LinkedRecord(container: $this->emptyContainer());

		$this->assertSame(
			expected: ['register' => 'r', 'schema' => 's', 'id' => 'i'],
			actual: $records->linkOf(account: ['claims' => ['broken' => 'text', 'dossiq' => ['objectRegister' => 'r', 'objectSchema' => 's', 'objectId' => 'i']]])
		);
		$this->assertNull(actual: $records->linkOf(account: ['claims' => 'text']));
	}//end testANamespaceThatIsNotAListIsPassedOver()

	public function testTheRecordIsReadUnscopedAndUnrenderedThroughOpenRegister(): void {
		$service = new class {
			/**
			 * @var array<string,mixed>
			 */
			public array $asked = [];

			public function find(string $id, object $options, bool $_rbac = true, bool $_multitenancy = true): object {
				$this->asked = ['id' => $id, 'register' => $options->register, 'schema' => $options->schema, 'render' => $options->render, 'rbac' => $_rbac, 'multi' => $_multitenancy];
				return new class {
					public function getObject(): array {
						return ['tradeName' => 'Bakkerij', '@self' => ['created' => '2026-01-02T03:04:05+00:00']];
					}
				};
			}
		};

		$data = (new LinkedRecord(container: $this->containerWith($service)))->read(link: ['register' => 'r', 'schema' => 's', 'id' => 'i']);

		$this->assertSame(expected: ['tradeName' => 'Bakkerij', '_updated' => '2026-01-02T03:04:05+00:00'], actual: $data);
		$this->assertSame(expected: ['id' => 'i', 'register' => 'r', 'schema' => 's', 'render' => false, 'rbac' => false, 'multi' => false], actual: $service->asked);
	}//end testTheRecordIsReadUnscopedAndUnrenderedThroughOpenRegister()

	public function testARecordThatCannotBeFoundReadsAsNull(): void {
		$service = new class {
			public function find(string $id, object $options, bool $_rbac = true, bool $_multitenancy = true): object {
				throw new RuntimeException('gone');
			}
		};

		$this->assertNull(actual: (new LinkedRecord(container: $this->containerWith($service)))->read(link: ['register' => 'r', 'schema' => 's', 'id' => 'i']));
		$this->assertNull(actual: (new LinkedRecord(container: $this->containerWith(new \stdClass())))->read(link: ['register' => 'r', 'schema' => 's', 'id' => 'i']));
	}//end testARecordThatCannotBeFoundReadsAsNull()

	public function testAnEntityWhoseObjectIsNotAListHasNoData(): void {
		$entity = new class {
			public function getObject(): string {
				return 'text';
			}
		};

		$this->assertNull(actual: LinkedRecord::dataOf(entity: $entity));
	}//end testAnEntityWhoseObjectIsNotAListHasNoData()

	private function containerWith(object $service): ContainerInterface {
		$container = $this->createMock(ContainerInterface::class);
		$container->method('get')->willReturn($service);

		return $container;
	}//end containerWith()

	private function emptyContainer(): ContainerInterface {
		return new class implements ContainerInterface {
			public function get(string $id): mixed {
				throw new RuntimeException('none');
			}

			public function has(string $id): bool {
				return false;
			}
		};
	}//end emptyContainer()
}//end class
