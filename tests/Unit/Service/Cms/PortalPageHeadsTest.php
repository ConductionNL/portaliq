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

use OCA\Portaliq\Service\Cms\PortalPageHeads;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * The public projection of a portal's page heads: words, translations and buttons.
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-record-head-may-carry-buttons-that-open-a-call-to-action-of-the-page
 */
#[CoversClass(PortalPageHeads::class)]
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
}//end class
