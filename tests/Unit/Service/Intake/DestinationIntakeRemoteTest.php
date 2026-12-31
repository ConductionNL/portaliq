<?php

/**
 * Tests for DestinationIntake's check of a remote destination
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

use OCA\Portaliq\Service\Intake\DestinationIntake;
use OCA\Portaliq\Service\Intake\DestinationMapping;
use OCA\Portaliq\Service\Intake\DestinationSubmit;
use OCA\Portaliq\Service\Intake\RemoteFormDestinations;
use OCA\Portaliq\Service\PortalSchemaReader;
use OCP\IAppConfig;
use PHPUnit\Framework\TestCase;

/**
 * A remote destination is checked against the allowlist when a site is
 * installed (REQ-LFE-004); a form naming another remote gets a finding.
 */
class DestinationIntakeRemoteTest extends TestCase {

	private const ENDPOINT = '/index.php/apps/pipelinq/api/web-forms/demo-access/submit';

	public function testAnAllowedRemoteIsNoFinding(): void {
		$this->assertSame([], $this->intake(withRemotes: true)->check(binding: ['destination' => ['remote' => 'conduction', 'endpoint' => self::ENDPOINT]], render: []));
	}//end testAnAllowedRemoteIsNoFinding()

	public function testARemoteThatIsNotAllowedIsAFinding(): void {
		$findings = $this->intake(withRemotes: true)->check(binding: ['destination' => ['remote' => 'elsewhere', 'endpoint' => self::ENDPOINT]], render: []);

		$this->assertCount(1, $findings);
		$this->assertSame(DestinationIntake::REMOTE_NOT_ALLOWED, $findings[0]['code']);
		$this->assertStringContainsString('elsewhere', $findings[0]['message']);
	}//end testARemoteThatIsNotAllowedIsAFinding()

	public function testWithoutTheAllowlistEveryRemoteIsAFinding(): void {
		$findings = $this->intake(withRemotes: false)->check(binding: ['destination' => ['remote' => 'conduction', 'endpoint' => self::ENDPOINT]], render: []);

		$this->assertSame(DestinationIntake::REMOTE_NOT_ALLOWED, $findings[0]['code']);
	}//end testWithoutTheAllowlistEveryRemoteIsAFinding()

	/**
	 * An intake whose allowlist holds `conduction`, or none at all.
	 *
	 * @param bool $withRemotes Whether the allowlist is there.
	 *
	 * @return DestinationIntake
	 */
	private function intake(bool $withRemotes): DestinationIntake {
		$config = $this->createMock(IAppConfig::class);
		$config->method('getValueString')->willReturn('{"conduction":"https://cloud.conduction.nl"}');
		$submitter = $this->createMock(DestinationSubmit::class);
		$submitter->expects($this->never())->method('findings');

		return new DestinationIntake(
			submitter: $submitter,
			mapping: new DestinationMapping(),
			schemas: $this->createMock(PortalSchemaReader::class),
			remotes: ($withRemotes === true ? new RemoteFormDestinations(appConfig: $config) : null)
		);
	}//end intake()
}//end class
