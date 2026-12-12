<?php
/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @category  Test
 * @package   OCA\Portaliq\Tests\Unit\Portal
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 * @link      https://github.com/ConductionNL/portaliq
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Portal;

use OCA\Portaliq\Portal\PortalContributionProvider;
use OCA\Portaliq\Service\ScopedCollectionReaderInterface;
use OCP\Security\ISecureRandom;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * The audiences the provider declares.
 */
class PortalContributionProviderAudiencesTest extends TestCase {


	/**
	 * The page audiences, once each, plus `anonymous` while an active form exists.
	 *
	 * @return void
	 */
	public function testAnActiveFormAddsTheAnonymousAudience(): void {
		$reader = $this->createMock(ScopedCollectionReaderInterface::class);
		$reader->method('readCollection')->willReturnCallback(
			static fn (string $register, string $schema): array => match ($schema) {
				'portalPage' => [['audience' => 'resident'], ['audience' => 'resident'], ['audience' => ''], ['audience' => 'supplier']],
				'form'       => [['id' => 'f-1']],
				default      => [],
			}
		);

		$provider = new PortalContributionProvider(
			objectReader: $reader,
			random: $this->createMock(ISecureRandom::class),
			logger: $this->createMock(LoggerInterface::class)
		);

		$this->assertSame(['resident', 'supplier', 'anonymous'], $provider->getAudiences());
	}//end testAnActiveFormAddsTheAnonymousAudience()
}//end class
