<?php

/**
 * RowSubtitleTemplate: the sub-line sentences a `display: rows` block keeps.
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Contribution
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

namespace OCA\Portaliq\Tests\Unit\Contribution;

use OCA\Portaliq\Contribution\RowSubtitleTemplate;
use PHPUnit\Framework\TestCase;

/**
 * Keeps a rows block's default and per-status sub-line sentences.
 *
 * @covers \OCA\Portaliq\Contribution\RowSubtitleTemplate
 * @uses   \OCA\Portaliq\Contribution\RowSentence
 */
final class RowSubtitleTemplateTest extends TestCase {

	/**
	 * Any display other than rows keeps nothing.
	 *
	 * @return void
	 */
	public function testANonRowsDisplayKeepsNothing(): void {
		$this->assertSame([], (new RowSubtitleTemplate())->keys('cards', ['subtitleTemplate' => 'Paid'], null));
	}//end testANonRowsDisplayKeepsNothing()

	/**
	 * The default and the per-status sentences that fit are kept; a blank status and a misfit are dropped.
	 *
	 * @return void
	 */
	public function testKeepsTheDefaultAndThePerStatusSentencesThatFit(): void {
		$keys = (new RowSubtitleTemplate())->keys(
			'rows',
			[
				'subtitleTemplate'  => ' Due {dueDate} ',
				'subtitleTemplates' => ['paid' => 'Paid {amount}', '' => 'Blank', 'open' => '{unknown}'],
			],
			['fields' => ['dueDate', 'amount']]
		);

		$this->assertSame(['subtitleTemplate' => 'Due {dueDate}', 'subtitleTemplates' => ['paid' => 'Paid {amount}']], $keys);
	}//end testKeepsTheDefaultAndThePerStatusSentencesThatFit()

	/**
	 * A per-status map that is not an array keeps no per-status sentences.
	 *
	 * @return void
	 */
	public function testANonArrayPerStatusMapIsIgnored(): void {
		$this->assertSame([], (new RowSubtitleTemplate())->keys('rows', ['subtitleTemplates' => 'paid'], null));
	}//end testANonArrayPerStatusMapIsIgnored()

	/**
	 * No more than twenty statuses get a sentence of their own.
	 *
	 * @return void
	 */
	public function testStopsAtTwentyStatuses(): void {
		$declared = [];
		for ($i = 1; $i <= 25; $i++) {
			$declared['state'.$i] = 'Sentence '.$i;
		}

		$keys = (new RowSubtitleTemplate())->keys('rows', ['subtitleTemplates' => $declared], []);

		$this->assertCount(20, $keys['subtitleTemplates']);
		$this->assertSame('Sentence 20', $keys['subtitleTemplates']['state20']);
		$this->assertArrayNotHasKey('state21', $keys['subtitleTemplates']);
	}//end testStopsAtTwentyStatuses()
}//end class
