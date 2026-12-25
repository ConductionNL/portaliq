<?php

/**
 * BindingJourneyRefListener: a form binding saved without a journey names
 * the one buildiq authors for its form (buildiq form-journey-for-a-bound-form T04).
 *
 * @category Tests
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
use OCA\OpenRegister\Db\Schema;
use OCA\OpenRegister\Db\SchemaMapper;
use OCA\OpenRegister\Event\ObjectCreatingEvent;
use OCA\OpenRegister\Event\ObjectUpdatingEvent;
use OCA\Portaliq\Kernel\Contracts\BindingJourneyAuthorInterface;
use OCA\Portaliq\Listener\BindingJourneyRefListener;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\Log\NullLogger;

/**
 * The listener fills the journey of a binding being written, and only of a binding.
 *
 * @covers \OCA\Portaliq\Listener\BindingJourneyRefListener
 * @uses \OCA\Portaliq\Listener\SchemaIdMemo
 *
 * @spec openspec/changes/archive/2026-11-30-intake-conditional-questions-and-drafts/specs/portal-intake-form/spec.md#requirement-a-resident-can-save-and-continue-later-req-icq-005
 */
class BindingJourneyRefListenerTest extends TestCase {

	private const BINDING_SCHEMA = 17;

	/**
	 * The listener runs on creating and updating a binding.
	 *
	 * @return void
	 */
	public function testTheListenerIsRegisteredOnTheCreatingAndUpdatingEvents(): void {
		$source  = (string)file_get_contents(__DIR__ . '/../../../lib/Listener/ListenerRegistrar.php') . (string)file_get_contents(__DIR__ . '/../../../lib/Listener/CmsListenerRegistrar.php');
		$pattern = '/events: \[ObjectCreatingEvent::class, ObjectUpdatingEvent::class\],\s+'
			. 'listener: BindingJourneyRefListener::class,\s+registers: ListenerBinding::OWN_REGISTER/';

		$this->assertMatchesRegularExpression(pattern: $pattern, string: $source);
	}//end testTheListenerIsRegisteredOnTheCreatingAndUpdatingEvents()

	/**
	 * A created and an updated binding get their journey; the write goes ahead.
	 *
	 * @return void
	 */
	public function testASavedBindingGetsItsJourneyAndIsNotRefused(): void {
		if (class_exists(ObjectCreatingEvent::class) === false) {
			$this->markTestSkipped(message: 'OpenRegister is not installed in this environment.');
		}

		$created = $this->binding(schema: self::BINDING_SCHEMA, data: ['route' => 'melding']);
		$updated = $this->binding(schema: self::BINDING_SCHEMA, data: ['route' => 'verhuizing']);
		$first   = new ObjectCreatingEvent($created);
		$second  = new ObjectUpdatingEvent($updated);

		$this->listener(asked: true)->handle($first);
		$this->listener(asked: true)->handle($second);

		$this->assertSame(expected: 'journey-melding', actual: $created->getObject()['journeyRef']);
		$this->assertSame(expected: 'journey-verhuizing', actual: $updated->getObject()['journeyRef']);
		$this->assertFalse(condition: $first->isPropagationStopped());
	}//end testASavedBindingGetsItsJourneyAndIsNotRefused()

	/**
	 * Another schema's write, and a binding that names its journey, are not touched.
	 *
	 * @return void
	 */
	public function testAnotherSchemaOrANamedJourneyIsLeftAlone(): void {
		if (class_exists(ObjectCreatingEvent::class) === false) {
			$this->markTestSkipped(message: 'OpenRegister is not installed in this environment.');
		}

		$other = $this->binding(schema: 99, data: ['route' => 'melding']);
		$named = $this->binding(schema: self::BINDING_SCHEMA, data: ['route' => 'melding', 'journeyRef' => 'kept']);

		$this->listener(asked: false)->handle(new ObjectCreatingEvent($other));
		$this->listener(asked: false)->handle(new ObjectCreatingEvent($named));

		$this->assertArrayNotHasKey(key: 'journeyRef', array: $other->getObject());
		$this->assertSame(expected: 'kept', actual: $named->getObject()['journeyRef']);
	}//end testAnotherSchemaOrANamedJourneyIsLeftAlone()

	/**
	 * A binding object of a schema.
	 *
	 * @param int                  $schema The schema id.
	 * @param array<string, mixed> $data   The binding.
	 *
	 * @return ObjectEntity
	 */
	private function binding(int $schema, array $data): ObjectEntity {
		$entity = new ObjectEntity();
		$entity->setUuid('b1');
		$entity->setSchema((string)$schema);
		$entity->setObject($data);

		return $entity;
	}//end binding()

	/**
	 * The listener over a binding schema with id 17 and a journey author that
	 * names each route's journey.
	 *
	 * @param bool $asked Whether the author must be asked once.
	 *
	 * @return BindingJourneyRefListener
	 */
	private function listener(bool $asked): BindingJourneyRefListener {
		$schema = new Schema();
		$schema->setId(self::BINDING_SCHEMA);
		$schemas = $this->getMockBuilder(className: SchemaMapper::class)
			->disableOriginalConstructor()
			->onlyMethods(methods: ['findByApplicationAndSlug'])
			->getMock();
		$schemas->method('findByApplicationAndSlug')->willReturn(value: $schema);
		$container = $this->createMock(originalClassName: ContainerInterface::class);
		$container->method('get')->willReturn(value: $schemas);

		$times = $this->never();
		if ($asked === true) {
			$times = $this->once();
		}

		$journeys = $this->createMock(originalClassName: BindingJourneyAuthorInterface::class);
		$journeys->expects($times)->method('withJourney')->willReturnCallback(
			callback: static fn (array $binding): array => $binding + ['journeyRef' => 'journey-' . $binding['route']]
		);

		return new BindingJourneyRefListener(container: $container, journeys: $journeys, logger: new NullLogger());
	}//end listener()
}//end class
