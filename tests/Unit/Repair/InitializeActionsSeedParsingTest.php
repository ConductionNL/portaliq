<?php

/**
 * How the ADR-023 repair step reads its seed: invalid JSON and a seed without
 * an `actions` object leave the matrix as is with a warning, and a seed entry
 * may still be the old bare group list.
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Repair;

use OCA\Portaliq\Kernel\Contracts\ActionAuthServiceInterface;
use OCA\Portaliq\Repair\InitializeActions;
use OCP\Migration\IOutput;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use ReflectionMethod;

/**
 * @covers \OCA\Portaliq\Repair\InitializeActions
 *
 * @spec openspec/architecture/adr-023-action-authorization.md
 */
class InitializeActionsSeedParsingTest extends TestCase {

	/**
	 * Call one private method of the repair step.
	 *
	 * @param InitializeActions $step   The step.
	 * @param string            $method The method.
	 * @param array<string,mixed> $args The named arguments.
	 *
	 * @return mixed
	 */
	private function call(InitializeActions $step, string $method, array $args): mixed {
		return (new ReflectionMethod($step, $method))->invokeArgs($step, $args);
	}//end call()

	public function testInvalidJsonIsRefusedWithAWarningAndAnError(): void {
		$logger = $this->createMock(LoggerInterface::class);
		$logger->expects($this->once())->method('error')->with($this->stringContains('seed malformed'));
		$output = $this->createMock(IOutput::class);
		$output->expects($this->once())->method('warning')->with($this->stringContains('invalid JSON'));

		$step = new InitializeActions($this->createMock(ActionAuthServiceInterface::class), $logger);

		$this->assertNull($this->call($step, 'seedActions', ['output' => $output, 'raw' => '{not json']));
	}//end testInvalidJsonIsRefusedWithAWarningAndAnError()

	public function testASeedWithoutAnActionsObjectIsRefused(): void {
		$output = $this->createMock(IOutput::class);
		$output->expects($this->once())->method('warning')->with($this->stringContains('missing `actions` object'));

		$step = new InitializeActions($this->createMock(ActionAuthServiceInterface::class), $this->createMock(LoggerInterface::class));

		$this->assertNull($this->call($step, 'seedActions', ['output' => $output, 'raw' => '{"actions":"nope"}']));
		$this->assertSame(['a' => ['admin']], $this->call($step, 'seedActions', ['output' => $output, 'raw' => '{"actions":{"a":["admin"]}}']));
	}//end testASeedWithoutAnActionsObjectIsRefused()

	public function testABareGroupListSeedEntryIsTakenAsItsGroups(): void {
		$step = new InitializeActions($this->createMock(ActionAuthServiceInterface::class), $this->createMock(LoggerInterface::class));

		$added = $this->call(
			$step,
			'unseeded',
			[
				'seed' => ['portal.old' => ['admin', 'Desk'], 'portal.new' => ['groups' => ['admin'], 'label' => 'New'], 'portal.kept' => ['admin'], 0 => ['x'], 'portal.bad' => 'admin'],
				'matrix' => ['portal.kept' => ['Desk']],
			]
		);

		$this->assertSame(['portal.old' => ['admin', 'Desk'], 'portal.new' => ['admin']], $added);
	}//end testABareGroupListSeedEntryIsTakenAsItsGroups()
}//end class
