<?php

/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

declare(strict_types=1);

// phpcs:disable CustomSniffs.Functions.NamedParameters -- PHPUnit helpers take positional arguments.
// phpcs:disable PEAR.Commenting.FunctionComment.Missing -- arrange/act/assert PHPUnit conventions.

namespace OCA\Portaliq\Tests\Unit\Service\Cms;

use OCA\Portaliq\Service\Cms\SiteCatalogueRead;
use OCA\Portaliq\Service\Cms\PlainPublicationReader;
use PHPUnit\Framework\TestCase;

/**
 * The site's home page reads opencatalogi through two fixed routes and a short list of query keys.
 *
 * @spec openspec/changes/site-reads-catalog-same-origin/specs/portal-federated-search/spec.md
 */
class SiteCatalogueReadTest extends TestCase {

	/**
	 * Build the read over what the reader answers, recording the path and query it was asked.
	 *
	 * @param array|null $answer What the reader gives, or null when it made no call.
	 * @param array|null $asked  The path and query asked, filled by reference.
	 *
	 * @return SiteCatalogueRead The read.
	 */
	private function read(?array $answer, ?array &$asked = null): SiteCatalogueRead {
		$reader = $this->createMock(PlainPublicationReader::class);
		$reader->method('get')->willReturnCallback(
			function (string $endpoint, string $suffix, array $params) use (&$asked, $answer): ?array {
				$asked = [$endpoint, $params];
				return $answer;
			}
		);

		return new SiteCatalogueRead(reader: $reader);
	}//end read()

	/**
	 * The paging, search, order, facet and filter keys pass; keys that are not a plain field name are dropped.
	 *
	 * @return void
	 */
	public function testOnlyTheListedQueryKeysPass(): void {
		$read = $this->read(answer: null);
		$kept = $read->allowed(query: [
			'featured' => 'true',
			'_limit' => '0',
			'_search' => 'x',
			'_content' => 'true',
			'_fuzzy' => 'true',
			'_fields' => 'name,title',
			'_order' => ['publicationDate' => 'DESC', 'bad key' => 'ASC'],
			'_facets' => ['wooCategory' => ['type' => 'terms'], 'bad key' => ['type' => 'terms']],
			'categories' => ['0' => 'a', '1' => 'b'],
			'publicationDate' => ['gte' => '2026-01-01', 'lte' => '2026-12-31T23:59:59Z', 'eq' => '1'],
			'_private' => 'x',
			'bad key' => 'x',
			'../objects' => 'x',
		]);

		$this->assertSame(
			[
				'featured' => 'true',
				'_limit' => '0',
				'_search' => 'x',
				'_content' => 'true',
				'_fuzzy' => 'true',
				'_fields' => 'name,title',
				'_order[publicationDate]' => 'DESC',
				'_facets[wooCategory][type]' => 'terms',
				'categories[0]' => 'a',
				'categories[1]' => 'b',
				'publicationDate[gte]' => '2026-01-01',
				'publicationDate[lte]' => '2026-12-31T23:59:59Z',
			],
			$kept
		);
	}//end testOnlyTheListedQueryKeysPass()

	/**
	 * A good answer is returned and the reader is asked the fixed route with the allowed keys only.
	 *
	 * @return void
	 */
	public function testAThemesReadAsksTheFixedRouteWithTheAllowedKeys(): void {
		$asked = null;
		$read = $this->read(answer: ['status' => 200, 'body' => ['results' => [['slug' => 'parkeren']]]], asked: $asked);
		$answer = $read->read(path: SiteCatalogueRead::THEMES, query: ['featured' => 'true', 'not a field' => '1']);

		$this->assertSame(200, $answer['status']);
		$this->assertSame('parkeren', $answer['body']['results'][0]['slug']);
		$this->assertSame([SiteCatalogueRead::THEMES, ['featured' => 'true']], $asked);
	}//end testAThemesReadAsksTheFixedRouteWithTheAllowedKeys()

	/**
	 * A route outside the fixed ones is refused without asking.
	 *
	 * @return void
	 */
	public function testAnotherRouteIsRefused(): void {
		$asked = null;
		$read = $this->read(answer: ['status' => 200, 'body' => []], asked: $asked);

		$this->assertSame(503, $read->read(path: '/index.php/apps/opencatalogi/api/objects', query: [])['status']);
		$this->assertNull($asked);
	}//end testAnotherRouteIsRefused()

	/**
	 * One subject by a plain slug is read; a slug with a path in it is refused.
	 *
	 * @return void
	 */
	public function testOneSubjectIsReadByPlainSlugOnly(): void {
		$asked = null;
		$read = $this->read(answer: ['status' => 200, 'body' => ['slug' => 'parkeren']], asked: $asked);

		$this->assertSame(200, $read->read(path: SiteCatalogueRead::THEMES . '/parkeren', query: [])['status']);
		$this->assertSame(SiteCatalogueRead::THEMES . '/parkeren', $asked[0]);
		$this->assertSame(503, $read->read(path: SiteCatalogueRead::THEMES . '/../objects', query: [])['status']);
	}//end testOneSubjectIsReadByPlainSlugOnly()

	/**
	 * An unknown or not public subject stays a 404, so the page can say "not found".
	 *
	 * @return void
	 */
	public function testAnUnknownOrHiddenSubjectStaysA404(): void {
		$path = SiteCatalogueRead::THEMES . '/nope';
		$this->assertSame(404, $this->read(answer: ['status' => 404, 'body' => []])->read(path: $path, query: [])['status']);
		$this->assertSame(404, $this->read(answer: ['status' => 403, 'body' => []])->read(path: $path, query: [])['status']);
	}//end testAnUnknownOrHiddenSubjectStaysA404()

	/**
	 * One publication by a plain id is read through the aggregated endpoint; an id with a path in it is refused.
	 *
	 * @return void
	 */
	public function testOnePublicationIsReadByPlainIdOnly(): void {
		$asked = null;
		$read = $this->read(answer: ['status' => 200, 'body' => ['title' => 'Besluit']], asked: $asked);
		$path = SiteCatalogueRead::PUBLICATIONS . '/3f2a9c10-aaaa-bbbb-cccc-0123456789ab';

		$this->assertSame(200, $read->read(path: $path, query: ['_search' => 'x'])['status']);
		$this->assertSame([$path, ['_search' => 'x']], $asked);
		$this->assertSame(503, $read->read(path: SiteCatalogueRead::PUBLICATIONS . '/../objects', query: [])['status']);
		$this->assertSame(200, $read->read(path: $path . '/attachments', query: [])['status']);
		$this->assertSame($path . '/attachments', $asked[0]);
		$this->assertSame(503, $read->read(path: $path . '/attachments/x', query: [])['status']);
		$this->assertSame(503, $read->read(path: SiteCatalogueRead::PUBLICATIONS . '/a/b', query: [])['status']);
	}//end testOnePublicationIsReadByPlainIdOnly()

	/**
	 * A withdrawn publication keeps its 410 and notice; a 410 without a body is unavailable.
	 *
	 * @return void
	 */
	public function testAWithdrawnPublicationKeepsItsNotice(): void {
		$path = SiteCatalogueRead::PUBLICATIONS . '/abc';
		$gone = $this->read(answer: ['status' => 410, 'body' => ['withdrawn' => true]])->read(path: $path, query: []);

		$this->assertSame(410, $gone['status']);
		$this->assertSame(['withdrawn' => true], $gone['body']);
		$this->assertSame(503, $this->read(answer: ['status' => 410, 'body' => null])->read(path: $path, query: [])['status']);
	}//end testAWithdrawnPublicationKeepsItsNotice()

	/**
	 * No call made, a failing answer and a body that is not a list or object all read as unavailable.
	 *
	 * @return void
	 */
	public function testAMissingOrFailingCatalogueIsUnavailable(): void {
		$path = SiteCatalogueRead::THEMES;
		$this->assertSame(503, $this->read(answer: null)->read(path: $path, query: [])['status']);
		$this->assertSame(503, $this->read(answer: ['status' => 500, 'body' => []])->read(path: $path, query: [])['status']);
		$this->assertSame(503, $this->read(answer: ['status' => 200, 'body' => null])->read(path: $path, query: [])['status']);
	}//end testAMissingOrFailingCatalogueIsUnavailable()
}//end class
