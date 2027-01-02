<?php

/**
 * Guardian Message Translator
 *
 * Shows a thread's messages in the reader's language. For each message the
 * reader did not send, it reuses a stored translation for that language or
 * asks hermiq for one (at most three new ones per request), stores it on the
 * message next to the original body, and attaches it to the row as
 * `translation` so the portal renders the AI notice (decision D24).
 *
 * @category Service
 * @package  OCA\Portaliq\Service\Messaging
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
 * @spec openspec/specs/guardian-message-translation/spec.md#requirement-translation-work-per-request-is-bounded-and-skips-what-needs-none
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Messaging;

use OCA\Portaliq\Kernel\Contracts\GuardianMessageTranslatorInterface;

/**
 * Attaches (and stores) AI translations for one reader.
 *
 * @spec openspec/specs/guardian-message-translation/spec.md#requirement-translation-work-per-request-is-bounded-and-skips-what-needs-none
 */
class GuardianMessageTranslator implements GuardianMessageTranslatorInterface {
	/**
	 * The schema the messages live in.
	 */
	private const MESSAGE_SCHEMA = 'guardianMessage';

	/**
	 * How many new translations one request may ask hermiq for. A provider
	 * call takes seconds; the rest follow on the next load.
	 */
	public const NEW_PER_REQUEST = 3;

	/**
	 * Constructor.
	 *
	 * @param MessageTranslationClient $client The duck-typed hermiq client.
	 * @param MessageStore $store Writes the translation onto the message.
	 */
	public function __construct(
		private readonly MessageTranslationClient $client,
		private readonly MessageStore $store,
	) {
	}//end __construct()

	/**
	 * The messages as the reader should see them.
	 *
	 * @param array<int, array<string, mixed>> $messages The thread's messages, already authorised.
	 * @param string $readerRef The reader's own subjectRef.
	 * @param string $language The reader's `messageLanguage`, '' for as written.
	 * @param string $schema The schema the rows live in and are stored back to:
	 *                       `guardianMessage`, or `newsItem` for the news feed.
	 * @param string $titleField A field translated with the body into the same
	 *                           entry as `title` (`title` for news), '' for none.
	 * @param string $textField The field translated into the entry's `text`:
	 *                          `body`, or `title` for a newsletter, whose entry
	 *                          then carries the same text as its `title`.
	 * @param int|null $budget The new translations this request may still ask
	 *                         for, spent in place so several calls share one
	 *                         bound; null for a fresh bound.
	 *
	 * @return array<int, array<string, mixed>> The same messages, each carrying
	 *                                          `translation` when one applies.
	 *
	 * @spec openspec/specs/guardian-message-translation/spec.md#requirement-translation-work-per-request-is-bounded-and-skips-what-needs-none
	 * @spec openspec/specs/guardian-message-translation/spec.md#requirement-the-stored-message-keeps-both-texts-and-the-provenance
	 * @spec openspec/specs/guardian-message-translation/spec.md#requirement-a-news-item-keeps-its-ai-translations-next-to-the-original
	 * @spec openspec/specs/guardian-message-translation/spec.md#requirement-a-news-title-is-translated-with-its-body
	 * @spec openspec/specs/guardian-message-translation/spec.md#requirement-a-newsletter-keeps-its-title-translations-next-to-the-original
	 */
	public function forReader(
		array $messages,
		string $readerRef,
		string $language,
		string $schema = self::MESSAGE_SCHEMA,
		string $titleField = '',
		string $textField = 'body',
		?int &$budget = null
	): array {
		if ($language === '') {
			return $messages;
		}

		$state = [
			'budget'    => ($budget ?? self::NEW_PER_REQUEST),
			'readerRef' => $readerRef,
			'language'  => $language,
			'fields'    => ['schema' => $schema, 'title' => $titleField, 'text' => $textField],
		];
		foreach ($messages as $index => $message) {
			$messages[$index] = $this->translatedMessage(message: $message, state: $state);
		}

		$budget = $state['budget'];
		return $messages;
	}//end forReader()

	/**
	 * One message, carrying its translation unless it is the reader's own or has no text.
	 *
	 * @param array<string, mixed> $message The message.
	 * @param array<string, mixed> $state   The reader, language, fields and the remaining `budget`, spent in place.
	 *
	 * @return array<string, mixed> The message.
	 */
	private function translatedMessage(array $message, array &$state): array {
		if ($this->needsNoTranslation(message: $message, readerRef: $state['readerRef'], textField: $state['fields']['text']) === true) {
			return $message;
		}

		$budget  = $state['budget'];
		$message = $this->withTranslation(message: $message, language: $state['language'], fields: $state['fields'], budget: $budget);
		$state['budget'] = $budget;
		return $message;
	}//end translatedMessage()

	/**
	 * Whether a message is the reader's own, or has no text to translate.
	 *
	 * @param array<string, mixed> $message   The message.
	 * @param string               $readerRef The reader's own subjectRef.
	 * @param string               $textField The field translated into the entry's `text`.
	 *
	 * @return bool
	 */
	private function needsNoTranslation(array $message, string $readerRef, string $textField): bool {
		return (string)($message['senderRef'] ?? '') === $readerRef || (string)($message[$textField] ?? '') === '';
	}//end needsNoTranslation()

	/**
	 * The message carrying its `translation` when one applies.
	 *
	 * @param array<string, mixed>                               $message  The row.
	 * @param string                                             $language The reader's language.
	 * @param array{schema: string, title: string, text: string} $fields   The schema the row is stored back to,
	 *                                                                     its title field and its text field.
	 * @param int                                                $budget   The remaining per-request budget, spent in place.
	 *
	 * @return array<string, mixed>
	 */
	private function withTranslation(array $message, string $language, array $fields, int &$budget): array {
		$entry = $this->entryFor(message: $message, language: $language, fields: $fields, budget: $budget);
		if ($entry !== null && $this->differs(entry: $entry, language: $language) === true) {
			$message['translation'] = $entry;
		}

		return $message;
	}//end withTranslation()

	/**
	 * The reader's entry for one row: the stored one, a new one while the
	 * budget lasts, or the stored one with its title added (a row translated
	 * before titles were). Each call to hermiq spends one from the budget.
	 *
	 * @param array<string, mixed> $message The row.
	 * @param string $language The reader's language.
	 * @param array{schema: string, title: string, text: string} $fields The schema
	 *        the row is stored back to, its title field ('' for none) and its text field.
	 * @param int $budget The remaining per-request budget, spent in place.
	 *
	 * @return array<string, mixed>|null The entry, or null.
	 */
	private function entryFor(array $message, string $language, array $fields, int &$budget): ?array {
		$schema     = $fields['schema'];
		$titleField = $fields['title'];
		$entry      = $this->storedEntry(message: $message, language: $language);
		if ($budget <= 0) {
			return $entry;
		}

		if ($entry === null) {
			$budget--;
			return $this->translateAndStore(message: $message, language: $language, schema: $schema, fields: $fields);
		}

		if ($this->lacksTitle(entry: $entry, message: $message, titleField: $titleField, language: $language) === true) {
			$budget--;
			return $this->addTitle(message: $message, entry: $entry, schema: $schema, titleField: $titleField);
		}

		return $entry;
	}//end entryFor()

	/**
	 * The stored translation of this message for this language, if any.
	 *
	 * @param array<string, mixed> $message The message.
	 * @param string $language The reader's language.
	 *
	 * @return array<string, mixed>|null
	 */
	private function storedEntry(array $message, string $language): ?array {
		foreach ((array)($message['translations'] ?? []) as $entry) {
			if (is_array($entry) === true && (string)($entry['targetLanguage'] ?? '') === $language) {
				return $entry;
			}
		}

		return null;
	}//end storedEntry()

	/**
	 * Ask hermiq, and store a labelled answer on the message next to its body.
	 *
	 * @param array<string, mixed> $message The message.
	 * @param string $language The reader's language.
	 * @param string $schema The schema the row is stored back to.
	 * @param array{schema: string, title: string, text: string} $fields The title
	 *        field translated into the entry's `title` ('' for none) and the text field.
	 *
	 * @return array<string, mixed>|null The new entry, or null.
	 *
	 * @spec openspec/specs/guardian-message-translation/spec.md#requirement-the-stored-message-keeps-both-texts-and-the-provenance
	 * @spec openspec/specs/guardian-message-translation/spec.md#requirement-a-news-title-is-translated-with-its-body
	 * @spec openspec/specs/guardian-message-translation/spec.md#requirement-a-newsletter-keeps-its-title-translations-next-to-the-original
	 */
	private function translateAndStore(array $message, string $language, string $schema, array $fields): ?array {
		$id = $this->store->rowId(row: $message);
		if ($id === null) {
			return null;
		}

		$entry = $this->client->translate(
			text: (string)$message[$fields['text']],
			targetLanguage: $language,
			originalRef: 'portaliq:' . $schema . ':' . $id
		);
		if ($entry === null) {
			return null;
		}

		$entry = $this->withNewsletterTitle(entry: $entry, fields: $fields);
		if ($fields['title'] !== $fields['text']) {
			$entry = $this->withTitle(entry: $entry, message: $message, schema: $schema, id: $id, titleField: $fields['title']);
		}

		$this->appendEntry(message: $message, entry: $entry, schema: $schema, id: $id);

		return $entry;
	}//end translateAndStore()

	/**
	 * A newsletter's entry with its title set to its text: the text is the title.
	 *
	 * @param array<string, mixed>                               $entry  The new entry.
	 * @param array{schema: string, title: string, text: string} $fields The title field and the text field.
	 *
	 * @return array<string, mixed>
	 */
	private function withNewsletterTitle(array $entry, array $fields): array {
		if ($fields['title'] !== '' && $fields['title'] === $fields['text']) {
			// A newsletter: the text is the title, so the entry's title is its text.
			$entry['title'] = (string)$entry['text'];
		}

		return $entry;
	}//end withNewsletterTitle()

	/**
	 * Store the message's translations with the new entry added.
	 *
	 * @param array<string, mixed> $message The message.
	 * @param array<string, mixed> $entry   The new entry.
	 * @param string               $schema  The schema the row is stored back to.
	 * @param string               $id      The row's id.
	 *
	 * @return void
	 */
	private function appendEntry(array $message, array $entry, string $schema, string $id): void {
		$entries   = array_values((array)($message['translations'] ?? []));
		$entries[] = $entry;
		$this->storeEntries(message: $message, entries: $entries, schema: $schema, id: $id);
	}//end appendEntry()

	/**
	 * Whether a stored entry still needs the title a news item has.
	 *
	 * @param array<string, mixed> $entry The stored entry.
	 * @param array<string, mixed> $message The row.
	 * @param string $titleField The title field, '' for none.
	 * @param string $language The reader's language.
	 *
	 * @return bool
	 */
	private function lacksTitle(array $entry, array $message, string $titleField, string $language): bool {
		return $titleField !== ''
			&& (string)($message[$titleField] ?? '') !== ''
			&& (string)($entry['title'] ?? '') === ''
			&& $this->differs(entry: $entry, language: $language) === true;
	}//end lacksTitle()

	/**
	 * Translate the title into a stored entry and store the entry in place.
	 *
	 * @param array<string, mixed> $message The row.
	 * @param array<string, mixed> $entry The stored entry without a title.
	 * @param string $schema The schema the row is stored back to.
	 * @param string $titleField The title field.
	 *
	 * @return array<string, mixed> The entry, with its title when hermiq labelled one.
	 *
	 * @spec openspec/specs/guardian-message-translation/spec.md#requirement-a-news-title-is-translated-with-its-body
	 */
	private function addTitle(array $message, array $entry, string $schema, string $titleField): array {
		$id = $this->store->rowId(row: $message);
		if ($id === null) {
			return $entry;
		}

		$titled = $this->withTitle(entry: $entry, message: $message, schema: $schema, id: $id, titleField: $titleField);
		if (isset($titled['title']) === false) {
			return $entry;
		}

		$entries = [];
		foreach ((array)($message['translations'] ?? []) as $stored) {
			if (is_array($stored) === true && (string)($stored['targetLanguage'] ?? '') === (string)($entry['targetLanguage'] ?? '')) {
				$stored = $titled;
			}

			$entries[] = $stored;
		}

		$this->storeEntries(message: $message, entries: $entries, schema: $schema, id: $id);
		return $titled;
	}//end addTitle()

	/**
	 * The entry with the translated title, when the row has one and hermiq
	 * labels its answer. The title shares the body's entry, so one notice and
	 * one provenance cover both; an unlabelled answer adds nothing.
	 *
	 * @param array<string, mixed> $entry The body's entry.
	 * @param array<string, mixed> $message The row.
	 * @param string $schema The schema, for the original reference.
	 * @param string $id The row id.
	 * @param string $titleField The title field, '' for none.
	 *
	 * @return array<string, mixed> The entry.
	 */
	private function withTitle(array $entry, array $message, string $schema, string $id, string $titleField): array {
		$title = (string)($message[$titleField] ?? '');
		if ($titleField === '' || $title === '') {
			return $entry;
		}

		$answer = $this->client->translate(
			text: $title,
			targetLanguage: (string)$entry['targetLanguage'],
			originalRef: 'portaliq:' . $schema . ':' . $id
		);
		if ($answer !== null) {
			$entry['title'] = (string)$answer['text'];
		}

		return $entry;
	}//end withTitle()

	/**
	 * Store the row with these translations, the row minus its envelope.
	 *
	 * @param array<string, mixed> $message The row as read.
	 * @param array<int, mixed> $entries The translations to store.
	 * @param string $schema The schema.
	 * @param string $id The row id.
	 *
	 * @return void
	 */
	private function storeEntries(array $message, array $entries, string $schema, string $id): void {
		$stored = $message;
		// Same shape as the read-receipt write: the row minus its envelope.
		unset($stored['translation'], $stored['@self']);
		$stored['translations'] = $entries;
		$this->store->save(schema: $schema, object: $stored, uuid: $id);
	}//end storeEntries()

	/**
	 * Whether the translation is into a different language than the source,
	 * compared on the primary subtag. A Dutch message for a Dutch reader is
	 * kept in the cache but shown as written.
	 *
	 * @param array<string, mixed> $entry The translation entry.
	 * @param string $language The reader's language.
	 *
	 * @return bool
	 */
	private function differs(array $entry, string $language): bool {
		$source = strtolower(explode('-', (string)($entry['sourceLanguage'] ?? 'und'))[0]);
		return $source !== strtolower(explode('-', $language)[0]);
	}//end differs()
}//end class
