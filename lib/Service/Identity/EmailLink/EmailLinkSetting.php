<?php

/**
 * Portaliq Email Link Setting
 *
 * The instance switch in front of the e-mail link sign-in (decision 127):
 * OFF by default, and the security review comes before an administrator
 * turns it on. While it is off no portal offers or accepts the mode, even a
 * portal that declares it.
 *
 * @category Service
 * @package  OCA\Portaliq\Service\Identity\EmailLink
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
 * @spec openspec/changes/archive/2026-11-30-sign-in-with-an-email-link/tasks.md#1
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Identity\EmailLink;

use OCA\Portaliq\Auth\PortalAuthConfig;
use OCA\Portaliq\Kernel\AppIdentity;
use OCA\Portaliq\Kernel\Contracts\EmailLinkSettingInterface;
use OCA\Portaliq\Kernel\Contracts\EmailLinkSettingKeys;
use OCP\IAppConfig;

/**
 * Reads and writes the e-mail link switch, and says whether a portal offers the mode.
 *
 * @spec openspec/changes/archive/2026-11-30-sign-in-with-an-email-link/tasks.md#1
 */
class EmailLinkSetting implements EmailLinkSettingInterface {
	/**
	 * The app config key of the switch.
	 */
	public const CONFIG_KEY = 'email_link_signin';

	/**
	 * Constructor.
	 *
	 * @param IAppConfig $appConfig The app config.
	 */
	public function __construct(
		private readonly IAppConfig $appConfig,
	) {
	}//end __construct()

	/**
	 * Whether an administrator turned the e-mail link sign-in on.
	 *
	 * Anything but the stored value `1` is off, so a missing or garbled
	 * value never opens the door.
	 *
	 * @return bool
	 *
	 * @spec openspec/changes/archive/2026-11-30-sign-in-with-an-email-link/tasks.md#1
	 */
	public function isEnabled(): bool {
		return $this->appConfig->getValueString(AppIdentity::APP_ID, self::CONFIG_KEY, '0') === '1';
	}//end isEnabled()

	/**
	 * Turn the e-mail link sign-in on or off.
	 *
	 * @param bool $enabled The new state.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/archive/2026-11-30-sign-in-with-an-email-link/tasks.md#1
	 */
	public function setEnabled(bool $enabled): void {
		$value = '0';
		if ($enabled === true) {
			$value = '1';
		}

		$this->appConfig->setValueString(AppIdentity::APP_ID, self::CONFIG_KEY, $value);
	}//end setEnabled()

	/**
	 * Whether a portal offers the e-mail link: the switch is on AND the portal
	 * declares the mode. A portal that does not declare it never offers it.
	 *
	 * @param array<string, mixed>|null $portal The portal row.
	 *
	 * @return bool
	 *
	 * @spec openspec/changes/archive/2026-11-30-sign-in-with-an-email-link/specs/portal-ways-in/spec.md#requirement-a-portal-may-let-an-existing-e-mail-account-sign-in-with-a-one-time-e-mail-link-req-iwi-006
	 */
	public function offeredBy(?array $portal): bool {
		if ($portal === null || $this->isEnabled() === false) {
			return false;
		}

		// Read against the closed set: a malformed block offers no way in
		// (portal-scoping-and-auth Task 4).
		return PortalAuthConfig::fromPortal(portal: $portal)->offers(mode: EmailLinkSettingKeys::MODE);
	}//end offeredBy()
}//end class
