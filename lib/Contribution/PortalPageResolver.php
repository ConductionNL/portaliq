<?php

/**
 * Portaliq Portal Page Resolver (contribution-manifest-v3)
 *
 * Resolves a contribution's declared `pages` against the ALREADY trust-filtered
 * and sanitised collections/actions of the same contribution, and synthesises
 * the v2 default layout when nothing survives.
 *
 * SECURITY: every block reference resolves against the filtered contribution,
 * so a trust-dropped collection or action can never be reached through a
 * surviving page block. A block of an unknown type, or one whose reference
 * does not resolve, is dropped; a page whose blocks all drop is dropped.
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
 * @spec openspec/changes/archive/2026-09-29-contribution-manifest-v3/tasks.md#T2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Contribution;

/**
 * Resolves and synthesises a contribution's pages, fail-closed.
 *
 * @spec openspec/changes/archive/2026-09-29-contribution-manifest-v3/tasks.md#T2
 */
class PortalPageResolver {
	/**
	 * The longest menu group a page may name.
	 */
	private const MAX_GROUP_LENGTH = 80;

	/**
	 * Constructor.
	 *
	 * @param PortalBlockResolver $blocks The block-level registry + reference rules.
	 */
	public function __construct(
		private readonly PortalBlockResolver $blocks,
	) {
	}//end __construct()

	/**
	 * Resolve `pages` against the trust-filtered collections/actions, dropping
	 * unresolvable blocks and empty pages; synthesise defaults when none survive.
	 *
	 * @param mixed $pages The declared pages (or null).
	 * @param array<int, array<string, mixed>> $collections The sanitised collections.
	 * @param array<int, array<string, mixed>> $actions The sanitised actions.
	 *
	 * @return array<int, array<string, mixed>>
	 *
	 * @spec openspec/changes/archive/2026-09-29-contribution-manifest-v3/tasks.md#T2
	 */
	public function normalisePages(mixed $pages, array $collections, array $actions): array {
		$out = [];
		if (is_array($pages) === true) {
			$actionIds = $this->ids(entries: $actions);
			// A cta may name a page of the same contribution (REQ-SMO-024).
			$pageIds = $this->ids(entries: array_filter($pages, 'is_array'));

			foreach ($pages as $page) {
				$entry = $this->normalisePage(
					page: $page,
					collections: $collections,
					actionIds: $actionIds,
					index: count($out),
					pageIds: $pageIds
				);
				if ($entry !== null) {
					$out[] = $entry;
				}
			}
		}//end if

		if ($out === []) {
			return $this->synthesiseDefaultPages(collections: $collections, actions: $actions);
		}

		return $out;
	}//end normalisePages()

	/**
	 * The blocks a portal restates for one contributed page, resolved against
	 * the page's own contribution exactly as the contribution's blocks were
	 * (a-portal-restates-a-pages-blocks). Empty when none survive: the page
	 * then keeps the blocks its app declared.
	 *
	 * @param array<string, mixed>             $page        The normalised page.
	 * @param mixed                            $blocks      The blocks the portal declares for it.
	 * @param array<int, array<string, mixed>> $collections The contribution's collections.
	 * @param array<int, array<string, mixed>> $actions     The contribution's actions.
	 * @param array<int, mixed>                $pages       The contribution's pages.
	 *
	 * @return array<int, array<string, mixed>>
	 *
	 * @spec openspec/specs/portal-page-choice/spec.md#requirement-a-portal-may-restate-the-blocks-of-a-page-it-shows-req-pgc-005
	 */
	public function restatedBlocks(array $page, mixed $blocks, array $collections, array $actions, array $pages): array {
		$resolved = $this->blocks->normaliseBlocks(
			blocks: $blocks,
			collectionIds: $this->ids(entries: $collections),
			actionIds: $this->ids(entries: $actions),
			collections: $collections,
			pageIds: $this->ids(entries: array_filter($pages, 'is_array'))
		);
		if ($resolved === []) {
			return [];
		}

		$records = array_filter(
			[($page['record']['collection'] ?? null), ($page['records']['collection'] ?? null)],
			'is_string'
		);

		return (new ListBlockNormaliser())->recordPageOnly(blocks: $resolved, recordCollections: array_values($records));
	}//end restatedBlocks()

	/**
	 * Resolve ONE declared page, or null when it is malformed or every one of
	 * its blocks dropped.
	 *
	 * @param mixed $page The declared page.
	 * @param array<int, array<string, mixed>> $collections The sanitised collections.
	 * @param array<int, string> $actionIds The valid action ids.
	 * @param int $index How many pages already survived
	 *                   (drives the synthesised id).
	 * @param array<int, string> $pageIds The contribution's page ids.
	 *
	 * @return array<string, mixed>|null
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-contributed-page-may-place-itself-in-the-menu-per-record-or-as-home-req-smo-020
	 */
	private function normalisePage(mixed $page, array $collections, array $actionIds, int $index, array $pageIds=[]): ?array {
		if (is_array($page) === false) {
			return null;
		}

		$collectionIds = $this->ids(entries: $collections);
		$blocks = $this->blocks->normaliseBlocks(
			blocks: ($page['blocks'] ?? null),
			collectionIds: $collectionIds,
			actionIds: $actionIds,
			collections: $collections,
			pageIds: $pageIds
		);
		if ($blocks === []) {
			return null;
		}

		$entry = ['blocks' => $blocks] + $this->identity(page: $page, index: $index);

		$entry += $this->menuGroup(group: ($page['group'] ?? null));

		// The record page of a collection (contribution-record-page).
		$record = (new RecordBlockNormaliser())->pageRecord(record: ($page['record'] ?? null), collectionIds: $collectionIds);
		if ($record !== null) {
			$entry['record'] = $record;
		}

		// Menu, record switcher and home (site-mijn-omgeving-components REQ-SMO-020).
		$entry += (new PageMenuKeys())->keys(page: $page, entry: $entry, collectionIds: $collectionIds);

		return $this->withRecordBlocksOnRecordPagesOnly(entry: $entry);
	}//end normalisePage()

	/**
	 * The page's id (declared, else synthesised from its position), label and icon.
	 *
	 * @param array<string, mixed> $page  The declared page.
	 * @param int                  $index How many pages already survived.
	 *
	 * @return array<string, string>
	 */
	private function identity(array $page, int $index): array {
		$out = ['id' => 'page-' . ($index + 1)];

		$id = ($page['id'] ?? null);
		if (is_string($id) === true && $id !== '') {
			$out['id'] = $id;
		}

		foreach (['label', 'icon'] as $textKey) {
			if (isset($page[$textKey]) === true && is_string($page[$textKey]) === true) {
				$out[$textKey] = $page[$textKey];
			}
		}

		return $out;
	}//end identity()

	/**
	 * The page without a steps, documents or timeline block that does not
	 * read its own record collection, or null when no block is left: each
	 * belongs to one open record (site-mijn-omgeving-components REQ-SMO-021).
	 *
	 * @param array<string, mixed> $entry The normalised page.
	 *
	 * @return array<string, mixed>|null
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-contributed-page-may-use-the-tasks-inbox-cases-steps-documents-and-timeline-blocks-req-smo-021
	 */
	private function withRecordBlocksOnRecordPagesOnly(array $entry): ?array {
		$records = array_filter(
			[($entry['record']['collection'] ?? null), ($entry['records']['collection'] ?? null)],
			'is_string'
		);
		$entry['blocks'] = (new ListBlockNormaliser())->recordPageOnly(blocks: $entry['blocks'], recordCollections: array_values($records));
		if ($entry['blocks'] === []) {
			return null;
		}

		return $entry;
	}//end withRecordBlocksOnRecordPagesOnly()

	/**
	 * The menu group a page names, trimmed, as a key to add to the page.
	 *
	 * Pages of several apps that name the same group share one heading in the
	 * site's resident menu. A blank, non-string or overlong value is dropped,
	 * and the page then sits under its app's name.
	 *
	 * @param mixed $group The declared group.
	 *
	 * @return array<string, string> `['group' => <trimmed>]`, or [] when it names none.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-contributed-page-may-name-the-menu-group-it-belongs-to
	 */
	private function menuGroup(mixed $group): array {
		if (is_string($group) === false) {
			return [];
		}

		$group = trim($group);
		if ($group === '' || mb_strlen($group) > self::MAX_GROUP_LENGTH) {
			return [];
		}

		return ['group' => $group];
	}//end menuGroup()

	/**
	 * Synthesise one default page per listable collection (v2 rendering): the
	 * collection's create action (when one is declared for its schema), the
	 * collection table, and a detail block that renders the selected row.
	 *
	 * @param array<int, array<string, mixed>> $collections The sanitised collections.
	 * @param array<int, array<string, mixed>> $actions The sanitised actions.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function synthesiseDefaultPages(array $collections, array $actions): array {
		$pages = [];
		foreach ($collections as $collection) {
			$id = ($collection['id'] ?? null);
			if (($collection['listable'] ?? true) !== true || is_string($id) === false || $id === '') {
				continue;
			}

			$pages[] = $this->defaultPage(collection: $collection, id: $id, actions: $actions);
		}

		return $pages;
	}//end synthesiseDefaultPages()

	/**
	 * One collection's default page: its create action, its table and the detail of the selected row.
	 *
	 * @param array<string, mixed>             $collection The listable collection.
	 * @param string                           $id         The collection id.
	 * @param array<int, array<string, mixed>> $actions    The sanitised actions.
	 *
	 * @return array<string, mixed>
	 */
	private function defaultPage(array $collection, string $id, array $actions): array {
		$blocks = [];
		$createRef = $this->createActionFor(schema: (string)($collection['schema'] ?? ''), actions: $actions);
		if ($createRef !== null) {
			$blocks[] = ['type' => 'action', 'action' => $createRef];
		}

		$blocks[] = ['type' => 'collection', 'collection' => $id];
		// The selected row needs somewhere to render, or a resident can
		// pick their own case and see nothing (portaliq#723).
		$blocks[] = ['type' => 'detail', 'collection' => $id];

		$page = ['id' => $id, 'blocks' => $blocks];
		if (isset($collection['label']) === true && is_string($collection['label']) === true) {
			$page['label'] = $collection['label'];
		}

		return $page;
	}//end defaultPage()

	/**
	 * Find the id of a `type: create` action for a schema, or null.
	 *
	 * @param string $schema The collection schema.
	 * @param array<int, array<string, mixed>> $actions The actions.
	 *
	 * @return string|null
	 */
	private function createActionFor(string $schema, array $actions): ?string {
		if ($schema === '') {
			return null;
		}

		foreach ($actions as $action) {
			$id = $this->createIdIn(schema: $schema, action: $action);
			if ($id !== null) {
				return $id;
			}
		}

		return null;
	}//end createActionFor()

	/**
	 * The id of an action when it is a `type: create` action for the schema, or null.
	 *
	 * @param string               $schema The collection schema.
	 * @param array<string, mixed> $action The action.
	 *
	 * @return string|null
	 */
	private function createIdIn(string $schema, array $action): ?string {
		$id = ($action['id'] ?? null);
		if (($action['type'] ?? null) === 'create'
			&& (string)($action['schema'] ?? '') === $schema
			&& is_string($id) === true && $id !== ''
		) {
			return $id;
		}

		return null;
	}//end createIdIn()

	/**
	 * Collect the non-empty string `id`s from a list of entries.
	 *
	 * @param array<int, array<string, mixed>> $entries The entries.
	 *
	 * @return array<int, string>
	 */
	private function ids(array $entries): array {
		$ids = [];
		foreach ($entries as $entry) {
			$id = ($entry['id'] ?? null);
			if (is_string($id) === true && $id !== '') {
				$ids[] = $id;
			}
		}

		return $ids;
	}//end ids()
}//end class
