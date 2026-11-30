<?php

/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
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
use OCP\IUserSession;
use PHPUnit\Framework\TestCase;

/**
 * The search route: the shared 404, the content gate, 503 for a search that
 * cannot run, and a public cache only for an anonymous visitor.
 *
 * @spec openspec/changes/portal-public-search/specs/portal-public-search/spec.md#requirement-an-anonymous-visitor-must-be-able-to-search-a-portals-public-content
 * @spec openspec/changes/portal-public-search/specs/portal-public-search/spec.md#requirement-the-search-endpoint-must-be-publicly-cacheable-and-rate-limited
 */
class ContentSearchControllerTest extends TestCase {

	/** @var list<array<string, mixed>> */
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
		$request = $this->createMock(IRequest::class);
		$request->method('getHeader')->willReturnCallback(static fn (string $name): string => ($name === 'Authorization') ? $bearer : '');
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
		$resolver = $this->createMock(PortalResolver::class);
		$resolver->method('resolve')->willReturn(
			($modes === null) ? null : ['slug' => 'open-tilburg', 'authentication' => ['modes' => $modes]]
		);

		return $resolver;
	}

	/**
	 * A controller over a portal with these modes.
	 *
	 * @param array<int, string>|null $modes    The portal's modes; null for no portal.
	 * @param array<string, mixed>    $params   The query parameters.
	 * @param bool                    $failing  Whether the search cannot run.
	 * @param bool                    $loggedIn Whether a Nextcloud user is signed in.
	 * @param string                  $bearer   The Authorization header.
	 *
	 * @return ContentSearchController
	 */
	private function controller(?array $modes, array $params = [], bool $failing = false, bool $loggedIn = false, string $bearer = ''): ContentSearchController {
		$session = $this->createMock(BearerSessionResolver::class);
		$session->method('resolveFromBearer')->willReturn(null);

		$search = $this->createMock(PortalSearch::class);
		$search->method('search')->willReturnCallback(
			function (string $portal, string $term, ?int $page = null, ?int $limit = null) use ($failing): ?array {
				$this->searched[] = ['portal' => $portal, 'term' => $term, 'page' => $page, 'limit' => $limit];
				if ($failing === true) {
					return null;
				}

				return ['results' => [['id' => 'p1', 'kind' => 'page', 'title' => 'Afval', 'summary' => '', 'route' => '/afval']], 'total' => 1, 'page' => 1, 'pages' => 1, 'limit' => 20];
			}
		);

		$user = $this->createMock(IUserSession::class);
		$user->method('isLoggedIn')->willReturn($loggedIn);

		return new ContentSearchController('portaliq', $this->request(params: $params, bearer: $bearer), $this->resolver(modes: $modes), $session, $search, $user);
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

	public function testAnAnonymousSearchIsAnsweredAndCacheable(): void {
		$response = $this->controller(['public'], ['_search' => 'afval', '_page' => '2', '_limit' => '5'])->search();

		$this->assertSame(200, $response->getStatus());
		$this->assertSame('/afval', $response->getData()['results'][0]['route']);
		$this->assertSame('public, max-age=300, must-revalidate', $this->cacheControl($response));
		$this->assertSame([['portal' => 'open-tilburg', 'term' => 'afval', 'page' => 2, 'limit' => 5]], $this->searched);
	}

	public function testAnUnresolvedPortalAnswersTheShared404(): void {
		$searched = $this->controller(null, ['_search' => 'afval'])->search(portal: 'nobody');

		$news = $this->createMock(PublicNewsReader::class);
		$session = $this->createMock(BearerSessionResolver::class);
		$other = (new ContentNewsController('portaliq', $this->request(), $this->resolver(modes: null), $session, $news))->index();

		$this->assertSame(404, $searched->getStatus());
		$this->assertSame($other->getData(), $searched->getData(), 'byte-identical to every other content miss');
		$this->assertSame('private, no-store', $this->cacheControl($searched));
		$this->assertSame([], $this->searched, 'no search runs for a host no portal claims');
	}

	public function testASignedInPortalRefusesAnAnonymousSearch(): void {
		$response = $this->controller(['digid'], ['_search' => 'afval'])->search();

		$this->assertSame(401, $response->getStatus());
		$this->assertSame([], $this->searched);
	}

	public function testASearchThatCannotRunIsNotAnEmptyPortal(): void {
		$response = $this->controller(['public'], ['_search' => 'afval'], failing: true)->search();

		$this->assertSame(503, $response->getStatus());
		$this->assertSame(['error' => 'search_unavailable'], $response->getData());
		$this->assertSame('private, no-store', $this->cacheControl($response));
	}

	public function testAnEditorsAnswerIsNeverPooled(): void {
		$response = $this->controller(['public'], ['_search' => 'afval'], loggedIn: true)->search();

		$this->assertSame(200, $response->getStatus());
		$this->assertSame('private, no-store', $this->cacheControl($response));
	}

	public function testAVisitorWithABearerIsNotPooledEither(): void {
		$response = $this->controller(['public'], ['_search' => 'afval'], bearer: 'Bearer x')->search();

		$this->assertSame('private, no-store', $this->cacheControl($response));
	}

	public function testParametersThatAreNotTextOrNumbersAreIgnored(): void {
		$this->controller(['public'], ['_search' => ['a'], '_page' => 'twee', '_limit' => ['9']])->search();

		$this->assertSame([['portal' => 'open-tilburg', 'term' => '', 'page' => null, 'limit' => null]], $this->searched);
	}
}
