<?php

/**
 * AnonymousContributionsTest
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Contribution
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

namespace OCA\Portaliq\Tests\Unit\Contribution;

use OCA\Portaliq\Contribution\AnonymousContributions;
use OCA\Portaliq\Contribution\PortalManifestNormaliser;
use OCA\Portaliq\Contribution\PortalProviderLocator;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use RuntimeException;
use stdClass;

/**
 * What a signed-out visitor gets of one app's contribution: only the
 * collections and actions marked anonymous, tagged with the app.
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md
 */
class AnonymousContributionsTest extends TestCase {

	/**
	 * Only entries with a literal `anonymous: true` stay, and the app is named.
	 *
	 * @return void
	 */
	public function testOnlyAnonymousEntriesStayAndTheAppIsNamed(): void {
		$contributions = $this->contributions(
			answer: [
				'collections' => [
					['id' => 'open', 'anonymous' => true],
					['id' => 'closed'],
					['id' => 'stringy', 'anonymous' => 'true'],
					'junk',
				],
				'actions' => [['id' => 'report', 'anonymous' => true], ['id' => 'sign', 'anonymous' => false]],
			]
		);

		$result = $contributions->forAudience(new stdClass(), 'pipelinq', 'client');

		$this->assertCount(1, $result);
		$this->assertSame('pipelinq', $result[0]['app']);
		$this->assertSame([['id' => 'open', 'anonymous' => true]], $result[0]['collections']);
		$this->assertSame([['id' => 'report', 'anonymous' => true]], $result[0]['actions']);
	}//end testOnlyAnonymousEntriesStayAndTheAppIsNamed()


	/**
	 * A contribution with nothing anonymous adds nothing, and neither does a
	 * provider that answers no array.
	 *
	 * @return void
	 */
	public function testNothingAnonymousAddsNothing(): void {
		$this->assertSame([], $this->contributions(answer: ['collections' => [['id' => 'closed']], 'actions' => 'x'])->forAudience(new stdClass(), 'a', 'client'));
		$this->assertSame([], $this->contributions(answer: 'not an array')->forAudience(new stdClass(), 'a', 'client'));
	}//end testNothingAnonymousAddsNothing()


	/**
	 * A failing provider is logged and adds nothing; it never fails the page.
	 *
	 * @return void
	 */
	public function testAFailingProviderIsLoggedAndAddsNothing(): void {
		$locator = $this->createMock(PortalProviderLocator::class);
		$locator->method('contributionOf')->willThrowException(new RuntimeException('down'));
		$logger = $this->createMock(LoggerInterface::class);
		$logger->expects($this->once())->method('error')->with(
			$this->stringContains('contribution provider failed'),
			$this->callback(static fn (array $context): bool => $context['app'] === 'a' && $context['reason'] === 'down')
		);

		$result = (new AnonymousContributions($locator, $this->identityNormaliser(), $logger))->forAudience(new stdClass(), 'a', 'client');

		$this->assertSame([], $result);
	}//end testAFailingProviderIsLoggedAndAddsNothing()


	/**
	 * The normaliser sees the served audiences, which do not leave the result,
	 * and an entry it turns non-anonymous is dropped after it.
	 *
	 * @return void
	 */
	public function testTheNormaliserSeesTheServedAudiencesAndItsResultIsFilteredAgain(): void {
		$normaliser = $this->createMock(PortalManifestNormaliser::class);
		$normaliser->expects($this->once())->method('normalise')->willReturnCallback(
			function (array $contribution): array {
				$this->assertSame(['client', 'supplier'], $contribution['servedAudiences']);
				$contribution['collections'][] = ['id' => 'added-later'];
				return $contribution;
			}
		);

		$result = (new AnonymousContributions($this->locator(['collections' => [['id' => 'open', 'anonymous' => true]]]), $normaliser, $this->createMock(LoggerInterface::class)))
			->forAudience(new stdClass(), 'a', 'client', ['client', 'supplier']);

		$this->assertArrayNotHasKey('servedAudiences', $result[0]);
		$this->assertSame([['id' => 'open', 'anonymous' => true]], $result[0]['collections']);
	}//end testTheNormaliserSeesTheServedAudiencesAndItsResultIsFilteredAgain()


	/**
	 * A normaliser that fails is logged and the tagged contribution stays.
	 *
	 * @return void
	 */
	public function testAFailingNormaliserKeepsTheContribution(): void {
		$normaliser = $this->createMock(PortalManifestNormaliser::class);
		$normaliser->method('normalise')->willThrowException(new RuntimeException('bad manifest'));
		$logger = $this->createMock(LoggerInterface::class);
		$logger->expects($this->once())->method('error')->with($this->stringContains('normalisation failed'), $this->anything());

		$result = (new AnonymousContributions($this->locator(['actions' => [['id' => 'report', 'anonymous' => true]]]), $normaliser, $logger))
			->forAudience(new stdClass(), 'a', 'client');

		$this->assertSame([['id' => 'report', 'anonymous' => true]], $result[0]['actions']);
	}//end testAFailingNormaliserKeepsTheContribution()


	/**
	 * The audience reaches the provider as the subject.
	 *
	 * @return void
	 */
	public function testTheAudienceIsTheSubjectTheProviderIsAskedFor(): void {
		$provider = new stdClass();
		$locator  = $this->createMock(PortalProviderLocator::class);
		$locator->expects($this->once())->method('contributionOf')->with($provider, ['audience' => 'supplier'])->willReturn(null);

		(new AnonymousContributions($locator, $this->identityNormaliser(), $this->createMock(LoggerInterface::class)))->forAudience($provider, 'a', 'supplier');
	}//end testTheAudienceIsTheSubjectTheProviderIsAskedFor()


	/**
	 * Contributions whose provider answers one value, with a normaliser that changes nothing.
	 *
	 * @param mixed $answer The provider's answer.
	 *
	 * @return AnonymousContributions
	 */
	private function contributions(mixed $answer): AnonymousContributions {
		return new AnonymousContributions($this->locator($answer), $this->identityNormaliser(), $this->createMock(LoggerInterface::class));
	}//end contributions()


	/**
	 * A locator whose provider answers one value.
	 *
	 * @param mixed $answer The answer.
	 *
	 * @return PortalProviderLocator
	 */
	private function locator(mixed $answer): PortalProviderLocator {
		$locator = $this->createMock(PortalProviderLocator::class);
		$locator->method('contributionOf')->willReturn($answer);

		return $locator;
	}//end locator()


	/**
	 * A normaliser that returns what it is given.
	 *
	 * @return PortalManifestNormaliser
	 */
	private function identityNormaliser(): PortalManifestNormaliser {
		$normaliser = $this->createMock(PortalManifestNormaliser::class);
		$normaliser->method('normalise')->willReturnArgument(0);

		return $normaliser;
	}//end identityNormaliser()
}//end class
