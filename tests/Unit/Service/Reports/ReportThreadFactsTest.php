<?php

/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Reports;

use OCA\Portaliq\Kernel\Contracts\PortalContributionRegistryInterface;
use OCA\Portaliq\Kernel\Contracts\PortalProviderLocatorInterface;
use OCA\Portaliq\Service\Reports\ReportThreadFacts;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use RuntimeException;

/**
 * The reporter sees on the thread what the app that took the report declares
 * about the case, and nothing an app did not declare (REQ-RWA-003).
 *
 * @spec openspec/specs/report-without-an-account/spec.md
 */
class ReportThreadFactsTest extends TestCase {

	/**
	 * A provider with a facts method that records what it was asked.
	 */
	private object $provider;

	protected function setUp(): void {
		$this->provider = new class {
			/** @var array<int, string> */
			public array $asked = [];

			/**
			 * @return array<int, mixed>
			 */
			public function reportThreadFacts(string $reportId): array {
				$this->asked[] = $reportId;
				if ($reportId === 'broken') {
					throw new RuntimeException('down');
				}

				return [
					['key' => 'status', 'label' => 'Status', 'value' => ' In behandeling ', 'kind' => 'status'],
					['key' => 'deadline', 'value' => '2026-12-30', 'kind' => 'date'],
					['key' => 'note', 'value' => '<b>bold</b>', 'kind' => 'script'],
					['key' => '', 'value' => 'no key'],
					['key' => 'empty', 'value' => ''],
					'not a row',
				];
			}//end reportThreadFacts()
		};
	}//end setUp()

	/**
	 * The facts service over one contribution and the provider above.
	 *
	 * @param array<string, mixed> $contribution The contribution the registry answers.
	 *
	 * @return ReportThreadFacts
	 */
	private function facts(array $contribution): ReportThreadFacts {
		$registry = $this->createMock(PortalContributionRegistryInterface::class);
		$registry->method('aggregateAnonymous')->willReturn(['contributions' => [$contribution]]);
		$locator = $this->createMock(PortalProviderLocatorInterface::class);
		$locator->method('locate')->willReturnCallback(fn (string $appId): ?object => $appId === 'dossiq' ? $this->provider : null);

		return new ReportThreadFacts(registry: $registry, locator: $locator, logger: $this->createMock(LoggerInterface::class));
	}//end facts()

	public function testTheAppThatTakesTheCaseTypeAnswersInPlainText(): void {
		$facts = $this->facts(['app' => 'dossiq', 'reportCaseTypes' => [['id' => 'misstand', 'label' => 'Misstand']], 'reportThreadFacts' => 'reportThreadFacts']);

		$this->assertSame(
			[
				['key' => 'status', 'label' => 'Status', 'value' => 'In behandeling', 'kind' => 'status'],
				['key' => 'deadline', 'label' => '', 'value' => '2026-12-30', 'kind' => 'date'],
				['key' => 'note', 'label' => '', 'value' => 'bold', 'kind' => 'text'],
			],
			$facts->forReport(report: ['id' => 'report-1', 'caseType' => 'misstand'])
		);
		$this->assertSame(['report-1'], $this->provider->asked);
	}//end testTheAppThatTakesTheCaseTypeAnswersInPlainText()

	public function testAnotherCaseTypeOrNoDeclarationAsksNobody(): void {
		$declared = ['app' => 'dossiq', 'reportCaseTypes' => [['id' => 'misstand', 'label' => 'Misstand']], 'reportThreadFacts' => 'reportThreadFacts'];
		$this->assertSame([], $this->facts($declared)->forReport(report: ['id' => 'report-1', 'caseType' => 'other']));

		unset($declared['reportThreadFacts']);
		$this->assertSame([], $this->facts($declared)->forReport(report: ['id' => 'report-1', 'caseType' => 'misstand']));
		$this->assertSame([], $this->provider->asked);
	}//end testAnotherCaseTypeOrNoDeclarationAsksNobody()

	public function testAContractMethodOrAMissingMethodIsNeverCalled(): void {
		foreach (['getContribution', 'noSuchMethod', 'reportThread Facts'] as $method) {
			$facts = $this->facts(['app' => 'dossiq', 'reportCaseTypes' => [['id' => 'misstand', 'label' => 'M']], 'reportThreadFacts' => $method]);
			$this->assertSame([], $facts->forReport(report: ['id' => 'report-1', 'caseType' => 'misstand']), $method);
		}

		$this->assertSame([], $this->provider->asked);
	}//end testAContractMethodOrAMissingMethodIsNeverCalled()

	public function testAFailingProviderShowsNothing(): void {
		$facts = $this->facts(['app' => 'dossiq', 'reportCaseTypes' => [['id' => 'misstand', 'label' => 'M']], 'reportThreadFacts' => 'reportThreadFacts']);

		$this->assertSame([], $facts->forReport(report: ['id' => 'broken', 'caseType' => 'misstand']));
		$this->assertSame([], $facts->forReport(report: ['caseType' => 'misstand']));
	}//end testAFailingProviderShowsNothing()

	/**
	 * An answer that is not a list shows nothing, and a long answer is cut
	 * at MAX facts.
	 *
	 * @return void
	 */
	public function testANonListAnswerShowsNothingAndALongOneIsCapped(): void {
		$this->provider = new class {
			/**
			 * @return mixed
			 */
			public function reportThreadFacts(string $reportId): mixed {
				if ($reportId === 'scalar') {
					return 'not a list';
				}

				return array_map(static fn (int $i): array => ['key' => 'k'.$i, 'value' => 'v'.$i], range(1, (ReportThreadFacts::MAX + 3)));
			}//end reportThreadFacts()
		};
		$facts = $this->facts(['app' => 'dossiq', 'reportCaseTypes' => [['id' => 'misstand', 'label' => 'M']], 'reportThreadFacts' => 'reportThreadFacts']);

		$this->assertSame([], $facts->forReport(report: ['id' => 'scalar', 'caseType' => 'misstand']));
		$many = $facts->forReport(report: ['id' => 'many', 'caseType' => 'misstand']);
		$this->assertCount(ReportThreadFacts::MAX, $many);
		$this->assertSame('k'.ReportThreadFacts::MAX, $many[(ReportThreadFacts::MAX - 1)]['key']);
	}//end testANonListAnswerShowsNothingAndALongOneIsCapped()
}//end class
