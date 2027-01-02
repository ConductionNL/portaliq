<?php

/**
 * Portaliq Page Choice (operate-pages-per-portal-and-client)
 *
 * Two choices over the pages the installed apps contribute. A portal's
 * navigation says per audience which pages show and in which order; it is
 * presentation only. An account's hidden pages are access: the pages go, and
 * so does every collection that only those pages showed.
 *
 * A page is named `<app>:<pageId>`. A page the choice does not name keeps its
 * place after the named ones, so an app installed later is never hidden by an
 * older choice.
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
 * @spec openspec/changes/operate-pages-per-portal-and-client/specs/portal-page-choice/spec.md
 */

declare(strict_types=1);

namespace OCA\Portaliq\Contribution;

use OCA\Portaliq\Kernel\Contracts\PageChoiceInterface;

/**
 * Applies a portal's page choice and an account's hidden pages to an aggregate.
 *
 * @spec openspec/changes/operate-pages-per-portal-and-client/specs/portal-page-choice/spec.md
 */
class PageChoice implements PageChoiceInterface {
	/**
	 * The key a choice uses for one page.
	 *
	 * @param string $app    The contributing app.
	 * @param string $pageId The page's id.
	 *
	 * @return string `<app>:<pageId>`.
	 *
	 * @spec openspec/changes/operate-pages-per-portal-and-client/specs/portal-page-choice/spec.md
	 */
	public static function keyOf(string $app, string $pageId): string {
		return $app . ':' . $pageId;
	}//end keyOf()

	/**
	 * Hide the pages a portal's navigation marks hidden and order the rest as
	 * listed. Pages the list does not name follow the named ones in their own
	 * order. Nothing but the page lists changes: a hidden page stays readable
	 * through the collection routes, because another portal of the same
	 * organisation may show it.
	 *
	 * @param array<string, mixed> $aggregate  The aggregate `{audience, organisation, contributions[]}`.
	 * @param mixed                $navigation The portal's navigation for this audience: `[{page, hidden}]`.
	 *
	 * @return array<string, mixed> The aggregate.
	 *
	 * @spec openspec/changes/operate-pages-per-portal-and-client/specs/portal-page-choice/spec.md#requirement-a-portal-shows-the-pages-its-administrator-chose-in-the-chosen-order-req-pgc-001
	 */
	public function arrange(array $aggregate, mixed $navigation): array {
		$listed = $this->listed(navigation: $navigation);
		if ($listed === [] || is_array($aggregate['contributions'] ?? null) === false) {
			return $aggregate;
		}

		$run  = new ArrangeRun(listed: $listed, rank: array_flip(array_keys($listed)), blocks: $this->restated(navigation: $navigation));
		$best = [];
		foreach ($aggregate['contributions'] as $i => $contribution) {
			$aggregate['contributions'][$i] = $run->arranged(contribution: $contribution);
			$best[$i] = $run->bestOf(contribution: $aggregate['contributions'][$i]);
		}

		$aggregate['contributions'] = self::byBestRank(contributions: $aggregate['contributions'], best: $best);

		return $aggregate;
	}//end arrange()

	/**
	 * The contributions ordered by their best listed page; ties keep their order.
	 *
	 * @param array<int, mixed> $contributions The contributions.
	 * @param array<int, int>   $best          Each contribution's best place.
	 *
	 * @return array<int, mixed>
	 */
	private static function byBestRank(array $contributions, array $best): array {
		$order = array_keys($contributions);
		usort($order, static fn (int $a, int $b): int => [$best[$a], $a] <=> [$best[$b], $b]);

		return array_values(array_map(static fn (int $position): mixed => $contributions[$position], $order));
	}//end byBestRank()

	/**
	 * Remove the pages an account may not see and the collections only those
	 * pages showed. A collection no page names (an inbox, say) stays.
	 *
	 * @param array<string, mixed> $aggregate The aggregate.
	 * @param mixed                $hidden    The account's hidden pages: `<app>:<pageId>`.
	 *
	 * @return array<string, mixed> The aggregate.
	 *
	 * @spec openspec/changes/operate-pages-per-portal-and-client/specs/portal-page-choice/spec.md#requirement-a-client-sees-only-the-pages-and-records-left-to-them-req-pgc-002
	 */
	public function withoutHidden(array $aggregate, mixed $hidden): array {
		$names = [];
		if (is_array($hidden) === true) {
			$names = array_values(array_filter($hidden, 'is_string'));
		}

		$keys = array_flip($names);
		if ($keys === [] || is_array($aggregate['contributions'] ?? null) === false) {
			return $aggregate;
		}

		foreach ($aggregate['contributions'] as $index => $contribution) {
			$aggregate['contributions'][$index] = $this->withoutHiddenPages(contribution: $contribution, keys: $keys);
		}

		return $aggregate;
	}//end withoutHidden()

	/**
	 * One contribution without its hidden pages and the collections only those pages showed.
	 *
	 * @param array<string, mixed> $contribution The contribution.
	 * @param array<string, int> $keys The hidden `<app>:<pageId>` keys, flipped.
	 *
	 * @return array<string, mixed> The contribution, unchanged when no page of it is hidden.
	 */
	private function withoutHiddenPages(array $contribution, array $keys): array {
		$pages = $this->partitionPages(pages: (array)($contribution['pages'] ?? []), app: (string)($contribution['app'] ?? ''), keys: $keys);
		if (count($pages['kept']) === count((array)($contribution['pages'] ?? []))) {
			return $contribution;
		}

		return $this->withClosedCollections(contribution: $contribution, kept: $pages['kept'], hidden: $pages['hidden']);
	}//end withoutHiddenPages()

	/**
	 * The pages split into those kept and those hidden, each in order.
	 *
	 * @param array<int, mixed>   $pages The contribution's pages.
	 * @param string              $app   The contributing app.
	 * @param array<string, int>  $keys  The hidden `<app>:<pageId>` keys, flipped.
	 *
	 * @return array{kept: array<int, mixed>, hidden: array<int, mixed>}
	 */
	private function partitionPages(array $pages, string $app, array $keys): array {
		$kept   = [];
		$hidden = [];
		foreach ($pages as $page) {
			if (isset($keys[self::keyOf(app: $app, pageId: (string)($page['id'] ?? ''))]) === true) {
				$hidden[] = $page;
				continue;
			}

			$kept[] = $page;
		}

		return ['kept' => $kept, 'hidden' => $hidden];
	}//end partitionPages()

	/**
	 * The contribution with only the kept pages, and without the collections
	 * only hidden pages showed.
	 *
	 * @param array<string, mixed> $contribution The contribution.
	 * @param array<int, mixed>    $kept         The kept pages.
	 * @param array<int, mixed>    $hidden       The hidden pages.
	 *
	 * @return array<string, mixed>
	 */
	private function withClosedCollections(array $contribution, array $kept, array $hidden): array {
		$closed                = array_diff($this->collectionsIn(pages: $hidden), $this->collectionsIn(pages: $kept));
		$contribution['pages'] = $kept;
		if ($closed !== [] && is_array($contribution['collections'] ?? null) === true) {
			$contribution['collections'] = array_values(
				array_filter(
					$contribution['collections'],
					static fn (mixed $collection): bool => in_array((string)($collection['id'] ?? ''), $closed, true) === false
				)
			);
		}

		return $contribution;
	}//end withClosedCollections()

	/**
	 * The collections the pages show, page by page.
	 *
	 * @param array<int, mixed> $pages The pages.
	 *
	 * @return array<int, string>
	 */
	private function collectionsIn(array $pages): array {
		$ids = [];
		foreach ($pages as $page) {
			$ids = array_merge($ids, $this->collectionsOf(page: $page));
		}

		return $ids;
	}//end collectionsIn()

	/**
	 * The collections a page shows: those of its blocks and its record pages.
	 *
	 * @param array<string, mixed> $page The page.
	 *
	 * @return array<int, string>
	 */
	private function collectionsOf(array $page): array {
		$ids = [];
		foreach ((array)($page['blocks'] ?? []) as $block) {
			if (is_array($block) === true && is_string($block['collection'] ?? null) === true) {
				$ids[] = $block['collection'];
			}
		}

		foreach (['record', 'records'] as $key) {
			if (is_array($page[$key] ?? null) === true && is_string($page[$key]['collection'] ?? null) === true) {
				$ids[] = $page[$key]['collection'];
			}
		}

		return array_values(array_unique($ids));
	}//end collectionsOf()

	/**
	 * The choice as `key => hidden`, in the listed order.
	 *
	 * @param mixed $navigation The portal's navigation for the audience.
	 *
	 * @return array<string, bool>
	 */
	/**
	 * The blocks the choice restates per page, `<app>:<pageId>` => blocks: an
	 * entry's `blocks` list replaces the page's own blocks on this portal only
	 * (a-portal-restates-a-pages-blocks). The first entry for a page wins, as
	 * in listed(); an entry without a list restates nothing.
	 *
	 * @param mixed $navigation The portal's navigation for this audience.
	 *
	 * @return array<string, array<int, mixed>>
	 *
	 * @spec openspec/specs/portal-page-choice/spec.md#requirement-a-portal-may-restate-the-blocks-of-a-page-it-shows-req-pgc-005
	 */
	private function restated(mixed $navigation): array {
		$out  = [];
		$seen = [];
		if (is_array($navigation) === false) {
			return $out;
		}

		foreach ($navigation as $entry) {
			$page = $this->pageOf(entry: $entry);
			if ($page === null || isset($seen[$page]) === true) {
				continue;
			}

			$seen[$page] = true;
			$blocks      = $this->restatedBlocks(entry: $entry);
			if ($blocks !== null) {
				$out[$page] = $blocks;
			}
		}

		return $out;
	}//end restated()

	/**
	 * The page a navigation entry names, or null when it names none.
	 *
	 * @param mixed $entry One navigation entry.
	 *
	 * @return string|null
	 */
	private function pageOf(mixed $entry): ?string {
		if (is_array($entry) === false) {
			return null;
		}

		$page = ($entry['page'] ?? null);
		if (is_string($page) === true) {
			return $page;
		}

		return null;
	}//end pageOf()

	/**
	 * The blocks a navigation entry restates, or null when it restates none.
	 *
	 * @param mixed $entry One navigation entry that names a page.
	 *
	 * @return array<int, mixed>|null A non-empty list of blocks, or null.
	 */
	private function restatedBlocks(mixed $entry): ?array {
		if (is_array($entry) === false) {
			return null;
		}

		$blocks = ($entry['blocks'] ?? null);
		if (is_array($blocks) === true && array_is_list($blocks) === true && $blocks !== []) {
			return $blocks;
		}

		return null;
	}//end restatedBlocks()

	/**
	 * The pages a navigation lists, each with whether it is hidden; the first entry of a page wins.
	 *
	 * @param mixed $navigation The navigation as sent.
	 *
	 * @return array<string, bool> Hidden per listed page.
	 */
	private function listed(mixed $navigation): array {
		$out = [];
		if (is_array($navigation) === false) {
			return $out;
		}

		foreach ($navigation as $entry) {
			$page = null;
			if (is_array($entry) === true) {
				$page = ($entry['page'] ?? null);
			}

			if (is_string($page) === true && preg_match('/^[A-Za-z0-9_-]+:[^\s]+$/', $page) === 1 && isset($out[$page]) === false) {
				$out[$page] = (($entry['hidden'] ?? false) === true);
			}
		}

		return $out;
	}//end listed()
}//end class
