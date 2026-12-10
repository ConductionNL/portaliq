<?php

/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @category Tests
 * @package  OCA\Portaliq\Tests\Unit\Service
 * @author   Conduction Development Team <info@conduction.nl>
 * @license  EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 * @link     https://conduction.nl
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service;

use OCA\Portaliq\Kernel\Contracts\MediaLibraryReaderInterface;
use OCA\Portaliq\Kernel\Contracts\PublicNewsReaderInterface;
use OCA\Portaliq\Service\PortalSearch;
use OCA\Portaliq\Service\PortalSearchSchoolContent;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use RuntimeException;

/**
 * The public search hands visibility to OpenRegister, scopes by portal and
 * by published status as two filters of its own, reaches file text, and
 * caps what one request may ask for.
 *
 * @spec openspec/changes/archive/2026-11-30-portal-public-search/specs/portal-public-search/spec.md#requirement-an-anonymous-visitor-must-be-able-to-search-a-portals-public-content
 * @spec openspec/changes/archive/2026-11-30-portal-public-search/specs/portal-public-search/spec.md#requirement-search-must-not-return-what-the-caller-may-not-read
 */
class PortalSearchTest extends TestCase {

	/**
	 * A stand-in for OpenRegister's ObjectService that records every call.
	 *
	 * @param array<string, mixed>|null $answer What the search answers; null throws.
	 *
	 * @return object
	 */
	private function objectService(?array $answer): object {
		return new class(answer: $answer) {
			/**
			 * Every search call, with its flags.
			 *
			 * @var list<array<string, mixed>>
			 */
			public array $calls = [];

			/**
			 * The register and schema set, in order.
			 *
			 * @var list<string>
			 */
			public array $context = [];

			/**
			 * Constructor.
			 *
			 * @param array<string, mixed>|null $answer What the search answers; null throws.
			 */
			public function __construct(private readonly ?array $answer) {
			}

			/**
			 * Records the register.
			 *
			 * @param string $register The register.
			 *
			 * @return void
			 */
			public function setRegister(string $register): void {
				$this->context[] = 'register:' . $register;
			}

			/**
			 * Records the schema.
			 *
			 * @param string $schema The schema.
			 *
			 * @return void
			 */
			public function setSchema(string $schema): void {
				$this->context[] = 'schema:' . $schema;
			}

			/**
			 * Records the call and answers.
			 *
			 * @param array<string, mixed> $query         The query.
			 * @param bool                 $_rbac         Whether RBAC applies.
			 * @param bool                 $_multitenancy Whether multitenancy applies.
			 *
			 * @return array<string, mixed>
			 */
			public function searchObjectsPaginated(array $query = [], bool $_rbac = true, bool $_multitenancy = true): array {
				$this->calls[] = ['query' => $query, 'rbac' => $_rbac, 'multitenancy' => $_multitenancy];
				if ($this->answer === null) {
					throw new RuntimeException(message: 'index down');
				}

				return $this->answer;
			}
		};
	}

	/**
	 * The search, over this object service (or none).
	 *
	 * @param object|null                          $objectService The stand-in, or null for OpenRegister absent.
	 * @param list<array<string, mixed>>           $news          What the news reader shows on the website.
	 * @param array<string, array<string, string>> $media         The portal's published media items.
	 * @param array<string, string>                $mediaRoutes   Route by media id of a page that uses it.
	 *
	 * @return PortalSearch
	 */
	private function search(?object $objectService, array $news = [], array $media = [], array $mediaRoutes = []): PortalSearch {
		$container = $this->createMock(originalClassName: ContainerInterface::class);
		$container->method('get')->willReturn($objectService);
		if ($objectService === null) {
			$container = $this->createMock(originalClassName: ContainerInterface::class);
			$container->method('get')->willThrowException(new RuntimeException(message: 'no openregister'));
		}

		$newsReader = $this->createMock(originalClassName: PublicNewsReaderInterface::class);
		$newsReader->method('allFor')->willReturn($news);
		$library = $this->createMock(originalClassName: MediaLibraryReaderInterface::class);
		$library->method('items')->willReturn($media);
		$library->method('pageRoutesByItem')->willReturn($mediaRoutes);

		$logger = $this->createMock(originalClassName: LoggerInterface::class);

		return new PortalSearch(
			container: $container,
			logger: $logger,
			school: new PortalSearchSchoolContent(news: $newsReader, media: $library, logger: $logger),
		);
	}

	/**
	 * One delegation, with RBAC, multitenancy and file text on.
	 *
	 * @return void
	 */
	public function testOneDelegationWithRbacMultitenancyAndFileText(): void {
		$store = $this->objectService(answer: ['results' => [], 'total' => 0]);
		$this->search(objectService: $store)->search(portal: 'open-tilburg', term: 'afval');

		$this->assertCount(expectedCount: 1, haystack: $store->calls, message: 'one delegation to searchObjectsPaginated');
		$call = $store->calls[0];
		$this->assertTrue(condition: $call['rbac'], message: 'visibility is the RBAC of OpenRegister');
		$this->assertTrue(condition: $call['multitenancy']);
		$this->assertTrue(condition: $call['query']['_content_search'], message: 'file text is searched');
		$this->assertSame(expected: 'afval', actual: $call['query']['_search']);
	}

	/**
	 * The portal and the published status are two filters besides RBAC.
	 *
	 * @return void
	 */
	public function testPortalAndPublishedAreTwoIndependentFilters(): void {
		$store = $this->objectService(answer: ['results' => [], 'total' => 0]);
		$this->search(objectService: $store)->search(portal: 'open-tilburg', term: 'afval');

		$query = $store->calls[0]['query'];
		$this->assertSame(expected: 'open-tilburg', actual: $query['portal']);
		$this->assertSame(expected: 'published', actual: $query['status'], message: 'drafts stay out even for a caller RBAC lets read them');
	}

	/**
	 * The search stays in this app's register and its one public schema,
	 * whose own read rule is pinned here.
	 *
	 * @return void
	 */
	public function testTheSearchStaysInsideThisAppsRegisterAndItsPublicSchema(): void {
		$store = $this->objectService(answer: ['results' => [], 'total' => 0]);
		$this->search(objectService: $store)->search(portal: 'open-tilburg', term: 'afval');

		$this->assertSame(expected: ['register:portaliq', 'schema:page'], actual: $store->context);
		$this->assertArrayNotHasKey(key: '_schemas', array: $store->calls[0]['query']);
		$this->assertArrayNotHasKey(key: '_register', array: $store->calls[0]['query']);

		$register = json_decode(json: (string)file_get_contents(filename: __DIR__ . '/../../../lib/Settings/portaliq_register.json'), associative: true);
		$auth     = $register['components']['schemas'][PortalSearch::SCHEMA]['authorization'];
		$this->assertSame(
			expected: [['group' => 'public', 'crossOrganisation' => true, 'match' => ['status' => 'published']], 'portaliq-medewerkers'],
			actual: $auth['read']
		);
	}

	/**
	 * Rows become results with their route; a row without one is dropped.
	 *
	 * @return void
	 */
	public function testRowsBecomeResultsWithTheirRoute(): void {
		$store  = $this->objectService(
			answer: [
				'results' => [
					['id' => 'p1', 'title' => 'Afval', 'summary' => 'Wanneer de bak', 'route' => '/afval', 'body' => 'lang'],
					['@self' => ['id' => 'p2'], 'title' => 'Zonder route'],
				],
				'total'   => 2,
			]
		);
		$answer = $this->search(objectService: $store)->search(portal: 'open-tilburg', term: 'afval');

		$this->assertSame(
			expected: [['id' => 'p1', 'kind' => 'page', 'title' => 'Afval', 'summary' => 'Wanneer de bak', 'route' => '/afval']],
			actual: $answer['results'],
			message: 'only routed rows, and only the fields a result shows'
		);
		$this->assertSame(expected: 2, actual: $answer['total']);
		$this->assertSame(expected: 1, actual: $answer['page']);
		$this->assertSame(expected: 1, actual: $answer['pages']);
	}

	/**
	 * An entity row is serialised before it is read.
	 *
	 * @return void
	 */
	public function testAnEntityRowIsSerialised(): void {
		$entity = new class implements \JsonSerializable {
			/**
			 * The row.
			 *
			 * @return array<string, mixed>
			 */
			public function jsonSerialize(): array {
				return ['@self' => ['uuid' => 'u-1'], 'title' => 'Paspoort', 'route' => '/paspoort'];
			}
		};
		$store  = $this->objectService(answer: ['results' => [$entity], 'total' => 1]);
		$answer = $this->search(objectService: $store)->search(portal: 'p', term: 'pas');

		$this->assertSame(expected: 'u-1', actual: $answer['results'][0]['id']);
		$this->assertSame(expected: '/paspoort', actual: $answer['results'][0]['route']);
	}

	/**
	 * An unbounded request is capped, also when the store ignores the limit.
	 *
	 * @return void
	 */
	public function testAnUnboundedRequestIsCapped(): void {
		$rows = [];
		for ($i = 0; $i < 80; $i++) {
			$rows[] = ['id' => 'p' . $i, 'title' => 'T', 'route' => '/r' . $i];
		}

		$store  = $this->objectService(answer: ['results' => $rows, 'total' => 80]);
		$answer = $this->search(objectService: $store)->search(portal: 'p', term: 't', window: ['page' => 100000, 'limit' => 100000]);

		$this->assertSame(expected: PortalSearch::MAX_LIMIT, actual: $store->calls[0]['query']['_limit']);
		$this->assertSame(expected: PortalSearch::MAX_PAGE, actual: $store->calls[0]['query']['_page']);
		$this->assertCount(expectedCount: PortalSearch::MAX_LIMIT, haystack: $answer['results'], message: 'a bounded page');
	}

	/**
	 * The defaults, and the floors of page and limit.
	 *
	 * @return void
	 */
	public function testDefaultsAndFloors(): void {
		$store  = $this->objectService(answer: ['results' => [], 'total' => 0]);
		$search = $this->search(objectService: $store);
		$search->search(portal: 'p', term: 't', window: ['page' => -3, 'limit' => 0]);
		$search->search(portal: 'p', term: 't');

		$this->assertSame(expected: 1, actual: $store->calls[0]['query']['_limit']);
		$this->assertSame(expected: 1, actual: $store->calls[0]['query']['_page']);
		$this->assertSame(expected: PortalSearch::DEFAULT_LIMIT, actual: $store->calls[1]['query']['_limit']);
	}

	/**
	 * A long term is cut; an empty one lists nothing and costs no query.
	 *
	 * @return void
	 */
	public function testALongTermIsCutAndAnEmptyOneSearchesNothing(): void {
		$store  = $this->objectService(answer: ['results' => [], 'total' => 0]);
		$search = $this->search(objectService: $store);

		$empty = $search->search(portal: 'p', term: '   ');
		$this->assertSame(expected: [], actual: $empty['results']);
		$this->assertSame(expected: 0, actual: $empty['total']);
		$this->assertCount(expectedCount: 0, haystack: $store->calls, message: 'an empty term costs no query');

		$search->search(portal: 'p', term: str_repeat(string: 'a', times: 500));
		$this->assertSame(expected: PortalSearch::MAX_TERM_LENGTH, actual: mb_strlen(string: $store->calls[0]['query']['_search']));
	}

	/**
	 * A search that fails or has no OpenRegister is null, never an empty answer.
	 *
	 * @return void
	 */
	public function testAFailedOrMissingSearchIsNotAnEmptyAnswer(): void {
		$failing = $this->search(objectService: $this->objectService(answer: null));
		$this->assertNull(actual: $failing->search(portal: 'p', term: 't'), message: 'OpenRegister failing');
		$this->assertNull(actual: $this->search(objectService: null)->search(portal: 'p', term: 't'), message: 'OpenRegister absent');
	}

	/**
	 * An answer with a facet rail: one page row of each readable kind, a
	 * facetable property, and a property OpenRegister does not offer.
	 *
	 * @param int $schemaCount The count OpenRegister puts in the schema bucket.
	 * @param int $total       The total of the same answer.
	 *
	 * @return array<string, mixed>
	 */
	private function facetedAnswer(int $schemaCount, int $total): array {
		return [
			'results'   => [
				['id' => 'p1', 'title' => 'Afval', 'route' => '/afval'],
				['id' => 'p2', 'title' => 'Afvalpas', 'route' => '/afvalpas'],
			],
			'total'     => $total,
			'facets'    => [
				'@self'    => ['schema' => ['type' => 'terms', 'buckets' => [['key' => 12, 'results' => $schemaCount, 'label' => 'Page']]]],
				'locale'   => [
					'type'    => 'terms',
					'buckets' => [
						['key' => 'nl', 'results' => 2, 'label' => 'nl'],
						['key' => 'en', 'results' => 9, 'label' => 'en'],
						['key' => 'fy', 'results' => 0],
					],
				],
				'draftBody' => ['type' => 'terms', 'buckets' => [['key' => 'geheim', 'results' => 1]]],
			],
			'facetable' => ['@self' => ['schema' => []], 'object_fields' => ['locale' => ['type' => 'string']]],
		];
	}

	/**
	 * The facets are asked from OpenRegister, with RBAC and multitenancy in
	 * the query itself: OpenRegister computes facets over the query, not over
	 * the flags of the call.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/archive/2026-11-30-portal-public-search/specs/portal-public-search/spec.md#requirement-search-results-must-carry-facets-discovered-from-the-result-set
	 */
	public function testFacetsAreAskedWithRbacInTheQuery(): void {
		$store = $this->objectService(answer: ['results' => [], 'total' => 0]);
		$this->search(objectService: $store)->search(portal: 'p', term: 'afval');

		$query = $store->calls[0]['query'];
		$this->assertSame(expected: 'extend', actual: $query['_facets'], message: 'buckets for the schema and its facetable properties');
		$this->assertTrue(condition: $query['_facetable'], message: 'the available fields come from the schema');
		$this->assertTrue(condition: $query['_rbac'], message: 'the facet count runs over what the caller may read');
		$this->assertTrue(condition: $query['_multitenancy']);
	}

	/**
	 * The rail carries the kind and the facetable properties only.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/archive/2026-11-30-portal-public-search/specs/portal-public-search/spec.md#requirement-search-results-must-carry-facets-discovered-from-the-result-set
	 */
	public function testTheRailCarriesTheKindAndTheFacetableProperties(): void {
		$store  = $this->objectService(answer: $this->facetedAnswer(schemaCount: 2, total: 2));
		$answer = $this->search(objectService: $store)->search(portal: 'p', term: 'afval');

		$this->assertSame(
			expected: [
				['field' => 'kind', 'title' => 'kind', 'buckets' => [['value' => 'page', 'label' => 'page', 'count' => 2]]],
				[
					'field'   => 'locale',
					'title'   => 'locale',
					'buckets' => [['value' => 'nl', 'label' => 'nl', 'count' => 2], ['value' => 'en', 'label' => 'en', 'count' => 2]],
				],
			],
			actual: $answer['facets'],
			message: 'draftBody is not offered as facetable, so it is not shown; an empty bucket is left out'
		);
	}

	/**
	 * No facet count is larger than the number of rows the caller may read.
	 *
	 * The schema bucket says 7 while the RBAC-scoped total of the same answer
	 * is 2: the five more could only be rows the caller may not read, so the
	 * number shown is 2.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/archive/2026-11-30-portal-public-search/specs/portal-public-search/spec.md#requirement-search-results-must-carry-facets-discovered-from-the-result-set
	 */
	public function testAFacetCountNeverExceedsWhatTheCallerMayRead(): void {
		$store  = $this->objectService(answer: $this->facetedAnswer(schemaCount: 7, total: 2));
		$answer = $this->search(objectService: $store)->search(portal: 'p', term: 'afval');

		$this->assertSame(expected: 2, actual: $answer['total']);
		$this->assertSame(expected: 2, actual: $answer['facets'][0]['buckets'][0]['count'], message: 'the kind count');
		$this->assertSame(expected: 2, actual: $answer['facets'][1]['buckets'][1]['count'], message: 'the en bucket said 9');
		foreach ($answer['facets'] as $facet) {
			foreach ($facet['buckets'] as $bucket) {
				$this->assertLessThanOrEqual(expected: $answer['total'], actual: $bucket['count']);
			}
		}
	}

	/**
	 * Applying the kind facet narrows the result set; the unfiltered count is
	 * asserted in the same test.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/archive/2026-11-30-portal-public-search/specs/portal-public-search/spec.md#requirement-search-results-must-carry-facets-discovered-from-the-result-set
	 */
	public function testApplyingTheKindFacetNarrowsTheResults(): void {
		$store  = $this->objectService(answer: $this->facetedAnswer(schemaCount: 2, total: 2));
		$search = $this->search(objectService: $store);

		$all = $search->search(portal: 'p', term: 'afval');
		$this->assertSame(expected: 2, actual: $all['total'], message: 'unfiltered');
		$this->assertCount(expectedCount: 2, haystack: $all['results']);

		$pages = $search->search(portal: 'p', term: 'afval', window: ['kind' => PortalSearch::KIND]);
		$this->assertSame(expected: 2, actual: $pages['total'], message: 'every result is a page');

		$news = $search->search(portal: 'p', term: 'afval', window: ['kind' => 'newsItem']);
		$this->assertSame(expected: 0, actual: $news['total'], message: 'a kind this search does not hold narrows to nothing');
		$this->assertSame(expected: [], actual: $news['results']);
		$this->assertSame(expected: [], actual: $news['facets']);
		$this->assertCount(expectedCount: 2, haystack: $store->calls, message: 'and costs no query');
	}

	/**
	 * An answer without facets, or with malformed ones, carries an empty rail.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/archive/2026-11-30-portal-public-search/specs/portal-public-search/spec.md#requirement-search-results-must-carry-facets-discovered-from-the-result-set
	 */
	public function testAnAnswerWithoutFacetsCarriesAnEmptyRail(): void {
		$bare      = $this->search(objectService: $this->objectService(answer: ['results' => [], 'total' => 0]))->search(portal: 'p', term: 't');
		$broken    = [
			'results'   => [],
			'total'     => 3,
			'facets'    => ['@self' => ['schema' => 'x'], 'locale' => ['buckets' => [['key' => ['nl'], 'results' => 1]]]],
			'facetable' => ['object_fields' => 'x'],
		];
		$malformed = $this->search(objectService: $this->objectService(answer: $broken))->search(portal: 'p', term: 't');

		$this->assertSame(expected: [], actual: $bare['facets']);
		$this->assertSame(expected: [], actual: $malformed['facets']);
	}

	/**
	 * A hit in a file's text is the owning page, named with the file it came from.
	 *
	 * The store answers the chunk owner as OpenRegister's content search does:
	 * the object row, with the matched file in `@self`. The result is that
	 * page with its route; the file's id, an archive member path and any
	 * chunk-shaped field stay out of the answer.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/archive/2026-11-30-portal-public-search/specs/portal-public-search/spec.md#requirement-search-must-reach-text-extracted-from-attached-files
	 */
	public function testAFileHitIsTheOwningPageNamedWithItsFile(): void {
		$store  = $this->objectService(
			answer: [
				'results' => [
					[
						'@self'        => ['uuid' => 'p-9', 'matchedFile' => 'afvalkalender-2027.pdf', 'matchedFileId' => 812, 'matchedMember' => 'bijlage/a.txt'],
						'title'        => 'Afvalkalender',
						'summary'      => 'De ophaaldagen',
						'route'        => '/afval/kalender',
						'text_content' => 'gft op dinsdag',
						'score'        => 4.2,
					],
				],
				'total'   => 1,
			]
		);
		$answer = $this->search(objectService: $store)->search(portal: 'open-tilburg', term: 'dinsdag');

		$this->assertSame(
			expected: [
				[
					'id'          => 'p-9',
					'kind'        => 'page',
					'title'       => 'Afvalkalender',
					'summary'     => 'De ophaaldagen',
					'route'       => '/afval/kalender',
					'matchedFile' => 'afvalkalender-2027.pdf',
				],
			],
			actual: $answer['results'],
			message: 'the owning object with its route and the file name only'
		);
	}

	/**
	 * A file hit without an owner route is never answered as a naked chunk.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/archive/2026-11-30-portal-public-search/specs/portal-public-search/spec.md#requirement-search-must-reach-text-extracted-from-attached-files
	 */
	public function testAFileHitWithoutARouteIsNotAnswered(): void {
		$store  = $this->objectService(
			answer: [
				'results' => [
					['@self' => ['uuid' => 'c-1', 'matchedFile' => 'los.pdf'], 'text_content' => 'alleen tekst'],
				],
				'total'   => 1,
			]
		);
		$answer = $this->search(objectService: $store)->search(portal: 'open-tilburg', term: 'tekst');

		$this->assertSame(expected: [], actual: $answer['results']);
	}

	/**
	 * The matched file is named by its base name, and an empty or odd one is left out.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/archive/2026-11-30-portal-public-search/specs/portal-public-search/spec.md#requirement-search-must-reach-text-extracted-from-attached-files
	 */
	public function testTheMatchedFileIsItsBaseNameOnly(): void {
		$store  = $this->objectService(
			answer: [
				'results' => [
					['@self' => ['id' => 'a', 'matchedFile' => 'Open Registers/portaliq/page/a/gids.pdf'], 'route' => '/a'],
					['@self' => ['id' => 'b', 'matchedFile' => 'C:\\docs\\b.odt'], 'route' => '/b'],
					['@self' => ['id' => 'c', 'matchedFile' => '   '], 'route' => '/c'],
					['@self' => ['id' => 'd', 'matchedFile' => ['naam' => 'x']], 'route' => '/d'],
					['@self' => ['id' => 'e', 'matchedFile' => str_repeat('n', 400) . '.pdf'], 'route' => '/e'],
				],
				'total'   => 5,
			]
		);
		$results = $this->search(objectService: $store)->search(portal: 'p', term: 'gids')['results'];

		$this->assertSame(expected: 'gids.pdf', actual: $results[0]['matchedFile']);
		$this->assertSame(expected: 'b.odt', actual: $results[1]['matchedFile']);
		$this->assertArrayNotHasKey(key: 'matchedFile', array: $results[2]);
		$this->assertArrayNotHasKey(key: 'matchedFile', array: $results[3]);
		$this->assertSame(expected: PortalSearch::MAX_FILE_NAME_LENGTH, actual: mb_strlen($results[4]['matchedFile']));
	}

	/**
	 * A file on a page the caller may not read is OpenRegister's to drop.
	 *
	 * The content search runs inside the same RBAC-scoped delegation as the
	 * field search: OpenRegister resolves a chunk to its owner with RBAC on,
	 * so an owner the caller may not read never reaches the answer, and
	 * portaliq adds no file-level rule that could disagree with it.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/archive/2026-11-30-portal-public-search/specs/portal-public-search/spec.md#requirement-search-must-reach-text-extracted-from-attached-files
	 */
	public function testAFileOnAnUnreadablePageContributesNoHit(): void {
		$store  = $this->objectService(answer: ['results' => [], 'total' => 0]);
		$answer = $this->search(objectService: $store)->search(portal: 'open-tilburg', term: 'verborgen');

		$call = $store->calls[0];
		$this->assertTrue(condition: $call['query']['_content_search']);
		$this->assertTrue(condition: $call['rbac'], message: 'chunk owners resolve under RBAC');
		$this->assertTrue(condition: $call['query']['_rbac'], message: 'and the query says so itself');
		$this->assertSame(expected: 'published', actual: $call['query']['status'], message: 'a draft owner stays out too');
		$this->assertSame(expected: [], actual: $answer['results']);
		$this->assertSame(expected: 0, actual: $answer['total']);
	}
	/**
	 * De Wilgenboom's public news and the school guide, as the website's
	 * readers show them (task 6): the news item for the whole school, and the
	 * guide used on the school's "Over ons" page.
	 *
	 * @return array{news: list<array<string, mixed>>, media: array<string, array<string, string>>, routes: array<string, string>}
	 */
	private function wilgenboom(): array {
		return [
			'news'   => [
				[
					'id'            => 'n1',
					'title'         => 'Zo werkt de ouderavond dit jaar',
					'intro'         => 'Op 12 november spreekt u de leerkracht tien minuten.',
					'publishedAt'   => '2026-10-02T08:00:00+00:00',
					'audienceLabel' => 'Hele school',
				],
				[
					'id'            => 'n2',
					'title'         => 'Schoolreisje groep 3',
					'intro'         => 'We gaan naar de kinderboerderij.',
					'publishedAt'   => '2025-06-01T08:00:00+00:00',
					'audienceLabel' => 'Groep 3',
				],
			],
			'media'  => [
				'm1' => ['id' => 'm1', 'title' => 'Schoolgids 2026-2027', 'alt' => 'Alles over de ouderavond en de vakanties', 'kind' => 'file'],
				'm2' => ['id' => 'm2', 'title' => 'Ouderavond rooster (los)', 'alt' => '', 'kind' => 'file'],
			],
			// Used on no published page, m2 has no route and stays out.
			'routes' => ['m1' => '/over-ons'],
		];
	}

	/**
	 * "ouderavond" finds the news item with its audience and date, and the
	 * school guide, each with its own kind; the facet counts them.
	 *
	 * @return void
	 */
	public function testSchoolNewsAndGuideAreFoundWithTheirFacets(): void {
		$set    = $this->wilgenboom();
		$or     = $this->objectService(answer: ['results' => [], 'total' => 0]);
		$answer = $this->search(objectService: $or, news: $set['news'], media: $set['media'], mediaRoutes: $set['routes'])
			->search(portal: 'wilgenboom', term: 'Ouderavond');

		$this->assertSame(
			expected: [
				[
					'id'       => 'n1',
					'kind'     => 'news',
					'title'    => 'Zo werkt de ouderavond dit jaar',
					'summary'  => 'Op 12 november spreekt u de leerkracht tien minuten.',
					'route'    => '/nieuws/n1',
					'date'     => '2026-10-02T08:00:00+00:00',
					'year'     => '2026',
					'audience' => 'Hele school',
				],
				[
					'id'      => 'm1',
					'kind'    => 'document',
					'title'   => 'Schoolgids 2026-2027',
					'summary' => 'Alles over de ouderavond en de vakanties',
					'route'   => '/over-ons',
					'type'    => 'file',
				],
			],
			actual: $answer['results'],
		);
		$this->assertSame(expected: 2, actual: $answer['total']);
		$this->assertSame(
			expected: [
				['field' => 'kind', 'title' => 'kind', 'buckets' => [
					['value' => 'news', 'label' => 'news', 'count' => 1],
					['value' => 'document', 'label' => 'document', 'count' => 1],
				]],
				['field' => 'audience', 'title' => 'audience', 'buckets' => [['value' => 'Hele school', 'label' => 'Hele school', 'count' => 1]]],
				['field' => 'year', 'title' => 'year', 'buckets' => [['value' => '2026', 'label' => '2026', 'count' => 1]]],
			],
			actual: $answer['facets'],
		);
		$this->assertSame(expected: 1, actual: count($or->calls), message: 'still one OpenRegister delegation, for the pages');
	}

	/**
	 * A group letter the website does not show (not public) is never
	 * returned nor counted: only the news reader's public rows are read.
	 *
	 * @return void
	 */
	public function testAGroupLetterStaysOutOfResultsAndFacets(): void {
		// The reader's public rule already left the groep 7 letter out: the
		// Search adds nothing of its own around it.
		$set    = $this->wilgenboom();
		$answer = $this->search(objectService: $this->objectService(answer: ['results' => [], 'total' => 0]), news: $set['news'])
			->search(portal: 'wilgenboom', term: 'groep 7 ouderavond');

		$this->assertSame(expected: [], actual: $answer['results']);
		$this->assertSame(expected: 0, actual: $answer['total']);
		$this->assertSame(expected: [], actual: $answer['facets'], message: 'no facet counts a row the visitor cannot see');
	}

	/**
	 * Applying audience or year narrows to the news that carry it and
	 * leaves the pages out; the rail keeps the unfiltered counts.
	 *
	 * @return void
	 */
	public function testAudienceAndYearNarrowAndKeepTheRail(): void {
		$set  = $this->wilgenboom();
		$page = ['@self' => ['id' => 'p1', 'schema' => 'page'], 'title' => 'De ouderavond', 'route' => '/ouderavond'];
		$or   = $this->objectService(answer: [
			'results' => [$page],
			'total'   => 1,
			'facets'  => ['@self' => ['schema' => ['buckets' => [['key' => '9', 'results' => 1]]]]],
		]);
		$news = [$set['news'][0], array_merge($set['news'][1], ['title' => 'Ouderavond groep 3'])];

		$search = $this->search(objectService: $or, news: $news, media: $set['media'], mediaRoutes: $set['routes']);
		$all    = $search->search(portal: 'wilgenboom', term: 'ouderavond');
		$this->assertSame(expected: 4, actual: $all['total'], message: 'page, two news items and the guide');
		$this->assertSame(
			expected: ['page', 'news', 'news', 'document'],
			actual: array_column($all['results'], 'kind'),
			message: 'pages first, then news newest first, then documents',
		);

		$school = $search->search(portal: 'wilgenboom', term: 'ouderavond', window: ['audience' => 'Hele school']);
		$this->assertSame(expected: ['n1'], actual: array_column($school['results'], 'id'));
		$this->assertSame(expected: 1, actual: $school['total']);
		$this->assertSame(expected: $all['facets'], actual: $school['facets'], message: 'the rail counts before the applied facet');

		$year = $search->search(portal: 'wilgenboom', term: 'ouderavond', window: ['year' => '2025']);
		$this->assertSame(expected: ['n2'], actual: array_column($year['results'], 'id'));

		$documents = $search->search(portal: 'wilgenboom', term: 'ouderavond', window: ['kind' => PortalSearch::KIND_DOCUMENT]);
		$this->assertSame(expected: ['m1'], actual: array_column($documents['results'], 'id'));

		$pages = $search->search(portal: 'wilgenboom', term: 'ouderavond', window: ['kind' => PortalSearch::KIND]);
		$this->assertSame(expected: ['p1'], actual: array_column($pages['results'], 'id'));
		$this->assertSame(expected: 1, actual: $pages['total']);
	}

	/**
	 * News and documents follow the pages over the pages of the answer.
	 *
	 * @return void
	 */
	public function testNewsFollowThePagesAcrossPagination(): void {
		$set = $this->wilgenboom();
		// OpenRegister holds 3 pages; at a limit of 2, page 2 has the third
		// page and the first news item, page 3 the guide.
		$second = $this->search(
			objectService: $this->objectService(answer: ['results' => [['id' => 'p3', 'title' => 'Ouderavond 3', 'route' => '/c']], 'total' => 3]),
			news: [$set['news'][0]],
			media: $set['media'],
			mediaRoutes: $set['routes'],
		)->search(portal: 'wilgenboom', term: 'ouderavond', window: ['page' => 2, 'limit' => 2]);
		$this->assertSame(expected: ['p3', 'n1'], actual: array_column($second['results'], 'id'));
		$this->assertSame(expected: 5, actual: $second['total']);
		$this->assertSame(expected: 3, actual: $second['pages']);

		$third = $this->search(
			objectService: $this->objectService(answer: ['results' => [], 'total' => 3]),
			news: [$set['news'][0]],
			media: $set['media'],
			mediaRoutes: $set['routes'],
		)->search(portal: 'wilgenboom', term: 'ouderavond', window: ['page' => 3, 'limit' => 2]);
		$this->assertSame(expected: ['m1'], actual: array_column($third['results'], 'id'));
	}

	/**
	 * A term with no words finds no school content and reads nothing.
	 *
	 * @return void
	 */
	public function testABlankTermFindsNoSchoolContent(): void {
		$news = $this->createMock(originalClassName: PublicNewsReaderInterface::class);
		$news->expects($this->never())->method('allFor');
		$school = new PortalSearchSchoolContent(
			news: $news,
			media: $this->createMock(originalClassName: MediaLibraryReaderInterface::class),
			logger: $this->createMock(originalClassName: LoggerInterface::class),
		);

		$this->assertSame(expected: [], actual: $school->results(portal: 'p', term: " \t "));
	}

	/**
	 * A failing news or media read leaves the page search standing.
	 *
	 * @return void
	 */
	public function testAFailingNewsReadKeepsThePages(): void {
		$container = $this->createMock(originalClassName: ContainerInterface::class);
		$pages = $this->objectService(answer: ['results' => [['id' => 'p1', 'title' => 'Ouderavond', 'route' => '/o']], 'total' => 1]);
		$container->method('get')->willReturn($pages);
		$news = $this->createMock(originalClassName: PublicNewsReaderInterface::class);
		$news->method('allFor')->willThrowException(new RuntimeException(message: 'down'));
		$logger = $this->createMock(originalClassName: LoggerInterface::class);
		$school = new PortalSearchSchoolContent(
			news: $news,
			media: $this->createMock(originalClassName: MediaLibraryReaderInterface::class),
			logger: $logger,
		);
		$search = new PortalSearch(container: $container, logger: $logger, school: $school);

		$answer = $search->search(portal: 'p', term: 'ouderavond');
		$this->assertSame(expected: ['p1'], actual: array_column($answer['results'], 'id'));
	}

	/**
	 * A store that answers no list is not an answer, and malformed rows,
	 * facets and buckets are left out one by one.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/archive/2026-11-30-portal-public-search/specs/portal-public-search/spec.md#requirement-search-results-must-carry-facets-discovered-from-the-result-set
	 */
	public function testMalformedAnswersRowsAndFacetsAreLeftOut(): void {
		$noList = new class {
			public function setRegister(string $register): void {
			}

			public function setSchema(string $schema): void {
			}

			public function searchObjectsPaginated(array $query = [], bool $_rbac = true, bool $_multitenancy = true): ?array {
				return null;
			}
		};
		$this->assertNull(actual: $this->search(objectService: $noList)->search(portal: 'p', term: 't'), message: 'no list answered');

		$answer = [
			'results'   => [5, ['title' => 'Afval', 'route' => '/afval', '@self' => 'x']],
			'total'     => 1,
			'facets'    => [
				'@self'  => ['schema' => ['buckets' => ['junk', ['key' => ['x'], 'results' => 1], ['key' => 12, 'results' => 1, 'label' => 'Page']]]],
				'locale' => ['buckets' => 'x'],
				'year'   => ['buckets' => [['key' => '2025', 'results' => 0]]],
			],
			'facetable' => ['object_fields' => ['locale' => [], 'year' => [], 'missing' => []]],
		];
		$result = $this->search(objectService: $this->objectService(answer: $answer))->search(portal: 'p', term: 't');

		$this->assertSame(
			expected: [['id' => '', 'kind' => 'page', 'title' => 'Afval', 'summary' => '', 'route' => '/afval']],
			actual: $result['results'],
			message: 'the scalar row is dropped; a row with a broken @self has no id from it'
		);
		$this->assertSame(
			expected: [['field' => 'kind', 'title' => 'kind', 'buckets' => [['value' => 'page', 'label' => 'page', 'count' => 1]]]],
			actual: $result['facets'],
			message: 'only the well-formed kind bucket survives; locale, year and missing carry no rail'
		);
	}
}
