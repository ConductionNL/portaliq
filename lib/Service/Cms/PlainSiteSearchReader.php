<?php

/**
 * The anonymous reads behind a `nlSiteSearch` block on the plain page.
 *
 * SPDX-FileCopyrightText: 2027 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @category Service
 * @package  OCA\Portaliq\Service\Cms
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2027 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * @link https://conduction.nl
 *
 * @spec openspec/changes/site-wide-search/specs/site-search/spec.md#requirement-the-header-search-must-search-the-whole-site
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Cms;

use OCA\Portaliq\Service\InstanceLoopback;
use Throwable;

/**
 * Calls the three public reads of the site search (content, subjects and
 * publications) from the server, the way the JavaScript block calls them from
 * the browser: same endpoints, same `_search` and `_limit`, no cookie and no
 * Authorization header, so each answers what any anonymous visitor may read.
 *
 * @spec openspec/changes/site-wide-search/specs/site-search/spec.md#requirement-the-header-search-must-search-the-whole-site
 */
class PlainSiteSearchReader {

	private const TIMEOUT = 5;

	/**
	 * Rows asked of each read, as the block does.
	 *
	 * @var int
	 */
	public const LIMIT = 20;

	/**
	 * Constructor.
	 *
	 * @param InstanceLoopback $loopback The call to this instance.
	 */
	public function __construct(
		private readonly InstanceLoopback $loopback,
	) {
	}//end __construct()

	/**
	 * Read every endpoint that is named, one answer per source.
	 *
	 * An endpoint that is empty or not a path on this origin is left out
	 * (neither read nor failed). A read that fails, answers other than 200 or
	 * answers something that is not JSON lists its source under `failed`.
	 *
	 * @param array<string, string> $endpoints The endpoint path by source name.
	 * @param string                $term      The search term.
	 *
	 * @return array{answers: array<string, mixed>, failed: array<int, string>}
	 *
	 * @spec openspec/changes/site-wide-search/specs/site-search/spec.md#requirement-the-header-search-must-search-the-whole-site
	 */
	public function read(array $endpoints, string $term): array {
		$answers = [];
		$failed  = [];
		foreach ($endpoints as $source => $endpoint) {
			if ($this->isLocal(endpoint: $endpoint) === false) {
				continue;
			}

			$body = $this->get(endpoint: $endpoint, term: $term);
			if ($body === null) {
				$failed[] = $source;
				continue;
			}

			$answers[$source] = $body;
		}

		return ['answers' => $answers, 'failed' => $failed];
	}//end read()

	/**
	 * Whether an endpoint is a path on this origin.
	 *
	 * @param string $endpoint The endpoint.
	 *
	 * @return bool
	 *
	 * @spec openspec/changes/site-wide-search/specs/site-search/spec.md#requirement-the-header-search-must-search-the-whole-site
	 */
	public function isLocal(string $endpoint): bool {
		$endpoint = trim($endpoint);

		return preg_match('~^/(?![/\\\\])[^\s#]*$~', $endpoint) === 1 && str_contains($endpoint, '..') === false && str_contains($endpoint, '\\') === false;
	}//end isLocal()

	/**
	 * One read: the decoded JSON body, or null when it could not be read.
	 *
	 * @param string $endpoint The endpoint path, with or without a query.
	 * @param string $term     The search term.
	 *
	 * @return mixed
	 */
	private function get(string $endpoint, string $term): mixed {
		$endpoint = trim($endpoint);
		$glue     = '?';
		if (str_contains($endpoint, '?') === true) {
			$glue = '&';
		}

		$path     = $endpoint.$glue.http_build_query(['_search' => $term, '_limit' => (string)self::LIMIT], '', '&', PHP_QUERY_RFC3986);

		try {
			$response = $this->loopback->request(
				method: 'GET',
				path: $path,
				options: [
					'headers'         => ['Accept' => 'application/json'],
					'timeout'         => self::TIMEOUT,
					'connect_timeout' => self::TIMEOUT,
					'http_errors'     => false,
				]
			);
		} catch (Throwable) {
			return null;
		}

		$body = $response->getBody();
		if ((int)$response->getStatusCode() !== 200 || is_string($body) === false) {
			return null;
		}

		$decoded = json_decode($body, true);
		if (is_array($decoded) === false) {
			return null;
		}

		return $decoded;
	}//end get()
}//end class
