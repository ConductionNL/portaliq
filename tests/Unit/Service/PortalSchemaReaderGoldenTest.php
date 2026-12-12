<?php

/**
 * PortalSchemaReader::readSchema(): every way the schema mapper is reached,
 * and what it answers.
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
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service;

use OCA\Portaliq\Service\PortalSchemaReader;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use RuntimeException;

/**
 * The schema read, as recorded.
 */
class PortalSchemaReaderGoldenTest extends TestCase {
	/**
	 * A reader over a container that answers as given.
	 *
	 * @param mixed $service What the container answers for the schema mapper, or an exception.
	 *
	 * @return PortalSchemaReader
	 */
	private function reader(mixed $service): PortalSchemaReader {
		$container = $this->createMock(ContainerInterface::class);
		if ($service instanceof \Throwable) {
			$container->method('get')->willThrowException($service);
		} else {
			$container->method('get')->with('OCA\\OpenRegister\\Db\\SchemaMapper')->willReturn($service);
		}

		return new PortalSchemaReader($container, $this->createMock(LoggerInterface::class));
	}//end reader()

	/**
	 * No mapper, a mapper that is no object, an empty or failing lookup, and
	 * a found schema.
	 *
	 * @return void
	 */
	public function testEveryWayTheMapperIsReachedReadsAsRecorded(): void {
		$this->assertNull($this->reader(new RuntimeException('no openregister'))->readSchema('case'));
		$this->assertNull($this->reader('not an object')->readSchema('case'));
		$this->assertNull($this->reader(new RuntimeException('never asked'))->readSchema(''));

		$mapper = new class {
			/**
			 * The calls, in order.
			 *
			 * @var array<int, array<string, mixed>>
			 */
			public array $calls = [];

			public function findBySlug(string $slug, int $limit, int $offset, bool $_rbac, bool $_multitenancy): array {
				$this->calls[] = compact('slug', 'limit', 'offset', '_rbac', '_multitenancy');
				if ($slug === 'boom') {
					throw new RuntimeException('down');
				}

				if ($slug === 'none') {
					return [];
				}

				return [new class { public function jsonSerialize(): array { return ['slug' => 'case', 'properties' => []]; } }];
			}
		};
		$reader = $this->reader($mapper);
		$this->assertSame(['slug' => 'case', 'properties' => []], $reader->readSchema('case'));
		$this->assertNull($reader->readSchema('none'));
		$this->assertNull($reader->readSchema('boom'));
		$this->assertSame(['slug' => 'case', 'limit' => 1, 'offset' => 0, '_rbac' => false, '_multitenancy' => false], $mapper->calls[0]);
	}//end testEveryWayTheMapperIsReachedReadsAsRecorded()

	/**
	 * OpenRegister stores a `$ref` as the referenced schema's id; the read
	 * gives it back as that schema's slug, for a property and its items.
	 * A slug, a path and an id that does not resolve stay as they are.
	 *
	 * @return void
	 */
	public function testAnIdRefReadsAsTheReferencedSchemasSlug(): void {
		$mapper = new class {
			/**
			 * The ids looked up, in order.
			 *
			 * @var array<int, int>
			 */
			public array $found = [];

			/**
			 * The destination schema, with references by id.
			 *
			 * @param string $slug          The slug.
			 * @param int    $limit         The limit.
			 * @param int    $offset        The offset.
			 * @param bool   $_rbac         RBAC.
			 * @param bool   $_multitenancy Multitenancy.
			 *
			 * @return array<int, object>
			 */
			public function findBySlug(string $slug, int $limit, int $offset, bool $_rbac, bool $_multitenancy): array {
				return [new class {
					/**
					 * @return array<string, mixed>
					 */
					public function jsonSerialize(): array {
						return ['slug' => 'case', 'properties' => [
							'caseType' => ['type' => 'string', '$ref' => 107],
							'parties' => ['type' => 'array', 'items' => ['$ref' => '108']],
							'other' => ['$ref' => 108],
							'gone' => ['$ref' => 999],
							'bySlug' => ['$ref' => 'status'],
							'byPath' => ['$ref' => '#/components/schemas/role'],
							'title' => ['type' => 'string'],
						],
						];
					}
				},
				];
			}

			/**
			 * A schema by id, answering its slug through a magic getter.
			 *
			 * @param int        $id            The id.
			 * @param array|null $_extend       Extends.
			 * @param bool       $_rbac         RBAC.
			 * @param bool       $_multitenancy Multitenancy.
			 *
			 * @return object
			 */
			public function find(int $id, ?array $_extend, bool $_rbac, bool $_multitenancy): object {
				$this->found[] = $id;
				$slugs = [107 => 'caseType', 108 => 'party'];
				if (isset($slugs[$id]) === false) {
					throw new RuntimeException('not found');
				}

				return new class($slugs[$id]) {
					/**
					 * @param string $slug The slug.
					 */
					public function __construct(private string $slug) {
					}

					/**
					 * @param string            $name      The method.
					 * @param array<int, mixed> $arguments Its arguments.
					 *
					 * @return mixed
					 */
					public function __call(string $name, array $arguments): mixed {
						return $this->slug;
					}
				};
			}
		};

		$properties = $this->reader(service: $mapper)->readSchema(slug: 'case')['properties'];

		$this->assertSame(expected: 'caseType', actual: $properties['caseType']['$ref']);
		$this->assertSame(expected: 'party', actual: $properties['parties']['items']['$ref']);
		$this->assertSame(expected: 'party', actual: $properties['other']['$ref']);
		$this->assertSame(expected: 999, actual: $properties['gone']['$ref']);
		$this->assertSame(expected: 'status', actual: $properties['bySlug']['$ref']);
		$this->assertSame(expected: '#/components/schemas/role', actual: $properties['byPath']['$ref']);
		$this->assertSame(expected: ['type' => 'string'], actual: $properties['title']);
		// Each id is looked up once per request.
		$this->assertSame(expected: [107, 108, 999], actual: $mapper->found);
	}//end testAnIdRefReadsAsTheReferencedSchemasSlug()

	/**
	 * A match that does not serialise to an array is no schema; a schema
	 * without properties, and a property that is not an object, are left
	 * as they are.
	 *
	 * @return void
	 */
	public function testAnUnserialisableMatchAndOddPropertiesAreLeftAlone(): void {
		$mapper = new class {
			/**
			 * What each slug finds.
			 *
			 * @param string $slug          The slug.
			 * @param int    $limit         The limit.
			 * @param int    $offset        The offset.
			 * @param bool   $_rbac         RBAC.
			 * @param bool   $_multitenancy Multitenancy.
			 *
			 * @return array<int, mixed>
			 */
			public function findBySlug(string $slug, int $limit, int $offset, bool $_rbac, bool $_multitenancy): array {
				return match ($slug) {
					'plain' => [['slug' => 'plain']],
					'scalar' => [new class { public function jsonSerialize(): string { return 'case'; } }],
					'bare' => [new class { public function jsonSerialize(): array { return ['slug' => 'bare', 'properties' => 'none']; } }],
					default => [new class { public function jsonSerialize(): array { return ['slug' => 'odd', 'properties' => ['title' => 'string', 'n' => ['type' => 'integer']]]; } }],
				};
			}

			/**
			 * Never asked: no property names a reference.
			 *
			 * @return never
			 */
			public function find(): never {
				throw new RuntimeException('no reference to resolve');
			}
		};
		$reader = $this->reader($mapper);

		$this->assertNull($reader->readSchema('plain'));
		$this->assertNull($reader->readSchema('scalar'));
		$this->assertSame(['slug' => 'bare', 'properties' => 'none'], $reader->readSchema('bare'));
		$this->assertSame(['slug' => 'odd', 'properties' => ['title' => 'string', 'n' => ['type' => 'integer']]], $reader->readSchema('odd'));
	}//end testAnUnserialisableMatchAndOddPropertiesAreLeftAlone()
}//end class
