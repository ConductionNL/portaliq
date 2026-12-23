<?php

/**
 * SPDX-License-Identifier: EUPL-1.2
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Contribution
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * @link https://portaliq.app
 */

declare(strict_types=1);

// phpcs:disable PEAR.Commenting.FunctionComment.Missing -- arrange/act/assert PHPUnit conventions.
// phpcs:disable CustomSniffs.Functions.NamedParameters.RequireNamedParameters -- PHPUnit assertion helpers use positional args.

namespace OCA\Portaliq\Tests\Unit\Contribution;

use OCA\Portaliq\Contribution\CaseMessageEntries;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * The messages about a case reach the page newest first, in one shape, and
 * an entry that says nothing is dropped.
 *
 * @spec openspec/changes/archive/2026-12-02-capability-rows-said-and-planned/tasks.md#t07
 */
#[CoversClass(CaseMessageEntries::class)]
class CaseMessageEntriesTest extends TestCase {

	public function testMessagesAreHeldToOneShapeNewestFirst(): void {
		$out = (new CaseMessageEntries())->entries(
			[
				['id' => 'q', 'subject' => 'Vraag', 'body' => 'Wanneer?', 'receivedAt' => '2026-11-01T09:00:00+00:00', 'direction' => 'citizen_to_handler', 'senderName' => 'J. Jansen', 'read' => true, 'attachments' => ['a']],
				['id' => 'a', 'subject' => 'Antwoord', 'body' => 'Volgende week.', 'receivedAt' => '2026-11-03T10:00:00+00:00', 'direction' => 'handler_to_citizen', 'senderName' => 'Gemeente', 'read' => 'yes'],
			]
		);

		$this->assertSame(
			[
				['id' => 'a', 'subject' => 'Antwoord', 'body' => 'Volgende week.', 'receivedAt' => '2026-11-03T10:00:00+00:00', 'fromResident' => false, 'senderName' => 'Gemeente', 'senderOrganisation' => '', 'read' => false],
				['id' => 'q', 'subject' => 'Vraag', 'body' => 'Wanneer?', 'receivedAt' => '2026-11-01T09:00:00+00:00', 'fromResident' => true, 'senderName' => 'J. Jansen', 'senderOrganisation' => '', 'read' => true],
			],
			$out
		);
	}//end testMessagesAreHeldToOneShapeNewestFirst()

	/**
	 * The sender's organisation passes through, so a conversation can name it
	 * after the sender (board conduction/PtTicket).
	 *
	 * @return void
	 */
	public function testTheSendersOrganisationPassesThrough(): void {
		$out = (new CaseMessageEntries())->entries(
			[['id' => 'a', 'body' => 'Dank.', 'direction' => 'handler_to_citizen', 'senderName' => 'Jules Bakker', 'senderOrganisation' => 'Conduction support']]
		);

		$this->assertSame('Conduction support', $out[0]['senderOrganisation']);
		$this->assertSame('Jules Bakker', $out[0]['senderName']);
	}//end testTheSendersOrganisationPassesThrough()

	public function testAnEntryThatSaysNothingOrIsNoMapIsDropped(): void {
		$out = (new CaseMessageEntries())->entries(['text', null, ['id' => 'x', 'subject' => '', 'body' => ['nested']], ['id' => 7, 'body' => 'Alleen tekst']]);

		$this->assertCount(1, $out);
		$this->assertSame('7', $out[0]['id']);
		$this->assertSame('', $out[0]['subject']);
		$this->assertSame('Alleen tekst', $out[0]['body']);
		$this->assertFalse($out[0]['fromResident']);
	}//end testAnEntryThatSaysNothingOrIsNoMapIsDropped()

	public function testEqualDatesKeepTheProvidersOrderAndUndatedGoLast(): void {
		$out = (new CaseMessageEntries())->entries(
			[
				['id' => 'undated', 'body' => 'b'],
				['id' => 'first', 'body' => 'b', 'receivedAt' => '2026-11-02'],
				['id' => 'second', 'body' => 'b', 'receivedAt' => '2026-11-02'],
			]
		);

		$this->assertSame(['first', 'second', 'undated'], array_column($out, 'id'));
	}//end testEqualDatesKeepTheProvidersOrderAndUndatedGoLast()

	/**
	 * A system line keeps `system` and a known tone, counts as read and is never the resident's (board conduction/PtTicket).
	 *
	 * @return void
	 */
	public function testASystemLineKeepsItsMarkAndTone(): void {
		$out = (new CaseMessageEntries())->entries(
			[
				['id' => 's1', 'kind' => 'system', 'body' => 'Toegewezen aan Jules Bakker', 'receivedAt' => '2026-12-09T11:34:00+00:00', 'direction' => 'citizen_to_handler'],
				['id' => 's2', 'kind' => 'system', 'tone' => 'attention', 'body' => 'Wacht op jou.', 'receivedAt' => '2026-12-21T16:12:00+00:00'],
				['id' => 's3', 'kind' => 'system', 'tone' => 'loud', 'body' => 'Iets.', 'receivedAt' => '2026-12-01T10:00:00+00:00'],
				['id' => 'm1', 'kind' => 'note', 'body' => 'Gewoon bericht.', 'receivedAt' => '2026-12-02T10:00:00+00:00'],
			]
		);

		$byId = array_column($out, null, 'id');
		$this->assertSame([true, '', false, true], [$byId['s1']['system'], $byId['s1']['tone'], $byId['s1']['fromResident'], $byId['s1']['read']]);
		$this->assertSame('attention', $byId['s2']['tone']);
		$this->assertSame('', $byId['s3']['tone']);
		$this->assertArrayNotHasKey('system', $byId['m1']);
	}//end testASystemLineKeepsItsMarkAndTone()
}//end class
