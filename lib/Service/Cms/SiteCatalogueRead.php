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

use OCA\Portaliq\Service\InstanceLoopback;
use OCP\App\IAppManager;
use OCP\Http\Client\IResponse;
use Throwable;

/**
 * Reads the two public opencatalogi lists the site's home page shows.
 *
 * @spec openspec/changes/site-reads-catalog-same-origin/specs/portal-federated-search/spec.md#requirement-the-site-reads-subjects-and-counts-from-its-own-origin
 */
class SiteCatalogueRead {

	public const THEMES = '/index.php/apps/opencatalogi/api/themes';

	public const PUBLICATIONS = '/index.php/apps/opencatalogi/api/federation/publications';

	private const TIMEOUT = 5;

	private const UNAVAILABLE = ['status' => 503, 'body' => null];

	/**
	 * The query keys a visitor may pass on: the paging and filter keys and the facet request.
	 */
	private const KEY = '~^(featured|_limit|_page|_facets\[[A-Za-z0-9_.]+\]\[(type|interval)\])$~';

	/**
	 * @param InstanceLoopback $loopback The instance's own front controller.
	 * @param IAppManager      $appManager The app manager.
	 */
	public function __construct(
		private readonly InstanceLoopback $loopback,
		private readonly IAppManager $appManager,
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
	 * @param string       $path  THEMES, PUBLICATIONS or THEMES and a slug.
	 * @param array<mixed> $query What the visitor sent.
	 *
	 * @return array{status:int,body:mixed} 503 with no body when opencatalogi is not there or does not answer.
	 *
	 * @spec openspec/changes/site-reads-catalog-same-origin/specs/portal-federated-search/spec.md#requirement-the-site-reads-subjects-and-counts-from-its-own-origin
	 */
	public function read(string $path, array $query): array {
		if ($this->fixed(path: $path) === false || $this->catalogueIsThere() === false) {
			return self::UNAVAILABLE;
		}

		return $this->answerOf(response: $this->fetch(target: $this->target(path: $path, query: $query)));
	}//end read()

	/**
	 * The path with the query keys that may be passed on.
	 *
	 * @param string       $path  The fixed path.
	 * @param array<mixed> $query What the visitor sent.
	 *
	 * @return string The path to ask.
	 */
	private function target(string $path, array $query): string {
		$params = $this->allowed(query: $query);
		if ($params === []) {
			return $path;
		}

		return $path . '?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
	}//end target()

	/**
	 * Ask the instance's own front controller, as an anonymous visitor.
	 *
	 * @param string $target The path and query.
	 *
	 * @return IResponse|null The response, or null when the call failed.
	 */
	private function fetch(string $target): ?IResponse {
		try {
			// No cookie and no Authorization: the answer is what any anonymous visitor may read.
			return $this->loopback->request(
				method: 'GET',
				path: $target,
				options: [
					'headers' => ['Accept' => 'application/json'],
					'timeout' => self::TIMEOUT,
					'connect_timeout' => self::TIMEOUT,
					'http_errors' => false,
				]
			);
		} catch (Throwable) {
			return null;
		}
	}//end fetch()

	/**
	 * The answer of a response: its decoded body on a 200, else unavailable.
	 *
	 * @param IResponse|null $response What opencatalogi answered.
	 *
	 * @return array{status:int,body:mixed} The answer.
	 */
	private function answerOf(?IResponse $response): array {
		if ($response === null || (int)$response->getStatusCode() !== 200) {
			return self::UNAVAILABLE;
		}

		$body = $response->getBody();
		$decoded = null;
		if (is_string($body) === true) {
			$decoded = json_decode($body, true);
		}

		if (is_array($decoded) === false) {
			return self::UNAVAILABLE;
		}

		return ['status' => 200, 'body' => $decoded];
	}//end answerOf()

	/**
	 * Whether the path is one of the two lists or one subject by a plain slug.
	 *
	 * @param string $path The path asked.
	 *
	 * @return bool True when it may be read.
	 */
	private function fixed(string $path): bool {
		if (in_array($path, [self::THEMES, self::PUBLICATIONS], true) === true) {
			return true;
		}

		return preg_match('~^' . preg_quote(self::THEMES, '~') . '/[A-Za-z0-9][A-Za-z0-9_-]*$~', $path) === 1;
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

	/**
	 * Whether opencatalogi is enabled.
	 *
	 * @return bool True when it is.
	 */
	private function catalogueIsThere(): bool {
		try {
			return $this->appManager->isEnabledForUser('opencatalogi') === true;
		} catch (Throwable) {
			return false;
		}
	}//end catalogueIsThere()
}//end class
