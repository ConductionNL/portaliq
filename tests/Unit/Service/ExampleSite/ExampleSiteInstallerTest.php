<?php

/**
 * Unit tests for ExampleSiteInstaller, ExampleSiteRemover and ExampleSiteCatalogue.
 *
 * SPDX-License-Identifier: EUPL-1.2
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 *
 * @category  Test
 * @package   OCA\Portaliq
 * @author    Conduction <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 * @link      https://portaliq.conduction.nl
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\ExampleSite;

use OCA\Portaliq\Service\ExampleSite\ExampleSiteCatalogue;
use OCA\Portaliq\Service\ExampleSite\ExampleSiteInstaller;
use OCA\Portaliq\Service\ExampleSite\ExampleSiteMedia;
use OCA\Portaliq\Service\ExampleSite\ExampleSitePortalBinding;
use OCA\Portaliq\Service\ExampleSite\ExampleSiteProof;
use OCA\Portaliq\Service\ExampleSite\ExampleSiteRecord;
use OCA\Portaliq\Service\ExampleSite\ExampleSiteReloadMode;
use OCA\Portaliq\Service\ExampleSite\ExampleSiteRemover;
use OCA\Portaliq\Service\ExampleSite\ExampleSiteRows;
use OCA\Portaliq\Service\ExampleSite\ExampleSiteStore;
use OCA\Portaliq\Service\FileAttachment;
use OCA\Portaliq\Service\PortalFileWriter;
use OCA\Portaliq\Service\PortalNameSetting;
use OCA\Portaliq\Service\PortalThemeResolver;
use OCP\IAppConfig;
use PHPUnit\Framework\TestCase;

/**
 * The installer runs here against the SHIPPED Zuiddrecht declaration and a
 * store that behaves like OpenRegister where it matters: a write is answered
 * with an id whatever happens to the row, a key the schema does not know is
 * not kept, and a read filters on a property.
 */
class ExampleSiteInstallerTest extends TestCase {
	/**
	 * The rows the fake store holds, per schema, by id.
	 *
	 * @var array<string, array<string, array<string, mixed>>>
	 */
	private array $rows = [];

	/**
	 * Top-level keys the fake store does not keep, per schema.
	 *
	 * @var array<string, array<int, string>>
	 */
	private array $unknownKeys = [];

	/**
	 * Page routes the fake store refuses to write.
	 *
	 * @var array<int, string>
	 */
	private array $refusedRoutes = [];

	/**
	 * Ids the fake store refuses to delete, per schema.
	 *
	 * @var array<string, array<int, string>>
	 */
	private array $refusedDeletes = [];

	/**
	 * Whether the fake store hands over every row, whatever the filter.
	 *
	 * @var bool
	 */
	private bool $ignoreFilters = false;

	/**
	 * The remover over the same fake store and record as the last installer.
	 *
	 * @var ExampleSiteRemover
	 */
	private ExampleSiteRemover $remover;

	/**
	 * The rows the fake store saved again, as `schema:id`.
	 *
	 * @var array<int, string>
	 */
	private array $updates = [];

	/**
	 * The fake app config.
	 *
	 * @var array<string, string>
	 */
	private array $config = [];

	/**
	 * Start every test on an empty instance.
	 *
	 * @return void
	 */
	protected function setUp(): void {
		$this->rows = ['portal' => [], 'form' => [], 'sharedBlock' => [], 'menu' => [], 'page' => [], 'media' => [], 'newsItem' => [], 'glossaryTerm' => []];
		$this->unknownKeys = [];
		$this->refusedRoutes = [];
		$this->refusedDeletes = [];
		$this->ignoreFilters = false;
		$this->config = [];
		$this->updates = [];
	}//end setUp()

	/**
	 * Every shipped site installs whole on a fresh instance: each object is
	 * created and found afterwards, and nothing is refused. Guards the demo
	 * image, which installs mijn-conduction and mijn-commonground on a fresh
	 * register (site-schema-valid.spec.mjs proves the objects against the
	 * register's schemas).
	 *
	 * @return void
	 */
	public function testEveryShippedSiteInstallsWholeOnAFreshInstance(): void {
		$catalogue = new ExampleSiteCatalogue();
		$this->assertNotSame([], $catalogue->ids());
		foreach ($catalogue->ids() as $id) {
			$this->setUp();
			$site = $catalogue->byId(id: $id);
			$this->assertNotNull($site, $id);

			$report = $this->installer()->install(site: $site);

			$this->assertTrue($report['ok'], $id . ': ' . implode("\n", array_merge($report['missing'], $report['lost'])));
			$this->assertSame('', $report['refusal'], $id);
			foreach ($report['types'] as $schema => $counts) {
				$this->assertSame($counts['declared'], $counts['created'], $id . ' ' . $schema . ' created');
				$this->assertSame($counts['declared'], $counts['arrived'], $id . ' ' . $schema . ' arrived');
			}
		}
	}//end testEveryShippedSiteInstallsWholeOnAFreshInstance()

	/**
	 * A fresh instance gets everything the declaration holds, and the
	 * counts are the declaration's own.
	 *
	 * @return void
	 */
	public function testAFreshInstanceGetsTheWholeSite(): void {
		$site = $this->zuiddrecht();
		$report = $this->installer()->install(site: $site);

		$this->assertTrue($report['ok'], implode("\n", array_merge($report['missing'], $report['lost'])));
		$this->assertSame(['declared' => 1, 'created' => 1, 'kept' => 0, 'arrived' => 1], $report['types']['portal']);
		$this->assertSame(['declared' => 3, 'created' => 3, 'kept' => 0, 'arrived' => 3], $report['types']['menu']);
		$this->assertSame(['declared' => 55, 'created' => 55, 'kept' => 0, 'arrived' => 55], $report['types']['page']);
		$this->assertSame(['declared' => 4, 'created' => 4, 'kept' => 0, 'arrived' => 4], $report['types']['newsItem']);
		$this->assertSame(['declared' => 6, 'created' => 6, 'kept' => 0, 'arrived' => 6], $report['types']['glossaryTerm']);

		// Every row belongs to the portal by its SLUG, which is what the
		// content reader filters on.
		foreach (['menu', 'page', 'newsItem', 'glossaryTerm'] as $schema) {
			foreach ($this->rows[$schema] as $row) {
				$this->assertSame('zuiddrecht', $row['portal']);
			}
		}

		$record = json_decode($this->config['example_site_zuiddrecht'], true);
		$this->assertCount(55, $record['page']);
		$this->assertCount(6, $record['glossaryTerm']);
		$this->assertCount(3, $record['menu']);
		$this->assertCount(4, $record['newsItem']);
		$this->assertNotSame('', $record['portal']);
	}//end testAFreshInstanceGetsTheWholeSite()

	/**
	 * The install creates a media item per shipped photo, attaches its file,
	 * and each news item names its photo as `media:<id>` of an item of the portal.
	 *
	 * @spec openspec/changes/example-site-media/specs/example-site/spec.md#requirement-the-example-site-shows-a-rights-free-photo-with-each-news-item
	 *
	 * @return void
	 */
	public function testEveryNewsItemGetsAPhotoFromTheSitesMediaLibrary(): void {
		$attached = [];
		$writer   = $this->createMock(PortalFileWriter::class);
		$writer->method('attachFile')->willReturnCallback(
			function (FileAttachment $attachment) use (&$attached): array {
				[$register, $schema, $id, $fileName, $content] = [$attachment->register, $attachment->schema, $attachment->id, $attachment->fileName, $attachment->content];
				$attached[$id] = [$schema, $fileName, strlen($content)];

				return ['id' => 1];
			}
		);

		$report = $this->installer(media: new ExampleSiteMedia($writer))->install(site: $this->zuiddrecht());

		$this->assertTrue($report['ok'], implode("\n", array_merge($report['missing'], $report['lost'])));
		$this->assertSame(['declared' => 4, 'created' => 4, 'kept' => 0, 'arrived' => 4], $report['types']['media']);
		$this->assertCount(4, $attached);
		foreach ($attached as [$schema, $fileName, $size]) {
			$this->assertSame('media', $schema);
			$this->assertGreaterThan(10000, $size, $fileName . ' is a real picture');
		}

		$this->assertCount(4, $this->rows['newsItem']);
		foreach ($this->rows['newsItem'] as $item) {
			$this->assertCount(1, $item['photoRefs'], $item['title']);
			$this->assertMatchesRegularExpression('/^media:media-/', $item['photoRefs'][0]);
			$this->assertArrayHasKey(substr($item['photoRefs'][0], 6), $this->rows['media']);
		}

		foreach ($this->rows['media'] as $media) {
			$this->assertSame('image', $media['kind']);
			$this->assertNotSame('', $media['alt']);
			$this->assertStringContainsString('CC0', $media['description']);
			$this->assertStringContainsString('commons.wikimedia.org', $media['description']);
			$this->assertArrayNotHasKey('file', $media);
		}
	}//end testEveryNewsItemGetsAPhotoFromTheSitesMediaLibrary()

	/**
	 * Installing mijnoverheid-voorbeeld creates its portal, its start page and
	 * its linked pages, and the catalogue names it as installable.
	 *
	 * @spec openspec/specs/example-site/spec.md#requirement-portaliq-ships-a-citizen-portal-example-site-for-the-ministry-example-req-exs-mo-001
	 *
	 * @return void
	 */
	public function testInstallingMijnoverheidVoorbeeldCreatesItsPortalStartPageAndLinkedPages(): void {
		$catalogue = new ExampleSiteCatalogue();
		$this->assertContains('mijnoverheid-voorbeeld', $catalogue->ids());
		$site = $catalogue->byId(id: 'mijnoverheid-voorbeeld');
		$this->assertNotNull($site);

		$report = $this->installer()->install(site: $site);

		$this->assertTrue($report['ok'], implode("\n", array_merge($report['missing'], $report['lost'])));
		$this->assertSame(1, $report['types']['portal']['created']);
		$this->assertGreaterThanOrEqual(7, $report['types']['page']['created']);
		$this->assertSame($report['types']['page']['declared'], $report['types']['page']['arrived']);

		$routes = array_column($this->rows['page'], 'route');
		$this->assertContains('/', $routes);
		foreach (['/aangesloten-organisaties', '/contact', '/veelgestelde-vragen', '/over-deze-site', '/privacyverklaring', '/toegankelijkheid'] as $linked) {
			$this->assertContains($linked, $routes);
		}

		foreach ($this->rows['page'] as $row) {
			$this->assertSame('mijnoverheid-voorbeeld', $row['portal']);
		}
	}//end testInstallingMijnoverheidVoorbeeldCreatesItsPortalStartPageAndLinkedPages()

	/**
	 * The portal the instance binding returns (its organisation and logo)
	 * is the one written.
	 *
	 * @return void
	 */
	public function testTheBoundPortalIsTheOneWritten(): void {
		$site    = $this->zuiddrecht();
		$binding = $this->createMock(ExampleSitePortalBinding::class);
		$binding->expects($this->once())->method('bound')->with($site)->willReturnCallback(
			static function (array $site): array {
				$site['portal']['organisation'] = 'gemeente-zuiddrecht';
				return $site;
			}
		);

		$report = $this->installer(binding: $binding)->install(site: $site);

		$this->assertTrue($report['ok']);
		$this->assertSame(['gemeente-zuiddrecht'], array_values(array_column($this->rows['portal'], 'organisation')));
	}//end testTheBoundPortalIsTheOneWritten()

	/**
	 * The install names the resident portal for the other apps after the
	 * site's own area ("Mijn Zuiddrecht"), and leaves a name an
	 * administrator set alone.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-name/spec.md#requirement-an-installed-site-names-the-portal-when-none-is-set
	 */
	public function testTheInstallNamesThePortalOnlyWhenNoneIsSet(): void {
		$this->installer()->install(site: $this->zuiddrecht());
		$this->assertSame(expected: 'Mijn Zuiddrecht', actual: $this->config['portalName']);

		$this->setUp();
		$this->config['portalName'] = 'Loket Zuiddrecht';
		$this->installer()->install(site: $this->zuiddrecht());
		$this->assertSame(expected: 'Loket Zuiddrecht', actual: $this->config['portalName']);
	}//end testTheInstallNamesThePortalOnlyWhenNoneIsSet()

	/**
	 * A site's form is installed before its pages, and the page's form block
	 * carries the installed form's id instead of its key.
	 *
	 * @return void
	 */
	public function testAFormArrivesBeforeThePageThatShowsIt(): void {
		$site = $this->zuiddrecht();
		$site['forms'] = [[
			'externalReference' => 'organisation-registration',
			'sourceApp' => 'stackiq',
			'fields' => [['id' => 'name', 'label' => 'Naam', 'type' => 'text']],
			'submitLabel' => 'Versturen',
			'status' => 'active',
			'destination' => ['register' => 'stackiq', 'schema' => 'organization', 'fixed' => ['registrationStatus' => 'pending']],
		]];
		$site['pages'][] = [
			'route' => '/aanmelden',
			'title' => 'Aanmelden',
			'status' => 'published',
			'body' => ['type' => 'grid', 'widgets' => [['id' => 'f', 'widgetKey' => 'form', 'props' => ['formKey' => 'organisation-registration', 'submitLabel' => 'Versturen']]]],
		];

		$report = $this->installer()->install(site: $site);

		$this->assertTrue($report['ok'], implode("\n", array_merge($report['missing'], $report['lost'])));
		$formId = array_key_first($this->rows['form']);
		$this->assertSame('zuiddrecht', $this->rows['form'][$formId]['portal']);
		$this->assertSame(['registrationStatus' => 'pending'], $this->rows['form'][$formId]['destination']['fixed']);
		$props = $this->rows['page'][$this->idOfPage(route: '/aanmelden')]['body']['widgets'][0]['props'];
		$this->assertSame($formId, $props['formId']);
		$this->assertArrayNotHasKey('formKey', $props);

		$again = $this->installer()->install(site: $site);
		$this->assertSame(['declared' => 1, 'created' => 0, 'kept' => 1, 'arrived' => 1], $again['types']['form']);
	}//end testAFormArrivesBeforeThePageThatShowsIt()

	/**
	 * The glossary terms arrive with the portal's slug, keyed by their term,
	 * and the site places the glossary on a page the footer links to.
	 *
	 * @return void
	 */
	public function testTheGlossaryArrivesWithAPageThatShowsIt(): void {
		$this->installer()->install(site: $this->zuiddrecht());

		$terms = array_column($this->rows['glossaryTerm'], 'term');
		sort($terms);
		$this->assertSame(['Bestemmingsplan', 'Machtiging', 'Omgevingsvergunning', 'Publicatie', 'Woo-verzoek', 'Zaaknummer'], $terms);

		$page = $this->rows['page'][$this->idOfPage(route: '/begrippen')];
		$this->assertSame('glossary', $page['body']['widgets'][0]['widgetKey']);

		$links = [];
		foreach ($this->rows['menu'] as $menu) {
			$links = array_merge($links, array_column($menu['items'], 'link'));
		}

		$this->assertContains('/begrippen', $links);
	}//end testTheGlossaryArrivesWithAPageThatShowsIt()

	/**
	 * A site's shared block arrives before the page that places it: owned by
	 * the portal's organisation, published, and the Home placement carries
	 * the installed block's id instead of its title. Removing the site
	 * deletes the block again.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portaliq-cms/spec.md#requirement-an-example-site-may-ship-a-shared-block-and-place-it-by-its-title
	 */
	public function testASharedBlockArrivesBeforeThePageThatPlacesIt(): void {
		$report = $this->installer()->install(site: $this->zuiddrecht());

		$this->assertTrue($report['ok'], implode("\n", array_merge($report['missing'], $report['lost'])));
		$this->assertSame(['declared' => 1, 'created' => 1, 'kept' => 0, 'arrived' => 1], $report['types']['sharedBlock']);
		$this->assertCount(1, $this->rows['sharedBlock']);
		$blockId = array_key_first($this->rows['sharedBlock']);
		$block   = $this->rows['sharedBlock'][$blockId];
		$this->assertSame('Contact en openingstijden', $block['title']);
		$this->assertSame('zuiddrecht', $block['organisation']);
		$this->assertSame('published', $block['status']);
		$this->assertArrayNotHasKey('portal', $block, 'a block belongs to no portal');

		$home      = $this->rows['page'][$this->idOfPage(route: '/')];
		$placement = array_values(array_filter($home['body']['widgets'], static fn (array $w): bool => $w['widgetKey'] === 'sharedBlock'));
		$this->assertCount(1, $placement);
		$this->assertSame(['block' => $blockId], $placement[0]['props']);

		$second = $this->installer()->install(site: $this->zuiddrecht());
		$this->assertSame(1, $second['types']['sharedBlock']['kept']);
		$this->assertCount(1, $this->rows['sharedBlock']);

		$removed = $this->remover->remove(site: 'zuiddrecht', slug: 'zuiddrecht');
		$this->assertSame(1, $removed['deleted']['sharedBlock']);
		$this->assertSame([], $this->rows['sharedBlock']);
	}//end testASharedBlockArrivesBeforeThePageThatPlacesIt()

	/**
	 * A second run writes nothing, and what an editor changed stays.
	 *
	 * @return void
	 */
	public function testASecondRunChangesNothing(): void {
		$site = $this->zuiddrecht();
		$installer = $this->installer();
		$installer->install(site: $site);

		$homeId = $this->idOfPage(route: '/');
		$this->rows['page'][$homeId]['title'] = 'Welkom in Zuiddrecht';
		$before = $this->rows;

		$report = $installer->install(site: $site);

		$this->assertSame($before, $this->rows);
		$this->assertSame(0, $report['types']['page']['created']);
		$this->assertSame(55, $report['types']['page']['kept']);
		$this->assertSame(1, $report['types']['portal']['kept']);
		// The edited page is kept and not held against the declaration.
		$this->assertTrue($report['ok']);
	}//end testASecondRunChangesNothing()

	/**
	 * A reinstall brings a declared portal key the installed portal lacks,
	 * such as a logo added to the declaration later, and keeps what an
	 * administrator changed.
	 *
	 * @return void
	 */
	public function testAReinstallAddsAPortalKeyTheInstalledPortalLacks(): void {
		$site = $this->zuiddrecht();
		$installer = $this->installer();
		$installer->install(site: $site);

		$id = (string) array_key_first($this->rows['portal']);
		$this->rows['portal'][$id]['title'] = 'Onze gemeente';
		unset($this->rows['portal'][$id]['theme']);
		$this->assertArrayHasKey('theme', $site['portal']);

		$site['portal']['logo'] = '/custom_apps/portaliq/img/example-sites/logo.svg';
		$report = $installer->install(site: $site);

		$this->assertSame(['portal:' . $id], $this->updates);
		$this->assertSame('/custom_apps/portaliq/img/example-sites/logo.svg', $this->rows['portal'][$id]['logo']);
		$this->assertSame($site['portal']['theme'], $this->rows['portal'][$id]['theme']);
		$this->assertSame('Onze gemeente', $this->rows['portal'][$id]['title']);
		$this->assertSame(['declared' => 1, 'created' => 0, 'kept' => 1, 'arrived' => 1], $report['types']['portal']);
	}//end testAReinstallAddsAPortalKeyTheInstalledPortalLacks()

	/**
	 * A portal that was there before the install gets no declared key,
	 * even one it lacks.
	 *
	 * @return void
	 */
	public function testAPortalThatWasThereBeforeGetsNoDeclaredKey(): void {
		$mine = ['id' => 'mine', 'slug' => 'zuiddrecht', 'title' => 'Onze gemeente', 'status' => 'published'];
		$this->rows['portal']['mine'] = $mine;

		$this->installer()->install(site: $this->zuiddrecht());

		$this->assertSame([], $this->updates);
		$this->assertSame($mine, $this->rows['portal']['mine']);
	}//end testAPortalThatWasThereBeforeGetsNoDeclaredKey()

	/**
	 * A register that does not know a portal key: the write is answered, the
	 * key is not kept, and the report names it.
	 *
	 * @return void
	 */
	public function testAKeyTheRegisterDropsIsNamed(): void {
		$this->unknownKeys = ['portal' => ['headerSearch', 'accountLabel']];

		$report = $this->installer()->install(site: $this->zuiddrecht());

		$this->assertFalse($report['ok']);
		$this->assertSame(1, $report['types']['portal']['arrived']);
		$this->assertContains('portal zuiddrecht: headerSearch', $report['lost']);
		$this->assertContains('portal zuiddrecht: accountLabel', $report['lost']);
		$this->assertSame([], $report['missing']);
	}//end testAKeyTheRegisterDropsIsNamed()

	/**
	 * A page that does not arrive is counted and named.
	 *
	 * @return void
	 */
	public function testAPageThatDoesNotArriveIsNamed(): void {
		$this->refusedRoutes = ['/afval'];

		$report = $this->installer()->install(site: $this->zuiddrecht());

		$this->assertFalse($report['ok']);
		$this->assertSame(55, $report['types']['page']['declared']);
		$this->assertSame(54, $report['types']['page']['created']);
		$this->assertSame(54, $report['types']['page']['arrived']);
		$this->assertSame(['page /afval'], $report['missing']);
	}//end testAPageThatDoesNotArriveIsNamed()

	/**
	 * A key lost on a page or a news item is named with the object it was
	 * lost on.
	 *
	 * @return void
	 */
	public function testAKeyLostOnAPageIsNamed(): void {
		$this->unknownKeys = ['page' => ['summary'], 'newsItem' => ['public']];

		$report = $this->installer()->install(site: $this->zuiddrecht());

		$this->assertFalse($report['ok']);
		$this->assertContains('page /afval: summary', $report['lost']);
		$this->assertContains('newsItem Nieuwe afvalkalender voor 2027: public', $report['lost']);
		$this->assertCount(59, $report['lost']);
	}//end testAKeyLostOnAPageIsNamed()

	/**
	 * A store that ignores the portal filter must not make another portal's
	 * page count as this site's.
	 *
	 * @return void
	 */
	public function testAnotherPortalsPageIsNotThisSites(): void {
		$this->ignoreFilters = true;
		$this->rows['page']['other'] = ['id' => 'other', 'portal' => 'open-tilburg', 'route' => '/afval', 'title' => 'Afval'];

		$report = $this->installer()->install(site: $this->zuiddrecht());

		$this->assertSame(55, $report['types']['page']['created']);
		$this->assertTrue($report['ok']);
	}//end testAnotherPortalsPageIsNotThisSites()

	/**
	 * Without OpenRegister nothing is written and nothing is recorded.
	 *
	 * @return void
	 */
	public function testWithoutOpenRegisterNothingHappens(): void {
		$report = $this->installer(available: false)->install(site: $this->zuiddrecht());

		$this->assertFalse($report['available']);
		$this->assertFalse($report['ok']);
		$this->assertSame([], $this->config);
	}//end testWithoutOpenRegisterNothingHappens()

	/**
	 * Remove after install leaves the instance as it was.
	 *
	 * @return void
	 */
	public function testRemoveDeletesWhatTheInstallCreated(): void {
		$installer = $this->installer();
		$installer->install(site: $this->zuiddrecht());

		$report = $this->remover->remove(site: 'zuiddrecht', slug: 'zuiddrecht');

		$this->assertTrue($report['recorded']);
		$this->assertSame(['menu' => 3, 'page' => 55, 'media' => 4, 'newsItem' => 4, 'glossaryTerm' => 6, 'form' => 1, 'sharedBlock' => 1], $report['deleted']);
		$this->assertSame('deleted', $report['portal']);
		$this->assertSame([], $report['failed']);
		$this->assertSame(['portal' => [], 'form' => [], 'sharedBlock' => [], 'menu' => [], 'page' => [], 'media' => [], 'newsItem' => [], 'glossaryTerm' => []], $this->rows);
		$this->assertArrayNotHasKey('example_site_zuiddrecht', $this->config);
	}//end testRemoveDeletesWhatTheInstallCreated()

	/**
	 * A page the organisation added stays, and so does the portal around it.
	 *
	 * @return void
	 */
	public function testRemoveKeepsContentThatIsNotFromTheSite(): void {
		$installer = $this->installer();
		$installer->install(site: $this->zuiddrecht());
		$this->rows['page']['own-page'] = ['id' => 'own-page', 'portal' => 'zuiddrecht', 'route' => '/eigen', 'title' => 'Eigen pagina'];
		// Another portal's page must never be touched or counted.
		$this->rows['page']['other'] = ['id' => 'other', 'portal' => 'open-tilburg', 'route' => '/afval', 'title' => 'Afval'];

		$report = $this->remover->remove(site: 'zuiddrecht', slug: 'zuiddrecht');

		$this->assertSame(55, $report['deleted']['page']);
		$this->assertSame('kept-content', $report['portal']);
		$this->assertSame(['own-page', 'other'], array_keys($this->rows['page']));
		$this->assertCount(1, $this->rows['portal']);

		// The record still names the portal, so a later run can finish.
		unset($this->rows['page']['own-page']);
		$again = $this->remover->remove(site: 'zuiddrecht', slug: 'zuiddrecht');
		$this->assertSame('deleted', $again['portal']);
		$this->assertSame(['other'], array_keys($this->rows['page']));
		$this->assertArrayNotHasKey('example_site_zuiddrecht', $this->config);
	}//end testRemoveKeepsContentThatIsNotFromTheSite()

	/**
	 * A portal that was there before the install is never deleted, and its
	 * own pages are kept as they were.
	 *
	 * @return void
	 */
	public function testAPortalThatWasThereBeforeIsKept(): void {
		$this->rows['portal']['mine'] = ['id' => 'mine', 'slug' => 'zuiddrecht', 'title' => 'Onze gemeente', 'status' => 'published'];
		$this->rows['page']['mine-home'] = ['id' => 'mine-home', 'portal' => 'zuiddrecht', 'route' => '/', 'title' => 'Onze home'];
		$installer = $this->installer();

		$report = $installer->install(site: $this->zuiddrecht());
		$this->assertSame(['declared' => 1, 'created' => 0, 'kept' => 1, 'arrived' => 1], $report['types']['portal']);
		$this->assertSame(54, $report['types']['page']['created']);
		$this->assertSame('Onze home', $this->rows['page']['mine-home']['title']);
		$this->assertSame(['id' => 'mine', 'slug' => 'zuiddrecht', 'title' => 'Onze gemeente', 'status' => 'published'], $this->rows['portal']['mine']);

		$removed = $this->remover->remove(site: 'zuiddrecht', slug: 'zuiddrecht');
		$this->assertSame('kept-not-ours', $removed['portal']);
		$this->assertSame(['mine'], array_keys($this->rows['portal']));
		$this->assertSame(['mine-home'], array_keys($this->rows['page']));
	}//end testAPortalThatWasThereBeforeIsKept()

	/**
	 * A recorded object somebody already deleted is counted as gone, and no
	 * delete is tried for it.
	 *
	 * @return void
	 */
	public function testAnObjectThatIsAlreadyGoneIsCounted(): void {
		$installer = $this->installer();
		$installer->install(site: $this->zuiddrecht());
		unset($this->rows['page'][$this->idOfPage(route: '/afval')]);

		$report = $this->remover->remove(site: 'zuiddrecht', slug: 'zuiddrecht');

		$this->assertSame(54, $report['deleted']['page']);
		$this->assertSame(1, $report['gone']['page']);
		$this->assertSame([], $report['failed']);
		$this->assertSame('deleted', $report['portal']);
	}//end testAnObjectThatIsAlreadyGoneIsCounted()

	/**
	 * A portal that took the slug after the installed one was deleted is not
	 * the install's, and stays.
	 *
	 * @return void
	 */
	public function testAnotherPortalUnderTheSameSlugIsKept(): void {
		$installer = $this->installer();
		$installer->install(site: $this->zuiddrecht());
		$this->rows['portal'] = ['new' => ['id' => 'new', 'slug' => 'zuiddrecht', 'title' => 'Een nieuw portaal', 'status' => 'published']];

		$report = $this->remover->remove(site: 'zuiddrecht', slug: 'zuiddrecht');

		$this->assertSame('kept-not-ours', $report['portal']);
		$this->assertSame(['new'], array_keys($this->rows['portal']));
		$this->assertArrayNotHasKey('example_site_zuiddrecht', $this->config);
	}//end testAnotherPortalUnderTheSameSlugIsKept()

	/**
	 * A page the store refuses to delete is named as failed, keeps the
	 * portal around it, and stays in the record so a later run can finish.
	 *
	 * @return void
	 */
	public function testARefusedDeleteIsNamedAndStaysRecorded(): void {
		$installer = $this->installer();
		$installer->install(site: $this->zuiddrecht());
		$stuck = $this->idOfPage(route: '/afval');
		$this->refusedDeletes = ['page' => [$stuck]];

		$report = $this->remover->remove(site: 'zuiddrecht', slug: 'zuiddrecht');

		$this->assertSame(54, $report['deleted']['page']);
		$this->assertSame(0, $report['gone']['page']);
		$this->assertSame(['page ' . $stuck], $report['failed']);
		$this->assertSame('kept-content', $report['portal']);
		$this->assertSame([$stuck], array_keys($this->rows['page']));
		$this->assertCount(1, $this->rows['portal']);

		$this->refusedDeletes = [];
		$again = $this->remover->remove(site: 'zuiddrecht', slug: 'zuiddrecht');
		$this->assertSame(1, $again['deleted']['page']);
		$this->assertSame([], $again['failed']);
		$this->assertSame('deleted', $again['portal']);
		$this->assertSame([], $this->rows['page']);
		$this->assertArrayNotHasKey('example_site_zuiddrecht', $this->config);
	}//end testARefusedDeleteIsNamedAndStaysRecorded()

	/**
	 * An emptied portal the store refuses to delete is reported as failed
	 * and stays in the record, so a later run deletes it.
	 *
	 * @return void
	 */
	public function testARefusedPortalDeleteIsReportedAndStaysRecorded(): void {
		$installer = $this->installer();
		$installer->install(site: $this->zuiddrecht());
		$this->refusedDeletes = ['portal' => array_keys($this->rows['portal'])];

		$report = $this->remover->remove(site: 'zuiddrecht', slug: 'zuiddrecht');

		$this->assertSame('failed', $report['portal']);
		$this->assertSame([], $report['failed']);
		$this->assertSame([], $this->rows['page']);
		$this->assertCount(1, $this->rows['portal']);
		$this->assertArrayHasKey('example_site_zuiddrecht', $this->config);

		$this->refusedDeletes = [];
		$this->assertSame('deleted', $this->remover->remove(site: 'zuiddrecht', slug: 'zuiddrecht')['portal']);
		$this->assertSame([], $this->rows['portal']);
		$this->assertArrayNotHasKey('example_site_zuiddrecht', $this->config);
	}//end testARefusedPortalDeleteIsReportedAndStaysRecorded()

	/**
	 * Remove without a record does nothing.
	 *
	 * @return void
	 */
	public function testRemoveWithoutARecordDoesNothing(): void {
		$this->rows['page']['p'] = ['id' => 'p', 'portal' => 'zuiddrecht', 'route' => '/afval'];

		$this->installer();
		$report = $this->remover->remove(site: 'zuiddrecht', slug: 'zuiddrecht');

		$this->assertFalse($report['recorded']);
		$this->assertCount(1, $this->rows['page']);
	}//end testRemoveWithoutARecordDoesNothing()

	/**
	 * The comparison names nested keys, forgives a date in another zone's
	 * notation, and has nothing to say about an empty list.
	 *
	 * @return void
	 */
	public function testLostPaths(): void {
		$declared = [
			'title'       => 'Home',
			'domains'     => [],
			'position'    => 1,
			'publishedAt' => '2026-10-02T09:00:00+02:00',
			'footer'      => ['cta' => ['label' => 'Contact', 'href' => '/contact'], 'contact' => ['lines' => [['text' => 'a'], ['text' => 'b']]]],
		];
		$stored = [
			'title'       => 'Home',
			'position'    => '1',
			'publishedAt' => '2026-10-02T07:00:00+00:00',
			'footer'      => ['cta' => ['label' => 'Contact'], 'contact' => ['lines' => [['text' => 'a']]]],
			'extra'       => 'kept quiet',
		];

		$this->assertSame(
			['footer.cta.href', 'footer.contact.lines.1'],
			(new ExampleSiteProof())->lostPaths(declared: $declared, stored: $stored)
		);
		$this->assertSame(['title'], (new ExampleSiteProof())->lostPaths(declared: ['title' => 'Home'], stored: ['title' => 'Thuis']));
	}//end testLostPaths()

	/**
	 * The catalogue offers the shipped site and refuses what is not one.
	 *
	 * @return void
	 */
	public function testTheCatalogue(): void {
		$catalogue = new ExampleSiteCatalogue();
		$this->assertContains('zuiddrecht', $catalogue->ids());
		$this->assertNull($catalogue->byId(id: '../portaliq_register'));
		$this->assertNull($catalogue->byId(id: 'nergens'));

		$folder = sys_get_temp_dir() . '/portaliq-sites-' . bin2hex(random_bytes(4));
		mkdir($folder);
		file_put_contents($folder . '/goed.json', json_encode(['id' => 'goed', 'portal' => ['slug' => 'goed', 'title' => 'Goed']]));
		file_put_contents($folder . '/andere-naam.json', json_encode(['id' => 'goed', 'portal' => ['slug' => 'x', 'title' => 'X']]));
		file_put_contents($folder . '/zonder-portaal.json', json_encode(['id' => 'zonder-portaal']));
		file_put_contents($folder . '/zonder-titel.json', json_encode(['id' => 'zonder-titel', 'portal' => ['slug' => 'zt', 'title' => '']]));
		file_put_contents($folder . '/kapot.json', '{');
		file_put_contents($folder . '/lijst.json', json_encode(['id' => 'lijst', 'portal' => ['slug' => 'l', 'title' => 'L'], 'pages' => ['a' => 1]]));

		$own = new ExampleSiteCatalogue(directory: $folder);
		$this->assertSame(['goed'], $own->ids());
		$this->assertNull($own->byId(id: 'zonder-titel'), 'a portal without a title is no site');
		$this->assertSame(['menus' => [], 'pages' => [], 'news' => []], array_intersect_key($own->byId(id: 'goed'), ['menus' => 1, 'pages' => 1, 'news' => 1]));

		array_map('unlink', (array)glob($folder . '/*.json'));
		rmdir($folder);
	}//end testTheCatalogue()

	/**
	 * A reload replaces a page nobody changed and keeps a page staff edited, naming it.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/example-site-reload/specs/example-site/spec.md#requirement-an-administrator-reloads-a-shipped-site-without-losing-edits
	 */
	public function testAReloadReplacesUntouchedObjectsAndKeepsEditedOnes(): void {
		$site = $this->zuiddrecht();
		$this->installer()->install(site: $site);
		$untouched = $site['pages'][0]['route'];
		$edited    = $site['pages'][1]['route'];
		$this->rows['page'][$this->idOfPage(route: $edited)]['title'] = 'Door de redactie';

		$site['pages'][0]['title'] = 'Nieuwe titel';
		$site['pages'][1]['title'] = 'Andere nieuwe titel';
		$report = $this->installer()->install(site: $site, mode: ExampleSiteReloadMode::keepingUnrecorded());

		$this->assertSame('Nieuwe titel', $this->rows['page'][$this->idOfPage(route: $untouched)]['title']);
		$this->assertSame('Door de redactie', $this->rows['page'][$this->idOfPage(route: $edited)]['title']);
		$this->assertCount(1, $report['edited']['page']);
		$this->assertNotEmpty($report['replaced']['page']);
		$this->assertNotContains($report['edited']['page'][0], $report['replaced']['page']);
		$this->assertSame([], $report['unrecorded']);

		// The replaced page carries the new fingerprint: a second reload of the same declaration replaces it again.
		$again = $this->installer()->install(site: $site, mode: ExampleSiteReloadMode::keepingUnrecorded());
		$this->assertSame($report['edited'], $again['edited']);
	}//end testAReloadReplacesUntouchedObjectsAndKeepsEditedOnes()

	/**
	 * A site installed before fingerprints were kept is not overwritten unless the reload says so.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/example-site-reload/specs/example-site/spec.md#requirement-an-administrator-reloads-a-shipped-site-without-losing-edits
	 */
	public function testAnUnrecordedSiteIsReplacedOnlyWhenConfirmed(): void {
		$site = $this->zuiddrecht();
		$this->installer()->install(site: $site);
		foreach ($this->config as $key => $value) {
			$record = json_decode($value, true);
			unset($record['installed']);
			$this->config[$key] = (string) json_encode($record);
		}

		$route = $site['pages'][0]['route'];
		$site['pages'][0]['title'] = 'Nieuwe titel';
		$kept = $this->installer()->install(site: $site, mode: ExampleSiteReloadMode::keepingUnrecorded());
		$this->assertNotSame('Nieuwe titel', $this->rows['page'][$this->idOfPage(route: $route)]['title']);
		$this->assertNotEmpty($kept['unrecorded']['page']);
		$this->assertSame([], $kept['replaced']);

		$replaced = $this->installer()->install(site: $site, mode: ExampleSiteReloadMode::replacingUnrecorded());
		$this->assertSame('Nieuwe titel', $this->rows['page'][$this->idOfPage(route: $route)]['title']);
		$this->assertSame([], $replaced['unrecorded']);
		$this->assertCount(count($site['pages']), $replaced['replaced']['page']);
	}//end testAnUnrecordedSiteIsReplacedOnlyWhenConfirmed()

	/**
	 * A portal nobody changed takes the shipped settings on a reload.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/example-site/spec.md#requirement-a-reload-names-and-on-request-applies-the-portals-own-settings
	 */
	public function testAnUntouchedPortalTakesTheShippedSettings(): void {
		$site = $this->zuiddrecht();
		$this->installer()->install(site: $site);
		$id = (string) array_key_first($this->rows['portal']);

		$site['portal']['headerSearch']['label'] = 'Zoek op de site';
		$site['portal']['closed']                = true;
		$report = $this->installer()->install(site: $site, mode: ExampleSiteReloadMode::keepingUnrecorded());

		$this->assertSame('Zoek op de site', $this->rows['portal'][$id]['headerSearch']['label']);
		$this->assertTrue($this->rows['portal'][$id]['closed']);
		$this->assertSame(['zuiddrecht'], $report['replaced']['portal']);
		$this->assertArrayNotHasKey('portal', $report['edited']);
		$this->assertSame(['headerSearch.label', 'closed'], $report['portalSettings']['differs']);
		$this->assertSame(['headerSearch.label', 'closed'], $report['portalSettings']['applied']);
		$this->assertSame([], $report['portalSettings']['kept']);
	}//end testAnUntouchedPortalTakesTheShippedSettings()

	/**
	 * A reload never writes the portal's instance wiring, and wiring the instance set is no edit.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/example-site/spec.md#requirement-a-reload-never-writes-the-portals-instance-wiring
	 */
	public function testAReloadNeverWritesTheInstanceWiring(): void {
		$site = $this->zuiddrecht();
		$this->installer()->install(site: $site);
		$id = (string) array_key_first($this->rows['portal']);
		$this->rows['portal'][$id]['domains']                   = ['gemeente.example'];
		$this->rows['portal'][$id]['organisation']              = 'org-van-de-instantie';
		$this->rows['portal'][$id]['authentication']['modes']   = ['public'];
		$this->rows['portal'][$id]['authentication']['minTrust'] = 'substantial';

		$site['portal']['domains']                                   = ['nieuw.example'];
		$site['portal']['clientLink']                                = 'https://nieuw.example';
		$site['portal']['authentication']['modes']                   = ['public', 'digid'];
		$site['portal']['authentication']['secondStepTrust']         = 'substantial';
		$site['portal']['authentication']['signInPage']              = ['title' => 'Inloggen bij Zuiddrecht'];
		$site['portal']['closed']                                    = true;
		$report = $this->installer()->install(site: $site, mode: ExampleSiteReloadMode::keepingUnrecorded());

		$portal = $this->rows['portal'][$id];
		$this->assertSame(['zuiddrecht'], $report['replaced']['portal']);
		$this->assertTrue($portal['closed']);
		$this->assertSame('Inloggen bij Zuiddrecht', $portal['authentication']['signInPage']['title']);
		$this->assertSame(['gemeente.example'], $portal['domains']);
		$this->assertSame('org-van-de-instantie', $portal['organisation']);
		$this->assertArrayNotHasKey('clientLink', $portal);
		$this->assertSame(['public'], $portal['authentication']['modes']);
		$this->assertSame('substantial', $portal['authentication']['minTrust']);
		$this->assertArrayNotHasKey('secondStepTrust', $portal['authentication']);
		$this->assertNotContains('domains', $report['portalSettings']['applied']);

		// Applying wiring by name is skipped; applying the whole authentication takes only its presentation.
		$this->rows['portal'][$id]['title'] = 'Onze gemeente';
		$site['portal']['authentication']['modeLabels']['digid']['title'] = 'Met DigiD';
		$mode   = new ExampleSiteReloadMode(replacesUnrecorded: false, apply: ['domains', 'authentication.modes', 'organisation', 'authentication']);
		$report = $this->installer()->install(site: $site, mode: $mode);

		$portal = $this->rows['portal'][$id];
		$this->assertSame(['zuiddrecht'], $report['edited']['portal']);
		$this->assertSame(['authentication'], $report['portalSettings']['applied']);
		$this->assertSame(['domains', 'authentication.modes', 'organisation'], $report['portalSettings']['skipped']);
		$this->assertSame('Met DigiD', $portal['authentication']['modeLabels']['digid']['title']);
		$this->assertSame(['public'], $portal['authentication']['modes']);
		$this->assertSame(['gemeente.example'], $portal['domains']);
		$this->assertSame('Onze gemeente', $portal['title']);
	}//end testAReloadNeverWritesTheInstanceWiring()

	/**
	 * An edited portal is kept whole and the answer names where it differs from the shipped file.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/example-site/spec.md#requirement-a-reload-names-and-on-request-applies-the-portals-own-settings
	 */
	public function testAnEditedPortalIsKeptAndItsDifferencesNamed(): void {
		$site = $this->zuiddrecht();
		$this->installer()->install(site: $site);
		$id = (string) array_key_first($this->rows['portal']);
		$this->rows['portal'][$id]['title']   = 'Onze gemeente';
		$this->rows['portal'][$id]['ownNote'] = 'alleen hier';

		$site['portal']['headerSearch']['label'] = 'Zoek op de site';
		$report = $this->installer()->install(site: $site, mode: ExampleSiteReloadMode::keepingUnrecorded());

		$this->assertSame('Onze gemeente', $this->rows['portal'][$id]['title']);
		$this->assertSame('Zoeken op de website', $this->rows['portal'][$id]['headerSearch']['label']);
		$this->assertSame(['zuiddrecht'], $report['edited']['portal']);
		$this->assertArrayNotHasKey('portal', $report['replaced']);
		$this->assertSame(['title', 'headerSearch.label'], $report['portalSettings']['differs']);
		$this->assertSame([], $report['portalSettings']['applied']);
	}//end testAnEditedPortalIsKeptAndItsDifferencesNamed()

	/**
	 * The apply list takes only the named settings from the shipped file; undeclared ones are skipped.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/example-site/spec.md#requirement-a-reload-names-and-on-request-applies-the-portals-own-settings
	 */
	public function testTheApplyListTakesOnlyTheNamedSettings(): void {
		$site = $this->zuiddrecht();
		$this->installer()->install(site: $site);
		$id = (string) array_key_first($this->rows['portal']);
		$this->rows['portal'][$id]['title']   = 'Onze gemeente';
		$this->rows['portal'][$id]['ownNote'] = 'alleen hier';

		$site['portal']['headerSearch']['label'] = 'Zoek op de site';
		$site['portal']['closed']                = true;
		$mode   = new ExampleSiteReloadMode(replacesUnrecorded: false, apply: ['headerSearch.label', 'closed', 'ownNote', 'nergens.iets']);
		$report = $this->installer()->install(site: $site, mode: $mode);

		$portal = $this->rows['portal'][$id];
		$this->assertSame('Zoek op de site', $portal['headerSearch']['label']);
		$this->assertSame('Zoeken', $portal['headerSearch']['placeholder']);
		$this->assertTrue($portal['closed']);
		$this->assertSame('Onze gemeente', $portal['title']);
		$this->assertSame('alleen hier', $portal['ownNote']);
		$this->assertSame(['headerSearch.label', 'closed'], $report['portalSettings']['applied']);
		$this->assertSame(['ownNote', 'nergens.iets'], $report['portalSettings']['skipped']);
		$this->assertSame(['title', 'headerSearch.label', 'closed'], $report['portalSettings']['differs']);
		$this->assertSame(['title'], $report['portalSettings']['kept']);
	}//end testTheApplyListTakesOnlyTheNamedSettings()

	/**
	 * A portal installed before fingerprints is kept and named, unless the reload replaces unrecorded objects.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/example-site/spec.md#requirement-a-reload-names-and-on-request-applies-the-portals-own-settings
	 */
	public function testAnUnrecordedPortalIsKeptUntilConfirmed(): void {
		$site = $this->zuiddrecht();
		$this->installer()->install(site: $site);
		foreach ($this->config as $key => $value) {
			$record = json_decode($value, true);
			unset($record['installed']);
			$this->config[$key] = (string) json_encode($record);
		}

		$id = (string) array_key_first($this->rows['portal']);
		$site['portal']['closed'] = true;
		$kept = $this->installer()->install(site: $site, mode: ExampleSiteReloadMode::keepingUnrecorded());
		$this->assertArrayNotHasKey('closed', $this->rows['portal'][$id]);
		$this->assertSame(['zuiddrecht'], $kept['unrecorded']['portal']);
		$this->assertSame(['closed'], $kept['portalSettings']['differs']);

		$replaced = $this->installer()->install(site: $site, mode: ExampleSiteReloadMode::replacingUnrecorded());
		$this->assertTrue($this->rows['portal'][$id]['closed']);
		$this->assertSame(['zuiddrecht'], $replaced['replaced']['portal']);
	}//end testAnUnrecordedPortalIsKeptUntilConfirmed()

	/**
	 * A plain install never overwrites an object that is already there.
	 *
	 * @return void
	 */
	public function testAnInstallStillKeepsWhatIsThere(): void {
		$site = $this->zuiddrecht();
		$this->installer()->install(site: $site);
		$route = $site['pages'][0]['route'];
		$site['pages'][0]['title'] = 'Nieuwe titel';
		$report = $this->installer()->install(site: $site);

		$this->assertNotSame('Nieuwe titel', $this->rows['page'][$this->idOfPage(route: $route)]['title']);
		$this->assertArrayNotHasKey('replaced', $report);
	}//end testAnInstallStillKeepsWhatIsThere()

	/**
	 * The shipped declaration.
	 *
	 * @return array<string, mixed>
	 */
	private function zuiddrecht(): array {
		$site = (new ExampleSiteCatalogue())->byId(id: 'zuiddrecht');
		$this->assertNotNull($site);

		return $site;
	}//end zuiddrecht()

	/**
	 * The id of the stored page at a route of the Zuiddrecht portal.
	 *
	 * @param string $route The route.
	 *
	 * @return string
	 */
	private function idOfPage(string $route): string {
		foreach ($this->rows['page'] as $id => $row) {
			if ($row['route'] === $route && $row['portal'] === 'zuiddrecht') {
				return $id;
			}
		}

		$this->fail('No stored page at ' . $route);
	}//end idOfPage()

	/**
	 * An installer over the fake store and the fake app config.
	 *
	 * @param bool $available Whether the store can be reached.
	 *
	 * @return ExampleSiteInstaller
	 */
	private function installer(bool $available = true, ?ExampleSitePortalBinding $binding = null, ?ExampleSiteMedia $media = null): ExampleSiteInstaller {
		$store = $this->getMockBuilder(ExampleSiteStore::class)
			->disableOriginalConstructor()
			->onlyMethods(['available', 'find', 'create', 'update', 'delete'])
			->getMock();
		$store->method('available')->willReturn($available);
		$store->method('find')->willReturnCallback(
			function (string $schema, array $filters): array {
				return array_values(
					array_filter(
						$this->rows[$schema],
						function (array $row) use ($filters): bool {
							if ($this->ignoreFilters === true) {
								return true;
							}

							foreach ($filters as $key => $value) {
								if (($row[$key] ?? null) !== $value) {
									return false;
								}
							}

							return true;
						}
					)
				);
			}
		);
		$store->method('create')->willReturnCallback(
			function (string $schema, array $data): ?string {
				if ($schema === 'page' && in_array($data['route'], $this->refusedRoutes, true) === true) {
					return null;
				}

				$id = $schema . '-' . (count($this->rows[$schema]) + 1) . '-' . bin2hex(random_bytes(3));
				foreach (($this->unknownKeys[$schema] ?? []) as $key) {
					unset($data[$key]);
				}

				$this->rows[$schema][$id] = (['id' => $id] + $data);

				return $id;
			}
		);
		$store->method('update')->willReturnCallback(
			function (string $schema, string $id, array $row): bool {
				if (isset($this->rows[$schema][$id]) === false) {
					return false;
				}

				$this->updates[] = $schema . ':' . $id;
				$this->rows[$schema][$id] = $row;

				return true;
			}
		);
		$store->method('delete')->willReturnCallback(
			function (string $schema, string $id): bool {
				if (isset($this->rows[$schema][$id]) === false
					|| in_array($id, ($this->refusedDeletes[$schema] ?? []), true) === true
				) {
					return false;
				}

				unset($this->rows[$schema][$id]);

				return true;
			}
		);

		$appConfig = $this->createMock(IAppConfig::class);
		$appConfig->method('getValueString')->willReturnCallback(
			fn (string $app, string $key, string $default = ''): string => ($this->config[$key] ?? $default)
		);
		$appConfig->method('setValueString')->willReturnCallback(
			function (string $app, string $key, string $value): bool {
				$this->config[$key] = $value;

				return true;
			}
		);
		$appConfig->method('deleteKey')->willReturnCallback(
			function (string $app, string $key): void {
				unset($this->config[$key]);
			}
		);

		$themes = $this->createMock(PortalThemeResolver::class);
		$themes->method('stylesheetFor')->willReturn('tokens/zuiddrecht');

		$rows = new ExampleSiteRows($store);
		$record = new ExampleSiteRecord($appConfig);
		$this->remover = new ExampleSiteRemover($store, $rows, $record);

		return new ExampleSiteInstaller($store, $rows, $record, new ExampleSiteProof(), $themes, new PortalNameSetting(appConfig: $appConfig), $binding, $media);
	}//end installer()
}//end class
