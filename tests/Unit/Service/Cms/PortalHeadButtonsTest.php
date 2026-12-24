<?php

/**
 * Unit tests for PortalHeadButtons: a page head's buttons and tabs.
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
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-record-head-may-carry-buttons-that-open-a-call-to-action-of-the-page
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Cms;

use OCA\Portaliq\Service\Cms\PortalHeadButtons;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * A page head's buttons beside the title and its tabs to sibling pages.
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-record-head-may-carry-buttons-that-open-a-call-to-action-of-the-page
 */
#[CoversClass(PortalHeadButtons::class)]
class PortalHeadButtonsTest extends TestCase {

	/**
	 * A button keeps what it opens, its words, a known tone and an icon; others are left out.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-record-head-may-carry-buttons-that-open-a-call-to-action-of-the-page
	 */
	public function testButtonsKeepTargetWordsToneAndIcon(): void {
		$out = (new PortalHeadButtons())->actions(
			actions: [
				['action' => ' newTicket ', 'label' => 'Nieuw ticket', 'labels' => ['en' => 'New ticket', 'nl' => ' '], 'tone' => 'primary', 'icon' => 'Plus'],
				['route' => '/bestellen', 'label' => 'Pakket wijzigen', 'tone' => 'loud', 'icon' => 'not-an-icon'],
				['route' => '//elsewhere.example', 'label' => 'Weg'],
				['action' => 'x'],
				'plain',
			]
		);

		$this->assertSame(
			expected: [
				['action' => 'newTicket', 'label' => 'Nieuw ticket', 'labels' => ['en' => 'New ticket'], 'tone' => 'primary', 'icon' => 'Plus'],
				['route' => '/bestellen', 'label' => 'Pakket wijzigen'],
			],
			actual: $out
		);
		$this->assertSame(expected: [], actual: (new PortalHeadButtons())->actions(actions: 'none'));
	}//end testButtonsKeepTargetWordsToneAndIcon()

	/**
	 * A button may open the address a field of the visitor's own row gives;
	 * a field name that is not a plain name is left out.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/page-head-row-link/specs/portal-contribution-contract/spec.md#requirement-a-page-head-button-may-open-an-address-from-the-visitors-own-row
	 */
	public function testButtonMayOpenAnAddressFromARowField(): void {
		$out = (new PortalHeadButtons())->actions(
			actions: [
				['linkField' => ' host ', 'label' => 'Open de omgeving', 'tone' => 'primary', 'icon' => 'OpenInNew'],
				['linkField' => 'javascript:alert(1)', 'label' => 'Weg'],
				['linkField' => 'host', 'label' => ''],
				['action' => 'createRequest', 'linkField' => 'host', 'label' => 'Actie wint'],
			]
		);

		$this->assertSame(
			expected: [
				['linkField' => 'host', 'label' => 'Open de omgeving', 'tone' => 'primary', 'icon' => 'OpenInNew'],
				['action' => 'createRequest', 'label' => 'Actie wint'],
			],
			actual: $out
		);
	}//end testButtonMayOpenAnAddressFromARowField()

	/**
	 * Tabs keep an in-site route and words, at most six.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/page-head-tabs/specs/portal-contribution-contract/spec.md#requirement-a-page-head-may-draw-tabs-to-its-sibling-pages
	 */
	public function testTabsKeepRouteAndWordsAtMostSix(): void {
		$tabs = [['route' => 'facturen', 'label' => 'Geen pad'], ['route' => '/contract', 'label' => ''], 'plain'];
		for ($i = 1; $i <= 8; $i++) {
			$tabs[] = ['route' => '/tab-'.$i, 'label' => 'Tab '.$i, 'labels' => ['en' => 'Tab '.$i]];
		}

		$out = (new PortalHeadButtons())->tabs(tabs: $tabs);

		$this->assertCount(expectedCount: 6, haystack: $out);
		$this->assertSame(expected: ['route' => '/tab-1', 'label' => 'Tab 1', 'labels' => ['en' => 'Tab 1']], actual: $out[0]);
		$this->assertSame(expected: '/tab-6', actual: $out[5]['route']);
		$this->assertSame(expected: [], actual: (new PortalHeadButtons())->tabs(tabs: null));
	}//end testTabsKeepRouteAndWordsAtMostSix()
}//end class
