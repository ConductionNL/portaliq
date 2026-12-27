<?php

/**
 * Portaliq Block Shown When
 *
 * A declared overview block MAY carry `shownWhen`: a collection of the
 * visitor's own rows and a `{field, in}` condition. The site draws the block
 * only when at least one of those rows meets the condition, so one overview
 * serves clients whose Nextcloud the operator runs and clients who host it
 * themselves (board conduction/PtHomeMkb: no hosting or back-up block).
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
 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-a-self-hosted-client-sees-apps-against-the-app-store-only-req-ces-012
 */

declare(strict_types=1);

namespace OCA\Portaliq\Contribution;

/**
 * Keeps a block's well-formed `shownWhen`, or nothing.
 *
 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-a-self-hosted-client-sees-apps-against-the-app-store-only-req-ces-012
 */
class BlockShownWhen {
	/**
	 * The most values a condition keeps.
	 */
	private const MAX_VALUES = 20;

	/**
	 * The longest value a condition keeps.
	 */
	private const VALUE_LENGTH = 100;

	/**
	 * The longest app, collection or field name.
	 */
	private const NAME_LENGTH = 100;

	/**
	 * The block's `shownWhen` when it names an app, a collection and a
	 * `{field, in}` condition with at least one value.
	 *
	 * @param array<mixed> $block The declared block.
	 *
	 * @return array<string, array{app: string, collection: string, where: array{field: string, in: list<string>}}> `['shownWhen' => gate]`, or empty.
	 *
	 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-a-self-hosted-client-sees-apps-against-the-app-store-only-req-ces-012
	 */
	public function keys(array $block): array {
		$gate = ($block['shownWhen'] ?? null);
		if (is_array($gate) === false || is_array(($gate['where'] ?? null)) === false) {
			return [];
		}

		$parts = $this->parts(gate: $gate);
		if ($parts === []) {
			return [];
		}

		return ['shownWhen' => $parts];
	}//end keys()

	/**
	 * The gate's names and values, or empty when one of them is not usable.
	 *
	 * @param array<mixed> $gate The declared `shownWhen`, with a `where` array.
	 *
	 * @return array{app?: string, collection?: string, where?: array{field: string, in: list<string>}}
	 */
	private function parts(array $gate): array {
		$app        = $this->name(value: ($gate['app'] ?? ''));
		$collection = $this->name(value: ($gate['collection'] ?? ''));
		$field      = $this->name(value: ($gate['where']['field'] ?? ''));
		$values     = $this->values(values: ($gate['where']['in'] ?? null));
		if ($app === '' || $collection === '' || $field === '' || $values === []) {
			return [];
		}

		return ['app' => $app, 'collection' => $collection, 'where' => ['field' => $field, 'in' => $values]];
	}//end parts()

	/**
	 * An app, collection or field name, or '' when it is not one.
	 *
	 * @param mixed $value The declared name.
	 *
	 * @return string The name.
	 */
	private function name(mixed $value): string {
		if (is_string($value) === false || preg_match('/^[A-Za-z0-9._-]{1,'.self::NAME_LENGTH.'}$/', $value) !== 1) {
			return '';
		}

		return $value;
	}//end name()

	/**
	 * The condition's values: non-empty strings of a bounded length.
	 *
	 * @param mixed $values The declared values.
	 *
	 * @return list<string> The values kept.
	 */
	private function values(mixed $values): array {
		if (is_array($values) === false) {
			return [];
		}

		$kept = array_filter(
			$values,
			static fn (mixed $value): bool => is_string($value) === true && $value !== '' && mb_strlen($value) <= self::VALUE_LENGTH
		);
		return array_slice(array_values(array_unique($kept)), 0, self::MAX_VALUES);
	}//end values()
}//end class
