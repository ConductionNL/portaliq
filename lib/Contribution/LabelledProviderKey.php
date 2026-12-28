<?php

/**
 * LabelledProviderKey
 *
 * Holds a collection's `{label, provider}` declaration, the shape a record's
 * appointments and its service levels share: a declaration whose provider is
 * not a name portaliq may call is dropped, and a label that is not text
 * becomes empty, so no provider is ever called by a name the contribution did
 * not state (client-support-contract REQ-CSP-004).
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
 * @spec openspec/changes/client-support-contract/specs/portal-contribution-contract/spec.md#requirement-a-collection-may-declare-the-service-levels-of-one-record
 */

declare(strict_types=1);

namespace OCA\Portaliq\Contribution;

/**
 * Keeps sound `{label, provider}` declarations on a collection.
 *
 * @spec openspec/changes/client-support-contract/specs/portal-contribution-contract/spec.md#requirement-a-collection-may-declare-the-service-levels-of-one-record
 */
final class LabelledProviderKey {

	/**
	 * The collection with each named key held to `{label, provider}`, or without it.
	 *
	 * @param array<string, mixed> $collection The collection.
	 * @param array<int, string>   $keys       The declaration keys, such as `appointments`.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/changes/client-support-contract/specs/portal-contribution-contract/spec.md#requirement-a-collection-may-declare-the-service-levels-of-one-record
	 */
	public function normalise(array $collection, array $keys): array {
		foreach ($keys as $key) {
			$held = $this->held(declared: ($collection[$key] ?? null));
			unset($collection[$key]);
			if ($held !== null) {
				$collection[$key] = $held;
			}
		}

		return $collection;
	}//end normalise()

	/**
	 * One declaration as `{label, provider}`, or null when it names no callable provider.
	 *
	 * @param mixed $declared The declaration.
	 *
	 * @return array{label: string, provider: string}|null
	 *
	 * @spec openspec/changes/client-support-contract/specs/portal-contribution-contract/spec.md#scenario-a-malformed-declaration-is-dropped
	 */
	private function held(mixed $declared): ?array {
		if (is_array($declared) === false || (new TimelineProviderMethod())->accepts(name: ($declared['provider'] ?? null)) === false) {
			return null;
		}

		$label = ($declared['label'] ?? '');
		if (is_string($label) === false) {
			$label = '';
		}

		return ['label' => $label, 'provider' => (string)$declared['provider']];
	}//end held()
}//end class
