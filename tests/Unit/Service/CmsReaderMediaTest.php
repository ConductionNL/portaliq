<?php

// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service;

use OCA\Portaliq\Service\Articles\PageArticle;
use OCA\Portaliq\Service\Cms\MediaLibraryReader;
use OCA\Portaliq\Service\Cms\MediaReferences;
use OCA\Portaliq\Service\CmsReader;
use OCA\Portaliq\Service\PortalRegisterContext;
use OCP\ICache;
use OCP\ICacheFactory;
use OCP\IURLGenerator;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\Log\NullLogger;

/**
 * site-page-seo-history-and-media T07, T08 (REQ-SPH-004, REQ-SPH-005): a
 * page refers to a library item as media:<id>, and the content API serves the
 * item's public address with its alternative text. Only a published item of
 * the page's own portal resolves.
 *
 * @spec openspec/specs/site-page-seo-history-and-media/spec.md
 */
class CmsReaderMediaTest extends TestCase {

	private const IMAGE = '0b6e7c1e-0000-4000-8000-00000000000a';

	private const DRAFT = '0b6e7c1e-0000-4000-8000-00000000000b';

	public function testTheHeroImageFromTheLibraryCarriesItsAddressAndAlternativeText(): void {
		$page = $this->reader(pages: [$this->page(['heroImage' => 'media:'.self::IMAGE])])
			->page(portal: 'gemeente', read: ['route' => '/contact', 'locale' => 'nl', 'audience' => 'anonymous']);

		$this->assertSame(
			['url' => 'https://gemeente.example/media/'.self::IMAGE.'?portal=gemeente', 'alt' => 'Het stadhuis aan de Markt'],
			$page['hero']
		);
	}//end testTheHeroImageFromTheLibraryCarriesItsAddressAndAlternativeText()

	/**
	 * page-answer-carries-help: the single page answer carries the page's
	 * help text, so the site can draw "Hulp bij deze pagina".
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-page-answer-carries-the-pages-help-text
	 */
	public function testThePageAnswerCarriesItsHelpText(): void {
		$page = $this->reader(pages: [$this->page(['helpText' => '  Hier ziet u hoe een raadslid stemde.  '])])
			->page(portal: 'gemeente', read: ['route' => '/contact', 'locale' => 'nl', 'audience' => 'anonymous']);
		$bare = $this->reader(pages: [$this->page([])])
			->page(portal: 'gemeente', read: ['route' => '/contact', 'locale' => 'nl', 'audience' => 'anonymous']);

		$this->assertSame('Hier ziet u hoe een raadslid stemde.', $page['helpText']);
		$this->assertSame('', $bare['helpText']);
	}//end testThePageAnswerCarriesItsHelpText()

	public function testAnAddressHeroImageIsServedAsIs(): void {
		$page = $this->reader(pages: [$this->page(['heroImage' => 'https://example.nl/a.jpg'])])
			->page(portal: 'gemeente', read: ['route' => '/contact', 'locale' => 'nl', 'audience' => 'anonymous']);

		$this->assertSame(['url' => 'https://example.nl/a.jpg', 'alt' => ''], $page['hero']);
	}//end testAnAddressHeroImageIsServedAsIs()

	public function testADraftOrUnknownItemLendsNothing(): void {
		$draft = $this->reader(pages: [$this->page(['heroImage' => 'media:'.self::DRAFT, 'seoImage' => 'media:nope'])])
			->page(portal: 'gemeente', read: ['route' => '/contact', 'locale' => 'nl', 'audience' => 'anonymous']);

		$this->assertNull($draft['hero']);
		$this->assertSame('', $draft['seo']['image']);
	}//end testADraftOrUnknownItemLendsNothing()

	public function testTheShareImageAndMarkdownReferencesResolve(): void {
		$page = $this->reader(pages: [$this->page([
			'seoImage' => 'media:'.self::IMAGE,
			'body' => ['type' => 'markdown', 'markdown' => "Tekst\n\n![Stadhuis](media:".self::IMAGE.")\n\n![Concept](media:".self::DRAFT.')'],
		])])->page(portal: 'gemeente', read: ['route' => '/contact', 'locale' => 'nl', 'audience' => 'anonymous']);

		$url = 'https://gemeente.example/media/'.self::IMAGE.'?portal=gemeente';
		$this->assertSame($url, $page['seo']['image']);
		$this->assertSame("Tekst\n\n![Stadhuis](".$url.")\n\n![Concept]()", $page['body']['markdown']);
	}//end testTheShareImageAndMarkdownReferencesResolve()

	public function testOnlyThePortalsPublishedItemsAreRead(): void {
		$this->reader(pages: []);

		$this->assertSame(['id' => self::IMAGE, 'title' => 'Stadhuis', 'alt' => 'Het stadhuis aan de Markt', 'kind' => 'image'], $this->library->item(portal: 'gemeente', id: self::IMAGE));
		$this->assertNull($this->library->item(portal: 'gemeente', id: self::DRAFT));
		$this->assertSame(['portal' => 'gemeente', 'status' => 'published'], $this->queried['media']);
	}//end testOnlyThePortalsPublishedItemsAreRead()

	public function testThePublishedPagesUsingAnItemAreNamed(): void {
		$this->reader(pages: [
			$this->page(['route' => '/contact', 'heroImage' => 'media:'.self::IMAGE]),
			$this->page(['route' => '/about', 'body' => ['type' => 'markdown', 'markdown' => '![x](media:'.self::IMAGE.')']]),
			$this->page(['route' => '/share', 'seoImage' => 'media:'.self::IMAGE]),
			$this->page(['route' => '/other', 'heroImage' => 'media:'.self::IMAGE.'0']),
		]);

		$this->assertSame(['/about', '/contact', '/share'], $this->library->pagesUsing(portal: 'gemeente', id: self::IMAGE));
		$this->assertSame(['portal' => 'gemeente', 'status' => 'published'], $this->queried['page']);
	}//end testThePublishedPagesUsingAnItemAreNamed()

	/**
	 * The library reader the last reader() built.
	 *
	 * @var MediaLibraryReader
	 */
	private MediaLibraryReader $library;

	/**
	 * The filters each schema was last queried with.
	 *
	 * @var array<string, array>
	 */
	public array $queried = [];

	/**
	 * A markdown page that names an article carries it; one that names none
	 * carries no article key (marketing-articles-from-pipelinq).
	 *
	 * @spec openspec/changes/archive/2026-11-24-marketing-articles-from-pipelinq/specs/marketing-articles/spec.md#requirement-a-page-can-show-an-article
	 *
	 * @return void
	 */
	public function testAMarkdownPageThatNamesAnArticleCarriesIt(): void {
		$shown = ['id' => 'a1', 'slug' => 'najaar', 'title' => 'Najaar', 'summary' => '', 'hero' => null, 'markdown' => '## Nieuw'];
		$articles = $this->createMock(PageArticle::class);
		$articles->expects($this->once())->method('shown')->with('gemeente', 'najaar', '')->willReturn($shown);

		$named = $this->reader(
			pages: [$this->page(['body' => ['type' => 'markdown', 'markdown' => 'Lees verder.', 'articleRef' => 'najaar']])],
			articles: $articles
		)->page(portal: 'gemeente', read: ['route' => '/contact', 'locale' => 'nl', 'audience' => 'anonymous']);

		$this->assertSame($shown, $named['body']['article']);
		$this->assertSame('najaar', $named['body']['articleRef']);
		$this->assertSame('Lees verder.', $named['body']['markdown']);

		$plain = $this->reader(pages: [$this->page([])], articles: $this->createMock(PageArticle::class))
			->page(portal: 'gemeente', read: ['route' => '/contact', 'locale' => 'nl', 'audience' => 'anonymous']);
		$this->assertArrayNotHasKey('article', $plain['body']);
	}//end testAMarkdownPageThatNamesAnArticleCarriesIt()

	/**
	 * A stored page on /contact.
	 *
	 * @param array<string, mixed> $fields Extra fields.
	 *
	 * @return array<string, mixed>
	 */
	private function page(array $fields): array {
		return $fields + ['title' => 'Contact', 'route' => '/contact', 'portal' => 'gemeente', 'status' => 'published', 'body' => ['type' => 'markdown', 'markdown' => '']];
	}//end page()

	/**
	 * A reader over an object service answering per schema.
	 *
	 * @param array<array>     $pages    The stored pages.
	 * @param PageArticle|null $articles The article resolver, when the test needs one.
	 *
	 * @return CmsReader
	 */
	private function reader(array $pages, ?PageArticle $articles=null): CmsReader {
		$media = [
			['id' => self::IMAGE, 'portal' => 'gemeente', 'title' => 'Stadhuis', 'kind' => 'image', 'status' => 'published', 'alt' => 'Het stadhuis aan de Markt'],
		];
		$test = $this;
		$objects = new class(['page' => $pages, 'media' => $media], $test) {

			public string $schema = '';

			/**
			 * Constructor.
			 *
			 * @param array<string, array> $rows The rows per schema.
			 * @param object               $test The test, for recording.
			 */
			public function __construct(private array $rows, private object $test) {
			}

			/**
			 * The rows of the schema in context.
			 *
			 * @param array $config        The query.
			 * @param bool  $_rbac         RBAC.
			 * @param bool  $_multitenancy Multitenancy.
			 *
			 * @return array
			 */
			public function findAll(array $config = [], bool $_rbac = true, bool $_multitenancy = true): array {
				$this->test->queried[$this->schema] = $config['filters'];
				return $this->rows[$this->schema] ?? [];
			}
		};

		$container = $this->createMock(ContainerInterface::class);
		$container->method('get')->willReturn($objects);
		$context = $this->createMock(PortalRegisterContext::class);
		$context->method('apply')->willReturnCallback(
			static function (object $service, string $schemaSlug): bool {
				$service->schema = $schemaSlug;
				return true;
			}
		);
		$cache = $this->createMock(ICache::class);
		$cache->method('get')->willReturn(null);
		$factory = $this->createMock(ICacheFactory::class);
		$factory->method('createDistributed')->willReturn($cache);
		$urls = $this->createMock(IURLGenerator::class);
		$urls->method('linkToRouteAbsolute')->willReturnCallback(
			static fn (string $route, array $params) => 'https://gemeente.example/media/'.$params['id'].'?portal='.$params['portal']
		);

		$this->library = new MediaLibraryReader($container, $factory, new NullLogger(), $context);

		return new CmsReader($container, $factory, new NullLogger(), $context, new MediaReferences($urls, $this->library), articles: $articles);
	}//end reader()
}//end class
