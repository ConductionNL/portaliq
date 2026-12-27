<?php

/**
 * Portaliq Environment Users Consent
 *
 * Whether the portal may read the users of one client environment. Listing an
 * organisation's users to an external portal widens data exposure, so it is off
 * until operator staff turn it on for that environment (design.md Q1).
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
 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-environment-users-are-read-only-with-the-environments-consent-req-cou-012
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service;

use InvalidArgumentException;
use OCA\Portaliq\Kernel\AppIdentity;
use OCP\IAppConfig;

/**
 * The per-environment consent to read its users, off by default.
 *
 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-environment-users-are-read-only-with-the-environments-consent-req-cou-012
 */
class EnvironmentUsersConsent {
	/**
	 * The app setting prefix; the environment's name follows the dot.
	 */
	public const KEY_PREFIX = 'environmentUsersConsent.';

	/**
	 * Constructor.
	 *
	 * @param IAppConfig $config The app settings.
	 */
	public function __construct(
		private readonly IAppConfig $config,
	) {
	}//end __construct()

	/**
	 * Whether the environment allows the portal to read its users. An empty name never does.
	 *
	 * @param string $environment The environment's name.
	 *
	 * @return bool
	 *
	 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-environment-users-are-read-only-with-the-environments-consent-req-cou-012
	 */
	public function allows(string $environment): bool {
		if (trim($environment) === '') {
			return false;
		}

		return $this->config->getValueBool(AppIdentity::APP_ID, self::KEY_PREFIX . $environment, false);
	}//end allows()

	/**
	 * The environment of a client organisation: the app setting `clientEnvironment.<organisation>`,
	 * set by operator staff. Empty when none is set, which no consent allows.
	 *
	 * @param string $clientOrganisation The client organisation.
	 *
	 * @return string
	 *
	 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-environment-users-are-read-only-with-the-environments-consent-req-cou-012
	 */
	public function environmentOf(string $clientOrganisation): string {
		if (trim($clientOrganisation) === '') {
			return '';
		}

		return trim($this->config->getValueString(AppIdentity::APP_ID, 'clientEnvironment.' . $clientOrganisation, ''));
	}//end environmentOf()

	/**
	 * Set the environment's consent; operator staff only, checked by the caller.
	 *
	 * @param string $environment The environment's name.
	 * @param bool   $allowed     Whether the portal may read its users.
	 *
	 * @return void
	 *
	 * @throws InvalidArgumentException When the environment has no name.
	 *
	 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-environment-users-are-read-only-with-the-environments-consent-req-cou-012
	 */
	public function set(string $environment, bool $allowed): void {
		if (trim($environment) === '') {
			throw new InvalidArgumentException('An environment needs a name');
		}

		$this->config->setValueBool(AppIdentity::APP_ID, self::KEY_PREFIX . $environment, $allowed);
	}//end set()
}//end class
