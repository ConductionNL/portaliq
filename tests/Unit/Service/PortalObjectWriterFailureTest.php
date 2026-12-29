<?php

/**
 * PortalObjectWriter where OpenRegister is missing or fails: the anonymous
 * create, the count, the delete and the ownership read all fail closed, and a
 * write runs inside the write context when the writer has one.
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service;

use OCA\OpenRegister\Kernel\Contracts\Value\ObjectDeletion;
use OCA\OpenRegister\Kernel\Contracts\Value\ObjectFindOptions;
use OCA\OpenRegister\Kernel\Contracts\Value\ObjectSaveOptions;
use OCA\Portaliq\Service\PortalObjectWriter;
use OCA\Portaliq\Service\PortalWriteContext;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use RuntimeException;

/**
 * @covers \OCA\Portaliq\Service\PortalObjectWriter
 * @uses \OCA\Portaliq\Service\UnownedSaveOptions
 * @uses \OCA\Portaliq\Service\PortalRowRefs
 * @uses \OCA\Portaliq\Service\Tenancy\PortalTenantContext
 * @uses \OCA\Portaliq\Service\PortalWriteContext
 * @uses \OCA\Portaliq\Service\PortalRowRefs
 */
final class PortalObjectWriterFailureTest extends TestCase {
	/**
	 * The warnings logged.
	 *
	 * @var array<int, array{message: string, context: array<string, mixed>}>
	 */
	private array $warned = [];

	/**
	 * Without OpenRegister an anonymous create stores nothing and a count is 0.
	 *
	 * @return void
	 */
	public function testWithoutOpenRegisterNothingIsStoredOrCounted(): void {
		$container = $this->createMock(ContainerInterface::class);
		$container->method('get')->willThrowException(new RuntimeException('OR not installed'));
		$writer = new PortalObjectWriter($container, $this->logger());

		$this->assertNull($writer->createAnonymousObject('portaliq', 'exampleDocument', ['title' => 'X']));
		$this->assertSame(0, $writer->countObjects('portaliq', 'portalAudit', ['verb' => 'login']));
		$this->assertSame([], $this->warned);
	}//end testWithoutOpenRegisterNothingIsStoredOrCounted()

	/**
	 * A failing anonymous save is logged with the schema and answers null.
	 *
	 * @return void
	 */
	public function testAFailingAnonymousSaveAnswersNull(): void {
		$store  = $this->store(fail: true);
		$writer = $this->writer($store);

		$this->assertNull($writer->createAnonymousObject('portaliq', 'exampleDocument', ['title' => 'X']));
		$this->assertSame([['message' => 'Portaliq: OR anonymous write failed', 'context' => ['schema' => 'exampleDocument', 'reason' => 'store down']]], $this->warned);
	}//end testAFailingAnonymousSaveAnswersNull()

	/**
	 * A count asks OpenRegister's own count for the register, schema and filters.
	 *
	 * @return void
	 */
	public function testACountAsksOpenRegistersCount(): void {
		$store = $this->store();

		$this->assertSame(7, $this->writer($store)->countObjects('portaliq', 'portalAudit', ['verb' => 'login']));
		$this->assertSame(['register' => 'portaliq', 'schema' => 'portalAudit', 'config' => ['filters' => ['verb' => 'login']]], $store->counted);
	}//end testACountAsksOpenRegistersCount()

	/**
	 * A failing count is 0 and logged.
	 *
	 * @return void
	 */
	public function testAFailingCountIsZero(): void {
		$store = $this->store(fail: true);

		$this->assertSame(0, $this->writer($store)->countObjects('portaliq', 'portalAudit'));
		$this->assertSame('Portaliq: OR count failed', $this->warned[0]['message']);
		$this->assertSame('portalAudit', $this->warned[0]['context']['schema']);
	}//end testAFailingCountIsZero()

	/**
	 * A delete OpenRegister refuses answers false and is logged.
	 *
	 * @return void
	 */
	public function testAFailingDeleteAnswersFalse(): void {
		$store       = $this->store(fail: true);
		$store->rows = [['@self' => ['id' => 'mine'], 'subjectRef' => 's1', 'organisation' => 'org-1']];

		$this->assertFalse($this->writer($store)->deleteObject('portaliq', 'portalMessage', 'subjectRef', 's1', 'org-1', 'mine'));
		$this->assertSame('Portaliq: OR delete failed', end($this->warned)['message']);
	}//end testAFailingDeleteAnswersFalse()

	/**
	 * An ownership read that throws, or answers no row, updates nothing.
	 *
	 * @return void
	 */
	public function testAnUnreadableRowIsNeverUpdated(): void {
		$store           = $this->store();
		$store->findFail = true;
		$this->assertNull($this->writer($store)->updateObject('portaliq', 'portalMessage', 'subjectRef', 's1', 'org-1', 'mine', ['title' => 'Y']));
		$this->assertContains('Portaliq: OR ownership read failed', array_column($this->warned, 'message'));
		$this->assertSame([], $store->saved);

		$store       = $this->store();
		$store->rows = [['@self' => ['id' => 'mine'], 'scalar' => true]];
		$store->answerScalar = true;
		$this->assertNull($this->writer($store)->updateObject('portaliq', 'portalMessage', 'subjectRef', 's1', 'org-1', 'mine', ['title' => 'Y']));
		$this->assertSame([], $store->saved);

		$store               = $this->store();
		$store->answerOther  = true;
		$this->assertNull($this->writer($store)->updateObject('portaliq', 'portalMessage', 'subjectRef', 's1', 'org-1', 'mine', ['title' => 'Y']), 'a row under another id is not the one asked for');
		$this->assertSame([], $store->saved);
	}//end testAnUnreadableRowIsNeverUpdated()

	/**
	 * With a write context, the save runs inside it.
	 *
	 * @return void
	 */
	public function testASaveRunsInsideTheWriteContext(): void {
		$store   = $this->store();
		$context = new PortalWriteContext();
		$store->context = $context;
		$writer  = new PortalObjectWriter($this->container($store), $this->logger(), null, $context);

		$saved = $writer->createAnonymousObject('portaliq', 'exampleDocument', ['title' => 'X']);

		$this->assertSame('X', $saved['title']);
		$this->assertSame([true], $store->activeDuringSave);
		$this->assertFalse($context->isActive(), 'the context closes after the write');
	}//end testASaveRunsInsideTheWriteContext()

	/**
	 * A recording object service.
	 *
	 * @param bool $fail Whether save, count and delete throw.
	 *
	 * @return object
	 */
	private function store(bool $fail = false): object {
		return new class ($fail) {
			/**
			 * @var array<int, array<string, mixed>>
			 */
			public array $rows = [];

			/**
			 * @var array<int, array<string, mixed>>
			 */
			public array $saved = [];

			/**
			 * @var array<string, mixed>
			 */
			public array $counted = [];

			/**
			 * @var array<int, bool>
			 */
			public array $activeDuringSave = [];

			public bool $findFail = false;

			public bool $answerScalar = false;

			public bool $answerOther = false;

			public ?PortalWriteContext $context = null;

			private string $register = '';

			private string $schema = '';

			/**
			 * @param bool $fail Whether writes throw.
			 */
			public function __construct(private bool $fail) {
			}

			/**
			 * @return mixed
			 */
			public function find(string $id, ?ObjectFindOptions $options = null, bool $_rbac = true, bool $_multitenancy = true): mixed {
				if ($this->findFail === true) {
					throw new RuntimeException('read down');
				}

				if ($this->answerScalar === true) {
					return 'not a row';
				}

				if ($this->answerOther === true) {
					return ['@self' => ['id' => 'other', 'uuid' => 'other'], 'id' => 'other', 'subjectRef' => 's1', 'organisation' => 'org-1'];
				}

				foreach ($this->rows as $row) {
					if (($row['@self']['id'] ?? null) === $id) {
						return $row;
					}
				}

				return null;
			}

			/**
			 * @param array<string, mixed> $object The object.
			 *
			 * @return array<string, mixed>
			 */
			public function saveObject(array $object, ObjectSaveOptions $options = new ObjectSaveOptions(), bool $_rbac = true, bool $_multitenancy = true): array {
				if ($this->context !== null) {
					$this->activeDuringSave[] = $this->context->isActive();
				}

				if ($this->fail === true) {
					throw new RuntimeException('store down');
				}

				$this->saved[] = $object;
				return $object + ['id' => 'new-1'];
			}

			public function setRegister(string $register): void {
				$this->register = $register;
			}

			public function setSchema(string $schema): void {
				$this->schema = $schema;
			}

			/**
			 * @param array<string, mixed> $config The config.
			 */
			public function count(array $config = []): int {
				if ($this->fail === true) {
					throw new RuntimeException('count down');
				}

				$this->counted = ['register' => $this->register, 'schema' => $this->schema, 'config' => $config];
				return 7;
			}

			public function deleteObject(ObjectDeletion $deletion, bool $_rbac = true, bool $_multitenancy = true): bool {
				throw new RuntimeException('delete down');
			}
		};
	}//end store()

	/**
	 * A container answering the store for every id.
	 *
	 * @param object $store The store.
	 *
	 * @return ContainerInterface
	 */
	private function container(object $store): ContainerInterface {
		$container = $this->createMock(ContainerInterface::class);
		$container->method('get')->willReturn($store);

		return $container;
	}//end container()

	/**
	 * The writer over the store, without a write context.
	 *
	 * @param object $store The store.
	 *
	 * @return PortalObjectWriter
	 */
	private function writer(object $store): PortalObjectWriter {
		return new PortalObjectWriter($this->container($store), $this->logger());
	}//end writer()

	/**
	 * A logger recording warnings.
	 *
	 * @return LoggerInterface
	 */
	private function logger(): LoggerInterface {
		$this->warned = [];
		$logger       = $this->createMock(LoggerInterface::class);
		$logger->method('warning')->willReturnCallback(
			function (string $message, array $context = []): void {
				$this->warned[] = ['message' => $message, 'context' => $context];
			}
		);

		return $logger;
	}//end logger()
}//end class
