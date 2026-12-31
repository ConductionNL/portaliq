<?php

// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Cms;

use OCA\Portaliq\Service\Cms\PortalOverview;
use OCA\Portaliq\Service\Cms\PortalOverviewStatusLine;
use PHPUnit\Framework\TestCase;

/**
 * greeting-status-line: a greeting block's status line reaches the site
 * well formed only (sentences of clauses with a source and worded rules).
 *
 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-a-greeting-says-a-status-line-from-the-clients-rows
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
									['state' => 'één ticket wacht op je antwoord', 'states' => ['en' => 'one ticket waits for your answer'], 'from' => 1, 'below' => 2],
									['state' => '{count} tickets wachten op je antwoord', 'from' => 2],
									['tone' => 'ok'],
								],
							],
							['source' => ['app' => 'shillinq', 'collection' => 'salesInvoices'], 'inMonth' => 'dueDate', 'when' => [['state' => 'één factuur vervalt deze maand', 'from' => 1]]],
							['source' => ['app' => 'shillinq'], 'when' => [['state' => 'x']]],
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
									['from' => 1, 'below' => 2, 'state' => 'één ticket wacht op je antwoord', 'states' => ['en' => 'one ticket waits for your answer']],
									['from' => 2, 'state' => '{count} tickets wachten op je antwoord'],
								],
							],
							['source' => ['app' => 'shillinq', 'collection' => 'salesInvoices'], 'inMonth' => 'dueDate', 'when' => [['from' => 1, 'state' => 'één factuur vervalt deze maand']]],
						],
					],
				],
			],
			actual: $blocks
		);
	}//end testTheGreetingKeepsItsWellFormedStatusLine()

	public function testALineThatSaysNothingIsLeftOut(): void {
		$line = new PortalOverviewStatusLine();

		$this->assertSame(expected: [], actual: $line->project(block: ['statusLine' => [[['source' => ['app' => 'a', 'collection' => 'b'], 'when' => [['tone' => 'ok']]]]]]));
		$this->assertSame(expected: [], actual: $line->project(block: ['statusLine' => ['a' => []]]));
		$this->assertSame(expected: [], actual: $line->project(block: []));
	}//end testALineThatSaysNothingIsLeftOut()

	public function testSentencesAndClausesStopAtTheMost(): void {
		$clause    = ['source' => ['app' => 'a', 'collection' => 'b'], 'when' => [['state' => 'x']]];
		$sentences = array_fill(0, 5, array_fill(0, 6, $clause));
		$line      = (new PortalOverviewStatusLine())->project(block: ['statusLine' => $sentences]);

		$this->assertCount(expectedCount: PortalOverviewStatusLine::MAX_SENTENCES, haystack: $line['statusLine']);
		$this->assertCount(expectedCount: PortalOverviewStatusLine::MAX_CLAUSES, haystack: $line['statusLine'][0]);
	}//end testSentencesAndClausesStopAtTheMost()
	/**
	 * @spec openspec/changes/archive/2026-12-26-greeting-heading-state/specs/site-mijn-omgeving/spec.md#requirement-a-greeting-may-say-a-state-after-the-name
	 */
	public function testTheGreetingKeepsAWellFormedHeadingState(): void {
		$source = ['app' => 'stackiq', 'collection' => 'clientEnvironmentAvailability', 'field' => 'uptimePercent', 'aggregate' => 'mean'];
		$out    = (new PortalOverviewStatusLine())->project(
			block: ['headingState' => ['source' => $source, 'when' => [['from' => 99.5, 'state' => 'alles werkt', 'states' => ['en' => 'everything works']]]]]
		);

		$this->assertSame(
			expected: ['headingState' => ['source' => $source, 'when' => [['from' => 99.5, 'state' => 'alles werkt', 'states' => ['en' => 'everything works']]]]],
			actual: $out
		);
	}//end testTheGreetingKeepsAWellFormedHeadingState()

	/**
	 * @spec openspec/changes/archive/2026-12-26-greeting-heading-state/specs/site-mijn-omgeving/spec.md#requirement-a-greeting-may-say-a-state-after-the-name
	 * @spec openspec/specs/site-mijn-omgeving/spec.md#scenario-a-heading-state-without-a-rule-is-left-out
	 */
	public function testAHeadingStateWithoutARuleIsLeftOut(): void {
		$out = (new PortalOverviewStatusLine())->project(
			block: ['headingState' => ['source' => ['app' => 'stackiq', 'collection' => 'clientEnvironmentAvailability'], 'when' => []]]
		);

		$this->assertSame(expected: [], actual: $out);
	}//end testAHeadingStateWithoutARuleIsLeftOut()

	/**
	 * @spec openspec/changes/archive/2026-12-26-greeting-heading-state/specs/site-mijn-omgeving/spec.md#requirement-a-heading-state-may-stay-silent-while-its-collection-is-empty
	 *
	 * @return void
	 */
	public function testAHeadingStateKeepsSilentWhenEmptyOnlyWhenItIsTrue(): void {
		$source = ['app' => 'stackiq', 'collection' => 'clientEnvironmentChecks', 'where' => ['field' => 'state', 'in' => ['failed', 'warning']]];
		$when   = [['below' => 1, 'state' => 'alles werkt']];
		$line   = new PortalOverviewStatusLine();

		$this->assertSame(
			expected: ['headingState' => ['source' => $source, 'silentWhenEmpty' => true, 'when' => $when]],
			actual: $line->project(block: ['headingState' => ['source' => $source, 'silentWhenEmpty' => true, 'when' => $when]])
		);
		$this->assertSame(
			expected: ['headingState' => ['source' => $source, 'when' => $when]],
			actual: $line->project(block: ['headingState' => ['source' => $source, 'silentWhenEmpty' => 'yes', 'when' => $when]])
		);
	}//end testAHeadingStateKeepsSilentWhenEmptyOnlyWhenItIsTrue()
}//end class
