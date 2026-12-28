<?php

/**
 * Tests for the inbox part of a portal's shell.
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
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Cms;

use OCA\Portaliq\Service\Cms\PortalGreetingLineParts;
use OCA\Portaliq\Service\Cms\PortalGreetingShell;
use OCA\Portaliq\Service\Cms\PortalInboxEmptyState;
use OCA\Portaliq\Service\Cms\PortalInboxShell;
use OCA\Portaliq\Service\Cms\PortalInboxSplitLayout;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * PortalInboxShell: what a portal declares about its inbox, kept to what the page can draw.
 */
#[CoversClass(PortalInboxShell::class)]
#[UsesClass(PortalGreetingShell::class)]
#[UsesClass(PortalGreetingLineParts::class)]
#[UsesClass(PortalInboxSplitLayout::class)]
#[UsesClass(PortalInboxEmptyState::class)]
class PortalInboxShellPr5613Test extends TestCase {

	/**
	 * Project a portal's declaration.
	 *
	 * @param array<string, mixed> $portal The portal.
	 *
	 * @return array<string, mixed> The inbox part.
	 */
	private function project(array $portal): array {
		return (new PortalInboxShell())->project(portal: $portal);
	}//end project()

	/**
	 * A portal that says nothing about its inbox gets the plain inbox.
	 *
	 * @return void
	 */
	public function testAPortalWithoutInboxWordsGetsThePlainInbox(): void {
		$out = $this->project(portal: []);

		$this->assertFalse(condition: $out['inboxTabs']);
		$this->assertFalse(condition: $out['inboxFromLine']);
		$this->assertNull(actual: $out['inboxSplit']);
		$this->assertSame(expected: [], actual: $out['detailsNotices']);
	}//end testAPortalWithoutInboxWordsGetsThePlainInbox()

	/**
	 * The two flags are on only when the portal says exactly true.
	 *
	 * @return void
	 */
	public function testTheFlagsAreOnlyOnForTrue(): void {
		$on = $this->project(portal: ['inboxTabs' => true, 'inboxFromLine' => true]);
		$off = $this->project(portal: ['inboxTabs' => 'true', 'inboxFromLine' => 1]);

		$this->assertTrue(condition: $on['inboxTabs']);
		$this->assertTrue(condition: $on['inboxFromLine']);
		$this->assertFalse(condition: $off['inboxTabs']);
		$this->assertFalse(condition: $off['inboxFromLine']);
	}//end testTheFlagsAreOnlyOnForTrue()

	/**
	 * The notice kinds keep their order, appear once and leave out what the page does not know.
	 *
	 * @return void
	 */
	public function testTheNoticeKindsAreKnownOnesOnce(): void {
		$out = $this->project(portal: ['detailsNotices' => ['news', 'bogus', 'case.updated', 'news', 7]]);

		$this->assertSame(expected: ['news', 'case.updated'], actual: $out['detailsNotices']);
	}//end testTheNoticeKindsAreKnownOnesOnce()

	/**
	 * Notices that are no list draw nothing.
	 *
	 * @return void
	 */
	public function testNoticesThatAreNoListAreLeftOut(): void {
		$this->assertSame(expected: [], actual: $this->project(portal: ['detailsNotices' => 'news'])['detailsNotices']);
		$this->assertSame(expected: [], actual: $this->project(portal: ['detailsNotices' => ['a' => 'news']])['detailsNotices']);
	}//end testNoticesThatAreNoListAreLeftOut()

	/**
	 * A split that is no object keeps the cards.
	 *
	 * @return void
	 */
	public function testASplitThatIsNoObjectKeepsTheCards(): void {
		$this->assertNull(actual: $this->project(portal: ['inboxSplit' => 'yes'])['inboxSplit']);
	}//end testASplitThatIsNoObjectKeepsTheCards()

	/**
	 * The notes and the sender mark are cut to their length and trimmed.
	 *
	 * @return void
	 */
	public function testTheSplitWordsAreTrimmedAndCut(): void {
		$split = $this->project(
			portal: [
				'inboxSplit' => [
					'intro'      => '  '.str_repeat('a', 400).'  ',
					'senderMark' => 'ABCDEFGHIJ',
					'listNote'   => '  Alles  ',
				],
			]
		)['inboxSplit'];

		$this->assertSame(expected: str_repeat('a', 300), actual: $split['intro']);
		$this->assertSame(expected: 'ABCDEFGH', actual: $split['senderMark']);
		$this->assertSame(expected: 'Alles', actual: $split['listNote']);
		$this->assertSame(expected: '', actual: $split['detailNote']);
	}//end testTheSplitWordsAreTrimmedAndCut()

	/**
	 * A mark is kept only when it is an SVG path.
	 *
	 * @return void
	 */
	public function testAMarkIsKeptOnlyWhenItIsASvgPath(): void {
		$split = $this->project(
			portal: [
				'inboxSplit' => [
					'detailNoteIconPath' => 'M0 0L10 10z',
					'fileIconPath'       => 'javascript:alert(1)',
					'downloadIconPath'   => '<svg onload=x>',
					'settingsIconPath'   => ['M0 0'],
				],
			]
		)['inboxSplit'];

		$this->assertSame(expected: 'M0 0L10 10z', actual: $split['detailNoteIconPath']);
		$this->assertSame(expected: '', actual: $split['fileIconPath']);
		$this->assertSame(expected: '', actual: $split['downloadIconPath']);
		$this->assertSame(expected: '', actual: $split['settingsIconPath']);
	}//end testAMarkIsKeptOnlyWhenItIsASvgPath()

	/**
	 * The opt-in behaviours are off unless the portal says true.
	 *
	 * @return void
	 */
	public function testTheOptInBehavioursAreOffUnlessTrue(): void {
		$flags = ['readOnOpen', 'markUnread', 'openFiles', 'downloadAtEnd', 'compactFileButtons'];

		$off = $this->project(portal: ['inboxSplit' => ['readOnOpen' => 'yes']])['inboxSplit'];
		$on = $this->project(portal: ['inboxSplit' => array_fill_keys($flags, true)])['inboxSplit'];

		foreach ($flags as $flag) {
			$this->assertFalse(condition: $off[$flag], message: $flag.' is off');
			$this->assertTrue(condition: $on[$flag], message: $flag.' is on');
		}
	}//end testTheOptInBehavioursAreOffUnlessTrue()
}//end class
