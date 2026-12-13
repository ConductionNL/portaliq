<?php

/**
 * Portaliq CollectionAppStoreKey
 *
 * A collection may say that one of its fields lists installed apps and which
 * field holds the Nextcloud version they run on: `appStore: {field,
 * platformField, idKey?, installedKey?}`. The portal then adds, to each line
 * of that list, the newest version in the Nextcloud app store and how the
 * installed one stands against it (client-environment-status REQ-CES-005).
 * A malformed declaration is dropped whole.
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
 * Keeps a well-formed `appStore` on a collection.
 *
 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md
 */
final class CollectionAppStoreKey {

	/**
	 * The collection key.
	 */
	public const KEY = 'appStore';

	/**
	 * A field or line key.
	 */
	private const NAME = '/^[A-Za-z][A-Za-z0-9_]{0,63}$/';

	/**
	 * The collection with `appStore` kept only when well-formed.
	 *
	 * @param array<string, mixed> $collection The collection.
	 *
	 * @return array<string, mixed>
	 */
	public function normalise(array $collection): array {
		if (array_key_exists(self::KEY, $collection) === false) {
			return $collection;
		}

		$declared = $collection[self::KEY];
		unset($collection[self::KEY]);
		if (is_array($declared) === false) {
			return $collection;
		}

		$kept = [
			'field'         => self::name(value: ($declared['field'] ?? null)),
			'platformField' => self::name(value: ($declared['platformField'] ?? null)),
			'idKey'         => (self::name(value: ($declared['idKey'] ?? null)) ?? 'appId'),
			'installedKey'  => (self::name(value: ($declared['installedKey'] ?? null)) ?? 'installedVersion'),
		];
		if ($kept['field'] === null || $kept['platformField'] === null) {
			return $collection;
		}

		$collection[self::KEY] = $kept;
		return $collection;
	}//end normalise()

	/**
	 * A well-formed name, or null.
	 *
	 * @param mixed $value The declared value.
	 *
	 * @return string|null
	 */
	private static function name(mixed $value): ?string {
		if (is_string($value) === true && preg_match(self::NAME, $value) === 1) {
			return $value;
		}

		return null;
	}//end name()
}//end class
