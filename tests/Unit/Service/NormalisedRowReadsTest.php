<?php

/**
 * NormalisedRowReads: paged reads of one schema, kept only when a row normalises.
 *
 * @category Tests
 * @package  OCA\Portaliq\Tests\Unit\Service
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @link https://conduction.nl
 *
 * @spec exclude Shared read helper; the @spec of each calling method covers the behaviour it reads for.
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service;

use OCA\Portaliq\Service\NormalisedRowReads;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use RuntimeException;

/**
 * The shared normalised read helper, exercised through a small host class.
 */
class NormalisedRowReadsTest extends TestCase {
	/**
	 * A host that uses the trait, with the read and the normalisation it needs scripted.
	 *
	 * @param mixed                 $pages      What the paged read returns, or a Throwable to throw.
	 * @param LoggerInterface       $logger     The logger.
	 * @param bool                  $hasService Whether the object service is available.
	 *
	 * @return object The host, with `findAll()` and `rowId()` made callable.
	 */
	private function host(mixed $pages, LoggerInterface $logger, bool $hasService=true): object {
		return new class($pages, $logger, $hasService) {
			use NormalisedRowReads;

			private const REGISTER    = 'portaliq';
			private const READ_FAILED = 'read failed';

			/**
			 * Constructor.
			 *
			 * @param mixed           $pages      The scripted read.
			 * @param LoggerInterface $logger     The logger.
			 * @param bool            $hasService Whether a service exists.
			 */
			public function __construct(private mixed $pages, private LoggerInterface $logger, private bool $hasService) {
			}

			/**
			 * The scripted object service.
			 *
			 * @return object|null
			 */
			private function objectService(): ?object {
				if ($this->hasService === true) {
					return new \stdClass();
				}

				return null;
			}

			/**
			 * The scripted paged read.
			 *
			 * @param object               $objectService The service.
			 * @param string               $register      The register.
			 * @param string               $schema        The schema.
			 * @param array<string, mixed> $filters       The filters.
			 *
			 * @return mixed
			 */
			private function readEveryPage(object $objectService, string $register, string $schema, array $filters=[]): mixed {
				if ($this->pages instanceof \Throwable) {
					throw $this->pages;
				}

				return $this->pages;
			}

			/**
			 * Keeps a row that has a name, dropping the rest.
			 *
			 * @param mixed $row The row.
			 *
			 * @return array|null
			 */
			private function normalise(mixed $row): ?array {
				if (is_array($row) === true && isset($row['name']) === true) {
					return $row;
				}

				return null;
			}

			/**
			 * Public door to findAll().
			 *
			 * @param string               $schema  The schema.
			 * @param array<string, mixed> $filters The filters.
			 *
			 * @return array
			 */
			public function all(string $schema, array $filters=[]): array {
				return $this->findAll(schema: $schema, filters: $filters);
			}

			/**
			 * Public door to rowId().
			 *
			 * @param array<string, mixed> $row The row.
			 *
			 * @return string
			 */
			public function idOf(array $row): string {
				return $this->rowId(row: $row);
			}
		};
	}//end host()

	/**
	 * Only the rows that normalise are kept, in order.
	 *
	 * @return void
	 */
	public function testOnlyRowsThatNormaliseAreKept(): void {
		$host = $this->host(
			pages: [['name' => 'a'], ['other' => 1], ['name' => 'b']],
			logger: $this->createMock(originalClassName: LoggerInterface::class)
		);

		$this->assertSame(expected: [['name' => 'a'], ['name' => 'b']], actual: $host->all(schema: 'thing'));
	}//end testOnlyRowsThatNormaliseAreKept()

	/**
	 * Without an object service nothing is read.
	 *
	 * @return void
	 */
	public function testNoObjectServiceGivesNoRows(): void {
		$host = $this->host(pages: [['name' => 'a']], logger: $this->createMock(originalClassName: LoggerInterface::class), hasService: false);

		$this->assertSame(expected: [], actual: $host->all(schema: 'thing'));
	}//end testNoObjectServiceGivesNoRows()

	/**
	 * An unreadable result (null) gives no rows.
	 *
	 * @return void
	 */
	public function testAnUnreadableResultGivesNoRows(): void {
		$host = $this->host(pages: null, logger: $this->createMock(originalClassName: LoggerInterface::class));

		$this->assertSame(expected: [], actual: $host->all(schema: 'thing'));
	}//end testAnUnreadableResultGivesNoRows()

	/**
	 * A failing read is logged with its schema and reason and gives no rows.
	 *
	 * @return void
	 */
	public function testAFailingReadIsLoggedAndGivesNoRows(): void {
		$logger = $this->createMock(originalClassName: LoggerInterface::class);
		$logger->expects($this->once())
			->method('warning')
			->with(...['read failed', ['schema' => 'thing', 'reason' => 'boom']]);

		$host = $this->host(pages: new RuntimeException(message: 'boom'), logger: $logger);

		$this->assertSame(expected: [], actual: $host->all(schema: 'thing'));
	}//end testAFailingReadIsLoggedAndGivesNoRows()

	/**
	 * The row id comes from `id`, then `uuid`, then the `@self` envelope, else is empty.
	 *
	 * @return void
	 */
	public function testRowIdPrefersIdThenUuidThenTheEnvelope(): void {
		$host = $this->host(pages: [], logger: $this->createMock(originalClassName: LoggerInterface::class));

		$this->assertSame(expected: '7', actual: $host->idOf(row: ['id' => 7, 'uuid' => 'u']));
		$this->assertSame(expected: 'u', actual: $host->idOf(row: ['uuid' => 'u']));
		$this->assertSame(expected: 'e1', actual: $host->idOf(row: ['@self' => ['id' => 'e1', 'uuid' => 'e2']]));
		$this->assertSame(expected: 'e2', actual: $host->idOf(row: ['@self' => ['uuid' => 'e2']]));
		$this->assertSame(expected: '', actual: $host->idOf(row: ['@self' => 'nope']));
		$this->assertSame(expected: '', actual: $host->idOf(row: []));
	}//end testRowIdPrefersIdThenUuidThenTheEnvelope()
}//end class
