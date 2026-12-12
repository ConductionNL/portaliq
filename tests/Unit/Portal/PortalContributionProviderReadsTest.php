<?php

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Portal;

use OCA\Portaliq\Portal\ContributionReadGeneration;
use OCA\Portaliq\Portal\PortalContributionProvider;
use OCA\Portaliq\Service\PortalObjectReader;
use OCP\Security\ISecureRandom;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * The provider reads its active pages and forms once until the next object
 * write, however often one aggregate asks it.
 *
 * @spec openspec/specs/portal-page-provisioning/spec.md#requirement-an-app-must-be-able-to-provision-a-portal-page-as-data
 */
class PortalContributionProviderReadsTest extends TestCase {

	/**
	 * The page rows the reader answers.
	 *
	 * @var array<int, array<string, mixed>>
	 */
	private array $pages = [];

	/**
	 * How often each schema was read.
	 *
	 * @var array<string, int>
	 */
	private array $readsBySchema = [];

	/**
	 * Repeated questions in one request read each schema once.
	 *
	 * @return void
	 */
	public function testRepeatedQuestionsReadEachSchemaOnce(): void {
		$provider = $this->provider();
		$provider->getAudiences();
		$provider->getAudiences();
		$provider->getContribution(subject: ['audience' => 'citizen']);
		$provider->getContribution(subject: ['audience' => 'supplier']);

		$this->assertSame(['portalPage' => 1, 'form' => 1], $this->readsBySchema);
	}//end testRepeatedQuestionsReadEachSchemaOnce()

	/**
	 * An object write in between makes the next question read again and see the write.
	 *
	 * @return void
	 */
	public function testAWriteMakesTheNextQuestionReadAgain(): void {
		$provider = $this->provider();
		$this->assertSame(['citizen'], $provider->getAudiences());

		$this->pages[] = ['id' => 2, 'audience' => 'supplier', 'status' => 'active'];
		(new ContributionReadGeneration())->advance();

		$this->assertSame(['citizen', 'supplier'], $provider->getAudiences());
		$this->assertSame(['portalPage' => 2, 'form' => 2], $this->readsBySchema);
	}//end testAWriteMakesTheNextQuestionReadAgain()

	/**
	 * A provider with a counting reader holding one citizen page and no form.
	 *
	 * @return PortalContributionProvider
	 */
	private function provider(): PortalContributionProvider {
		$this->pages         = [['id' => 1, 'audience' => 'citizen', 'status' => 'active']];
		$this->readsBySchema = [];

		$reader = $this->createMock(PortalObjectReader::class);
		$reader->method('readCollection')->willReturnCallback(
			function (string $register, string $schema): array {
				$this->readsBySchema[$schema] = (($this->readsBySchema[$schema] ?? 0) + 1);
				if ($schema === 'portalPage') {
					return $this->pages;
				}

				return [];
			}
		);
		$random = $this->createMock(ISecureRandom::class);
		$random->method('generate')->willReturn('deadbeefdeadbeefdeadbeefdeadbeef');

		return new PortalContributionProvider($reader, $random, $this->createMock(LoggerInterface::class));
	}//end provider()
}//end class
