<?php

/**
 * DraftLifetime: when a saved draft was saved and until when it is kept.
 *
 * @category Tests
 * @package  OCA\Portaliq\Tests\Unit\Service\Intake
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

namespace OCA\Portaliq\Tests\Unit\Service\Intake;

use DateTimeImmutable;
use OCA\Portaliq\Service\Intake\DraftLifetime;
use OCA\Portaliq\Service\PortalSchemaReader;
use OCP\AppFramework\Utility\ITimeFactory;
use PHPUnit\Framework\TestCase;

/**
 * The draft lifetime.
 */
class DraftLifetimeTest extends TestCase {
	/**
	 * The lifetime over a schema that carries the given configuration.
	 *
	 * @param array<string, mixed>|null $schema The schema the reader returns.
	 *
	 * @return DraftLifetime
	 */
	private function lifetime(?array $schema): DraftLifetime {
		$schemas = $this->createMock(originalClassName: PortalSchemaReader::class);
		$schemas->method('readSchema')->willReturn($schema);
		$time = $this->createMock(originalClassName: ITimeFactory::class);
		$time->method('now')->willReturn(new DateTimeImmutable(datetime: '2026-12-30T10:00:00+00:00'));
		return new DraftLifetime(schemas: $schemas, time: $time);
	}//end lifetime()

	/**
	 * A draft is kept 30 days when the schema names no lifetime, or has no schema.
	 *
	 * @return void
	 */
	public function testDefaultLifetimeIsThirtyDays(): void {
		$binding = ['destination' => ['schema' => 's']];
		$saved = new DateTimeImmutable(datetime: '2026-12-30');
		$this->assertSame(expected: '2027-01-29', actual: $this->lifetime(schema: [])->keptUntil(binding: $binding, savedAt: $saved));
		$this->assertSame(expected: '2027-01-29', actual: $this->lifetime(schema: null)->keptUntil(binding: $binding, savedAt: $saved));
	}//end testDefaultLifetimeIsThirtyDays()

	/**
	 * The schema's own number of days is used.
	 *
	 * @return void
	 */
	public function testSchemaLifetimeWins(): void {
		$binding = ['destination' => ['schema' => 's']];
		$schema = ['configuration' => ['draftLifetimeDays' => 7]];
		$saved = new DateTimeImmutable(datetime: '2026-12-30');
		$this->assertSame(expected: '2027-01-06', actual: $this->lifetime(schema: $schema)->keptUntil(binding: $binding, savedAt: $saved));
	}//end testSchemaLifetimeWins()

	/**
	 * A lifetime below one day, or not a whole number, means the draft is kept for good.
	 *
	 * @return void
	 */
	public function testNoLifetimeMeansKeptForGood(): void {
		$binding = ['destination' => ['schema' => 's']];
		$saved = new DateTimeImmutable(datetime: '2026-12-30');
		foreach ([0, -3, '7', 2.5] as $days) {
			$schema = ['configuration' => ['draftLifetimeDays' => $days]];
			$this->assertNull(actual: $this->lifetime(schema: $schema)->keptUntil(binding: $binding, savedAt: $saved));
		}
	}//end testNoLifetimeMeansKeptForGood()

	/**
	 * The dates use the given save time, or now when it is missing or unreadable.
	 *
	 * @return void
	 */
	public function testDatesUseTheSaveTimeOrNow(): void {
		$lifetime = $this->lifetime(schema: []);
		$binding = ['destination' => ['schema' => 's']];

		$given = $lifetime->datesOf(binding: $binding, savedAt: '2026-12-01T08:00:00+00:00');
		$this->assertSame(expected: ['savedAt' => '2026-12-01T08:00:00+00:00', 'keptUntil' => '2026-12-31'], actual: $given);

		foreach ([null, '', '   ', 'not a date', 5] as $unusable) {
			$now = $lifetime->datesOf(binding: $binding, savedAt: $unusable);
			$this->assertSame(expected: ['savedAt' => '2026-12-30T10:00:00+00:00', 'keptUntil' => '2027-01-29'], actual: $now);
		}
	}//end testDatesUseTheSaveTimeOrNow()
}//end class
