<?php

/**
 * Portaliq PortalHiddenFields
 *
 * A portal may leave fields of a contributed collection out:
 * `hiddenFields: {"<app>:<collection>": ["field", ...]}`. The server drops
 * them from the rows it answers and from the collection's own field, column
 * and detail lists, so a portal that must not show something (mijn.commonground.nu
 * never names an operator or hosting party, client-environment-status) never
 * sends it to the browser. Hiding only narrows: it never adds a field, and
 * the contributing app's projection stays the bound.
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
 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md
 */

declare(strict_types=1);

namespace OCA\Portaliq\Contribution;

/**
 * Leaves a portal's hidden fields out of collections and their rows.
 *
 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md
 */
final class PortalHiddenFields {

	/**
	 * The portal key.
	 */
	public const KEY = 'hiddenFields';

	/**
	 * A collection name `<app>:<collection>` and a field name.
	 */
	private const COLLECTION = '/^[a-z][a-z0-9_]{0,63}:[A-Za-z][A-Za-z0-9_-]{0,63}$/';

	private const FIELD = '/^[A-Za-z@_][A-Za-z0-9_]{0,63}$/';

	/**
	 * The collection keys that list fields by name.
	 */
	private const FIELD_LISTS = ['fields', 'columns', 'detail'];

	/**
	 * Constructor.
	 *
	 * @param array<string, array<int, string>> $hidden The fields per `<app>:<collection>`.
	 */
	public function __construct(
		private readonly array $hidden = [],
	) {
	}//end __construct()

	/**
	 * The portal's hidden fields: at most 20 collections of at most 20 fields.
	 *
	 * @param array<string, mixed>|null $portal The serving portal.
	 *
	 * @return self
	 */
	public static function fromPortal(?array $portal): self {
		$declared = ($portal[self::KEY] ?? null);
		if (is_array($declared) === false) {
			return new self();
		}

		$hidden = [];
		foreach (array_slice($declared, 0, 20, true) as $name => $fields) {
			if (self::isCollection(name: $name, fields: $fields) === false) {
				continue;
			}

			$names = self::fieldNames(fields: $fields);
			if ($names !== []) {
				$hidden[$name] = $names;
			}
		}

		return new self(hidden: $hidden);
	}//end fromPortal()

	/**
	 * Whether a declared entry names a collection with a list of fields.
	 *
	 * @param mixed $name   The declared key.
	 * @param mixed $fields The declared fields.
	 *
	 * @return bool
	 *
	 * @psalm-assert-if-true array<int|string, mixed> $fields
	 */
	private static function isCollection(mixed $name, mixed $fields): bool {
		return is_string($name) === true && preg_match(self::COLLECTION, $name) === 1 && is_array($fields) === true;
	}//end isCollection()

	/**
	 * The distinct valid field names of a declared list, capped at 20.
	 *
	 * @param array<int|string, mixed> $fields The declared fields.
	 *
	 * @return array<int, mixed> The field names.
	 */
	private static function fieldNames(array $fields): array {
		return array_values(array_unique(array_filter(
			array_slice($fields, 0, 20),
			static fn (mixed $field): bool => is_string($field) === true && preg_match(self::FIELD, $field) === 1
		)));
	}//end fieldNames()

	/**
	 * The fields hidden on one collection.
	 *
	 * @param string $app        The contributing app.
	 * @param string $collection The collection id.
	 *
	 * @return array<int, string>
	 */
	public function fieldsFor(string $app, string $collection): array {
		return ($this->hidden[$app . ':' . $collection] ?? []);
	}//end fieldsFor()

	/**
	 * The aggregate with each hidden field out of its collection's lists.
	 *
	 * @param array<string, mixed> $aggregate The subject's aggregate.
	 *
	 * @return array<string, mixed>
	 */
	public function aggregate(array $aggregate): array {
		if ($this->hidden === []) {
			return $aggregate;
		}

		foreach ((array)($aggregate['contributions'] ?? []) as $i => $contribution) {
			$app = (string)($contribution['app'] ?? '');
			foreach ((array)($contribution['collections'] ?? []) as $j => $collection) {
				$fields = $this->fieldsFor(app: $app, collection: (string)($collection['id'] ?? ''));
				if ($fields !== []) {
					$aggregate['contributions'][$i]['collections'][$j] = self::collectionWithout(collection: $collection, fields: $fields);
				}
			}
		}

		return $aggregate;
	}//end aggregate()

	/**
	 * Rows without the hidden fields of their collection.
	 *
	 * @param string            $app        The contributing app.
	 * @param array<string, mixed> $collection The collection.
	 * @param array<int, mixed> $rows       The rows.
	 *
	 * @return array<int, mixed>
	 */
	public function rows(string $app, array $collection, array $rows): array {
		$fields = $this->fieldsFor(app: $app, collection: (string)($collection['id'] ?? ''));
		if ($fields === []) {
			return $rows;
		}

		$hidden = array_flip($fields);
		return array_map(
			static function (mixed $row) use ($hidden): mixed {
				if (is_array($row) === false) {
					return $row;
				}

				return array_diff_key($row, $hidden);
			},
			$rows
		);
	}//end rows()

	/**
	 * A collection whose field, column and detail lists leave the fields out.
	 *
	 * @param array<string, mixed> $collection The collection.
	 * @param array<int, string>   $fields     The hidden fields.
	 *
	 * @return array<string, mixed>
	 */
	private static function collectionWithout(array $collection, array $fields): array {
		foreach (self::FIELD_LISTS as $key) {
			if (is_array($collection[$key] ?? null) === true && array_is_list($collection[$key]) === true) {
				$collection[$key] = array_values(array_filter(
					$collection[$key],
					static fn (mixed $entry): bool => in_array(self::fieldOf(entry: $entry), $fields, true) === false
				));
			}
		}

		return $collection;
	}//end collectionWithout()

	/**
	 * The field a list entry names: the entry itself, or its `field` or `key`.
	 *
	 * @param mixed $entry The entry.
	 *
	 * @return string|null
	 */
	private static function fieldOf(mixed $entry): ?string {
		if (is_string($entry) === true) {
			return $entry;
		}

		if (is_array($entry) === true) {
			$named = ($entry['field'] ?? $entry['key'] ?? null);
			if (is_string($named) === true) {
				return $named;
			}

			return null;
		}

		return null;
	}//end fieldOf()
}//end class
