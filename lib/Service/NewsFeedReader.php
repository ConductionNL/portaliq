<?php

/**
 * News Feed Reader
 *
 * Guardian-facing read path for `newsItem`/`newsletter` objects. Follows the
 * `portal-contribution-contract`'s OWN conventions without routing through
 * its generic engine (3-way school/group/child OR-targeting is not a shape
 * that engine's one-hop `via` join expresses in a single declaration — see
 * design.md "Architecture Overview"): the subject is always supplied by the
 * caller from its OWN validated session, never resolved here; an
 * out-of-audience id and a non-existent id answer IDENTICALLY (no existence
 * oracle); an unresolved audience yields zero rows, never an error.
 *
 * @category Service
 * @package  OCA\Portaliq\Service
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
 * @spec openspec/changes/archive/2026-10-09-news-and-newsletter-authoring/design.md#architecture-overview
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service;

use OCA\Portaliq\Kernel\Contracts\GuardianAudienceFixtureReaderInterface;
use OCA\Portaliq\Kernel\Contracts\NewsFeedReaderInterface;
use OCA\Portaliq\Service\Messaging\GuardianMessageTranslator;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;

/**
 * @spec openspec/changes/archive/2026-10-09-news-and-newsletter-authoring/design.md#architecture-overview
 *
 * @SuppressWarnings(PHPMD.StaticAccess) -- NewsAudienceMatcher::matches() is
 * deliberately the ONE stateless match predicate every caller shares (see
 * GuardianAudienceFixtureReaderInterface::guardiansMatching()), so the preflight count
 * and this read path can never disagree.
 */
class NewsFeedReader implements NewsFeedReaderInterface {
	use PublishedMoment;

	/**
	 * The OpenRegister read of news rows.
	 *
	 * @var NewsRowSource
	 */
	private readonly NewsRowSource $rows;

	/**
	 * Constructor.
	 *
	 * @param ContainerInterface $container For resolving OpenRegister services.
	 * @param GuardianAudienceFixtureReaderInterface $audienceReader Resolves the guardian's own audience.
	 * @param NewsPhotoConsentGate $photoGate Redacts photos per the consent gate.
	 * @param LoggerInterface $logger The logger.
	 * @param GuardianMessageTranslator|null $translator Shows a news body in the reader's
	 *                                                   language (news-item-translation).
	 *                                                   Nullable and trailing so a reader
	 *                                                   built by hand keeps its old shape.
	 */
	public function __construct(
		ContainerInterface $container,
		private readonly GuardianAudienceFixtureReaderInterface $audienceReader,
		private readonly NewsPhotoConsentGate $photoGate,
		LoggerInterface $logger,
		private readonly ?GuardianMessageTranslator $translator = null,
	) {
		$this->rows = new NewsRowSource(container: $container, logger: $logger);
	}//end __construct()

	/**
	 * Every PUBLISHED `newsItem` in the calling guardian's own resolved
	 * audience. An empty/unresolvable audience yields an empty feed, never an
	 * error (fail-closed empty).
	 *
	 * With a `$language` the body of each item is shown in it: a stored AI
	 * translation is reused, at most three new ones are made per request and
	 * stored on the item, and the item carries `translation` (decision D24).
	 * Translation runs on the STORED rows, before the photo consent gate
	 * redacts the reader's copy, so a stored translation never drops a photo.
	 *
	 * @param string $subjectRef The guardian's own subjectRef.
	 * @param string $language The reader's `messageLanguage`, '' for as written.
	 *
	 * @return array<int, array<string, mixed>>
	 *
	 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-newsitem-is-authored-per-school-group-or-child-and-tracks-read-receipts
	 * @spec openspec/specs/guardian-message-translation/spec.md#requirement-a-news-item-keeps-its-ai-translations-next-to-the-original
	 * @spec openspec/specs/guardian-message-translation/spec.md#requirement-a-news-title-is-translated-with-its-body
	 */
	public function feedFor(string $subjectRef, string $language = ''): array {
		$audience = $this->audienceReader->resolveAudience(subjectRef: $subjectRef);
		$matched  = $this->translated(items: $this->itemsFor(audience: $audience), subjectRef: $subjectRef, language: $language);

		return array_map(fn (array $row): array => $this->photoGate->apply(item: $row), $matched);
	}//end feedFor()

	/**
	 * One `newsItem` by id, scoped to the calling guardian's own audience.
	 * Returns null for EVERY failure shape (not found, not published,
	 * out-of-audience) — an identical null in each case, so the caller's 404
	 * carries no existence oracle.
	 *
	 * @param string $subjectRef The guardian's own subjectRef.
	 * @param string $id The newsItem id.
	 *
	 * @return array<string, mixed>|null
	 *
	 * @spec openspec/changes/archive/2026-10-09-news-and-newsletter-authoring/design.md#api-design
	 */
	public function readOwnItem(string $subjectRef, string $id): ?array {
		if ($id === '') {
			return null;
		}

		$audience = $this->audienceReader->resolveAudience(subjectRef: $subjectRef);
		foreach ($this->itemsFor(audience: $audience) as $row) {
			if ($this->rows->rowId(row: $row) === $id) {
				return $this->photoGate->apply(item: $row);
			}
		}

		return null;
	}//end readOwnItem()

	/**
	 * Every SENT (`sentAt` not null) `newsletter` in the guardian's own
	 * resolved audience, most recently sent first.
	 *
	 * Each newsletter carries `items`: the news items it references that are
	 * published and in the reader's audience, translated and photo-gated
	 * exactly as the feed serves them, so the archive shows the same
	 * translation and notice as the News page. A newsletter's own title is
	 * translated into its own `translations` entry and carried as
	 * `translation`, the shape a news item has. Titles and items share the
	 * one per-request bound of new translations, titles first.
	 *
	 * @param string $subjectRef The guardian's own subjectRef.
	 * @param string $language The reader's `messageLanguage`, '' for as written.
	 *
	 * @return array<int, array<string, mixed>>
	 *
	 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-newsletter-composes-existing-news-items-with-an-archive
	 * @spec openspec/specs/guardian-message-translation/spec.md#requirement-the-newsletter-archive-shows-its-items-as-the-news-page-does
	 * @spec openspec/specs/guardian-message-translation/spec.md#requirement-a-newsletter-keeps-its-title-translations-next-to-the-original
	 */
	public function archiveFor(string $subjectRef, string $language = ''): array {
		$audience = $this->audienceReader->resolveAudience(subjectRef: $subjectRef);
		$rows = $this->rows->findAll(schema: 'newsletter');

		$matched = [];
		foreach ($rows as $row) {
			$sentAt = $row['sentAt'] ?? null;
			if ($sentAt === null || $sentAt === '') {
				continue;
			}

			if (NewsAudienceMatcher::reaches(row: $row, audience: $audience) === false) {
				continue;
			}

			$matched[] = $row;
		}

		usort($matched, static fn (array $a, array $b): int => strcmp((string)($b['sentAt'] ?? ''), (string)($a['sentAt'] ?? '')));

		$budget  = null;
		$matched = $this->translatedTitles(newsletters: $matched, subjectRef: $subjectRef, language: $language, budget: $budget);

		$reader = ['subjectRef' => $subjectRef, 'language' => $language];

		return $this->withItems(newsletters: $matched, audience: $audience, reader: $reader, budget: $budget);
	}//end archiveFor()

	/**
	 * The newsletters with their own title in the reader's language, stored on
	 * the newsletter row in the shape a news item keeps.
	 *
	 * @param array<int, array<string, mixed>> $newsletters The sent newsletters, as stored.
	 * @param string $subjectRef The reader.
	 * @param string $language The reader's language, '' for as written.
	 * @param int|null $budget The shared per-request bound, spent in place.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function translatedTitles(array $newsletters, string $subjectRef, string $language, ?int &$budget): array {
		if ($this->translator === null || $language === '') {
			return $newsletters;
		}

		return $this->translator->forReader(
			messages: $newsletters,
			readerRef: $subjectRef,
			language: $language,
			schema: 'newsletter',
			titleField: 'title',
			textField: 'title',
			budget: $budget
		);
	}//end translatedTitles()

	/**
	 * Each newsletter with the items it references, in its order. One
	 * translation pass covers every item of the archive, so the per-request
	 * bound holds across newsletters.
	 *
	 * @param array<int, array<string, mixed>> $newsletters The sent newsletters in the reader's audience.
	 * @param array<string, mixed> $audience The reader's audience.
	 * @param array{subjectRef: string, language: string} $reader The reader and their language.
	 * @param int|null $budget The shared per-request bound, spent in place.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function withItems(array $newsletters, array $audience, array $reader, ?int &$budget): array {
		$referenced = $this->referencedIds(newsletters: $newsletters);
		$items      = $this->referencedItems(audience: $audience, referenced: $referenced);

		$byId = [];
		foreach ($this->translated(items: $items, subjectRef: $reader['subjectRef'], language: $reader['language'], budget: $budget) as $item) {
			$byId[$this->rows->rowId(row: $item)] = $this->photoGate->apply(item: $item);
		}

		return $this->attachItems(newsletters: $newsletters, byId: $byId);
	}//end withItems()

	/**
	 * The ids of every item the newsletters reference.
	 *
	 * @param array<int, array<string, mixed>> $newsletters The newsletters.
	 *
	 * @return array<string, true>
	 */
	private function referencedIds(array $newsletters): array {
		$referenced = [];
		foreach ($newsletters as $newsletter) {
			foreach ((array)($newsletter['itemRefs'] ?? []) as $ref) {
				$referenced[(string)$ref] = true;
			}
		}

		return $referenced;
	}//end referencedIds()

	/**
	 * The items in the reader's audience that a newsletter references.
	 *
	 * @param array<string, mixed> $audience   The reader's audience.
	 * @param array<string, true>  $referenced The referenced item ids.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function referencedItems(array $audience, array $referenced): array {
		$items = [];
		foreach ($this->itemsFor(audience: $audience) as $item) {
			if (isset($referenced[$this->rows->rowId(row: $item)]) === true) {
				$items[] = $item;
			}
		}

		return $items;
	}//end referencedItems()

	/**
	 * Each newsletter with the items it references, in its order.
	 *
	 * @param array<int, array<string, mixed>>    $newsletters The newsletters.
	 * @param array<string, array<string, mixed>> $byId        The readable items, by id.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function attachItems(array $newsletters, array $byId): array {
		foreach ($newsletters as $index => $newsletter) {
			$newsletters[$index]['items'] = [];
			foreach ((array)($newsletter['itemRefs'] ?? []) as $ref) {
				if (isset($byId[(string)$ref]) === true) {
					$newsletters[$index]['items'][] = $byId[(string)$ref];
				}
			}
		}

		return $newsletters;
	}//end attachItems()

	/**
	 * The published news items in the reader's audience, as stored.
	 *
	 * @param array<string, mixed> $audience The reader's audience.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function itemsFor(array $audience): array {
		$matched = [];
		foreach ($this->rows->findAll(schema: 'newsItem', filters: ['status' => 'published']) as $row) {
			if (($row['status'] ?? '') !== 'published') {
				continue;
			}

			if (NewsAudienceMatcher::reaches(row: $row, audience: $audience) === true) {
				$matched[] = $row;
			}
		}

		return $this->newestFirst(items: $matched);
	}//end itemsFor()

	/**
	 * The items newest first by their publication moment: the item's own
	 * `publishedAt` (stamped when staff publish it), else OpenRegister's
	 * `@self.published`, else `@self.created`. Storage order is oldest first, so without this a
	 * consumer that shows the first few showed the oldest. An undated item
	 * sorts last; equal moments keep storage order.
	 *
	 * @param array<int, array<string, mixed>> $items The matched rows.
	 *
	 * @return array<int, array<string, mixed>>
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-news-block-must-show-the-subjects-latest-news
	 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-news-item-carries-the-moment-it-was-published
	 */
	private function newestFirst(array $items): array {
		usort($items, fn (array $left, array $right): int => $this->momentOf(row: $right) <=> $this->momentOf(row: $left));

		return $items;
	}//end newestFirst()

	/**
	 * The items in the reader's language, title and body in one entry. Runs on
	 * the stored rows, before the photo gate, so a translation write keeps the
	 * photos the reader's copy withholds.
	 *
	 * @param array<int, array<string, mixed>> $items The stored rows.
	 * @param string $subjectRef The reader.
	 * @param string $language The reader's language, '' for as written.
	 * @param int|null $budget The shared per-request bound, spent in place; null for a fresh one.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function translated(array $items, string $subjectRef, string $language, ?int &$budget = null): array {
		if ($this->translator === null || $language === '') {
			return $items;
		}

		return $this->translator->forReader(
			messages: $items,
			readerRef: $subjectRef,
			language: $language,
			schema: 'newsItem',
			titleField: 'title',
			budget: $budget
		);
	}//end translated()

}//end class
