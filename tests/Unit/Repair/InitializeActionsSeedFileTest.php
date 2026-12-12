<?php

/**
 * Unit tests for InitializeActions when its seed file is missing or unreadable.
 *
 * SPDX-License-Identifier: EUPL-1.2
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 *
 * @category  Test
 * @package   OCA\Portaliq
 * @author    Conduction <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 * @link      https://portaliq.conduction.nl
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Repair;

use OCA\Portaliq\Kernel\Contracts\ActionAuthServiceInterface;
use OCA\Portaliq\Repair\InitializeActions;
use OCA\Portaliq\Tests\Unit\Support\FunctionShadow;
use OCP\Migration\IOutput;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * Without a readable seed the repair step warns and leaves the stored matrix
 * alone: unknown actions stay admin-only, nothing is read or written.
 *
 * @covers \OCA\Portaliq\Repair\InitializeActions
 */
class InitializeActionsSeedFileTest extends TestCase {

	/**
	 * Clear the function answers.
	 *
	 * @return void
	 */
	protected function tearDown(): void {
		FunctionShadow::reset();
		parent::tearDown();
	}//end tearDown()

	/**
	 * The step over an action service that must not be touched.
	 *
	 * @param LoggerInterface $logger The logger.
	 *
	 * @return InitializeActions
	 */
	private function step(LoggerInterface $logger): InitializeActions {
		$actions = $this->createMock(ActionAuthServiceInterface::class);
		$actions->expects($this->never())->method('getMatrix');

		return new InitializeActions($actions, $logger);
	}//end step()

	/**
	 * A missing seed warns on the output and in the log, and leaves the matrix as is.
	 *
	 * @return void
	 */
	public function testAMissingSeedLeavesTheMatrixAsIs(): void {
		FunctionShadow::answer('file_exists', static fn (string $path): bool => false);
		$logger = $this->createMock(LoggerInterface::class);
		$logger->expects($this->once())->method('warning')->with($this->stringContains('seed file missing'));
		$output = $this->createMock(IOutput::class);
		$output->expects($this->once())->method('warning')->with($this->stringContains('not found'));

		$this->step($logger)->run($output);
	}//end testAMissingSeedLeavesTheMatrixAsIs()

	/**
	 * A seed that is there but fails to read warns and leaves the matrix as is.
	 *
	 * @return void
	 */
	public function testAnUnreadableSeedLeavesTheMatrixAsIs(): void {
		FunctionShadow::answer('file_get_contents', static fn (string $path): mixed => false);
		$output = $this->createMock(IOutput::class);
		$output->expects($this->once())->method('warning')->with($this->stringContains('Could not read'));

		$this->step($this->createMock(LoggerInterface::class))->run($output);
	}//end testAnUnreadableSeedLeavesTheMatrixAsIs()
}//end class
