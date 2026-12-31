<?php

/**
 * Unit tests for PortalPageHeads.
 *
 * SPDX-License-Identifier: EUPL-1.2
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 *
 * @category  Test
 * @package   OCA\Portaliq
 * @author    Conduction <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 * @link      https://portaliq.conduction.nl
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Cms;

use OCA\Portaliq\Service\Cms\BlockNoteRowFilter;
use OCA\Portaliq\Service\Cms\PortalHeadButtons;
use OCA\Portaliq\Service\Cms\PortalHeadRows;
use OCA\Portaliq\Service\Cms\PortalPageHeads;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * The public projection of a portal's page heads: words, translations and buttons.
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-record-head-may-carry-buttons-that-open-a-call-to-action-of-the-page
 */
#[CoversClass(PortalPageHeads::class)]
#[CoversClass(PortalHeadRows::class)]
#[CoversClass(PortalHeadButtons::class)]
#[UsesClass(BlockNoteRowFilter::class)]
class PortalPageHeadsTest extends TestCase {


	/**
	 * Anything that is no list of heads projects to nothing.
	 *
	 * @return void
	 */
	public function testNoListProjectsToNothing(): void {
		$heads = new PortalPageHeads();
		self::assertSame(expected: [], actual: $heads->project(heads: null));
		self::assertSame(expected: [], actual: $heads->project(heads: 'tickets'));
		self::assertSame(expected: [], actual: $heads->project(heads: [0 => ['eyebrow' => 'x'], 'tickets' => 'x']));
	}//end testNoListProjectsToNothing()


	/**
	 * Eyebrow, lede and their translations are trimmed; empty ones and other keys are left out.
	 *
	 * @return void
	 */
	public function testWordsAndTranslationsAreTrimmed(): void {
		$out = (new PortalPageHeads())->project(
			heads: [
				'tickets' => [
					'eyebrow'      => '  Support ',
					'lede'         => ' ',
					'secret'       => 'never',
					'translations' => [
						'nl' => ['eyebrow' => ' Ondersteuning ', 'lede' => 'Je meldingen'],
						'de' => ['eyebrow' => ' '],
						3    => ['eyebrow' => 'x'],
					],
				],
				'empty'   => ['secret' => 'never'],
			]
		);

		self::assertSame(
			expected: [
				'tickets' => [
					'eyebrow'      => 'Support',
					'translations' => ['nl' => ['eyebrow' => 'Ondersteuning', 'lede' => 'Je meldingen']],
				],
			],
			actual: $out
		);
	}//end testWordsAndTranslationsAreTrimmed()


	/**
	 * A button keeps its action, words, per-language words and a known tone; anything else is left out.
	 *
	 * @return void
	 */
	public function testButtonsKeepActionWordsAndKnownTone(): void {
		$out = (new PortalPageHeads())->project(
			heads: [
				'tickets' => [
					'actions' => [
						[
							'action' => ' new-ticket ',
							'label'  => ' New ticket ',
							'labels' => ['nl' => ' Nieuwe melding ', 'de' => ' ', 0 => 'x'],
							'tone'   => 'primary',
							'href'   => 'https://example.com',
						],
						['action' => 'export', 'label' => 'Export', 'tone' => 'loud', 'labels' => 'nope'],
						['action' => '', 'label' => 'No action'],
						['action' => 'no-words', 'label' => '  '],
						'not-a-button',
					],
				],
			]
		);

		self::assertSame(
			expected: [
				'tickets' => [
					'actions' => [
						[
							'action' => 'new-ticket',
							'label'  => 'New ticket',
							'labels' => ['nl' => 'Nieuwe melding'],
							'tone'   => 'primary',
						],
						['action' => 'export', 'label' => 'Export'],
					],
				],
			],
			actual: $out
		);
	}//end testButtonsKeepActionWordsAndKnownTone()


	/**
	 * A head whose buttons are all invalid, and that has no words, is left out.
	 *
	 * @return void
	 */
	public function testHeadWithOnlyInvalidButtonsIsLeftOut(): void {
		$out = (new PortalPageHeads())->project(
			heads: ['tickets' => ['actions' => [['action' => 'x'], 'y']], 'cases' => ['actions' => 'nope']]
		);
		self::assertSame(expected: [], actual: $out);
	}//end testHeadWithOnlyInvalidButtonsIsLeftOut()

	/**
	 * A button without an action opens a page of the site by its route; a
	 * route that is not a path of the site leaves the button out, and an
	 * action wins over a route.
	 *
	 * @return void
	 */
	public function testButtonWithoutActionOpensARouteOfTheSite(): void {
		$out = (new PortalPageHeads())->project(
			heads: [
				'shillinq:salesInvoices' => [
					'actions' => [
						['route' => ' /bestellen ', 'label' => 'Pakket wijzigen', 'labels' => ['en' => 'Change package']],
						['action' => 'createRequest', 'route' => '/bestellen', 'label' => 'Ticket'],
						['route' => 'https://example.com/x', 'label' => 'Away'],
						['route' => '//example.com', 'label' => 'Protocol relative'],
						['route' => 'javascript:alert(1)', 'label' => 'Script'],
						['route' => '/with space', 'label' => 'Space'],
						['route' => '/bestellen', 'label' => ' '],
					],
				],
			]
		);

		self::assertSame(
			expected: [
				'shillinq:salesInvoices' => [
					'actions' => [
						['route' => '/bestellen', 'label' => 'Pakket wijzigen', 'labels' => ['en' => 'Change package']],
						['action' => 'createRequest', 'label' => 'Ticket'],
					],
				],
			],
			actual: $out
		);
	}//end testButtonWithoutActionOpensARouteOfTheSite()

	/**
	 * A head keeps its tabs to sibling pages: a route of the site and words,
	 * at most six; a tab without either is left out, and a head with only
	 * tabs is still a head.
	 *
	 * @return void
	 */
	public function testHeadKeepsTabsToSiblingPages(): void {
		$tabs = [
			['route' => ' /mijn/shillinq/salesInvoices ', 'label' => 'Facturen', 'labels' => ['en' => 'Invoices', 'de' => ' ']],
			['route' => 'https://example.com', 'label' => 'Away'],
			['route' => '/mijn/usage', 'label' => ' '],
			'not a tab',
		];
		for ($i = 0; $i < 7; $i++) {
			$tabs[] = ['route' => '/p'.$i, 'label' => 'P'.$i];
		}

		$out = (new PortalPageHeads())->project(heads: ['pipelinq:contracts' => ['tabs' => $tabs]]);

		$kept = $out['pipelinq:contracts']['tabs'];
		self::assertCount(expectedCount: 6, haystack: $kept);
		self::assertSame(
			expected: ['route' => '/mijn/shillinq/salesInvoices', 'label' => 'Facturen', 'labels' => ['en' => 'Invoices']],
			actual: $kept[0]
		);
		self::assertSame(expected: ['route' => '/p0', 'label' => 'P0'], actual: $kept[1]);
		self::assertSame(expected: [], actual: (new PortalPageHeads())->project(heads: ['x' => ['tabs' => 'nope']]));
	}//end testHeadKeepsTabsToSiblingPages()


	/**
	 * A head keeps the own rows that fill it (at most three, each an app and a
	 * collection id) and its filled title and lede, also per language.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/page-head-from-rows/specs/portal-contribution-contract/spec.md#requirement-a-page-head-may-fill-its-title-and-lede-from-the-visitors-own-rows
	 */
	public function testRowsAndFilledWordsAreKept(): void {
		$out = (new PortalPageHeads())->project(
			heads: [
				'shillinq:salesInvoices' => [
					'filledTitle'  => ' € {valuePerInterval} per maand ',
					'filledLede'   => 'Je factuur gaat naar {email}.',
					'rows'         => [
						['app' => 'pipelinq', 'collection' => 'clientContracts'],
						['app' => ' pipelinq ', 'collection' => 'clientOrganisation'],
						['app' => 'Bad App', 'collection' => 'x'],
						['app' => 'pipelinq', 'collection' => '../etc'],
						'nope',
						['app' => 'shillinq', 'collection' => 'salesInvoices'],
						['app' => 'stackiq', 'collection' => 'clientEnvironments'],
					],
					'translations' => [
						'en' => ['filledTitle' => '€ {valuePerInterval} a month'],
					],
				],
			]
		);

		self::assertSame(
			expected: [
				'shillinq:salesInvoices' => [
					'filledTitle'  => '€ {valuePerInterval} per maand',
					'filledLede'   => 'Je factuur gaat naar {email}.',
					'translations' => ['en' => ['filledTitle' => '€ {valuePerInterval} a month']],
					'rows'         => [
						['app' => 'pipelinq', 'collection' => 'clientContracts'],
						['app' => 'pipelinq', 'collection' => 'clientOrganisation'],
						['app' => 'shillinq', 'collection' => 'salesInvoices'],
					],
				],
			],
			actual: $out
		);
	}//end testRowsAndFilledWordsAreKept()


	/**
	 * A head keeps its filled eyebrow beside the filled title and lede, one
	 * template or a list of up to three, also per language.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/page-head-eyebrow-from-rows/specs/portal-contribution-contract/spec.md#requirement-a-page-head-may-fill-its-eyebrow-from-the-visitors-own-rows
	 */
	public function testFilledEyebrowIsKept(): void {
		$out = (new PortalPageHeads())->project(
			heads: [
				'stackiq:clientEnvironments' => [
					'eyebrow'       => 'Omgeving · {organisationName}',
					'filledEyebrow' => ' Omgeving · {host} ',
					'rows'          => [['app' => 'stackiq', 'collection' => 'clientEnvironments']],
					'translations'  => ['en' => ['filledEyebrow' => ['Environment · {host}', '', 'a', 'b', 'c', 'd']]],
				],
			]
		);

		$head = $out['stackiq:clientEnvironments'];
		self::assertSame(expected: 'Omgeving · {organisationName}', actual: $head['eyebrow']);
		self::assertSame(expected: 'Omgeving · {host}', actual: $head['filledEyebrow']);
		self::assertSame(expected: ['Environment · {host}', 'a', 'b', 'c'], actual: $head['translations']['en']['filledEyebrow']);
	}//end testFilledEyebrowIsKept()


	/**
	 * Rows that are no list keep nothing; a head with only rows still projects.
	 *
	 * @return void
	 */
	public function testRowsThatAreNoListAreLeftOut(): void {
		$heads = new PortalPageHeads();
		self::assertSame(expected: [], actual: $heads->project(heads: ['x' => ['rows' => 'pipelinq']]));
		self::assertSame(
			expected: ['x' => ['rows' => [['app' => 'pipelinq', 'collection' => 'clientOrganisation']]]],
			actual: $heads->project(heads: ['x' => ['rows' => [['app' => 'pipelinq', 'collection' => 'clientOrganisation']]]])
		);
	}//end testRowsThatAreNoListAreLeftOut()


	/**
	 * A template may be a list tried in order, and a row may carry an every rule
	 * (board commonground/PtInvoices "alles betaald"); half rules are left out.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/page-head-from-rows/specs/portal-contribution-contract/spec.md#requirement-a-page-head-may-say-what-holds-for-every-own-row
	 */
	public function testTemplateListsAndEveryRules(): void {
		$out = (new PortalPageHeads())->project(
			heads: [
				'inv' => [
					'filledTitle' => [' € {valuePerInterval} per maand, {allPaid} ', '', 7, '€ {valuePerInterval} per maand', 'c', 'd', 'e'],
					'filledLede'  => [],
					'rows'        => [
						[
							'app'        => 'shillinq',
							'collection' => 'salesInvoices',
							'every'      => [
								'field'  => 'lifecycleState',
								'values' => ['paid', ' ', 3],
								'as'     => 'allPaid',
								'word'   => ' alles betaald ',
								'words'  => ['en' => 'all paid', 0 => 'x', 'de' => ' '],
							],
						],
						['app' => 'shillinq', 'collection' => 'salesInvoices', 'every' => ['field' => 'bad field', 'values' => ['a'], 'as' => 'x', 'word' => 'w']],
						['app' => 'shillinq', 'collection' => 'salesInvoices', 'every' => ['field' => 'state', 'values' => [], 'as' => 'x', 'word' => 'w']],
					],
				],
			]
		);

		self::assertSame(
			expected: [
				'inv' => [
					'filledTitle' => ['€ {valuePerInterval} per maand, {allPaid}', '€ {valuePerInterval} per maand', 'c', 'd'],
					'rows'        => [
						[
							'app'        => 'shillinq',
							'collection' => 'salesInvoices',
							'every'      => [
								'field'  => 'lifecycleState',
								'values' => ['paid'],
								'as'     => 'allPaid',
								'word'   => 'alles betaald',
								'words'  => ['en' => 'all paid'],
							],
						],
						['app' => 'shillinq', 'collection' => 'salesInvoices'],
						['app' => 'shillinq', 'collection' => 'salesInvoices'],
					],
				],
			],
			actual: $out
		);
	}//end testTemplateListsAndEveryRules()


	/**
	 * A row may carry count rules (board commonground/PtTickets "4 open, 1
	 * wacht op jou"): whole ones only, at most three.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/page-head-row-counts/specs/portal-contribution-contract/spec.md#requirement-a-page-head-may-count-the-visitors-own-rows-per-state
	 */
	public function testCountRules(): void {
		$out = (new PortalPageHeads())->project(
			heads: [
				'tickets' => [
					'filledTitle' => '{openCount} open',
					'rows'        => [
						[
							'app'        => 'pipelinq',
							'collection' => 'clientRequests',
							'counts'     => [
								['field' => 'status', 'values' => [], 'as' => 'a'],
								['field' => 'bad field', 'values' => ['x'], 'as' => 'b'],
								'no rule',
								['field' => 'status', 'values' => [' open ', 3, ' '], 'as' => 'openCount'],
								['field' => 'status', 'values' => ['awaiting_customer'], 'as' => 'waitingCount'],
								['field' => 'status', 'values' => ['closed'], 'as' => 'closedCount'],
								['field' => 'status', 'values' => ['new'], 'as' => 'newCount'],
							],
						],
						['app' => 'pipelinq', 'collection' => 'clientRequests', 'counts' => 'all'],
					],
				],
			]
		);

		self::assertSame(
			expected: [
				'tickets' => [
					'filledTitle' => '{openCount} open',
					'rows'        => [
						[
							'app'        => 'pipelinq',
							'collection' => 'clientRequests',
							'counts'     => [
								['field' => 'status', 'values' => ['open'], 'as' => 'openCount'],
								['field' => 'status', 'values' => ['awaiting_customer'], 'as' => 'waitingCount'],
								['field' => 'status', 'values' => ['closed'], 'as' => 'closedCount'],
							],
						],
						['app' => 'pipelinq', 'collection' => 'clientRequests'],
					],
				],
			],
			actual: $out
		);
	}//end testCountRules()


	/**
	 * A row may carry size rules (board conduction/PtEnvironment "met zeven
	 * apps"): whole ones only, at most three, spelled only when true.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/page-head-list-sizes/specs/portal-contribution-contract/spec.md#requirement-a-page-head-may-name-how-many-items-a-list-of-the-visitors-own-row-holds
	 */
	public function testSizeRules(): void {
		$out = (new PortalPageHeads())->project(
			heads: [
				'stackiq:clientEnvironments' => [
					'filledLede' => 'Met {appCount} apps',
					'rows'       => [
						[
							'app'        => 'stackiq',
							'collection' => 'clientEnvironments',
							'sizes'      => [
								['field' => 'apps'],
								['field' => 'bad field', 'as' => 'b'],
								'no rule',
								['field' => ' apps ', 'as' => 'appCount', 'asOne' => ' appOne ', 'spelled' => true],
								['field' => 'otherHosts', 'asOne' => 'bad one', 'as' => 'hostCount', 'spelled' => 'yes'],
								['field' => 'apps', 'as' => 'thirdCount'],
								['field' => 'apps', 'as' => 'fourthCount'],
							],
						],
						['app' => 'stackiq', 'collection' => 'clientEnvironments', 'sizes' => 'all'],
						[
							'app'        => 'stackiq',
							'collection' => 'clientMaintenance',
							'sizes'      => [['field' => 'bad field', 'as' => 'x']],
							'counts'     => [['field' => 'status', 'values' => [], 'as' => 'y']],
						],
					],
				],
			]
		);

		self::assertSame(
			expected: [
				'stackiq:clientEnvironments' => [
					'filledLede' => 'Met {appCount} apps',
					'rows'       => [
						[
							'app'        => 'stackiq',
							'collection' => 'clientEnvironments',
							'sizes'      => [
								['field' => 'apps', 'as' => 'appCount', 'spelled' => true, 'asOne' => 'appOne'],
								['field' => 'otherHosts', 'as' => 'hostCount', 'spelled' => false],
								['field' => 'apps', 'as' => 'thirdCount', 'spelled' => false],
							],
						],
						['app' => 'stackiq', 'collection' => 'clientEnvironments'],
						['app' => 'stackiq', 'collection' => 'clientMaintenance'],
					],
				],
			],
			actual: $out
		);
	}//end testSizeRules()
}//end class
