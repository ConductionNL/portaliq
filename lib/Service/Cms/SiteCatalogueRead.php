<?php

/**
 * Site catalogue read
 *
 * What the public site's home page reads of opencatalogi (the featured
 * subjects and the open-information counts), asked on the server so the
 * browser only talks to the site's own origin and the Content-Security-Policy
 * stays as it is. Only two fixed routes and a short list of query keys pass.
 *
 * @category Service
 * @package  OCA\Portaliq\Service\Cms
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
 * @spec openspec/changes/site-reads-catalog-same-origin/specs/portal-federated-search/spec.md
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Cms;


/**
 * Reads the two public opencatalogi lists the site's home page shows.
 *
 * @spec openspec/changes/site-reads-catalog-same-origin/specs/portal-federated-search/spec.md#requirement-the-site-reads-subjects-and-counts-from-its-own-origin
 */
class SiteCatalogueRead {

	public const THEMES = '/index.php/apps/opencatalogi/api/themes';

	public const PUBLICATIONS = '/index.php/apps/opencatalogi/api/federation/publications';

	private const UNAVAILABLE = ['status' => 503, 'body' => null];

	private const NOT_FOUND = ['status' => 404, 'body' => null];

	/**
	 * The query keys a visitor may pass on: paging, the search term and its switches, the order,
	 * the fields wanted, the facet request, and a filter on a plain field name (a period as `[gte]` or `[lte]`,
	 * several ticked values as `[0]`, `[1]`). Other underscore keys are dropped.
	 */
	private const KEY = '~^(featured|_limit|_page|_search|_content|_fuzzy|_fields'
		. '|_order\[[A-Za-z0-9_.@-]+\]'
		. '|_facets\[[A-Za-z0-9_.@-]+\]\[(type|interval)\]'
		. '|[A-Za-z@][A-Za-z0-9_.@-]*(\[(gte|lte|[0-9]{1,3})\])?)$~';

	/**
	 * One publication by a plain id or slug, or its attachments.
	 */
	private const ONE_ID = '[A-Za-z0-9][A-Za-z0-9_-]*';

	/**
	 * @param PlainPublicationReader $reader The anonymous opencatalogi reader the site already uses.
	 *
	 * @spec openspec/changes/site-reads-catalog-same-origin/specs/portal-federated-search/spec.md#requirement-the-site-reads-subjects-and-counts-from-its-own-origin
	 */
	public function __construct(
		private readonly PlainPublicationReader $reader,
	) {
	}//end __construct()

	/**
	 * The query keys that may be passed on, each with a text value.
	 *
	 * @param array<mixed> $query What the visitor sent.
	 *
	 * @return array<string,string> The keys to pass on.
	 *
	 * @spec openspec/changes/site-reads-catalog-same-origin/specs/portal-federated-search/spec.md#requirement-the-site-reads-subjects-and-counts-from-its-own-origin
	 */
	public function allowed(array $query): array {
		$kept = [];
		foreach ($this->flatten(query: $query) as $key => $value) {
			if (preg_match(self::KEY, $key) === 1) {
				$kept[$key] = $value;
			}
		}

		return $kept;
	}//end allowed()

	/**
	 * Ask opencatalogi for one of the two lists or one subject.
	 *
	 * @param string       $path  THEMES, PUBLICATIONS, or one of them and a plain id.
	 * @param array<mixed> $query What the visitor sent.
	 *
	 * @return array{status:int,body:mixed} 404 for an unknown or hidden subject, 410 for a withdrawn publication, 503 when opencatalogi does not answer.
	 *
	 * @spec openspec/changes/site-reads-catalog-same-origin/specs/portal-federated-search/spec.md#requirement-the-site-reads-subjects-and-counts-from-its-own-origin
	 */
	public function read(string $path, array $query): array {
		if ($this->fixed(path: $path) === false) {
			return self::UNAVAILABLE;
		}

		$answer = $this->reader->get(endpoint: $path, suffix: '', params: $this->allowed(query: $query));

		return $this->classified(answer: $answer);
	}//end read()

	/**
	 * The answer as the site reads it: 404 for an unknown or hidden subject, 410 for a withdrawn
	 * publication with its notice, else the body or unavailable.
	 *
	 * @param array{status: int, body: mixed}|null $answer What the reader gave.
	 *
	 * @return array{status:int,body:mixed} The answer.
	 *
	 * @spec openspec/changes/woo-search-reads-same-origin/specs/portal-federated-search/spec.md#requirement-the-woo-search-reads-publications-from-the-sites-own-origin
	 */
	private function classified(?array $answer): array {
		// An unknown or not public subject stays a 404, which the page reads as "not found", not as a failure.
		if ($this->missing(answer: $answer) === true) {
			return self::NOT_FOUND;
		}

		// A withdrawn publication answers 410 with its notice, which the detail page shows.
		if ($this->withdrawn(answer: $answer) === true) {
			return ['status' => 410, 'body' => $answer['body']];
		}

		return $this->answerOf(answer: $answer);
	}//end classified()

	/**
	 * Whether opencatalogi answered 410 with a notice body.
	 *
	 * @param array{status: int, body: mixed}|null $answer What the reader gave.
	 *
	 * @return bool True for a 410 with an array body.
	 */
	private function withdrawn(?array $answer): bool {
		return $answer !== null && $answer['status'] === 410 && is_array($answer['body']) === true;
	}//end withdrawn()

	/**
	 * Whether opencatalogi answered that the subject is unknown or not public.
	 *
	 * @param array{status: int, body: mixed}|null $answer What the reader gave.
	 *
	 * @return bool True for a 403 or 404.
	 *
	 * @spec openspec/changes/site-reads-catalog-same-origin/specs/portal-federated-search/spec.md#requirement-the-site-reads-subjects-and-counts-from-its-own-origin
	 */
	private function missing(?array $answer): bool {
		return $answer !== null && in_array($answer['status'], [403, 404], true) === true;
	}//end missing()

	/**
	 * The answer when it is a 200 with a JSON body, else unavailable.
	 *
	 * @param array{status: int, body: mixed}|null $answer What the reader gave.
	 *
	 * @return array{status:int,body:mixed} The answer.
	 *
	 * @spec openspec/changes/site-reads-catalog-same-origin/specs/portal-federated-search/spec.md#requirement-the-site-reads-subjects-and-counts-from-its-own-origin
	 */
	private function answerOf(?array $answer): array {
		if ($answer === null || $answer['status'] !== 200 || is_array($answer['body']) === false) {
			return self::UNAVAILABLE;
		}

		return ['status' => 200, 'body' => $answer['body']];
	}//end answerOf()

	/**
	 * Whether the path is one of the two lists, one subject, or one publication or its attachments by a plain id.
	 *
	 * @param string $path The path asked.
	 *
	 * @return bool True when it may be read.
	 */
	private function fixed(string $path): bool {
		if (in_array($path, [self::THEMES, self::PUBLICATIONS], true) === true) {
			return true;
		}

		$themes = '~^' . preg_quote(self::THEMES, '~') . '/' . self::ONE_ID . '$~';
		$publication = '~^' . preg_quote(self::PUBLICATIONS, '~') . '/' . self::ONE_ID . '(/attachments)?$~';

		return preg_match($themes, $path) === 1 || preg_match($publication, $path) === 1;
	}//end fixed()

	/**
	 * Flatten a nested query to the bracket keys the request carried.
	 *
	 * @param array<mixed> $query  The parsed query.
	 * @param string       $prefix The key so far.
	 *
	 * @return array<string,string> Bracket key to text value.
	 */
	private function flatten(array $query, string $prefix = ''): array {
		$flat = [];
		foreach ($query as $key => $value) {
			$name = (string)$key;
			if ($prefix !== '') {
				$name = $prefix . '[' . (string)$key . ']';
			}

			if (is_array($value) === true) {
				$flat += $this->flatten(query: $value, prefix: $name);
			} elseif (is_scalar($value) === true) {
				$flat[$name] = (string)$value;
			}
		}

		return $flat;
	}//end flatten()
}//end class
