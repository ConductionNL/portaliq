<?php

/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Proposals;

use OCA\Portaliq\Kernel\Contracts\PortalSchemaReaderInterface;
use OCA\Portaliq\Service\PortalObjectWriter;
use OCA\Portaliq\Service\Proposals\ProposalLabels;
use OCA\Portaliq\Service\Proposals\ProposalQueueReader;
use OCA\Portaliq\Service\Proposals\ProposalService;
use OCA\Portaliq\Service\Proposals\ReviewerObjectWriter;
use OCP\IUserManager;
use PHPUnit\Framework\TestCase;

/**
 * The queue a reviewer reads and the proposals a colleague lists come with
 * field titles and the colleague's name (board PtReviewProposal); the
 * colleague's form fields come with their titles.
 *
 * @spec openspec/changes/archive/2026-11-30-change-proposals-reach-the-case-page/tasks.md#t07
 */
class ProposalServiceLabelsTest extends TestCase {

	/**
	 * The queue on a record and a proposer's own list are labelled.
	 *
	 * @return void
	 */
	public function testTheQueueAndTheOwnListReadWithTitlesAndTheColleaguesName(): void {
		$row    = [
			'uuid'          => 'p-1',
			'channel'       => 'staff',
			'proposedBy'    => 'colleague-bob',
			'subjectSchema' => 'case',
			'changes'       => [['property' => 'phone', 'proposedValue' => '06']],
		];
		$reader = $this->createMock(originalClassName: ProposalQueueReader::class);
		$reader->method('forSubject')->willReturn([$row]);
		$reader->method('mine')->willReturn([$row]);
		$service = $this->service(reader: $reader, labelled: true);

		$lists = [
			$service->forSubject(subject: ['register' => 'dossiq', 'schema' => 'case', 'id' => 'c-1']),
			$service->mine(proposedBy: 'colleague-bob'),
		];
		foreach ($lists as $list) {
			$this->assertSame(expected: 'Telefoonnummer', actual: $list[0]['changes'][0]['title']);
			$this->assertSame(expected: 'Bob de Collega', actual: $list[0]['proposedByName']);
		}

	}//end testTheQueueAndTheOwnListReadWithTitlesAndTheColleaguesName()

	/**
	 * The colleague's form fields take their titles.
	 *
	 * @return void
	 */
	public function testFieldsAreTitled(): void {
		$service = $this->service(reader: $this->createMock(originalClassName: ProposalQueueReader::class), labelled: true);

		$this->assertSame(
			expected: [['property' => 'phone', 'value' => '06', 'title' => 'Telefoonnummer']],
			actual: $service->titled(fields: [['property' => 'phone', 'value' => '06']], schema: 'case')
		);

	}//end testFieldsAreTitled()

	/**
	 * Without labels the stored shape is answered as it is.
	 *
	 * @return void
	 */
	public function testWithoutLabelsNothingChanges(): void {
		$row    = ['uuid' => 'p-1', 'changes' => [['property' => 'phone']]];
		$reader = $this->createMock(originalClassName: ProposalQueueReader::class);
		$reader->method('forSubject')->willReturn([$row]);
		$service = $this->service(reader: $reader, labelled: false);

		$this->assertSame(expected: [$row], actual: $service->forSubject(subject: ['register' => 'dossiq', 'schema' => 'case', 'id' => 'c-1']));
		$this->assertSame(expected: [['property' => 'phone']], actual: $service->titled(fields: [['property' => 'phone']], schema: 'case'));

	}//end testWithoutLabelsNothingChanges()

	/**
	 * The service over a queue reader, with or without labels.
	 *
	 * @param ProposalQueueReader $reader The queue reader.
	 * @param bool $labelled Whether the service has labels.
	 *
	 * @return ProposalService
	 */
	private function service(ProposalQueueReader $reader, bool $labelled): ProposalService {
		$labels = null;
		if ($labelled === true) {
			$schemas = $this->createMock(originalClassName: PortalSchemaReaderInterface::class);
			$schemas->method('readSchema')->willReturn(['properties' => ['phone' => ['title' => 'Telefoonnummer']]]);
			$users = $this->createMock(originalClassName: IUserManager::class);
			$users->method('getDisplayName')->willReturnMap([['colleague-bob', 'Bob de Collega']]);
			$labels = new ProposalLabels(schemas: $schemas, users: $users);
		}

		return new ProposalService(
			writer: $this->createMock(originalClassName: PortalObjectWriter::class),
			reviewerWriter: $this->createMock(originalClassName: ReviewerObjectWriter::class),
			queueReader: $reader,
			labels: $labels
		);

	}//end service()

}//end class
