<?php

/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Proposals;

use OCA\Portaliq\Kernel\Contracts\PortalSchemaReaderInterface;
use OCA\Portaliq\Service\Proposals\ProposalLabels;
use OCP\IUserManager;
use PHPUnit\Framework\TestCase;

/**
 * Board PtReviewProposal: a proposal reads with the field's title and the
 * colleague's name, not the stored key and uid.
 *
 * @spec openspec/changes/change-proposals-reach-the-case-page/tasks.md#t07
 */
class ProposalLabelsTest extends TestCase {

	public function testAChangedFieldTakesItsSchemaTitle(): void {
		$labels = $this->labels(schema: ['properties' => ['description' => ['title' => ' Omschrijving '], 'untitled' => ['type' => 'string']]]);

		$fields = $labels->withTitles(fields: [['property' => 'description'], ['property' => 'untitled'], 'not-a-field'], schema: 'case');

		$this->assertSame('Omschrijving', $fields[0]['title']);
		$this->assertSame('untitled', $fields[1]['title'], 'no title: the key');
		$this->assertSame('not-a-field', $fields[2], 'anything else passes untouched');

	}//end testAChangedFieldTakesItsSchemaTitle()

	public function testAnUnreadableSchemaKeepsEveryKey(): void {
		$labels = $this->labels(schema: null);

		$this->assertSame([['property' => 'description', 'title' => 'description']], $labels->withTitles(fields: [['property' => 'description']], schema: 'case'));

	}//end testAnUnreadableSchemaKeepsEveryKey()

	public function testTheSchemaIsReadOncePerRequest(): void {
		$schemas = $this->createMock(PortalSchemaReaderInterface::class);
		$schemas->expects($this->once())->method('readSchema')->with('case')->willReturn(['properties' => []]);
		$labels = new ProposalLabels(schemas: $schemas, users: $this->createMock(originalClassName: IUserManager::class));

		$labels->withTitles(fields: [['property' => 'a']], schema: 'case');
		$labels->forProposals(proposals: [['changes' => [['property' => 'b']]]], schema: 'case');

	}//end testTheSchemaIsReadOncePerRequest()

	public function testOnlyAColleaguesProposalIsNamed(): void {
		$labels = $this->labels(schema: null, names: [['colleague-bob', 'Bob de Collega'], ['nameless', null]]);

		$named = $labels->forProposals(
			proposals: [
				['channel' => 'staff', 'proposedBy' => 'colleague-bob', 'changes' => []],
				['channel' => 'staff', 'proposedBy' => 'nameless'],
				['channel' => 'portal', 'proposedBy' => 'subject-1'],
				['channel' => 'staff', 'proposedBy' => ''],
			],
			schema: 'case'
		);

		$this->assertSame('Bob de Collega', $named[0]['proposedByName']);
		$this->assertSame('nameless', $named[1]['proposedByName'], 'an account without a display name reads as its uid');
		$this->assertNull($named[2]['proposedByName'], 'a portal reference is not a name');
		$this->assertNull($named[3]['proposedByName']);

	}//end testOnlyAColleaguesProposalIsNamed()

	/**
	 * Labels over a schema reader and a user manager.
	 *
	 * @param array<string, mixed>|null $schema What the reader answers.
	 * @param array<int, array<int, string|null>> $names The display names by uid.
	 *
	 * @return ProposalLabels
	 */
	private function labels(?array $schema, array $names = []): ProposalLabels {
		$schemas = $this->createMock(PortalSchemaReaderInterface::class);
		$schemas->method('readSchema')->willReturn($schema);
		$users = $this->createMock(IUserManager::class);
		$users->method('getDisplayName')->willReturnMap($names);

		return new ProposalLabels(schemas: $schemas, users: $users);
	}//end labels()

}//end class
