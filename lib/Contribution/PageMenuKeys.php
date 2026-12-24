<?php

/**
 * Portaliq Page Menu Keys
 *
 * The page keys that place a contributed page in the resident's menu, per
 * record, or as home (site-mijn-omgeving-components REQ-SMO-020):
 *
 *     "menu": false                     the page keeps its route, leaves the menu
 *     "records": {"collection": "children", "titleFields": [...], "subtitleFields": [...]}
 *     "perRecord": "children"           one menu entry per row of that collection
 *     "home": true                      the page opens /mijn
 *     "homeSection": true               the page's blocks join the /mijn home page under it
 *     "detailsSection": true            the page's blocks join the resident's details page
 *     "detailsLead": true               with detailsSection: they open that page, under its heading
 *
 * Every key is kept only in its one valid form and dropped otherwise, so a
 * typo leaves the page as it was without the key. `records` also accepts a
 * bare collection id. `perRecord` is kept only when the page is a record page
 * (`record` or `records`) on the same collection. The menu group (`group`) is
 * #1097's, in PortalPageResolver::menuGroup().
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
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-contributed-page-may-place-itself-in-the-menu-per-record-or-as-home-req-smo-020
 */

declare(strict_types=1);

namespace OCA\Portaliq\Contribution;

/**
 * Normalises the menu, record-switcher, home and badge keys of one page.
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-contributed-page-may-place-itself-in-the-menu-per-record-or-as-home-req-smo-020
 */
class PageMenuKeys {
	/**
	 * The longest badge label.
	 */
	private const MAX_BADGE_LABEL = 80;

	/**
	 * The keys to add to a normalised page entry.
	 *
	 * @param array<string, mixed> $page          The declared page.
	 * @param array<string, mixed> $entry         The page as normalised so far (reads `record`).
	 * @param array<int, string>   $collectionIds The contribution's collection ids.
	 *
	 * @return array<string, mixed> The kept keys, possibly none.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-contributed-page-may-place-itself-in-the-menu-per-record-or-as-home-req-smo-020
	 */
	public function keys(array $page, array $entry, array $collectionIds): array {
		$out     = $this->flags(page: $page);
		$records = $this->records(declared: ($page['records'] ?? null), collectionIds: $collectionIds);
		if ($records !== null) {
			$out['records'] = $records;
		}

		$out += $this->perRecord(
			declared: ($page['perRecord'] ?? null),
			recordCollections: [($entry['record']['collection'] ?? null), ($records['collection'] ?? null)]
		);

		return $out + $this->badge(declared: ($page['badge'] ?? null), collectionIds: $collectionIds);
	}//end keys()

	/**
	 * The page's menu flags: `menu` only when it is false, `home` and
	 * `homeSection` only when they are true. A page cannot be both: `home`
	 * wins, so a page that opens /mijn is never also drawn under itself.
	 *
	 * @param array<string, mixed> $page The declared page.
	 *
	 * @return array<string, bool>
	 */
	private function flags(array $page): array {
		$out = [];
		if (($page['menu'] ?? null) === false) {
			$out['menu'] = false;
		}

		if (($page['home'] ?? null) === true) {
			return $out + ['home' => true];
		}

		if (($page['homeSection'] ?? null) === true) {
			$out['homeSection'] = true;
		}

		return $out + $this->detailsFlags(page: $page);
	}//end flags()

	/**
	 * The flags of a page whose blocks join the resident's details page (board
	 * zuidwaard/PtAccount): `detailsSection`, and `detailsLead` for a one-line
	 * lead such as "Klant sinds juni 2024 · klantnummer ...".
	 *
	 * @param array<string, mixed> $page The declared page.
	 *
	 * @return array<string, bool>
	 */
	private function detailsFlags(array $page): array {
		if (($page['detailsSection'] ?? null) !== true) {
			return [];
		}

		if (($page['detailsLead'] ?? null) === true) {
			return ['detailsSection' => true, 'detailsLead' => true];
		}

		return ['detailsSection' => true];
	}//end detailsFlags()

	/**
	 * The `perRecord` key, kept only when it names the page's record
	 * collection or its records collection.
	 *
	 * @param mixed             $declared          The declared value.
	 * @param array<int, mixed> $recordCollections The page's record collection and records collection.
	 *
	 * @return array<string, string>
	 */
	private function perRecord(mixed $declared, array $recordCollections): array {
		$named = array_filter($recordCollections, static fn ($id): bool => is_string($id) === true && $id !== '');
		if (is_string($declared) === false || in_array($declared, $named, true) === false) {
			return [];
		}

		return ['perRecord' => $declared];
	}//end perRecord()

	/**
	 * The `badge` declaration: a count in the menu entry of how many rows a
	 * collection of the same contribution holds ("Oudergesprekken 1"), with
	 * an optional `label` for screen readers in which `{count}` is filled in,
	 * and an optional `where` that counts only the rows whose field holds one
	 * of the named values: keepiq counts only the handovers that wait
	 * (`{"status": "sent"}`). Nothing when it names no collection of the
	 * contribution, so a badge can never count another app's rows.
	 *
	 * @param mixed              $declared      The declared value.
	 * @param array<int, string> $collectionIds The contribution's collection ids.
	 *
	 * @return array<string, array{collection: string, label?: string, where?: array<string, array<int, string|int|float|bool>>}>
	 *     `['badge' => ...]`, or [] to drop it.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-page-may-show-a-count-in-its-menu-entry
	 */
	private function badge(mixed $declared, array $collectionIds): array {
		if (is_array($declared) === false || in_array(($declared['collection'] ?? null), $collectionIds, true) === false) {
			return [];
		}

		$out   = ['collection' => $declared['collection']];
		$label = ($declared['label'] ?? null);
		if (is_string($label) === true && trim($label) !== '' && mb_strlen(trim($label)) <= self::MAX_BADGE_LABEL) {
			$out['label'] = trim($label);
		}

		$where = $this->where(declared: ($declared['where'] ?? null));
		if ($where !== []) {
			$out['where'] = $where;
		}

		return ['badge' => $out];
	}//end badge()

	/**
	 * A badge's `where`: per field name the values a counted row holds there,
	 * a single value read as a list of one. A field whose values are not all
	 * scalars is dropped; a `where` that is no map, or keeps no field, is
	 * dropped whole, so the badge counts every row as before.
	 *
	 * @param mixed $declared The declared value.
	 *
	 * @return array<string, array<int, string|int|float|bool>> The kept fields, possibly none.
	 *
	 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md
	 */
	private function where(mixed $declared): array {
		if (is_array($declared) === false || array_is_list($declared) === true) {
			return [];
		}

		$out = [];
		foreach ($declared as $field => $values) {
			$kept = $this->scalarsOf(values: $values);
			if ($kept !== [] && is_string($field) === true && preg_match('/^[A-Za-z_][A-Za-z0-9_]{0,63}$/', $field) === 1) {
				$out[$field] = $kept;
			}
		}

		return $out;
	}//end where()

	/**
	 * The values of a `where` field as a list of scalars, or none when any of them is not a scalar.
	 *
	 * @param mixed $values A value, or a list of values.
	 *
	 * @return array<int, string|int|float|bool>
	 */
	private function scalarsOf(mixed $values): array {
		if (is_array($values) === false) {
			$values = [$values];
		}

		$kept = array_values(array_filter($values, static fn ($value): bool => is_scalar($value) === true));
		if (count($kept) === count($values) && array_is_list($values) === true) {
			return $kept;
		}

		return [];
	}//end scalarsOf()

	/**
	 * The `records` declaration, or null when it names no collection of the
	 * contribution.
	 *
	 * @param mixed              $declared      The declared value.
	 * @param array<int, string> $collectionIds The contribution's collection ids.
	 *
	 * @return array<string, mixed>|null
	 */
	private function records(mixed $declared, array $collectionIds): ?array {
		if (is_string($declared) === true) {
			$declared = ['collection' => $declared];
		}

		if (is_array($declared) === false || in_array(($declared['collection'] ?? null), $collectionIds, true) === false) {
			return null;
		}

		return ['collection' => $declared['collection']]
			+ $this->fieldLists(declared: $declared)
			+ $this->subtitleLookup(lookup: ($declared['subtitleLookup'] ?? null), collectionIds: $collectionIds);
	}//end records()

	/**
	 * The records' title and subtitle field lists, each only when it names a
	 * field.
	 *
	 * @param array<string, mixed> $declared The declared records.
	 *
	 * @return array<string, array<int, string>>
	 */
	private function fieldLists(array $declared): array {
		$out = [];
		foreach (['titleFields', 'subtitleFields'] as $listKey) {
			$names = $this->names(value: ($declared[$listKey] ?? null));
			if ($names !== []) {
				$out[$listKey] = $names;
			}
		}

		return $out;
	}//end fieldLists()

	/**
	 * A subtitle from one related record, the child's group (REQ-SMO-026):
	 * kept only when it names a collection of the contribution and both of
	 * its fields.
	 *
	 * @param mixed              $lookup        The declared lookup.
	 * @param array<int, string> $collectionIds The contribution's collection ids.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	private function subtitleLookup(mixed $lookup, array $collectionIds): array {
		if (is_array($lookup) === false
			|| in_array(($lookup['collection'] ?? null), $collectionIds, true) === false
			|| count($this->names(value: [($lookup['matchField'] ?? null), ($lookup['valueField'] ?? null)])) !== 2
		) {
			return [];
		}

		return ['subtitleLookup' => ['collection' => $lookup['collection'], 'matchField' => $lookup['matchField'], 'valueField' => $lookup['valueField']]];
	}//end subtitleLookup()

	/**
	 * The non-empty strings of a list, in order.
	 *
	 * @param mixed $value The declared list.
	 *
	 * @return array<int, string>
	 */
	private function names(mixed $value): array {
		if (is_array($value) === false) {
			return [];
		}

		return array_values(
			array_filter($value, static fn ($name): bool => is_string($name) === true && $name !== '')
		);
	}//end names()
}//end class
