<?php

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\ExampleSite;

use OCA\Portaliq\Kernel\Contracts\ExampleSiteCatalogueInterface;
use OCA\Portaliq\Kernel\Contracts\ExampleSiteInstallerInterface;
use OCA\Portaliq\Kernel\Contracts\ExampleSiteRemoverInterface;
use OCA\Portaliq\Service\ExampleSite\ExampleSiteReloadMode;
use OCA\Portaliq\Service\ExampleSite\ExampleSiteSeedHook;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * The example set's seed hook installs and removes the shipped example site.
 *
 * @spec openspec/changes/archive/2026-12-26-example-site-seed-hook/specs/example-site/spec.md#requirement-the-example-set-installs-the-example-site
 */
#[CoversClass(ExampleSiteSeedHook::class)]
#[UsesClass(ExampleSiteReloadMode::class)]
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

	/**
	 * A hook whose installer records the reload mode it was asked to install with.
	 *
	 * @param array<string, mixed> $options The options the run passes to apply.
	 *
	 * @return ExampleSiteReloadMode|null The mode the installer got.
	 */
	private function modeGivenTo(array $options): ?ExampleSiteReloadMode {
		$given     = null;
		$catalogue = $this->createStub(ExampleSiteCatalogueInterface::class);
		$catalogue->method('byId')->willReturn(['portal' => ['slug' => 'zuiddrecht']]);
		$installer = $this->createStub(ExampleSiteInstallerInterface::class);
		$installer->method('install')->willReturnCallback(
			static function (array $site, ?ExampleSiteReloadMode $mode=null) use (&$given): array {
				$given = $mode;

				return ['ok' => true, 'portal' => 'zuiddrecht', 'types' => ['portal' => ['created' => 0]]];
			}
		);

		(new ExampleSiteSeedHook(catalogue: $catalogue, installer: $installer, remover: $this->createStub(ExampleSiteRemoverInterface::class)))
			->apply('zuiddrecht', $options);

		return $given;
	}

	public function testARunReloadsTheSiteAndKeepsObjectsWithNoFingerprintByDefault(): void {
		$mode = $this->modeGivenTo(['accounts' => []]);

		self::assertInstanceOf(ExampleSiteReloadMode::class, $mode);
		self::assertFalse($mode->replacesUnrecorded);
	}

	public function testTheSeedOptionsCanReplaceObjectsWithNoFingerprint(): void {
		$mode = $this->modeGivenTo(['replaceUnrecorded' => true]);

		self::assertInstanceOf(ExampleSiteReloadMode::class, $mode);
		self::assertTrue($mode->replacesUnrecorded);
	}

	public function testOnlyAnExactTrueReplacesObjectsWithNoFingerprint(): void {
		$mode = $this->modeGivenTo(['replaceUnrecorded' => 'yes']);

		self::assertInstanceOf(ExampleSiteReloadMode::class, $mode);
		self::assertFalse($mode->replacesUnrecorded);
	}

	public function testAReloadThatOnlyReplacedObjectsRecordsNothingNew(): void {
		$made = $this->hook(['ok' => true, 'portal' => 'zuiddrecht', 'types' => ['page' => ['created' => 0]], 'replaced' => ['news' => ['a']]])
			->apply('zuiddrecht');

		self::assertSame([], $made);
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
