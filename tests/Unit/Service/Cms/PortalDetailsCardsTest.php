<?php

/**
 * Tests for PortalDetailsCards: the portal's own cards at the end of My details.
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
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-word-its-own-cards-at-the-end-of-my-details
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Cms;

use OCA\Portaliq\Service\Cms\PortalDetailsCards;
use OCA\Portaliq\Service\Cms\PortalShell;
use PHPUnit\Framework\TestCase;

/**
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-word-its-own-cards-at-the-end-of-my-details
 */
class PortalDetailsCardsTest extends TestCase {

	/**
	 * The Zuidwaard privacy card keeps its heading, rows, link and English.
	 *
	 * @return void
	 */
	public function testACardKeepsItsWordsRowsLinkAndLanguages(): void {
		$cards = (new PortalDetailsCards())->project(
			cards: [
				[
					'title'        => ' Je gegevens en privacy ',
					'rows'         => [
						['title' => 'Wie wat ziet', 'meta' => 'niemand anders', 'route' => '/privacy'],
						['title' => 'Vraag om verwijdering', 'route' => 'https://elders.example/'],
						['meta' => 'geen titel'],
					],
					'text'         => 'Staat in de {link}.',
					'link'         => ['label' => 'privacyverklaring', 'route' => '/privacy'],
					'translations' => [
						'en'  => ['title' => 'Your data and privacy', 'rows' => [['title' => 'Who sees what', 'route' => '/elders']], 'label' => 'privacy statement'],
						'x y' => ['title' => 'no'],
						'de'  => 'no',
					],
				],
			]
		);

		$this->assertSame(
			expected: [
				[
					'title'        => 'Je gegevens en privacy',
					'rows'         => [
						['title' => 'Wie wat ziet', 'meta' => 'niemand anders', 'route' => '/privacy'],
						['title' => 'Vraag om verwijdering', 'meta' => ''],
					],
					'text'         => 'Staat in de {link}.',
					'link'         => ['label' => 'privacyverklaring', 'route' => '/privacy'],
					'translations' => [
						'en' => [
							'title' => 'Your data and privacy',
							'rows'  => [['title' => 'Who sees what', 'meta' => '']],
							'text'  => '',
							'label' => 'privacy statement',
						],
					],
				],
			],
			actual: $cards
		);
	}//end testACardKeepsItsWordsRowsLinkAndLanguages()

	/**
	 * A card without a heading, a link outside the site and anything not a list are left out.
	 *
	 * @return void
	 */
	public function testMalformedCardsAreLeftOut(): void {
		$project = new PortalDetailsCards();
		$this->assertSame(expected: [], actual: $project->project(cards: null));
		$this->assertSame(expected: [], actual: $project->project(cards: ['a' => ['title' => 'X']]));
		$this->assertSame(expected: [], actual: $project->project(cards: [['text' => 'no heading'], 'x']));

		$one = $project->project(cards: [['title' => 'X', 'link' => ['label' => 'y', 'route' => '//elders.example']]]);
		$this->assertSame(expected: [['title' => 'X', 'rows' => [], 'text' => '']], actual: $one);

		$many = $project->project(cards: array_fill(0, 5, ['title' => 'X']));
		$this->assertCount(expectedCount: PortalDetailsCards::MAX_CARDS, haystack: $many);
	}//end testMalformedCardsAreLeftOut()

	/**
	 * A card keeps at most six rows, a row that is not a list entry or has a
	 * title that is not text is left out, and a translation that words
	 * nothing is dropped.
	 *
	 * @return void
	 */
	public function testRowsAreCappedAndEmptyTranslationsDropped(): void {
		$rows = array_merge(['not a row', ['title' => ['x']]], array_fill(0, 8, ['title' => 'R']));

		$cards = (new PortalDetailsCards())->project(cards: [[
			'title' => 'X',
			'rows' => $rows,
			'translations' => ['en' => ['title' => ''], 'de' => ['label' => 'Alles']],
		]]);

		$this->assertCount(expectedCount: PortalDetailsCards::MAX_ROWS, haystack: $cards[0]['rows']);
		$this->assertSame(expected: ['title' => 'R', 'meta' => ''], actual: $cards[0]['rows'][0]);
		$this->assertSame(expected: ['de' => ['title' => '', 'rows' => [], 'text' => '', 'label' => 'Alles']], actual: $cards[0]['translations']);
	}//end testRowsAreCappedAndEmptyTranslationsDropped()

	/**
	 * The shell serves the cards to the site.
	 *
	 * @return void
	 */
	public function testTheShellServesTheCards(): void {
		$shell = new PortalShell();
		$this->assertSame(expected: [], actual: $shell->project(portal: [])['detailsCards']);
		$out = $shell->project(portal: ['detailsCards' => [['title' => 'Je gegevens en privacy']]]);
		$this->assertSame(expected: 'Je gegevens en privacy', actual: $out['detailsCards'][0]['title']);
	}//end testTheShellServesTheCards()
	/**
	 * A row keeps `action: exportAll` and nothing else as its action
	 * (download-everything-we-hold).
	 *
	 * @return void
	 *
	 * @spec openspec/changes/archive/2026-12-05-download-everything-we-hold/tasks.md#2
	 */
	public function testARowKeepsOnlyTheExportAction(): void {
		$cards = (new PortalDetailsCards())->project(
			cards: [
				[
					'title' => 'Je gegevens en privacy',
					'rows'  => [
						['title' => 'Download alles', 'action' => 'exportAll'],
						['title' => 'Verwijder alles', 'action' => 'eraseAll'],
					],
				],
			]
		);

		$this->assertSame(
			expected: [
				['title' => 'Download alles', 'meta' => '', 'action' => 'exportAll'],
				['title' => 'Verwijder alles', 'meta' => ''],
			],
			actual: $cards[0]['rows']
		);
	}//end testARowKeepsOnlyTheExportAction()
}//end class
