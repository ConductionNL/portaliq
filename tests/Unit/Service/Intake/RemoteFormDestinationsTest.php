<?php

/**
 * Tests for RemoteFormDestinations
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Service\Intake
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

namespace OCA\Portaliq\Tests\Unit\Service\Intake;

use OCA\Portaliq\Service\Intake\RemoteFormDestinations;
use OCP\IAppConfig;
use PHPUnit\Framework\TestCase;

/**
 * The allowlist decides which remote a site form may post to.
 */
class RemoteFormDestinationsTest extends TestCase {

	private const ENDPOINT = '/index.php/apps/pipelinq/api/web-forms/demo-access/submit';

	public function testAnAllowedRemoteGivesTheFullAddress(): void {
		$remotes = $this->remotes(stored: ['conduction' => 'https://cloud.conduction.nl/']);

		$this->assertSame(
			'https://cloud.conduction.nl'.self::ENDPOINT,
			$remotes->urlOf(destination: ['remote' => 'conduction', 'endpoint' => self::ENDPOINT])
		);
		$this->assertNull($remotes->finding(destination: ['remote' => 'conduction', 'endpoint' => self::ENDPOINT]));
	}//end testAnAllowedRemoteGivesTheFullAddress()

	public function testARemoteThatIsNotOnTheListIsRefused(): void {
		$remotes = $this->remotes(stored: ['conduction' => 'https://cloud.conduction.nl']);

		$this->assertNull($remotes->urlOf(destination: ['remote' => 'elsewhere', 'endpoint' => self::ENDPOINT]));
		$this->assertStringContainsString('"elsewhere" is not on', (string)$remotes->finding(destination: ['remote' => 'elsewhere', 'endpoint' => self::ENDPOINT]));
	}//end testARemoteThatIsNotOnTheListIsRefused()

	public function testARemoteNamedAsAnAddressIsRefused(): void {
		$remotes = $this->remotes(stored: ['conduction' => 'https://cloud.conduction.nl']);

		$this->assertNull($remotes->urlOf(destination: ['remote' => 'https://cloud.conduction.nl', 'endpoint' => self::ENDPOINT]));
	}//end testARemoteNamedAsAnAddressIsRefused()

	public function testAnEndpointThatIsNotAPathIsRefused(): void {
		$remotes = $this->remotes(stored: ['conduction' => 'https://cloud.conduction.nl']);

		$this->assertNull($remotes->urlOf(destination: ['remote' => 'conduction', 'endpoint' => '//evil.example/x']));
		$this->assertNull($remotes->urlOf(destination: ['remote' => 'conduction', 'endpoint' => 'https://evil.example/x']));
		$this->assertNotNull($remotes->finding(destination: ['remote' => 'conduction']));
	}//end testAnEndpointThatIsNotAPathIsRefused()

	public function testOnlyPlainHttpsBaseAddressesAreKept(): void {
		$remotes = $this->remotes(stored: [
			'plain' => 'http://cloud.conduction.nl',
			'creds' => 'https://user:pass@cloud.conduction.nl',
			'query' => 'https://cloud.conduction.nl/?a=1',
			'ok' => 'https://cloud.conduction.nl/sub/',
			'' => 'https://cloud.conduction.nl',
		]);

		$this->assertSame(['ok' => 'https://cloud.conduction.nl/sub'], $remotes->all());
	}//end testOnlyPlainHttpsBaseAddressesAreKept()

	public function testNoSettingMeansNoRemote(): void {
		$config = $this->createMock(IAppConfig::class);
		$config->method('getValueString')->willReturn('not json');

		$this->assertSame([], (new RemoteFormDestinations(appConfig: $config))->all());
	}//end testNoSettingMeansNoRemote()

	public function testStoreKeepsOnlyValidEntries(): void {
		$config = $this->createMock(IAppConfig::class);
		$config->expects($this->once())->method('setValueString')->with(
			'portaliq',
			RemoteFormDestinations::KEY,
			'{"conduction":"https://cloud.conduction.nl"}'
		);

		$kept = (new RemoteFormDestinations(appConfig: $config))->store(remotes: ['conduction' => 'https://cloud.conduction.nl/', 'bad' => 'ftp://x']);

		$this->assertSame(['conduction' => 'https://cloud.conduction.nl'], $kept);
	}//end testStoreKeepsOnlyValidEntries()

	public function testOnlyADestinationWithARemoteKeyIsRemote(): void {
		$remotes = $this->remotes(stored: []);

		$this->assertTrue($remotes->isRemote(destination: ['remote' => 'x']));
		$this->assertFalse($remotes->isRemote(destination: ['endpoint' => self::ENDPOINT]));
		$this->assertFalse($remotes->isRemote(destination: 'x'));
	}//end testOnlyADestinationWithARemoteKeyIsRemote()

	/**
	 * An allowlist over a stored setting.
	 *
	 * @param array<string, string> $stored The stored allowlist.
	 *
	 * @return RemoteFormDestinations
	 */
	private function remotes(array $stored): RemoteFormDestinations {
		$config = $this->createMock(IAppConfig::class);
		$config->method('getValueString')->willReturn((string)json_encode($stored));

		return new RemoteFormDestinations(appConfig: $config);
	}//end remotes()
}//end class
