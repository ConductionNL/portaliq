<?php

/**
 * Portaliq Public Assistant Channel
 *
 * The channel adapter that passes an anonymous question to hermiq and the
 * answer back, with no identity and no tools.
 *
 * @category Service
 * @package  OCA\Portaliq\Service\Assistant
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
 * @spec openspec/changes/archive/2026-11-29-search-assistant-from-public-content/tasks.md#t03
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Assistant;

use OCA\Portaliq\Kernel\Contracts\PublicAssistantChannelInterface;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Duck-typed client for hermiq's entry point for channel adapters.
 *
 * It is in-process and carries no session, subject, organisation claim,
 * address or visitor id. When hermiq or its entry point is missing the
 * channel is unavailable and the widget stays off.
 *
 * @spec openspec/changes/archive/2026-11-29-search-assistant-from-public-content/tasks.md#t03
 */
class PublicAssistantChannel implements PublicAssistantChannelInterface {

	/**
	 * The entry point hermiq publishes for sibling apps (hermiq REQ-PUBCHAT-004,
	 * `PublicChatEntryPoint::ask(channelKey, question, locale, sourceScope,
	 * conversationToken)`), by name only. Nextcloud autoloads an app's classes
	 * while the app is enabled, so `class_exists()` doubles as the "is hermiq
	 * on" check.
	 *
	 * @var string
	 */
	public const ENTRY_CLASS = 'OCA\\Hermiq\\PublicChat\\PublicChatEntryPoint';

	/**
	 * The key of the hermiq app channel a portal asks on, before the portal's
	 * slug: an administrator declares the channel `app:portaliq:<slug>` in
	 * hermiq, with its agent, scope and daily limit.
	 *
	 * @var string
	 */
	public const CHANNEL_PREFIX = 'app:portaliq:';

	/**
	 * The longest question forwarded.
	 *
	 * @var int
	 */
	public const MAX_QUESTION = 500;

	/**
	 * Constructor.
	 *
	 * @param ContainerInterface $container Resolves hermiq's entry point when it is there.
	 * @param LoggerInterface $logger The logger.
	 * @param PublicSourceScope $scope What the assistant may read.
	 * @param PersonalDetailsFilter $filter Removes personal details from a question.
	 * @param string $entryClass The entry point's class name; a test names a fake.
	 */
	public function __construct(
		private readonly ContainerInterface $container,
		private readonly LoggerInterface $logger,
		private readonly PublicSourceScope $scope,
		private readonly PersonalDetailsFilter $filter,
		private readonly string $entryClass = self::ENTRY_CLASS,
	) {
	}//end __construct()

	/**
	 * Whether hermiq's entry point can be called.
	 *
	 * @return bool True when it is installed and resolves.
	 *
	 * @spec openspec/changes/archive/2026-11-29-search-assistant-from-public-content/tasks.md#t03
	 */
	public function isAvailable(): bool {
		return $this->entry() !== null;
	}//end isAvailable()

	/**
	 * Ask one question.
	 *
	 * @param array<string, mixed> $portal The resolved portal object.
	 * @param string $question The visitor's question.
	 * @param string $locale The visitor's locale.
	 * @param string $conversationId The conversation token hermiq issued earlier in the visit, or ''.
	 *
	 * @return array{status: string, answer: ?string, sources: array<int, array<string, string>>, removed: bool, conversationId: string}
	 *         `status` is `answered`, `abstained` or `unavailable`. An answer with no
	 *         admitted source is an abstention and carries no text.
	 *
	 * @spec openspec/changes/archive/2026-11-29-search-assistant-from-public-content/tasks.md#t03
	 * @spec openspec/changes/archive/2026-11-29-search-assistant-from-public-content/tasks.md#t01
	 */
	public function ask(array $portal, string $question, string $locale, string $conversationId=''): array {
		$empty = ['status' => 'unavailable', 'answer' => null, 'sources' => [], 'removed' => false, 'conversationId' => ''];
		$entry = $this->entry();
		if ($entry === null) {
			return $empty;
		}

		$clean = $this->filter->strip(text: mb_substr(trim($question), 0, self::MAX_QUESTION));
		$scope = $this->scope->forPortal(portal: (string)($portal['slug'] ?? ''), settings: $this->scope->settingsFor(portal: $portal));

		$reply = $this->reply(entry: $entry, scope: $scope, question: $clean['text'], locale: $locale, conversationId: $conversationId);
		if ($reply === null) {
			return $empty;
		}

		return $this->outcome(reply: $reply, scope: $scope, removed: $clean['removed']);
	}//end ask()

	/**
	 * Hermiq's reply to the cleaned question, or null when the channel is unavailable.
	 *
	 * @param object               $entry          Hermiq's entry point.
	 * @param array<string, mixed> $scope          The portal's source scope.
	 * @param string               $question       The cleaned question.
	 * @param string               $locale         The visitor's locale.
	 * @param string               $conversationId The conversation token hermiq issued earlier in the visit, or ''.
	 *
	 * @return array<string, mixed>|null The reply; null when the call throws or the channel answers `available: false`.
	 */
	private function reply(object $entry, array $scope, string $question, string $locale, string $conversationId): ?array {
		$token = null;
		if ($conversationId !== '') {
			$token = $conversationId;
		}

		try {
			// Only what is named here is forwarded: no session, subject, claim, address or visitor id.
			// Hermiq's entry point takes no tools at all: the channel's turn runs tool-free.
			$reply = self::asArray(
				reply: $entry->ask(
					channelKey: self::CHANNEL_PREFIX . $scope['portal'],
					question: $question,
					locale: $locale,
					sourceScope: self::pairsOf(scope: $scope),
					conversationToken: $token,
				)
			);
		} catch (Throwable $e) {
			$this->logger->info('Portaliq: public assistant unavailable', ['reason' => $e->getMessage()]);
			return null;
		}

		// A channel that is stopped, over its limit or not declared answers `available: false`.
		if (($reply['available'] ?? true) === false) {
			return null;
		}

		return $reply;
	}//end reply()

	/**
	 * The answer of a reply, or an abstention when no source in scope supports it.
	 *
	 * @param array<string, mixed> $reply   Hermiq's reply.
	 * @param array<string, mixed> $scope   The portal's source scope.
	 * @param bool                 $removed Whether personal details were removed from the question.
	 *
	 * @return array{status: string, answer: ?string, sources: array<int, array<string, string>>, removed: bool, conversationId: string}
	 */
	private function outcome(array $reply, array $scope, bool $removed): array {
		$sources = $this->sourcesFrom(reply: $reply, scope: $scope);
		$answer  = $this->text(reply: $reply, key: 'answer');
		$issued  = $this->text(reply: $reply, key: 'conversationToken');

		// No source supports it: abstain, and show no generated text.
		if ($sources === [] || $answer === '') {
			return ['status' => 'abstained', 'answer' => null, 'sources' => [], 'removed' => $removed, 'conversationId' => $issued];
		}

		return ['status' => 'answered', 'answer' => $answer, 'sources' => $sources, 'removed' => $removed, 'conversationId' => $issued];
	}//end outcome()

	/**
	 * The sources of a reply that sit inside the scope and can be linked.
	 *
	 * @param mixed $reply hermiq's reply.
	 * @param array<string, mixed> $scope The scope.
	 *
	 * @return array<int, array<string, string>> The admitted sources.
	 */
	private function sourcesFrom(mixed $reply, array $scope): array {
		if (is_array($reply) === false) {
			return [];
		}

		$sources = [];
		foreach ((array)($reply['sources'] ?? []) as $source) {
			if (is_array($source) === false || $this->scope->admits(source: $source, scope: $scope) === false) {
				continue;
			}

			$url   = (string)($source['url'] ?? '');
			$title = (string)($source['title'] ?? '');
			if ($title === '' || preg_match('#^(https?://|/)#', $url) !== 1) {
				continue;
			}

			$sources[] = ['title' => $title, 'url' => $url, 'type' => (string)$source['schema']];
		}

		return $sources;
	}//end sourcesFrom()

	/**
	 * Hermiq's entry point, or null when it is not enabled or cannot be built.
	 *
	 * @return object|null The entry point.
	 */
	private function entry(): ?object {
		if (class_exists($this->entryClass) === false) {
			return null;
		}

		try {
			$entry = $this->container->get($this->entryClass);
		} catch (Throwable $e) {
			$this->logger->info('Portaliq: public assistant entry point cannot be built', ['reason' => $e->getMessage()]);
			return null;
		}

		if (is_object($entry) === true && method_exists($entry, 'ask') === true) {
			return $entry;
		}

		return null;
	}//end entry()

	/**
	 * The register and schema pairs hermiq reads for the scope: they only
	 * narrow the app channel's declared scope.
	 *
	 * @param array<string, mixed> $scope The scope from PublicSourceScope::forPortal().
	 *
	 * @return array<int, array{register: string, schema: string}> The pairs.
	 *
	 * @spec openspec/changes/archive/2026-11-29-search-assistant-from-public-content/tasks.md#t01
	 */
	private static function pairsOf(array $scope): array {
		$pairs = [];
		foreach ((array)($scope['sources'] ?? []) as $source) {
			if (is_array($source) === true && is_string($source['register'] ?? null) === true && is_string($source['schema'] ?? null) === true) {
				$pairs[] = ['register' => $source['register'], 'schema' => $source['schema']];
			}
		}

		return $pairs;
	}//end pairsOf()

	/**
	 * Hermiq's answer as an array: its `PublicAnswer::toArray()`, or the array itself.
	 *
	 * @param mixed $reply What the entry point returned.
	 *
	 * @return array<string, mixed> The answer, or an empty one for anything else.
	 *
	 * @spec openspec/changes/archive/2026-11-29-search-assistant-from-public-content/tasks.md#t01
	 */
	private static function asArray(mixed $reply): array {
		if (is_object($reply) === true && method_exists($reply, 'toArray') === true) {
			$reply = $reply->toArray();
		}

		if (is_array($reply) === true) {
			return $reply;
		}

		return [];
	}//end asArray()

	/**
	 * One trimmed string out of a reply, or ''.
	 *
	 * @param mixed $reply hermiq's reply.
	 * @param string $key The key to read.
	 *
	 * @return string The text.
	 */
	private function text(mixed $reply, string $key): string {
		if (is_array($reply) === true && is_string($reply[$key] ?? null) === true) {
			return trim($reply[$key]);
		}

		return '';
	}//end text()
}//end class
