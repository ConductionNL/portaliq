<?php

/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @category Tests
 * @package  OCA\Portaliq\Tests\Unit\Controller
 * @author   Conduction Development Team <info@conduction.nl>
 * @license  EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 * @link     https://conduction.nl
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Controller;

use OCA\Portaliq\Controller\ContentNewsController;
use OCA\Portaliq\Controller\ContentSearchController;
use OCA\Portaliq\Kernel\Support\BearerSessionResolver;
use OCA\Portaliq\Service\PortalResolver;
use OCA\Portaliq\Service\PortalSearch;
use OCA\Portaliq\Service\PublicNewsReader;
use OCP\AppFramework\Http\Response;
use OCP\IRequest;
use PHPUnit\Framework\TestCase;

/**
 * The search route: the shared 404, the content gate, 503 for a search that
 * cannot run, and a public cache only for a caller without a bearer.
 *
 * @spec openspec/changes/archive/2026-11-30-portal-public-search/specs/portal-public-search/spec.md#requirement-an-anonymous-visitor-must-be-able-to-search-a-portals-public-content
 * @spec openspec/changes/archive/2026-11-30-portal-public-search/specs/portal-public-search/spec.md#requirement-the-search-endpoint-must-be-publicly-cacheable-and-rate-limited
 */
class ContentSearchControllerTest extends TestCase {

	/**
	 * What the search was asked, per call.
	 *
	 * @var list<array<string, mixed>>
	 */
	private array $searched = [];

	/**
	 * The request, with these query parameters and this bearer.
	 *
	 * @param array<string, mixed> $params The query parameters.
	 * @param string               $bearer The Authorization header.
	 *
	 * @return IRequest
	 */
	private function request(array $params = [], string $bearer = ''): IRequest {
		$request = $this->createMock(originalClassName: IRequest::class);
		$request->method('getHeader')->willReturnCallback(
			static function (string $name) use ($bearer): string {
				if ($name === 'Authorization') {
					return $bearer;
				}

				return '';
			}
		);
		$request->method('getParam')->willReturnCallback(static fn (string $name): mixed => ($params[$name] ?? null));

		return $request;
	}

	/**
	 * The resolver of a portal with these modes, or of none.
	 *
	 * @param array<int, string>|null $modes The modes; null for no portal.
	 *
	 * @return PortalResolver
	 */
	private function resolver(?array $modes): PortalResolver {
		$portal = null;
		if ($modes !== null) {
			$portal = ['slug' => 'open-tilburg', 'authentication' => ['modes' => $modes]];
		}

		$resolver = $this->createMock(originalClassName: PortalResolver::class);
		$resolver->method('resolve')->willReturn($portal);

		return $resolver;
	}

	/**
	 * The search stand-in, recording what it is asked.
	 *
	 * @param bool $failing Whether the search cannot run.
	 *
	 * @return PortalSearch
	 */
	private function portalSearch(bool $failing): PortalSearch {
		$answer = [
			'results' => [['id' => 'p1', 'kind' => 'page', 'title' => 'Afval', 'summary' => '', 'route' => '/afval']],
			'total'   => 1,
			'page'    => 1,
			'pages'   => 1,
			'limit'   => 20,
		];
		if ($failing === true) {
			$answer = null;
		}

		$search = $this->createMock(originalClassName: PortalSearch::class);
		$search->method('search')->willReturnCallback(
			function (string $portal, string $term, array $window = []) use ($answer): ?array {
				$this->searched[] = ['portal' => $portal, 'term' => $term] + $window;
				return $answer;
			}
		);

		return $search;
	}

	/**
	 * A controller over a portal with these modes.
	 *
	 * @param array<int, string>|null $modes   The portal's modes; null for no portal.
	 * @param array<string, mixed>    $params  The query parameters.
	 * @param bool                    $failing Whether the search cannot run.
	 * @param string                  $bearer  The Authorization header.
	 *
	 * @return ContentSearchController
	 */
	private function controller(?array $modes, array $params = [], bool $failing = false, string $bearer = ''): ContentSearchController {
		$session = $this->createMock(originalClassName: BearerSessionResolver::class);
		$session->method('resolveFromBearer')->willReturn(null);

		return new ContentSearchController(
			request: $this->request(params: $params, bearer: $bearer),
			resolver: $this->resolver(modes: $modes),
			session: $session,
			portalSearch: $this->portalSearch(failing: $failing)
		);
	}

	/**
	 * The Cache-Control header the controller set, read from the response's own headers.
	 *
	 * @param Response $response The response.
	 *
	 * @return string
	 */
	private function cacheControl(Response $response): string {
		$headers = \Closure::bind(fn (): ?array => $this->headers, $response, Response::class)();

		return (string)($headers['Cache-Control'] ?? '');
	}

	/**
	 * An anonymous search is answered, and cacheable.
	 *
	 * @return void
	 */
	public function testAnAnonymousSearchIsAnsweredAndCacheable(): void {
		$controller = $this->controller(modes: ['public'], params: ['_search' => 'afval', '_page' => '2', '_limit' => '5']);
		$response   = $controller->search();

		$this->assertSame(expected: 200, actual: $response->getStatus());
		$this->assertSame(expected: '/afval', actual: $response->getData()['results'][0]['route']);
		$this->assertSame(expected: 'public, max-age=300, must-revalidate', actual: $this->cacheControl(response: $response));
		$this->assertSame(
			expected: [['portal' => 'open-tilburg', 'term' => 'afval', 'page' => 2, 'limit' => 5, 'kind' => '', 'audience' => '', 'year' => '']],
			actual: $this->searched
		);
	}

	/**
	 * An unresolved portal answers the 404 every content miss shares.
	 *
	 * @return void
	 */
	public function testAnUnresolvedPortalAnswersTheShared404(): void {
		$searched = $this->controller(modes: null, params: ['_search' => 'afval'])->search(portal: 'nobody');

		$news    = new ContentNewsController(
			appName: 'portaliq',
			request: $this->request(),
			resolver: $this->resolver(modes: null),
			session: $this->createMock(originalClassName: BearerSessionResolver::class),
			news: $this->createMock(originalClassName: PublicNewsReader::class)
		);
		$missing = $news->index();

		$this->assertSame(expected: 404, actual: $searched->getStatus());
		$this->assertSame(expected: $missing->getData(), actual: $searched->getData(), message: 'the same body as every other content miss');
		$this->assertSame(expected: 'private, no-store', actual: $this->cacheControl(response: $searched));
		$this->assertSame(expected: [], actual: $this->searched, message: 'no search runs for a host no portal claims');
	}

	/**
	 * A portal that asks a sign-in refuses an anonymous search.
	 *
	 * @return void
	 */
	public function testASignedInPortalRefusesAnAnonymousSearch(): void {
		$response = $this->controller(modes: ['digid'], params: ['_search' => 'afval'])->search();

		$this->assertSame(expected: 401, actual: $response->getStatus());
		$this->assertSame(expected: [], actual: $this->searched);
	}

	/**
	 * A search that cannot run answers 503, not an empty portal.
	 *
	 * @return void
	 */
	public function testASearchThatCannotRunIsNotAnEmptyPortal(): void {
		$response = $this->controller(modes: ['public'], params: ['_search' => 'afval'], failing: true)->search();

		$this->assertSame(expected: 503, actual: $response->getStatus());
		$this->assertSame(expected: ['error' => 'search_unavailable'], actual: $response->getData());
		$this->assertSame(expected: 'private, no-store', actual: $this->cacheControl(response: $response));
	}

	/**
	 * An answer to a caller with a bearer is never pooled.
	 *
	 * @return void
	 */
	public function testAnAnswerWithABearerIsNotPooled(): void {
		$response = $this->controller(modes: ['public'], params: ['_search' => 'afval'], bearer: 'Bearer x')->search();

		$this->assertSame(expected: 'private, no-store', actual: $this->cacheControl(response: $response));
	}

	/**
	 * Parameters that are not text or numbers are ignored.
	 *
	 * @return void
	 */
	public function testParametersThatAreNotTextOrNumbersAreIgnored(): void {
		$this->controller(modes: ['public'], params: ['_search' => ['a'], '_page' => 'twee', '_limit' => ['9']])->search();

		$this->assertSame(
			expected: [['portal' => 'open-tilburg', 'term' => '', 'page' => null, 'limit' => null, 'kind' => '', 'audience' => '', 'year' => '']],
			actual: $this->searched
		);
	}

	/**
	 * The kind facet is read from `kind` and handed to the search.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/archive/2026-11-30-portal-public-search/specs/portal-public-search/spec.md#requirement-search-results-must-carry-facets-discovered-from-the-result-set
	 */
	public function testTheKindFacetIsHandedToTheSearch(): void {
		$this->controller(modes: ['public'], params: ['_search' => 'afval', 'kind' => 'page'])->search();
		$this->controller(modes: ['public'], params: ['_search' => 'afval', 'kind' => ['page']])->search();

		$this->assertSame(expected: 'page', actual: $this->searched[0]['kind']);
		$this->assertSame(expected: '', actual: $this->searched[1]['kind'], message: 'a kind that is not text applies no facet');
	}

	/**
	 * The audience and year facets are read from `audience` and `year`.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/archive/2026-11-30-portal-public-search/specs/portal-public-search/spec.md#requirement-a-school-portals-public-news-and-documents-are-searchable-with-school-facets
	 */
	public function testTheAudienceAndYearFacetsAreHandedToTheSearch(): void {
		$this->controller(modes: ['public'], params: ['_search' => 'ouderavond', 'audience' => 'Hele school', 'year' => '2026'])->search();
		$this->controller(modes: ['public'], params: ['_search' => 'ouderavond', 'audience' => ['x'], 'year' => 2026])->search();

		$this->assertSame(expected: 'Hele school', actual: $this->searched[0]['audience']);
		$this->assertSame(expected: '2026', actual: $this->searched[0]['year']);
		$this->assertSame(expected: '', actual: $this->searched[1]['audience'], message: 'an audience that is not text applies no facet');
	}
}
