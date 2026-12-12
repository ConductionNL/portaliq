<?php

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Contribution;

use OCA\Portaliq\Contribution\ContributionPageOutline;
use OCA\Portaliq\Contribution\PortalManifestNormaliser;
use OCA\Portaliq\Contribution\PortalProviderLocator;
use OCP\App\IAppManager;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use RuntimeException;

/**
 * A Mijn page's outline for its editor: the blocks and the collection names,
 * asked per served audience without a resident (mijn-pages-on-grid task 6).
 *
 * @spec openspec/changes/archive/2026-12-10-mijn-pages-on-grid/tasks.md#task-6
 */
class ContributionPageOutlineTest extends TestCase {

	/**
	 * The subjects the provider was asked for.
	 *
	 * @var array<int, array<string, mixed>>
	 */
	private array $asked = [];

	/**
	 * An outline over a provider answering per audience.
	 *
	 * @param array<string, array<string, mixed>|null> $byAudience The contribution per audience.
	 * @param array<int, string>                       $installed  The installed apps.
	 * @param bool                                     $fails      Whether the provider throws.
	 *
	 * @return ContributionPageOutline The outline.
	 */
	private function outline(array $byAudience, array $installed = ['dossiq'], bool $fails = false): ContributionPageOutline {
		$provider = new class(array_keys($byAudience)) {
			/**
			 * @param array<int, string> $audiences The audiences served.
			 */
			public function __construct(private array $audiences) {
			}

			/** @return array<int, string> */
			public function getAudiences(): array {
				return $this->audiences;
			}

			/**
			 * @param array<string, mixed> $subject The subject.
			 * @return array<string, mixed>
			 */
			public function getContribution(array $subject): array {
				return [];
			}
		};

		$locator = $this->getMockBuilder(PortalProviderLocator::class)->disableOriginalConstructor()->onlyMethods(['locate', 'contributionOf'])->getMock();
		$locator->method('locate')->willReturn($provider);
		$locator->method('contributionOf')->willReturnCallback(function (object $p, array $subject) use ($byAudience, $fails) {
			$this->asked[] = $subject;
			if ($fails === true) {
				throw new RuntimeException('provider down');
			}

			return $byAudience[$subject['audience']] ?? null;
		});

		$normaliser = $this->createMock(PortalManifestNormaliser::class);
		$normaliser->method('normalise')->willReturnArgument(0);

		$apps = $this->createMock(IAppManager::class);
		$apps->method('getInstalledApps')->willReturn($installed);

		return new ContributionPageOutline($apps, $locator, $this->createMock(LoggerInterface::class), $normaliser);
	}//end outline()

	/**
	 * The page and the collections' names, found in the audience that holds it,
	 * asked with no subject but the audience; nothing a collection reads from.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/archive/2026-12-10-mijn-pages-on-grid/tasks.md#task-6
	 */
	public function testThePageAndTheCollectionNames(): void {
		$page = ['id' => 'zaken', 'blocks' => [['type' => 'cases', 'collection' => 'cases'], ['type' => 'steps', 'collection' => 'cases']]];
		$found = $this->outline([
			'resident' => ['pages' => [['id' => 'start', 'blocks' => []]], 'collections' => []],
			'business' => [
				'pages' => [$page],
				'collections' => [['id' => 'cases', 'label' => 'Mijn zaken', 'register' => 'dossiq', 'schema' => 'case', 'scope' => 'bsn'], ['label' => 'no id']],
			],
		])->outline('dossiq', 'zaken');

		$this->assertSame(['page' => $page, 'collections' => [['id' => 'cases', 'label' => 'Mijn zaken']]], $found);
		$this->assertSame([['audience' => 'resident'], ['audience' => 'business']], $this->asked);
	}//end testThePageAndTheCollectionNames()

	/**
	 * No outline for an app that is not installed, an unknown page, or a
	 * provider that fails.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/archive/2026-12-10-mijn-pages-on-grid/tasks.md#task-6
	 */
	public function testNothingForAnUnknownAppOrPage(): void {
		$contribution = ['resident' => ['pages' => [['id' => 'zaken', 'blocks' => []]], 'collections' => []]];

		$this->assertNull($this->outline($contribution, installed: ['shillinq'])->outline('dossiq', 'zaken'));
		$this->assertNull($this->outline($contribution)->outline('dossiq', 'facturen'));
		$this->assertNull($this->outline($contribution)->outline('dossiq', ''));
		$this->assertNull($this->outline($contribution, fails: true)->outline('dossiq', 'zaken'));
	}//end testNothingForAnUnknownAppOrPage()

	public function testNothingWithoutAProviderOrAContributionThatIsNoObject(): void {
		$this->assertNull($this->outline(['resident' => null])->outline('dossiq', 'zaken'));
		$this->assertSame([['audience' => 'resident']], $this->asked, 'the audience was asked and answered nothing usable');

		$locator = $this->getMockBuilder(PortalProviderLocator::class)->disableOriginalConstructor()->onlyMethods(['locate', 'contributionOf'])->getMock();
		$locator->method('locate')->willReturn(null);
		$locator->expects($this->never())->method('contributionOf');
		$apps = $this->createMock(IAppManager::class);
		$apps->method('getInstalledApps')->willReturn(['dossiq']);
		$outline = new ContributionPageOutline($apps, $locator, $this->createMock(LoggerInterface::class), $this->createMock(PortalManifestNormaliser::class));

		$this->assertNull($outline->outline('dossiq', 'zaken'));
	}//end testNothingWithoutAProviderOrAContributionThatIsNoObject()
}//end class
