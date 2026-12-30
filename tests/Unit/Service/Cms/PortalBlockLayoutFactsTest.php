<?php

/**
 * Unit tests for PortalBlockLayoutFacts.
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
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-detail-field-may-read-as-link-rows
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Cms;

use OCA\Portaliq\Service\Cms\PortalBlockLayoutFacts;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The detail block's facts: what is kept and how many.
 */
class PortalBlockLayoutFactsTest extends TestCase {

	private PortalBlockLayoutFacts $facts;

	protected function setUp(): void {
		$this->facts = new PortalBlockLayoutFacts();
	}//end setUp()

	public function testAnEntryWithoutFactKeysKeepsNothing(): void {
		$this->assertSame(expected: [], actual: $this->facts->forEntry(entry: []));
		$this->assertSame(expected: [], actual: $this->facts->forEntry(entry: ['fieldOrder' => 'title', 'joinFacts' => 'x', 'kindRoutes' => 'x', 'apartFields' => 7]));
	}//end testAnEntryWithoutFactKeysKeepsNothing()

	public function testFieldOrderKeepsValidUniqueNamesUpToTwenty(): void {
		$names = array_map(static fn (int $i): string => 'field'.$i, range(1, 25));
		$out   = $this->facts->forEntry(entry: ['fieldOrder' => ['title', 'title', '1bad', 'has space', 7, 'status:Klaar', ...$names]]);

		$this->assertSame(expected: ['title', 'status:Klaar', ...array_slice($names, 0, 18)], actual: $out['fieldOrder']);
		$this->assertCount(expectedCount: 20, haystack: $out['fieldOrder']);
	}//end testFieldOrderKeepsValidUniqueNamesUpToTwenty()

	public function testApartFieldsDropValueQualifiedNames(): void {
		$out = $this->facts->forEntry(entry: ['apartFields' => ['description', 'status:Klaar', 'x y']]);

		$this->assertSame(expected: ['apartFields' => ['description']], actual: $out);
		$this->assertSame(expected: [], actual: $this->facts->forEntry(entry: ['apartFields' => ['status:Klaar']]));
	}//end testApartFieldsDropValueQualifiedNames()

	public function testAJoinKeepsItsFieldFactsLabelTemplateAndLanguages(): void {
		$out = $this->facts->forEntry(
			entry: [
				'joinFacts' => [
					[
						'field'     => 'period',
						'facts'     => [' startDate ', 'endDate', 'endDate', '', 3],
						'label'     => ' Looptijd ',
						'template'  => '{0} tot {1}',
						'labels'    => ['en' => 'Term', 'english' => 'x', 'de' => '', 'fr' => str_repeat('a', 121), 5 => 'y'],
						'templates' => ['en' => '{0} to {1}', 'de' => 'nur {0}'],
					],
				],
			]
		);

		$this->assertSame(
			expected: [
				'joinFacts' => [
					[
						'field'     => 'period',
						'facts'     => ['startDate', 'endDate'],
						'label'     => 'Looptijd',
						'template'  => '{0} tot {1}',
						'labels'    => ['en' => 'Term'],
						'templates' => ['en' => '{0} to {1}'],
					],
				],
			],
			actual: $out
		);
	}//end testAJoinKeepsItsFieldFactsLabelTemplateAndLanguages()

	public function testAJoinWithoutLanguagesCarriesNone(): void {
		$out = $this->facts->forEntry(entry: ['joinFacts' => [['field' => 'p', 'facts' => ['a', 'b'], 'label' => 'L', 'template' => '{0}{1}', 'labels' => 'x']]]);

		$this->assertSame(expected: [['field' => 'p', 'facts' => ['a', 'b'], 'label' => 'L', 'template' => '{0}{1}']], actual: $out['joinFacts']);
	}//end testAJoinWithoutLanguagesCarriesNone()

	/**
	 * @return array<string, array{0: mixed}>
	 */
	public static function refusedJoins(): array {
		$good = ['field' => 'p', 'facts' => ['a', 'b'], 'label' => 'L', 'template' => '{0} {1}'];
		return [
			'not an array'          => ['x'],
			'facts not a list'      => [[...$good, 'facts' => 'a']],
			'bad field'             => [[...$good, 'field' => '1p']],
			'dotted field'          => [[...$good, 'field' => 'a.b']],
			'empty label'           => [[...$good, 'label' => ' ']],
			'label too long'        => [[...$good, 'label' => str_repeat('a', 121)]],
			'template without {1}'  => [[...$good, 'template' => '{0}']],
			'one fact'              => [[...$good, 'facts' => ['a', 'a']]],
			'five facts'            => [[...$good, 'facts' => ['a', 'b', 'c', 'd', 'e']]],
			'label not a string'    => [[...$good, 'label' => 5]],
		];
	}//end refusedJoins()

	#[DataProvider('refusedJoins')]
	public function testAMalformedJoinIsLeftOut(mixed $join): void {
		$this->assertSame(expected: [], actual: $this->facts->forEntry(entry: ['joinFacts' => [$join]]));
	}//end testAMalformedJoinIsLeftOut()

	public function testFourFactsJoinAndJoinsStopAtFive(): void {
		$join = ['field' => 'p', 'facts' => ['a', 'b', 'c', 'd'], 'label' => 'L', 'template' => '{0} {1}'];
		$out  = $this->facts->forEntry(entry: ['joinFacts' => array_fill(0, 7, $join)]);

		$this->assertCount(expectedCount: 5, haystack: $out['joinFacts']);
		$this->assertSame(expected: ['a', 'b', 'c', 'd'], actual: $out['joinFacts'][0]['facts']);
	}//end testFourFactsJoinAndJoinsStopAtFive()

	public function testKindRoutesKeepSiteRelativeRoutesForValidKinds(): void {
		$out = $this->facts->forEntry(
			entry: [
				'kindRoutes' => [
					'agreement' => ' /mijn/contracten ',
					'ticket'    => '/mijn/tickets',
					'Bad'       => '/x',
					'foreign'   => '//evil.example/x',
					'relative'  => 'mijn/x',
					'slashes'   => '/a\\b',
					'number'    => 5,
					'long'      => '/'.str_repeat('a', 120),
				],
			]
		);

		$this->assertSame(expected: ['kindRoutes' => ['agreement' => '/mijn/contracten', 'ticket' => '/mijn/tickets']], actual: $out);
	}//end testKindRoutesKeepSiteRelativeRoutesForValidKinds()

	public function testKindRoutesMustBeAMapAndStopAtTen(): void {
		$this->assertSame(expected: [], actual: $this->facts->forEntry(entry: ['kindRoutes' => ['/a', '/b']]));

		$routes = [];
		foreach (range(1, 12) as $i) {
			$routes['kind'.$i] = '/r'.$i;
		}

		$out = $this->facts->forEntry(entry: ['kindRoutes' => $routes]);
		$this->assertCount(expectedCount: 10, haystack: $out['kindRoutes']);
		$this->assertSame(expected: '/r1', actual: $out['kindRoutes']['kind1']);
	}//end testKindRoutesMustBeAMapAndStopAtTen()

	/**
	 * At most five joins are kept, in order, and an entry without facts keeps nothing.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-detail-field-may-read-as-link-rows
	 *
	 * @return void
	 */
	public function testAtMostFiveJoinsAreKept(): void {
		$joins = [];
		foreach (range(start: 1, end: 7) as $n) {
			$joins[] = ['field' => 'portalFacts', 'facts' => ["Van $n", "Tot $n"], 'label' => "Periode $n", 'template' => '{1} tot {2}'];
		}

		$out = (new PortalBlockLayoutFacts())->forEntry(entry: ['joinFacts' => $joins]);

		$this->assertSame(expected: ['joinFacts'], actual: array_keys($out));
		$this->assertSame(
			expected: ['Periode 1', 'Periode 2', 'Periode 3', 'Periode 4', 'Periode 5'],
			actual: array_column($out['joinFacts'], 'label')
		);
		$this->assertSame(expected: [], actual: (new PortalBlockLayoutFacts())->forEntry(entry: []));
	}//end testAtMostFiveJoinsAreKept()
	/**
	 * A join needs a label, a template holding {1} and two to four distinct facts;
	 * its per-language labels and templates are kept only when they hold what they must.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-detail-field-may-read-as-link-rows
	 *
	 * @return void
	 */
	public function testAJoinNeedsItsLabelTemplateAndTwoToFourFacts(): void {
		$base  = ['field' => 'portalFacts', 'facts' => ['Van', 'Tot'], 'label' => 'Periode', 'template' => '{1} tot {2}'];
		$joins = [
			$base,
			['facts' => ['Van']] + $base,
			['facts' => ['Van', 'Van']] + $base,
			['facts' => ['A', 'B', 'C', 'D', 'E']] + $base,
			['facts' => ['A', 'B', 'C', 'D']] + $base,
			['label' => ''] + $base,
			['template' => 'zonder'] + $base,
			['labels' => ['en' => 'Period'], 'templates' => ['en' => 'zonder', 'en-GB' => '{1} to {2}']] + $base,
		];

		$out = (new PortalBlockLayoutFacts())->forEntry(entry: ['joinFacts' => $joins]);

		$this->assertSame(expected: [['Van', 'Tot'], ['A', 'B', 'C', 'D'], ['Van', 'Tot']], actual: array_column($out['joinFacts'], 'facts'));
		$this->assertSame(expected: ['en' => 'Period'], actual: $out['joinFacts'][2]['labels']);
		$this->assertSame(expected: ['en-GB' => '{1} to {2}'], actual: $out['joinFacts'][2]['templates']);
		$this->assertArrayNotHasKey(key: 'labels', array: $out['joinFacts'][0]);
		$this->assertArrayNotHasKey(key: 'templates', array: $out['joinFacts'][0]);
	}//end testAJoinNeedsItsLabelTemplateAndTwoToFourFacts()

	/**
	 * The actions a detail card leaves out are kept as names, never ones with a colon.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/ticket-page-matches-board/specs/portal-contribution-contract/spec.md
	 */
	public function testTheActionsADetailCardLeavesOutAreKeptAsNames(): void {
		$out = $this->facts->forEntry(entry: ['omitActions' => ['answerRequest', 'a:b', '', 3]]);

		$this->assertSame(expected: ['omitActions' => ['answerRequest']], actual: $out);
		$this->assertSame(expected: [], actual: $this->facts->forEntry(entry: ['omitActions' => 'answerRequest']));
	}//end testTheActionsADetailCardLeavesOutAreKeptAsNames()
}//end class
