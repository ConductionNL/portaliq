<?php

/**
 * ResidentMenuSummariesTest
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

use OCA\Portaliq\Service\Cms\ResidentMenuSummaries;
use PHPUnit\Framework\TestCase;

/**
 * The summaries a resident menu item may carry: texts per language and up to
 * five named counts, each with the filter it counts.
 *
 * @spec openspec/specs/site-resident-menu/spec.md
 */
class ResidentMenuSummariesTest extends TestCase {

	/**
	 * A well-formed summary keeps its texts and its named counts.
	 *
	 * @return void
	 */
	public function testAWellFormedSummaryKeepsItsTextsAndCounts(): void {
		$out = (new ResidentMenuSummaries())->project(
			[
				'pipelinq:cases' => [
					'texts'  => ['nl' => ' {open} lopende zaken ', 'en' => '{open} open cases'],
					'counts' => ['open' => ['status' => ['open', 'in_progress']]],
				],
			]
		);

		$this->assertSame(
			[
				'pipelinq:cases' => [
					'texts'  => ['nl' => '{open} lopende zaken', 'en' => '{open} open cases'],
					'counts' => ['open' => ['status' => ['open', 'in_progress']]],
				],
			],
			$out
		);
	}//end testAWellFormedSummaryKeepsItsTextsAndCounts()


	/**
	 * A summary without texts is dropped; one without counts keeps its texts only.
	 *
	 * @return void
	 */
	public function testTextsAreRequiredAndCountsAreNot(): void {
		$out = (new ResidentMenuSummaries())->project(
			[
				'app:no-texts'  => ['counts' => ['open' => ['status' => ['open']]]],
				'app:only-text' => ['texts' => ['nl' => 'Berichten']],
			]
		);

		$this->assertSame(['app:only-text' => ['texts' => ['nl' => 'Berichten']]], $out);
	}//end testTextsAreRequiredAndCountsAreNot()


	/**
	 * Item names must be `app:item`; a summary that is not an object, and a
	 * declaration that is not a list, give nothing.
	 *
	 * @return void
	 */
	public function testBadNamesAndShapesGiveNothing(): void {
		$summaries = new ResidentMenuSummaries();
		$texts     = ['texts' => ['nl' => 'Tekst']];

		$this->assertSame([], $summaries->project(null));
		$this->assertSame([], $summaries->project('pipelinq:cases'));
		$this->assertSame([], $summaries->project(['no-colon' => $texts, '/mijn/zaken' => $texts, 0 => $texts, 'app:item' => 'text']));
	}//end testBadNamesAndShapesGiveNothing()


	/**
	 * A count needs a plain name that is not `count` itself, and a filter
	 * that keeps something.
	 *
	 * @return void
	 */
	public function testACountNeedsAPlainNameAndAFilter(): void {
		$out = (new ResidentMenuSummaries())->project(
			[
				'app:item' => [
					'texts'  => ['nl' => 'Tekst'],
					'counts' => [
						'count'   => ['status' => ['open']],
						'bad-key' => ['status' => ['open']],
						'empty'   => [],
						'kept'    => ['status' => ['open']],
					],
				],
			]
		);

		$this->assertSame(['kept' => ['status' => ['open']]], $out['app:item']['counts']);
	}//end testACountNeedsAPlainNameAndAFilter()


	/**
	 * At most ten items are summarised.
	 *
	 * @return void
	 */
	public function testAtMostTenItemsAreSummarised(): void {
		$declared = [];
		for ($i = 0; $i < 15; $i++) {
			$declared['app:item' . $i] = ['texts' => ['nl' => 'Tekst ' . $i]];
		}

		$out = (new ResidentMenuSummaries())->project($declared);

		$this->assertCount(ResidentMenuSummaries::MAX_SUMMARISED, $out);
		$this->assertArrayHasKey('app:item9', $out);
		$this->assertArrayNotHasKey('app:item10', $out);
	}//end testAtMostTenItemsAreSummarised()
}//end class
