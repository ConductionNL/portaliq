<?php

// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Listener;

use OCA\OpenRegister\Db\ObjectEntity;
use OCA\OpenRegister\Db\Schema;
use OCA\OpenRegister\Db\SchemaMapper;
use OCA\OpenRegister\Event\ObjectCreatingEvent;
use OCA\OpenRegister\Event\ObjectUpdatingEvent;
use OCA\Portaliq\Listener\PagePortalGuardListener;
use OCA\Portaliq\Service\PortalSlugLookup;
use OCA\Portaliq\Service\ScopedCollectionReaderInterface;
use OCP\EventDispatcher\Event;
use OCP\IL10N;
use PHPUnit\Framework\Attributes\CoversClass;
use OCA\Portaliq\Listener\SchemaIdMemo;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use RuntimeException;

/**
 * A page that names a portal no portal object carries is refused when it is
 * saved, so a typed slug cannot store a page nobody sees. Checked with the
 * real OpenRegister event classes.
 *
 * @spec openspec/changes/archive/2026-11-25-portal-cms-admin-ui/specs/portaliq-cms/spec.md#requirement-publishing-must-refuse-content-that-would-render-broken
 */
#[CoversClass(PagePortalGuardListener::class)]
#[UsesClass(PortalSlugLookup::class)]
#[UsesClass(SchemaIdMemo::class)]
class PagePortalGuardListenerTest extends TestCase {

	private const PAGE_SCHEMA = 64;

	/**
	 * The guard listens on the creating and the updating event.
	 *
	 * @return void
	 */
	public function testTheGuardIsRegisteredOnTheCreatingAndUpdatingEvents(): void {
		$source = (string)file_get_contents(filename: __DIR__ . '/../../../lib/Listener/ListenerRegistrar.php') . (string)file_get_contents(filename: __DIR__ . '/../../../lib/Listener/CmsWriteGuardListenerRegistrar.php');

		$this->assertMatchesRegularExpression(
			pattern: '/\[PageRouteGuardListener::class, PagePortalGuardListener::class\] as \$listener\) \{'
				. '\s+\$bind->listenInOwnRegister\(\s+events: \[ObjectCreatingEvent::class, ObjectUpdatingEvent::class\],/',
			string: $source
		);
	}

	/**
	 * A new page on a portal that does not exist is refused, naming the slug.
	 *
	 * @return void
	 */
	public function testANewPageOnAnUnknownPortalIsRefused(): void {
		if (class_exists(class: ObjectCreatingEvent::class) === false) {
			$this->markTestSkipped(message: 'OpenRegister is not installed in this environment.');
		}

		$event = new ObjectCreatingEvent(object: $this->page(portal: 'woo'));

		$this->listener()->handle(event: $event);

		$this->assertTrue(condition: $event->isPropagationStopped());
		$this->assertSame(
			expected: 'There is no portal woo. Choose one of the existing portals.',
			actual: $event->getErrors()['message']
		);
	}

	/**
	 * A new page on an existing portal passes.
	 *
	 * @return void
	 */
	public function testANewPageOnAnExistingPortalPasses(): void {
		if (class_exists(class: ObjectCreatingEvent::class) === false) {
			$this->markTestSkipped(message: 'OpenRegister is not installed in this environment.');
		}

		$event = new ObjectCreatingEvent(object: $this->page(portal: 'open-tilburg'));

		$this->listener()->handle(event: $event);

		$this->assertFalse(condition: $event->isPropagationStopped());
	}

	/**
	 * A page moved to a portal that does not exist is refused.
	 *
	 * @return void
	 */
	public function testAPageMovedToAnUnknownPortalIsRefused(): void {
		if (class_exists(class: ObjectUpdatingEvent::class) === false) {
			$this->markTestSkipped(message: 'OpenRegister is not installed in this environment.');
		}

		$event = new ObjectUpdatingEvent(newObject: $this->page(portal: 'woo'), oldObject: $this->page(portal: 'open-tilburg'));

		$this->listener()->handle(event: $event);

		$this->assertTrue(condition: $event->isPropagationStopped());
	}

	/**
	 * A page saved again on the portal it already had is not re-checked.
	 *
	 * @return void
	 */
	public function testAPageKeepingItsPortalIsNotRechecked(): void {
		if (class_exists(class: ObjectUpdatingEvent::class) === false) {
			$this->markTestSkipped(message: 'OpenRegister is not installed in this environment.');
		}

		$event = new ObjectUpdatingEvent(newObject: $this->page(portal: 'woo'), oldObject: $this->page(portal: 'woo'));

		$this->listener()->handle(event: $event);

		$this->assertFalse(condition: $event->isPropagationStopped());
	}

	/**
	 * Another schema's object is left alone.
	 *
	 * @return void
	 */
	public function testAnotherSchemasObjectIsLeftAlone(): void {
		if (class_exists(class: ObjectEntity::class) === false) {
			$this->markTestSkipped(message: 'OpenRegister is not installed in this environment.');
		}

		$entity = $this->page(portal: 'woo');
		$entity->setSchema('12');
		$event = new ObjectCreatingEvent(object: $entity);

		$this->listener()->handle(event: $event);

		$this->assertFalse(condition: $event->isPropagationStopped());
	}

	/**
	 * An object without a schema is no page: on an unknown portal it is still left alone.
	 *
	 * @return void
	 */
	public function testAnObjectWithoutASchemaIsLeftAlone(): void {
		if (class_exists(class: ObjectEntity::class) === false) {
			$this->markTestSkipped(message: 'OpenRegister is not installed in this environment.');
		}

		$entity = $this->page(portal: 'woo');
		$entity->setSchema('');
		$event = new ObjectCreatingEvent(object: $entity);

		$this->listener()->handle(event: $event);

		$this->assertFalse(condition: $event->isPropagationStopped());
	}//end testAnObjectWithoutASchemaIsLeftAlone()

	/**
	 * An event that is neither the creating nor the updating event is not
	 * looked at: the schema mapper is never asked.
	 *
	 * @return void
	 */
	public function testAnUnrelatedEventIsIgnored(): void {
		$container = $this->createMock(originalClassName: ContainerInterface::class);
		$container->expects($this->never())->method('get');
		$portals = $this->createMock(originalClassName: ScopedCollectionReaderInterface::class);
		$portals->expects($this->never())->method('readCollection');

		$listener = new PagePortalGuardListener(
			container: $container,
			portals: $portals,
			l10n: $this->createMock(originalClassName: IL10N::class),
			logger: new NullLogger()
		);

		$event = new Event();
		$listener->handle(event: $event);

		$this->assertFalse(condition: $event->isPropagationStopped());
	}

	/**
	 * A page schema that cannot be read guards nothing and is logged.
	 *
	 * @return void
	 */
	public function testAnUnreadablePageSchemaGuardsNothingAndIsLogged(): void {
		if (class_exists(class: ObjectCreatingEvent::class) === false) {
			$this->markTestSkipped(message: 'OpenRegister is not installed in this environment.');
		}

		$container = $this->createMock(originalClassName: ContainerInterface::class);
		$container->method('get')->willThrowException(new RuntimeException('no mapper'));
		$portals = $this->createMock(originalClassName: ScopedCollectionReaderInterface::class);
		$portals->expects($this->never())->method('readCollection');
		$logger = $this->createMock(originalClassName: LoggerInterface::class);
		$logger->expects($this->once())->method('warning')->with(
			'Portaliq: page portal guard could not read the schema',
			['reason' => 'no mapper']
		);

		$listener = new PagePortalGuardListener(
			container: $container,
			portals: $portals,
			l10n: $this->createMock(originalClassName: IL10N::class),
			logger: $logger
		);

		$event = new ObjectCreatingEvent(object: $this->page(portal: 'woo'));
		$listener->handle(event: $event);

		$this->assertFalse(condition: $event->isPropagationStopped());
	}

	/**
	 * A page entity of the guarded schema on this portal.
	 *
	 * @param string $portal The portal slug the page names.
	 *
	 * @return ObjectEntity The entity.
	 */
	private function page(string $portal): ObjectEntity {
		$entity = new ObjectEntity();
		$entity->setUuid('p-1');
		$entity->setSchema((string)self::PAGE_SCHEMA);
		$entity->setObject(['portal' => $portal, 'title' => 'Pagina', 'route' => '/pagina', 'status' => 'draft']);

		return $entity;
	}

	/**
	 * The listener over portaliq's page schema, with one portal `open-tilburg`.
	 *
	 * @return PagePortalGuardListener The listener.
	 */
	private function listener(): PagePortalGuardListener {
		$schema = new Schema();
		$schema->setId(self::PAGE_SCHEMA);
		$schemas = $this->getMockBuilder(className: SchemaMapper::class)
			->disableOriginalConstructor()
			->onlyMethods(methods: ['findByApplicationAndSlug'])
			->getMock();
		$schemas->method('findByApplicationAndSlug')->willReturn($schema);
		$container = $this->createMock(originalClassName: ContainerInterface::class);
		$container->method('get')->willReturn($schemas);

		$portals = $this->createMock(originalClassName: ScopedCollectionReaderInterface::class);
		$portals->method('readCollection')->willReturnCallback(
			static fn (string $register, string $schema, string $scopeField, string $subjectRef): array => array_values(
				array_filter(array: [['slug' => 'open-tilburg']], callback: static fn (array $row): bool => $row['slug'] === $subjectRef)
			)
		);

		$l10n = $this->createMock(originalClassName: IL10N::class);
		$l10n->method('t')->willReturnCallback(
			static fn (string $text, array $params = []): string => vsprintf(format: $text, values: $params)
		);

		return new PagePortalGuardListener(
			container: $container,
			portals: $portals,
			l10n: $l10n,
			logger: new NullLogger()
		);
	}
}
