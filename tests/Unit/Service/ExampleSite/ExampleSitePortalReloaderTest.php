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
 * @uses   \OCA\Portaliq\Service\ExampleSite\ExampleSitePortalWiring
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

	/**
	 * The ids the store was asked to write to.
	 *
	 * @var array<int, string>
	 */
	private array $ids = [];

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
		$this->assertSame(['title', 'menu.onlyDeclared'], $run->portalSettings['kept']);
	}//end testARefusedApplyIsReportedAsSkipped()

	public function testTextsMergePerLanguageOnAReplace(): void {
		$shipped = ['slug' => 'demo', 'texts' => ['nl' => ['Inbox' => 'Berichten', 'Back' => 'Terug']]];
		$run     = new ExampleSiteInstallRun(site: ['portal' => $shipped], record: []);
		$run->reload = true;
		$run->record['installed']['portal']['demo'] = (new ExampleSiteFingerprint())->fingerprintOf(
			written: ['slug' => 'demo', 'texts' => ['nl' => ['Inbox' => 'Postvak', 'Own' => 'Eigen'], 'en' => ['Inbox' => 'Inbox']]]
		);
		$stored = ['id' => 'p-1', 'slug' => 'demo', 'texts' => ['nl' => ['Inbox' => 'Postvak', 'Own' => 'Eigen'], 'en' => ['Inbox' => 'Inbox']]];

		$this->reloader(accepts: true)->reloaded(run: $run, stored: $stored);

		$this->assertSame(['demo'], $run->replaced['portal']);
		$this->assertSame(
			['nl' => ['Inbox' => 'Berichten', 'Own' => 'Eigen', 'Back' => 'Terug'], 'en' => ['Inbox' => 'Inbox']],
			$this->writes[0]['texts']
		);
		$this->assertSame(['texts.nl'], $run->portalSettings['applied']);

		// The merged portal matches the fingerprint written with it: nothing to do the next time.
		$again         = new ExampleSiteInstallRun(site: ['portal' => $shipped], record: $run->record);
		$again->reload = true;
		$this->reloader(accepts: true)->reloaded(run: $again, stored: ['id' => 'p-1'] + $this->writes[0]);
		$this->assertSame(['demo'], $again->replaced['portal']);
		$this->assertSame([], $again->portalSettings['differs']);
	}//end testTextsMergePerLanguageOnAReplace()

	public function testAppliedTextsKeepTheStoredExtraWords(): void {
		$run        = new ExampleSiteInstallRun(site: ['portal' => ['slug' => 'demo', 'title' => 'Nieuw', 'texts' => ['nl' => ['Inbox' => 'Berichten']]]], record: []);
		$run->reload = true;
		$run->apply  = ['texts'];
		$stored      = ['id' => 'p-1', 'slug' => 'demo', 'title' => 'Eigen', 'texts' => ['nl' => ['Own' => 'Eigen']]];

		$this->reloader(accepts: true)->reloaded(run: $run, stored: $stored);

		$this->assertSame(['nl' => ['Own' => 'Eigen', 'Inbox' => 'Berichten']], $this->writes[0]['texts']);
		$this->assertSame('Eigen', $this->writes[0]['title']);
		$this->assertSame(['title', 'texts.nl'], $run->portalSettings['differs']);
		$this->assertSame(['texts'], $run->portalSettings['applied']);
		$this->assertSame(['title'], $run->portalSettings['kept']);
	}//end testAppliedTextsKeepTheStoredExtraWords()

	public function testStoredExtraWordsAloneDoNotDiffer(): void {
		$settings = new ExampleSiteShippedSettings(shipped: ['texts' => ['nl' => ['Inbox' => 'Berichten']]], fingerprint: new ExampleSiteFingerprint());

		$this->assertSame([], $settings->differing(stored: ['texts' => ['nl' => ['Inbox' => 'Berichten', 'Own' => 'Eigen']]]));
		$this->assertSame(['texts.nl'], $settings->differing(stored: ['texts' => ['nl' => ['Own' => 'Eigen']]]));
	}//end testStoredExtraWordsAloneDoNotDiffer()

	public function testAnObjectKeyedByFreeTextIsOneSetting(): void {
		$settings = new ExampleSiteShippedSettings(
			shipped: ['tokens' => ['--nl-button-radius' => '4px'], 'pageHeads' => ['/' => ['title' => 'Start']], 'menu' => ['onlyDeclared' => true]],
			fingerprint: new ExampleSiteFingerprint()
		);

		$this->assertSame(['tokens', 'pageHeads', 'menu.onlyDeclared'], $settings->paths());
		$this->assertSame(['tokens', 'pageHeads'], $settings->differing(stored: ['tokens' => [], 'menu' => ['onlyDeclared' => true]]));
	}//end testAnObjectKeyedByFreeTextIsOneSetting()

	public function testAFingerprintThatHeldTheWiringStillMatches(): void {
		$shipped      = ['slug' => 'demo', 'title' => 'Nieuw', 'domains' => ['a.example']];
		$run          = new ExampleSiteInstallRun(site: ['portal' => $shipped], record: []);
		$run->reload  = true;
		$run->record['installed']['portal']['demo'] = (new ExampleSiteFingerprint())->fingerprintOf(written: ['slug' => 'demo', 'title' => 'Oud', 'domains' => ['a.example']]);

		$this->reloader(accepts: true)->reloaded(run: $run, stored: ['id' => 'p-1', 'slug' => 'demo', 'title' => 'Oud', 'domains' => ['a.example']]);

		$this->assertSame(['demo'], $run->replaced['portal']);
		$this->assertSame('Nieuw', $this->writes[0]['title']);
		$this->assertSame(['fields' => ['slug', 'title']], array_intersect_key($run->record['installed']['portal']['demo'], ['fields' => true]));
	}//end testAFingerprintThatHeldTheWiringStillMatches()

	public function testARefusedReplaceKeepsWhatDiffers(): void {
		$run = $this->installRun(reload: true);
		$run->record['installed']['portal']['demo'] = (new ExampleSiteFingerprint())->fingerprintOf(written: ['slug' => 'demo', 'title' => 'Oud', 'menu' => null]);

		$this->reloader(accepts: false)->reloaded(run: $run, stored: ['id' => 'p-1', 'slug' => 'demo', 'title' => 'Oud']);

		$this->assertSame([], $run->portalSettings['applied']);
		$this->assertSame(['title', 'menu.onlyDeclared'], $run->portalSettings['kept']);
	}//end testARefusedReplaceKeepsWhatDiffers()

	public function testAReplaceWritesThePortalInPlace(): void {
		$run = $this->installRun(reload: true);
		$run->site['portal']['slug'] = 'ander';
		$run->site['portal']['id']   = 'p-nieuw';
		$run->replaceUnrecorded      = true;

		$this->reloader(accepts: true)->reloaded(run: $run, stored: ['id' => 'p-1', 'uuid' => 'p-1', 'slug' => 'demo', 'title' => 'Oud']);

		$this->assertCount(1, $this->writes);
		$this->assertSame('p-1', $this->writes[0]['id']);
		$this->assertSame('p-1', $this->writes[0]['uuid']);
		$this->assertSame('demo', $this->writes[0]['slug']);
		$this->assertSame('Nieuw', $this->writes[0]['title']);
		$this->assertSame(['p-1'], $this->ids);
		$this->assertArrayNotHasKey('error', $run->portalSettings);
	}//end testAReplaceWritesThePortalInPlace()

	public function testAnAppliedSettingKeepsThePortalsIdentity(): void {
		$run        = $this->installRun(reload: true);
		$run->apply = ['slug', 'title'];
		$run->site['portal']['slug'] = 'ander';

		$this->reloader(accepts: true)->reloaded(run: $run, stored: ['id' => 'p-1', 'slug' => 'demo', 'title' => 'Mijn titel']);

		$this->assertSame('demo', $this->writes[0]['slug']);
		$this->assertSame('Nieuw', $this->writes[0]['title']);
		$this->assertSame(['p-1'], $this->ids);
	}//end testAnAppliedSettingKeepsThePortalsIdentity()

	public function testAStorageErrorIsReportedAsAnError(): void {
		$run = $this->installRun(reload: true);
		$run->replaceUnrecorded = true;

		$this->reloader(accepts: false)->reloaded(run: $run, stored: ['id' => 'p-1', 'slug' => 'demo', 'title' => 'Oud']);

		$this->assertSame(ExampleSitePortalReloader::STORAGE_ERROR, $run->portalSettings['error']);
		$this->assertSame([], $run->portalSettings['applied']);

		$kept        = $this->installRun(reload: true);
		$kept->apply = ['title'];
		$this->reloader(accepts: false)->reloaded(run: $kept, stored: ['id' => 'p-1', 'slug' => 'demo', 'title' => 'Mijn titel']);

		$this->assertSame(ExampleSitePortalReloader::STORAGE_ERROR, $kept->portalSettings['error']);
	}//end testAStorageErrorIsReportedAsAnError()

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
				$this->ids[]    = $id;

				return $accepts;
			}
		);

		return new ExampleSitePortalReloader(store: $store, fingerprint: new ExampleSiteFingerprint());
	}//end reloader()
}//end class
