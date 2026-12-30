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
			if (is_array($collection) === true && array_key_exists(self::KEY, $collection) === true) {
				$collections[$index] = $this->resolved(collection: $collection, context: ['actions' => $actions, 'app' => $app]);
			}
		}

		return $collections;
	}//end resolve()

	/**
	 * One collection with its `source` kept only when it resolves.
	 *
	 * @param array<string, mixed>                                            $collection The collection, which declares a source.
	 * @param array{actions: array<int, array<string, mixed>>, app: string} $context    The normalised actions and the contributing app.
	 *
	 * @return array<string, mixed>
	 */
	private function resolved(array $collection, array $context): array {
		$actions  = $context['actions'];
		$app      = $context['app'];
		$declared = $collection[self::KEY];
		unset($collection[self::KEY]);
		$actionId = $this->declaredAction(declared: $declared);
		if ($app !== '' && is_string($actionId) === true && $this->readable(actions: $actions, id: $actionId) === true) {
			$collection[self::KEY] = array_merge(
				['app' => $app, 'action' => $actionId],
				$this->extras(declared: $declared, actions: $actions)
			);
		}

		return $collection;
	}//end resolved()

	/**
	 * The action a declared source names, or null when it names none.
	 *
	 * @param mixed $declared The source as declared.
	 *
	 * @return mixed
	 */
	private function declaredAction(mixed $declared): mixed {
		if (is_array($declared) === false) {
			return null;
		}

		return ($declared['action'] ?? null);
	}//end declaredAction()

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
				&& (($action['sensitive'] ?? null) === true) === false;
		}

		return false;
	}//end readable()

	/**
	 * What a source keeps beside its list action: `idField`, the row field a
	 * row without an `id` takes its id from (keepiq `itemId`), and `log`, the
	 * declared, readable action that answers one record's log with the record
	 * id under its `rowField` (credential-done-step).
	 *
	 * @param array<string, mixed>       $declared The source as declared.
	 * @param array<int|string, mixed>   $actions  The contribution's actions.
	 *
	 * @return array<string, mixed> The kept keys.
	 *
	 * @spec openspec/changes/credential-done-step/specs/portal-contribution-contract/spec.md#requirement-a-record-page-may-show-its-log-from-an-endpoint-action
	 */
	private function extras(array $declared, array $actions): array {
		$kept = [];
		if ($this->isField(value: ($declared['idField'] ?? null)) === true) {
			$kept['idField'] = $declared['idField'];
		}

		$log = $this->logOf(log: ($declared['log'] ?? null), actions: $actions);
		if ($log !== null) {
			$kept['log'] = $log;
		}

		return $kept;
	}//end extras()

	/**
	 * The kept `log` of a source: its action when that action is declared and
	 * readable, with its `rowField` when that is a plain field name.
	 *
	 * @param mixed                    $log     The `log` as declared.
	 * @param array<int|string, mixed> $actions The contribution's actions.
	 *
	 * @return array<string, string>|null The kept log, or null when it does not resolve.
	 */
	private function logOf(mixed $log, array $actions): ?array {
		if (is_array($log) === false
			|| is_string($log['action'] ?? null) === false
			|| $this->readable(actions: $actions, id: $log['action']) === false
		) {
			return null;
		}

		$kept = ['action' => $log['action']];
		if ($this->isField(value: ($log['rowField'] ?? null)) === true) {
			$kept['rowField'] = $log['rowField'];
		}

		return $kept;
	}//end logOf()

	/**
	 * Whether a value is a plain field name.
	 *
	 * @param mixed $value The value.
	 *
	 * @return bool
	 */
	private function isField(mixed $value): bool {
		return is_string($value) === true && preg_match('/^[A-Za-z_][A-Za-z0-9_]{0,79}$/', $value) === 1;
	}//end isField()
}//end class
