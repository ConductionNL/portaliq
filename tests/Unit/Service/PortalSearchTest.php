<?php

/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service;

use OCA\Portaliq\Service\PortalSearch;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use RuntimeException;

/**
 * The public search hands visibility to OpenRegister, scopes by portal and
 * by published status as two filters of its own, reaches file text, and
 * caps what one request may ask for.
 *
 * @spec openspec/changes/portal-public-search/specs/portal-public-search/spec.md#requirement-an-anonymous-visitor-must-be-able-to-search-a-portals-public-content
 * @spec openspec/changes/portal-public-search/specs/portal-public-search/spec.md#requirement-search-must-not-return-what-the-caller-may-not-read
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
		return new class($answer) {
			/** @var list<array<string, mixed>> */
			public array $calls = [];

			/** @var list<string> */
			public array $context = [];

			/**
			 * @param array<string, mixed>|null $answer
			 */
			public function __construct(private readonly ?array $answer) {
			}

			public function setRegister(string $register): void {
				$this->context[] = 'register:' . $register;
			}

			public function setSchema(string $schema): void {
				$this->context[] = 'schema:' . $schema;
			}

			/**
			 * @param array<string, mixed> $query
			 *
			 * @return array<string, mixed>
			 */
			public function searchObjectsPaginated(array $query = [], bool $_rbac = true, bool $_multitenancy = true): array {
				$this->calls[] = ['query' => $query, 'rbac' => $_rbac, 'multitenancy' => $_multitenancy];
				if ($this->answer === null) {
					throw new RuntimeException('index down');
				}

				return $this->answer;
			}
		};
	}

	/**
	 * The search, over this object service (or none).
	 *
	 * @param object|null $objectService The stand-in, or null for OpenRegister absent.
	 *
	 * @return PortalSearch
	 */
	private function search(?object $objectService): PortalSearch {
		$container = $this->createMock(ContainerInterface::class);
		if ($objectService === null) {
			$container->method('get')->willThrowException(new RuntimeException('no openregister'));
		} else {
			$container->method('get')->willReturn($objectService);
		}

		return new PortalSearch($container, $this->createMock(LoggerInterface::class));
	}

	public function testOneDelegationWithRbacMultitenancyAndFileText(): void {
		$or = $this->objectService(['results' => [], 'total' => 0]);
		$this->search($or)->search(portal: 'open-tilburg', term: 'afval');

		$this->assertCount(1, $or->calls, 'one delegation to searchObjectsPaginated');
		$call = $or->calls[0];
		$this->assertTrue($call['rbac'], 'visibility is OpenRegister\'s RBAC');
		$this->assertTrue($call['multitenancy']);
		$this->assertTrue($call['query']['_content_search'], 'file text is searched');
		$this->assertSame('afval', $call['query']['_search']);
	}

	public function testPortalAndPublishedAreTwoIndependentFilters(): void {
		$or = $this->objectService(['results' => [], 'total' => 0]);
		$this->search($or)->search(portal: 'open-tilburg', term: 'afval');

		$query = $or->calls[0]['query'];
		$this->assertSame('open-tilburg', $query['portal']);
		$this->assertSame('published', $query['status'], 'drafts stay out even for a caller RBAC lets read them');
	}

	public function testTheSearchStaysInsideThisAppsRegisterAndItsPublicSchema(): void {
		// The one schema searched declares its own authorization block, so
		// the search never reaches a schema left to OpenRegister's default.
		$or = $this->objectService(['results' => [], 'total' => 0]);
		$this->search($or)->search(portal: 'open-tilburg', term: 'afval');

		$this->assertSame(['register:portaliq', 'schema:page'], $or->context);
		$this->assertArrayNotHasKey('_schemas', $or->calls[0]['query']);
		$this->assertArrayNotHasKey('_register', $or->calls[0]['query']);

		$register = json_decode((string)file_get_contents(__DIR__ . '/../../../lib/Settings/portaliq_register.json'), true);
		$auth     = $register['components']['schemas'][PortalSearch::SCHEMA]['authorization'];
		$this->assertSame([['group' => 'public', 'match' => ['status' => 'published']], 'portaliq-medewerkers'], $auth['read']);
	}

	public function testRowsBecomeResultsWithTheirRoute(): void {
		$or = $this->objectService([
			'results' => [
				['id' => 'p1', 'title' => 'Afval', 'summary' => 'Wanneer de bak', 'route' => '/afval', 'body' => 'lang'],
				['@self' => ['id' => 'p2'], 'title' => 'Zonder route'],
			],
			'total' => 2,
		]);
		$answer = $this->search($or)->search(portal: 'open-tilburg', term: 'afval');

		$this->assertSame(
			[['id' => 'p1', 'kind' => 'page', 'title' => 'Afval', 'summary' => 'Wanneer de bak', 'route' => '/afval']],
			$answer['results'],
			'only routed rows, and only the fields a result shows'
		);
		$this->assertSame(2, $answer['total']);
		$this->assertSame(1, $answer['page']);
		$this->assertSame(1, $answer['pages']);
	}

	public function testAnEntityRowIsSerialised(): void {
		$entity = new class implements \JsonSerializable {
			public function jsonSerialize(): array {
				return ['@self' => ['uuid' => 'u-1'], 'title' => 'Paspoort', 'route' => '/paspoort'];
			}
		};
		$answer = $this->search($this->objectService(['results' => [$entity], 'total' => 1]))->search(portal: 'p', term: 'pas');

		$this->assertSame('u-1', $answer['results'][0]['id']);
		$this->assertSame('/paspoort', $answer['results'][0]['route']);
	}

	public function testAnUnboundedRequestIsCapped(): void {
		$rows = [];
		for ($i = 0; $i < 80; $i++) {
			$rows[] = ['id' => 'p' . $i, 'title' => 'T', 'route' => '/r' . $i];
		}

		$or     = $this->objectService(['results' => $rows, 'total' => 80]);
		$answer = $this->search($or)->search(portal: 'p', term: 't', page: 100000, limit: 100000);

		$this->assertSame(PortalSearch::MAX_LIMIT, $or->calls[0]['query']['_limit']);
		$this->assertSame(PortalSearch::MAX_PAGE, $or->calls[0]['query']['_page']);
		$this->assertCount(PortalSearch::MAX_LIMIT, $answer['results'], 'a store that ignores the limit still answers a bounded page');
	}

	public function testDefaultsAndFloors(): void {
		$or = $this->objectService(['results' => [], 'total' => 0]);
		$this->search($or)->search(portal: 'p', term: 't', page: -3, limit: 0);
		$this->search($or)->search(portal: 'p', term: 't');

		$this->assertSame(1, $or->calls[0]['query']['_limit']);
		$this->assertSame(1, $or->calls[0]['query']['_page']);
		$this->assertSame(PortalSearch::DEFAULT_LIMIT, $or->calls[1]['query']['_limit']);
	}

	public function testALongTermIsCutAndAnEmptyOneSearchesNothing(): void {
		$or = $this->objectService(['results' => [], 'total' => 0]);
		$search = $this->search($or);

		$empty = $search->search(portal: 'p', term: "   ");
		$this->assertSame([], $empty['results']);
		$this->assertSame(0, $empty['total']);
		$this->assertCount(0, $or->calls, 'an empty term costs no query and lists nothing');

		$search->search(portal: 'p', term: str_repeat('a', 500));
		$this->assertSame(PortalSearch::MAX_TERM_LENGTH, mb_strlen($or->calls[0]['query']['_search']));
	}

	public function testAFailedOrMissingSearchIsNotAnEmptyAnswer(): void {
		$this->assertNull($this->search($this->objectService(null))->search(portal: 'p', term: 't'), 'OpenRegister failing');
		$this->assertNull($this->search(null)->search(portal: 'p', term: 't'), 'OpenRegister absent');
	}
}
