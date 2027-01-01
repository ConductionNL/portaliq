<?php

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\ExampleSite;

use OCA\Portaliq\Kernel\Contracts\ExampleSiteCatalogueInterface;
use OCA\Portaliq\Kernel\Contracts\ExampleSiteInstallerInterface;
use OCA\Portaliq\Kernel\Contracts\ExampleSiteRemoverInterface;
use OCA\Portaliq\Service\ExampleSite\ExampleSiteSeedHook;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * The example set's seed hook installs and removes the shipped example site.
 *
 * @spec openspec/changes/archive/2026-12-26-example-site-seed-hook/specs/example-site/spec.md#requirement-the-example-set-installs-the-example-site
 */
#[CoversClass(ExampleSiteSeedHook::class)]
class ExampleSiteSeedHookTest extends TestCase {

	/**
	 * A hook over a catalogue that knows zuiddrecht and an installer answering $report.
	 *
	 * @param array<string, mixed>             $report  What the installer answers.
	 * @param ExampleSiteRemoverInterface|null $remover The remover, or a stub.
	 *
	 * @return ExampleSiteSeedHook
	 */
	private function hook(array $report, ?ExampleSiteRemoverInterface $remover=null): ExampleSiteSeedHook {
		$catalogue = $this->createStub(ExampleSiteCatalogueInterface::class);
		$catalogue->method('byId')->willReturnCallback(
			static fn (string $id): ?array => $id === 'zuiddrecht' ? ['portal' => ['slug' => 'zuiddrecht']] : null
		);
		$installer = $this->createStub(ExampleSiteInstallerInterface::class);
		$installer->method('install')->willReturn($report);

		return new ExampleSiteSeedHook(
			catalogue: $catalogue,
			installer: $installer,
			remover: ($remover ?? $this->createStub(ExampleSiteRemoverInterface::class))
		);
	}

	public function testApplyRecordsTheSiteWhenTheInstallCreatedRows(): void {
		$made = $this->hook(['ok' => true, 'portal' => 'zuiddrecht', 'types' => ['portal' => ['created' => 1], 'page' => ['created' => 40]]])
			->apply('zuiddrecht', ['accounts' => []]);

		self::assertSame(['site' => 'zuiddrecht', 'portal' => 'zuiddrecht'], $made);
	}

	public function testApplyRecordsNothingWhenEverythingWasAlreadyThere(): void {
		$made = $this->hook(['ok' => true, 'portal' => 'zuiddrecht', 'types' => ['portal' => ['created' => 0], 'page' => ['created' => 0]]])
			->apply('zuiddrecht');

		self::assertSame([], $made);
	}

	public function testApplyRefusesAnUnknownSite(): void {
		$this->expectException(RuntimeException::class);
		$this->expectExceptionMessage('No example site "nergens"');

		$this->hook(['ok' => true, 'portal' => '', 'types' => []])->apply('nergens');
	}

	public function testApplyFailsWhenTheInstallIsIncomplete(): void {
		$this->expectException(RuntimeException::class);
		$this->expectExceptionMessage('OpenRegister refused');

		$this->hook(['ok' => false, 'refusal' => 'OpenRegister refused', 'portal' => 'zuiddrecht', 'types' => []])->apply('zuiddrecht');
	}

	public function testRevertRemovesTheRecordedSite(): void {
		$remover = $this->createMock(ExampleSiteRemoverInterface::class);
		$remover->expects(self::once())->method('remove')->with('zuiddrecht', 'zuiddrecht')->willReturn([]);

		$this->hook(['ok' => true, 'portal' => 'zuiddrecht', 'types' => []], $remover)
			->revert('zuiddrecht', ['site' => 'zuiddrecht', 'portal' => 'zuiddrecht']);
	}
}
