<?php

/**
 * Portaliq Public Record Reader
 *
 * Reads a contributed public record list and one record from it, through the
 * provider methods the contribution declares, with no subject.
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
 * @spec openspec/changes/archive/2026-11-29-site-member-voting-record-and-confidential-papers/tasks.md#t2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service;

use OCA\Portaliq\Contribution\TimelineProviderMethod;
use OCA\Portaliq\Kernel\Contracts\PortalProviderLocatorInterface;
use OCA\Portaliq\Kernel\Contracts\PublicRecordReaderInterface;
use OCP\ICache;
use OCP\ICacheFactory;
use Psr\Log\LoggerInterface;
use Throwable;
use OCA\Portaliq\Kernel\Contracts\PublicRecordsNormaliserInterface;

/**
 * The list keeps at most 500 entries and only the contract's keys; a record is
 * fetched only for an id the list holds. Answers are cached for five minutes
 * per app and list, because they hold no personal data beyond public office holders.
 *
 * @SuppressWarnings(PHPMD.CouplingBetweenObjects) -- locator, cache, logger and the two normalisers.
 *
 * @spec openspec/changes/archive/2026-11-29-site-member-voting-record-and-confidential-papers/tasks.md#t2
 */
class PublicRecordReader implements PublicRecordReaderInterface {

	/**
	 * The most list entries kept.
	 *
	 * @var int
	 */
	public const MAX_ENTRIES = 500;

	/**
	 * Cache lifetime in seconds.
	 *
	 * @var int
	 */
	private const TTL = 300;

	/**
	 * The keys a list entry keeps. `slug` names the record in its short path
	 * (short-paths-for-pages-and-records REQ-SRH-006).
	 *
	 * @var string[]
	 */
	private const LIST_KEYS = ['id', 'title', 'subtitle', 'image', 'slug'];

	/**
	 * The distributed cache.
	 *
	 * @var ICache
	 */
	private readonly ICache $cache;

	/**
	 * Holds a provider's answer to the contract's plain shape.
	 *
	 * @var PublicRecordShape
	 */
	private readonly PublicRecordShape $shape;

	/**
	 * Constructor.
	 *
	 * @param PortalProviderLocatorInterface $locator Finds the contributing app's provider.
	 * @param ICacheFactory $cacheFactory Creates the distributed cache.
	 * @param LoggerInterface $logger Records a provider that failed.
	 * @param PublicRecordsNormaliserInterface $recordsNormaliser The PublicRecordsNormaliser helper.
	 */
	public function __construct(
		private readonly PortalProviderLocatorInterface $locator,
		ICacheFactory $cacheFactory,
		private readonly LoggerInterface $logger,
		private readonly PublicRecordsNormaliserInterface $recordsNormaliser,
	) {
		$this->cache = $cacheFactory->createDistributed('portaliq_public_records');
		$this->shape = new PublicRecordShape();
	}//end __construct()

	/**
	 * The entries of one record list, or null when the app declares no such list.
	 *
	 * @param string $app The contributing app.
	 * @param string $list The list id.
	 *
	 * @return array<int, array<string, string>>|null The entries.
	 *
	 * @spec openspec/changes/archive/2026-11-29-site-member-voting-record-and-confidential-papers/tasks.md#t2
	 */
	public function entries(string $app, string $list): ?array {
		$key    = 'list|'.$app.'|'.$list;
		$cached = $this->cache->get($key);
		if (is_array($cached) === true) {
			return $cached;
		}

		$declared = $this->declared(app: $app, list: $list);
		if ($declared === null) {
			return null;
		}

		$answer = $this->call(provider: $declared['provider'], method: $declared['entry']['listProvider'], argument: null, app: $app);
		if (is_array($answer) === false) {
			return [];
		}

		$entries = $this->listEntries(answer: $answer);
		$this->cache->set($key, $entries, self::TTL);
		return $entries;
	}//end entries()

	/**
	 * One record, or null when the list holds neither the id nor a record with that slug.
	 *
	 * The record provider is not called for a segment the list answer lacks. A segment
	 * past the 500 entries of the capped list is looked up in the provider's whole list.
	 *
	 * @param string $app The contributing app.
	 * @param string $list The list id.
	 * @param string $id The record id, or the slug of its short path.
	 *
	 * @return array<string, mixed>|null The record.
	 *
	 * @spec openspec/changes/archive/2026-11-29-site-member-voting-record-and-confidential-papers/tasks.md#t2
	 */
	public function record(string $app, string $list, string $id): ?array {
		$id = $this->listedId(address: ['app' => $app, 'list' => $list], segment: $id);
		if ($id === null) {
			return null;
		}

		$key    = 'record|'.$app.'|'.$list.'|'.$id;
		$cached = $this->cache->get($key);
		if (is_array($cached) === true) {
			return $cached;
		}

		return $this->remembered(key: $key, record: $this->fetchedRecord(declared: $this->declared(app: $app, list: $list), id: $id));
	}//end record()

	/**
	 * Keep a record in the cache when there is one.
	 *
	 * @param string                    $key    The cache key.
	 * @param array<string, mixed>|null $record The record.
	 *
	 * @return array<string, mixed>|null The record.
	 */
	private function remembered(string $key, ?array $record): ?array {
		if ($record !== null) {
			$this->cache->set($key, $record, self::TTL);
		}

		return $record;
	}//end remembered()

	/**
	 * The id of the record a path segment names, as a list entry's id or slug; null when the list holds none.
	 *
	 * @param array{app: string, list: string} $address The contributing app and the list id.
	 * @param string                           $segment The id or the slug.
	 *
	 * @return string|null
	 */
	private function listedId(array $address, string $segment): ?string {
		$entries = $this->entries(app: $address['app'], list: $address['list']);
		if ($entries === null) {
			return null;
		}

		$found = $this->idOfSegment(rows: $entries, segment: $segment);
		if ($found !== null || count($entries) < self::MAX_ENTRIES) {
			return $found;
		}

		return $this->idOfSegment(rows: $this->wholeList(address: $address), segment: $segment);
	}//end listedId()

	/**
	 * Every row of the provider's list, without the 500 cap, as plain entries.
	 *
	 * @param array{app: string, list: string} $address The contributing app and the list id.
	 *
	 * @return array<int, array<string, string>>
	 */
	private function wholeList(array $address): array {
		$declared = $this->declared(app: $address['app'], list: $address['list']);
		if ($declared === null) {
			return [];
		}

		$answer = $this->call(provider: $declared['provider'], method: $declared['entry']['listProvider'], argument: null, app: $address['app']);
		if (is_array($answer) === false) {
			return [];
		}

		return $this->listEntries(answer: $answer, cap: PHP_INT_MAX);
	}//end wholeList()

	/**
	 * The id of the row whose id, else whose slug, is the segment.
	 *
	 * @param array<int, array<string, string>> $rows    The plain list rows.
	 * @param string                            $segment The id or the slug.
	 *
	 * @return string|null
	 */
	private function idOfSegment(array $rows, string $segment): ?string {
		if (in_array($segment, array_column($rows, 'id'), true) === true) {
			return $segment;
		}

		foreach ($rows as $row) {
			if (($row['slug'] ?? null) === $segment) {
				return $row['id'];
			}
		}

		return null;
	}//end idOfSegment()

	/**
	 * One record as the declared record provider answers it, held to the
	 * contract's shape; null when the list is not declared or the answer is no record.
	 *
	 * @param array{provider: object, entry: array<string, string>, app: string}|null $declared The list's declaration.
	 * @param string                                                                   $id       The record id.
	 *
	 * @return array<string, mixed>|null
	 */
	private function fetchedRecord(?array $declared, string $id): ?array {
		if ($declared === null) {
			return null;
		}

		$answer = $this->call(provider: $declared['provider'], method: $declared['entry']['recordProvider'], argument: $id, app: $declared['app']);
		if (is_array($answer) === false) {
			return null;
		}

		return $this->shape->record(answer: $answer);
	}//end fetchedRecord()

	/**
	 * The provider and the validated declaration of one list.
	 *
	 * @param string $app The app.
	 * @param string $list The list id.
	 *
	 * @return array{provider: object, entry: array<string, string>, app: string}|null
	 */
	private function declared(string $app, string $list): ?array {
		$provider = $this->locator->locate(appId: $app);
		if ($provider === null) {
			return null;
		}

		$contribution = $this->contribution(provider: $provider, app: $app);
		$kept         = $this->recordsNormaliser->normalise(entries: ($contribution['publicRecords'] ?? null), provider: $provider);
		foreach ($kept as $entry) {
			if ($entry['id'] === $list) {
				return ['provider' => $provider, 'entry' => $entry, 'app' => $app];
			}
		}

		return null;
	}//end declared()

	/**
	 * What the provider declares, asked with no subject.
	 *
	 * @param object $provider The provider.
	 * @param string $app The app.
	 *
	 * @return array<string, mixed> The contribution, or an empty one.
	 */
	private function contribution(object $provider, string $app): array {
		foreach ($this->audiences(provider: $provider) as $audience) {
			try {
				$answer = $this->locator->contributionOf(provider: $provider, subject: ['audience' => $audience]);
			} catch (Throwable $e) {
				$this->logger->warning('Portaliq: public records declaration failed', ['app' => $app, 'reason' => $e->getMessage()]);
				continue;
			}

			if (is_array($answer) === true && is_array(($answer['publicRecords'] ?? null)) === true) {
				return $answer;
			}
		}

		return [];
	}//end contribution()

	/**
	 * The audiences a provider serves.
	 *
	 * @param object $provider The provider.
	 *
	 * @return array<int, string>
	 */
	private function audiences(object $provider): array {
		if (method_exists($provider, 'getAudiences') === true && is_array($provider->getAudiences()) === true) {
			return array_values(array_filter($provider->getAudiences(), 'is_string'));
		}

		if (method_exists($provider, 'getAudience') === true && is_string($provider->getAudience()) === true) {
			return [$provider->getAudience()];
		}

		return [];
	}//end audiences()

	/**
	 * Call a declared provider method, never letting a failure through.
	 *
	 * @param object $provider The provider.
	 * @param string $method The declared method.
	 * @param string|null $argument The record id, or null for a list.
	 * @param string $app The app, for the log.
	 *
	 * @return mixed What the provider answered, or null.
	 */
	private function call(object $provider, string $method, ?string $argument, string $app): mixed {
		try {
			if ($argument === null) {
				return $provider->{$method}();
			}

			return $provider->{$method}($argument);
		} catch (Throwable $e) {
			$this->logger->warning('Portaliq: public records provider failed', ['app' => $app, 'method' => $method, 'reason' => $e->getMessage()]);
			return null;
		}
	}//end call()

	/**
	 * Keep at most 500 entries, each with only the contract's keys as plain text.
	 *
	 * @param array<int, mixed> $answer The provider's list.
	 * @param int               $cap    The most entries to keep.
	 *
	 * @return array<int, array<string, string>>
	 */
	private function listEntries(array $answer, int $cap=self::MAX_ENTRIES): array {
		$entries = [];
		foreach ($answer as $row) {
			if (is_array($row) === false || $this->hasIdAndTitle(row: $row) === false) {
				continue;
			}

			$entries[] = $this->plainKeys(row: $row);
			if (count($entries) >= $cap) {
				break;
			}
		}

		return $entries;
	}//end listEntries()

	/**
	 * Whether a list row has an id and a title as plain text.
	 *
	 * @param array<string, mixed> $row The row.
	 *
	 * @return bool
	 */
	private function hasIdAndTitle(array $row): bool {
		return $this->shape->text(value: ($row['id'] ?? null)) !== '' && $this->shape->text(value: ($row['title'] ?? null)) !== '';
	}//end hasIdAndTitle()

	/**
	 * The contract's list keys of a row, each as plain text when it has any.
	 *
	 * @param array<string, mixed> $row The row.
	 *
	 * @return array<string, string>
	 */
	private function plainKeys(array $row): array {
		$entry = [];
		foreach (self::LIST_KEYS as $key) {
			$value = $this->shape->text(value: ($row[$key] ?? null));
			if ($value !== '') {
				$entry[$key] = $value;
			}
		}

		return $entry;
	}//end plainKeys()

}//end class
