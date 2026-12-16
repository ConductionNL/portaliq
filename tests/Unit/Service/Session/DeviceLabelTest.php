<?php

/**
 * Tests for DeviceLabel (sign-out-on-a-device 1).
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Service\Session
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @link https://conduction.nl
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Session;

use OCA\Portaliq\Service\Session\DeviceLabel;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class DeviceLabelTest extends TestCase {

	/**
	 * User-Agents and the device they name.
	 *
	 * @return array<string, array{0: string, 1: array<string, string>}>
	 */
	public static function agents(): array {
		return [
			'android phone'   => ['Mozilla/5.0 (Linux; Android 14; Pixel 8) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0 Mobile Safari/537.36', ['kind' => 'phone', 'system' => 'Android', 'browser' => 'Chrome']],
			'android tablet'  => ['Mozilla/5.0 (Linux; Android 14; SM-X710) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0 Safari/537.36', ['kind' => 'tablet', 'system' => 'Android', 'browser' => 'Chrome']],
			'iphone'          => ['Mozilla/5.0 (iPhone; CPU iPhone OS 18_1 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.1 Mobile/15E148 Safari/604.1', ['kind' => 'phone', 'system' => 'iOS', 'browser' => 'Safari']],
			'ipad'            => ['Mozilla/5.0 (iPad; CPU OS 18_1 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.1 Mobile/15E148 Safari/604.1', ['kind' => 'tablet', 'system' => 'iPadOS', 'browser' => 'Safari']],
			'firefox linux'   => ['Mozilla/5.0 (X11; Linux x86_64; rv:133.0) Gecko/20100101 Firefox/133.0', ['kind' => 'computer', 'system' => 'Linux', 'browser' => 'Firefox']],
			'edge windows'    => ['Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0 Safari/537.36 Edg/131.0', ['kind' => 'computer', 'system' => 'Windows', 'browser' => 'Edge']],
			'safari mac'      => ['Mozilla/5.0 (Macintosh; Intel Mac OS X 14_7) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.1 Safari/605.1.15', ['kind' => 'computer', 'system' => 'macOS', 'browser' => 'Safari']],
			'nothing'         => ['', ['kind' => '', 'system' => '', 'browser' => '']],
			'a script'        => ['curl/8.5.0', ['kind' => '', 'system' => '', 'browser' => '']],
		];
	}//end agents()

	/**
	 * Each User-Agent reads as its device.
	 *
	 * @param string                $agent    The User-Agent.
	 * @param array<string, string> $expected The device.
	 *
	 * @return void
	 */
	#[DataProvider('agents')]
	public function testAUserAgentReadsAsItsDevice(string $agent, array $expected): void {
		$this->assertSame($expected, (new DeviceLabel())->forUserAgent(userAgent: $agent));

	}//end testAUserAgentReadsAsItsDevice()
}//end class
