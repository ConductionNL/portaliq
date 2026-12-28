<?php

/**
 * Portaliq Environment Users Broker
 *
 * Reads the users of a client environment through the platform API broker, which
 * relays that environment's Nextcloud OCS Provisioning calls (design.md Q1). The
 * environment's consent is read before any request; a broker or environment that
 * does not answer is the "cannot be read" state, never an empty list.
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
 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-the-client-administrator-sees-the-users-and-groups-of-the-environment-req-cou-007
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service;

use OCA\Portaliq\Kernel\AppIdentity;
use OCP\Http\Client\IClientService;
use OCP\IAppConfig;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * The portal side of the platform API broker for environment users.
 *
 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-the-client-administrator-sees-the-users-and-groups-of-the-environment-req-cou-007
 */
class EnvironmentUsersBroker {
	/**
	 * The environment allows no reading of its users: no request was made.
	 */
	public const STATE_NO_CONSENT = 'no-consent';

	/**
	 * The broker or the environment did not answer, or answered something unreadable.
	 */
	public const STATE_UNAVAILABLE = 'unavailable';

	/**
	 * The users were read.
	 */
	public const STATE_READ = 'read';

	/**
	 * Seconds to wait for the broker when no timeout is set.
	 */
	private const DEFAULT_TIMEOUT = 10;

	/**
	 * Constructor.
	 *
	 * @param EnvironmentUsersConsent $consent       The per-environment consent.
	 * @param IAppConfig              $config        The broker's URL, token and timeout.
	 * @param IClientService          $clientService Nextcloud's HTTP client factory.
	 * @param LoggerInterface         $logger        Logs why the broker could not be read.
	 */
	public function __construct(
		private readonly EnvironmentUsersConsent $consent,
		private readonly IAppConfig $config,
		private readonly IClientService $clientService,
		private readonly LoggerInterface $logger,
	) {
	}//end __construct()

	/**
	 * The users of an environment, optionally of one group, with the state of the read.
	 *
	 * @param string      $environment The environment's name.
	 * @param string|null $group       The group to filter on, or null for every user.
	 *
	 * @return array{state: string, users: list<array<string, mixed>>}
	 *
	 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-environment-users-are-not-shown-when-the-environment-cannot-be-reached-req-cou-010
	 */
	public function users(string $environment, ?string $group = null): array {
		if ($this->consent->allows(environment: $environment) === false) {
			return ['state' => self::STATE_NO_CONSENT, 'users' => []];
		}

		$base = rtrim($this->config->getValueString(AppIdentity::APP_ID, 'environmentUsersBrokerUrl', ''), '/');
		if ($base === '') {
			return ['state' => self::STATE_UNAVAILABLE, 'users' => []];
		}

		return $this->read(url: $this->usersUrl(base: $base, environment: $environment, group: $group));
	}//end users()

	/**
	 * Send one change to the environment through the broker: true only on a 2xx answer.
	 *
	 * Consent is read first, as for every read; without it nothing is sent.
	 *
	 * @param string               $environment The environment's name.
	 * @param string               $path        The path below the environment, starting with a slash.
	 * @param array<string, mixed> $payload     The JSON body.
	 *
	 * @return bool
	 *
	 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-environment-users-are-not-shown-when-the-environment-cannot-be-reached-req-cou-010
	 */
	public function write(string $environment, string $path, array $payload): bool {
		$base = rtrim($this->config->getValueString(AppIdentity::APP_ID, 'environmentUsersBrokerUrl', ''), '/');
		if ($base === '' || $this->consent->allows(environment: $environment) === false) {
			return false;
		}

		$url = $base . '/environments/' . rawurlencode($environment) . $path;
		try {
			$status = $this->clientService->newClient()->post($url, $this->options() + ['json' => $payload])->getStatusCode();
		} catch (Throwable $e) {
			$this->logger->warning('An environment change could not be sent through the broker: ' . $e->getMessage(), ['app' => AppIdentity::APP_ID]);
			return false;
		}

		return $status >= 200 && $status < 300;
	}//end write()

	/**
	 * The broker URL of an environment's users, with the group as a query when given.
	 *
	 * @param string      $base        The broker's base URL without a trailing slash.
	 * @param string      $environment The environment's name.
	 * @param string|null $group       The group, or null.
	 *
	 * @return string
	 */
	private function usersUrl(string $base, string $environment, ?string $group): string {
		$url = $base . '/environments/' . rawurlencode($environment) . '/users';
		if ($group !== null && $group !== '') {
			$url .= '?group=' . rawurlencode($group);
		}

		return $url;
	}//end usersUrl()

	/**
	 * Ask the broker; anything but a 200 with a `users` list is unavailable.
	 *
	 * @param string $url The users URL.
	 *
	 * @return array{state: string, users: list<array<string, mixed>>}
	 */
	private function read(string $url): array {
		try {
			$response = $this->clientService->newClient()->get($url, $this->options());
			$body     = json_decode((string) $response->getBody(), true);
		} catch (Throwable $e) {
			$this->logger->warning('Environment users could not be read through the broker: ' . $e->getMessage(), ['app' => AppIdentity::APP_ID]);
			return ['state' => self::STATE_UNAVAILABLE, 'users' => []];
		}

		if ($response->getStatusCode() !== 200 || is_array($body) === false || is_array($body['users'] ?? null) === false) {
			return ['state' => self::STATE_UNAVAILABLE, 'users' => []];
		}

		return ['state' => self::STATE_READ, 'users' => array_values(array_filter($body['users'], 'is_array'))];
	}//end read()

	/**
	 * The request options: the broker's bearer token and the timeout.
	 *
	 * @return array<string, mixed>
	 */
	private function options(): array {
		$timeout = $this->config->getValueInt(AppIdentity::APP_ID, 'environmentUsersBrokerTimeout', self::DEFAULT_TIMEOUT);
		$token   = $this->config->getValueString(AppIdentity::APP_ID, 'environmentUsersBrokerToken', '');

		return [
			'headers'         => ['Authorization' => 'Bearer ' . $token, 'Accept' => 'application/json'],
			'timeout'         => max(1, $timeout),
			'connect_timeout' => max(1, $timeout),
			'http_errors'     => false,
		];
	}//end options()
}//end class
