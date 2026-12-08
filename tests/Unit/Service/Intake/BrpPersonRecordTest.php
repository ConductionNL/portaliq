<?php

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Intake;

use OCA\Portaliq\Service\Intake\BrpPersonRecord;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use RuntimeException;

/**
 * @covers \OCA\Portaliq\Service\Intake\BrpPersonRecord
 */
class BrpPersonRecordTest extends TestCase {
	public function testProviderIsNullWhenContainerThrows(): void {
		$container = $this->createMock(ContainerInterface::class);
		$container->method('get')->willThrowException(new RuntimeException('missing'));
		$logger = $this->createMock(LoggerInterface::class);
		$logger->expects($this->once())->method('warning')
			->with('Portaliq: family members cannot be read', ['cause' => 'provider_missing']);

		$record = new BrpPersonRecord($container, $logger);
		$this->assertNull($record->provider());
	}

	public function testOfBsnIsNullWithoutProvider(): void {
		$container = $this->createMock(ContainerInterface::class);
		$container->method('get')->willThrowException(new RuntimeException('missing'));
		$logger = $this->createMock(LoggerInterface::class);

		$record = new BrpPersonRecord($container, $logger);
		$this->assertNull($record->ofBsn('999993653'));
	}

	public function testOfBsnIsNullWhenLookupThrows(): void {
		$provider = new class {
			public function lookupByBsn(string $bsn): array {
				throw new RuntimeException('down');
			}
		};
		$container = $this->createMock(ContainerInterface::class);
		$container->method('get')->willReturn($provider);
		$logger = $this->createMock(LoggerInterface::class);
		$logger->expects($this->once())->method('warning')
			->with('Portaliq: family members cannot be read', ['cause' => 'upstream_service_down']);

		$record = new BrpPersonRecord($container, $logger);
		$this->assertNull($record->ofBsn('999993653'));
	}

	public function testOfBsnIsNullWhenUnavailable(): void {
		$provider = new class {
			public function lookupByBsn(string $bsn): array {
				return ['unavailable' => true, 'cause' => 'quota'];
			}
		};
		$container = $this->createMock(ContainerInterface::class);
		$container->method('get')->willReturn($provider);
		$logger = $this->createMock(LoggerInterface::class);
		$logger->expects($this->once())->method('warning')
			->with('Portaliq: family members cannot be read', ['cause' => 'quota']);

		$record = new BrpPersonRecord($container, $logger);
		$this->assertNull($record->ofBsn('999993653'));
	}

	public function testOfBsnPicksTheRowOfTheAskedBsn(): void {
		$provider = new class {
			public function lookupByBsn(string $bsn): array {
				return ['results' => [
					['burgerservicenummer' => '111222333', 'naam' => 'other'],
					['burgerservicenummer' => $bsn, 'naam' => 'self'],
				]];
			}
		};
		$container = $this->createMock(ContainerInterface::class);
		$container->method('get')->willReturn($provider);
		$logger = $this->createMock(LoggerInterface::class);

		$record = new BrpPersonRecord($container, $logger);
		$this->assertSame($provider, $record->provider());
		$this->assertSame('self', $record->ofBsn('999993653')['naam']);
	}
}
