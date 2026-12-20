<?php

/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\ExampleSite;

use OCA\Portaliq\Service\ExampleSite\ExampleSiteFingerprint;
use OCA\Portaliq\Service\ExampleSite\ExampleSiteInstallRun;
use OCA\Portaliq\Service\ExampleSite\ExampleSitePortalReloader;
use OCA\Portaliq\Service\ExampleSite\ExampleSiteShippedSettings;
use OCA\Portaliq\Service\ExampleSite\ExampleSiteStore;
use PHPUnit\Framework\TestCase;

/**
 * The portal half of a reload, on its own: what happens when there is
 * nothing to reload, no id to write to, or the store refuses the write.
 *
 * @covers \OCA\Portaliq\Service\ExampleSite\ExampleSitePortalReloader
 * @covers \OCA\Portaliq\Service\ExampleSite\ExampleSiteShippedSettings
 * @uses   \OCA\Portaliq\Service\ExampleSite\ExampleSiteInstallRun
 * @uses   \OCA\Portaliq\Service\ExampleSite\ExampleSiteFingerprint
 * @uses   \OCA\Portaliq\Service\ExampleSite\ExampleSiteStore
 * @uses   \OCA\Portaliq\Service\RowIdOf
 *
 * @spec openspec/changes/example-site-reload-portal-settings/specs/example-site/spec.md#requirement-a-reload-names-and-on-request-applies-the-portals-own-settings
 */
class ExampleSitePortalReloaderTest extends TestCase {
	/**
	 * The rows the store was asked to write.
	 *
	 * @var array<int, array<string, mixed>>
	 */
	private array $writes = [];

	public function testAPlainInstallLeavesThePortalToTheInstaller(): void {
		$run = $this->installRun(reload: false);

		$this->assertFalse($this->reloader(accepts: true)->reloaded(run: $run, stored: ['id' => 'p-1', 'slug' => 'demo']));
		$this->assertSame([], $this->writes);
	}//end testAPlainInstallLeavesThePortalToTheInstaller()

	public function testAStoredPortalWithoutAnIdIsLeftAlone(): void {
		$run = $this->installRun(reload: true);

		$this->assertTrue($this->reloader(accepts: true)->reloaded(run: $run, stored: ['slug' => 'demo']));
		$this->assertSame([], $this->writes);
		$this->assertSame([], $run->replaced);
		$this->assertSame([], $run->unrecorded);
	}//end testAStoredPortalWithoutAnIdIsLeftAlone()

	public function testARefusedReplaceIsNotReportedAsReplaced(): void {
		$run = $this->installRun(reload: true);
		$run->record['installed']['portal']['demo'] = (new ExampleSiteFingerprint())->fingerprintOf(written: ['slug' => 'demo', 'title' => 'Oud']);

		$this->reloader(accepts: false)->reloaded(run: $run, stored: ['id' => 'p-1', 'slug' => 'demo', 'title' => 'Oud']);

		$this->assertCount(1, $this->writes);
		$this->assertSame([], $run->replaced);
	}//end testARefusedReplaceIsNotReportedAsReplaced()

	public function testARefusedApplyIsReportedAsSkipped(): void {
		$run        = $this->installRun(reload: true);
		$run->apply = ['title'];

		$this->reloader(accepts: false)->reloaded(run: $run, stored: ['id' => 'p-1', 'slug' => 'demo', 'title' => 'Mijn titel']);

		$this->assertSame(['demo'], $run->unrecorded['portal']);
		$this->assertSame([], $run->portalSettings['applied']);
		$this->assertSame(['title'], $run->portalSettings['skipped']);
		$this->assertSame(['title', 'menu.onlyDeclared'], $run->portalSettings['differs']);
	}//end testARefusedApplyIsReportedAsSkipped()

	public function testANestedSettingIsTakenIntoAStoredValueThatIsNoObject(): void {
		$settings = new ExampleSiteShippedSettings(shipped: ['menu' => ['onlyDeclared' => true], 'domains' => ['a']], fingerprint: new ExampleSiteFingerprint());

		$outcome = $settings->applied(stored: ['menu' => 'oud'], paths: ['menu.onlyDeclared', 'menu.onlyDeclared.diep', 'domains']);

		$this->assertSame(['menu' => ['onlyDeclared' => true], 'domains' => ['a']], $outcome['row']);
		$this->assertSame(['menu.onlyDeclared', 'domains'], $outcome['applied']);
		$this->assertSame(['menu.onlyDeclared.diep'], $outcome['skipped']);
		$this->assertSame([], $settings->differing(stored: ['domains' => ['a'], 'menu' => ['onlyDeclared' => true]]));
		$this->assertSame(['domains'], $settings->differing(stored: ['domains' => ['b'], 'menu' => ['onlyDeclared' => true]]));
	}//end testANestedSettingIsTakenIntoAStoredValueThatIsNoObject()

	/**
	 * A run over a small declaration.
	 *
	 * @param bool $reload Whether the run reloads.
	 *
	 * @return ExampleSiteInstallRun
	 */
	private function installRun(bool $reload): ExampleSiteInstallRun {
		$run         = new ExampleSiteInstallRun(site: ['portal' => ['slug' => 'demo', 'title' => 'Nieuw', 'menu' => ['onlyDeclared' => true]]], record: []);
		$run->reload = $reload;

		return $run;
	}//end installRun()

	/**
	 * The reloader over a store that accepts or refuses every write.
	 *
	 * @param bool $accepts Whether writes succeed.
	 *
	 * @return ExampleSitePortalReloader
	 */
	private function reloader(bool $accepts): ExampleSitePortalReloader {
		$store = $this->getMockBuilder(ExampleSiteStore::class)
			->disableOriginalConstructor()
			->onlyMethods(['update'])
			->getMock();
		$store->method('update')->willReturnCallback(
			function (string $schema, string $id, array $row) use ($accepts): bool {
				$this->writes[] = $row;

				return $accepts;
			}
		);

		return new ExampleSitePortalReloader(store: $store, fingerprint: new ExampleSiteFingerprint());
	}//end reloader()
}//end class
