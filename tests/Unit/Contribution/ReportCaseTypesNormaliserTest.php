<?php

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Contribution;

use OCA\Portaliq\Contribution\AnonymousContributions;
use OCA\Portaliq\Contribution\AnonymousRead;
use OCA\Portaliq\Contribution\PortalManifestNormaliser;
use OCA\Portaliq\Contribution\PortalProviderLocator;
use OCA\Portaliq\Contribution\PublicRecordsNormaliser;
use OCA\Portaliq\Contribution\ReportCaseTypesNormaliser;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * The report case types a contribution declares, kept fail-closed and offered with no session (REQ-RWA-008).
 *
 * @spec openspec/specs/report-without-an-account/spec.md#requirement-a-report-block-offers-the-case-types-the-apps-declare-req-rwa-008
 */
#[CoversClass(ReportCaseTypesNormaliser::class)]
#[UsesClass(AnonymousContributions::class)]
#[UsesClass(AnonymousRead::class)]
#[UsesClass(PublicRecordsNormaliser::class)]
class ReportCaseTypesNormaliserTest extends TestCase {
	/**
	 * Well-formed entries are kept once each; malformed ones are dropped.
	 *
	 * @return void
	 */
	public function testKeepsWellFormedEntriesOnce(): void {
		$kept = (new ReportCaseTypesNormaliser())->normalise(
			[
				['id' => ' ct-1 ', 'label' => 'Melding van een vermoeden van een misstand', 'register' => '7', 'schema' => 12],
				['id' => 'ct-1', 'label' => 'Tweede keer'],
				['id' => 'ct-2', 'label' => 'Ander', 'register' => ['x']],
				['id' => '', 'label' => 'Geen id'],
				['id' => 'ct-3'],
				['id' => ['x'], 'label' => 'Array id'],
				'junk',
			]
		);

		$this->assertSame(
			[
				['id' => 'ct-1', 'label' => 'Melding van een vermoeden van een misstand', 'register' => '7', 'schema' => '12'],
				['id' => 'ct-2', 'label' => 'Ander', 'register' => '', 'schema' => ''],
			],
			$kept
		);
		$this->assertSame([], (new ReportCaseTypesNormaliser())->normalise('nope'));
	}//end testKeepsWellFormedEntriesOnce()

	/**
	 * Nothing kept drops the key, so a contribution never carries an empty or malformed list.
	 *
	 * @return void
	 */
	public function testStopsAtOneHundredEntries(): void {
		$entries = [];
		for ($i = 0; $i < 105; $i++) {
			$entries[] = ['id' => 'type-'.$i, 'label' => 'Type '.$i];
		}

		$kept = (new ReportCaseTypesNormaliser())->normalise($entries);

		$this->assertCount(100, $kept);
		$this->assertSame('type-99', $kept[99]['id']);
	}

	public function testAttachDropsTheKeyWhenNothingIsKept(): void {
		$normaliser = new ReportCaseTypesNormaliser();

		$this->assertSame(['app' => 'a'], $normaliser->attach(['app' => 'a', 'reportCaseTypes' => [['label' => 'x']]]));
		$this->assertSame(['app' => 'a'], $normaliser->attach(['app' => 'a']));
		$this->assertSame(
			['app' => 'a', 'reportCaseTypes' => [['id' => 'c', 'label' => 'L', 'register' => '', 'schema' => '']]],
			$normaliser->attach(['app' => 'a', 'reportCaseTypes' => [['id' => 'c', 'label' => 'L']]])
		);
	}//end testAttachDropsTheKeyWhenNothingIsKept()

	/**
	 * A contribution whose only anonymous content is its report case types still reaches the anonymous answer.
	 *
	 * @return void
	 */
	public function testTheAnonymousAnswerCarriesTheReportCaseTypes(): void {
		$locator = $this->createMock(PortalProviderLocator::class);
		$locator->method('contributionOf')->willReturn(
			[
				'collections' => [['id' => 'cases']],
				'actions' => [],
				'reportCaseTypes' => [['id' => 'ct-1', 'label' => 'Melding', 'register' => '7', 'schema' => '12'], ['label' => 'no id']],
			]
		);
		$normaliser = $this->createMock(PortalManifestNormaliser::class);
		$normaliser->method('normalise')->willReturnArgument(0);

		$out = (new AnonymousContributions($locator, $normaliser, $this->createMock(LoggerInterface::class)))->forAudience(new \stdClass(), 'dossiq', 'client');

		$this->assertCount(1, $out);
		$this->assertSame([], $out[0]['collections']);
		$this->assertSame([['id' => 'ct-1', 'label' => 'Melding', 'register' => '7', 'schema' => '12']], $out[0]['reportCaseTypes']);
	}//end testTheAnonymousAnswerCarriesTheReportCaseTypes()
}//end class
