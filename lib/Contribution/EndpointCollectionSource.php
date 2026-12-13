<?php

/**
 * Portaliq EndpointCollectionSource
 *
 * A collection may be read through one of its own contribution's endpoint
 * actions instead of OpenRegister: `source: {action: <id>}` (keepiq
 * portal-handover, "a collection read through an endpoint action"). The app
 * keeps rows portaliq must never store, and answers them to the forward like
 * any other action, scoped by the subject assertion. The site lists them as
 * it lists any collection.
 *
 * The source is kept only when the action exists in the same contribution,
 * has an instance-local endpoint and is not sensitive, and is stamped with
 * the contributing app so the site knows whom to ask. Anything else drops
 * the key, and the collection then reads nothing rather than guessing.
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

use OCA\Portaliq\Kernel\LocalEndpoint;

/**
 * Resolves `source.action` on a contribution's collections.
 *
 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md
 */
final class EndpointCollectionSource {

	/**
	 * The collection key.
	 */
	public const KEY = 'source';

	/**
	 * The collections with each `source` kept only when it resolves.
	 *
	 * @param array<int, array<string, mixed>> $collections The normalised collections.
	 * @param array<int, array<string, mixed>> $actions     The normalised actions.
	 * @param string                           $app         The contributing app.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function resolve(array $collections, array $actions, string $app): array {
		foreach ($collections as $index => $collection) {
			if (is_array($collection) === false || array_key_exists(self::KEY, $collection) === false) {
				continue;
			}

			$declared = $collection[self::KEY];
			unset($collection[self::KEY]);
			$actionId = null;
			if (is_array($declared) === true) {
				$actionId = ($declared['action'] ?? null);
			}

			if ($app !== '' && is_string($actionId) === true && $this->readable(actions: $actions, id: $actionId) === true) {
				$collection[self::KEY] = ['app' => $app, 'action' => $actionId];
			}

			$collections[$index] = $collection;
		}

		return $collections;
	}//end resolve()

	/**
	 * Whether the named action can answer rows: present, instance-local and
	 * not sensitive.
	 *
	 * @param array<int, array<string, mixed>> $actions The actions.
	 * @param string                           $id      The action id.
	 *
	 * @return bool
	 */
	private function readable(array $actions, string $id): bool {
		foreach ($actions as $action) {
			if (($action['id'] ?? null) !== $id) {
				continue;
			}

			return (new LocalEndpoint())->isLocal(endpoint: ($action['endpoint'] ?? null)) === true
				&& SensitiveActionKeys::isSensitive(action: $action) === false;
		}

		return false;
	}//end readable()
}//end class
