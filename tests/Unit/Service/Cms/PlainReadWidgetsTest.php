<?php

/**
 * Unit tests for PlainReadWidgets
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
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Cms;

use OCA\Portaliq\Service\Cms\PlainAddress;
use OCA\Portaliq\Service\Cms\PlainContext;
use OCA\Portaliq\Service\Cms\PlainPublicationDetail;
use OCA\Portaliq\Service\Cms\PlainPublicationSearch;
use OCA\Portaliq\Service\Cms\PlainPublicRecords;
use OCA\Portaliq\Service\Cms\PlainQuery;
use OCA\Portaliq\Service\Cms\PlainSiteSearch;
use OCA\Portaliq\Service\Cms\PlainReadWidgets;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/**
 * Each read widget key goes to its own builder with the context's words.
 *
 * @covers \OCA\Portaliq\Service\Cms\PlainReadWidgets
 * @uses   \OCA\Portaliq\Service\Cms\PlainAddress
 * @uses   \OCA\Portaliq\Service\Cms\PlainContext
 * @uses   \OCA\Portaliq\Service\Cms\PlainQuery
 */
class PlainReadWidgetsTest extends TestCase {

	/**
	 * The search builder.
	 *
	 * @var PlainPublicationSearch&MockObject
	 */
	private PlainPublicationSearch $search;

	/**
	 * The detail builder.
	 *
	 * @var PlainPublicationDetail&MockObject
	 */
	private PlainPublicationDetail $detail;

	/**
	 * The records builder.
	 *
	 * @var PlainPublicRecords&MockObject
	 */
	private PlainPublicRecords $records;

	/**
	 * The site search double.
	 *
	 * @var PlainSiteSearch&MockObject
	 */
	private PlainSiteSearch $site;

	/**
	 * The widgets over mocked builders.
	 *
	 * @return PlainReadWidgets
	 */
	private function widgets(): PlainReadWidgets {
		$this->search  = $this->createMock(PlainPublicationSearch::class);
		$this->detail  = $this->createMock(PlainPublicationDetail::class);
		$this->records = $this->createMock(PlainPublicRecords::class);
		$this->site    = $this->createMock(PlainSiteSearch::class);

		return new PlainReadWidgets(search: $this->search, detail: $this->detail, records: $this->records, site: $this->site);
	}//end widgets()

	/**
	 * A context on a route.
	 *
	 * @param string $param The route parameter.
	 *
	 * @return PlainContext
	 */
	private static function context(string $param=''): PlainContext {
		return new PlainContext('/zoeken', $param, new PlainQuery('afval', 3), new PlainAddress('/site', 'demo'), 'nl');
	}//end context()

	/**
	 * Search gets the route, query, page and locale.
	 *
	 * @return void
	 */
	public function testSearchIsBuiltFromTheContext(): void {
		$widgets = $this->widgets();
		$context = self::context();
		$this->search->expects($this->once())->method('build')
			->with(['size' => 5], '/zoeken', 'afval', 3, $context->address, 'nl')
			->willReturn(['kind' => 'search']);
		$this->assertSame(['kind' => 'search'], $widgets->block('federatedSearch', ['size' => 5], $context));
	}//end testSearchIsBuiltFromTheContext()

	/**
	 * The site search gets the props, route, term and addresses.
	 *
	 * @return void
	 */
	public function testSiteSearchIsBuiltFromTheContext(): void {
		$widgets = $this->widgets();
		$context = self::context();
		$this->site->expects($this->once())->method('build')
			->with(['heading' => 'Zoek'], '/zoeken', 'afval', $context->address)
			->willReturn(['kind' => 'search']);
		$this->assertSame(['kind' => 'search'], $widgets->block('nlSiteSearch', ['heading' => 'Zoek'], $context));
	}//end testSiteSearchIsBuiltFromTheContext()

	/**
	 * Records get the props and context; an unknown key is null.
	 *
	 * @return void
	 */
	public function testRecordsAndUnknownKeys(): void {
		$widgets = $this->widgets();
		$context = self::context();
		$this->records->expects($this->once())->method('build')->with(['a' => 1], $context)->willReturn(['kind' => 'records']);
		$this->assertSame(['kind' => 'records'], $widgets->block('publicRecords', ['a' => 1], $context));
		$this->assertNull($widgets->block('somethingElse', [], $context));
	}//end testRecordsAndUnknownKeys()

	/**
	 * Detail needs a route parameter and is not drawn for the details part.
	 *
	 * @return void
	 */
	public function testDetailNeedsARecord(): void {
		$widgets = $this->widgets();
		$this->detail->expects($this->once())->method('build')
			->with([], 'pub-1', self::context('pub-1')->fullUrl(), 'nl')
			->willReturn(['kind' => 'detail']);

		$this->assertNull($widgets->block('publicationDetail', [], self::context()));
		$this->assertNull($widgets->block('publicationDetail', ['part' => 'details'], self::context('pub-1')));
		$this->assertSame(['kind' => 'detail'], $widgets->block('publicationDetail', [], self::context('pub-1')));
	}//end testDetailNeedsARecord()
}//end class
