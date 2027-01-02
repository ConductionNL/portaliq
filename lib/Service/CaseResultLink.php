<?php

/**
 * Portaliq Case Result Link
 *
 * Keeps a case's `resultLink` only when it points where the instance itself
 * publishes: an https url on one of Nextcloud's `trusted_domains`
 * (woo-dossier-in-my-cases REQ-WDM-003). Any other link is dropped before the
 * case reaches the resident, and a warning is logged.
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
 * @spec openspec/changes/archive/2026-11-24-woo-dossier-in-my-cases/specs/citizen-writes-on-their-own-case/spec.md#requirement-the-case-links-to-where-its-result-is-public-req-wdm-003
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service;

use OCP\IConfig;
use Psr\Log\LoggerInterface;

/**
 * Filters a case's result link against the instance's trusted domains.
 *
 * @spec openspec/changes/archive/2026-11-24-woo-dossier-in-my-cases/specs/citizen-writes-on-their-own-case/spec.md#requirement-the-case-links-to-where-its-result-is-public-req-wdm-003
 */
class CaseResultLink {

	/**
	 * The case field that carries the link.
	 */
	public const FIELD = 'resultLink';

	/**
	 * The longest label kept.
	 */
	private const MAX_LABEL = 80;

	/**
	 * Constructor.
	 *
	 * @param IConfig         $config The system config, for `trusted_domains`.
	 * @param LoggerInterface $logger The logger.
	 */
	public function __construct(
		private readonly IConfig $config,
		private readonly LoggerInterface $logger,
	) {
	}//end __construct()

	/**
	 * The case with its result link as `{label, url}` when it may be shown,
	 * else without one. A case without a link is returned as it came.
	 *
	 * @param array<string, mixed> $case The case as read.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/changes/archive/2026-11-24-woo-dossier-in-my-cases/specs/citizen-writes-on-their-own-case/spec.md#requirement-the-case-links-to-where-its-result-is-public-req-wdm-003
	 */
	public function kept(array $case): array {
		if (in_array(($case[self::FIELD] ?? null), [null, [], ''], true) === true) {
			return $this->without(case: $case);
		}

		$link = $case[self::FIELD];
		$url  = $this->textOf(link: $link, key: 'url');
		if ($this->trusted(url: $url) === false) {
			return $this->refused(case: $case, url: $url);
		}

		$label             = mb_substr($this->textOf(link: $link, key: 'label'), 0, self::MAX_LABEL);
		$case[self::FIELD] = ['label' => $label, 'url' => $url];
		return $case;
	}//end kept()

	/**
	 * The case without its result link.
	 *
	 * @param array<string, mixed> $case The case as read.
	 *
	 * @return array<string, mixed>
	 */
	private function without(array $case): array {
		unset($case[self::FIELD]);
		return $case;
	}//end without()

	/**
	 * The case without its result link, which is not shown, with the reason logged.
	 *
	 * @param array<string, mixed> $case The case as read.
	 * @param string               $url  The refused url.
	 *
	 * @return array<string, mixed>
	 */
	private function refused(array $case, string $url): array {
		$this->logger->warning(
			'Portaliq: a case result link is not https on a trusted domain and is not shown',
			['case' => (string)($case['id'] ?? ($case['uuid'] ?? '')), 'host' => (string)(parse_url($url, PHP_URL_HOST) ?? '')]
		);

		return $this->without(case: $case);
	}//end refused()

	/**
	 * A text of the declared link, trimmed; empty when it is not there.
	 *
	 * @param mixed  $link The declared link.
	 * @param string $key  The text's key.
	 *
	 * @return string
	 */
	private function textOf(mixed $link, string $key): string {
		if (is_array($link) === true && is_string($link[$key] ?? null) === true) {
			return trim($link[$key]);
		}

		return '';
	}//end textOf()

	/**
	 * Whether a url is https on one of the instance's trusted domains.
	 *
	 * @param string $url The url.
	 *
	 * @return bool
	 */
	private function trusted(string $url): bool {
		$parts = $this->httpsParts(url: $url);
		if ($parts === null) {
			return false;
		}

		$target = $this->hostAndPort(parts: $parts);
		if ($target === null) {
			return false;
		}

		foreach ((array)$this->config->getSystemValue('trusted_domains', []) as $domain) {
			if ($this->matches(domain: strtolower(trim((string)$domain)), host: $target['host'], withPort: $target['withPort']) === true) {
				return true;
			}
		}

		return false;
	}//end trusted()

	/**
	 * The parts of a url when it is https, else null.
	 *
	 * @param string $url The url.
	 *
	 * @return array<string, mixed>|null
	 */
	private function httpsParts(string $url): ?array {
		$parts = parse_url($url);
		if (is_array($parts) === false || strtolower((string)($parts['scheme'] ?? '')) !== 'https') {
			return null;
		}

		return $parts;
	}//end httpsParts()

	/**
	 * The host, and the host with its port, of url parts that name a host and carry no credentials; else null.
	 *
	 * @param array<string, mixed> $parts The url parts.
	 *
	 * @return array{host: string, withPort: string}|null
	 */
	private function hostAndPort(array $parts): ?array {
		$host = strtolower((string)($parts['host'] ?? ''));
		if ($host === '' || isset($parts['user']) === true || isset($parts['pass']) === true) {
			return null;
		}

		$withPort = $host;
		if (isset($parts['port']) === true) {
			$withPort = $host . ':' . (string)$parts['port'];
		}

		return ['host' => $host, 'withPort' => $withPort];
	}//end hostAndPort()

	/**
	 * Whether one trusted domain entry covers the host: exactly, with its
	 * port, or as a `*.` wildcard over a subdomain.
	 *
	 * @param string $domain   The trusted domain entry.
	 * @param string $host     The url's host.
	 * @param string $withPort The url's host and port.
	 *
	 * @return bool
	 */
	private function matches(string $domain, string $host, string $withPort): bool {
		if ($domain === '') {
			return false;
		}

		if ($domain === $withPort || ($domain === $host && $withPort === $host)) {
			return true;
		}

		if (str_starts_with($domain, '*.') === true) {
			return str_ends_with($host, substr($domain, 1)) === true && $host !== substr($domain, 2);
		}

		return false;
	}//end matches()
}//end class
