<?php

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service;

use OCA\Portaliq\Service\PollService;
use OCA\Portaliq\Service\PortalObjectReader;
use OCA\Portaliq\Service\PortalObjectWriter;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/**
 * The edges of answering a poll: an incomplete answer, a subject without an
 * audience, a write the store refuses, an unparsable close date and an
 * existing response that carries its id only under `@self`.
 */
#[CoversClass(PollService::class)]
class PollServiceEdgesTest extends TestCase {

	private PortalObjectReader&MockObject $reader;

	private PortalObjectWriter&MockObject $writer;

	protected function setUp(): void {
		$this->reader = $this->createMock(PortalObjectReader::class);
		$this->writer = $this->createMock(PortalObjectWriter::class);
	}//end setUp()

	public function testAnAnswerWithoutAnOptionIsRefusedBeforeAnyRead(): void {
		$this->reader->expects($this->never())->method('readCollection');
		$this->writer->expects($this->never())->method('createObject');

		$result = $this->service()->respond(pollId: 'poll-1', optionId: '', subject: ['audience' => 'parent', 'organisation' => 'org', 'subjectRef' => 'g-1']);

		$this->assertSame(['error' => 'refused'], $result);
	}//end testAnAnswerWithoutAnOptionIsRefusedBeforeAnyRead()

	public function testASubjectWithoutAnAudienceFindsNoPollToAnswer(): void {
		$this->reader->expects($this->never())->method('readCollection');

		$result = $this->service()->respond(pollId: 'poll-1', optionId: 'a', subject: ['organisation' => 'org', 'subjectRef' => 'g-1']);

		$this->assertSame(['error' => 'not_found'], $result);
	}//end testASubjectWithoutAnAudienceFindsNoPollToAnswer()

	public function testAResponseTheStoreDoesNotWriteIsReportedNotRecorded(): void {
		$this->stubReads(poll: $this->poll(closesAt: ''), existing: []);
		$this->writer->expects($this->once())->method('createObject')->willReturn(null);

		$result = $this->service()->respond(pollId: 'poll-1', optionId: 'a', subject: $this->subject());

		$this->assertSame(['error' => 'not_recorded'], $result);
	}//end testAResponseTheStoreDoesNotWriteIsReportedNotRecorded()

	public function testAnUnparsableCloseDateLeavesThePollOpen(): void {
		$this->stubReads(poll: $this->poll(closesAt: 'not-a-date-at-all'), existing: []);
		$this->writer->expects($this->once())->method('createObject')->willReturn(['uuid' => 'resp-1']);

		$result = $this->service()->respond(pollId: 'poll-1', optionId: 'a', subject: $this->subject());

		$this->assertSame(['responded' => true], $result);
	}//end testAnUnparsableCloseDateLeavesThePollOpen()

	public function testAnExistingResponseIsUpdatedByTheIdUnderSelf(): void {
		$this->stubReads(poll: $this->poll(closesAt: ''), existing: [['pollId' => 'poll-1', '@self' => ['id' => 'resp-under-self']]]);
		$this->writer->expects($this->never())->method('createObject');
		$this->writer->expects($this->once())->method('updateObject')
			->with($this->anything(), 'portalPollResponse', 'subjectRef', 'g-1', $this->anything(), 'resp-under-self', $this->anything())
			->willReturn(['uuid' => 'resp-under-self']);

		$result = $this->service()->respond(pollId: 'poll-1', optionId: 'a', subject: $this->subject());

		$this->assertSame(['responded' => true], $result);
	}//end testAnExistingResponseIsUpdatedByTheIdUnderSelf()

	public function testAnExistingResponseWithoutAnyIdIsUpdatedByTheEmptyId(): void {
		$this->stubReads(poll: $this->poll(closesAt: ''), existing: [['pollId' => 'poll-1']]);
		$this->writer->expects($this->once())->method('updateObject')
			->with($this->anything(), $this->anything(), $this->anything(), $this->anything(), $this->anything(), '', $this->anything())
			->willReturn(null);

		$result = $this->service()->respond(pollId: 'poll-1', optionId: 'a', subject: $this->subject());

		$this->assertSame(['error' => 'not_recorded'], $result);
	}//end testAnExistingResponseWithoutAnyIdIsUpdatedByTheEmptyId()

	/**
	 * @param array<string, mixed>             $poll     The one poll the subject sees.
	 * @param array<int, array<string, mixed>> $existing The subject's response rows.
	 */
	private function stubReads(array $poll, array $existing): void {
		$this->reader->method('readCollection')->willReturnCallback(
			static function (string $register, string $schema) use ($poll, $existing): array {
				return $schema === 'portalPoll' ? [$poll] : $existing;
			}
		);
	}//end stubReads()

	/**
	 * @return array<string, mixed>
	 */
	private function poll(string $closesAt): array {
		return [
			'uuid' => 'poll-1',
			'audience' => 'parent',
			'organisation' => 'org',
			'closesAt' => $closesAt,
			'options' => [['id' => 'a', 'label' => 'Ja'], ['id' => 'b', 'label' => 'Nee']],
		];
	}//end poll()

	/**
	 * @return array<string, string>
	 */
	private function subject(): array {
		return ['audience' => 'parent', 'organisation' => 'org', 'subjectRef' => 'g-1'];
	}//end subject()

	private function service(): PollService {
		return new PollService($this->reader, $this->writer);
	}//end service()
}//end class
