<?php

/**
 * A contribution's collections and notification rules are normalised, and a
 * failing collection step is logged instead of failing the write.
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-a-declared-change-reaches-the-residents-inbox-req-nap-002
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Contribution;

use OCA\Portaliq\Contribution\PortalManifestNormaliser;
use OCA\Portaliq\Contribution\RuleContributionNormaliser;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use RuntimeException;

/**
 * @covers \OCA\Portaliq\Contribution\RuleContributionNormaliser
 * @uses   \OCA\Portaliq\Contribution\NotificationRuleNormaliser
 *
 * @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-a-declared-change-reaches-the-residents-inbox-req-nap-002
 */
class RuleContributionNormaliserTest extends TestCase {

	/**
	 * The normalised collections replace the declared ones.
	 *
	 * @return void
	 */
	public function testUsesTheNormalisedCollections(): void {
		$normaliser = $this->createMock(PortalManifestNormaliser::class);
		$normaliser->expects($this->once())->method('normaliseCollections')
			->with(['collections' => ['raw']])
			->willReturn(['collections' => [['key' => 'cases']]]);
		$logger = $this->createMock(LoggerInterface::class);
		$logger->expects($this->never())->method('error');

		$result = (new RuleContributionNormaliser($normaliser, $logger))->normalise(contribution: ['collections' => ['raw']], appId: 'dossiq');

		$this->assertSame(['collections' => [['key' => 'cases']]], $result);
	}//end testUsesTheNormalisedCollections()

	/**
	 * A failing collection step is logged with the app and the reason, and the
	 * trust-filtered contribution goes on unchanged.
	 *
	 * @return void
	 */
	public function testANormaliserFailureIsLoggedAndTheContributionKept(): void {
		$normaliser = $this->createMock(PortalManifestNormaliser::class);
		$normaliser->method('normaliseCollections')->willThrowException(new RuntimeException('bad block'));
		$logger = $this->createMock(LoggerInterface::class);
		$logger->expects($this->once())->method('error')
			->with('Portaliq: manifest normalisation failed', ['app' => 'dossiq', 'reason' => 'bad block']);

		$result = (new RuleContributionNormaliser($normaliser, $logger))->normalise(contribution: ['collections' => ['raw']], appId: 'dossiq');

		$this->assertSame(['collections' => ['raw']], $result);
	}//end testANormaliserFailureIsLoggedAndTheContributionKept()
}//end class
