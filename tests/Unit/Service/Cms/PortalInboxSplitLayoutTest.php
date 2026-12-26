<?php

// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Cms;

use OCA\Portaliq\Service\Cms\PortalInboxSplitLayout;
use OCA\Portaliq\Service\Cms\PortalShell;
use PHPUnit\Framework\TestCase;

/**
 * inbox-split-record-filters: a split inbox's list head, tabs, record filters
 * and open-message layout (board frankendesk/PtMessages) are held to a fixed
 * shape; without them the split inbox draws as before.
 *
 * @spec openspec/changes/archive/2026-12-10-inbox-split-record-filters/specs/portal-notifications-and-preferences/spec.md#requirement-a-split-inbox-may-filter-by-record-and-answer-in-the-open-message
 */
class PortalInboxSplitLayoutTest extends TestCase {

	/**
	 * Without layout keys the split inbox keeps its tabs, counts and end buttons.
	 *
	 * @return void
	 */
	public function testWithoutLayoutKeysNothingChanges(): void {
		$layout = (new PortalInboxSplitLayout())->project(split: []);

		$this->assertSame(expected: '', actual: $layout['listTitle']);
		$this->assertSame(expected: [], actual: $layout['tabs']);
		$this->assertSame(expected: [], actual: $layout['tabNames']);
		$this->assertSame(expected: '', actual: $layout['tabStyle']);
		$this->assertSame(expected: '', actual: $layout['itemAvatar']);
		$this->assertSame(expected: '', actual: $layout['itemHead']);
		$this->assertTrue(condition: $layout['tabCounts']);
		$this->assertTrue(condition: $layout['endActions']);
		$optIn = [
			'recordTabs',
			'itemSender',
			'itemPreview',
			'threadTitle',
			'threadPosts',
			'threadParticipants',
			'fromLine',
			'bodyBubble',
			'reply',
			'search',
		];
		foreach ($optIn as $key) {
			$this->assertFalse(condition: $layout[$key], message: $key);
		}
	}//end testWithoutLayoutKeysNothingChanges()

	/**
	 * The board's layout comes through; anything else is dropped or capped.
	 *
	 * @return void
	 */
	public function testTheBoardsLayoutIsKeptAndTheRestDropped(): void {
		$layout = (new PortalInboxSplitLayout())->project(
			split: [
				'listTitle'          => ' Postvak ({count}) ',
				'listTitles'         => ['en' => 'Inbox ({count})', 'x y' => 'no', 'de' => ''],
				'listUnread'         => str_repeat('a', 100),
				'tabs'               => ['all', 'unread', 'unread', 'trash', 7],
				'tabNames'           => ['all' => 'Alles', 'unread' => ' Ongelezen ', 'trash' => 'Prullenbak', 'files' => ''],
				'tabNamesByLanguage' => ['en' => ['all' => 'All', 'unread' => 'Unread'], 'nope!' => ['all' => 'x'], 'fr' => 'Tout'],
				'tabStyle'           => 'pills',
				'recordTabs'         => true,
				'itemSender'         => 'yes',
				'fromLine'           => true,
				'bodyBubble'         => true,
				'reply'              => true,
				'search'             => true,
				'tabCounts'          => false,
				'endActions'         => 0,
			]
		);

		$this->assertSame(expected: 'Postvak ({count})', actual: $layout['listTitle']);
		$this->assertSame(expected: ['en' => 'Inbox ({count})'], actual: $layout['listTitles']);
		$this->assertSame(expected: 80, actual: mb_strlen($layout['listUnread']));
		$this->assertSame(expected: ['all', 'unread'], actual: $layout['tabs']);
		$this->assertSame(expected: ['all' => 'Alles', 'unread' => 'Ongelezen'], actual: $layout['tabNames']);
		$this->assertSame(expected: ['en' => ['all' => 'All', 'unread' => 'Unread']], actual: $layout['tabNamesByLanguage']);
		$this->assertSame(expected: 'pills', actual: $layout['tabStyle']);
		$this->assertTrue(condition: $layout['recordTabs']);
		$this->assertFalse(condition: $layout['itemSender']);
		$this->assertTrue(condition: $layout['fromLine']);
		$this->assertTrue(condition: $layout['bodyBubble']);
		$this->assertTrue(condition: $layout['reply']);
		$this->assertTrue(condition: $layout['search']);
		$this->assertFalse(condition: $layout['tabCounts']);
		// Only a real false switches the end buttons off.
		$this->assertTrue(condition: $layout['endActions']);
		$this->assertSame(expected: '', actual: (new PortalInboxSplitLayout())->project(split: ['tabStyle' => 'tabs'])['tabStyle']);
	}//end testTheBoardsLayoutIsKeptAndTheRestDropped()

	/**
	 * The sender's initials before each row take a named look, round or hex; anything else draws none.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/inbox-split-avatars/tasks.md#t1
	 */
	public function testTheItemAvatarTakesOnlyANamedLook(): void {
		$split = new PortalInboxSplitLayout();
		$this->assertSame(expected: 'hex', actual: $split->project(split: ['itemAvatar' => 'hex'])['itemAvatar']);
		$this->assertSame(expected: 'round', actual: $split->project(split: ['itemAvatar' => 'round'])['itemAvatar']);
		foreach (['square', true, 1, ['hex'], 'HEX'] as $look) {
			$this->assertSame(expected: '', actual: $split->project(split: ['itemAvatar' => $look])['itemAvatar']);
		}
	}//end testTheItemAvatarTakesOnlyANamedLook()

	/**
	 * The head line of each row takes only the named look `sender`; anything else draws none.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/inbox-split-item-head/tasks.md#t1
	 */
	public function testTheItemHeadTakesOnlySender(): void {
		$split = new PortalInboxSplitLayout();
		$this->assertSame(expected: 'sender', actual: $split->project(split: ['itemHead' => 'sender'])['itemHead']);
		foreach (['date', true, 1, ['sender'], 'Sender', ''] as $look) {
			$this->assertSame(expected: '', actual: $split->project(split: ['itemHead' => $look])['itemHead']);
		}
	}//end testTheItemHeadTakesOnlySender()

	/**
	 * The preview line under each row is on only when the portal says true.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/inbox-split-item-preview/tasks.md#t1
	 */
	public function testTheItemPreviewIsOnOnlyForTrue(): void {
		$split = new PortalInboxSplitLayout();
		$this->assertTrue(condition: $split->project(split: ['itemPreview' => true])['itemPreview']);
		foreach (['yes', 1, 'true', [], null, false] as $value) {
			$this->assertFalse(condition: $split->project(split: ['itemPreview' => $value])['itemPreview']);
		}
	}//end testTheItemPreviewIsOnOnlyForTrue()

	/**
	 * Naming a conversation after its opening message is on only when the portal says true.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/inbox-thread-title/tasks.md#t1
	 */
	public function testTheThreadTitleIsOnOnlyForTrue(): void {
		$split = new PortalInboxSplitLayout();
		$this->assertTrue(condition: $split->project(split: ['threadTitle' => true])['threadTitle']);
		$this->assertFalse(condition: $split->project(split: [])['threadTitle']);
		foreach (['yes', 1, 'true', [], null, false] as $value) {
			$this->assertFalse(condition: $split->project(split: ['threadTitle' => $value])['threadTitle']);
		}
	}//end testTheThreadTitleIsOnOnlyForTrue()

	/**
	 * Showing the whole thread in the open conversation is on only when the portal says true.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/inbox-thread-posts/tasks.md#t1
	 */
	public function testTheThreadPostsAreOnOnlyForTrue(): void {
		$split = new PortalInboxSplitLayout();
		$this->assertTrue(condition: $split->project(split: ['threadPosts' => true])['threadPosts']);
		$this->assertFalse(condition: $split->project(split: [])['threadPosts']);
		foreach (['yes', 1, 'true', [], null, false] as $value) {
			$this->assertFalse(condition: $split->project(split: ['threadPosts' => $value])['threadPosts']);
		}
	}//end testTheThreadPostsAreOnOnlyForTrue()

	/**
	 * The participant chips under the open conversation's title are on only when the portal says true.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/inbox-thread-participants/tasks.md#t1
	 */
	public function testTheThreadParticipantsAreOnOnlyForTrue(): void {
		$split = new PortalInboxSplitLayout();
		$this->assertTrue(condition: $split->project(split: ['threadParticipants' => true])['threadParticipants']);
		$this->assertFalse(condition: $split->project(split: [])['threadParticipants']);
		foreach (['yes', 1, 'true', [], null, false] as $value) {
			$this->assertFalse(condition: $split->project(split: ['threadParticipants' => $value])['threadParticipants']);
		}
	}//end testTheThreadParticipantsAreOnOnlyForTrue()

	/**
	 * A heading, tab name or language text that is not a scalar reads as empty and is left out.
	 *
	 * @return void
	 */
	public function testATextThatIsNotAScalarIsLeftOut(): void {
		$layout = (new PortalInboxSplitLayout())->project(
			split: [
				'listTitle'  => ['Berichten'],
				'listTitles' => ['en' => ['Messages'], 'de' => 'Nachrichten'],
				'tabNames'   => ['all' => ['Alles'], 'unread' => 'Ongelezen'],
			]
		);

		$this->assertSame(expected: '', actual: $layout['listTitle']);
		$this->assertSame(expected: ['de' => 'Nachrichten'], actual: $layout['listTitles']);
		$this->assertSame(expected: ['unread' => 'Ongelezen'], actual: $layout['tabNames']);
	}//end testATextThatIsNotAScalarIsLeftOut()

	/**
	 * The shell projects the layout with the split inbox's texts.
	 *
	 * @return void
	 */
	public function testTheShellCarriesTheLayout(): void {
		$portal = ['inboxSplit' => ['intro' => 'Berichten', 'recordTabs' => true, 'endActions' => false]];
		$split  = (new PortalShell())->project(portal: $portal)['inboxSplit'];

		$this->assertSame(expected: 'Berichten', actual: $split['intro']);
		$this->assertTrue(condition: $split['recordTabs']);
		$this->assertFalse(condition: $split['endActions']);
	}//end testTheShellCarriesTheLayout()

	/**
	 * Mijn Conduction lays its messages out as board conduction/PtMessages draws them:
	 * the list beside the open message, all and unread, sender in each row, the
	 * message in a bubble with the answer form under it.
	 *
	 * @return void
	 */
	public function testMijnConductionDrawsTheBoardsSplitInbox(): void {
		$file   = json_decode((string) file_get_contents(__DIR__.'/../../../../lib/Settings/sites/mijn-conduction.json'), true);
		$layout = (new PortalInboxSplitLayout())->project(split: $file['portal']['inboxSplit']);

		$this->assertSame(expected: ['all', 'unread'], actual: $layout['tabs']);
		$this->assertSame(expected: ['all' => 'Alles', 'unread' => 'Ongelezen'], actual: $layout['tabNames']);
		$this->assertSame(expected: ['en' => ['all' => 'All', 'unread' => 'Unread']], actual: $layout['tabNamesByLanguage']);
		$this->assertSame(expected: '', actual: $layout['tabStyle']);
		$this->assertTrue(condition: $layout['itemSender']);
		$this->assertTrue(condition: $layout['fromLine']);
		$this->assertTrue(condition: $layout['bodyBubble']);
		$this->assertTrue(condition: $layout['reply']);
		$this->assertTrue(condition: $layout['tabCounts']);
		$this->assertFalse(condition: $layout['recordTabs']);
		$this->assertFalse(condition: $layout['endActions']);
	}//end testMijnConductionDrawsTheBoardsSplitInbox()
}//end class
