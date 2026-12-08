<?php

/**
 * Audience Media Reader: the reads that fail or hold nothing to list.
 *
 * @category Tests
 * @package  OCA\Portaliq\Tests\Unit\Service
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
 * @spec openspec/changes/archive/2026-11-29-documents-grouped-per-record/tasks.md#task-3
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service;

use OCA\Portaliq\Service\AudienceMediaReader;
use OCA\Portaliq\Service\PortalFileReader;
use OCP\IUserManager;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use RuntimeException;
use stdClass;

/**
 * A failed schema lookup or object read shows nothing and is logged; an
 * object without an id or a usable title is not listed; a medium without a
 * file does not open.
 *
 * @covers \OCA\Portaliq\Service\AudienceMediaReader
 * @uses   \OCA\Portaliq\Service\OpenRegisterReadQuestion
 */
final class AudienceMediaReaderEdgesTest extends TestCase {

	private const SUBJECT = ['subjectRef' => 'fatima', 'provider' => 'nextcloud'];

	private LoggerInterface&MockObject $logger;

	private PortalFileReader&MockObject $files;

	/**
	 * The reader over the given OpenRegister stand-ins.
	 *
	 * @param array<string, object|\Throwable> $services Service id to stand-in, or what get() throws.
	 *
	 * @return AudienceMediaReader
	 */
	private function reader(array $services): AudienceMediaReader {
		$container = $this->createMock(ContainerInterface::class);
		$container->method('get')->willReturnCallback(
			static function (string $id) use ($services): object {
				$service = $services[$id] ?? new RuntimeException('absent: ' . $id);
				if ($service instanceof \Throwable) {
					throw $service;
				}

				return $service;
			}
		);
		$users = $this->createMock(IUserManager::class);
		$users->method('userExists')->willReturn(true);
		$this->files  = $this->createMock(PortalFileReader::class);
		$this->logger = $this->createMock(LoggerInterface::class);

		return new AudienceMediaReader(container: $container, users: $users, files: $this->files, logger: $this->logger);
	}

	private static function schemas(): object {
		return new class {
			public function findBySlug(string $slug, int $limit, int $offset, bool $_rbac, bool $_multitenancy): array {
				return [new stdClass()];
			}
		};
	}

	private static function objectService(mixed $rows): object {
		return new class ($rows) {
			public function __construct(private mixed $rows) {
			}

			public function setRegister(string $register): void {
			}

			public function setSchema(string $schema): void {
			}

			public function findAll(array $config, bool $_rbac=true, bool $_multitenancy=true): mixed {
				return $this->rows;
			}
		};
	}

	private static function allowAll(): object {
		return new class {
			public function hasPermission(object $schema, string $action, ?string $userId=null, ?string $objectOwner=null, bool $_rbac=true, ?object $object=null, ?string $register=null): bool {
				return true;
			}
		};
	}

	private static function medium(string $uuid, mixed $data): object {
		return new class ($uuid, $data) {
			public function __construct(private string $uuid, private mixed $data) {
			}

			public function getUuid(): string {
				return $this->uuid;
			}

			public function getObject(): mixed {
				return $this->data;
			}
		};
	}

	public function testAFailedSchemaLookupShowsNothingAndIsLogged(): void {
		$reader = $this->reader(['OCA\\OpenRegister\\Db\\SchemaMapper' => new RuntimeException('db down')]);
		$this->logger->expects($this->once())->method('warning')
			->with('Portaliq: media schema lookup failed', ['schema' => 'paper', 'reason' => 'db down']);

		$this->assertSame([], $reader->list(subject: self::SUBJECT, register: 'media', schema: 'paper'));
	}

	public function testAFailedObjectReadShowsNothingAndIsLogged(): void {
		$reader = $this->reader([
			'OCA\\OpenRegister\\Db\\SchemaMapper' => self::schemas(),
			'OCA\\OpenRegister\\Service\\ObjectService' => new RuntimeException('read failed'),
		]);
		$this->logger->expects($this->once())->method('warning')
			->with('Portaliq: media read failed', ['register' => 'media', 'schema' => 'paper', 'reason' => 'read failed']);

		$this->assertSame([], $reader->list(subject: self::SUBJECT, register: 'media', schema: 'paper'));
	}

	public function testAnObjectServiceAnswerThatIsNoListShowsNothing(): void {
		$reader = $this->reader([
			'OCA\\OpenRegister\\Db\\SchemaMapper' => self::schemas(),
			'OCA\\OpenRegister\\Service\\ObjectService' => self::objectService(null),
		]);
		$this->files->expects($this->never())->method('listFiles');

		$this->assertSame([], $reader->list(subject: self::SUBJECT, register: 'media', schema: 'paper'));
	}

	public function testObjectsWithoutAnIdOrATitleAreNotListed(): void {
		$reader = $this->reader([
			'OCA\\OpenRegister\\Db\\SchemaMapper' => self::schemas(),
			'OCA\\OpenRegister\\Service\\ObjectService' => self::objectService([
				new stdClass(),
				'not an object',
				self::medium('notitle', ['title' => ['not', 'text']]),
				self::medium('nodata', null),
				self::medium('numbered', ['title' => 42, 'date' => ['x']]),
			]),
			'OCA\\OpenRegister\\Service\\Object\\PermissionHandler' => self::allowAll(),
		]);
		$this->files->method('listFiles')->willReturnCallback(
			static fn (string $register, string $schema, string $id): array => match ($id) {
				'nodata' => [['id' => 3, 'name' => 'scan.pdf', 'size' => 'big']],
				default => [['id' => 1]],
			}
		);

		$this->assertSame(
			[
				['id' => 'nodata', 'title' => 'scan.pdf', 'kind' => 'document', 'date' => ''],
				['id' => 'numbered', 'title' => '42', 'kind' => 'document', 'date' => ''],
			],
			$reader->list(subject: self::SUBJECT, register: 'media', schema: 'paper')
		);
	}

	public function testAMediumWithoutAFileDoesNotOpen(): void {
		$reader = $this->reader([
			'OCA\\OpenRegister\\Db\\SchemaMapper' => self::schemas(),
			'OCA\\OpenRegister\\Service\\ObjectService' => self::objectService([self::medium('empty', []), self::medium('nullid', [])]),
			'OCA\\OpenRegister\\Service\\Object\\PermissionHandler' => self::allowAll(),
		]);
		$this->files->method('listFiles')->willReturnCallback(
			static fn (string $register, string $schema, string $id): array => ($id === 'nullid' ? [['id' => null]] : [])
		);
		$this->files->expects($this->never())->method('streamFile');

		$this->assertNull($reader->open(subject: self::SUBJECT, register: 'media', schema: 'paper', id: 'empty'));
		$this->assertNull($reader->open(subject: self::SUBJECT, register: 'media', schema: 'paper', id: 'nullid'));
		$this->assertNull($reader->open(subject: self::SUBJECT, register: 'media', schema: 'paper', id: ''));
	}
}
