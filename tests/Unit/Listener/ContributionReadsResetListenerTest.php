<?php

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Listener;

use OCA\OpenRegister\Db\ObjectEntity;
use OCA\OpenRegister\Event\ObjectCreatedEvent;
use OCA\OpenRegister\Event\ObjectDeletedEvent;
use OCA\OpenRegister\Event\ObjectUpdatedEvent;
use OCA\Portaliq\Listener\ContributionReadsResetListener;
use OCA\Portaliq\Portal\ContributionReadGeneration;
use OCP\EventDispatcher\Event;
use PHPUnit\Framework\TestCase;

/**
 * Every object write moves the contribution read generation on; nothing else does.
 *
 * @spec openspec/specs/portal-page-provisioning/spec.md#requirement-an-app-must-be-able-to-provision-a-portal-page-as-data
 */
class ContributionReadsResetListenerTest extends TestCase {

	/**
	 * A create, an update and a delete each move the generation on.
	 *
	 * @return void
	 */
	public function testEveryObjectWriteMovesTheGenerationOn(): void {
		if (class_exists(ObjectCreatedEvent::class) === false) {
			$this->markTestSkipped('OpenRegister is not installed in this environment.');
		}

		$listener = new ContributionReadsResetListener();
		$object   = $this->createMock(ObjectEntity::class);
		$before   = (new ContributionReadGeneration())->current();

		$listener->handle(new ObjectCreatedEvent($object));
		$listener->handle(new ObjectUpdatedEvent($object, $object));
		$listener->handle(new ObjectDeletedEvent($object));

		$this->assertSame($before + 3, (new ContributionReadGeneration())->current());
	}//end testEveryObjectWriteMovesTheGenerationOn()

	/**
	 * Any other event leaves it alone.
	 *
	 * @return void
	 */
	public function testAnotherEventLeavesTheGenerationAlone(): void {
		$before = (new ContributionReadGeneration())->current();
		(new ContributionReadsResetListener())->handle(new Event());

		$this->assertSame($before, (new ContributionReadGeneration())->current());
	}//end testAnotherEventLeavesTheGenerationAlone()

	/**
	 * It is registered on the three post-write events before any other
	 * listener, so a later listener of the same write reads afresh.
	 *
	 * @return void
	 */
	public function testItIsRegisteredFirst(): void {
		$source = (string)file_get_contents(__DIR__ . '/../../../lib/Listener/ListenerRegistrar.php') . (string)file_get_contents(__DIR__ . '/../../../lib/Listener/CmsListenerRegistrar.php');
		$reset  = strpos($source, '$context->registerEventListener($event, ContributionReadsResetListener::class)');
		$first  = strpos($source, '$context->registerEventListener(');

		$this->assertNotFalse($reset);
		$this->assertSame($first, $reset);
		$this->assertMatchesRegularExpression(
			'/\[ObjectCreatedEvent::class, ObjectUpdatedEvent::class, ObjectDeletedEvent::class\] as \$event\) \{\s+'
			. '\$context->registerEventListener\(\$event, ContributionReadsResetListener::class\)/',
			$source
		);
	}//end testItIsRegisteredFirst()
}//end class
