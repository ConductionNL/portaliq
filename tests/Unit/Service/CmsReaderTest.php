<?php

/**
 * CmsReaderTest
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Service
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @link https://conduction.nl
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service;

use OCA\Portaliq\Service\Cms\MediaLibraryReader;
use OCA\Portaliq\Service\Cms\MediaReferences;
use OCA\Portaliq\Service\CmsReader;
use OCA\Portaliq\Service\PortalRegisterContext;
use OCP\ICache;
use OCP\ICacheFactory;
use OCP\IURLGenerator;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;

/**
 * The cache key is the thing worth testing here.
 *
 * Everything else in CmsReader is shaping; the key is the one line where a
 * mistake becomes a cross-visitor data leak rather than a rendering bug, and
 * where nothing on screen would look wrong.
 */
class CmsReaderTest extends TestCase {
	private const GRID_PAGE = '{"title":"Home","route":"\/","summary":"Start","helpText":"","locale":"nl","seo":{"title":"Home | Tilburg","description":"","noindex":false,"image":""},"hero":null,"body":{"type":"grid","clearedRegions":["hero"],"widgets":[{"id":"h","widgetKey":"hero","slot":"hero","gridX":0,"gridY":0,"gridWidth":12,"gridHeight":4,"props":[]},{"id":"a","widgetKey":"markdown","slot":"body","gridX":0,"gridY":1,"gridWidth":12,"gridHeight":4,"props":[]},{"id":"b","widgetKey":"markdown","slot":"body","gridX":2,"gridY":1,"gridWidth":12,"gridHeight":4,"props":[]}],"aside":{"width":300,"gap":null},"regions":{"hero":[{"id":"h","widgetKey":"hero","slot":"hero","gridX":0,"gridY":0,"gridWidth":12,"gridHeight":4,"props":[]}],"main":[{"id":"a","widgetKey":"markdown","slot":"body","gridX":0,"gridY":1,"gridWidth":12,"gridHeight":4,"props":[]},{"id":"b","widgetKey":"markdown","slot":"body","gridX":2,"gridY":1,"gridWidth":12,"gridHeight":4,"props":[]}]},"unknownRegions":[]}}';

	private const MARKDOWN_PAGE = '{"title":"Tekst","route":"\/tekst","summary":"","helpText":"","locale":"","seo":{"title":"","description":"","noindex":false,"image":""},"hero":null,"body":{"type":"markdown","clearedRegions":[],"markdown":"# Kop"}}';

	private const MENU = '[{"title":"Hoofd","position":2,"items":[{"order":1,"name":"A","link":"","description":"","icon":"","items":[{"order":0,"name":"A0","link":"","icon":""},{"order":3,"name":"A3","link":"","icon":"x"}]},{"order":2,"name":"B","link":"\/b","description":"Bee","icon":"bee","items":[]}]}]';


	/**
	 * The reader under test.
	 *
	 * @var CmsReader
	 */
	private CmsReader $reader;

	/**
	 * The cache double.
	 *
	 * @var ICache
	 */
	private ICache $cache;

	/**
	 * The container double, wired per-test by withRows().
	 *
	 * @var ContainerInterface
	 */
	private ContainerInterface $container;


	/**
	 * Build the reader with doubles.
	 *
	 * @return void
	 */
	protected function setUp(): void {
		parent::setUp();

		$this->cache = $this->createMock(ICache::class);
		$this->container = $this->createMock(ContainerInterface::class);
		$factory = $this->createMock(ICacheFactory::class);
		$factory->method('createDistributed')->willReturn($this->cache);

		// The context helper is a double that always succeeds: what it does —
		// keeping another app's leftover schema ref out of this app's reads —
		// has its own test, and stubbing it here keeps these assertions about
		// the cache key rather than about OpenRegister's context handling.
		$context = $this->createMock(PortalRegisterContext::class);
		$context->method('apply')->willReturn(true);

		$this->reader = new CmsReader(
			$this->container,
			$factory,
			$this->createMock(LoggerInterface::class),
			$context,
			new MediaReferences($this->createMock(IURLGenerator::class), $this->createMock(MediaLibraryReader::class))
		);
	}//end setUp()


	/**
	 * The audience must change the key.
	 *
	 * THIS IS THE CONTROL. If `cacheKey()` ever stops including the audience,
	 * these two calls collapse onto one cache entry and an authenticated
	 * visitor's page is served to anonymous ones. Nothing about the site would
	 * look wrong; the only signal is this assertion.
	 *
	 * @return void
	 */
	public function testAudienceIsPartOfTheCacheKey(): void {
		$anonymous = $this->reader->cacheKey('open-tilburg', 'page', '/over-ons', 'nl', 'anonymous');
		$authenticated = $this->reader->cacheKey('open-tilburg', 'page', '/over-ons', 'nl', 'authenticated');

		$this->assertNotSame(
			$anonymous,
			$authenticated,
			'Anonymous and authenticated reads MUST NOT share a cache entry. '
			. 'If this fails, one visitor\'s page is being served to everybody.'
		);
	}//end testAudienceIsPartOfTheCacheKey()


	/**
	 * The portal must change the key.
	 *
	 * @return void
	 */
	public function testPortalIsPartOfTheCacheKey(): void {
		$this->assertNotSame(
			$this->reader->cacheKey('open-tilburg', 'page', '/over-ons', 'nl', 'anonymous'),
			$this->reader->cacheKey('open-venray', 'page', '/over-ons', 'nl', 'anonymous'),
			'Two sites publishing the same route MUST NOT share a cache entry.'
		);
	}//end testPortalIsPartOfTheCacheKey()


	/**
	 * The locale must change the key.
	 *
	 * @return void
	 */
	public function testLocaleIsPartOfTheCacheKey(): void {
		$this->assertNotSame(
			$this->reader->cacheKey('open-tilburg', 'page', '/over-ons', 'nl', 'anonymous'),
			$this->reader->cacheKey('open-tilburg', 'page', '/over-ons', 'en', 'anonymous'),
			'A translated page MUST NOT be served under the wrong locale.'
		);
	}//end testLocaleIsPartOfTheCacheKey()


	/**
	 * Identical inputs must produce an identical key.
	 *
	 * Without this, the three assertions above would also pass for a key that
	 * was simply random — and a cache that never hits is indistinguishable
	 * from no cache at all except in the metrics nobody reads.
	 *
	 * @return void
	 */
	public function testIdenticalInputsProduceIdenticalKeys(): void {
		$this->assertSame(
			$this->reader->cacheKey('open-tilburg', 'page', '/over-ons', 'nl', 'anonymous'),
			$this->reader->cacheKey('open-tilburg', 'page', '/over-ons', 'nl', 'anonymous')
		);
	}//end testIdenticalInputsProduceIdenticalKeys()


	/**
	 * Invalidation must clear by portal prefix.
	 *
	 * The prefix clear is what reaches per-route page entries, whose keys
	 * cannot be enumerated from here. Those entries include NEGATIVE results,
	 * so a missed prefix clear leaves a newly created route 404ing until its
	 * TTL expires.
	 *
	 * @return void
	 */
	public function testInvalidateClearsThePortalPrefix(): void {
		$this->cache->expects($this->once())
			->method('clear')
			->with('open-tilburg|');

		$this->reader->invalidate('open-tilburg');
	}//end testInvalidateClearsThePortalPrefix()


	/**
	 * An unscoped query must return nothing rather than everything.
	 *
	 * A read with no portal is not a broad read — it is a read that would
	 * serve one tenant's content under another's domain. Failing closed here
	 * is the difference between an empty page and a cross-tenant leak.
	 *
	 * @return void
	 */
	public function testAnUnscopedReadReturnsNothing(): void {
		$this->cache->method('get')->willReturn(null);

		$this->assertSame([], $this->reader->menus('', 'nl', 'anonymous'));
		$this->assertSame([], $this->reader->pages('', 'nl', 'anonymous'));
		$this->assertSame([], $this->reader->glossary('', 'nl', 'anonymous'));
		$this->assertNull($this->reader->page(portal: '', read: ['route' => '/', 'locale' => 'nl', 'audience' => 'anonymous']));
	}//end testAnUnscopedReadReturnsNothing()


	/**
	 * A page's unpublished draft must never reach the public API.
	 *
	 * THIS ASSERTS THE LEAK, NOT THE SHAPE. `shapePage()` copies named keys, so
	 * a draft is excluded by omission — which is exactly the kind of guarantee
	 * that survives until someone adds a convenience `+ $row` merge and nothing
	 * anywhere fails. The fixture therefore carries a draft whose content is
	 * distinguishable from the published body, and the assertion is that no
	 * part of it appears in the response at all.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-page-designer/spec.md#requirement-a-page-must-carry-a-draft-body-that-is-never-served-publicly
	 */
	public function testADraftIsNeverServedPublicly(): void {
		$this->cache->method('get')->willReturn(null);
		$this->withRows(
			[
				[
					'title'  => 'Welkom',
					'route'  => '/',
					'status' => 'published',
					'body'   => [
						'type'     => 'grid',
						'widgets'  => [
							[
								'id'         => 'intro',
								'widgetKey'  => 'markdown',
								'gridX'      => 0,
								'gridY'      => 0,
								'gridWidth'  => 12,
								'gridHeight' => 4,
								'props'      => ['markdown' => 'PUBLISHED COPY'],
							],
						],
					],
					'draftBody' => [
						'type'    => 'grid',
						'widgets' => [
							[
								'id'         => 'secret',
								'widgetKey'  => 'markdown',
								'gridX'      => 0,
								'gridY'      => 0,
								'gridWidth'  => 12,
								'gridHeight' => 4,
								'props'      => ['markdown' => 'UNANNOUNCED REORGANISATION'],
							],
						],
					],
				],
			]
		);

		$page = $this->reader->page(portal: 'open-tilburg', read: ['route' => '/', 'locale' => 'nl', 'audience' => 'anonymous']);
		$encoded = json_encode($page);

		$this->assertStringNotContainsString(
			'UNANNOUNCED REORGANISATION',
			$encoded,
			'An unpublished draft reached the public content API.'
		);
		$this->assertStringNotContainsString('draftBody', $encoded);
		$this->assertStringNotContainsString('secret', $encoded);
		$this->assertStringContainsString('PUBLISHED COPY', $encoded);
	}//end testADraftIsNeverServedPublicly()


	/**
	 * A draft FAQ entry is never served; the rest stand in their order and filter by page.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/archive/2026-11-25-public-faq-and-product-finder/tasks.md#t02
	 */
	public function testAFaqDraftIsNeverServedAndEntriesAreFiltered(): void {
		$this->cache->method('get')->willReturn(null);
		$this->withRows(
			[
				['question' => 'Tweede?', 'answer' => 'b', 'status' => 'published', 'order' => 20, 'pages' => ['/parkeren'], 'topic' => 'Parkeren'],
				['question' => 'GEHEIM?', 'answer' => 'x', 'status' => 'draft', 'order' => 1, 'pages' => ['/parkeren']],
				['question' => 'Eerste?', 'answer' => 'a', 'status' => 'published', 'order' => 10, 'pages' => ['/parkeren', '/afval'], 'topic' => 'Parkeren'],
				['question' => 'Afval?', 'answer' => 'c', 'status' => 'published', 'order' => 5, 'pages' => ['/afval'], 'topic' => 'Afval'],
			]
		);

		$all = $this->reader->faq('open-tilburg', 'nl', 'anonymous');
		$this->assertSame(['Afval?', 'Eerste?', 'Tweede?'], array_column($all, 'question'));
		$this->assertStringNotContainsString('GEHEIM', json_encode($all));
		$this->assertSame(['Eerste?', 'Tweede?'], array_column($this->reader->faq('open-tilburg', 'nl', 'anonymous', '/parkeren'), 'question'));
		$this->assertSame(['Afval?'], array_column($this->reader->faq('open-tilburg', 'nl', 'anonymous', '', 'Afval'), 'question'));
	}//end testAFaqDraftIsNeverServedAndEntriesAreFiltered()


	/**
	 * A finder offers only products whose page is published, and keeps the question rules.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/archive/2026-11-25-public-faq-and-product-finder/tasks.md#t02
	 */
	public function testAFinderOffersOnlyPublishedProducts(): void {
		$this->cache->method('get')->willReturn(null);
		$this->withRows(
			[
				[
					'id' => 'f1',
					'title' => 'Welke vergunning?',
					'status' => 'published',
					'products' => ['/p/a', '/p/gone'],
					'questions' => [
						['id' => 'q1', 'text' => 'Woont u in de binnenstad?', 'excludesOnNo' => ['/p/a']],
						['id' => 'q2', 'text' => ''],
					],
				],
				['title' => 'Product A', 'route' => '/p/a', 'summary' => '38,50 euro per jaar', 'status' => 'published', 'body' => ['type' => 'markdown']],
			]
		);

		$finder = $this->reader->finder('open-tilburg', 'f1', 'nl', 'anonymous');
		// Each product carries its page's summary, the line under its name.
		$this->assertSame([['route' => '/p/a', 'title' => 'Product A', 'summary' => '38,50 euro per jaar']], $finder['products']);
		$this->assertCount(1, $finder['questions']);
		$this->assertSame(['/p/a'], $finder['questions'][0]['excludesOnNo']);
		$this->assertNull($this->reader->finder('open-tilburg', 'other', 'nl', 'anonymous'));
	}//end testAFinderOffersOnlyPublishedProducts()


	/**
	 * The page a visitor gets carries the help of the stored form its placement names.
	 *
	 * Asserted from the reader, the caller: a class that shapes the help but is
	 * never asked would pass its own test and change nothing on the site.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/site-help-texts/spec.md#requirement-a-form-offers-help-without-losing-the-answers-req-htf-001
	 */
	public function testAFormPlacementIsServedWithItsStoredFormsHelp(): void {
		$this->cache->method('get')->willReturn(null);
		$this->withRows(
			[
				[
					'title'  => 'Woo-verzoek indienen',
					'route'  => '/woo-verzoek',
					'portal' => 'zuiddrecht',
					'status' => 'published',
					'body'   => [
						'type'    => 'grid',
						'widgets' => [
							['id' => 'form', 'widgetKey' => 'form', 'props' => ['formId' => 'f-1', 'fields' => []]],
						],
					],
				],
				['id' => 'f-1', 'portal' => 'zuiddrecht', 'help' => ['phone' => '14 021', 'email' => 'woo@zuiddrecht.example']],
			]
		);

		$page = $this->reader->page(portal: 'zuiddrecht', read: ['route' => '/woo-verzoek', 'locale' => 'nl', 'audience' => 'anonymous']);

		$this->assertSame(
			['phone' => '14 021', 'email' => 'woo@zuiddrecht.example'],
			$page['body']['widgets'][0]['props']['formHelp']
		);
		$this->assertSame(2, substr_count((string)json_encode($page['body']), '14 021'), 'the copy grouped by region carries it too');
	}//end testAFormPlacementIsServedWithItsStoredFormsHelp()


	/**
	 * A block of the serving organisation expands into the placement; the placement keeps its cell.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/site-shared-page-blocks/tasks.md#t02
	 */
	public function testSharedBlockExpandsForTheSameOrganisation(): void {
		$this->cache->method('get')->willReturn(null);
		$this->withRows($this->pageAndBlockRows(status: 'published', organisation: 'gemeente-voorbeeld'));

		$page = $this->reader->page(portal: 'inwoners', read: ['route' => '/', 'locale' => 'nl', 'audience' => 'anonymous', 'organisation' => 'gemeente-voorbeeld']);
		$placement = $page['body']['widgets'][0];

		$this->assertSame('sharedBlock', $placement['widgetKey']);
		$this->assertSame(['gridX' => 0, 'gridY' => 0, 'gridWidth' => 6, 'gridHeight' => 2], [
			'gridX' => $placement['gridX'], 'gridY' => $placement['gridY'], 'gridWidth' => $placement['gridWidth'], 'gridHeight' => $placement['gridHeight'],
		]);
		$this->assertFalse($placement['props']['unavailable']);
		$this->assertCount(1, $placement['props']['widgets'], 'the nested placement inside the block is dropped');
		$this->assertSame('Open van negen tot vijf', $placement['props']['widgets'][0]['props']['markdown']);
	}//end testSharedBlockExpandsForTheSameOrganisation()


	/**
	 * Another organisation's block expands to nothing, exactly as a block that is not there.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/site-shared-page-blocks/tasks.md#t02
	 */
	public function testForeignBlockExpandsToNothing(): void {
		$this->cache->method('get')->willReturn(null);
		$this->withRows($this->pageAndBlockRows(status: 'published', organisation: 'gemeente-voorbeeld'));
		$foreign = $this->reader->page(portal: 'noord', read: ['route' => '/', 'locale' => 'nl', 'audience' => 'anonymous', 'organisation' => 'gemeente-noord'])['body']['widgets'][0]['props'];

		$this->withRows(array_slice($this->pageAndBlockRows(status: 'published', organisation: 'gemeente-noord'), 0, 1));
		$missing = $this->reader->page(portal: 'noord', read: ['route' => '/', 'locale' => 'nl', 'audience' => 'anonymous', 'organisation' => 'gemeente-noord'])['body']['widgets'][0]['props'];

		$this->assertSame(['block' => 'blk-1', 'widgets' => [], 'unavailable' => true], $foreign);
		$this->assertSame($missing, $foreign, 'a foreign block and a missing one answer the same');
	}//end testForeignBlockExpandsToNothing()


	/**
	 * An unpublished block expands to nothing, and so does a read with no organisation.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/site-shared-page-blocks/tasks.md#t02
	 */
	public function testUnpublishedBlockExpandsToNothing(): void {
		$this->cache->method('get')->willReturn(null);
		$this->withRows($this->pageAndBlockRows(status: 'draft', organisation: 'gemeente-voorbeeld'));
		$draft = $this->reader->page(portal: 'inwoners', read: ['route' => '/', 'locale' => 'nl', 'audience' => 'anonymous', 'organisation' => 'gemeente-voorbeeld'])['body']['widgets'][0]['props'];
		$this->assertTrue($draft['unavailable']);
		$this->assertSame([], $draft['widgets']);
		$this->assertStringNotContainsString('Open van negen', json_encode($draft));

		$this->withRows($this->pageAndBlockRows(status: 'published', organisation: 'gemeente-voorbeeld'));
		$this->assertTrue($this->reader->page(portal: 'inwoners', read: ['route' => '/', 'locale' => 'nl', 'audience' => 'anonymous'])['body']['widgets'][0]['props']['unavailable']);
	}//end testUnpublishedBlockExpandsToNothing()


	/**
	 * A page placing one block, then the block.
	 *
	 * @param string $status       The block's status.
	 * @param string $organisation The block's organisation.
	 *
	 * @return array The rows.
	 */
	private function pageAndBlockRows(string $status, string $organisation): array {
		return [
			[
				'title' => 'Home', 'route' => '/', 'status' => 'published',
				'body' => ['type' => 'grid', 'widgets' => [
					['id' => 'w1', 'widgetKey' => 'sharedBlock', 'gridX' => 0, 'gridY' => 0, 'gridWidth' => 6, 'gridHeight' => 2, 'props' => ['block' => 'blk-1']],
				]],
			],
			[
				'id' => 'blk-1', 'title' => 'Contact', 'status' => $status, 'organisation' => $organisation,
				'widgets' => [
					['id' => 'b1', 'widgetKey' => 'markdown', 'gridX' => 0, 'gridY' => 0, 'gridWidth' => 12, 'gridHeight' => 2, 'props' => ['markdown' => 'Open van negen tot vijf']],
					['id' => 'b2', 'widgetKey' => 'sharedBlock', 'gridX' => 0, 'gridY' => 2, 'gridWidth' => 12, 'gridHeight' => 2, 'props' => ['block' => 'blk-1']],
				],
			],
		];
	}//end pageAndBlockRows()


	/**
	 * An editor's route lookup finds the page behind a route, published or not.
	 *
	 * `identify()` is the one read on this class that deliberately does NOT
	 * filter `status`: an editor's whole reason to ask is to open the draft.
	 * That makes the DRAFT case the one worth asserting — a lookup that
	 * silently inherited the public filter would work in every manual test
	 * against a published page and fail exactly when an editor needed it.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-page-designer/spec.md#requirement-the-site-must-offer-an-editing-entry-point-only-to-a-visitor-who-may-edit
	 */
	public function testIdentifyFindsAnUnpublishedPageToo(): void {
		$this->withRows(
			[
				[
					'@self'  => ['id' => 'aa11'],
					'route'  => '/concept',
					'status' => 'draft',
				],
			]
		);

		$this->assertSame('aa11', $this->reader->identify('open-tilburg', '/concept'));
	}//end testIdentifyFindsAnUnpublishedPageToo()


	/**
	 * A flat `id` is accepted as well as the `@self` envelope.
	 *
	 * OpenRegister returns both shapes depending on how a row was projected,
	 * and a lookup that read only one of them returns null for a page that is
	 * plainly there — which the site renders as "no editing available here".
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-page-designer/spec.md#requirement-the-site-must-offer-an-editing-entry-point-only-to-a-visitor-who-may-edit
	 */
	public function testIdentifyReadsAFlatIdentifier(): void {
		$this->withRows([['id' => 'bb22', 'route' => '/contact']]);

		$this->assertSame('bb22', $this->reader->identify('open-tilburg', '/contact'));
	}//end testIdentifyReadsAFlatIdentifier()


	/**
	 * A route with no page behind it identifies nothing.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-page-designer/spec.md#requirement-the-site-must-offer-an-editing-entry-point-only-to-a-visitor-who-may-edit
	 */
	public function testIdentifyReturnsNullForAnUnknownRoute(): void {
		$this->withRows([['@self' => ['id' => 'cc33'], 'route' => '/ergens-anders']]);

		$this->assertNull($this->reader->identify('open-tilburg', '/contact'));
	}//end testIdentifyReturnsNullForAnUnknownRoute()


	/**
	 * An unscoped identify refuses rather than searching every portal.
	 *
	 * Same rule as every other read here: without a portal this would resolve a
	 * route to whichever site happened to own it, and hand an editor of site A
	 * the designer for site B's page.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-page-designer/spec.md#requirement-the-site-must-offer-an-editing-entry-point-only-to-a-visitor-who-may-edit
	 */
	public function testIdentifyRefusesWithoutAPortalOrRoute(): void {
		$this->assertNull($this->reader->identify('', '/contact'));
		$this->assertNull($this->reader->identify('open-tilburg', ''));
	}//end testIdentifyRefusesWithoutAPortalOrRoute()


	/**
	 * Wire the container to an ObjectService double returning fixed rows.
	 *
	 * @param array $rows The rows findAll() should return.
	 *
	 * @return void
	 */
	private function withRows(array $rows): void {
		$objectService = new class($rows) {

			/**
			 * The rows to return.
			 *
			 * @var array
			 */
			public array $rows;


			/**
			 * Constructor.
			 *
			 * @param array $rows The rows.
			 */
			public function __construct(array $rows) {
				$this->rows = $rows;
			}


			/**
			 * Set the register context.
			 *
			 * @param string $register The register slug.
			 *
			 * @return void
			 */
			public function setRegister(string $register): void {
			}


			/**
			 * Set the schema context.
			 *
			 * @param string $schema The schema slug.
			 *
			 * @return void
			 */
			public function setSchema(string $schema): void {
			}


			/**
			 * Return the fixed rows.
			 *
			 * @param array $config         The query config.
			 * @param bool  $_rbac          RBAC toggle.
			 * @param bool  $_multitenancy  Multitenancy toggle.
			 *
			 * @return array The rows.
			 */
			public function findAll(array $config = [], bool $_rbac = true, bool $_multitenancy = true): array {
				return $this->rows;
			}


		};

		$this->container->method('get')->willReturn($objectService);
		$this->cache->method('get')->willReturn(null);
	}//end withRows()


	/**
	 * Menus come back ordered, with exactly two levels.
	 *
	 * A third level in stored data is DROPPED rather than passed on, so a
	 * consumer never has to guess how deep the tree can go.
	 *
	 * @return void
	 */
	public function testMenusAreOrderedAndTruncatedToTwoLevels(): void {
		$this->withRows(
			[
				[
					'title' => 'Second',
					'position' => 5,
					'items' => [],
				],
				[
					'title' => 'First',
					'position' => 1,
					'items' => [
						[
							'order' => 2,
							'name' => 'B',
							'link' => '/b',
						],
						[
							'order' => 1,
							'name' => 'A',
							'link' => '/a',
							'items' => [
								[
									'order' => 2,
									'name' => 'A2',
									'link' => '/a2',
									'items' => [['name' => 'TOO DEEP']],
								],
								[
									'order' => 1,
									'name' => 'A1',
									'link' => '/a1',
								],
							],
						],
					],
				],
			]
		);

		$menus = $this->reader->menus(portal: 'open-tilburg', locale: 'nl', audience: 'anonymous');

		$this->assertSame(['First', 'Second'], array_column($menus, 'title'));
		$this->assertSame(['A', 'B'], array_column($menus[0]['items'], 'name'));
		$this->assertSame(['A1', 'A2'], array_column($menus[0]['items'][0]['items'], 'name'));
		$this->assertArrayNotHasKey('items', $menus[0]['items'][0]['items'][0]);
	}//end testMenusAreOrderedAndTruncatedToTwoLevels()


	/**
	 * site-page-seo-history-and-media REQ-SPH-001: the flat seo fields are
	 * served as one `seo` object, and a page without them serves empty ones.
	 *
	 * @return void
	 */
	public function testThePagesSearchFieldsAreServedAsOneObject(): void {
		$this->withRows(
			[
				[
					'title' => 'Afval',
					'route' => '/afval',
					'seoTitle' => 'Afval en recycling',
					'seoDescription' => 'Wanneer de container wordt geleegd.',
					'seoNoindex' => true,
					'seoImage' => 'https://example.nl/afval.jpg',
					'body' => ['type' => 'markdown', 'markdown' => ''],
				],
			]
		);

		$page = $this->reader->page(portal: 'open-tilburg', read: ['route' => '/afval', 'locale' => 'nl', 'audience' => 'anonymous']);

		$this->assertSame(
			['title' => 'Afval en recycling', 'description' => 'Wanneer de container wordt geleegd.', 'noindex' => true, 'image' => 'https://example.nl/afval.jpg'],
			$page['seo']
		);
	}//end testThePagesSearchFieldsAreServedAsOneObject()

	/**
	 * A page without search fields serves empty ones, never absent ones.
	 *
	 * @return void
	 */
	public function testAPageWithoutSearchFieldsServesEmptyOnes(): void {
		$this->withRows([['title' => 'Kaal', 'route' => '/kaal', 'body' => ['type' => 'markdown', 'markdown' => '']]]);

		$page = $this->reader->page(portal: 'open-tilburg', read: ['route' => '/kaal', 'locale' => 'nl', 'audience' => 'anonymous']);

		$this->assertSame(['title' => '', 'description' => '', 'noindex' => false, 'image' => ''], $page['seo']);
	}//end testAPageWithoutSearchFieldsServesEmptyOnes()

	/**
	 * A markdown page is returned as source, not converted.
	 *
	 * @return void
	 */
	public function testAMarkdownPageIsReturnedAsSource(): void {
		$markdown = "## Kop\n\n```php\n<?php echo 1;\n```\n";
		$this->withRows(
			[
				[
					'title' => 'Over ons',
					'route' => '/over-ons',
					'body' => [
						'type' => 'markdown',
						'markdown' => $markdown,
					],
				],
			]
		);

		$page = $this->reader->page(portal: 'open-tilburg', read: ['route' => '/over-ons', 'locale' => 'nl', 'audience' => 'anonymous']);

		$this->assertSame('markdown', $page['body']['type']);
		$this->assertSame($markdown, $page['body']['markdown']);
		$this->assertArrayNotHasKey('widgets', $page['body']);
	}//end testAMarkdownPageIsReturnedAsSource()


	/**
	 * Grid widgets are ordered by row then column.
	 *
	 * Reading order, so a consumer that ignores the coordinates entirely still
	 * renders something sensible.
	 *
	 * @return void
	 */
	public function testGridWidgetsAreOrderedByRowThenColumn(): void {
		$this->withRows(
			[
				[
					'title' => 'Home',
					'route' => '/',
					'body' => [
						'type' => 'grid',
						'widgets' => [
							[
								'id' => 'c',
								'widgetKey' => 'markdown',
								'gridX' => 6,
								'gridY' => 1,
								'gridWidth' => 6,
								'gridHeight' => 2,
							],
							[
								'id' => 'a',
								'widgetKey' => 'markdown',
								'gridX' => 0,
								'gridY' => 0,
								'gridWidth' => 12,
								'gridHeight' => 2,
							],
							[
								'id' => 'b',
								'widgetKey' => 'markdown',
								'gridX' => 0,
								'gridY' => 1,
								'gridWidth' => 6,
								'gridHeight' => 2,
							],
						],
					],
				],
			]
		);

		$page = $this->reader->page(portal: 'open-tilburg', read: ['route' => '/', 'locale' => 'nl', 'audience' => 'anonymous']);

		$this->assertSame(['a', 'b', 'c'], array_column($page['body']['widgets'], 'id'));
	}//end testGridWidgetsAreOrderedByRowThenColumn()


	/**
	 * portal-theme-blocks-and-contributed-pages REQ-PTB-008 and REQ-PTB-009:
	 * the page body serves its widgets grouped by region beside the flat
	 * list, reports a slot that names no region, carries the regions it
	 * clears, and still never projects `draftBody`.
	 *
	 * @return void
	 */
	public function testAPageServesItsRegionsBesideItsWidgets(): void {
		$this->withRows(
			[
				[
					'title' => 'Home',
					'route' => '/',
					'body' => [
						'type' => 'grid',
						'clearedRegions' => ['aside', 'nowhere'],
						'widgets' => [
							['id' => 'hero', 'widgetKey' => 'hero', 'slot' => 'hero', 'gridY' => 0],
							['id' => 'intro', 'widgetKey' => 'markdown', 'slot' => 'body', 'gridY' => 1],
							['id' => 'typo', 'widgetKey' => 'markdown', 'slot' => 'heder', 'gridY' => 2],
						],
					],
					'draftBody' => ['type' => 'grid', 'widgets' => [['id' => 'secret', 'widgetKey' => 'markdown']]],
				],
			]
		);

		$page = $this->reader->page(portal: 'open-tilburg', read: ['route' => '/', 'locale' => 'nl', 'audience' => 'anonymous']);

		$this->assertSame(['hero', 'intro', 'typo'], array_column($page['body']['widgets'], 'id'), 'body.widgets is unchanged');
		$this->assertSame(['hero', 'main'], array_keys($page['body']['regions']));
		$this->assertSame(['intro'], array_column($page['body']['regions']['main'], 'id'));
		$this->assertSame(['heder'], $page['body']['unknownRegions']);
		$this->assertSame(['aside'], $page['body']['clearedRegions']);
		$this->assertArrayNotHasKey('draftBody', $page);
		$this->assertStringNotContainsString('secret', (string)json_encode($page));
	}//end testAPageServesItsRegionsBesideItsWidgets()

	/**
	 * A grid page serves the aside column it asks for, as whole pixels, and
	 * a page that asks for none serves no aside.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-page-may-give-its-aside-a-fixed-width
	 */
	public function testAGridPageServesItsAsideColumn(): void {
		$this->withRows(
			rows: [
				['title' => 'Home', 'route' => '/', 'body' => ['type' => 'grid', 'aside' => ['width' => '340', 'gap' => 56], 'widgets' => []]],
				['title' => 'Over', 'route' => '/over', 'body' => ['type' => 'grid', 'aside' => ['gap' => 56], 'widgets' => []]],
			]
		);

		$home = $this->reader->page(portal: 'open-tilburg', read: ['route' => '/', 'locale' => 'nl', 'audience' => 'anonymous']);
		$over = $this->reader->page(portal: 'open-tilburg', read: ['route' => '/over', 'locale' => 'nl', 'audience' => 'anonymous']);

		$this->assertSame(expected: ['width' => 340, 'gap' => 56], actual: $home['body']['aside']);
		$this->assertArrayNotHasKey(key: 'aside', array: $over['body'], message: 'an aside without a width is not served');
	}//end testAGridPageServesItsAsideColumn()

	/**
	 * A grid page serves the room between its columns it names, as whole
	 * pixels; a page that names none, or no number, serves none.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-page-may-name-the-room-between-its-columns
	 */
	public function testAGridPageServesTheRoomBetweenItsColumns(): void {
		$this->withRows(
			rows: [
				['title' => 'Home', 'route' => '/', 'body' => ['type' => 'grid', 'columnGap' => '40', 'widgets' => []]],
				['title' => 'Over', 'route' => '/over', 'body' => ['type' => 'grid', 'columnGap' => 'wide', 'widgets' => []]],
			]
		);

		$home = $this->reader->page(portal: 'open-tilburg', read: ['route' => '/', 'locale' => 'nl', 'audience' => 'anonymous']);
		$over = $this->reader->page(portal: 'open-tilburg', read: ['route' => '/over', 'locale' => 'nl', 'audience' => 'anonymous']);

		$this->assertSame(expected: 40, actual: $home['body']['columnGap']);
		$this->assertArrayNotHasKey(key: 'columnGap', array: $over['body'], message: 'a gap that is no number is not served');
	}//end testAGridPageServesTheRoomBetweenItsColumns()

	/**
	 * A grid page serves the rows it paints on a band, and leaves out a band
	 * that names no rows; a page without bands serves none.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-page-may-paint-rows-on-a-band-of-the-theme-req-rob-001
	 */
	public function testAGridPageServesItsRowBands(): void {
		$this->withRows(
			rows: [
				['title' => 'Home', 'route' => '/', 'body' => ['type' => 'grid', 'bands' => [['from' => '0', 'to' => 4, 'tone' => 'primary-light'], ['tone' => 'primary-light'], 'x'], 'widgets' => []]],
				['title' => 'Over', 'route' => '/over', 'body' => ['type' => 'grid', 'widgets' => []]],
			]
		);

		$home = $this->reader->page(portal: 'open-tilburg', read: ['route' => '/', 'locale' => 'nl', 'audience' => 'anonymous']);
		$over = $this->reader->page(portal: 'open-tilburg', read: ['route' => '/over', 'locale' => 'nl', 'audience' => 'anonymous']);

		$this->assertSame(expected: [['from' => 0, 'to' => 4, 'tone' => 'primary-light']], actual: $home['body']['bands']);
		$this->assertArrayNotHasKey(key: 'bands', array: $over['body']);
	}//end testAGridPageServesItsRowBands()

	/**
	 * A grid page serves the trail it names above itself, leaving out a crumb
	 * without words or with an address outside the site; a page without one
	 * serves none.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/site-look/spec.md#requirement-a-page-may-name-its-own-trail
	 */
	public function testAGridPageServesItsOwnTrail(): void {
		$trail = [
			['label' => ' Alle diensten ', 'route' => '/diensten'],
			['label' => '', 'route' => '/leeg'],
			['label' => 'Elders', 'route' => 'https://example.org/'],
			['label' => 'Ook elders', 'route' => '//example.org/'],
			'x',
			['label' => 'Wonen en verhuizen', 'route' => '/diensten'],
		];
		$this->withRows(
			rows: [
				['title' => 'Verhuizing doorgeven', 'route' => '/verhuizing-doorgeven', 'body' => ['type' => 'grid', 'trail' => $trail, 'widgets' => []]],
				['title' => 'Over', 'route' => '/over', 'body' => ['type' => 'grid', 'widgets' => []]],
			]
		);

		$service = $this->reader->page(portal: 'open-tilburg', read: ['route' => '/verhuizing-doorgeven', 'locale' => 'nl', 'audience' => 'anonymous']);
		$over    = $this->reader->page(portal: 'open-tilburg', read: ['route' => '/over', 'locale' => 'nl', 'audience' => 'anonymous']);

		$this->assertSame(
			expected: [['label' => 'Alle diensten', 'route' => '/diensten'], ['label' => 'Wonen en verhuizen', 'route' => '/diensten']],
			actual: $service['body']['trail']
		);
		$this->assertArrayNotHasKey(key: 'trail', array: $over['body']);
	}//end testAGridPageServesItsOwnTrail()

	/**
	 * A trail serves at most five crumbs, the first five that are kept.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/site-look/spec.md#requirement-a-page-may-name-its-own-trail
	 */
	public function testATrailServesAtMostFiveCrumbs(): void {
		$trail = array_map(static fn (int $n): array => ['label' => 'Stap ' . $n, 'route' => '/stap-' . $n], range(1, 7));
		$this->withRows(
			rows: [
				['title' => 'Diep', 'route' => '/diep', 'body' => ['type' => 'grid', 'trail' => $trail, 'widgets' => []]],
			]
		);

		$page = $this->reader->page(portal: 'open-tilburg', read: ['route' => '/diep', 'locale' => 'nl', 'audience' => 'anonymous']);

		$this->assertSame(
			expected: ['/stap-1', '/stap-2', '/stap-3', '/stap-4', '/stap-5'],
			actual: array_column(array: $page['body']['trail'], column_key: 'route')
		);
	}//end testATrailServesAtMostFiveCrumbs()

	/**
	 * A grid page without widgets serves `regions` as an empty JSON object,
	 * and a markdown page still carries the regions it clears.
	 *
	 * @return void
	 */
	public function testEmptyRegionsStayAnObject(): void {
		$this->withRows(
			[
				['title' => 'Leeg', 'route' => '/leeg', 'body' => ['type' => 'grid', 'widgets' => []]],
				['title' => 'Tekst', 'route' => '/tekst', 'body' => ['type' => 'markdown', 'markdown' => 'x', 'clearedRegions' => ['hero']]],
			]
		);

		$grid = $this->reader->page(portal: 'open-tilburg', read: ['route' => '/leeg', 'locale' => 'nl', 'audience' => 'anonymous']);
		$this->assertSame('{}', json_encode($grid['body']['regions']));

		$markdown = $this->reader->page(portal: 'open-tilburg', read: ['route' => '/tekst', 'locale' => 'nl', 'audience' => 'anonymous']);
		$this->assertSame(['hero'], $markdown['body']['clearedRegions']);
	}//end testEmptyRegionsStayAnObject()


	/**
	 * A route that does not match returns null, not the first row.
	 *
	 * The query filters by route, but the match is re-checked here: a filter
	 * that silently widened would otherwise serve a DIFFERENT page under the
	 * requested route, which renders perfectly and is wrong.
	 *
	 * @return void
	 */
	public function testANonMatchingRouteReturnsNull(): void {
		$this->withRows(
			[
				[
					'title' => 'Something else',
					'route' => '/elsewhere',
					'body' => ['type' => 'markdown'],
				],
			]
		);

		$this->assertNull(
			$this->reader->page(portal: 'open-tilburg', read: ['route' => '/over-ons', 'locale' => 'nl', 'audience' => 'anonymous'])
		);
	}//end testANonMatchingRouteReturnsNull()


	/**
	 * Page summaries are route-sorted and carry no body.
	 *
	 * @return void
	 */
	public function testPageSummariesAreSortedAndBodyless(): void {
		$this->withRows(
			[
				[
					'title' => 'Zeta',
					'route' => '/zeta',
					'body' => ['type' => 'markdown', 'markdown' => 'secret-ish'],
				],
				[
					'title' => 'Alpha',
					'route' => '/alpha',
					'body' => ['type' => 'grid'],
				],
			]
		);

		$pages = $this->reader->pages(portal: 'open-tilburg', locale: 'nl', audience: 'anonymous');

		$this->assertSame(['/alpha', '/zeta'], array_column($pages, 'route'));
		$this->assertSame(['grid', 'markdown'], array_column($pages, 'bodyType'));
		$this->assertArrayNotHasKey('body', $pages[0]);
	}//end testPageSummariesAreSortedAndBodyless()


	/**
	 * Glossary terms come back alphabetically, case-insensitively.
	 *
	 * @return void
	 */
	public function testGlossaryTermsAreAlphabetical(): void {
		$this->withRows(
			[
				['term' => 'zaak', 'definition' => 'z'],
				['term' => 'Aanvraag', 'definition' => 'a'],
				['term' => 'besluit', 'definition' => 'b'],
			]
		);

		$terms = $this->reader->glossary(portal: 'open-tilburg', locale: 'nl', audience: 'anonymous');

		$this->assertSame(['Aanvraag', 'besluit', 'zaak'], array_column($terms, 'term'));
	}//end testGlossaryTermsAreAlphabetical()


	/**
	 * Two pages at one route, one Dutch and one English: each language gets
	 * its own (#703). The Dutch row is stored FIRST, so a reader that ignored
	 * the locale would serve it to the English visitor too.
	 *
	 * @return void
	 */
	public function testEachLocaleGetsItsOwnPageAtTheSameRoute(): void {
		$this->withRows($this->overOnsInTwoLanguages());

		$nl = $this->reader->page(portal: 'open-tilburg', read: ['route' => '/over-ons', 'locale' => 'nl', 'audience' => 'anonymous', 'defaultLocale' => 'nl']);
		$en = $this->reader->page(portal: 'open-tilburg', read: ['route' => '/over-ons', 'locale' => 'en', 'audience' => 'anonymous', 'defaultLocale' => 'nl']);

		$this->assertSame('Over ons', $nl['title']);
		$this->assertSame('nl', $nl['locale']);
		$this->assertSame('About us', $en['title']);
		$this->assertSame('en', $en['locale']);
	}//end testEachLocaleGetsItsOwnPageAtTheSameRoute()


	/**
	 * A locale with no page at the route is served the portal's default
	 * language, even when another translation is stored first.
	 *
	 * @return void
	 */
	public function testAnUntranslatedLocaleIsServedThePortalsDefault(): void {
		$this->withRows(
			[
				['title' => 'About us', 'route' => '/over-ons', 'locale' => 'en', 'body' => ['type' => 'markdown']],
				['title' => 'Over ons', 'route' => '/over-ons', 'locale' => 'nl', 'body' => ['type' => 'markdown']],
			]
		);

		$page = $this->reader->page(portal: 'open-tilburg', read: ['route' => '/over-ons', 'locale' => 'fr', 'audience' => 'anonymous', 'defaultLocale' => 'nl']);

		$this->assertSame('Over ons', $page['title']);
	}//end testAnUntranslatedLocaleIsServedThePortalsDefault()


	/**
	 * A page stored before the portal had a second language carries no
	 * locale; it keeps being served in every language, and a translation
	 * beside it wins for its own language only.
	 *
	 * @return void
	 */
	public function testAPageWithoutALocaleIsStillServed(): void {
		$this->withRows(
			[
				['title' => 'Contact', 'route' => '/contact', 'body' => ['type' => 'markdown']],
				['title' => 'Contact (EN)', 'route' => '/contact', 'locale' => 'en', 'body' => ['type' => 'markdown']],
			]
		);

		$nl = $this->reader->page(portal: 'open-tilburg', read: ['route' => '/contact', 'locale' => 'nl', 'audience' => 'anonymous', 'defaultLocale' => 'nl']);
		$en = $this->reader->page(portal: 'open-tilburg', read: ['route' => '/contact', 'locale' => 'en', 'audience' => 'anonymous', 'defaultLocale' => 'nl']);

		$this->assertSame('Contact', $nl['title']);
		$this->assertSame('Contact (EN)', $en['title']);
	}//end testAPageWithoutALocaleIsStillServed()


	/**
	 * A page that exists only in a language the portal does not default to is
	 * still served rather than answered as absent.
	 *
	 * @return void
	 */
	public function testAPageOnlyInAnotherLanguageIsNotHidden(): void {
		$this->withRows([['title' => 'About us', 'route' => '/over-ons', 'locale' => 'en', 'body' => ['type' => 'markdown']]]);

		$page = $this->reader->page(portal: 'open-tilburg', read: ['route' => '/over-ons', 'locale' => 'nl', 'audience' => 'anonymous', 'defaultLocale' => 'nl']);

		$this->assertSame('About us', $page['title']);
	}//end testAPageOnlyInAnotherLanguageIsNotHidden()


	/**
	 * The two languages of one route are cached apart: the cache key carries
	 * the requested locale, so the English page never lands in the Dutch slot.
	 *
	 * @return void
	 */
	public function testEachLocalesPageIsCachedUnderItsOwnKey(): void {
		$this->withRows($this->overOnsInTwoLanguages());
		$stored = [];
		$this->cache->method('set')->willReturnCallback(
			static function (string $key, mixed $value) use (&$stored): bool {
				$stored[$key] = json_decode((string)$value, true);
				return true;
			}
		);

		$this->reader->page(portal: 'open-tilburg', read: ['route' => '/over-ons', 'locale' => 'nl', 'audience' => 'anonymous', 'defaultLocale' => 'nl']);
		$this->reader->page(portal: 'open-tilburg', read: ['route' => '/over-ons', 'locale' => 'en', 'audience' => 'anonymous', 'defaultLocale' => 'nl']);

		$this->assertSame('Over ons', $stored['open-tilburg|page|/over-ons|nl|anonymous']['title']);
		$this->assertSame('About us', $stored['open-tilburg|page|/over-ons|en|anonymous']['title']);
	}//end testEachLocalesPageIsCachedUnderItsOwnKey()


	/**
	 * The page list names each route once, in the requested language.
	 *
	 * @return void
	 */
	public function testThePageListNamesEachRouteOnceInTheRequestedLanguage(): void {
		$this->withRows($this->overOnsInTwoLanguages());

		$pages = $this->reader->pages(portal: 'open-tilburg', locale: 'en', audience: 'anonymous', defaultLocale: 'nl');

		$this->assertSame(['About us'], array_column($pages, 'title'));
	}//end testThePageListNamesEachRouteOnceInTheRequestedLanguage()


	/**
	 * Menus are translated as a set; a menu without a locale is shown in
	 * every language, and a language with no menus of its own gets the
	 * default language's.
	 *
	 * @return void
	 */
	public function testMenusAreServedInTheRequestedLanguage(): void {
		$this->withRows(
			[
				['title' => 'Hoofdmenu', 'position' => 0, 'locale' => 'nl', 'items' => []],
				['title' => 'Main menu', 'position' => 0, 'locale' => 'en', 'items' => []],
				['title' => 'Footer', 'position' => 1, 'items' => []],
			]
		);

		$en = $this->reader->menus(portal: 'open-tilburg', locale: 'en', audience: 'anonymous', defaultLocale: 'nl');
		$nl = $this->reader->menus(portal: 'open-tilburg', locale: 'nl', audience: 'anonymous', defaultLocale: 'nl');
		$fr = $this->reader->menus(portal: 'open-tilburg', locale: 'fr', audience: 'anonymous', defaultLocale: 'nl');

		$this->assertSame(['Main menu', 'Footer'], array_column($en, 'title'));
		$this->assertSame(['Hoofdmenu', 'Footer'], array_column($nl, 'title'));
		$this->assertSame(['Hoofdmenu', 'Footer'], array_column($fr, 'title'));
	}//end testMenusAreServedInTheRequestedLanguage()


	/**
	 * Glossary terms are translated as a set, like menus.
	 *
	 * @return void
	 */
	public function testGlossaryTermsAreServedInTheRequestedLanguage(): void {
		$this->withRows(
			[
				['term' => 'Woo-verzoek', 'definition' => 'nl', 'locale' => 'nl'],
				['term' => 'FOI request', 'definition' => 'en', 'locale' => 'en'],
				['term' => 'DigiD', 'definition' => 'both'],
			]
		);

		$en = $this->reader->glossary(portal: 'open-tilburg', locale: 'en', audience: 'anonymous', defaultLocale: 'nl');
		$nl = $this->reader->glossary(portal: 'open-tilburg', locale: 'nl', audience: 'anonymous', defaultLocale: 'nl');

		$this->assertSame(['DigiD', 'FOI request'], array_column($en, 'term'));
		$this->assertSame(['DigiD', 'Woo-verzoek'], array_column($nl, 'term'));
	}//end testGlossaryTermsAreServedInTheRequestedLanguage()


	/**
	 * The same route stored in Dutch (first) and English.
	 *
	 * @return array The rows.
	 */
	private function overOnsInTwoLanguages(): array {
		return [
			['title' => 'Over ons', 'route' => '/over-ons', 'locale' => 'nl', 'body' => ['type' => 'markdown']],
			['title' => 'About us', 'route' => '/over-ons', 'locale' => 'en', 'body' => ['type' => 'markdown']],
		];
	}//end overOnsInTwoLanguages()


	/**
	 * A cached read does not query at all.
	 *
	 * @return void
	 */
	public function testACachedReadSkipsTheQuery(): void {
		$this->cache->method('get')->willReturn(json_encode([['title' => 'from cache', 'position' => 0, 'items' => []]]));
		$this->container->expects($this->never())->method('get');

		$menus = $this->reader->menus(portal: 'open-tilburg', locale: 'nl', audience: 'anonymous');

		$this->assertSame('from cache', $menus[0]['title']);
	}//end testACachedReadSkipsTheQuery()


	/**
	 * A page widget shaped like an integration leaf is not served to a visitor.
	 *
	 * THE ADR-046 BOUNDARY, PINNED WHERE IT IS ACTUALLY ENFORCED. Portaliq now
	 * consumes three integration leaves — forms, talk and calendar — on its
	 * internal staff pages. Those live in `src/manifest.json`, which the portal
	 * edge never reads, so the boundary holds structurally. This test covers
	 * the one path that could still cross it: a `portalPage` is authored data,
	 * an editor (or an import, or a future page designer) can put any key they
	 * like on a widget, and `shapePage()` is the whitelist that decides which
	 * of those keys a visitor sees.
	 *
	 * The fixture is deliberately hostile: the widget carries `type:
	 * integration`, an `integrationId`, and a Talk join URL and Forms share URL
	 * in the leaf-link positions a linked artifact would occupy. None of it is
	 * in the whitelist, so none of it may come out.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portaliq-leaf-integrations/spec.md#requirement-integration-leaves-render-on-the-internal-staff-side-only
	 */
	public function testALeafShapedWidgetIsStrippedFromAVisitorResponse(): void {
		$this->withRows(
			[
				[
					'title' => 'Home',
					'route' => '/',
					'body' => [
						'type' => 'grid',
						'widgets' => [
							[
								'id' => 'smuggled',
								'widgetKey' => 'markdown',
								'type' => 'integration',
								'integrationId' => 'talk',
								'joinUrl' => 'https://cloud.example.org/call/abc123',
								'shareUrl' => 'https://cloud.example.org/apps/forms/s/xyz789',
								'gridX' => 0,
								'gridY' => 0,
								'gridWidth' => 12,
								'gridHeight' => 2,
							],
						],
					],
				],
			]
		);

		$page = $this->reader->page(portal: 'open-tilburg', read: ['route' => '/', 'locale' => 'nl', 'audience' => 'anonymous']);

		$widget = $page['body']['widgets'][0];

		$this->assertArrayNotHasKey(
			'integrationId',
			$widget,
			'A portal-edge payload MUST NOT carry an integrationId. An integration '
			. 'leaf is a Nextcloud component rendered for a Nextcloud user; a portal '
			. 'visitor holds a portal bearer session and is not one (ADR-046).'
		);
		$this->assertArrayNotHasKey(
			'type',
			$widget,
			'A widget `type` of "integration" MUST NOT survive into an edge payload.'
		);

		// JSON_UNESCAPED_SLASHES is load-bearing, not tidiness. The default
		// encoder writes `https:\/\/host\/call\/abc123`, so a needle spelled
		// with plain slashes never matches and both assertions below pass on a
		// payload that is leaking the URL. Found by mutation: copying `joinUrl`
		// into the projection left this test green.
		$serialised = json_encode($page, JSON_UNESCAPED_SLASHES);
		$this->assertStringNotContainsString(
			'/call/abc123',
			$serialised,
			'A Talk join URL reached a portal visitor. That is an invitation into '
			. 'the Nextcloud shell, handed to somebody who has no account there.'
		);
		$this->assertStringNotContainsString(
			'/apps/forms/s/xyz789',
			$serialised,
			'A Forms share URL reached a portal visitor. The visitor form flow is '
			. 'the portal edge\'s own, never the Nextcloud Forms app.'
		);
	}//end testALeafShapedWidgetIsStrippedFromAVisitorResponse()


	/**
	 * The control for the test above.
	 *
	 * A whitelist that dropped EVERYTHING would pass the assertions above
	 * while serving an empty page, and the two failures look identical from
	 * the assertion's side. This proves the projection is still doing its job:
	 * the same hostile fixture keeps the keys it is supposed to keep.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portaliq-leaf-integrations/spec.md#requirement-integration-leaves-render-on-the-internal-staff-side-only
	 */
	public function testTheProjectionStillServesTheWidgetItStripped(): void {
		$this->withRows(
			[
				[
					'title' => 'Home',
					'route' => '/',
					'body' => [
						'type' => 'grid',
						'widgets' => [
							[
								'id' => 'smuggled',
								'widgetKey' => 'markdown',
								'type' => 'integration',
								'integrationId' => 'talk',
								'gridX' => 0,
								'gridY' => 3,
								'gridWidth' => 12,
								'gridHeight' => 2,
							],
						],
					],
				],
			]
		);

		$widget = $this->reader->page(portal: 'open-tilburg', read: ['route' => '/', 'locale' => 'nl', 'audience' => 'anonymous'])['body']['widgets'][0];

		$this->assertSame('smuggled', $widget['id']);
		$this->assertSame('markdown', $widget['widgetKey']);
		$this->assertSame(3, $widget['gridY']);
	}//end testTheProjectionStillServesTheWidgetItStripped()

	/**
	 * The whole API shape of a grid page and a markdown page, key order
	 * included, as recorded before the shapers were split.
	 *
	 * @return void
	 */
	public function testThePageShapesAreServedAsRecorded(): void {
		$this->withRows(
			rows: [
				[
					'title' => 'Home',
					'route' => '/',
					'summary' => 'Start',
					'locale' => 'nl',
					'seoTitle' => 'Home | Tilburg',
					'body' => [
						'type' => 'grid',
						'clearedRegions' => ['hero'],
						'aside' => ['width' => 300],
						'widgets' => [
							['id' => 'b', 'widgetKey' => 'markdown', 'slot' => 'body', 'gridY' => 1, 'gridX' => 2],
							['id' => 'a', 'widgetKey' => 'markdown', 'slot' => 'body', 'gridY' => 1, 'gridX' => 0],
							['id' => 'h', 'widgetKey' => 'hero', 'slot' => 'hero', 'gridY' => 0, 'gridX' => 0],
						],
					],
				],
				['title' => 'Tekst', 'route' => '/tekst', 'body' => ['markdown' => '# Kop', 'aside' => ['width' => 300]]],
			]
		);

		$grid     = $this->reader->page(portal: 'open-tilburg', read: ['route' => '/', 'locale' => 'nl', 'audience' => 'anonymous']);
		$markdown = $this->reader->page(portal: 'open-tilburg', read: ['route' => '/tekst', 'locale' => 'nl', 'audience' => 'anonymous']);

		$this->assertSame(self::GRID_PAGE, json_encode($grid));
		$this->assertSame(self::MARKDOWN_PAGE, json_encode($markdown));
	}//end testThePageShapesAreServedAsRecorded()

	/**
	 * The whole API shape of a menu, key order included: junk dropped, the
	 * children of a child dropped, both levels ordered.
	 *
	 * @return void
	 */
	public function testTheMenuShapeIsServedAsRecorded(): void {
		$this->withRows(
			rows: [
				[
					'title' => 'Hoofd',
					'position' => '2',
					'items' => [
						'junk',
						['order' => 2, 'name' => 'B', 'link' => '/b', 'description' => 'Bee', 'icon' => 'bee'],
						['order' => 1, 'name' => 'A', 'items' => ['junk', ['order' => 3, 'name' => 'A3', 'icon' => 'x', 'description' => 'dropped'], ['name' => 'A0']]],
					],
				],
			]
		);

		$this->assertSame(self::MENU, json_encode($this->reader->menus(portal: 'open-tilburg', locale: 'nl', audience: 'anonymous')));
	}//end testTheMenuShapeIsServedAsRecorded()
	/**
	 * Cached page summaries, glossary terms and FAQ entries are served without a query,
	 * and an unreadable cache entry reads as nothing.
	 *
	 * @return void
	 */
	public function testCachedPagesAndGlossaryAreServedFromTheCache(): void {
		$hits = [
			'open-tilburg|pages||nl|anonymous'    => json_encode([['title' => 'cached page']]),
			'open-tilburg|glossary||nl|anonymous' => json_encode([['term' => 'cached term']]),
			'broken|pages||nl|anonymous'          => '{not json',
			'open-tilburg|faq||nl|anonymous'      => json_encode([['question' => 'Q1', 'answer' => 'A', 'topic' => 'afval', 'pages' => ['/afval']], ['question' => 'Q2', 'answer' => 'B', 'topic' => 'parkeren', 'pages' => []]]),
		];
		$this->cache->method('get')->willReturnCallback(static fn (string $key): mixed => ($hits[$key] ?? null));
		$this->container->expects($this->never())->method('get');

		$this->assertSame([['title' => 'cached page']], $this->reader->pages(portal: 'open-tilburg', locale: 'nl', audience: 'anonymous'));
		$this->assertSame([['term' => 'cached term']], $this->reader->glossary(portal: 'open-tilburg', locale: 'nl', audience: 'anonymous'));
		$this->assertSame([], $this->reader->pages(portal: 'broken', locale: 'nl', audience: 'anonymous'));
		$this->assertSame(['Q1'], array_column($this->reader->faq(portal: 'open-tilburg', locale: 'nl', audience: 'anonymous', page: '/afval'), 'question'));
		$this->assertSame(['Q2'], array_column($this->reader->faq(portal: 'open-tilburg', locale: 'nl', audience: 'anonymous', topic: 'parkeren'), 'question'));
	}//end testCachedPagesAndGlossaryAreServedFromTheCache()

	/**
	 * The publish check reads only page, menu and glossary rows.
	 *
	 * @return void
	 */
	public function testRowsForCheckReadsOnlyTheEditableSchemas(): void {
		$this->container->expects($this->never())->method('get');

		$this->assertSame([], $this->reader->rowsForCheck(portal: 'open-tilburg', schema: 'portal'));
	}//end testRowsForCheckReadsOnlyTheEditableSchemas()

	/**
	 * A known schema returns its rows, drafts included.
	 *
	 * @return void
	 */
	public function testRowsForCheckReturnsTheSchemasRows(): void {
		$this->withRows(rows: [['title' => 'Draft', 'published' => false]]);

		$this->assertSame([['title' => 'Draft', 'published' => false]], $this->reader->rowsForCheck(portal: 'open-tilburg', schema: 'menu'));
	}//end testRowsForCheckReturnsTheSchemasRows()

	/**
	 * The shell is the portal shell's projection of the portal.
	 *
	 * @return void
	 */
	public function testShellIsThePortalShellsProjection(): void {
		$portal = ['inboxTabs' => true, 'accountLabel' => 'Mijn zaken'];

		$this->assertEquals((new \OCA\Portaliq\Service\Cms\PortalShell())->project(portal: $portal), $this->reader->shell(portal: $portal));
		$this->assertTrue($this->reader->shell(portal: $portal)['inboxTabs']);
	}//end testShellIsThePortalShellsProjection()
}//end class
