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
use OCA\Portaliq\Service\InstanceLoopback;
use OCP\App\IAppManager;
use OCP\Http\Client\IResponse;
use PHPUnit\Framework\TestCase;

/**
 * The site's home page reads opencatalogi through two fixed routes and a short list of query keys.
 *
 * @spec openspec/changes/site-reads-catalog-same-origin/specs/portal-federated-search/spec.md
 */
class SiteCatalogueReadTest extends TestCase {

	/**
	 * Build the read over an answer, recording the path it asked.
	 *
	 * @param array       $answer  The status and body opencatalogi answers, and whether it is enabled.
	 * @param string|null $asked  The path asked, filled by reference.
	 *
	 * @return SiteCatalogueRead The read.
	 */
	private function read(array $answer, ?string &$asked = null): SiteCatalogueRead {
		$response = $this->createMock(IResponse::class);
		$response->method('getStatusCode')->willReturn($answer['status']);
		$response->method('getBody')->willReturn($answer['body']);
		$loopback = $this->createMock(InstanceLoopback::class);
		$loopback->method('request')->willReturnCallback(
			function (string $method, string $path) use (&$asked, $response): IResponse {
				$asked = $path;
				return $response;
			}
		);
		$apps = $this->createMock(IAppManager::class);
		$apps->method('isEnabledForUser')->willReturn($answer['enabled'] ?? true);

		return new SiteCatalogueRead(loopback: $loopback, appManager: $apps);
	}//end read()

	/**
	 * Only the paging, filter and facet keys pass; every other key is dropped.
	 *
	 * @return void
	 */
	public function testOnlyTheListedQueryKeysPass(): void {
		$read = $this->read(answer: ['enabled' => true, 'status' => 200, 'body' => '{}']);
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
	 * A good answer is returned and the path carries the allowed keys only.
	 *
	 * @return void
	 */
	public function testAThemesReadAsksTheFixedRouteWithTheAllowedKeys(): void {
		$asked = null;
		$read = $this->read(answer: ['enabled' => true, 'status' => 200, 'body' => '{"results":[{"slug":"parkeren"}]}'], asked: $asked);
		$answer = $read->read(path: SiteCatalogueRead::THEMES, query: ['featured' => 'true', 'other' => '1']);

		$this->assertSame(200, $answer['status']);
		$this->assertSame('parkeren', $answer['body']['results'][0]['slug']);
		$this->assertSame(SiteCatalogueRead::THEMES . '?featured=true', $asked);
	}//end testAThemesReadAsksTheFixedRouteWithTheAllowedKeys()

	/**
	 * A route outside the two fixed ones is refused without asking.
	 *
	 * @return void
	 */
	public function testAnotherRouteIsRefused(): void {
		$asked = null;
		$read = $this->read(answer: ['enabled' => true, 'status' => 200, 'body' => '{}'], asked: $asked);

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
		$read = $this->read(answer: ['enabled' => true, 'status' => 200, 'body' => '{"slug":"parkeren"}'], asked: $asked);

		$this->assertSame(200, $read->read(path: SiteCatalogueRead::THEMES . '/parkeren', query: [])['status']);
		$this->assertSame(SiteCatalogueRead::THEMES . '/parkeren', $asked);
		$this->assertSame(503, $read->read(path: SiteCatalogueRead::THEMES . '/../objects', query: [])['status']);
	}//end testOneSubjectIsReadByPlainSlugOnly()

	/**
	 * opencatalogi missing, a failing answer and a body that is not JSON all read as unavailable.
	 *
	 * @return void
	 */
	public function testAMissingOrFailingCatalogueIsUnavailable(): void {
		$this->assertSame(503, $this->read(answer: ['enabled' => false, 'status' => 200, 'body' => '{}'])->read(path: SiteCatalogueRead::THEMES, query: [])['status']);
		$this->assertSame(503, $this->read(answer: ['enabled' => true, 'status' => 500, 'body' => '{}'])->read(path: SiteCatalogueRead::THEMES, query: [])['status']);
		$this->assertSame(503, $this->read(answer: ['enabled' => true, 'status' => 200, 'body' => 'nope'])->read(path: SiteCatalogueRead::THEMES, query: [])['status']);
	}//end testAMissingOrFailingCatalogueIsUnavailable()
}//end class
