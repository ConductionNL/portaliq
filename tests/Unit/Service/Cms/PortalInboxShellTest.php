<?php

/**
 * Tests for the inbox part of a portal's shell settings.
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

use OCA\Portaliq\Service\Cms\PortalInboxShell;
use PHPUnit\Framework\TestCase;

/**
 * PortalInboxShell: what a portal's inbox settings come out as.
 */
class PortalInboxShellTest extends TestCase {

	/**
	 * A portal without inbox settings gets the cards and no notice kinds.
	 *
	 * @return void
	 */
	public function testAnEmptyPortalKeepsTheDefaults(): void {
		$shell = (new PortalInboxShell())->project(portal: []);

		$this->assertFalse(condition: $shell['inboxTabs']);
		$this->assertFalse(condition: $shell['inboxFromLine']);
		$this->assertNull(actual: $shell['inboxSplit']);
		$this->assertSame(expected: [], actual: $shell['detailsNotices']);
	}//end testAnEmptyPortalKeepsTheDefaults()

	/**
	 * The two flags turn on only for the boolean true.
	 *
	 * @return void
	 */
	public function testFlagsTurnOnOnlyForBooleanTrue(): void {
		$on  = (new PortalInboxShell())->project(portal: ['inboxTabs' => true, 'inboxFromLine' => true]);
		$off = (new PortalInboxShell())->project(portal: ['inboxTabs' => 'yes', 'inboxFromLine' => 1]);

		$this->assertTrue(condition: $on['inboxTabs']);
		$this->assertTrue(condition: $on['inboxFromLine']);
		$this->assertFalse(condition: $off['inboxTabs']);
		$this->assertFalse(condition: $off['inboxFromLine']);
	}//end testFlagsTurnOnOnlyForBooleanTrue()

	/**
	 * Only known notice kinds survive, once each, from a list.
	 *
	 * @return void
	 */
	public function testDetailsNoticesKeepKnownKindsOnce(): void {
		$shell = new PortalInboxShell();

		$kept = $shell->project(portal: ['detailsNotices' => ['news', 'bogus', 'case.updated', 'news', 7]]);
		$this->assertSame(expected: ['news', 'case.updated'], actual: $kept['detailsNotices']);

		$map = $shell->project(portal: ['detailsNotices' => ['a' => 'news']]);
		$this->assertSame(expected: [], actual: $map['detailsNotices']);

		$text = $shell->project(portal: ['detailsNotices' => 'news']);
		$this->assertSame(expected: [], actual: $text['detailsNotices']);
	}//end testDetailsNoticesKeepKnownKindsOnce()

	/**
	 * A split that is not an array leaves the cards in place.
	 *
	 * @return void
	 */
	public function testASplitThatIsNotAnArrayIsDropped(): void {
		$shell = (new PortalInboxShell())->project(portal: ['inboxSplit' => 'on']);

		$this->assertNull(actual: $shell['inboxSplit']);
	}//end testASplitThatIsNotAnArrayIsDropped()

	/**
	 * Texts are trimmed and cut, the sender mark is cut to eight characters.
	 *
	 * @return void
	 */
	public function testSplitTextsAreTrimmedAndCut(): void {
		$split = (new PortalInboxShell())->project(portal: ['inboxSplit' => [
			'intro'      => '  Welcome  ',
			'listNote'   => str_repeat('x', 400),
			'detailNote' => ['not', 'scalar'],
			'senderMark' => 'ABCDEFGHIJ',
		]])['inboxSplit'];

		$this->assertSame(expected: 'Welcome', actual: $split['intro']);
		$this->assertSame(expected: 300, actual: mb_strlen($split['listNote']));
		$this->assertSame(expected: '', actual: $split['detailNote']);
		$this->assertSame(expected: 'ABCDEFGH', actual: $split['senderMark']);
	}//end testSplitTextsAreTrimmedAndCut()

	/**
	 * An icon path is kept only when it is made of SVG path characters.
	 *
	 * @return void
	 */
	public function testIconPathsAcceptOnlySvgPathCharacters(): void {
		$split = (new PortalInboxShell())->project(portal: ['inboxSplit' => [
			'detailNoteIconPath' => 'M0 0 L10 10 Z',
			'fileIconPath'       => '<script>alert(1)</script>',
			'downloadIconPath'   => 'M1,2 c3.5e2-4 5 6',
			'settingsIconPath'   => ['M0 0'],
		]])['inboxSplit'];

		$this->assertSame(expected: 'M0 0 L10 10 Z', actual: $split['detailNoteIconPath']);
		$this->assertSame(expected: '', actual: $split['fileIconPath']);
		$this->assertSame(expected: 'M1,2 c3.5e2-4 5 6', actual: $split['downloadIconPath']);
		$this->assertSame(expected: '', actual: $split['settingsIconPath']);
	}//end testIconPathsAcceptOnlySvgPathCharacters()

	/**
	 * The opt-in split flags are off unless the portal says true.
	 *
	 * @return void
	 */
	public function testSplitOptInsAreOffUnlessTrue(): void {
		$off = (new PortalInboxShell())->project(portal: ['inboxSplit' => ['openFiles' => 'true']])['inboxSplit'];
		$on  = (new PortalInboxShell())->project(portal: ['inboxSplit' => [
			'readOnOpen'         => true,
			'markUnread'         => true,
			'openFiles'          => true,
			'downloadAtEnd'      => true,
			'compactFileButtons' => true,
		]])['inboxSplit'];

		foreach (['readOnOpen', 'markUnread', 'openFiles', 'downloadAtEnd', 'compactFileButtons'] as $flag) {
			$this->assertFalse(condition: $off[$flag], message: $flag);
			$this->assertTrue(condition: $on[$flag], message: $flag);
		}
	}//end testSplitOptInsAreOffUnlessTrue()
}//end class
