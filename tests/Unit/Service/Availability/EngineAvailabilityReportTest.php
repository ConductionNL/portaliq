<?php

/**
 * The availability report with its months read from the engine's document.
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @spec openspec/changes/availability-engine-template/specs/portal-availability/spec.md
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Availability;

use DateTimeImmutable;
use OCA\Portaliq\Kernel\Contracts\AvailabilityDocumentSourceInterface;
use OCA\Portaliq\Service\Availability\AvailabilityReport;
use OCA\Portaliq\Service\Availability\AvailabilityStore;
use OCA\Portaliq\Service\Availability\EngineAvailabilityMonths;
use OCA\Portaliq\Service\Availability\EngineAvailabilityReport;
use PHPUnit\Framework\TestCase;

/**
 * The report from the engine equals the stored-records report for the same days.
 */
class EngineAvailabilityReportTest extends TestCase {
	/**
	 * The adapter over stored days and a fake engine that returns `$document`.
	 *
	 * @param array<string, mixed> $document The document the fake engine returns.
	 * @param array<string, mixed> $asked Collects the portal, from and until the engine was asked for.
	 *
	 * @return array{0: EngineAvailabilityReport, 1: AvailabilityReport} The adapter and the stored report.
	 */
	private function build(array $document, array &$asked): array {
		$days  = [
			'2026-08-01' => ['intervals' => 288, 'available' => 276, 'degraded' => 0, 'down' => 12, 'noCheck' => 12],
			'2025-09-15' => ['intervals' => 288, 'available' => 287, 'degraded' => 1, 'down' => 0, 'noCheck' => 0],
		];
		$store = $this->getMockBuilder(AvailabilityStore::class)
			->disableOriginalConstructor()
			->onlyMethods(['dailyBetween', 'outagesBetween'])
			->getMock();
		$store->method('dailyBetween')->willReturn($days);
		$store->method('outagesBetween')->willReturn([]);

		$source = new class($document, $asked) implements AvailabilityDocumentSourceInterface {
			public function __construct(private array $document, private array &$asked) {
			}

			public function document(string $portal, string $from, string $until): array {
				$this->asked = ['portal' => $portal, 'from' => $from, 'until' => $until];
				return $this->document;
			}
		};

		$stored = new AvailabilityReport($store);

		return [new EngineAvailabilityReport($stored, $source, new EngineAvailabilityMonths()), $stored];
	}//end build()

	/**
	 * A document with the two months' figures the stored days add up to.
	 *
	 * @return array<string, mixed> The document.
	 */
	private function document(): array {
		return ['sections' => [
			['key' => 'intervals', 'groups' => [['key' => '2026-08', 'value' => 288], ['key' => '2025-09', 'value' => 288]]],
			['key' => 'available', 'groups' => [['key' => '2026-08', 'value' => 276], ['key' => '2025-09', 'value' => 287]]],
			['key' => 'degraded', 'groups' => [['key' => '2025-09', 'value' => 1]]],
			['key' => 'down', 'groups' => [['key' => '2026-08', 'value' => 12]]],
			['key' => 'noCheck', 'groups' => [['key' => '2026-08', 'value' => 12]]],
		]];
	}//end document()

	public function testMonthsAndPercentageComeFromTheEngineAndTheRestStaysStored(): void {
		$asked = [];
		[$adapter, $stored] = $this->build(document: $this->document(), asked: $asked);
		$now = new DateTimeImmutable('2026-09-29T10:00:00+00:00');

		$report = $adapter->forPortal(portal: 'open-tilburg', now: $now);
		$old    = $stored->forPortal(portal: 'open-tilburg', now: $now);

		$this->assertSame(['portal' => 'open-tilburg', 'from' => '2025-09-01', 'until' => '2026-08-31'], $asked);
		$this->assertSame($old['months'], $report['months']);
		$this->assertSame($old['summary'], $report['summary']);
		$this->assertSame($old['outages'], $report['outages']);
	}//end testMonthsAndPercentageComeFromTheEngineAndTheRestStaysStored()

	public function testTheEnginesFiguresWinOverTheStoredOnes(): void {
		$asked    = [];
		$document = ['sections' => [
			['key' => 'intervals', 'groups' => [['key' => '2026-08', 'value' => 100]]],
			['key' => 'available', 'groups' => [['key' => '2026-08', 'value' => 50]]],
		]];
		[$adapter] = $this->build(document: $document, asked: $asked);

		$report = $adapter->forPortal(portal: 'open-tilburg', now: new DateTimeImmutable('2026-09-29T10:00:00+00:00'));

		$this->assertCount(12, $report['months']);
		$this->assertSame(50.0, $report['months'][11]['percentage']);
		$this->assertSame(50.0, $report['summary']['percentage']);
		$this->assertNull($report['months'][0]['percentage']);
	}//end testTheEnginesFiguresWinOverTheStoredOnes()
}//end class
