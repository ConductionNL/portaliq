<?php

/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Contribution;

use OCA\Portaliq\Contribution\PageMenuKeys;
use PHPUnit\Framework\TestCase;

/**
 * What a contributed page may declare about its menu entry, its records, its
 * home placement and its badge, and what is dropped when a declaration is bad.
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-contributed-page-may-place-itself-in-the-menu-per-record-or-as-home-req-smo-020
 */
class PageMenuKeysTest extends TestCase {

	/**
	 * The collection ids of the contribution used throughout.
	 *
	 * @var array<int, string>
	 */
	private const COLLECTIONS = ['children', 'meetings'];

	/**
	 * Normalise a declared page.
	 *
	 * @param array<string, mixed> $page  The declared page.
	 * @param array<string, mixed> $entry The page as normalised so far.
	 *
	 * @return array<string, mixed>
	 */
	private function keys(array $page, array $entry = []): array {
		return (new PageMenuKeys())->keys($page, $entry, self::COLLECTIONS);
	}//end keys()

	/**
	 * A page that declares nothing keeps nothing.
	 *
	 * @return void
	 */
	public function testAnEmptyDeclarationKeepsNothing(): void {
		$this->assertSame([], $this->keys([]));
	}//end testAnEmptyDeclarationKeepsNothing()

	/**
	 * `menu` is kept only when false; `true` is the default and is dropped.
	 *
	 * @return void
	 */
	public function testMenuIsKeptOnlyWhenFalse(): void {
		$this->assertSame(['menu' => false], $this->keys(['menu' => false]));
		$this->assertSame([], $this->keys(['menu' => true]));
		$this->assertSame([], $this->keys(['menu' => 'no']));
	}//end testMenuIsKeptOnlyWhenFalse()

	/**
	 * `home` wins over `homeSection` and `detailsSection`, so a home page is never drawn under itself.
	 *
	 * @return void
	 */
	public function testHomeWinsOverTheSections(): void {
		$page = ['home' => true, 'homeSection' => true, 'detailsSection' => true, 'detailsLead' => true];

		$this->assertSame(['home' => true], $this->keys($page));
	}//end testHomeWinsOverTheSections()

	/**
	 * Without `home`, the sections and the details lead are kept when true, and only then.
	 *
	 * @return void
	 */
	public function testSectionsAreKeptWithoutHome(): void {
		$this->assertSame(['homeSection' => true], $this->keys(['homeSection' => true]));
		$this->assertSame(
			['detailsSection' => true, 'detailsLead' => true],
			$this->keys(['detailsSection' => true, 'detailsLead' => true])
		);
		$this->assertSame([], $this->keys(['detailsLead' => true]), 'a lead needs its details section');
		$this->assertSame(['detailsSection' => true], $this->keys(['detailsSection' => true, 'detailsLead' => 'yes']));
		$this->assertSame([], $this->keys(['home' => 'true', 'homeSection' => 1]));
	}//end testSectionsAreKeptWithoutHome()

	/**
	 * A records declaration may be a bare collection id or a map, and keeps its non-empty field lists.
	 *
	 * @return void
	 */
	public function testRecordsAreKeptForACollectionOfTheContribution(): void {
		$this->assertSame(['records' => ['collection' => 'children']], $this->keys(['records' => 'children']));

		$page = [
			'records' => [
				'collection'     => 'children',
				'titleFields'    => ['firstName', '', 7, 'lastName'],
				'subtitleFields' => [],
			],
		];

		$this->assertSame(
			['records' => ['collection' => 'children', 'titleFields' => ['firstName', 'lastName']]],
			$this->keys($page)
		);
	}//end testRecordsAreKeptForACollectionOfTheContribution()

	/**
	 * A records declaration naming another app's collection, or none, is dropped whole.
	 *
	 * @return void
	 */
	public function testRecordsOfAnotherCollectionAreDropped(): void {
		$this->assertSame([], $this->keys(['records' => 'invoices']));
		$this->assertSame([], $this->keys(['records' => ['titleFields' => ['name']]]));
		$this->assertSame([], $this->keys(['records' => 42]));
	}//end testRecordsOfAnotherCollectionAreDropped()

	/**
	 * A subtitle lookup is kept only for a collection of the contribution with both its fields.
	 *
	 * @return void
	 */
	public function testSubtitleLookupNeedsItsCollectionAndBothFields(): void {
		$lookup = ['collection' => 'meetings', 'matchField' => 'child', 'valueField' => 'date'];

		$kept = $this->keys(['records' => ['collection' => 'children', 'subtitleLookup' => $lookup]]);
		$this->assertSame($lookup, $kept['records']['subtitleLookup']);

		foreach (
			[
				['collection' => 'invoices', 'matchField' => 'child', 'valueField' => 'date'],
				['collection' => 'meetings', 'matchField' => 'child'],
				['collection' => 'meetings', 'matchField' => '', 'valueField' => 'date'],
			] as $bad
		) {
			$dropped = $this->keys(['records' => ['collection' => 'children', 'subtitleLookup' => $bad]]);
			$this->assertArrayNotHasKey('subtitleLookup', $dropped['records']);
		}
	}//end testSubtitleLookupNeedsItsCollectionAndBothFields()

	/**
	 * `perRecord` is kept when it names the page's record collection or its records collection.
	 *
	 * @return void
	 */
	public function testPerRecordNamesTheRecordCollection(): void {
		$entry = ['record' => ['collection' => 'meetings']];

		$this->assertSame(['perRecord' => 'meetings'], $this->keys(['perRecord' => 'meetings'], $entry));
		$this->assertSame(
			['records' => ['collection' => 'children'], 'perRecord' => 'children'],
			$this->keys(['records' => 'children', 'perRecord' => 'children'])
		);
		$this->assertSame([], $this->keys(['perRecord' => 'children'], $entry));
		$this->assertSame([], $this->keys(['perRecord' => 'meetings']));
		$this->assertSame([], $this->keys(['perRecord' => ''], ['record' => ['collection' => '']]));
		$this->assertSame([], $this->keys(['perRecord' => ['meetings']], $entry));
	}//end testPerRecordNamesTheRecordCollection()

	/**
	 * A badge counts a collection of the contribution; one naming any other collection is dropped.
	 *
	 * @return void
	 */
	public function testBadgeCanOnlyCountTheContributionsOwnRows(): void {
		$this->assertSame(['badge' => ['collection' => 'meetings']], $this->keys(['badge' => ['collection' => 'meetings']]));
		$this->assertSame([], $this->keys(['badge' => ['collection' => 'invoices']]));
		$this->assertSame([], $this->keys(['badge' => 'meetings']));
	}//end testBadgeCanOnlyCountTheContributionsOwnRows()

	/**
	 * The badge label is trimmed and kept up to 80 characters; a blank or longer one is dropped.
	 *
	 * @return void
	 */
	public function testBadgeLabelIsTrimmedAndBounded(): void {
		$badge = static fn (mixed $label): array => ['badge' => ['collection' => 'meetings', 'label' => $label]];

		$this->assertSame(
			['badge' => ['collection' => 'meetings', 'label' => '{count} meetings']],
			$this->keys($badge('  {count} meetings  '))
		);
		$this->assertSame(
			['badge' => ['collection' => 'meetings', 'label' => str_repeat('a', 80)]],
			$this->keys($badge(str_repeat('a', 80)))
		);
		$this->assertSame(['badge' => ['collection' => 'meetings']], $this->keys($badge(str_repeat('a', 81))));
		$this->assertSame(['badge' => ['collection' => 'meetings']], $this->keys($badge('   ')));
		$this->assertSame(['badge' => ['collection' => 'meetings']], $this->keys($badge(12)));
	}//end testBadgeLabelIsTrimmedAndBounded()

	/**
	 * A badge `where` keeps each valid field as a list, a single value read as a list of one.
	 *
	 * @return void
	 */
	public function testBadgeWhereKeepsValidFieldsAsLists(): void {
		$page = [
			'badge' => [
				'collection' => 'meetings',
				'where'      => ['status' => 'sent', 'priority' => [1, 2], 'urgent' => true],
			],
		];

		$this->assertSame(
			['status' => ['sent'], 'priority' => [1, 2], 'urgent' => [true]],
			$this->keys($page)['badge']['where']
		);
	}//end testBadgeWhereKeepsValidFieldsAsLists()

	/**
	 * Fields with a bad name or non-scalar values are dropped, and an emptied `where` is dropped whole.
	 *
	 * @return void
	 */
	public function testBadgeWhereDropsBadFieldsAndEmptyMaps(): void {
		$page = [
			'badge' => [
				'collection' => 'meetings',
				'where'      => [
					'status'      => ['sent', 'open'],
					'1bad'        => 'x',
					'has space'   => 'x',
					'mixed'       => ['a', ['b']],
					'nothing'     => [],
					'keyed'       => ['k' => 'v'],
				],
			],
		];
		$this->assertSame(['status' => ['sent', 'open']], $this->keys($page)['badge']['where']);

		foreach ([['x'], [], 'status', ['1bad' => 'x']] as $declared) {
			$this->assertSame(
				['badge' => ['collection' => 'meetings']],
				$this->keys(['badge' => ['collection' => 'meetings', 'where' => $declared]])
			);
		}
	}//end testBadgeWhereDropsBadFieldsAndEmptyMaps()

	/**
	 * A field name of 64 characters is kept and one of 65 is dropped.
	 *
	 * @return void
	 */
	public function testBadgeWhereFieldNameLengthIsBounded(): void {
		$long  = 'a'.str_repeat('b', 63);
		$tooLong = 'a'.str_repeat('b', 64);

		$kept = $this->keys(['badge' => ['collection' => 'meetings', 'where' => [$long => 'x', $tooLong => 'x']]]);

		$this->assertSame([$long => ['x']], $kept['badge']['where']);
	}//end testBadgeWhereFieldNameLengthIsBounded()
}//end class
