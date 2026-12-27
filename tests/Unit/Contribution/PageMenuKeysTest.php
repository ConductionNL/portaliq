<?php

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Contribution;

use OCA\Portaliq\Contribution\PortalManifestNormaliser;
use PHPUnit\Framework\TestCase;

/**
 * site-mijn-omgeving-components REQ-SMO-020: the page keys `menu: false`,
 * `records`, `perRecord` and `home`, read through the whole manifest
 * normaliser so the wiring from PortalPageResolver is what is tested.
 *
 * @spec openspec/changes/site-mijn-omgeving-components/specs/portal-contribution-contract/spec.md#requirement-a-contributed-page-may-place-itself-in-the-menu-per-record-or-as-home-req-smo-020
 */
class PageMenuKeysTest extends TestCase {

	/**
	 * The normalised pages of a contribution over two collections.
	 *
	 * @param array<int, mixed> $pages The declared pages.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function pages(array $pages): array {
		$out = (new PortalManifestNormaliser())->normalise(
			[
				'collections' => [
					['id' => 'parentChildren', 'schema' => 'learner-profile', 'fields' => ['givenName', 'familyName']],
					['id' => 'parentGrades', 'schema' => 'grade-entry'],
				],
				'actions' => [],
				'pages' => $pages,
			]
		);

		return $out['pages'];
	}

	/**
	 * A page with one collection block and the given extra keys.
	 *
	 * @param array<string, mixed> $keys The extra page keys.
	 *
	 * @return array<string, mixed>
	 */
	private function page(array $keys): array {
		return array_merge(['id' => 'p', 'blocks' => [['type' => 'collection', 'collection' => 'parentGrades']]], $keys);
	}

	public function testMenuFalseKeepsTheRoute(): void {
		$pages = $this->pages([$this->page(['menu' => false])]);

		$this->assertSame('p', $pages[0]['id']);
		$this->assertFalse($pages[0]['menu']);
	}

	public function testOnlyFalseAndTrueAreKept(): void {
		$pages = $this->pages([$this->page(['menu' => 'no', 'home' => 'yes'])]);

		$this->assertArrayNotHasKey('menu', $pages[0]);
		$this->assertArrayNotHasKey('home', $pages[0]);

		$pages = $this->pages([$this->page(['home' => true, 'menu' => true])]);
		$this->assertTrue($pages[0]['home']);
		$this->assertArrayNotHasKey('menu', $pages[0]);
	}

	public function testABareRecordsIdIsReadAsACollection(): void {
		$pages = $this->pages(
			[
				$this->page(['id' => 'bare', 'records' => 'parentChildren']),
				$this->page(['id' => 'full', 'records' => ['collection' => 'parentChildren', 'titleFields' => ['givenName', '', 3], 'subtitleFields' => ['familyName']]]),
				$this->page(['id' => 'foreign', 'records' => 'elsewhere']),
			]
		);

		$this->assertSame(['collection' => 'parentChildren'], $pages[0]['records']);
		$this->assertSame(
			['collection' => 'parentChildren', 'titleFields' => ['givenName'], 'subtitleFields' => ['familyName']],
			$pages[1]['records']
		);
		$this->assertArrayNotHasKey('records', $pages[2]);
	}

	/**
	 * A switcher takes its subtitle from one related record: the lookup
	 * names a collection of the contribution and two fields; anything else
	 * is dropped and the switcher stays (site-mijn-omgeving-components
	 * REQ-SMO-026).
	 *
	 * @return void
	 */
	public function testASubtitleLookupNamesACollectionAndTwoFields(): void {
		$lookup = ['collection' => 'parentChildren', 'matchField' => 'learnerRef', 'valueField' => 'cohortName'];
		$pages = $this->pages(
			[
				$this->page(['id' => 'kept', 'records' => ['collection' => 'parentChildren', 'subtitleLookup' => $lookup + ['extra' => 1]]]),
				$this->page(['id' => 'foreign', 'records' => ['collection' => 'parentChildren', 'subtitleLookup' => ['collection' => 'elsewhere'] + $lookup]]),
				$this->page(['id' => 'half', 'records' => ['collection' => 'parentChildren', 'subtitleLookup' => ['valueField' => ''] + $lookup]]),
			]
		);

		$this->assertSame(['collection' => 'parentChildren', 'subtitleLookup' => $lookup], $pages[0]['records']);
		$this->assertSame(['collection' => 'parentChildren'], $pages[1]['records']);
		$this->assertSame(['collection' => 'parentChildren'], $pages[2]['records']);
	}

	/**
	 * Every records key together keeps its order; a lookup that is not a
	 * map and a records value that is neither a name nor a map are dropped.
	 *
	 * @return void
	 */
	public function testEveryRecordsKeyTogetherIsAsRecorded(): void {
		$lookup = ['collection' => 'parentChildren', 'matchField' => 'learnerRef', 'valueField' => 'cohortName'];
		$pages  = $this->pages(
			[
				$this->page(['id' => 'all', 'records' => ['subtitleLookup' => $lookup, 'subtitleFields' => ['familyName'], 'collection' => 'parentChildren', 'titleFields' => ['givenName']]]),
				$this->page(['id' => 'scalar', 'records' => ['collection' => 'parentChildren', 'subtitleLookup' => 'parentChildren', 'titleFields' => 'givenName']]),
				$this->page(['id' => 'number', 'records' => 7]),
			]
		);

		$this->assertSame(
			['collection' => 'parentChildren', 'titleFields' => ['givenName'], 'subtitleFields' => ['familyName'], 'subtitleLookup' => $lookup],
			$pages[0]['records']
		);
		$this->assertSame(['collection' => 'parentChildren'], $pages[1]['records']);
		$this->assertArrayNotHasKey('records', $pages[2]);
	}//end testEveryRecordsKeyTogetherIsAsRecorded()

	public function testPerRecordNeedsItsRecordCollection(): void {
		$pages = $this->pages(
			[
				$this->page(['id' => 'onRecord', 'record' => ['collection' => 'parentChildren'], 'perRecord' => 'parentChildren']),
				$this->page(['id' => 'onRecords', 'records' => 'parentChildren', 'perRecord' => 'parentChildren']),
				$this->page(['id' => 'other', 'record' => ['collection' => 'parentChildren'], 'perRecord' => 'parentGrades']),
				$this->page(['id' => 'noRecord', 'perRecord' => 'parentChildren']),
			]
		);

		$this->assertSame('parentChildren', $pages[0]['perRecord']);
		$this->assertSame('parentChildren', $pages[1]['perRecord']);
		$this->assertArrayNotHasKey('perRecord', $pages[2]);
		$this->assertArrayNotHasKey('perRecord', $pages[3]);
	}

	/**
	 * A badge counts a collection of the same contribution, with an optional
	 * label; anything else is dropped (page-badge-key).
	 *
	 * @spec openspec/changes/page-badge-key/specs/portal-contribution-contract/spec.md#requirement-a-page-may-show-a-count-in-its-menu-entry
	 */
	public function testABadgeNamesACollectionOfTheContribution(): void {
		$pages = $this->pages([$this->page(['badge' => ['collection' => 'parentGrades', 'label' => ' {count} nieuw ', 'colour' => 'red']])]);
		$this->assertSame(['collection' => 'parentGrades', 'label' => '{count} nieuw'], $pages[0]['badge']);

		$pages = $this->pages([$this->page(['badge' => ['collection' => 'parentChildren', 'label' => str_repeat('x', 81)]])]);
		$this->assertSame(['collection' => 'parentChildren'], $pages[0]['badge'], 'a label that is too long is dropped, the count stays');

		foreach ([['collection' => 'otherAppsRows'], 'parentGrades', ['label' => 'x'], true] as $bad) {
			$this->assertArrayNotHasKey('badge', $this->pages([$this->page(['badge' => $bad])])[0], (string)json_encode($bad));
		}
	}//end testABadgeNamesACollectionOfTheContribution()

	/**
	 * A badge may count only the rows whose field holds a named value: keepiq
	 * counts the handovers that wait. A malformed `where` is dropped, the
	 * count stays.
	 *
	 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md
	 */
	public function testABadgeMayCountOnlyTheRowsItNames(): void {
		$pages = $this->pages([$this->page(['badge' => ['collection' => 'parentGrades', 'where' => ['status' => 'sent', 'kind' => ['a', 'b'], 'bad field' => 'x', 'nested' => [['x']], 'mixed' => ['a', ['x']], str_repeat('f', 65) => 'x', str_repeat('g', 64) => 'y', 'empty' => []]]])]);
		$this->assertSame(['collection' => 'parentGrades', 'where' => ['status' => ['sent'], 'kind' => ['a', 'b'], str_repeat('g', 64) => ['y']]], $pages[0]['badge']);

		foreach ([['sent'], 'sent', ['status' => ['x' => 'sent']]] as $bad) {
			$pages = $this->pages([$this->page(['badge' => ['collection' => 'parentGrades', 'where' => $bad]])]);
			$this->assertSame(['collection' => 'parentGrades'], $pages[0]['badge'], (string)json_encode($bad));
		}
	}//end testABadgeMayCountOnlyTheRowsItNames()

	public function testAHomeSectionIsKeptOnlyWhenTrueAndNeverBesideHome(): void {
		$this->assertTrue($this->pages([$this->page(['homeSection' => true])])[0]['homeSection']);
		$this->assertArrayNotHasKey('homeSection', $this->pages([$this->page(['homeSection' => 'yes'])])[0]);

		$both = $this->pages([$this->page(['home' => true, 'homeSection' => true])])[0];
		$this->assertTrue($both['home']);
		$this->assertArrayNotHasKey('homeSection', $both);
	}//end testAHomeSectionIsKeptOnlyWhenTrueAndNeverBesideHome()

	/**
	 * A details section (board zuidwaard/PtAccount) is kept only when true, never beside home.
	 *
	 * @return void
	 */
	public function testADetailsSectionIsKeptOnlyWhenTrueAndNeverBesideHome(): void {
		$this->assertTrue($this->pages([$this->page(['detailsSection' => true, 'menu' => false])])[0]['detailsSection']);
		$this->assertArrayNotHasKey('detailsSection', $this->pages([$this->page(['detailsSection' => 1])])[0]);
		$this->assertArrayNotHasKey('detailsSection', $this->pages([$this->page(['home' => true, 'detailsSection' => true])])[0]);
	}//end testADetailsSectionIsKeptOnlyWhenTrueAndNeverBesideHome()

	/**
	 * A details lead is kept only when true and only on a details section.
	 *
	 * @return void
	 */
	public function testADetailsLeadIsKeptOnlyWhenTrueOnADetailsSection(): void {
		$this->assertTrue($this->pages([$this->page(['detailsSection' => true, 'detailsLead' => true])])[0]['detailsLead']);
		$this->assertArrayNotHasKey('detailsLead', $this->pages([$this->page(['detailsSection' => true, 'detailsLead' => 'yes'])])[0]);
		$this->assertArrayNotHasKey('detailsLead', $this->pages([$this->page(['detailsLead' => true])])[0]);
	}//end testADetailsLeadIsKeptOnlyWhenTrueOnADetailsSection()
}
