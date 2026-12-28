<?php

/**
 * Unit tests for PortalBlockLayoutHistory: a messages or timeline block's own keys.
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
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-draw-a-records-timeline-as-a-lifecycle
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Cms;

use OCA\Portaliq\Service\Cms\PortalBlockLayoutForm;
use OCA\Portaliq\Service\Cms\PortalBlockLayoutHistory;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * A record's history blocks: the conversation (board conduction/PtTicket) and the lifecycle ('Tijdlijn').
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-list-a-records-conversation-oldest-first
 */
#[CoversClass(PortalBlockLayoutHistory::class)]
#[UsesClass(PortalBlockLayoutForm::class)]
class PortalBlockLayoutHistoryTest extends TestCase {

	/**
	 * The history projector with trimming text and per-language labels.
	 *
	 * @return PortalBlockLayoutHistory The projector.
	 */
	private function history(): PortalBlockLayoutHistory {
		return new PortalBlockLayoutHistory(
			text: self::text(...),
			labels: static fn (mixed $labels): array => array_filter((array) $labels, 'is_string'),
		);
	}//end history()

	/**
	 * A value as trimmed text, or '' when it is no text.
	 *
	 * @param mixed $value The value.
	 *
	 * @return string The text.
	 */
	private static function text(mixed $value): string {
		if (is_string($value) === false) {
			return '';
		}

		return trim($value);
	}//end text()

	/**
	 * A timeline keeps oldest first, at most twelve labelled steps and the not-yet word.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-draw-a-records-timeline-as-a-lifecycle
	 */
	public function testATimelineKeepsItsLifecycle(): void {
		$steps = [['label' => 'Oplossing', 'labels' => ['en' => 'Solution']], ['label' => ' '], 'Gesloten'];
		for ($i = 1; $i <= 12; $i++) {
			$steps[] = ['label' => 'Stap '.$i];
		}

		$out = $this->history()->forEntry(
			entry: ['oldestFirst' => true, 'upcoming' => $steps, 'notYet' => ' nog niet ', 'notYets' => ['en' => 'not yet']],
			type: 'timeline'
		);

		$this->assertTrue(condition: $out['oldestFirst']);
		$this->assertSame(expected: ['label' => 'Oplossing', 'labels' => ['en' => 'Solution']], actual: $out['upcoming'][0]);
		$this->assertCount(expectedCount: 10, haystack: $out['upcoming']);
		$this->assertSame(expected: ['label' => 'Stap 9'], actual: $out['upcoming'][9]);
		$this->assertSame(expected: 'nog niet', actual: $out['notYet']);
		$this->assertSame(expected: ['en' => 'not yet'], actual: $out['notYets']);
	}//end testATimelineKeepsItsLifecycle()

	/**
	 * A timeline keeps `card` only as true.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/ticket-page-matches-board/specs/portal-contribution-contract/spec.md
	 */
	public function testATimelineKeepsItsCardOnlyAsTrue(): void {
		$this->assertSame(expected: ['card' => true], actual: $this->history()->forEntry(entry: ['card' => true], type: 'timeline'));
		$this->assertSame(expected: [], actual: $this->history()->forEntry(entry: ['card' => 'yes'], type: 'timeline'));
	}//end testATimelineKeepsItsCardOnlyAsTrue()

	/**
	 * A timeline keeps reading over the list's rows only as true (list-log-over-rows).
	 *
	 * @return void
	 *
	 * @spec openspec/changes/list-log-over-rows/specs/portal-contribution-contract/spec.md#requirement-a-list-page-may-show-one-log-over-its-rows
	 */
	public function testATimelineKeepsOverRowsOnlyAsTrue(): void {
		$out = $this->history()->forEntry(entry: ['card' => true, 'overRows' => true], type: 'timeline');
		$this->assertSame(expected: ['card' => true, 'overRows' => true], actual: $out);
		$this->assertSame(expected: [], actual: $this->history()->forEntry(entry: ['overRows' => 1], type: 'timeline'));
	}//end testATimelineKeepsOverRowsOnlyAsTrue()

	/**
	 * A timeline without usable keys keeps nothing; steps that are no list are dropped.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-draw-a-records-timeline-as-a-lifecycle
	 */
	public function testATimelineWithoutKeysKeepsNothing(): void {
		$out = $this->history()->forEntry(entry: ['oldestFirst' => 'yes', 'upcoming' => 'Oplossing'], type: 'timeline');

		$this->assertSame(expected: [], actual: $out);
	}//end testATimelineWithoutKeysKeepsNothing()

	/**
	 * A messages block keeps its open form, order, own label and labels.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-list-a-records-conversation-oldest-first
	 */
	public function testAConversationKeepsItsKeys(): void {
		$out = $this->history()->forEntry(
			entry: ['askOpen' => true, 'oldestFirst' => 1, 'askLabel' => ' Je antwoord ', 'askLabels' => ['en' => 'Your reply'], 'notYet' => 'x'],
			type: 'messages'
		);

		$this->assertSame(
			expected: ['askOpen' => true, 'askLabel' => 'Je antwoord', 'askLabels' => ['en' => 'Your reply']],
			actual: $out
		);
	}//end testAConversationKeepsItsKeys()
}//end class
