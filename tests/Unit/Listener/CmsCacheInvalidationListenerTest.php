<?php

/**
 * CmsCacheInvalidationListenerTest
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Listener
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

namespace OCA\Portaliq\Tests\Unit\Listener;

use OCA\OpenRegister\Db\ObjectEntity;
use OCA\OpenRegister\Event\ObjectCreatedEvent;
use OCA\OpenRegister\Event\ObjectDeletedEvent;
use OCA\OpenRegister\Event\ObjectUpdatedEvent;
use OCA\Portaliq\Listener\CmsCacheInvalidationListener;
use OCA\Portaliq\Service\CmsReader;
use OCA\Portaliq\Service\PublishedPortals;
use OCP\EventDispatcher\Event;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use RuntimeException;

/**
 * The listener that keeps a published page from 404ing for a TTL.
 *
 * Its whole job is a side effect, so the assertions are about whether
 * `invalidate()` is called and with what — and, just as importantly, about the
 * cases where it must NOT be called, because an over-eager invalidation is a
 * silent performance regression rather than a visible bug.
 */
class CmsCacheInvalidationListenerTest extends TestCase {

	/**
	 * The reader whose cache is dropped.
	 *
	 * @var CmsReader&MockObject
	 */
	private CmsReader $reader;

	/**
	 * The listener under test.
	 *
	 * @var CmsCacheInvalidationListener
	 */
	private CmsCacheInvalidationListener $listener;


	/**
	 * Build the listener with doubles.
	 *
	 * @return void
	 */
	protected function setUp(): void {
		parent::setUp();

		$this->reader = $this->createMock(CmsReader::class);
		$this->listener = new CmsCacheInvalidationListener(
			reader: $this->reader,
			logger: $this->createMock(LoggerInterface::class)
		);
	}//end setUp()


	/**
	 * Build an ObjectEntity double returning the given data.
	 *
	 * @param array $data The object's data.
	 *
	 * @return ObjectEntity&MockObject The double.
	 */
	private function entity(array $data): ObjectEntity {
		$entity = $this->createMock(ObjectEntity::class);
		$entity->method('getObject')->willReturn($data);

		return $entity;
	}//end entity()


	/**
	 * A content write invalidates that portal.
	 *
	 * @return void
	 */
	public function testACreatedContentObjectInvalidatesItsPortal(): void {
		if (class_exists(ObjectCreatedEvent::class) === false) {
			$this->markTestSkipped('OpenRegister is not installed in this environment.');
		}

		$this->reader->expects($this->once())
			->method('invalidate')
			->with(portal: 'open-tilburg');

		$this->listener->handle(new ObjectCreatedEvent($this->entity(data: ['portal' => 'open-tilburg'])));
	}//end testACreatedContentObjectInvalidatesItsPortal()


	/**
	 * An update invalidates too.
	 *
	 * @return void
	 */
	public function testAnUpdatedContentObjectInvalidatesItsPortal(): void {
		if (class_exists(ObjectUpdatedEvent::class) === false) {
			$this->markTestSkipped('OpenRegister is not installed in this environment.');
		}

		$this->reader->expects($this->once())->method('invalidate')->with(portal: 'open-venray');

		$this->listener->handle(new ObjectUpdatedEvent($this->entity(data: ['portal' => 'open-venray'])));
	}//end testAnUpdatedContentObjectInvalidatesItsPortal()


	/**
	 * A delete invalidates too.
	 *
	 * Easy to forget, and the case that matters most: an unpublished page that
	 * stays in cache is content still being served after someone removed it.
	 *
	 * @return void
	 */
	public function testADeletedContentObjectInvalidatesItsPortal(): void {
		if (class_exists(ObjectDeletedEvent::class) === false) {
			$this->markTestSkipped('OpenRegister is not installed in this environment.');
		}

		$this->reader->expects($this->once())->method('invalidate')->with(portal: 'open-tilburg');

		$this->listener->handle(new ObjectDeletedEvent($this->entity(data: ['portal' => 'open-tilburg'])));
	}//end testADeletedContentObjectInvalidatesItsPortal()


	/**
	 * A shared block has no portal: a write clears every portal of its organisation.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/site-shared-page-blocks/tasks.md#t03
	 */
	public function testSharedBlockWriteClearsEveryPortalOfItsOrganisation(): void {
		if (class_exists(ObjectUpdatedEvent::class) === false) {
			$this->markTestSkipped('OpenRegister is not installed in this environment.');
		}

		$portals = $this->createMock(PublishedPortals::class);
		$portals->method('allPublishedPortals')->willReturn(
			[
				['slug' => 'inwoners', 'organisation' => 'gemeente-voorbeeld'],
				['slug' => 'bedrijven', 'organisation' => 'gemeente-voorbeeld'],
				['slug' => 'noord', 'organisation' => 'gemeente-noord'],
			]
		);
		$cleared = [];
		$this->reader->method('invalidate')->willReturnCallback(
			static function (string $portal) use (&$cleared): void {
				$cleared[] = $portal;
			}
		);
		$listener = new CmsCacheInvalidationListener(reader: $this->reader, logger: $this->createMock(LoggerInterface::class), portals: $portals);

		$listener->handle(new ObjectUpdatedEvent($this->entity(data: ['organisation' => 'gemeente-voorbeeld', 'title' => 'Contact', 'widgets' => []])));

		$this->assertSame(['inwoners', 'bedrijven'], $cleared);
	}//end testSharedBlockWriteClearsEveryPortalOfItsOrganisation()


	/**
	 * A portal object invalidates itself, keyed by its own slug.
	 *
	 * A `portal` has no `portal` property — it IS one — so without the slug
	 * fallback, editing a site's own theme or title would never clear its
	 * cached presentation.
	 *
	 * @return void
	 */
	public function testAPortalObjectInvalidatesItselfByItsSlug(): void {
		if (class_exists(ObjectUpdatedEvent::class) === false) {
			$this->markTestSkipped('OpenRegister is not installed in this environment.');
		}

		$this->reader->expects($this->once())->method('invalidate')->with(portal: 'open-tilburg');

		$this->listener->handle(new ObjectUpdatedEvent($this->entity(data: ['slug' => 'open-tilburg'])));
	}//end testAPortalObjectInvalidatesItselfByItsSlug()


	/**
	 * An object belonging to no portal invalidates nothing.
	 *
	 * OpenRegister emits these events for EVERY object in the instance, most of
	 * which have nothing to do with the CMS. Invalidating on all of them would
	 * make the cache useless while looking perfectly correct.
	 *
	 * @return void
	 */
	public function testAnUnrelatedObjectInvalidatesNothing(): void {
		if (class_exists(ObjectUpdatedEvent::class) === false) {
			$this->markTestSkipped('OpenRegister is not installed in this environment.');
		}

		$this->reader->expects($this->never())->method('invalidate');

		$this->listener->handle(new ObjectUpdatedEvent($this->entity(data: ['title' => 'not content'])));
	}//end testAnUnrelatedObjectInvalidatesNothing()


	/**
	 * An event this listener does not handle is ignored.
	 *
	 * @return void
	 */
	public function testAnUnrelatedEventIsIgnored(): void {
		$this->reader->expects($this->never())->method('invalidate');

		$this->listener->handle(new Event());
	}//end testAnUnrelatedEventIsIgnored()


	/**
	 * A failure in invalidation must never break the write.
	 *
	 * A stale cache is a nuisance. A save that throws because a cache drop
	 * failed is data loss, and it would surface to the editor as "saving does
	 * not work" with no hint that caching is involved.
	 *
	 * @return void
	 */
	public function testAnInvalidationFailureDoesNotBreakTheWrite(): void {
		if (class_exists(ObjectCreatedEvent::class) === false) {
			$this->markTestSkipped('OpenRegister is not installed in this environment.');
		}

		$this->reader->method('invalidate')->willThrowException(new RuntimeException('cache down'));

		$this->listener->handle(new ObjectCreatedEvent($this->entity(data: ['portal' => 'open-tilburg'])));

		// Reaching here without an exception IS the assertion.
		$this->addToAssertionCount(1);
	}//end testAnInvalidationFailureDoesNotBreakTheWrite()


	/**
	 * The declared CMS schemas match the ones the reader caches.
	 *
	 * Pins the list so it cannot drift from the reader's own coverage without
	 * something noticing.
	 *
	 * @return void
	 */
	public function testTheDeclaredCmsSchemasAreTheCachedOnes(): void {
		$this->assertSame(
			['portal', 'menu', 'page', 'glossaryTerm', 'media', 'portalFaq', 'portalFinder', 'sharedBlock', 'form'],
			CmsCacheInvalidationListener::cmsSchemas()
		);
	}//end testTheDeclaredCmsSchemasAreTheCachedOnes()


	/**
	 * A media write drops the portal's cache, so a replaced or unpublished
	 * item stops resolving on its pages at once (site-page-seo-history-and-
	 * media T09).
	 *
	 * @return void
	 */
	public function testAMediaWriteInvalidatesItsPortal(): void {
		if (class_exists(ObjectUpdatedEvent::class) === false) {
			$this->markTestSkipped('OpenRegister is not installed in this environment.');
		}

		$this->reader->expects($this->once())
			->method('invalidate')
			->with(portal: 'gemeente');

		$this->listener->handle(new ObjectUpdatedEvent($this->entity(data: ['portal' => 'gemeente', 'kind' => 'image', 'title' => 'Stadhuis'])));
	}//end testAMediaWriteInvalidatesItsPortal()


	/**
	 * A listener whose schema mapper answers the given owner for schema 42.
	 *
	 * @param array{application: string, slug: string}|null $owner The owner, or null for a lookup that fails.
	 * @param int                                           $finds Counts the mapper's find() calls.
	 *
	 * @return CmsCacheInvalidationListener The listener.
	 */
	private function listenerWithOwner(?array $owner, int &$finds=0): CmsCacheInvalidationListener {
		$mapper = new class ($owner, $finds) {
			/**
			 * @param array{application: string, slug: string}|null $owner The owner.
			 * @param int                                           $finds The call count.
			 */
			public function __construct(private readonly ?array $owner, private int &$finds) {
			}

			/**
			 * @param mixed $id The schema id.
			 *
			 * @return object The schema.
			 */
			public function find(mixed $id, array $extend=[], ?bool $published=null, bool $rbac=true): object {
				$this->finds++;
				if ($this->owner === null) {
					throw new RuntimeException('not found');
				}

				$owner = $this->owner;

				return new class ($owner) {
					/**
					 * @param array{application: string, slug: string} $owner The owner.
					 */
					public function __construct(private readonly array $owner) {
					}

					/**
					 * @return string
					 */
					public function getApplication(): string {
						return $this->owner['application'];
					}

					/**
					 * @return string
					 */
					public function getSlug(): string {
						return $this->owner['slug'];
					}
				};
			}
		};

		$container = $this->createMock(ContainerInterface::class);
		$container->method('get')->willReturn($mapper);

		return new CmsCacheInvalidationListener(
			reader: $this->reader,
			logger: $this->createMock(LoggerInterface::class),
			container: $container
		);
	}//end listenerWithOwner()


	/**
	 * An entity of schema 42 with the given data.
	 *
	 * @param array $data The object's data.
	 *
	 * @return ObjectEntity&MockObject The double.
	 */
	private function entityOfSchema42(array $data): ObjectEntity {
		$entity = $this->entity(data: $data);
		$entity->method('getSchema')->willReturn('42');

		return $entity;
	}//end entityOfSchema42()


	/**
	 * A portaliq schema the cache never reads (a sign-in state) leaves the cache alone.
	 *
	 * @return void
	 */
	public function testAPortaliqSchemaOutsideTheCmsLeavesTheCacheAlone(): void {
		if (class_exists(ObjectCreatedEvent::class) === false) {
			$this->markTestSkipped('OpenRegister is not installed in this environment.');
		}

		$this->reader->expects($this->never())->method('invalidate');

		$this->listenerWithOwner(owner: ['application' => 'portaliq', 'slug' => 'portalOidcState'])
			->handle(new ObjectCreatedEvent($this->entityOfSchema42(data: ['portal' => 'gemeente'])));
	}//end testAPortaliqSchemaOutsideTheCmsLeavesTheCacheAlone()


	/**
	 * Another app's object with a slug leaves the cache alone, even when its schema is called page.
	 *
	 * @return void
	 */
	public function testAnotherAppsObjectLeavesTheCacheAlone(): void {
		if (class_exists(ObjectUpdatedEvent::class) === false) {
			$this->markTestSkipped('OpenRegister is not installed in this environment.');
		}

		$this->reader->expects($this->never())->method('invalidate');

		$this->listenerWithOwner(owner: ['application' => 'opencatalogi', 'slug' => 'page'])
			->handle(new ObjectUpdatedEvent($this->entityOfSchema42(data: ['slug' => 'home'])));
	}//end testAnotherAppsObjectLeavesTheCacheAlone()


	/**
	 * Every CMS schema of portaliq still drops its portal's cache.
	 *
	 * @return void
	 */
	public function testEveryCmsSchemaStillInvalidates(): void {
		if (class_exists(ObjectCreatedEvent::class) === false) {
			$this->markTestSkipped('OpenRegister is not installed in this environment.');
		}

		$schemas = CmsCacheInvalidationListener::cmsSchemas();
		$this->reader->expects($this->exactly(count($schemas)))->method('invalidate')->with(portal: 'gemeente');

		foreach ($schemas as $slug) {
			$this->listenerWithOwner(owner: ['application' => 'PortalIQ', 'slug' => strtoupper($slug)])
				->handle(new ObjectCreatedEvent($this->entityOfSchema42(data: ['portal' => 'gemeente'])));
		}
	}//end testEveryCmsSchemaStillInvalidates()


	/**
	 * An owner that cannot be read keeps the invalidation: stale content is the worse failure.
	 *
	 * @return void
	 */
	public function testAnUnknownOwnerStillInvalidates(): void {
		if (class_exists(ObjectCreatedEvent::class) === false) {
			$this->markTestSkipped('OpenRegister is not installed in this environment.');
		}

		$this->reader->expects($this->exactly(2))->method('invalidate')->with(portal: 'gemeente');

		$this->listenerWithOwner(owner: null)
			->handle(new ObjectCreatedEvent($this->entityOfSchema42(data: ['portal' => 'gemeente'])));
		$this->listenerWithOwner(owner: ['application' => '', 'slug' => 'portalOidcState'])
			->handle(new ObjectCreatedEvent($this->entityOfSchema42(data: ['portal' => 'gemeente'])));
	}//end testAnUnknownOwnerStillInvalidates()


	/**
	 * A schema mapper the container cannot give keeps the invalidation too.
	 *
	 * @return void
	 */
	public function testAnUnreachableSchemaMapperStillInvalidates(): void {
		if (class_exists(ObjectCreatedEvent::class) === false) {
			$this->markTestSkipped('OpenRegister is not installed in this environment.');
		}

		$container = $this->createMock(ContainerInterface::class);
		$container->method('get')->willThrowException(new RuntimeException('no mapper'));
		$this->reader->expects($this->once())->method('invalidate')->with(portal: 'gemeente');

		(new CmsCacheInvalidationListener(
			reader: $this->reader,
			logger: $this->createMock(LoggerInterface::class),
			container: $container
		))->handle(new ObjectCreatedEvent($this->entityOfSchema42(data: ['portal' => 'gemeente'])));
	}//end testAnUnreachableSchemaMapperStillInvalidates()


	/**
	 * A write without a portal never asks for its schema: the check costs such a write nothing.
	 *
	 * @return void
	 */
	public function testAWriteWithoutAPortalDoesNotReadTheSchema(): void {
		if (class_exists(ObjectCreatedEvent::class) === false) {
			$this->markTestSkipped('OpenRegister is not installed in this environment.');
		}

		$finds = 0;
		$this->reader->expects($this->never())->method('invalidate');

		$this->listenerWithOwner(owner: ['application' => 'portaliq', 'slug' => 'portalAccount'], finds: $finds)
			->handle(new ObjectCreatedEvent($this->entityOfSchema42(data: ['email' => 'a@example.org'])));

		$this->assertSame(0, $finds);
	}//end testAWriteWithoutAPortalDoesNotReadTheSchema()


}//end class
