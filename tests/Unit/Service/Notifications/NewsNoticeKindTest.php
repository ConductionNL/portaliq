<?php

/**
 * News as a notice kind (a-resident-opts-in-to-news, REQ-NAP-014).
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Service\Notifications
 *
 * @author    Conduction Development Team <dev@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * @link https://conduction.nl
 *
 * @spec openspec/changes/a-resident-opts-in-to-news/specs/portal-notifications-and-preferences/spec.md#requirement-news-reaches-a-resident-only-after-they-opt-in-req-nap-014
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Notifications;

use OCA\Portaliq\Service\Notifications\NotificationChannels;
use PHPUnit\Framework\TestCase;

/**
 * News is off until the resident opts in; the other kinds stay on.
 *
 * @spec openspec/changes/a-resident-opts-in-to-news/specs/portal-notifications-and-preferences/spec.md#requirement-news-reaches-a-resident-only-after-they-opt-in-req-nap-014
 */
class NewsNoticeKindTest extends TestCase {

	/**
	 * A rule key whose last part is `news` is of the news kind.
	 *
	 * @return void
	 */
	public function testANewsRuleIsAnAppKeyEndingInNews(): void {
		$this->assertTrue(NotificationChannels::isNewsRule(ruleKey: 'pipelinq.news'));
		$this->assertTrue(NotificationChannels::isNewsRule(ruleKey: 'pipelinq.marketing.news'));
		$this->assertFalse(NotificationChannels::isNewsRule(ruleKey: 'pipelinq.question.answered'));
		$this->assertFalse(NotificationChannels::isNewsRule(ruleKey: 'pipelinq.newsletter'));
		$this->assertFalse(NotificationChannels::isNewsRule(ruleKey: 'news'));
	}//end testANewsRuleIsAnAppKeyEndingInNews()

	/**
	 * Without a choice news is off and the other kinds are on; only a stored
	 * `true` switches news on.
	 *
	 * @return void
	 */
	public function testNewsIsOffUntilChosen(): void {
		$channels = new NotificationChannels();

		$this->assertFalse($channels->wants(account: [], kind: 'news', channel: 'email'));
		$this->assertTrue($channels->wants(account: [], kind: 'message.created', channel: 'email'));
		$this->assertFalse($channels->wants(account: ['notificationPreferences' => ['news' => ['email' => null]]], kind: 'news', channel: 'email'));
		$this->assertTrue($channels->wants(account: ['notificationPreferences' => ['news' => ['email' => true]]], kind: 'news', channel: 'email'));
		$this->assertFalse(
			$channels->wants(
				account: ['notificationChannels' => ['email' => false], 'notificationPreferences' => ['news' => ['email' => true]]],
				kind: 'news',
				channel: 'email'
			)
		);
	}//end testNewsIsOffUntilChosen()

	/**
	 * The settings answer carries news, off by default, and a save keeps the
	 * resident's opt-in.
	 *
	 * @return void
	 */
	public function testTheSettingsCarryNewsAndKeepTheOptIn(): void {
		$channels = new NotificationChannels();

		$this->assertSame(['email' => false, 'push' => false], $channels->preferences(stored: null)['news']);
		$this->assertSame(['email' => true, 'push' => true], $channels->preferences(stored: null)['message.created']);

		$merged = $channels->merged(stored: null, asked: ['news' => ['email' => true]]);
		$this->assertSame(['email' => true, 'push' => false], $merged['news']);
		$this->assertSame(['email' => true, 'push' => false], $channels->preferences(stored: $merged)['news']);
	}//end testTheSettingsCarryNewsAndKeepTheOptIn()
}//end class
