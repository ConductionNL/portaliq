<?php

/**
 * Portaliq Device Label
 *
 * What kind of device a session was signed in on, read from the browser's
 * User-Agent when the session is minted: phone, tablet or computer, its
 * system and its browser. Nothing else of the header is kept.
 *
 * @category Service
 * @package  OCA\Portaliq\Service\Session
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
 * @spec openspec/changes/archive/2026-12-05-sign-out-on-a-device/tasks.md#1
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Session;

/**
 * Reads a User-Agent into `{kind, system, browser}`.
 *
 * @spec openspec/changes/archive/2026-12-05-sign-out-on-a-device/tasks.md#1
 */
final class DeviceLabel {

	/**
	 * Systems, first match wins (iPadOS and Android before the desktops whose
	 * names their User-Agents also carry).
	 */
	private const SYSTEMS = [
		'iPad'       => 'iPadOS',
		'iPhone'     => 'iOS',
		'Android'    => 'Android',
		'CrOS'       => 'ChromeOS',
		'Windows'    => 'Windows',
		'Macintosh'  => 'macOS',
		'Linux'      => 'Linux',
	];

	/**
	 * Browsers, first match wins (Edge and Opera carry "Chrome", Chrome
	 * carries "Safari").
	 */
	private const BROWSERS = [
		'Edg/'     => 'Edge',
		'OPR/'     => 'Opera',
		'Firefox/' => 'Firefox',
		'FxiOS/'   => 'Firefox',
		'CriOS/'   => 'Chrome',
		'Chrome/'  => 'Chrome',
		'Safari/'  => 'Safari',
	];

	/**
	 * The device a User-Agent names; unknown parts are ''.
	 *
	 * @param string $userAgent The request's User-Agent header.
	 *
	 * @return array{kind: string, system: string, browser: string}
	 *
	 * @spec openspec/changes/archive/2026-12-05-sign-out-on-a-device/tasks.md#1
	 */
	public function forUserAgent(string $userAgent): array {
		$userAgent = substr($userAgent, 0, 512);
		$system    = $this->firstMatch(userAgent: $userAgent, names: self::SYSTEMS);
		$browser   = $this->firstMatch(userAgent: $userAgent, names: self::BROWSERS);

		return [
			'kind'    => $this->kindOf(userAgent: $userAgent, system: $system),
			'system'  => $system,
			'browser' => $browser,
		];
	}//end forUserAgent()

	/**
	 * Phone, tablet or computer; '' when the header says nothing.
	 *
	 * @param string $userAgent The User-Agent.
	 * @param string $system    The system it names.
	 *
	 * @return string
	 */
	private function kindOf(string $userAgent, string $system): string {
		if ($this->isTablet(userAgent: $userAgent, system: $system) === true) {
			return 'tablet';
		}

		if ($this->isPhone(userAgent: $userAgent, system: $system) === true) {
			return 'phone';
		}

		if ($system !== '') {
			return 'computer';
		}

		return '';
	}//end kindOf()

	/**
	 * Whether the system or User-Agent says tablet.
	 *
	 * @param string $userAgent The User-Agent.
	 * @param string $system    The system name.
	 *
	 * @return bool
	 */
	private function isTablet(string $userAgent, string $system): bool {
		$mobile = str_contains($userAgent, 'Mobile');
		if ($system === 'Android') {
			return $mobile === false || str_contains($userAgent, 'Tablet') === true;
		}

		return $system === 'iPadOS' || str_contains($userAgent, 'Tablet') === true;
	}//end isTablet()

	/**
	 * Whether the system or User-Agent says phone.
	 *
	 * @param string $userAgent The User-Agent.
	 * @param string $system    The system name.
	 *
	 * @return bool
	 */
	private function isPhone(string $userAgent, string $system): bool {
		return in_array($system, ['iOS', 'Android'], true) === true || str_contains($userAgent, 'Mobile') === true;
	}//end isPhone()

	/**
	 * The name of the first needle the User-Agent contains, or ''.
	 *
	 * @param string                $userAgent The User-Agent.
	 * @param array<string, string> $names     Needle => name.
	 *
	 * @return string
	 */
	private function firstMatch(string $userAgent, array $names): string {
		foreach ($names as $needle => $name) {
			if (str_contains($userAgent, $needle) === true) {
				return $name;
			}
		}

		return '';
	}//end firstMatch()
}//end class
