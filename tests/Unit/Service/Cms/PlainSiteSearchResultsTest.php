<?php

/**
 * PlainSiteSearchResults: the merged result list of the plain site search.
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Service\Cms
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @link https://conduction.nl
 *
 * phpcs:disable CustomSniffs.Functions.NamedParameters
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Cms;

use OCA\Portaliq\Service\Cms\PlainSiteSearchResults;
use PHPUnit\Framework\TestCase;

/**
 * @covers \OCA\Portaliq\Service\Cms\PlainSiteSearchResults
 */
class PlainSiteSearchResultsTest extends TestCase {

	/**
	 * Every kind is listed with its kind, title, short text and link.
	 *
	 * @return void
	 */
	public function testEveryKindIsListedWithItsLink(): void {
		$results = (new PlainSiteSearchResults())->merge(
			answers: [
				'content'      => [
					['id' => 'p1', 'route' => '/afval', 'title' => 'Afval', 'summary' => ' Ophalen '],
					['id' => 'n1', 'route' => '/nieuws/a', 'title' => 'Nieuws', 'kind' => 'news'],
					['id' => 'x1', 'route' => '/producten/paspoort', 'title' => 'Paspoort'],
				],
				'subjects'     => ['results' => [['slug' => 'afval', 'name' => 'Afval en milieu', 'description' => 'Alles over afval']]],
				'publications' => ['results' => [['@self' => ['id' => 'abc-1'], 'name' => 'Besluit', 'description' => 'Een besluit']]],
			],
			options: ['productRoutes' => ['/producten']]
		);

		$this->assertSame(expected: ['page', 'news', 'product', 'subject', 'publication'], actual: array_column($results, 'kind'));
		$hrefs = ['/afval', '/nieuws/a', '/producten/paspoort', '/onderwerp/afval', '/publicatie/abc-1'];
		$this->assertSame(expected: $hrefs, actual: array_column($results, 'href'));
		$this->assertSame(expected: 'Ophalen', actual: $results[0]['text']);
		$this->assertSame(expected: 'Afval en milieu', actual: $results[3]['title']);
		$this->assertSame(expected: 'Een besluit', actual: $results[4]['text']);
	}//end testEveryKindIsListedWithItsLink()

	/**
	 * A row without a safe route or id is left out, and a repeated key is listed once.
	 *
	 * @return void
	 */
	public function testUnsafeRowsAreDroppedAndDuplicatesListedOnce(): void {
		$results = (new PlainSiteSearchResults())->merge(
			answers: [
				'content'      => [
					['id' => 'a', 'route' => '//evil.example/x', 'title' => 'Buiten'],
					['id' => 'b', 'route' => 'relatief', 'title' => 'Relatief'],
					['id' => 'c', 'route' => '/ok', 'title' => 'Eerste'],
					['id' => 'c', 'route' => '/ok', 'title' => 'Tweede'],
				],
				'subjects'     => [['slug' => '../x', 'name' => 'Fout']],
				'publications' => [['id' => 'a/b', 'name' => 'Fout']],
			]
		);

		$this->assertCount(expectedCount: 1, haystack: $results);
		$this->assertSame(expected: 'Eerste', actual: $results[0]['title']);
	}//end testUnsafeRowsAreDroppedAndDuplicatesListedOnce()

	/**
	 * A source that failed or answered something else adds nothing, and a missing title stays empty for the page to name.
	 *
	 * @return void
	 */
	public function testAMissingAnswerAddsNothingAndAMissingTitleStaysEmpty(): void {
		$merge = new PlainSiteSearchResults();

		$this->assertSame(expected: [], actual: $merge->merge(answers: ['content' => null, 'subjects' => 'no', 'publications' => ['x' => 1]]));
		$this->assertSame(
			expected: '',
			actual: $merge->merge(answers: ['content' => [['route' => '/a']]])[0]['title']
		);
	}//end testAMissingAnswerAddsNothingAndAMissingTitleStaysEmpty()
}//end class
