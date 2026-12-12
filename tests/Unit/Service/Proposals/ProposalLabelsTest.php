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
 * @spec openspec/changes/archive/2026-11-30-change-proposals-reach-the-case-page/tasks.md#t07
 */
class ProposalLabelsTest extends TestCase {

	/**
	 * A field takes its schema's title; one without a title keeps its key.
	 *
	 * @return void
	 */
	public function testAChangedFieldTakesItsSchemaTitle(): void {
		$labels = $this->labels(schema: ['properties' => ['description' => ['title' => ' Omschrijving '], 'untitled' => ['type' => 'string']]]);

		$fields = $labels->withTitles(fields: [['property' => 'description'], ['property' => 'untitled'], 'not-a-field'], schema: 'case');

		$this->assertSame(expected: 'Omschrijving', actual: $fields[0]['title']);
		$this->assertSame(expected: 'untitled', actual: $fields[1]['title'], message: 'no title: the key');
		$this->assertSame(expected: 'not-a-field', actual: $fields[2], message: 'anything else passes untouched');

		$skipped = $this->labels(schema: ['properties' => ['broken' => 'string', 'description' => ['title' => 'Omschrijving']]]);
		$this->assertSame(
			expected: [['property' => 'broken', 'title' => 'broken'], ['property' => 'description', 'title' => 'Omschrijving']],
			actual: $skipped->withTitles(fields: [['property' => 'broken'], ['property' => 'description']], schema: 'case'),
			message: 'a property that is not an object gives no title'
		);

	}//end testAChangedFieldTakesItsSchemaTitle()

	/**
	 * A schema that cannot be read changes nothing but the title's fallback.
	 *
	 * @return void
	 */
	public function testAnUnreadableSchemaKeepsEveryKey(): void {
		$labels = $this->labels(schema: null);

		$fields = $labels->withTitles(fields: [['property' => 'description']], schema: 'case');

		$this->assertSame(expected: [['property' => 'description', 'title' => 'description']], actual: $fields);

	}//end testAnUnreadableSchemaKeepsEveryKey()

	/**
	 * Each proposal is titled from its own record's schema, each schema read once.
	 *
	 * @return void
	 */
	public function testEachProposalIsTitledFromItsOwnSchemaReadOnce(): void {
		$schemas = $this->createMock(originalClassName: PortalSchemaReaderInterface::class);
		$titles  = ['case' => 'Telefoonnummer', 'contact' => 'Telefoon'];
		$schemas->expects($this->exactly(count: 2))->method('readSchema')->willReturnCallback(
			static fn (string $slug): array => ['properties' => ['phone' => ['title' => $titles[$slug]]]]
		);
		$labels = new ProposalLabels(schemas: $schemas, users: $this->createMock(originalClassName: IUserManager::class));

		$labelled = $labels->forProposals(
			proposals: [
				['subjectSchema' => 'case', 'changes' => [['property' => 'phone']]],
				['subjectSchema' => 'case', 'changes' => [['property' => 'phone']]],
				['subjectSchema' => 'contact', 'changes' => [['property' => 'phone']]],
				['state' => 'queued'],
			]
		);

		$this->assertSame(expected: 'Telefoonnummer', actual: $labelled[1]['changes'][0]['title']);
		$this->assertSame(expected: 'Telefoon', actual: $labelled[2]['changes'][0]['title']);
		$this->assertArrayNotHasKey(key: 'changes', array: $labelled[3], message: 'no changes are invented');

	}//end testEachProposalIsTitledFromItsOwnSchemaReadOnce()

	/**
	 * Only a colleague's proposal is named; a portal reference is never a name.
	 *
	 * @return void
	 */
	public function testOnlyAColleaguesProposalIsNamed(): void {
		$labels = $this->labels(schema: null, names: [['colleague-bob', 'Bob de Collega'], ['nameless', null]]);

		$named = $labels->forProposals(
			proposals: [
				['channel' => 'staff', 'proposedBy' => 'colleague-bob'],
				['channel' => 'staff', 'proposedBy' => 'nameless'],
				['channel' => 'portal', 'proposedBy' => 'subject-1'],
				['channel' => 'staff', 'proposedBy' => ''],
			]
		);

		$this->assertSame(expected: 'Bob de Collega', actual: $named[0]['proposedByName']);
		$this->assertSame(expected: 'nameless', actual: $named[1]['proposedByName'], message: 'an account without a display name reads as its uid');
		$this->assertNull(actual: $named[2]['proposedByName'], message: 'a portal reference is not a name');
		$this->assertNull(actual: $named[3]['proposedByName']);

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
		$schemas = $this->createMock(originalClassName: PortalSchemaReaderInterface::class);
		$schemas->method('readSchema')->willReturn($schema);
		$users = $this->createMock(originalClassName: IUserManager::class);
		$users->method('getDisplayName')->willReturnMap($names);

		return new ProposalLabels(schemas: $schemas, users: $users);

	}//end labels()

}//end class
