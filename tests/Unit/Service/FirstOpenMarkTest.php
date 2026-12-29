<?php

/**
 * Tests for FirstOpenMark.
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
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service;

use OCA\Portaliq\Kernel\Contracts\PortalObjectReaderInterface;
use OCA\Portaliq\Kernel\Contracts\PortalObjectWriterInterface;
use OCA\Portaliq\Service\FirstOpenMark;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use RuntimeException;

/**
 * A record's first open by its owner writes the collection's openedAtField once.
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-may-record-when-its-owner-first-opened-a-record
 */
final class FirstOpenMarkTest extends TestCase {
	private const SUBJECT = ['subjectRef' => 'acc-1', 'organisation' => 'org-1', 'audience' => 'customer'];
	private const TARGET = ['register' => 'pipelinq', 'schema' => 'salesQuote', 'id' => 'q-1'];

	/**
	 * The quotes collection as pipelinq declares it.
	 *
	 * @param array<string, mixed> $extra Extra keys.
	 *
	 * @return array{collection: array<string, mixed>, app: string}
	 */
	private static function match(array $extra = []): array {
		return [
			'collection' => array_merge(
				['scopeField' => 'client', 'scopeClaim' => 'clientRef', 'openedAtField' => 'openedAt'],
				$extra
			),
			'app' => 'pipelinq',
		];
	}//end match()

	public function testFirstOpenWritesTheMomentThroughTheScopedWriter(): void {
		$reader = $this->createMock(PortalObjectReaderInterface::class);
		$reader->expects($this->once())->method('resolveScopeValue')
			->with('clientRef', 'pipelinq', self::SUBJECT)->willReturn('client-ahmed');
		$written = null;
		$writer = $this->createMock(PortalObjectWriterInterface::class);
		$writer->expects($this->once())->method('updateObject')
			->willReturnCallback(function (string $register, string $schema, string $scopeField, string $subjectRef, string $organisation, string $id, \Closure $data) use (&$written): array {
				$this->assertSame(['pipelinq', 'salesQuote', 'client', 'client-ahmed', 'org-1', 'q-1'], [$register, $schema, $scopeField, $subjectRef, $organisation, $id]);
				$written = $data(['client' => 'client-ahmed']);
				return ['client' => 'client-ahmed'] + $written;
			});

		$object = (new FirstOpenMark(writer: $writer, reader: $reader, logger: $this->createMock(LoggerInterface::class)))
			->stamp(subject: self::SUBJECT, match: self::match(), target: self::TARGET, object: ['number' => 'OFF-2026-0141']);

		$this->assertSame(['openedAt'], array_keys($written));
		$this->assertMatchesRegularExpression('/^\d{4}-\d\d-\d\dT\d\d:\d\d:\d\dZ$/', $written['openedAt']);
		$this->assertSame($written['openedAt'], $object['openedAt']);
	}//end testFirstOpenWritesTheMomentThroughTheScopedWriter()

	public function testAStoredMomentIsNeverMoved(): void {
		$writer = $this->createMock(PortalObjectWriterInterface::class);
		$writer->expects($this->never())->method('updateObject');
		$reader = $this->createMock(PortalObjectReaderInterface::class);
		// The scope would resolve, so only the stored moment keeps the writer idle.
		$reader->method('resolveScopeValue')->willReturn('client-ahmed');
		$object = ['openedAt' => '2026-11-30T18:42:00Z'];

		$out = (new FirstOpenMark(writer: $writer, reader: $reader, logger: $this->createMock(LoggerInterface::class)))
			->stamp(subject: self::SUBJECT, match: self::match(), target: self::TARGET, object: $object);

		$this->assertSame($object, $out);
	}//end testAStoredMomentIsNeverMoved()

	public function testTheWriteDecidesFromTheStoredRow(): void {
		$reader = $this->createMock(PortalObjectReaderInterface::class);
		$reader->method('resolveScopeValue')->willReturn('client-ahmed');
		$writer = $this->createMock(PortalObjectWriterInterface::class);
		$payload = null;
		$writer->method('updateObject')->willReturnCallback(function (...$args) use (&$payload): array {
			$payload = $args[6](['openedAt' => '2026-11-30T18:42:00Z']);
			return ['openedAt' => '2026-11-30T18:42:00Z'];
		});

		$out = (new FirstOpenMark(writer: $writer, reader: $reader, logger: $this->createMock(LoggerInterface::class)))
			->stamp(subject: self::SUBJECT, match: self::match(), target: self::TARGET, object: []);

		$this->assertSame([], $payload);
		$this->assertSame('2026-11-30T18:42:00Z', $out['openedAt']);
	}//end testTheWriteDecidesFromTheStoredRow()

	public function testNoFieldNoViaNoScopeNoWrite(): void {
		$writer = $this->createMock(PortalObjectWriterInterface::class);
		$writer->expects($this->never())->method('updateObject');
		$reader = $this->createMock(PortalObjectReaderInterface::class);
		$reader->method('resolveScopeValue')->willReturn('');
		$mark = new FirstOpenMark(writer: $writer, reader: $reader, logger: $this->createMock(LoggerInterface::class));

		foreach ([self::match(['openedAtField' => null]), self::match(['via' => ['schema' => 'x']]), self::match()] as $match) {
			$this->assertSame(['number' => 'x'], $mark->stamp(subject: self::SUBJECT, match: $match, target: self::TARGET, object: ['number' => 'x']));
		}
	}//end testNoFieldNoViaNoScopeNoWrite()

	public function testAFailedWriteNeverFailsTheRead(): void {
		$reader = $this->createMock(PortalObjectReaderInterface::class);
		$reader->method('resolveScopeValue')->willReturn('client-ahmed');
		$writer = $this->createMock(PortalObjectWriterInterface::class);
		$writer->method('updateObject')->willThrowException(new RuntimeException('store down'));

		$out = (new FirstOpenMark(writer: $writer, reader: $reader, logger: $this->createMock(LoggerInterface::class)))
			->stamp(subject: self::SUBJECT, match: self::match(), target: self::TARGET, object: ['number' => 'x']);

		$this->assertSame(['number' => 'x'], $out);
	}//end testAFailedWriteNeverFailsTheRead()
}//end class
