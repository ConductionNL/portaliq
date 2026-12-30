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
	 * Only the paging, filter and facet keys pass; every other key is dropped.
	 *
	 * @return void
	 */
	public function testOnlyTheListedQueryKeysPass(): void {
		$read = $this->read(answer: null);
		$kept = $read->allowed(query: [
			'featured' => 'true',
			'_limit' => '0',
			'_search' => 'x',
			'_facets' => ['wooCategory' => ['type' => 'terms'], 'bad key' => ['type' => 'terms']],
			'organisation' => 'secret',
		]);

		$this->assertSame(['featured' => 'true', '_limit' => '0', '_facets[wooCategory][type]' => 'terms'], $kept);
	}//end testOnlyTheListedQueryKeysPass()

	/**
	 * A good answer is returned and the reader is asked the fixed route with the allowed keys only.
	 *
	 * @return void
	 */
	public function testAThemesReadAsksTheFixedRouteWithTheAllowedKeys(): void {
		$asked = null;
		$read = $this->read(answer: ['status' => 200, 'body' => ['results' => [['slug' => 'parkeren']]]], asked: $asked);
		$answer = $read->read(path: SiteCatalogueRead::THEMES, query: ['featured' => 'true', 'other' => '1']);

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
