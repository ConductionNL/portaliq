<?php

/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Controller;

use OCA\Portaliq\Controller\SearchSuggestController;
use OCA\Portaliq\Service\PortalResolver;
use OCA\Portaliq\Service\Search\AnonymousPublicationSearch;
use OCA\Portaliq\Service\Search\SpellingSuggester;
use OCA\Portaliq\Service\Search\SuggestionWordList;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\JSONResponse;
use OCP\AppFramework\Http\Attribute\AnonRateLimit;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\Attribute\PublicPage;
use OCP\IRequest;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

/**
 * search-sort-by-relevance REQ-SSR-005: the public suggest route.
 *
 * @spec openspec/changes/archive/2026-11-30-search-sort-by-relevance/tasks.md#t09
 */
class SearchSuggestControllerTest extends TestCase {

	/**
	 * The slug the resolver was asked for.
	 *
	 * @var list<string|null>
	 */
	private array $asked = [];

	/** The term the request answers for `q`. */
	private string $term = '';

	/**
	 * A controller over a real suggester, a word list and a search double.
	 *
	 * @param array<string, mixed>|null $site   The resolved portal.
	 * @param array<string, int>        $totals Total per searched term.
	 *
	 * @return SearchSuggestController
	 */
	private function controller(?array $site, array $totals=['hondenbelasting' => 3]): SearchSuggestController {
		$portals = $this->createMock(PortalResolver::class);
		$portals->method('resolve')->willReturnCallback(
			function (IRequest $request, ?string $portalSlug=null) use ($site): ?array {
				$this->asked[] = $portalSlug;
				return $site;
			}
		);

		$words = $this->createMock(SuggestionWordList::class);
		$words->method('load')->willReturn(['hondenbelasting' => 2]);
		$search = $this->createMock(AnonymousPublicationSearch::class);
		$search->method('search')->willReturnCallback(
			static fn (string $term, int $page=1, int $limit=100): array => ['results' => [], 'total' => ($totals[$term] ?? 0)]
		);

		return new SearchSuggestController(
			$this->requestWithTerm(),
			$portals,
			new SpellingSuggester($words, $search)
		);
	}

	/**
	 * Ask the controller for a term: the term travels as the `q` query parameter.
	 *
	 * @param SearchSuggestController $controller The controller under test.
	 * @param string                  $term       The term searched for.
	 * @param string                  $portal     The portal slug.
	 *
	 * @return JSONResponse
	 */
	private function suggestFor(SearchSuggestController $controller, string $term, string $portal=''): JSONResponse {
		$this->term = $term;
		return $controller->suggest(portal: $portal);
	}

	/**
	 * A request that answers the `q` parameter with the current term.
	 *
	 * @return IRequest
	 */
	private function requestWithTerm(): IRequest {
		$request = $this->createMock(IRequest::class);
		$request->method('getParam')->willReturnCallback(fn (): string => $this->term);
		return $request;
	}

	public function testTheRouteAnswersSuggestionAndCount(): void {
		$response = $this->suggestFor(controller: $this->controller(site: ['slug' => 'zuiddrecht']), term: 'hondenbelasing', portal: 'zuiddrecht');

		$this->assertSame(Http::STATUS_OK, $response->getStatus());
		$this->assertSame(['suggestion' => 'hondenbelasting', 'results' => 3], $response->getData());
		$this->assertSame(['zuiddrecht'], $this->asked);
	}

	public function testACorrectionThatFindsNothingAnswersNull(): void {
		$response = $this->suggestFor(controller: $this->controller(site: ['slug' => 'zuiddrecht'], totals: []), term: 'hondenbelasing', portal: 'zuiddrecht');

		$this->assertSame(['suggestion' => null, 'results' => 0], $response->getData());
	}

	public function testAnUnknownPortalIsNotFound(): void {
		$response = $this->suggestFor(controller: $this->controller(site: null), term: 'hondenbelasing', portal: 'nergens');

		$this->assertSame(Http::STATUS_NOT_FOUND, $response->getStatus());
		$this->assertSame(['suggestion' => null, 'results' => 0], $response->getData());
	}

	public function testAnEmptyPortalLetsTheHostDecide(): void {
		$this->suggestFor(controller: $this->controller(site: ['slug' => 'zuiddrecht']), term: 'hondenbelasing');

		$this->assertSame([null], $this->asked);
	}

	public function testAnEmptyOrOverlongTermAnswersNull(): void {
		$controller = $this->controller(site: ['slug' => 'zuiddrecht']);

		$this->assertSame(['suggestion' => null, 'results' => 0], $this->suggestFor(controller: $controller, term: '  ', portal: 'zuiddrecht')->getData());
		$this->assertSame(['suggestion' => null, 'results' => 0], $this->suggestFor(controller: $controller, term: str_repeat('a', 201), portal: 'zuiddrecht')->getData());
	}

	public function testAFailingSuggesterAnswersNullRatherThanFailing(): void {
		$portals = $this->createMock(PortalResolver::class);
		$portals->method('resolve')->willReturn(['slug' => 'zuiddrecht']);
		$words = $this->createMock(SuggestionWordList::class);
		$words->method('load')->willThrowException(new \RuntimeException('index down'));
		$search = $this->createMock(AnonymousPublicationSearch::class);
		$search->method('search')->willThrowException(new \RuntimeException('index down'));

		$controller = new SearchSuggestController(
			$this->requestWithTerm(),
			$portals,
			new SpellingSuggester($words, $search)
		);
		$response = $this->suggestFor(controller: $controller, term: 'hondenbelasing', portal: 'zuiddrecht');

		$this->assertSame(Http::STATUS_OK, $response->getStatus());
		$this->assertSame(['suggestion' => null, 'results' => 0], $response->getData());
	}

	public function testTheRouteIsPublicAndRateLimited(): void {
		$method = new ReflectionMethod(SearchSuggestController::class, 'suggest');

		$this->assertCount(1, $method->getAttributes(PublicPage::class));
		$this->assertCount(1, $method->getAttributes(NoCSRFRequired::class));
		$limits = $method->getAttributes(AnonRateLimit::class);
		$this->assertCount(1, $limits);
		$this->assertSame(['limit' => 30, 'period' => 60], $limits[0]->getArguments());
	}
}
