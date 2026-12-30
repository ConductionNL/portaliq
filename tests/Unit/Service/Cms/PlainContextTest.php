<?php

/**
 * PlainContext: what a plain page is asked for, and the full address that
 * asks for it again.
 *
 * @category Tests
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
use OCA\Portaliq\Service\Cms\PlainQuery;
use PHPUnit\Framework\TestCase;

/**
 * The plain page context.
 */
class PlainContextTest extends TestCase {
	/**
	 * A context over the given question.
	 *
	 * @param string     $route The route.
	 * @param PlainQuery $asked What the visitor asked.
	 *
	 * @return PlainContext
	 */
	private function context(string $route, PlainQuery $asked): PlainContext {
		return new PlainContext(
			route: $route,
			routeParam: '',
			asked: $asked,
			address: new PlainAddress(siteBase: 'https://portal.example/site', portalSlug: 'mijn'),
			locale: 'nl'
		);
	}//end context()

	/**
	 * The query, page and record are copied from what was asked.
	 *
	 * @return void
	 */
	public function testQueryPageAndRecordComeFromTheQuestion(): void {
		$context = $this->context(route: '/nieuws', asked: new PlainQuery(query: 'wegen', page: 3, record: 'r1'));
		$this->assertSame(expected: 'wegen', actual: $context->query);
		$this->assertSame(expected: 3, actual: $context->page);
		$this->assertSame(expected: 'r1', actual: $context->record);
	}//end testQueryPageAndRecordComeFromTheQuestion()

	/**
	 * A page below one is read as the first page.
	 *
	 * @return void
	 */
	public function testPageBelowOneIsTheFirstPage(): void {
		$context = $this->context(route: '/nieuws', asked: new PlainQuery(page: -4));
		$this->assertSame(expected: 1, actual: $context->page);
	}//end testPageBelowOneIsTheFirstPage()

	/**
	 * The full address repeats the question, leaving out what is at its default.
	 *
	 * @return void
	 */
	public function testFullUrlRepeatsTheQuestion(): void {
		$asked = new PlainQuery(query: 'a b', page: 2, record: 'r/1');
		$this->assertSame(
			expected: 'https://portal.example/site?route=/nieuws&portal=mijn&record=r/1&_search=a%20b&_page=2',
			actual: $this->context(route: 'nieuws/', asked: $asked)->fullUrl()
		);
		$this->assertSame(
			expected: 'https://portal.example/site?route=/nieuws&portal=mijn',
			actual: $this->context(route: '/nieuws', asked: new PlainQuery())->fullUrl()
		);
	}//end testFullUrlRepeatsTheQuestion()
}//end class
