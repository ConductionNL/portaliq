<?php

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Assistant;

use OCA\Portaliq\Service\Assistant\PersonalDetailsFilter;
use OCA\Portaliq\Service\Assistant\PublicAssistantChannel;
use OCA\Portaliq\Service\Assistant\PublicSourceScope;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use RuntimeException;

/**
 * What hermiq's PublicChatEntryPoint::ask() returns: a PublicAnswer, read
 * through its toArray().
 */
class FakePublicAnswer {

	/**
	 * Constructor.
	 *
	 * @param array<string, mixed> $values The answer's fields.
	 */
	public function __construct(private readonly array $values) {
	}

	/**
	 * The answer as hermiq serialises it.
	 *
	 * @return array<string, mixed>
	 */
	public function toArray(): array {
		return $this->values;
	}
}

/**
 * A stand-in for hermiq's entry point (REQ-PUBCHAT-004): answers what the test
 * hands it and records the named arguments it was called with.
 */
class FakeAssistantEntry {

	/**
	 * The reply, or an exception to throw.
	 * @var array<string, mixed>|RuntimeException
	 */
	public array|RuntimeException $reply = [];

	/**
	 * Every call's arguments.
	 * @var array<int, array<string, mixed>>
	 */
	public array $calls = [];

	/**
	 * Hermiq's ask(), with the named parameters the channel passes.
	 * @param string $channelKey The app channel's key.
	 * @param string $question The question.
	 * @param string $locale The locale.
	 * @param array<int, array<string, string>> $sourceScope The register and schema pairs.
	 * @param string|null $conversationToken The conversation token.
	 * @return FakePublicAnswer
	 */
	public function ask(string $channelKey, string $question, string $locale, array $sourceScope, ?string $conversationToken): FakePublicAnswer {
		$this->calls[] = compact('channelKey', 'question', 'locale', 'sourceScope', 'conversationToken');
		if ($this->reply instanceof RuntimeException) {
			throw $this->reply;
		}

		return new FakePublicAnswer($this->reply);
	}
}

/**
 * search-assistant-from-public-content REQ-SAP-002, REQ-SAP-004, REQ-SAP-005:
 * the adapter forwards no identity, removes personal details and asks for no tool.
 *
 * @spec openspec/changes/archive/2026-11-29-search-assistant-from-public-content/tasks.md#t03
 */
class PublicAssistantChannelTest extends TestCase {

	private function channel(object $entry, string $class=FakeAssistantEntry::class): PublicAssistantChannel {
		$container = $this->createMock(ContainerInterface::class);
		$container->method('get')->willReturn($entry);

		return new PublicAssistantChannel(
			$container,
			$this->createMock(LoggerInterface::class),
			new PublicSourceScope(),
			new PersonalDetailsFilter(),
			$class,
		);
	}

	private function answered(): FakeAssistantEntry {
		$entry        = new FakeAssistantEntry();
		$entry->reply = [
			'answer'            => 'Op Koningsdag wordt het afval een dag later opgehaald.',
			'sources'           => [['title' => 'Afvalkalender feestdagen', 'url' => '/afval', 'register' => 'portaliq', 'schema' => 'page']],
			'conversationToken' => 'c-1',
			'disclosure'        => 'U praat met een AI-assistent.',
			'available'         => true,
		];
		return $entry;
	}

	public function testNoIdentityForwarded(): void {
		$entry = $this->answered();
		$this->channel($entry)->ask(portal: ['slug' => 'z', 'organisation' => 'org-1', 'subjectRef' => 's'], question: 'Wanneer?', locale: 'nl', conversationId: 'c-0');

		$this->assertCount(1, $entry->calls);
		$this->assertSame(expected: ['channelKey', 'question', 'locale', 'sourceScope', 'conversationToken'], actual: array_keys($entry->calls[0]));
		$this->assertSame(expected: 'app:portaliq:z', actual: $entry->calls[0]['channelKey']);
		$this->assertSame(expected: 'c-0', actual: $entry->calls[0]['conversationToken']);
		$this->assertStringNotContainsString('org-1', json_encode($entry->calls[0]));

	}//end testNoIdentityForwarded()

	public function testCitizenServiceNumberRemoved(): void {
		$entry = $this->answered();
		$reply = $this->channel($entry)->ask(portal: ['slug' => 'z'], question: 'Mijn bsn is 111222333 en mail mij op ans@example.nl of 06 12345678', locale: 'nl');

		$this->assertSame('Mijn bsn is [removed] en mail mij op [removed] of [removed]', $entry->calls[0]['question']);
		$this->assertTrue($reply['removed']);

	}//end testCitizenServiceNumberRemoved()

	public function testANumberThatFailsTheElevenTestStays(): void {
		$entry = $this->answered();
		$reply = $this->channel($entry)->ask(portal: ['slug' => 'z'], question: 'Postbus 123456789 openen?', locale: 'nl');

		$this->assertSame('Postbus 123456789 openen?', $entry->calls[0]['question']);
		$this->assertFalse($reply['removed']);

	}//end testANumberThatFailsTheElevenTestStays()

	public function testNoToolsRequested(): void {
		// Hermiq's entry point has no tools parameter: the channel's turn runs tool-free, and nothing else is passed.
		$entry = $this->answered();
		$this->channel($entry)->ask(portal: ['slug' => 'z'], question: 'Vraag een parkeervergunning voor me aan', locale: 'nl');

		$this->assertArrayNotHasKey(key: 'tools', array: $entry->calls[0]);
		$this->assertCount(expectedCount: 5, haystack: $entry->calls[0]);

	}//end testNoToolsRequested()

	/**
	 * The portal asks its own app channel, for its public register and schema pairs only.
	 *
	 * @return void
	 */
	public function testThePortalAsksItsAppChannelForItsPublicSchemasOnly(): void {
		$entry = $this->answered();
		$this->channel(entry: $entry)->ask(portal: ['slug' => 'zuiddrecht'], question: 'Afval?', locale: 'nl');

		$this->assertSame(expected: 'app:portaliq:zuiddrecht', actual: $entry->calls[0]['channelKey']);
		$this->assertSame(
			expected: [
				['register' => 'portaliq', 'schema' => 'page'],
				['register' => 'portaliq', 'schema' => 'glossaryTerm'],
				['register' => 'publication', 'schema' => 'publication'],
			],
			actual: $entry->calls[0]['sourceScope']
		);
		$this->assertNull(actual: $entry->calls[0]['conversationToken']);

	}//end testThePortalAsksItsAppChannelForItsPublicSchemasOnly()

	/**
	 * A stopped, limited or undeclared channel is unavailable, not an abstention.
	 *
	 * @return void
	 */
	public function testAStoppedChannelIsUnavailableNotAnAbstention(): void {
		$entry        = new FakeAssistantEntry();
		$entry->reply = [
			'answer'            => 'This assistant is not available right now.',
			'sources'           => [],
			'conversationToken' => 'c-0',
			'disclosure'        => '',
			'available'         => false,
		];

		$reply = $this->channel(entry: $entry)->ask(portal: ['slug' => 'z'], question: 'Afval?', locale: 'nl', conversationId: 'c-0');

		$this->assertSame(
			expected: ['status' => 'unavailable', 'answer' => null, 'sources' => [], 'removed' => false, 'conversationId' => ''],
			actual: $reply
		);

	}//end testAStoppedChannelIsUnavailableNotAnAbstention()

	public function testAnAnswerWithASourceIsShown(): void {
		$reply = $this->channel($this->answered())->ask(portal: ['slug' => 'z'], question: 'Afval?', locale: 'nl');

		$this->assertSame('answered', $reply['status']);
		$this->assertSame(expected: ['title' => 'Afvalkalender feestdagen', 'url' => '/afval', 'type' => 'page'], actual: $reply['sources'][0]);
		$this->assertSame('c-1', $reply['conversationId']);

	}//end testAnAnswerWithASourceIsShown()

	/**
	 * The first question of a visit carries no conversation token, not an empty one.
	 *
	 * @return void
	 */
	public function testTheFirstQuestionSendsNoConversationToken(): void {
		$entry = $this->answered();
		$this->channel($entry)->ask(portal: ['slug' => 'z'], question: 'Afval?', locale: 'nl');

		$this->assertNull($entry->calls[0]['conversationToken']);
		$this->assertSame(expected: 'Afval?', actual: $entry->calls[0]['question']);

	}//end testTheFirstQuestionSendsNoConversationToken()

	public function testAnAnswerWithoutAnAdmittedSourceIsAnAbstention(): void {
		$entry        = new FakeAssistantEntry();
		$entry->reply = [
			'answer'  => 'Een verzonnen antwoord.',
			'sources' => [
				['register' => 'portaliq', 'schema' => 'portalMessage', 'title' => 'Bericht', 'url' => '/mijn/berichten'],
				['register' => 'portaliq', 'schema' => 'page', 'title' => 'Zonder link', 'url' => 'javascript:alert(1)'],
				['title' => 'Zonder soort', 'url' => '/afval'],
			],
		];
		$reply = $this->channel($entry)->ask(portal: ['slug' => 'z'], question: 'Iets?', locale: 'nl');

		$this->assertSame('abstained', $reply['status']);
		$this->assertNull($reply['answer']);
		$this->assertSame([], $reply['sources']);

	}//end testAnAnswerWithoutAnAdmittedSourceIsAnAbstention()

	public function testTheChannelIsUnavailableWithoutHermiq(): void {
		$channel = $this->channel(entry: new FakeAssistantEntry(), class: 'OCA\\Hermiq\\PublicChat\\DoesNotExist');

		$this->assertFalse($channel->isAvailable());
		$this->assertSame('unavailable', $channel->ask(portal: ['slug' => 'z'], question: 'Hallo', locale: 'nl')['status']);

	}//end testTheChannelIsUnavailableWithoutHermiq()

	public function testAFailingEntryPointIsUnavailableNotAnAnswer(): void {
		$entry        = new FakeAssistantEntry();
		$entry->reply = new RuntimeException('model down');

		$this->assertSame('unavailable', $this->channel($entry)->ask(portal: ['slug' => 'z'], question: 'Hallo', locale: 'nl')['status']);

	}//end testAFailingEntryPointIsUnavailableNotAnAnswer()
}//end class
