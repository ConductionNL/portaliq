<?php

/**
 * Portaliq CMS Reader
 *
 * Reads portal-scoped CMS content (menus, pages, glossary) for the headless
 * content API (ADR-086 §§1, 3, 4, 5, 9).
 *
 * @category Service
 * @package  OCA\Portaliq\Service
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @version GIT: <git-id>
 *
 * @link https://conduction.nl
 *
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-all-content-must-be-scoped-to-a-portal
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service;

use OCA\Portaliq\Kernel\Contracts\CmsReaderInterface;
use OCA\Portaliq\Service\Articles\PageArticle;
use OCA\Portaliq\Service\Cms\ContentLocale;
use OCA\Portaliq\Service\Cms\MediaReferences;
use OCA\Portaliq\Service\Cms\PortalHelp;
use OCA\Portaliq\Service\Cms\PortalShell;
use OCP\ICacheFactory;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;

/**
 * Reads the CMS content of ONE portal.
 *
 * Every method takes the portal slug and filters on it. There is no
 * "read all pages" — an unscoped content query is the bug this class exists
 * to make impossible to write by accident.
 *
 * CACHING. Responses are cached under a key of
 * `portal + kind + route + locale + AUDIENCE`. The audience component is the
 * one that carries risk: without it, a page rendered for a signed-in visitor
 * is served to everyone who asks for the same URL. The unit test for this is
 * written so that removing the audience component makes it FAIL — the check is
 * only worth having if it has been seen to fail.
 *
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-public-content-reads-must-be-cached-keyed-by-audience
 *
 * @SuppressWarnings(PHPMD.TooManyPublicMethods) -- one method per kind of content the headless API serves.
 */
class CmsReader implements CmsReaderInterface {

	/**
	 * The audience-keyed distributed cache.
	 *
	 * @var CmsContentCache
	 */
	private readonly CmsContentCache $cache;

	/**
	 * The scoped read of CMS rows.
	 *
	 * @var CmsRows
	 */
	private readonly CmsRows $rows;

	/**
	 * Shapes the widgets of a page and expands its shared blocks.
	 *
	 * @var CmsSharedBlocks
	 */
	private readonly CmsSharedBlocks $blocks;

	/**
	 * The FAQ entries and the product finder.
	 *
	 * @var CmsFaq
	 */
	private readonly CmsFaq $faqReader;

	/**
	 * Constructor.
	 *
	 * @param ContainerInterface    $container    For the lazy OpenRegister lookup.
	 * @param ICacheFactory         $cacheFactory Creates the distributed cache.
	 * @param LoggerInterface       $logger       The logger.
	 * @param PortalRegisterContext $context      Points the shared ObjectService at this app's schemas.
	 * @param MediaReferences       $media        Resolves a page's media:<id> references.
	 * @param PortalRegionResolver  $regions      Groups a page's widgets by region.
	 * @param PortalShell           $shell        Projects the portal's header, footer and regions.
	 * @param PageArticle|null      $articles     Resolves the article a markdown page names.
	 * @param ContentLocale         $locales      Chooses the rows in the visitor's language.
	 *
	 * @return void
	 */
	public function __construct(
		ContainerInterface $container,
		ICacheFactory $cacheFactory,
		LoggerInterface $logger,
		PortalRegisterContext $context,
		private readonly MediaReferences $media,
		private readonly PortalRegionResolver $regions=new PortalRegionResolver(),
		private readonly PortalShell $shell=new PortalShell(),
		private readonly ?PageArticle $articles=null,
		private readonly ContentLocale $locales=new ContentLocale(),
	) {
		$this->cache     = new CmsContentCache(cache: $cacheFactory->createDistributed('portaliq_cms'), logger: $logger);
		$this->rows      = new CmsRows(container: $container, logger: $logger, context: $context);
		$this->blocks    = new CmsSharedBlocks(rows: $this->rows);
		$this->faqReader = new CmsFaq(cache: $this->cache, rows: $this->rows, reader: $this);
	}//end __construct()

	/**
	 * Read the menus of a portal.
	 *
	 * @param string $portal  The portal slug.
	 * @param string $locale   The locale.
	 * @param string $audience The requesting audience.
	 * @param string $defaultLocale The portal's default locale (its first), '' when unknown.
	 *
	 * @return array The menus, ordered by position.
	 *
	 * @spec openspec/specs/portaliq-cms/spec.md#requirement-all-content-must-be-scoped-to-a-portal
	 * @spec openspec/specs/portaliq-cms/spec.md#requirement-content-must-be-served-in-the-language-the-visitor-asked-for
	 */
	public function menus(string $portal, string $locale, string $audience, string $defaultLocale=''): array {
		$key = $this->cache->key(portal: $portal, kind: 'menus', selector: '', locale: $locale, audience: $audience);
		$hit = $this->cache->lookup(key: $key);
		if ($hit !== null) {
			return json_decode($hit, true) ?? [];
		}

		// Menus are translated as a set: the requested locale's when it has any,
		// else the default locale's, plus every menu without a locale.
		$rows = $this->locales->filter(
			rows: $this->rows->query(schema: 'menu', filters: ['portal' => $portal]),
			locale: $locale,
			defaultLocale: $defaultLocale
		);
		usort($rows, static fn ($a, $b) => (int)($a['position'] ?? 0) <=> (int)($b['position'] ?? 0));

		$menus = array_map(fn (array $row) => $this->shapeMenu(row: $row), $rows);
		$this->cache->store($key, json_encode($menus));

		return $menus;
	}//end menus()

	/**
	 * Read the published pages of a portal, without their bodies.
	 *
	 * @param string $portal  The portal slug.
	 * @param string $locale   The locale.
	 * @param string $audience The requesting audience.
	 * @param string $defaultLocale The portal's default locale (its first), '' when unknown.
	 *
	 * @return array The page summaries.
	 *
	 * @spec openspec/specs/portaliq-cms/spec.md#requirement-all-content-must-be-scoped-to-a-portal
	 * @spec openspec/specs/portaliq-cms/spec.md#requirement-content-must-be-served-in-the-language-the-visitor-asked-for
	 */
	public function pages(string $portal, string $locale, string $audience, string $defaultLocale=''): array {
		$key = $this->cache->key(portal: $portal, kind: 'pages', selector: '', locale: $locale, audience: $audience);
		$hit = $this->cache->lookup(key: $key);
		if ($hit !== null) {
			return json_decode($hit, true) ?? [];
		}

		// One summary per route, in the language page() would serve there.
		$byRoute = [];
		foreach ($this->rows->query(schema: 'page', filters: ['portal' => $portal, 'status' => 'published']) as $row) {
			$byRoute[(string)($row['route'] ?? '')][] = $row;
		}

		$pages = [];
		foreach ($byRoute as $candidates) {
			$row = $this->locales->pick(rows: $candidates, locale: $locale, defaultLocale: $defaultLocale);
			$pages[] = [
				'title'   => (string)($row['title'] ?? ''),
				'route'   => (string)($row['route'] ?? ''),
				'summary' => (string)($row['summary'] ?? ''),
				'helpText' => (new PortalHelp())->pageText(value: ($row['helpText'] ?? null)),
				'locale'  => (string)($row['locale'] ?? ''),
				'bodyType' => (string)($row['body']['type'] ?? ''),
			];
		}

		usort($pages, static fn ($a, $b) => strcmp($a['route'], $b['route']));
		$this->cache->store($key, json_encode($pages));

		return $pages;
	}//end pages()

	/**
	 * Read one published page by route.
	 *
	 * @param string $portal  The portal slug.
	 * @param string $route    The in-site route.
	 * @param string $locale   The locale.
	 * @param string $audience The requesting audience.
	 * @param string $organisation The serving portal's organisation, for shared blocks; '' leaves them unexpanded.
	 * @param string $defaultLocale The portal's default locale (its first), '' when unknown.
	 *
	 * @return array|null The page, or null when there is no published page there.
	 *
	 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-page-body-must-be-either-a-widget-grid-or-markdown
	 * @spec openspec/changes/site-shared-page-blocks/tasks.md#t02
	 * @spec openspec/specs/portaliq-cms/spec.md#requirement-content-must-be-served-in-the-language-the-visitor-asked-for
	 */
	public function page(string $portal, string $route, string $locale, string $audience, string $organisation='', string $defaultLocale=''): ?array {
		// The organisation is part of the key: a placed shared block expands for
		// the organisation it is read for, and a read without one must not
		// hand its unexpanded page to a read with one.
		$selector = $this->pageSelector(route: $route, organisation: $organisation);

		$key = $this->cache->key(portal: $portal, kind: 'page', selector: $selector, locale: $locale, audience: $audience);
		$hit = $this->cache->lookup(key: $key);
		if ($hit !== null) {
			return $this->withArticle(page: $this->cachedPage(hit: $hit), portal: $portal, organisation: $organisation);
		}

		$page = $this->publishedPage(portal: $portal, route: $route, organisation: $organisation, locale: $locale, defaultLocale: $defaultLocale);

		$this->cache->store($key, json_encode($page ?? []));

		return $this->withArticle(page: $page, portal: $portal, organisation: $organisation);
	}//end page()

	/**
	 * The page's cache selector: the route, with the organisation when there is one.
	 *
	 * @param string $route        The in-site route.
	 * @param string $organisation The serving portal's organisation, or ''.
	 *
	 * @return string
	 *
	 * @spec openspec/changes/site-shared-page-blocks/tasks.md#t02
	 */
	private function pageSelector(string $route, string $organisation): string {
		$selector = $route;
		if ($organisation !== '') {
			$selector = $route . '#org=' . $organisation;
		}

		return $selector;
	}//end pageSelector()

	/**
	 * A cached page, or null when the cache holds the empty answer.
	 *
	 * @param string $hit The cached JSON.
	 *
	 * @return array<string, mixed>|null
	 *
	 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-page-body-must-be-either-a-widget-grid-or-markdown
	 */
	private function cachedPage(string $hit): array|null {
		$decoded = json_decode($hit, true);
		if ($decoded === []) {
			return null;
		}

		return $decoded;
	}//end cachedPage()

	/**
	 * The published page on the route, shaped, or null.
	 *
	 * @param string $portal       The portal slug.
	 * @param string $route        The in-site route.
	 * @param string $organisation The serving portal's organisation, or ''.
	 * @param string $locale        The requested locale.
	 * @param string $defaultLocale The portal's default locale, '' when unknown.
	 *
	 * @return array<string, mixed>|null
	 *
	 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-page-body-must-be-either-a-widget-grid-or-markdown
	 */
	private function publishedPage(string $portal, string $route, string $organisation, string $locale='', string $defaultLocale=''): array|null {
		// The `status` filter is applied in the QUERY, not after. A draft page
		// must never reach this process's memory, let alone a response: an
		// unpublished route and a non-existent route are answered identically,
		// so the API is not an existence oracle for unreleased content.
		$rows = $this->rows->query(schema: 'page', filters: ['portal' => $portal, 'route' => $route, 'status' => 'published']);

		// The route is re-checked here, not trusted to the filter: a filter
		// that silently widened would serve a DIFFERENT page under this route.
		// A route can hold one page per language; ContentLocale picks the one
		// in the requested locale, else the default locale's, else one without
		// a locale, else whichever there is.
		$atRoute = array_filter($rows, static fn (array $row): bool => (string)($row['route'] ?? '') === $route);
		$chosen  = $this->locales->pick(rows: array_values($atRoute), locale: $locale, defaultLocale: $defaultLocale);
		$page    = null;
		if ($chosen !== null) {
			$page = $this->shapePage(row: $chosen, organisation: $organisation);
		}

		return $page;
	}//end publishedPage()

	/**
	 * The page with the article its markdown body names, read now: only a
	 * published or archived article of the portal's organisation shows, and
	 * any other answer is null (marketing-articles-from-pipelinq).
	 *
	 * @param array|null $page         The shaped page, or null.
	 * @param string     $portal       The portal slug.
	 * @param string     $organisation The serving portal's organisation.
	 *
	 * @return array|null The page, with `body.article` when the body names one.
	 *
	 * @spec openspec/changes/archive/2026-11-24-marketing-articles-from-pipelinq/specs/marketing-articles/spec.md#requirement-a-page-can-show-an-article
	 */
	private function withArticle(?array $page, string $portal, string $organisation): ?array {
		$ref = ($page['body']['articleRef'] ?? '');
		if ($page === null || is_string($ref) === false || $ref === '' || $this->articles === null) {
			return $page;
		}

		$page['body']['article'] = $this->articles->shown(portal: $portal, ref: $ref, organisation: $organisation);

		return $page;
	}//end withArticle()

	/**
	 * Resolve the stored identifier of a page at a route, published or not.
	 *
	 * FOR EDITORS ONLY, and the caller is what makes that true. Everything else
	 * on this class answers a PUBLIC question and filters `status` in the query
	 * so a draft never reaches this process; this method deliberately does not,
	 * because an editor's whole reason to ask is to open the draft. The
	 * `_rbac: false` read underneath it therefore has no authorization of its
	 * own — {@see \OCA\Portaliq\Controller\CmsEditorController::editingContext()}
	 * refuses before calling here, and this method must never be reached from a
	 * path that does not.
	 *
	 * Nothing is cached. An editor who has just created a page and is looking
	 * for the way into it is precisely the caller a stale negative would strand.
	 *
	 * @param string $portal The portal slug.
	 * @param string $route  The in-site route, leading slash included.
	 *
	 * @return string|null The object identifier, or null when no page is there.
	 *
	 * @spec openspec/specs/portal-page-designer/spec.md#requirement-the-site-must-offer-an-editing-entry-point-only-to-a-visitor-who-may-edit
	 */
	public function identify(string $portal, string $route): ?string {
		if ($portal === '' || $route === '') {
			return null;
		}

		$rows = $this->rows->query(schema: 'page', filters: ['portal' => $portal, 'route' => $route]);
		foreach ($rows as $row) {
			if ((string)($row['route'] ?? '') !== $route) {
				continue;
			}

			$id = $this->rows->rowId(row: $row);
			if ($id !== null) {
				return $id;
			}
		}

		return null;
	}//end identify()

	/**
	 * Every row of one schema for a portal, drafts included, for the editor's
	 * publish check. The caller has already established that the person may
	 * edit; this read bypasses RBAC like every other read here.
	 *
	 * @param string $portal The portal slug.
	 * @param string $schema `page`, `menu` or `glossaryTerm`.
	 *
	 * @return array<int, array<string, mixed>>
	 *
	 * @spec openspec/changes/archive/2026-11-25-portal-cms-admin-ui/tasks.md#task-2
	 */
	public function rowsForCheck(string $portal, string $schema): array {
		if (in_array($schema, ['page', 'menu', 'glossaryTerm'], true) === false) {
			return [];
		}

		return $this->rows->query(schema: $schema, filters: ['portal' => $portal]);
	}//end rowsForCheck()

	/**
	 * Read the glossary of a portal.
	 *
	 * @param string $portal  The portal slug.
	 * @param string $locale   The locale.
	 * @param string $audience The requesting audience.
	 * @param string $defaultLocale The portal's default locale (its first), '' when unknown.
	 *
	 * @return array The glossary terms, alphabetical.
	 *
	 * @spec openspec/specs/portaliq-cms/spec.md#requirement-all-content-must-be-scoped-to-a-portal
	 * @spec openspec/specs/portaliq-cms/spec.md#requirement-content-must-be-served-in-the-language-the-visitor-asked-for
	 */
	public function glossary(string $portal, string $locale, string $audience, string $defaultLocale=''): array {
		$key = $this->cache->key(portal: $portal, kind: 'glossary', selector: '', locale: $locale, audience: $audience);
		$hit = $this->cache->lookup(key: $key);
		if ($hit !== null) {
			return json_decode($hit, true) ?? [];
		}

		// Translated as a set, like the menus.
		$rows = $this->locales->filter(
			rows: $this->rows->query(schema: 'glossaryTerm', filters: ['portal' => $portal]),
			locale: $locale,
			defaultLocale: $defaultLocale
		);
		$terms = [];
		foreach ($rows as $row) {
			$terms[] = [
				'term'       => (string)($row['term'] ?? ''),
				'definition' => (string)($row['definition'] ?? ''),
				'synonyms'   => array_values((array)($row['synonyms'] ?? [])),
				'source'     => (string)($row['source'] ?? ''),
			];
		}

		usort($terms, static fn ($a, $b) => strcasecmp($a['term'], $b['term']));
		$this->cache->store($key, json_encode($terms));

		return $terms;
	}//end glossary()

	/**
	 * Shape a stored menu row for the API.
	 *
	 * @param array $row The stored menu.
	 *
	 * @return array The API shape.
	 */
	private function shapeMenu(array $row): array {
		$items = [];
		foreach ((array)($row['items'] ?? []) as $item) {
			if (is_array($item) === true) {
				$items[] = $this->shapeMenuItem(item: $item);
			}
		}

		usort($items, static fn ($a, $b) => $a['order'] <=> $b['order']);

		return [
			'title'    => (string)($row['title'] ?? ''),
			'position' => (int)($row['position'] ?? 0),
			'items'    => $items,
		];
	}//end shapeMenu()

	/**
	 * Shape one top-level menu item, with its children ordered.
	 *
	 * @param array $item The stored item.
	 *
	 * @return array The API shape.
	 */
	private function shapeMenuItem(array $item): array {
		$children = [];
		foreach ((array)($item['items'] ?? []) as $child) {
			if (is_array($child) === true) {
				$children[] = $this->shapeMenuChild(child: $child);
			}
		}

		usort($children, static fn ($a, $b) => $a['order'] <=> $b['order']);

		return [
			'order'       => (int)($item['order'] ?? 0),
			'name'        => (string)($item['name'] ?? ''),
			'link'        => (string)($item['link'] ?? ''),
			'description' => (string)($item['description'] ?? ''),
			'icon'        => (string)($item['icon'] ?? ''),
			'items'       => $children,
		];
	}//end shapeMenuItem()

	/**
	 * Shape one child of a menu item.
	 *
	 * Only ONE level of children is emitted. A third level in stored data is
	 * dropped here rather than passed on, so a consumer never has to guess
	 * how deep the tree can go.
	 *
	 * @param array $child The stored child.
	 *
	 * @return array The API shape.
	 */
	private function shapeMenuChild(array $child): array {
		return [
			'order' => (int)($child['order'] ?? 0),
			'name'  => (string)($child['name'] ?? ''),
			'link'  => (string)($child['link'] ?? ''),
			'icon'  => (string)($child['icon'] ?? ''),
		];
	}//end shapeMenuChild()

	/**
	 * A page's search-engine fields, stored flat as `seo*` so the page form
	 * shows them, served as one `seo` object to the API and the head
	 * (site-page-seo-history-and-media). Missing fields are empty, never absent.
	 *
	 * @param array $row The stored page.
	 *
	 * @return array{title: string, description: string, noindex: bool, image: string}
	 */
	private function shapeSeo(array $row): array {
		$portal = (string)($row['portal'] ?? '');

		return [
			'title'       => (string)($row['seoTitle'] ?? ''),
			'description' => (string)($row['seoDescription'] ?? ''),
			'noindex'     => (($row['seoNoindex'] ?? false) === true),
			'image'       => $this->media->image(portal: $portal, value: (string)($row['seoImage'] ?? '')),
		];
	}//end shapeSeo()

	/**
	 * The portal's shell as the public site contract serves it.
	 *
	 * @param array<string, mixed> $portal The portal record.
	 *
	 * @return array<string, mixed> `authentication`, `headerVariant`, `footer` and `regions`.
	 *
	 * @spec openspec/changes/archive/2026-12-02-portal-theme-blocks-and-contributed-pages/specs/portaliq-cms/spec.md#requirement-the-header-must-be-a-block-whose-shape-the-portal-chooses-req-ptb-004
	 */
	public function shell(array $portal): array {
		return $this->shell->project(portal: $portal);
	}//end shell()

	/**
	 * Shape a stored page row for the API.
	 *
	 * @param array  $row          The stored page.
	 * @param string $organisation The serving portal's organisation, for shared blocks.
	 *
	 * @return array The API shape.
	 */
	private function shapePage(array $row, string $organisation=''): array {
		$portal = (string)($row['portal'] ?? '');

		return [
			'title'   => (string)($row['title'] ?? ''),
			'route'   => (string)($row['route'] ?? ''),
			'summary' => (string)($row['summary'] ?? ''),
			'helpText' => (new PortalHelp())->pageText(value: ($row['helpText'] ?? null)),
			'locale'  => (string)($row['locale'] ?? ''),
			'seo'     => $this->shapeSeo(row: $row),
			'hero'    => $this->media->hero(portal: $portal, value: ($row['heroImage'] ?? null)),
			'body'    => $this->shapeBody(row: $row, organisation: $organisation),
		];
	}//end shapePage()

	/**
	 * Shape a stored page's body: markdown source, or a widget grid.
	 *
	 * @param array  $row          The stored page.
	 * @param string $organisation The serving portal's organisation, for shared blocks.
	 *
	 * @return array The API shape of the body.
	 */
	private function shapeBody(array $row, string $organisation): array {
		$body = (array)($row['body'] ?? []);
		$type = (string)($body['type'] ?? 'markdown');

		// The regions this page empties on purpose (REQ-PTB-009). Served for
		// both body types: a markdown page can clear the portal's hero too.
		$shaped = ['type' => $type, 'clearedRegions' => $this->regions->cleared(cleared: ($body['clearedRegions'] ?? []))];
		if ($type !== 'markdown') {
			return $shaped + $this->shapeGrid(row: $row, organisation: $organisation);
		}

		// Served as SOURCE. Rendering to HTML here would force every
		// consumer that wants markdown — a Docusaurus build, most
		// obviously — to parse it back out, losing fidelity for nothing.
		// Only a media:<id> link target is rewritten to the item's address.
		$shaped['markdown'] = $this->media->markdown(portal: (string)($row['portal'] ?? ''), markdown: (string)($body['markdown'] ?? ''));

		// A markdown page may name an article (marketing-articles-from-pipelinq).
		// The reference is cached with the page; the article itself is read
		// per request in withArticle(), so publishing or archiving it shows
		// at once without a page write to drop the cache.
		$articleRef = $body['articleRef'] ?? '';
		if (is_string($articleRef) === true && trim($articleRef) !== '') {
			$shaped['articleRef'] = trim($articleRef);
		}

		return $shaped;
	}//end shapeBody()

	/**
	 * Shape a grid body: its widgets ordered by row then column, its aside
	 * column, and the same widgets grouped by region.
	 *
	 * @param array  $row          The stored page.
	 * @param string $organisation The serving portal's organisation, for shared blocks.
	 *
	 * @return array `widgets`, `aside`, `columnGap`, `bands` and `trail` when asked for, `regions` and `unknownRegions`.
	 */
	private function shapeGrid(array $row, string $organisation): array {
		$body = (array)($row['body'] ?? []);

		// The portal goes along for the form placements: each is served with
		// its stored form's help details, read now and not when the page was
		// made (help-texts-and-form-help).
		$widgets = $this->blocks->shapeWidgets(raw: (array)($body['widgets'] ?? []));
		$widgets = $this->blocks->expand(widgets: $widgets, organisation: $organisation, portal: (string)($row['portal'] ?? ''));

		usort(
			$widgets,
			static fn ($a, $b) => [$a['gridY'], $a['gridX']] <=> [$b['gridY'], $b['gridX']]
		);

		// The same widgets grouped by region, beside the flat list the
		// Docusaurus plugin reads (REQ-PTB-008). A slot that names no region
		// is reported, not dropped silently. An empty map stays an object.
		$grouped = $this->regions->group(widgets: $widgets);

		$layout = $this->shapeColumns(body: $body) + $this->shapeBands(body: $body) + $this->shapeTrail(body: $body);

		return ['widgets' => $widgets] + $layout + [
			'regions'        => $this->regions->forJson(regions: $grouped['regions']),
			'unknownRegions' => $grouped['unknownRegions'],
		];
	}//end shapeGrid()

	/**
	 * The page's columns: a fixed-width aside column, when the page asks for
	 * one (site-aside-column), and the room between its columns, when it
	 * names one (board rijkshuisstijl/PtStart); the site checks the ranges.
	 *
	 * @param array $body The stored body.
	 *
	 * @return array `aside` and `columnGap` when asked for, or nothing.
	 *
	 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-page-may-give-its-aside-a-fixed-width
	 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-page-may-name-the-room-between-its-columns
	 */
	private function shapeColumns(array $body): array {
		$columns = [];
		if (is_numeric($body['columnGap'] ?? null) === true) {
			$columns['columnGap'] = (int) $body['columnGap'];
		}

		$aside = $body['aside'] ?? null;
		if (is_array($aside) === false || is_numeric($aside['width'] ?? null) === false) {
			return $columns;
		}

		$gap = null;
		if (is_numeric($aside['gap'] ?? null) === true) {
			$gap = (int) $aside['gap'];
		}

		return ['aside' => ['width' => (int) $aside['width'], 'gap' => $gap]] + $columns;
	}//end shapeColumns()

	/**
	 * The rows the page paints on a band of the theme, when it names any
	 * (rows-on-a-band): each `from`, `to` and `tone`, as integers and a
	 * string; the site checks the range and the tone.
	 *
	 * @param array $body The stored body.
	 *
	 * @return array `['bands' => ...]`, or nothing.
	 *
	 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-page-may-paint-rows-on-a-band-of-the-theme-req-rob-001
	 */
	private function shapeBands(array $body): array {
		$bands = [];
		foreach ((array)($body['bands'] ?? []) as $band) {
			if (is_array($band) === false || is_numeric($band['from'] ?? null) === false
				|| is_numeric($band['to'] ?? null) === false || is_string($band['tone'] ?? null) === false
			) {
				continue;
			}

			$bands[] = ['from' => (int)$band['from'], 'to' => (int)$band['to'], 'tone' => $band['tone']];
		}

		if ($bands === []) {
			return [];
		}

		return ['bands' => $bands];
	}//end shapeBands()

	/**
	 * The crumbs a page names above itself, when it names any (board
	 * frankendesk/PtService): each `label` and in-site `route` as strings, at
	 * most five; the site checks the words and the route again.
	 *
	 * @param array $body The stored body.
	 *
	 * @return array `['trail' => ...]`, or nothing.
	 *
	 * @spec openspec/specs/site-look/spec.md#requirement-a-page-may-name-its-own-trail
	 */
	private function shapeTrail(array $body): array {
		$trail = [];
		foreach ((array)($body['trail'] ?? []) as $crumb) {
			if (is_array($crumb) === false || is_string($crumb['label'] ?? null) === false
				|| is_string($crumb['route'] ?? null) === false
			) {
				continue;
			}

			$label = trim($crumb['label']);
			$route = trim($crumb['route']);
			if ($label === '' || str_starts_with($route, '/') === false || str_starts_with($route, '//') === true) {
				continue;
			}

			$trail[] = ['label' => $label, 'route' => $route];
			if (count($trail) === 5) {
				break;
			}
		}

		if ($trail === []) {
			return [];
		}

		return ['trail' => $trail];
	}//end shapeTrail()

	/**
	 * Hits and misses of the content cache since it was first used.
	 *
	 * @return array{hits: int, misses: int}
	 *
	 * @spec openspec/specs/portaliq-cms/spec.md#requirement-public-content-reads-must-be-cached-keyed-by-audience
	 */
	public function cacheStats(): array {
		return $this->cache->stats();
	}//end cacheStats()

	/**
	 * The cache key of a read: portal, kind, selector, locale and AUDIENCE.
	 *
	 * @param string $portal   The portal slug.
	 * @param string $kind     The kind of content.
	 * @param string $selector The route or other selector, or ''.
	 * @param string $locale   The locale.
	 * @param string $audience The requesting audience.
	 *
	 * @return string
	 *
	 * @spec openspec/specs/portaliq-cms/spec.md#requirement-public-content-reads-must-be-cached-keyed-by-audience
	 */
	public function cacheKey(string $portal, string $kind, string $selector, string $locale, string $audience): string {
		return $this->cache->key(portal: $portal, kind: $kind, selector: $selector, locale: $locale, audience: $audience);
	}//end cacheKey()

	/**
	 * Drop every cached entry for a portal.
	 *
	 * @param string $portal The portal slug.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portaliq-cms/spec.md#requirement-public-content-reads-must-be-cached-keyed-by-audience
	 */
	public function invalidate(string $portal): void {
		$this->cache->invalidate(portal: $portal);
	}//end invalidate()

	/**
	 * Read the published FAQ entries of a portal, for one page or one topic or all.
	 *
	 * @param string $portal   The portal slug.
	 * @param string $locale   The locale.
	 * @param string $audience The requesting audience.
	 * @param string $page     Only the entries shown on this page route, or '' for no filter.
	 * @param string $topic    Only the entries of this topic, or '' for no filter.
	 *
	 * @return array The entries: question, answer, topic, pages.
	 *
	 * @spec openspec/changes/archive/2026-11-25-public-faq-and-product-finder/tasks.md#t02
	 */
	public function faq(string $portal, string $locale, string $audience, string $page='', string $topic=''): array {
		return $this->faqReader->faq(portal: $portal, locale: $locale, audience: $audience, page: $page, topic: $topic);
	}//end faq()

	/**
	 * Read one published product finder of a portal.
	 *
	 * @param string $portal   The portal slug.
	 * @param string $id       The finder's id, or '' for the first published one.
	 * @param string $locale   The locale.
	 * @param string $audience The requesting audience.
	 *
	 * @return array|null The finder, or null when there is none published.
	 *
	 * @spec openspec/changes/archive/2026-11-25-public-faq-and-product-finder/tasks.md#t02
	 */
	public function finder(string $portal, string $id, string $locale, string $audience): ?array {
		return $this->faqReader->finder(portal: $portal, id: $id, locale: $locale, audience: $audience);
	}//end finder()
}//end class
