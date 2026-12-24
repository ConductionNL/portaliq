<?php

// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Cms;

use OCA\Portaliq\Service\Cms\PortalInboxEmptyState;
use OCA\Portaliq\Service\Cms\PortalInboxSplitLayout;
use PHPUnit\Framework\TestCase;

/**
 * What an empty inbox shows, as the portal words it (board conduction/PtMessagesEmpty).
 *
 * @covers \OCA\Portaliq\Service\Cms\PortalInboxEmptyState
 * @uses   \OCA\Portaliq\Service\Cms\PortalGreetingActions
 * @uses   \OCA\Portaliq\Service\Cms\PortalInboxSplitLayout
 * @uses   \OCA\Portaliq\Service\Cms\PortalNoteWidget
 */
class PortalInboxEmptyStateTest extends TestCase
{

	/**
	 * The sentence, the line under it, the mark and two in-site buttons are kept, per language.
	 *
	 * @spec openspec/changes/inbox-empty-state/specs/portal-notifications-and-preferences/spec.md#requirement-a-portal-may-word-what-an-empty-inbox-shows
	 *
	 * @return void
	 */
	public function testTheBoardsEmptyStateIsKept(): void {
		$empty = (new PortalInboxEmptyState())->project(
			empty: [
				'title'    => '  Je hebt nog geen berichten  ',
				'titles'   => ['en' => 'You have no messages yet', 'not a tag' => 'x', 'de' => ''],
				'lede'     => 'Hier komen je gesprekken met je team.',
				'ledes'    => ['en' => 'Your conversations with your team show here.'],
				'iconPath' => 'M12 2L21 7V17L12 22L3 17V7Z',
				'actions'  => [
					['label' => 'Stuur je eerste bericht', 'route' => '/mijn/inbox/nieuw', 'labels' => ['en' => 'Send your first message']],
					['label' => 'Naar je tickets', 'route' => '/mijn/pipelinq/organisationRequests'],
					['label' => 'Derde', 'route' => '/derde'],
				],
			]
		);

		$this->assertSame(
			expected: [
				'title'    => 'Je hebt nog geen berichten',
				'titles'   => ['en' => 'You have no messages yet'],
				'lede'     => 'Hier komen je gesprekken met je team.',
				'ledes'    => ['en' => 'Your conversations with your team show here.'],
				'iconPath' => 'M12 2L21 7V17L12 22L3 17V7Z',
				'actions'  => [
					['label' => 'Stuur je eerste bericht', 'route' => '/mijn/inbox/nieuw', 'labels' => ['en' => 'Send your first message']],
					['label' => 'Naar je tickets', 'route' => '/mijn/pipelinq/organisationRequests'],
				],
				'aside'    => null,
			],
			actual: $empty
		);
	}//end testTheBoardsEmptyStateIsKept()

	/**
	 * A public live widget beside the empty inbox is kept with its props; an editor-only key draws nothing.
	 *
	 * @spec openspec/changes/inbox-empty-state/specs/portal-notifications-and-preferences/spec.md#requirement-the-empty-inbox-may-place-a-live-widget-beside-it
	 *
	 * @return void
	 */
	public function testTheWidgetBesideItIsKept(): void {
		$state = new PortalInboxEmptyState();
		$empty = $state->project(
			empty: [
				'title' => 'Je hebt nog geen berichten',
				'aside' => ['widgetKey' => 'nlOwnPeople', 'props' => ['label' => 'Wie leest je bericht', 'app' => 'pipelinq']],
			]
		);
		$this->assertSame(
			expected: ['widgetKey' => 'nlOwnPeople', 'props' => ['label' => 'Wie leest je bericht', 'app' => 'pipelinq']],
			actual: $empty['aside']
		);

		$hidden = $state->project(empty: ['title' => 'Leeg', 'aside' => ['widgetKey' => 'notAWidget']]);
		$this->assertNull(actual: $hidden['aside']);
	}//end testTheWidgetBesideItIsKept()

	/**
	 * Without a sentence there is no empty state; a mark that is not a path and a route off the site are dropped.
	 *
	 * @spec openspec/changes/inbox-empty-state/specs/portal-notifications-and-preferences/spec.md#requirement-a-portal-may-word-what-an-empty-inbox-shows
	 *
	 * @return void
	 */
	public function testWithoutASentenceThereIsNone(): void {
		$state = new PortalInboxEmptyState();
		$this->assertNull(actual: $state->project(empty: null));
		$this->assertNull(actual: $state->project(empty: ['lede' => 'Alleen een regel']));

		$empty = $state->project(
			empty: [
				'title'    => 'Leeg',
				'iconPath' => '<script>alert(1)</script>',
				'actions'  => [['label' => 'Weg', 'route' => 'https://example.com']],
			]
		);
		$this->assertSame(expected: '', actual: $empty['iconPath']);
		$this->assertSame(expected: [], actual: $empty['actions']);
	}//end testWithoutASentenceThereIsNone()

	/**
	 * The inbox layout carries the empty state, null when the portal words none.
	 *
	 * @spec openspec/changes/inbox-empty-state/specs/portal-notifications-and-preferences/spec.md#requirement-a-portal-may-word-what-an-empty-inbox-shows
	 *
	 * @return void
	 */
	public function testTheLayoutCarriesIt(): void {
		$layout = new PortalInboxSplitLayout();
		$this->assertNull(actual: $layout->project(split: [])['empty']);
		$this->assertSame(expected: 'Leeg', actual: $layout->project(split: ['empty' => ['title' => 'Leeg']])['empty']['title']);
	}//end testTheLayoutCarriesIt()
}//end class
