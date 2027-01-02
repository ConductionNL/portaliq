<?php

/**
 * An anonymous GET to this instance, for the plain page's public reads.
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
 * @spec openspec/changes/site-wide-search/specs/site-search/spec.md#requirement-the-site-search-works-without-javascript
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Cms;

use OCA\Portaliq\Service\InstanceLoopback;
use Throwable;

/**
 * Sends one GET through the instance loopback with only an `Accept` header:
 * no cookie and no Authorization, so the endpoint answers what any anonymous
 * visitor may read. Answers the status and the decoded JSON body, or null
 * when no address answered.
*
 * @spec openspec/changes/site-wide-search/specs/site-search/spec.md#requirement-the-site-search-works-without-javascript
 */
class PlainAnonymousRequest {

	private const TIMEOUT = 5;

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
	 * One anonymous read.
	 *
	 * @param string $path The path on this instance, with its query.
	 *
	 * @return array{status: int, body: mixed}|null The status and the decoded body (null when it is not JSON), or null when nothing answered.
	 *
	 * @spec openspec/changes/site-wide-search/specs/site-search/spec.md#requirement-the-site-search-works-without-javascript
	 */
	public function get(string $path): ?array {
		try {
			$response = $this->loopback->request(method: 'GET', path: $path, options: $this->options());
		} catch (Throwable) {
			return null;
		}

		$body    = $response->getBody();
		$decoded = null;
		if (is_string($body) === true) {
			$decoded = json_decode($body, true);
		}

		return ['status' => (int)$response->getStatusCode(), 'body' => $decoded];
	}//end get()

	/**
	 * The request options: JSON only, short timeouts, and no failure thrown for a status.
	 *
	 * @return array<string, mixed>
	 */
	private function options(): array {
		return [
			'headers'         => ['Accept' => 'application/json'],
			'timeout'         => self::TIMEOUT,
			'connect_timeout' => self::TIMEOUT,
			'http_errors'     => false,
		];
	}//end options()
}//end class
