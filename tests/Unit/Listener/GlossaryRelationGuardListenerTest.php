<?php

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Listener;

use OCA\OpenRegister\Db\ObjectEntity;
use OCA\OpenRegister\Db\Schema;
use OCA\OpenRegister\Db\SchemaMapper;
use OCA\OpenRegister\Event\ObjectCreatingEvent;
use OCA\OpenRegister\Event\ObjectUpdatingEvent;
use OCA\Portaliq\Kernel\Contracts\CmsReaderInterface;
use OCA\Portaliq\Kernel\Contracts\GlossaryRelationsInterface;
use OCA\Portaliq\Listener\GlossaryRelationGuardListener;
use OCP\IL10N;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\Log\NullLogger;

/**
 * portal-cms-content-model task 3: the pre-write hook is wired for terms. The
 * relation rule itself is tested in GlossaryRelationsTest, which needs no
 * OpenRegister classes.
 *
 * @spec openspec/changes/portal-cms-content-model/tasks.md#task-3
 */
class GlossaryRelationGuardListenerTest extends TestCase {

	private const TERM_SCHEMA = 31;

	public function testTheGuardIsRegisteredOnTheCreatingAndUpdatingEvents(): void {
		$source = (string)file_get_contents(__DIR__ . '/../../../lib/Listener/ListenerRegistrar.php') . (string)file_get_contents(__DIR__ . '/../../../lib/Listener/CmsWriteGuardListenerRegistrar.php');

		$this->assertMatchesRegularExpression(
			'/events: \[ObjectCreatingEvent::class, ObjectUpdatingEvent::class\],\s+listener: GlossaryRelationGuardListener::class/',
			$source
		);
	}//end testTheGuardIsRegisteredOnTheCreatingAndUpdatingEvents()

	/**
	 * A term without relations is never checked against its portal.
	 *
	 * @return void
	 */
	public function testATermWithoutRelationsPasses(): void {
		if (class_exists(ObjectCreatingEvent::class) === false) {
			$this->markTestSkipped('OpenRegister is not installed in this environment.');
		}

		$reader = $this->createMock(CmsReaderInterface::class);
		$reader->expects($this->never())->method('rowsForCheck');
		$relations = $this->createMock(GlossaryRelationsInterface::class);
		$relations->expects($this->never())->method('foreign');

		$event = new ObjectCreatingEvent($this->term(['portal' => 'north', 'relations' => []]));
		$this->listener(reader: $reader, relations: $relations)->handle($event);

		$this->assertFalse($event->isPropagationStopped());
	}//end testATermWithoutRelationsPasses()

	/**
	 * A relation to another portal's term is refused, naming it; the check
	 * reads the terms of the term's own portal.
	 *
	 * @return void
	 */
	public function testARelationOffThePortalIsRefused(): void {
		if (class_exists(ObjectUpdatingEvent::class) === false) {
			$this->markTestSkipped('OpenRegister is not installed in this environment.');
		}

		$portalTerms = [['id' => 't1']];
		$reader = $this->createMock(CmsReaderInterface::class);
		$reader->expects($this->once())->method('rowsForCheck')->with('north', 'glossaryTerm')->willReturn($portalTerms);
		$relations = $this->createMock(GlossaryRelationsInterface::class);
		$relations->expects($this->once())->method('foreign')->with('north', ['t1', 't9'], $portalTerms)->willReturn(['t9']);

		$term  = ['portal' => 'north', 'relations' => ['t1', 't9']];
		$event = new ObjectUpdatingEvent($this->term($term), $this->term(['portal' => 'north']));
		$this->listener(reader: $reader, relations: $relations)->handle($event);

		$this->assertTrue($event->isPropagationStopped());
		$this->assertSame(['message' => 'A term can only relate to terms on its own portal. Not found there: t9.'], $event->getErrors());
	}//end testARelationOffThePortalIsRefused()

	/**
	 * A term whose relations all lie on its portal passes.
	 *
	 * @return void
	 */
	public function testARelationOnThePortalPasses(): void {
		if (class_exists(ObjectCreatingEvent::class) === false) {
			$this->markTestSkipped('OpenRegister is not installed in this environment.');
		}

		$relations = $this->createMock(GlossaryRelationsInterface::class);
		$relations->method('foreign')->willReturn([]);

		$event = new ObjectCreatingEvent($this->term(['portal' => 'north', 'relations' => ['t1']]));
		$this->listener(reader: $this->createMock(CmsReaderInterface::class), relations: $relations)->handle($event);

		$this->assertFalse($event->isPropagationStopped());
	}//end testARelationOnThePortalPasses()

	/**
	 * A term entity.
	 *
	 * @param array<string, mixed> $data The term's fields.
	 *
	 * @return ObjectEntity
	 */
	private function term(array $data): ObjectEntity {
		$entity = new ObjectEntity();
		$entity->setUuid('term-1');
		$entity->setSchema((string)self::TERM_SCHEMA);
		$entity->setObject($data);

		return $entity;
	}//end term()

	/**
	 * The guard over portaliq's term schema.
	 *
	 * @param CmsReaderInterface         $reader    The term reader.
	 * @param GlossaryRelationsInterface $relations The relation rule.
	 *
	 * @return GlossaryRelationGuardListener
	 */
	private function listener(CmsReaderInterface $reader, GlossaryRelationsInterface $relations): GlossaryRelationGuardListener {
		$schema = new Schema();
		$schema->setId(self::TERM_SCHEMA);
		$schemas = $this->getMockBuilder(SchemaMapper::class)->disableOriginalConstructor()->onlyMethods(['findByApplicationAndSlug'])->getMock();
		$schemas->method('findByApplicationAndSlug')->with('glossaryTerm', 'portaliq')->willReturn($schema);
		$container = $this->createMock(ContainerInterface::class);
		$container->method('get')->willReturn($schemas);

		$l10n = $this->createMock(IL10N::class);
		$l10n->method('t')->willReturnCallback(static fn (string $text, array $params = []) => vsprintf($text, $params));

		return new GlossaryRelationGuardListener($container, $reader, $relations, $l10n, new NullLogger());
	}//end listener()
}//end class
