<?php

/**
 * Portaliq First Open Mark
 *
 * A collection MAY name a date field (`openedAtField`) that records the first
 * time the record's owner opened it in the portal, so the staff side reads
 * "door de klant geopend op ..." (board zuidwaard/PtQuoteAccept, PqLead).
 *
 * @category Service
 * @package  OCA\Portaliq\Service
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
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-may-record-when-its-owner-first-opened-a-record
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service;

use OCA\Portaliq\Kernel\Contracts\PortalObjectReaderInterface;
use OCA\Portaliq\Kernel\Contracts\PortalObjectWriterInterface;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Writes the moment into a collection's `openedAtField` the first time the
 * owner opens one of its records. The value is the server's clock, never the
 * request's; the write goes through the scoped writer, which re-proves the
 * row the subject's own, and is skipped when the stored row already holds a
 * moment. A collection read through `via` is not stamped (the writer scopes
 * on a field only). A failed write never fails the read.
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-may-record-when-its-owner-first-opened-a-record
 */
final class FirstOpenMark {
	/**
	 * The manifest key on a collection.
	 */
	public const KEY = 'openedAtField';

	/**
	 * Constructor.
	 *
	 * @param PortalObjectWriterInterface $writer The scoped writer.
	 * @param PortalObjectReaderInterface $reader Resolves the collection's scope value.
	 * @param LoggerInterface             $logger Logger.
	 */
	public function __construct(
		private readonly PortalObjectWriterInterface $writer,
		private readonly PortalObjectReaderInterface $reader,
		private readonly LoggerInterface $logger,
	) {
	}//end __construct()

	/**
	 * The object as answered, with the opened moment written on its first open.
	 *
	 * @param array<string, mixed>                                 $subject The resolved subject.
	 * @param array{collection: array<string, mixed>, app: string} $match   The subject's own collection.
	 * @param array{register: string, schema: string, id: string}  $target  The object.
	 * @param array<string, mixed>                                 $object  The object, already proven the subject's.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-may-record-when-its-owner-first-opened-a-record
	 */
	public function stamp(array $subject, array $match, array $target, array $object): array {
		$collection = $match['collection'];
		$field = ($collection[self::KEY] ?? null);
		if (is_string($field) === false || $field === '' || self::filled(value: ($object[$field] ?? null)) === true
			|| empty($collection['via']) === false
		) {
			return $object;
		}

		$now = gmdate(format: 'Y-m-d\TH:i:s\Z');
		$updated = $this->write(subject: $subject, match: $match, target: $target, field: $field, now: $now);
		if ($updated !== null) {
			$object[$field] = ($updated[$field] ?? $now);
		}

		return $object;
	}//end stamp()

	/**
	 * Write the moment through the scoped writer, or null when nothing was written.
	 *
	 * @param array<string, mixed>                                 $subject The resolved subject.
	 * @param array{collection: array<string, mixed>, app: string} $match   The subject's own collection.
	 * @param array{register: string, schema: string, id: string}  $target  The object.
	 * @param string                                               $field   The opened field.
	 * @param string                                               $now     The moment, ISO 8601.
	 *
	 * @return array<string, mixed>|null
	 */
	private function write(array $subject, array $match, array $target, string $field, string $now): ?array {
		$collection = $match['collection'];
		try {
			$scopeValue = $this->reader->resolveScopeValue(
				scopeClaim: (string)($collection['scopeClaim'] ?? ''),
				contributingApp: $match['app'],
				subject: $subject
			);
			if ($scopeValue === null || $scopeValue === '') {
				return null;
			}

			return $this->writer->updateObject(
				register: $target['register'],
				schema: $target['schema'],
				scopeField: (string)($collection['scopeField'] ?? 'subjectRef'),
				subjectRef: $scopeValue,
				organisation: (string)($subject['organisation'] ?? ''),
				id: $target['id'],
				// Decided from the stored row, so a second open never moves the first moment.
				data: static fn (array $row): array => self::payload(row: $row, field: $field, now: $now)
			);
		} catch (Throwable $e) {
			$this->logger->warning('Portaliq: first-open mark not written', ['schema' => $target['schema'], 'reason' => $e->getMessage()]);
			return null;
		}
	}//end write()

	/**
	 * The fields to write on the stored row: the moment, or nothing when one is kept.
	 *
	 * @param array<string, mixed> $row   The stored row, proven the subject's own.
	 * @param string               $field The opened field.
	 * @param string               $now   The moment, ISO 8601.
	 *
	 * @return array<string, string>
	 */
	private static function payload(array $row, string $field, string $now): array {
		if (self::filled(value: ($row[$field] ?? null)) === true) {
			return [];
		}

		return [$field => $now];
	}//end payload()

	/**
	 * Whether a stored value holds a moment.
	 *
	 * @param mixed $value The stored value.
	 *
	 * @return bool
	 */
	private static function filled(mixed $value): bool {
		return is_string($value) === true && trim($value) !== '';
	}//end filled()
}//end class
