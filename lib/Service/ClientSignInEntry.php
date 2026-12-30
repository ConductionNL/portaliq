<?php

/**
 * Client Sign-In Entry
 *
 * One client organisation's sign-in link as an operator administrator
 * submits it: the client organisation, and its identity provider, e-mail
 * domain and since date. An empty provider asks to remove the link.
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
 * @spec openspec/changes/client-sign-in-link-settings/specs/client-organisation-users/spec.md#requirement-an-operator-administrator-sets-each-client-organisations-sign-in-link-req-cou-007
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service;

use InvalidArgumentException;

/**
 * A validated sign-in link for one client organisation. Building it throws
 * an InvalidArgumentException whose message is the refused field's error
 * code, so nothing invalid reaches the override.
 *
 * @spec openspec/changes/client-sign-in-link-settings/specs/client-organisation-users/spec.md#requirement-an-operator-administrator-sets-each-client-organisations-sign-in-link-req-cou-007
 */
final class ClientSignInEntry {

	/**
	 * A client organisation key: letters, digits, dot, dash and underscore.
	 */
	private const CLIENT_PATTERN = '/^[A-Za-z0-9][A-Za-z0-9._-]{0,127}$/';

	/**
	 * An e-mail domain: labels of letters, digits and dashes, at least one dot.
	 */
	private const DOMAIN_PATTERN = '/^(?=.{1,253}$)([a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/';

	/**
	 * The longest provider name kept.
	 */
	private const PROVIDER_MAX = 64;

	/**
	 * The client organisation.
	 *
	 * @var string
	 */
	public readonly string $clientOrganisation;

	/**
	 * The link to store, empty to remove it.
	 *
	 * @var array<string, string>
	 */
	public readonly array $link;

	/**
	 * Build the entry from the submitted fields.
	 *
	 * @param array<string, mixed> $input `clientOrganisation`, `provider`, `domain` and `since`.
	 *
	 * @return void
	 *
	 * @throws InvalidArgumentException With `invalid_client`, `invalid_provider`, `invalid_domain` or `invalid_since`.
	 *
	 * @spec openspec/changes/client-sign-in-link-settings/specs/client-organisation-users/spec.md#requirement-an-operator-administrator-sets-each-client-organisations-sign-in-link-req-cou-007
	 */
	public function __construct(array $input) {
		$client = self::text(input: $input, key: 'clientOrganisation');
		if (preg_match(self::CLIENT_PATTERN, $client) !== 1) {
			throw new InvalidArgumentException('invalid_client');
		}

		$this->clientOrganisation = $client;
		$this->link = self::linkOf(input: $input);
	}//end __construct()

	/**
	 * The checked link, or none when the provider is empty.
	 *
	 * @param array<string, mixed> $input The submitted fields.
	 *
	 * @return array<string, string>
	 *
	 * @throws InvalidArgumentException With `invalid_provider`, `invalid_domain` or `invalid_since`.
	 */
	private static function linkOf(array $input): array {
		$provider = self::text(input: $input, key: 'provider');
		if ($provider === '') {
			return [];
		}

		return [
			'provider' => self::checkedProvider(provider: $provider),
			'domain' => self::checkedDomain(domain: strtolower(self::text(input: $input, key: 'domain'))),
			'since' => self::checkedSince(since: self::text(input: $input, key: 'since')),
		];
	}//end linkOf()

	/**
	 * Whether the entry removes the client's link.
	 *
	 * @return bool
	 *
	 * @spec openspec/changes/client-sign-in-link-settings/specs/client-organisation-users/spec.md#requirement-an-operator-administrator-sets-each-client-organisations-sign-in-link-req-cou-007
	 */
	public function removes(): bool {
		return $this->link === [];
	}//end removes()

	/**
	 * One submitted field as trimmed text.
	 *
	 * @param array<string, mixed> $input The submitted fields.
	 * @param string               $key   The field.
	 *
	 * @return string
	 */
	private static function text(array $input, string $key): string {
		$value = ($input[$key] ?? '');
		if (is_string($value) === false) {
			return '';
		}

		return trim($value);
	}//end text()

	/**
	 * The provider, when it is short and has no markup or control characters.
	 *
	 * @param string $provider The trimmed provider.
	 *
	 * @return string
	 *
	 * @throws InvalidArgumentException With `invalid_provider`.
	 */
	private static function checkedProvider(string $provider): string {
		if (mb_strlen($provider) > self::PROVIDER_MAX || preg_match('/[\x00-\x1F\x7F<>]/u', $provider) === 1) {
			throw new InvalidArgumentException('invalid_provider');
		}

		return $provider;
	}//end checkedProvider()

	/**
	 * The domain, when it is empty or a host name.
	 *
	 * @param string $domain The trimmed, lowercase domain.
	 *
	 * @return string
	 *
	 * @throws InvalidArgumentException With `invalid_domain`.
	 */
	private static function checkedDomain(string $domain): string {
		if ($domain !== '' && preg_match(self::DOMAIN_PATTERN, $domain) !== 1) {
			throw new InvalidArgumentException('invalid_domain');
		}

		return $domain;
	}//end checkedDomain()

	/**
	 * The date, when it is empty or a real calendar date written YYYY-MM-DD.
	 *
	 * @param string $since The trimmed date.
	 *
	 * @return string
	 *
	 * @throws InvalidArgumentException With `invalid_since`.
	 */
	private static function checkedSince(string $since): string {
		if ($since === '') {
			return '';
		}

		$isDate = preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $since, $parts) === 1
			&& checkdate((int)$parts[2], (int)$parts[3], (int)$parts[1]) === true;
		if ($isDate === false) {
			throw new InvalidArgumentException('invalid_since');
		}

		return $since;
	}//end checkedSince()
}//end class
