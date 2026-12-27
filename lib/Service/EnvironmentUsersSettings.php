<?php

/**
 * Portaliq Environment Users Settings
 *
 * What operator staff set so the portal can reach a client environment's users:
 * the platform API broker's address, token and timeout, the consent per
 * environment and which environment belongs to which client organisation.
 * The token is stored as a sensitive value and never handed back.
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
 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-environment-users-are-read-only-with-the-environments-consent-req-cou-011
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service;

use OCA\Portaliq\Kernel\AppIdentity;
use OCP\IAppConfig;

/**
 * Reads and writes the environment users settings, validating every value before it is stored.
 *
 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-environment-users-are-read-only-with-the-environments-consent-req-cou-011
 */
class EnvironmentUsersSettings {
	/**
	 * The broker's base address.
	 */
	public const KEY_URL = 'environmentUsersBrokerUrl';

	/**
	 * The broker's token, stored as a sensitive value.
	 */
	public const KEY_TOKEN = 'environmentUsersBrokerToken';

	/**
	 * The broker's timeout in seconds.
	 */
	public const KEY_TIMEOUT = 'environmentUsersBrokerTimeout';

	/**
	 * The prefix of a client organisation's environment; the organisation follows the dot.
	 */
	public const KEY_CLIENT_PREFIX = 'clientEnvironment.';

	/**
	 * The timeout when none is stored, as the broker client uses it.
	 */
	public const DEFAULT_TIMEOUT = 10;

	/**
	 * The longest timeout staff may set, in seconds.
	 */
	public const MAX_TIMEOUT = 60;

	/**
	 * Constructor.
	 *
	 * @param IAppConfig                        $config    The app settings.
	 * @param EnvironmentUsersSettingsValidator $validator Refuses wrong values before anything is stored.
	 */
	public function __construct(
		private readonly IAppConfig $config,
		private readonly EnvironmentUsersSettingsValidator $validator = new EnvironmentUsersSettingsValidator(),
	) {
	}//end __construct()

	/**
	 * The settings as staff see them; the token only as whether one is stored.
	 *
	 * @return array<string, mixed> The broker address, whether a token is stored, the timeout,
	 *                              the environments with their consent and the clients with their environment.
	 *
	 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-environment-users-are-read-only-with-the-environments-consent-req-cou-011
	 */
	public function read(): array {
		$environments = [];
		$clients      = [];
		foreach ($this->config->getKeys(AppIdentity::APP_ID) as $key) {
			if (str_starts_with($key, EnvironmentUsersConsent::KEY_PREFIX) === true) {
				$environments[] = [
					'environment' => substr($key, strlen(EnvironmentUsersConsent::KEY_PREFIX)),
					'consent'     => $this->config->getValueBool(AppIdentity::APP_ID, $key, false),
				];
				continue;
			}

			if (str_starts_with($key, self::KEY_CLIENT_PREFIX) === true) {
				$environment = trim($this->config->getValueString(AppIdentity::APP_ID, $key, ''));
				if ($environment !== '') {
					$clients[] = [
						'organisation' => substr($key, strlen(self::KEY_CLIENT_PREFIX)),
						'environment'  => $environment,
					];
				}
			}
		}

		usort($environments, static fn (array $a, array $b): int => strcmp($a['environment'], $b['environment']));
		usort($clients, static fn (array $a, array $b): int => strcmp($a['organisation'], $b['organisation']));

		return [
			'brokerUrl'    => $this->config->getValueString(AppIdentity::APP_ID, self::KEY_URL, ''),
			'tokenSet'     => $this->config->getValueString(AppIdentity::APP_ID, self::KEY_TOKEN, '') !== '',
			'timeout'      => $this->config->getValueInt(AppIdentity::APP_ID, self::KEY_TIMEOUT, self::DEFAULT_TIMEOUT),
			'environments' => $environments,
			'clients'      => $clients,
		];
	}//end read()

	/**
	 * Validate and store what was sent; nothing is stored when one value is wrong.
	 *
	 * Fields that are absent stay as they are. An empty token leaves the stored
	 * token, `clearToken: true` removes it. A client with an empty environment
	 * loses its environment.
	 *
	 * @param array<string, mixed> $data The fields to change.
	 *
	 * @return list<string> The names of the fields that were refused; empty when everything was stored.
	 *
	 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-environment-users-are-read-only-with-the-environments-consent-req-cou-011
	 */
	public function write(array $data): array {
		$errors = $this->validator->refusedFields(data: $data);
		if ($errors !== []) {
			return $errors;
		}

		if (array_key_exists('brokerUrl', $data) === true) {
			$url = rtrim(trim((string) $data['brokerUrl']), '/');
			$this->config->setValueString(AppIdentity::APP_ID, self::KEY_URL, $url);
		}

		if (($data['clearToken'] ?? false) === true) {
			$this->config->deleteKey(AppIdentity::APP_ID, self::KEY_TOKEN);
		} else if (is_string($data['token'] ?? null) === true && trim($data['token']) !== '') {
			$this->config->setValueString(AppIdentity::APP_ID, self::KEY_TOKEN, trim($data['token']), false, true);
		}

		if (array_key_exists('timeout', $data) === true) {
			$this->config->setValueInt(AppIdentity::APP_ID, self::KEY_TIMEOUT, (int) $data['timeout']);
		}

		foreach (($data['environments'] ?? []) as $row) {
			$key = EnvironmentUsersConsent::KEY_PREFIX . $row['environment'];
			$this->config->setValueBool(AppIdentity::APP_ID, $key, $row['consent']);
		}

		foreach (($data['clients'] ?? []) as $row) {
			$key         = self::KEY_CLIENT_PREFIX . $row['organisation'];
			$environment = trim($row['environment']);
			if ($environment === '') {
				$this->config->deleteKey(AppIdentity::APP_ID, $key);
				continue;
			}

			$this->config->setValueString(AppIdentity::APP_ID, $key, $environment);
		}

		return [];
	}//end write()
}//end class
