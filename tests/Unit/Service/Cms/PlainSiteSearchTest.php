<?php

/**
 * PlainSiteSearch: the plain site search block.
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Service\Cms
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2027 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * SPDX-FileCopyrightText: 2027 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @link https://conduction.nl
 *
 * @spec openspec/changes/site-wide-search/specs/site-search/spec.md#requirement-the-header-search-must-search-the-whole-site
 *
 * phpcs:disable CustomSniffs.Functions.NamedParameters
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Cms;

use OCA\Portaliq\Service\Cms\PlainAddress;
use OCA\Portaliq\Service\Cms\PlainContext;
use OCA\Portaliq\Service\Cms\PlainProps;
use OCA\Portaliq\Service\Cms\PlainQuery;
use OCA\Portaliq\Service\Cms\PlainSiteSearch;
use OCA\Portaliq\Service\Cms\PlainSiteSearchReader;
use OCA\Portaliq\Service\Cms\PlainSiteSearchResults;
use PHPUnit\Framework\TestCase;

/**
 * @covers \OCA\Portaliq\Service\Cms\PlainSiteSearch
 * @uses \OCA\Portaliq\Service\Cms\PlainProps
 * @uses \OCA\Portaliq\Service\Cms\PlainSiteSearchResults
 * @uses \OCA\Portaliq\Service\Cms\PlainAddress
 * @uses \OCA\Portaliq\Service\Cms\PlainContext
 * @uses \OCA\Portaliq\Service\Cms\PlainQuery
 */
class PlainSiteSearchTest extends TestCase {

	/**
	 * The three reads are asked for the term, each row carries its kind, title, text and plain link.
	 *
	 * @return void
	 */
	public function testTheRowsOfEveryKindAreListedWithPlainLinks(): void {
		$reader = $this->createMock(PlainSiteSearchReader::class);
		$reader->expects($this->once())->method('read')->with(
			[
				'content'      => '/index.php/apps/portaliq/api/content/search?portal=demo',
				'subjects'     => PlainSiteSearch::SUBJECTS_ENDPOINT,
				'publications' => PlainSiteSearch::PUBLICATIONS_ENDPOINT,
			],
			'afval'
		)->willReturn(['failed' => [], 'answers' => [
			'content'      => [['route' => '/afval', 'title' => 'Afval', 'summary' => 'Ophalen']],
			'subjects'     => ['results' => [['slug' => 'afval', 'name' => 'Afval en milieu']]],
			'publications' => ['results' => [['@self' => ['id' => 'abc-1'], 'name' => 'Besluit']]],
		]]);

		$block = $this->search(reader: $reader)->build([], $this->context(term: 'afval', portal: 'demo'));

		$this->assertSame(expected: 'ok', actual: $block['state']);
		$this->assertSame(expected: 3, actual: $block['total']);
		$this->assertSame(expected: '3 results', actual: $block['totalText']);
		$this->assertSame(expected: ['Page', 'Subject', 'Publication'], actual: array_column($block['results'], 'kind'));
		$this->assertSame(expected: ['Afval', 'Afval en milieu', 'Besluit'], actual: array_column($block['results'], 'title'));
		$this->assertSame(expected: 'Ophalen', actual: $block['results'][0]['summary']);
		$this->assertStringContainsString(needle: '/onderwerp/afval', haystack: $block['results'][1]['href']);
		$this->assertStringContainsString(needle: '_search=afval', haystack: $block['results'][2]['href']);
		$this->assertStringNotContainsString(needle: '_search', haystack: $block['results'][0]['href']);
		$this->assertSame(expected: '', actual: $block['notice']);
	}//end testTheRowsOfEveryKindAreListedWithPlainLinks()

	/**
	 * A read that failed lists the others and says part of the site could not be searched.
	 *
	 * @return void
	 */
	public function testAPartialFailureIsSaid(): void {
		$reader = $this->createMock(PlainSiteSearchReader::class);
		$reader->method('read')->willReturn(['failed' => ['publications'], 'answers' => ['content' => [['route' => '/afval', 'title' => 'Afval']]]]);

		$block = $this->search(reader: $reader)->build([], $this->context(term: 'afval', portal: ''));

		$this->assertSame(expected: 'ok', actual: $block['state']);
		$this->assertSame(expected: 1, actual: $block['total']);
		$this->assertNotSame(expected: '', actual: $block['notice']);
		$this->assertSame(expected: '', actual: $block['empty']);
	}//end testAPartialFailureIsSaid()

	/**
	 * When every read fails the block says so and lists nothing: an outage is not "nothing found".
	 *
	 * @return void
	 */
	public function testEveryReadFailingIsUnavailable(): void {
		$reader = $this->createMock(PlainSiteSearchReader::class);
		$reader->method('read')->willReturn(['failed' => ['content', 'subjects', 'publications'], 'answers' => []]);

		$block = $this->search(reader: $reader)->build([], $this->context(term: 'afval', portal: ''));

		$this->assertSame(expected: 'unavailable', actual: $block['state']);
		$this->assertSame(expected: [], actual: $block['results']);
		$this->assertNotSame(expected: '', actual: $block['sentence']);
	}//end testEveryReadFailingIsUnavailable()

	/**
	 * Without a term nothing is read, and an endpoint prop of '' leaves that read out.
	 *
	 * @return void
	 */
	public function testNoTermReadsNothingAndAnEmptyEndpointLeavesARead(): void {
		$reader = $this->createMock(PlainSiteSearchReader::class);
		$reader->expects($this->once())->method('read')
			->with(['content' => '/index.php/apps/portaliq/api/content/search', 'publications' => PlainSiteSearch::PUBLICATIONS_ENDPOINT], 'x')
			->willReturn(['failed' => [], 'answers' => ['content' => []]]);
		$search = $this->search(reader: $reader);

		$empty = $search->build([], $this->context(term: '  ', portal: ''));
		$this->assertSame(expected: 'ok', actual: $empty['state']);
		$this->assertSame(expected: [], actual: $empty['results']);

		$none = $search->build(['subjectsEndpoint' => ''], $this->context(term: 'x', portal: ''));
		$this->assertSame(expected: [], actual: $none['results']);
		$this->assertNotSame(expected: '', actual: $none['empty']);
	}//end testNoTermReadsNothingAndAnEmptyEndpointLeavesARead()

	/**
	 * A row without a title is named by the page, in the page's language.
	 *
	 * @return void
	 */
	public function testARowWithoutATitleIsNamedUntitled(): void {
		$reader = $this->createMock(PlainSiteSearchReader::class);
		$reader->method('read')->willReturn(['failed' => [], 'answers' => ['content' => [['route' => '/afval']]]]);

		$block = $this->search(reader: $reader)->build([], $this->context(term: 'afval', portal: ''));

		$this->assertSame(expected: ['Untitled'], actual: array_column($block['results'], 'title'));
	}//end testARowWithoutATitleIsNamedUntitled()

	/**
	 * The form carries the route, the portal and the term, and the props' own words.
	 *
	 * @return void
	 */
	public function testTheFormCarriesTheRequestAndTheWordsOfTheProps(): void {
		$reader = $this->createMock(PlainSiteSearchReader::class);
		$reader->method('read')->willReturn(['failed' => [], 'answers' => ['content' => []]]);

		$block = $this->search(reader: $reader)->build(['heading' => ' Zoek ', 'inputLabel' => 'Zoekterm'], $this->context(term: 'afval', portal: 'demo'));

		$this->assertSame(expected: 'search', actual: $block['kind']);
		$this->assertSame(expected: 'Zoek', actual: $block['title']);
		$this->assertSame(expected: 'Zoekterm', actual: $block['label']);
		$this->assertSame(expected: 'Search', actual: $block['submit']);
		$this->assertSame(expected: '/zoeken', actual: $block['route']);
		$this->assertSame(expected: 'demo', actual: $block['portal']);
		$this->assertSame(expected: 'afval', actual: $block['query']);
		$this->assertStringContainsString(needle: '_search=afval', haystack: $block['fullUrl']);
		$this->assertSame(expected: 'Nothing found for this search term.', actual: $block['empty']);
	}//end testTheFormCarriesTheRequestAndTheWordsOfTheProps()

	/**
	 * A request for a term on a route, on the portal named.
	 *
	 * @param string $term   The `_search` term.
	 * @param string $portal The portal slug.
	 *
	 * @return PlainContext
	 */
	private function context(string $term, string $portal): PlainContext {
		return new PlainContext('/zoeken', '', new PlainQuery($term, 1), new PlainAddress('/site', $portal), 'nl');
	}//end context()

	/**
	 * The search under test.
	 *
	 * @param PlainSiteSearchReader $reader The reader.
	 *
	 * @return PlainSiteSearch
	 */
	private function search(PlainSiteSearchReader $reader): PlainSiteSearch {
		return new PlainSiteSearch($reader, new PlainSiteSearchResults(), PlainTestWords::for($this), new PlainProps());
	}//end search()
}//end class
