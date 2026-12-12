<?php

/**
 * Unit tests for PlainRecordPager.
 *
 * SPDX-License-Identifier: EUPL-1.2
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 *
 * @category  Test
 * @package   OCA\Portaliq
 * @author    Conduction <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 * @link      https://portaliq.conduction.nl
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Cms;

use OCA\Portaliq\Service\Cms\PlainAddress;
use OCA\Portaliq\Service\Cms\PlainContext;
use OCA\Portaliq\Service\Cms\PlainQuery;
use OCA\Portaliq\Service\Cms\PlainRecordPager;
use OCP\IL10N;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * A record's rows on the plain site, a page at a time, with plain previous
 * and next links that keep the record.
 *
 * @spec openspec/changes/archive/2026-11-29-site-member-voting-record-and-confidential-papers/tasks.md#t3
 */
#[CoversClass(PlainRecordPager::class)]
#[UsesClass(PlainAddress::class)]
#[UsesClass(PlainContext::class)]
#[UsesClass(PlainQuery::class)]
class PlainRecordPagerTest extends TestCase {

	private function pager(): PlainRecordPager {
		$l10n = $this->createMock(IL10N::class);
		$l10n->method('t')->willReturnCallback(static fn (string $text, array $params = []): string => vsprintf($text, $params));

		return new PlainRecordPager($l10n);
	}

	private function context(): PlainContext {
		return new PlainContext(route: 'raad', routeParam: '', asked: new PlainQuery(record: 'lid-7'), address: new PlainAddress('https://site.example', 'gemeente'), locale: 'nl');
	}

	private function rows(int $count): array {
		return array_map(static fn (int $i): array => ['id' => 'r' . $i], range(1, $count));
	}

	public function testAPageInTheMiddleSaysWhereItSits(): void {
		$paged = $this->pager()->page($this->rows(25), 2, 10);

		$this->assertSame(['id' => 'r11'], $paged['rows'][0]);
		$this->assertSame(['page' => 2, 'pages' => 3, 'from' => 11, 'to' => 20, 'total' => 25], array_diff_key($paged, ['rows' => true]));
	}

	public function testAPagePastTheEndShowsTheLastAndSizeZeroShowsAll(): void {
		$this->assertSame(['page' => 3, 'pages' => 3, 'from' => 21, 'to' => 25, 'total' => 25], array_diff_key($this->pager()->page($this->rows(25), 9, 10), ['rows' => true]));
		$this->assertCount(25, $this->pager()->page($this->rows(25), 1, 0)['rows']);
		$this->assertSame(['rows' => [], 'page' => 1, 'pages' => 1, 'from' => 0, 'to' => 0, 'total' => 0], $this->pager()->page([], 1, 0));
	}

	public function testTheCountLineFillsItsPlaceholders(): void {
		$paged = $this->pager()->page($this->rows(25), 2, 10);

		$this->assertSame('11 tot 20 van 25', $this->pager()->countText('{from} tot {to} van {count}', $paged));
		$this->assertSame('', $this->pager()->countText('', $paged));
	}

	public function testTheMiddlePageLinksBothWaysAndKeepsTheRecord(): void {
		$links = $this->pager()->links($this->pager()->page($this->rows(25), 2, 10), $this->context());

		$this->assertStringContainsString('record=lid-7', $links['previous']);
		$this->assertStringNotContainsString('_page', $links['previous'], 'page 1 is left out');
		$this->assertStringContainsString('_page=3', $links['next']);
		$this->assertStringContainsString('record=lid-7', $links['next']);
		$this->assertSame('11 to 20 of 25', $links['rangeText']);
		$this->assertSame('Previous page', $links['previousLabel']);
		$this->assertSame('Next page', $links['nextLabel']);
	}

	public function testOnePageHasNoLinks(): void {
		$links = $this->pager()->links($this->pager()->page($this->rows(3), 1, 10), $this->context());

		$this->assertSame('', $links['previous']);
		$this->assertSame('', $links['next']);
		$this->assertSame('', $links['rangeText']);
	}
}
