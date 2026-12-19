<?php

// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Listener;

use OCA\OpenRegister\Db\ObjectEntity;
use OCA\OpenRegister\Db\Schema;
use OCA\OpenRegister\Db\SchemaMapper;
use OCA\OpenRegister\Event\ObjectCreatedEvent;
use OCA\OpenRegister\Event\ObjectCreatingEvent;
use OCA\OpenRegister\Event\ObjectDeletedEvent;
use OCA\OpenRegister\Event\ObjectDeletingEvent;
use OCA\OpenRegister\Event\ObjectUpdatedEvent;
use OCA\OpenRegister\Event\ObjectUpdatingEvent;
use OCA\Portaliq\Kernel\Contracts\PortalAdminGrantsInterface;
use OCA\Portaliq\Kernel\Contracts\PortalAdminWriteGateInterface;
use OCA\Portaliq\Listener\GatedSchemaSlugs;
use OCA\Portaliq\Listener\PortalAdminListener;
use OCA\Portaliq\Service\Tenancy\PortalAdminGroups;
use OCP\EventDispatcher\Event;
use PHPUnit\Framework\Attributes\CoversClass;
use OCA\Portaliq\Listener\SchemaIdMemo;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use RuntimeException;

/**
 * The portal admin listener: the write gate's refusal stops a pre-write event,
 * and a written portal's admin groups go to the grants.
 *
 * @spec openspec/changes/archive/2026-11-29-operate-portals-per-organisation/specs/portal-tenancy/spec.md#requirement-each-organisation-looks-after-its-own-portal-on-a-shared-installation-req-opo-005
 */
#[CoversClass(PortalAdminListener::class)]
#[UsesClass(PortalAdminGroups::class)]
#[UsesClass(SchemaIdMemo::class)]
#[\PHPUnit\Framework\Attributes\UsesClass(\OCA\Portaliq\Listener\GatedSchemaSlugs::class)]
class PortalAdminListenerTest extends TestCase {

	/**
	 * Schema id per gated slug.
	 *
	 * @var array<string, int>
	 */
	private const IDS = ['page' => 11, 'portal' => 12];


	/**
	 * Skip when OpenRegister's classes are not available.
	 *
	 * @return void
	 */
	protected function setUp(): void {
		if (class_exists(ObjectCreatingEvent::class) === false) {
			$this->markTestSkipped('OpenRegister is not installed in this environment.');
		}
	}//end setUp()


	/**
	 * A refused create is stopped with the gate's message.
	 *
	 * @return void
	 */
	public function testARefusedCreateIsStopped(): void {
		$gate = $this->createMock(PortalAdminWriteGateInterface::class);
		$gate->expects($this->once())->method('refusal')
			->with('page', ['title' => 'Home', 'id' => 'o1'], null)
			->willReturn('Not your portal.');

		$event = new ObjectCreatingEvent($this->entity(schema: 11, data: ['title' => 'Home']));
		$this->listener(gate: $gate)->handle($event);

		$this->assertTrue($event->isPropagationStopped());
		$this->assertSame(['message' => 'Not your portal.'], $event->getErrors());
	}//end testARefusedCreateIsStopped()


	/**
	 * An allowed delete passes untouched.
	 *
	 * @return void
	 */
	public function testAnAllowedDeletePasses(): void {
		$gate = $this->createMock(PortalAdminWriteGateInterface::class);
		$gate->expects($this->once())->method('refusal')->with('portal', ['id' => 'o1'], null)->willReturn(null);

		$event = new ObjectDeletingEvent($this->entity(schema: 12, data: null));
		$this->listener(gate: $gate)->handle($event);

		$this->assertFalse($event->isPropagationStopped());
	}//end testAnAllowedDeletePasses()


	/**
	 * An update hands the gate the row before the write.
	 *
	 * @return void
	 */
	public function testAnUpdatePassesThePreviousRow(): void {
		$gate = $this->createMock(PortalAdminWriteGateInterface::class);
		$gate->expects($this->once())->method('refusal')
			->with('page', ['portal' => 'b', 'id' => 'o1'], ['portal' => 'a', 'id' => 'o1'])
			->willReturn('Moved out of your portal.');

		$event = new ObjectUpdatingEvent($this->entity(schema: 11, data: ['portal' => 'b']), $this->entity(schema: 11, data: ['portal' => 'a']));
		$this->listener(gate: $gate)->handle($event);

		$this->assertTrue($event->isPropagationStopped());
		$this->assertSame(['message' => 'Moved out of your portal.'], $event->getErrors());
	}//end testAnUpdatePassesThePreviousRow()


	/**
	 * An ungated schema is neither checked nor granted, and the schemas are
	 * looked up only once.
	 *
	 * @return void
	 */
	public function testAnUngatedSchemaIsIgnored(): void {
		$gate = $this->createMock(PortalAdminWriteGateInterface::class);
		$gate->expects($this->never())->method('refusal');
		$grants = $this->createMock(PortalAdminGrantsInterface::class);
		$grants->expects($this->never())->method('apply');

		$listener = $this->listener(gate: $gate, grants: $grants);
		$event    = new ObjectCreatingEvent($this->entity(schema: 99, data: ['x' => 1]));
		$listener->handle($event);
		$listener->handle(new ObjectCreatedEvent($this->entity(schema: 99, data: ['x' => 1])));
		$listener->handle(new ObjectCreatedEvent($this->entity(schema: 11, data: ['x' => 1])));

		$this->assertFalse($event->isPropagationStopped());
	}//end testAnUngatedSchemaIsIgnored()


	/**
	 * A created portal grants its admin groups.
	 *
	 * @return void
	 */
	public function testACreatedPortalGrantsItsGroups(): void {
		$grants = $this->createMock(PortalAdminGrantsInterface::class);
		$grants->expects($this->once())->method('apply')->with('north', ['admins-north'], '');

		$row = ['slug' => 'north', 'adminGroups' => ['admins-north', ' ']];
		$this->listener(grants: $grants)->handle(new ObjectCreatedEvent($this->entity(schema: 12, data: $row)));
	}//end testACreatedPortalGrantsItsGroups()


	/**
	 * A deleted portal removes the grants of its slug.
	 *
	 * @return void
	 */
	public function testADeletedPortalRemovesItsGrants(): void {
		$grants = $this->createMock(PortalAdminGrantsInterface::class);
		$grants->expects($this->once())->method('apply')->with('', ['g1'], 'north');

		$row = ['slug' => 'north', 'adminGroups' => ['g1']];
		$this->listener(grants: $grants)->handle(new ObjectDeletedEvent($this->entity(schema: 12, data: $row)));
	}//end testADeletedPortalRemovesItsGrants()


	/**
	 * A renamed portal moves the grants from the old slug.
	 *
	 * @return void
	 */
	public function testARenamedPortalPassesThePreviousSlug(): void {
		$grants = $this->createMock(PortalAdminGrantsInterface::class);
		$grants->expects($this->once())->method('apply')->with('south', [], 'north');

		$event = new ObjectUpdatedEvent($this->entity(schema: 12, data: ['slug' => 'south']), $this->entity(schema: 12, data: ['slug' => 'north']));
		$this->listener(grants: $grants)->handle($event);
	}//end testARenamedPortalPassesThePreviousSlug()


	/**
	 * A failed schema lookup is logged, lets the write through and is retried.
	 *
	 * @return void
	 */
	public function testAFailedSchemaLookupIsLoggedAndRetried(): void {
		$container = $this->createMock(ContainerInterface::class);
		$container->expects($this->exactly(2))->method('get')->willThrowException(new RuntimeException('no mapper'));
		$logger = $this->createMock(LoggerInterface::class);
		$logger->expects($this->exactly(2))->method('warning')
			->with('Portaliq: the portal admin listener could not read the schemas', ['reason' => 'no mapper']);
		$gate = $this->createMock(PortalAdminWriteGateInterface::class);
		$gate->expects($this->never())->method('refusal');

		$listener = new PortalAdminListener(new GatedSchemaSlugs($container, $logger), $gate, $this->createMock(PortalAdminGrantsInterface::class));
		$event    = new ObjectCreatingEvent($this->entity(schema: 11, data: []));
		$listener->handle($event);
		$listener->handle(new ObjectCreatingEvent($this->entity(schema: 11, data: [])));

		$this->assertFalse($event->isPropagationStopped());
	}//end testAFailedSchemaLookupIsLoggedAndRetried()


	/**
	 * Another event is ignored.
	 *
	 * @return void
	 */
	public function testAnotherEventIsIgnored(): void {
		$container = $this->createMock(ContainerInterface::class);
		$container->expects($this->never())->method('get');

		$listener = new PortalAdminListener(new GatedSchemaSlugs($container, $this->createMock(LoggerInterface::class)), $this->createMock(PortalAdminWriteGateInterface::class), $this->createMock(PortalAdminGrantsInterface::class));
		$listener->handle(new Event());
		$this->addToAssertionCount(1);
	}//end testAnotherEventIsIgnored()


	/**
	 * An entity of a schema.
	 *
	 * @param int                       $schema The schema id.
	 * @param array<string, mixed>|null $data   The fields.
	 *
	 * @return ObjectEntity
	 */
	private function entity(int $schema, ?array $data): ObjectEntity {
		$entity = new ObjectEntity();
		$entity->setUuid('o1');
		$entity->setSchema((string)$schema);
		if ($data !== null) {
			$entity->setObject($data);
		}

		return $entity;
	}//end entity()


	/**
	 * The listener over the page and portal schemas.
	 *
	 * @param PortalAdminWriteGateInterface|null $gate   The gate.
	 * @param PortalAdminGrantsInterface|null    $grants The grants.
	 *
	 * @return PortalAdminListener
	 */
	private function listener(?PortalAdminWriteGateInterface $gate=null, ?PortalAdminGrantsInterface $grants=null): PortalAdminListener {
		$schemas = $this->getMockBuilder(SchemaMapper::class)->disableOriginalConstructor()->onlyMethods(['findByApplicationAndSlug'])->getMock();
		$schemas->expects($this->exactly(count(PortalAdminGrantsInterface::GATED)))->method('findByApplicationAndSlug')
			->willReturnCallback(static function (string $slug, string $application): ?Schema {
				if ($application !== 'portaliq' || isset(self::IDS[$slug]) === false) {
					return null;
				}

				$schema = new Schema();
				$schema->setId(self::IDS[$slug]);
				return $schema;
			});
		$container = $this->createMock(ContainerInterface::class);
		$container->expects($this->once())->method('get')->with('OCA\\OpenRegister\\Db\\SchemaMapper')->willReturn($schemas);

		return new PortalAdminListener(
			new GatedSchemaSlugs($container, $this->createMock(LoggerInterface::class)),
			($gate ?? $this->createMock(PortalAdminWriteGateInterface::class)),
			($grants ?? $this->createMock(PortalAdminGrantsInterface::class))
		);
	}//end listener()
}//end class
