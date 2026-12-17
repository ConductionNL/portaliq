<?php

/**
 * Portaliq Inbox Record Link
 *
 * The link from a message to the record it is about, built from the
 * collection's `recordField` and `recordCollection`.
 *
 * @category Contribution
 * @package  OCA\Portaliq\Contribution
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
 * @spec openspec/changes/archive/2026-12-02-a-resident-opens-one-message/specs/portal-message-detail/spec.md#requirement-a-message-may-name-the-record-it-is-about-by-a-field
 */

declare(strict_types=1);

namespace OCA\Portaliq\Contribution;

/**
 * Gives a message row a `recordLink`. Built by InboxMessageFields.
 *
 * @spec openspec/changes/archive/2026-12-02-a-resident-opens-one-message/specs/portal-message-detail/spec.md#requirement-a-message-may-name-the-record-it-is-about-by-a-field
 */
final class InboxRecordLink {
	/**
	 * The row with a `recordLink` to the record it is about, when the
	 * collection names `recordField` and `recordCollection` and the row holds
	 * an id there. A link the app projected itself is kept.
	 *
	 * @param array<string, mixed> $row        The projected row.
	 * @param array<string, mixed> $collection The inbox collection.
	 * @param string               $app        The contributing app.
	 *
	 * @return array<string, mixed> The row.
	 *
	 * @spec openspec/changes/archive/2026-12-02-a-resident-opens-one-message/specs/portal-message-detail/spec.md#requirement-a-message-may-name-the-record-it-is-about-by-a-field
	 */
	public function link(array $row, array $collection, string $app): array {
		$field  = ($collection['recordField'] ?? null);
		$target = ($collection['recordCollection'] ?? null);
		if (is_string($field) === false || is_string($target) === false || $app === '' || is_array($row['recordLink'] ?? null) === true) {
			return $row;
		}

		$id = ($row[$field] ?? null);
		if (is_scalar($id) === false || trim((string)$id) === '') {
			return $row;
		}

		$row['recordLink'] = ['app' => $app, 'collection' => $target, 'id' => trim((string)$id)];

		return $row;
	}//end link()
}//end class
