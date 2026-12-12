<?php

// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Listener;

use OCA\Portaliq\Listener\SchemaIdMemo;
use PHPUnit\Framework\TestCase;

/**
 * The schema id lookup the write guards share: one mapper question per
 * mapper and slug, misses asked again.
 */
class SchemaIdMemoTest extends TestCase {

	/**
	 * A fake schema mapper that counts its questions and answers from a map.
	 *
	 * @param array<string, int|null> $ids The id per slug, null for none.
	 *
	 * @return object
	 */
	private static function mapper(array $ids): object {
		return new class($ids) {
			/** @var array<int, array<string, string>> */
			public array $asked = [];

			/** @var array<string, array{0: string, 1: string}> Owner (application, slug) per schema id. */
			public array $owners = [];

			/** @var array<int, string> The ids find() was asked for. */
			public array $found = [];

			/**
			 * @param array<string, int|null> $ids The id per slug.
			 */
			public function __construct(public array $ids) {
			}

			/**
			 * The schema with the id, as OpenRegister's find() gives it.
			 */
			public function find(string|int $id, ?array $_extend = [], bool $_rbac = true, bool $_multitenancy = true): object {
				$this->found[] = (string)$id;
				if (isset($this->owners[(string)$id]) === false) {
					throw new \RuntimeException('Schema not found');
				}

				return new class(...$this->owners[(string)$id]) {
					public function __construct(private string $application, private string $slug) {
					}

					public function getApplication(): string {
						return $this->application;
					}

					public function getSlug(): string {
						return $this->slug;
					}
				};
			}

			/**
			 * The schema with the slug, or null.
			 */
			public function findByApplicationAndSlug(string $slug, string $application): ?object {
				$this->asked[] = ['slug' => $slug, 'application' => $application];
				$id = ($this->ids[$slug] ?? null);
				if ($id === null) {
					return null;
				}

				return new class($id) {
					public function __construct(private int $id) {
					}

					public function getId(): int {
						return $this->id;
					}
				};
			}
		};
	}//end mapper()

	public function testAFoundSchemaIsAskedOncePerMapper(): void {
		$mapper = self::mapper(['portal' => 7, 'page' => 9]);

		$this->assertSame('7', (new SchemaIdMemo())->idOf(mapper: $mapper, slug: 'portal'));
		$this->assertSame('7', (new SchemaIdMemo())->idOf(mapper: $mapper, slug: 'portal'));
		$this->assertSame('9', (new SchemaIdMemo())->idOf(mapper: $mapper, slug: 'page'));
		$this->assertSame('9', (new SchemaIdMemo())->idOf(mapper: $mapper, slug: 'page'));

		$this->assertSame(
			[['slug' => 'portal', 'application' => 'portaliq'], ['slug' => 'page', 'application' => 'portaliq']],
			$mapper->asked
		);
	}//end testAFoundSchemaIsAskedOncePerMapper()

	public function testAMissingSchemaIsAskedAgainSoALaterImportCounts(): void {
		$mapper = self::mapper(['media' => null]);

		$this->assertNull((new SchemaIdMemo())->idOf(mapper: $mapper, slug: 'media'));
		$mapper->ids['media'] = 12;
		$this->assertSame('12', (new SchemaIdMemo())->idOf(mapper: $mapper, slug: 'media'));
		$this->assertCount(2, $mapper->asked);
	}//end testAMissingSchemaIsAskedAgainSoALaterImportCounts()

	public function testAnotherMapperStartsEmpty(): void {
		$first  = self::mapper(['portal' => 7]);
		$second = self::mapper(['portal' => 8]);

		$this->assertSame('7', (new SchemaIdMemo())->idOf(mapper: $first, slug: 'portal'));
		$this->assertSame('8', (new SchemaIdMemo())->idOf(mapper: $second, slug: 'portal'));
		$this->assertCount(1, $second->asked);
	}//end testAnotherMapperStartsEmpty()
	public function testAnotherAppsSchemaIsAnsweredWithoutASlugLookup(): void {
		$mapper = self::mapper(['portal' => 7]);
		$mapper->owners['40'] = ['openregister', 'portal'];
		$mapper->owners['41'] = ['portaliq', 'page'];

		$this->assertFalse((new SchemaIdMemo())->isSchema(mapper: $mapper, schemaId: '40', slug: 'portal'));
		$this->assertFalse((new SchemaIdMemo())->isSchema(mapper: $mapper, schemaId: '41', slug: 'portal'));
		$this->assertSame([], $mapper->asked);
		$this->assertTrue((new SchemaIdMemo())->isForeign(mapper: $mapper, schemaId: '40'));
		$this->assertFalse((new SchemaIdMemo())->isForeign(mapper: $mapper, schemaId: '41'));
	}//end testAnotherAppsSchemaIsAnsweredWithoutASlugLookup()

	public function testAPossibleMatchIsStillComparedById(): void {
		$mapper = self::mapper(['portal' => 7]);
		$mapper->owners['7'] = ['portaliq', 'Portal'];
		// A second portaliq row under the same slug is not the guarded one.
		$mapper->owners['8'] = ['portaliq', 'portal'];

		$this->assertTrue((new SchemaIdMemo())->isSchema(mapper: $mapper, schemaId: '7', slug: 'portal'));
		$this->assertFalse((new SchemaIdMemo())->isSchema(mapper: $mapper, schemaId: '8', slug: 'portal'));
		$this->assertCount(1, $mapper->asked);
	}//end testAPossibleMatchIsStillComparedById()

	public function testAnUnreadableSchemaFallsBackToTheSlugLookup(): void {
		$mapper = self::mapper(['portal' => 7]);

		$this->assertTrue((new SchemaIdMemo())->isSchema(mapper: $mapper, schemaId: '7', slug: 'portal'));
		$this->assertFalse((new SchemaIdMemo())->isSchema(mapper: $mapper, schemaId: 'not-an-id', slug: 'portal'));
		$this->assertFalse((new SchemaIdMemo())->isSchema(mapper: $mapper, schemaId: '', slug: 'portal'));
		$this->assertFalse((new SchemaIdMemo())->isForeign(mapper: $mapper, schemaId: '9'));
		// A schema with no owner recorded is left to the slug lookup too.
		$mapper->owners['10'] = ['', 'portal'];
		$this->assertFalse((new SchemaIdMemo())->isForeign(mapper: $mapper, schemaId: '10'));
		$this->assertSame(['7', '9', '10'], $mapper->found);
	}//end testAnUnreadableSchemaFallsBackToTheSlugLookup()
}//end class
