<?php

// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Cms;

use OCA\Portaliq\Service\Cms\PortalOverview;
use OCA\Portaliq\Service\Cms\PortalOverviewStatusLine;
use PHPUnit\Framework\TestCase;

/**
 * figure-state-from-data: a greeting block's status line reaches the site
 * well formed only (sentences of clauses with a source and worded rules).
 *
 * @spec openspec/changes/figure-state-from-data/specs/site-mijn-omgeving/spec.md#requirement-a-greeting-says-a-status-line-from-the-clients-rows
 */
class PortalOverviewStatusLineTest extends TestCase {

	public function testTheGreetingKeepsItsWellFormedStatusLine(): void {
		$blocks = (new PortalOverview())->project(
			overview: [
				[
					'type'       => 'greeting',
					'statusLine' => [
						[
							[
								'source' => ['app' => 'pipelinq', 'collection' => 'clientRequests', 'where' => ['field' => 'status', 'in' => ['awaiting_customer']]],
								'when'   => [
									['text' => 'één ticket wacht op je antwoord', 'texts' => ['en' => 'one ticket waits for your answer'], 'atLeast' => 1, 'atMost' => 1],
									['text' => '{count} tickets wachten op je antwoord', 'atLeast' => 2],
									['state' => 'x'],
								],
							],
							['source' => ['app' => 'shillinq', 'collection' => 'salesInvoices'], 'inMonth' => 'dueDate', 'when' => [['text' => 'één factuur vervalt deze maand', 'atLeast' => 1]]],
							['source' => ['app' => 'shillinq'], 'when' => [['text' => 'x']]],
							['source' => ['app' => 'stackiq', 'collection' => 'clientEnvironments'], 'inMonth' => 'a b', 'when' => []],
						],
						'x',
						[],
					],
				],
			]
		);

		$this->assertSame(
			expected: [
				[
					'type'       => 'greeting',
					'statusLine' => [
						[
							[
								'source' => ['app' => 'pipelinq', 'collection' => 'clientRequests', 'where' => ['field' => 'status', 'in' => ['awaiting_customer']]],
								'when'   => [
									['text' => 'één ticket wacht op je antwoord', 'texts' => ['en' => 'one ticket waits for your answer'], 'atLeast' => 1, 'atMost' => 1],
									['text' => '{count} tickets wachten op je antwoord', 'atLeast' => 2],
								],
							],
							['source' => ['app' => 'shillinq', 'collection' => 'salesInvoices'], 'inMonth' => 'dueDate', 'when' => [['text' => 'één factuur vervalt deze maand', 'atLeast' => 1]]],
						],
					],
				],
			],
			actual: $blocks
		);
	}//end testTheGreetingKeepsItsWellFormedStatusLine()

	public function testALineThatSaysNothingIsLeftOut(): void {
		$line = new PortalOverviewStatusLine();

		$this->assertSame(expected: [], actual: $line->project(block: ['statusLine' => [[['source' => ['app' => 'a', 'collection' => 'b'], 'when' => [['tone' => 'success']]]]]]));
		$this->assertSame(expected: [], actual: $line->project(block: ['statusLine' => ['a' => []]]));
		$this->assertSame(expected: [], actual: $line->project(block: []));
	}//end testALineThatSaysNothingIsLeftOut()

	public function testSentencesAndClausesStopAtTheMost(): void {
		$clause    = ['source' => ['app' => 'a', 'collection' => 'b'], 'when' => [['text' => 'x']]];
		$sentences = array_fill(0, 5, array_fill(0, 6, $clause));
		$line      = (new PortalOverviewStatusLine())->project(block: ['statusLine' => $sentences]);

		$this->assertCount(expectedCount: PortalOverviewStatusLine::MAX_SENTENCES, haystack: $line['statusLine']);
		$this->assertCount(expectedCount: PortalOverviewStatusLine::MAX_CLAUSES, haystack: $line['statusLine'][0]);
	}//end testSentencesAndClausesStopAtTheMost()
}//end class
