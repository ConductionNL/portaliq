<?php
/**
 * Portaliq Attached Action Resolver (woo-journey-entry-points)
 *
 * Lets an app offer an endpoint action on ANOTHER app's collection. pipelinq's
 * "Stel een vraag over dit dossier" and dossiq's "Start een Woo-verzoek" live
 * in their own apps, and belong on opencatalogi's dossier page. Row actions
 * only resolve within one contribution, so the declaring action names its
 * target itself: `attachTo: {app, schema}`, plus the usual `rowField`.
 * `attachTo.collection` narrows it to that one collection of the target, and
 * the target may be the action's own app: pipelinq's reply belongs on the
 * resident's question detail only, not on every ticket list
 * (attach-to-own-collection).
 *
 * INVARIANT: presentation-only, like RowActionResolver. It never changes the
 * action, and lists on the target collection only what the resident's form
 * needs (id, label, fields and their presentation). The forward proves the row
 * through the TARGET collection's scope and looks the action up again in its
 * own contribution; the receiving app checks ownership itself as well.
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
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-an-endpoint-action-must-be-able-to-attach-to-another-apps-collection-req-wje-004
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-an-attached-action-must-be-able-to-name-one-collection-and-its-own-app-req-ato-001
 */

declare(strict_types=1);

namespace OCA\Portaliq\Contribution;

use OCA\Portaliq\Kernel\Contracts\AttachedActionResolverInterface;

/**
 * Resolves `attachTo` declarations into `attachedActions` on target collections.
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-an-endpoint-action-must-be-able-to-attach-to-another-apps-collection-req-wje-004
 *
 * @SuppressWarnings(PHPMD.ExcessiveClassComplexity) The total is the sum of small private steps; each method stays under the method thresholds.
 */
class AttachedActionResolver implements AttachedActionResolverInterface {
	/**
	 * The manifest key on the collection.
	 */
	public const KEY = 'attachedActions';

	/**
	 * The action keys the target collection lists; never the endpoint.
	 * `rowWhen` is listed so a renderer can leave the action off a row it does
	 * not apply to; the forward checks it again on the row it read.
	 * `optionsProviders` is listed because a choice field's options live
	 * there and nowhere else: without it the form on the record asked every
	 * choice as free text (zuiddrecht live test, 14 October 2026).
	 */
	private const LISTED = [
		'label',
		'fields',
		'fieldConfigs',
		'optionsProviders',
		'submitLabel',
		'successMessage',
		// The "save for later" button's own words (action-draft-label T1).
		'draftLabel',
		'rowWhen',
		'steps',
		'confirmation',
		'draft',
		'summary',
		'answerSummary',
	];

	/**
	 * Add each attaching action to the collections it names.
	 *
	 * A list a provider put on its own collection is removed first: only this
	 * resolver writes the key.
	 *
	 * @param array<int, array<string, mixed>> $contributions The normalised contributions.
	 *
	 * @return array<int, array<string, mixed>>
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-an-endpoint-action-must-be-able-to-attach-to-another-apps-collection-req-wje-004
	 */
	public function resolve(array $contributions): array {
		$attaching = $this->attaching(contributions: $contributions);

		foreach ($contributions as $index => $contribution) {
			if (is_array($contribution) === false) {
				continue;
			}

			$contributions[$index] = $this->withAttached(contribution: $contribution, attaching: $attaching);
		}

		return $contributions;
	}//end resolve()

	/**
	 * The contribution with each of its collections listing the actions that attach to it.
	 *
	 * @param array<string, mixed>             $contribution The contribution.
	 * @param array<int, array<string, mixed>> $attaching    The attaching actions.
	 *
	 * @return array<string, mixed>
	 */
	private function withAttached(array $contribution, array $attaching): array {
		$app = (string)($contribution['app'] ?? '');
		foreach ((array)($contribution['collections'] ?? []) as $position => $collection) {
			if (is_array($collection) === false) {
				continue;
			}

			$contribution['collections'][$position] = $this->listedOn(target: ['app' => $app, 'collection' => $collection], attaching: $attaching);
		}

		return $contribution;
	}//end withAttached()

	/**
	 * The collection with the list of actions that attach to it, and no list when none does.
	 *
	 * @param array{app: string, collection: array<string, mixed>} $target    The app that owns the collection, and the collection.
	 * @param array<int, array<string, mixed>>                     $attaching The attaching actions.
	 *
	 * @return array<string, mixed>
	 */
	private function listedOn(array $target, array $attaching): array {
		$collection = $target['collection'];
		unset($collection[self::KEY]);
		$listed = [];
		foreach ($attaching as $entry) {
			if ($this->targets(entry: $entry, target: $target) === true) {
				$listed[] = $entry['listed'];
			}
		}

		if ($listed !== []) {
			$collection[self::KEY] = $listed;
		}

		return $collection;
	}//end listedOn()

	/**
	 * The attaching action a forward names, when the collection lists it and
	 * its own app still offers it; else null.
	 *
	 * @param array<int, array<string, mixed>> $contributions The resolved contributions.
	 * @param array{app: string, collection: array<string, mixed>} $target The app that owns the target collection, and the collection.
	 * @param string                           $actionApp     The app of the action.
	 * @param string                           $actionId      The action id.
	 *
	 * @return array<string, mixed>|null The action as its own app declares it.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-an-endpoint-action-must-be-able-to-attach-to-another-apps-collection-req-wje-004
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-an-attached-action-must-be-able-to-name-one-collection-and-its-own-app-req-ato-001
	 */
	public function attachedAction(array $contributions, array $target, string $actionApp, string $actionId): ?array {
		if ($this->isListed(collection: $target['collection'], action: ['app' => $actionApp, 'id' => $actionId]) === false) {
			return null;
		}

		foreach ($this->attaching(contributions: $contributions) as $entry) {
			$same = [$entry['app'], $entry['action']['id']] === [$actionApp, $actionId];
			if ($same === true && $this->targets(entry: $entry, target: $target) === true) {
				return $entry['action'];
			}
		}

		return null;
	}//end attachedAction()

	/**
	 * Whether the collection lists this app's action.
	 *
	 * @param array<string, mixed>          $collection The collection.
	 * @param array{app: string, id: string} $action     The app of the action, and its id.
	 *
	 * @return bool
	 */
	private function isListed(array $collection, array $action): bool {
		foreach ((array)($collection[self::KEY] ?? []) as $entry) {
			if (is_array($entry) === true && [($entry['app'] ?? ''), ($entry['id'] ?? '')] === [$action['app'], $action['id']]) {
				return true;
			}
		}

		return false;
	}//end isListed()

	/**
	 * Every well-formed attaching action in the aggregate.
	 *
	 * @param array<int, array<string, mixed>> $contributions The contributions.
	 *
	 * @return array<int, array{app: string, target: string, schema: string, collection: string, action: array, listed: array}>
	 */
	private function attaching(array $contributions): array {
		$out = [];
		foreach ($contributions as $contribution) {
			if (is_array($contribution) === true) {
				$out = array_merge($out, $this->attachmentsOf(contribution: $contribution));
			}
		}

		return $out;
	}//end attaching()

	/**
	 * The well-formed attaching actions of one contribution.
	 *
	 * @param array<string, mixed> $contribution The contribution.
	 *
	 * @return array<int, array{app: string, target: string, schema: string, collection: string, action: array, listed: array}>
	 */
	private function attachmentsOf(array $contribution): array {
		$app = (string)($contribution['app'] ?? '');
		$out = [];
		foreach ((array)($contribution['actions'] ?? []) as $action) {
			$entry = $this->attachment(app: $app, action: $action);
			if ($entry !== null) {
				$out[] = $entry;
			}
		}

		return $out;
	}//end attachmentsOf()

	/**
	 * One action as an attachment, or null when it does not attach.
	 *
	 * @param string $app    The app that declares it.
	 * @param mixed  $action The action.
	 *
	 * @return array{app: string, target: string, schema: string, collection: string, action: array, listed: array}|null
	 */
	private function attachment(string $app, mixed $action): ?array {
		if ($this->isAttachable(action: $action) === false) {
			return null;
		}

		$target = $this->attachTarget(declared: ($action['attachTo'] ?? null));
		if ($target === null) {
			return null;
		}

		return ['app' => $app] + $target + ['action' => $action, 'listed' => $this->listedFor(app: $app, action: $action)];
	}//end attachment()

	/**
	 * Whether an action can attach at all: a map with a string id that is an
	 * endpoint row action.
	 *
	 * @param mixed $action The action.
	 *
	 * @return bool
	 */
	private function isAttachable(mixed $action): bool {
		return is_array($action) === true && is_string($action['id'] ?? null) === true
			&& (new RowActionResolver())->isEndpointRowAction(action: $action) === true;
	}//end isAttachable()

	/**
	 * The app, schema and collection an action attaches to, or null when its
	 * `attachTo` does not name an app and a schema, or names a malformed
	 * collection.
	 *
	 * @param mixed $declared The declared `attachTo`.
	 *
	 * @return array{target: string, schema: string, collection: string}|null
	 */
	private function attachTarget(mixed $declared): ?array {
		if (is_array($declared) === false || $this->namesAppAndSchema(declared: $declared) === false) {
			return null;
		}

		$collection = $this->targetCollection(declared: $declared);
		if ($collection === null) {
			return null;
		}

		return ['target' => $declared['app'], 'schema' => $declared['schema'], 'collection' => $collection];
	}//end attachTarget()

	/**
	 * Whether an `attachTo` names an app and a schema.
	 *
	 * @param array<string, mixed> $declared The declared `attachTo`.
	 *
	 * @return bool
	 */
	private function namesAppAndSchema(array $declared): bool {
		return $this->isName(value: ($declared['app'] ?? null)) === true && $this->isName(value: ($declared['schema'] ?? null)) === true;
	}//end namesAppAndSchema()

	/**
	 * The collection id an `attachTo` narrows the target to, '' for every
	 * collection on the schema. A malformed one is null and attaches
	 * nothing: widening it to every collection on the schema would show the
	 * action where its app never meant it.
	 *
	 * @param array<string, mixed> $declared The declared `attachTo`.
	 *
	 * @return string|null
	 */
	private function targetCollection(array $declared): ?string {
		$collection = ($declared['collection'] ?? '');
		if ($collection !== '' && $this->isName(value: $collection) === false) {
			return null;
		}

		return (string)$collection;
	}//end targetCollection()

	/**
	 * Whether an attachment targets this collection of this app: the app and
	 * the schema, and the collection id when the attachment names one.
	 *
	 * @param array{target: string, schema: string, collection: string} $entry  The attachment.
	 * @param array{app: string, collection: array<string, mixed>}       $target The app that owns the collection, and the collection.
	 *
	 * @return bool
	 */
	private function targets(array $entry, array $target): bool {
		$collection = $target['collection'];
		if ($entry['target'] !== $target['app'] || $entry['schema'] !== (string)($collection['schema'] ?? '')) {
			return false;
		}

		return $entry['collection'] === '' || $entry['collection'] === (string)($collection['id'] ?? '');
	}//end targets()

	/**
	 * What the target collection lists of an attaching action: never its
	 * endpoint, and never its row field, which the server stamps.
	 *
	 * @param string               $app    The app that declares it.
	 * @param array<string, mixed> $action The action.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/specs/site-forms/spec.md#requirement-a-form-attached-to-a-record-asks-and-sends-what-its-action-declares-req-eaf-002
	 */
	private function listedFor(string $app, array $action): array {
		$listed = ['app' => $app, 'id' => $action['id']];
		foreach (self::LISTED as $key) {
			if (array_key_exists($key, $action) === true) {
				$listed[$key] = $action[$key];
			}
		}

		// The row field is stamped by the server with the proven row id, so the
		// resident is never asked for it.
		if (is_array($listed['fields'] ?? null) === true) {
			$listed['fields'] = array_values(array_diff($listed['fields'], [$action['rowField']]));
		}

		return $listed;
	}//end listedFor()

	/**
	 * Whether a value is a plain app or schema name.
	 *
	 * @param mixed $value The value.
	 *
	 * @return bool
	 */
	private function isName(mixed $value): bool {
		return is_string($value) === true && preg_match('/^[A-Za-z][A-Za-z0-9_.-]*$/', $value) === 1;
	}//end isName()
}//end class
