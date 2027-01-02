<?php

/**
 * Unit tests for RunsInsideWriteContext: a write runs inside the context when there is one.
 *
 * SPDX-FileCopyrightText: 2027 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service;

use OCA\Portaliq\Service\PortalWriteContext;
use OCA\Portaliq\Service\RunsInsideWriteContext;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * A writer that uses the trait, holding the context it is given.
 */
final class WriteContextProbe {
	use RunsInsideWriteContext;

	/**
	 * Constructor.
	 *
	 * @param PortalWriteContext|null $writeContext The context, when there is one.
	 */
	public function __construct(private readonly ?PortalWriteContext $writeContext) {
	}

	/**
	 * Run a write through the trait.
	 *
	 * @param callable $write The write.
	 *
	 * @return mixed
	 */
	public function go(callable $write): mixed {
		return $this->insideWriteContext(write: $write);
	}
}//end class

/**
 * The write runs inside the context when one is set, and plainly when none is.
 *
 * @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-a-resident-is-not-told-about-their-own-change-req-nap-003
 */
#[CoversClass(RunsInsideWriteContext::class)]
class RunsInsideWriteContextTest extends TestCase {

	/**
	 * With a context the write sees it active, and it ends afterwards.
	 *
	 * @return void
	 */
	public function testTheWriteRunsInsideTheContext(): void {
		$context = new PortalWriteContext();
		$probe   = new WriteContextProbe(writeContext: $context);

		$result = $probe->go(write: fn (): string => ($context->isActive() === true) ? 'inside' : 'outside');

		$this->assertSame(expected: 'inside', actual: $result);
		$this->assertFalse(condition: $context->isActive());
	}//end testTheWriteRunsInsideTheContext()

	/**
	 * Without a context the write still runs and returns its result.
	 *
	 * @return void
	 */
	public function testTheWriteRunsPlainlyWithoutAContext(): void {
		$probe = new WriteContextProbe(writeContext: null);

		$this->assertSame(expected: 42, actual: $probe->go(write: fn (): int => 42));
	}//end testTheWriteRunsPlainlyWithoutAContext()
}//end class
