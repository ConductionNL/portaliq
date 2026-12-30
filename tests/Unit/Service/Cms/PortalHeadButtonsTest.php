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

use OCA\Portaliq\Service\Cms\BlockNoteRowFilter;
use OCA\Portaliq\Service\Cms\PortalHeadButtons;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * A page head's buttons beside the title and its tabs to sibling pages.
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-record-head-may-carry-buttons-that-open-a-call-to-action-of-the-page
 */
#[CoversClass(PortalHeadButtons::class)]
#[UsesClass(BlockNoteRowFilter::class)]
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
	 * A button naming a row action keeps a well-formed `fromRow`, its values as
	 * text; a malformed one, or one on a route button, is left out.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/head-button-opens-a-row-action/specs/portal-contribution-contract/spec.md#requirement-a-page-head-button-may-open-a-row-action-on-the-first-row-that-matches
	 */
	public function testActionButtonKeepsAWellFormedFromRow(): void {
		$out = (new PortalHeadButtons())->actions(
			actions: [
				['action' => 'revealCredential', 'fromRow' => ['field' => 'status', 'in' => ['sent', 7]], 'label' => 'Bekijk wat klaarstaat'],
				['action' => 'revealCredential', 'fromRow' => ['field' => 'not a field', 'in' => ['sent']], 'label' => 'Kapot'],
				['action' => 'revealCredential', 'fromRow' => ['field' => 'status', 'in' => []], 'label' => 'Leeg'],
				['route' => '/bestellen', 'fromRow' => ['field' => 'status', 'in' => ['sent']], 'label' => 'Route'],
			]
		);

		$this->assertSame(
			expected: [
				['action' => 'revealCredential', 'label' => 'Bekijk wat klaarstaat', 'fromRow' => ['field' => 'status', 'in' => ['sent', '7']]],
				['action' => 'revealCredential', 'label' => 'Kapot'],
				['action' => 'revealCredential', 'label' => 'Leeg'],
				['route' => '/bestellen', 'label' => 'Route'],
			],
			actual: $out
		);
	}//end testActionButtonKeepsAWellFormedFromRow()

	/**
	 * A button without an action or route keeps a valid `hostField`, a field of
	 * the visitor's own row; an invalid field name keeps nothing.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/page-head-eyebrow-from-rows/specs/portal-contribution-contract/spec.md#requirement-a-page-head-button-may-open-the-host-the-visitors-own-row-holds
	 */
	public function testButtonKeepsAHostField(): void {
		$out = (new PortalHeadButtons())->actions(
			actions: [
				['hostField' => ' host ', 'label' => 'Open de omgeving', 'icon' => 'OpenInNew'],
				['hostField' => 'bad field', 'label' => 'Weg'],
				['route' => '/aanvragen', 'hostField' => 'host', 'label' => 'Vraag een app aan'],
			]
		);

		$this->assertSame(
			expected: [
				['hostField' => 'host', 'label' => 'Open de omgeving', 'icon' => 'OpenInNew'],
				['route' => '/aanvragen', 'label' => 'Vraag een app aan'],
			],
			actual: $out
		);
	}//end testButtonKeepsAHostField()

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

	/**
	 * A tab keeps the name of the head-row count it shows, only a well-formed one.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/page-head-tab-count/specs/portal-contribution-contract/spec.md#requirement-a-page-head-tab-may-show-a-count-of-the-visitors-own-rows
	 */
	public function testTabsKeepAWellFormedCountName(): void {
		$out = (new PortalHeadButtons())->tabs(
			tabs: [
				['route' => '/mijn/keepiq/credentialHandovers', 'label' => 'Toegangsgegevens', 'count' => ' openHandovers '],
				['route' => '/mijn/x', 'label' => 'X', 'count' => 'not a name'],
				['route' => '/mijn/y', 'label' => 'Y', 'count' => ['openHandovers']],
			]
		);

		$this->assertSame(expected: 'openHandovers', actual: $out[0]['count']);
		$this->assertArrayNotHasKey(key: 'count', array: $out[1]);
		$this->assertArrayNotHasKey(key: 'count', array: $out[2]);
	}//end testTabsKeepAWellFormedCountName()
}//end class
