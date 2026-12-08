<?php

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service;

use OCA\Portaliq\Service\PortalWriteContext;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * @covers \OCA\Portaliq\Service\PortalWriteContext
 */
class PortalWriteContextTest extends TestCase {
	public function testRunIsActiveInsideAndReturnsResult(): void {
		$context = new PortalWriteContext();
		$this->assertFalse($context->isActive());

		$seen = null;
		$result = $context->run(function () use ($context, &$seen) {
			$seen = $context->isActive();
			return 'done';
		});

		$this->assertTrue($seen);
		$this->assertSame('done', $result);
		$this->assertFalse($context->isActive());
	}

	public function testNestedRunStaysActiveUntilOuterEnds(): void {
		$context = new PortalWriteContext();
		$afterInner = null;
		$context->run(function () use ($context, &$afterInner) {
			$context->run(fn () => null);
			$afterInner = $context->isActive();
		});

		$this->assertTrue($afterInner);
		$this->assertFalse($context->isActive());
	}

	public function testExceptionLeavesContext(): void {
		$context = new PortalWriteContext();
		try {
			$context->run(function (): void {
				throw new RuntimeException('boom');
			});
			$this->fail('Expected exception');
		} catch (RuntimeException $e) {
			$this->assertSame('boom', $e->getMessage());
		}

		$this->assertFalse($context->isActive());
	}
}
