<?php

/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Repair;

use OCA\Portaliq\Kernel\Contracts\PortalRegisterContextInterface;
use OCA\Portaliq\Repair\BackfillAccessRequestStateRank;
use OCA\Portaliq\Repair\BackfillCmsPortalReference;
use OCA\Portaliq\Repair\BackfillNewsPublishedAt;
use OCA\Portaliq\Repair\MoveActionSummarySentence;
use OCA\Portaliq\Repair\MoveBindingDestination;
use OCA\Portaliq\Repair\RegisterRepairStep;
use OCA\Portaliq\Repair\StampMissingOrganisation;
use OCP\Migration\IRepairStep;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;

/**
 * The shared base of the repair steps that work on the portaliq register.
 *
 * @spec exclude Shared base of the repair steps; the @spec of each step covers what it repairs.
 */
class RegisterRepairStepTest extends TestCase {

	/**
	 * @return array<string, array{class-string<RegisterRepairStep>}>
	 */
	public static function steps(): array {
		return [
			'access request rank' => [BackfillAccessRequestStateRank::class],
			'cms portal reference' => [BackfillCmsPortalReference::class],
			'news published at' => [BackfillNewsPublishedAt::class],
			'action summary sentence' => [MoveActionSummarySentence::class],
			'binding destination' => [MoveBindingDestination::class],
			'missing organisation' => [StampMissingOrganisation::class],
		];
	}

	/**
	 * @param class-string<RegisterRepairStep> $class The step.
	 */
	#[DataProvider('steps')]
	public function testStepIsBuiltFromTheSharedConstructor(string $class): void {
		$container = $this->createMock(ContainerInterface::class);
		$context   = $this->createMock(PortalRegisterContextInterface::class);
		$logger    = $this->createMock(LoggerInterface::class);

		$step = new $class($container, $context, $logger);

		$this->assertInstanceOf(RegisterRepairStep::class, $step);
		$this->assertInstanceOf(IRepairStep::class, $step);
		$this->assertNotSame('', $step->getName());
	}

	public function testBaseHoldsTheThreeCollaborators(): void {
		$container = $this->createMock(ContainerInterface::class);
		$context   = $this->createMock(PortalRegisterContextInterface::class);
		$logger    = $this->createMock(LoggerInterface::class);

		$step = new StampMissingOrganisation($container, $context, $logger);

		$read = fn (string $name): mixed => (new \ReflectionProperty(RegisterRepairStep::class, $name))->getValue($step);
		$this->assertSame($container, $read('container'));
		$this->assertSame($context, $read('context'));
		$this->assertSame($logger, $read('logger'));
	}
}
