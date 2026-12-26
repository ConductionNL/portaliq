<?php

/**
 * The setup wizard offers and loads portaliq's example sets and example sites.
 *
 * SPDX-License-Identifier: EUPL-1.2
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 *
 * @spec openspec/specs/first-time-setup/spec.md
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Controller;

use OCA\Portaliq\Controller\SetupController;
use OCA\Portaliq\Kernel\Contracts\DemoDataServiceInterface;
use OCA\Portaliq\Kernel\Contracts\ExampleSetLoaderInterface;
use OCA\Portaliq\Kernel\Contracts\ExampleSiteCatalogueInterface;
use OCA\Portaliq\Kernel\Contracts\ExampleSiteInstallerInterface;
use OCP\IAppConfig;
use OCP\IRequest;
use PHPUnit\Framework\TestCase;
use OCA\Portaliq\Service\ExampleSiteSetup;
use Psr\Log\NullLogger;

class SetupControllerExampleDataTest extends TestCase {

	private array $written = [];

	private DemoDataServiceInterface $demo;

	private ExampleSetLoaderInterface $sets;

	private ExampleSiteCatalogueInterface $sites;

	private ExampleSiteInstallerInterface $siteInstaller;

	protected function setUp(): void {
		$this->written = [];
		$this->demo    = $this->createMock(DemoDataServiceInterface::class);
		$this->demo->method('listChoices')->willReturn([['id' => 'none'], ['id' => 'demo']]);
		$this->sets = $this->createMock(ExampleSetLoaderInterface::class);
		$this->sets->method('listChoices')->willReturn([['id' => 'zuiddrecht', 'label' => 'Zuiddrecht', 'description' => '', 'objectCount' => 3, 'icon' => 'DatabaseOutline']]);
		$this->sets->method('isKnown')->willReturnCallback(static fn (string $set): bool => $set === 'zuiddrecht');
		$this->sites = $this->createMock(ExampleSiteCatalogueInterface::class);
		$this->sites->method('ids')->willReturn(['zuiddrecht']);
		$this->sites->method('byId')->willReturnCallback(
			static fn (string $id): ?array => ($id === 'zuiddrecht' ? ['id' => 'zuiddrecht', 'name' => 'Mijn Zuiddrecht', 'description' => 'A portal.'] : null)
		);
		$this->siteInstaller = $this->createMock(ExampleSiteInstallerInterface::class);
	}

	private function controller(array $params): SetupController {
		$config = $this->createMock(IAppConfig::class);
		$config->method('getValueString')->willReturn('');
		$config->method('setValueString')->willReturnCallback(
			function (string $app, string $key, string $value): bool {
				$this->written[$key] = $value;
				return true;
			}
		);
		$request = $this->createMock(IRequest::class);
		$request->method('getParams')->willReturn($params);
		$request->method('getParam')->willReturnCallback(static fn (string $key, $default = null) => ($params[$key] ?? $default));

		return new SetupController(
			request: $request,
			appConfig: $config,
			logger: new NullLogger(),
			demoDataService: $this->demo,
			exampleSets: $this->sets,
			sites: new ExampleSiteSetup($this->sites, $this->siteInstaller),
		);
	}

	public function testOffersSetsThenSitesWithAPrefixSoTheyCannotCollide(): void {
		$ids = array_column($this->controller([])->status()->getData()['datasets'], 'id');
		$this->assertSame(['none', 'demo', 'zuiddrecht', 'site:zuiddrecht'], $ids);
	}

	public function testLoadsAnExampleSet(): void {
		$this->sets->expects($this->once())->method('load')->with('zuiddrecht')->willReturn(
			['success' => true, 'message' => 'Example set "zuiddrecht" loaded.', 'passwords' => [], 'refusals' => []]
		);
		$this->siteInstaller->expects($this->never())->method('install');

		$data = $this->controller(['dataset' => 'zuiddrecht'])->runAction(actionId: 'load-demo-data')->getData();

		$this->assertTrue($data['success']);
		$this->assertSame('zuiddrecht', $this->written['demo_dataset']);
	}

	public function testInstallsAnExampleSite(): void {
		$this->sets->expects($this->never())->method('load');
		$this->siteInstaller->expects($this->once())->method('install')->willReturn(['available' => true, 'ok' => true]);

		$data = $this->controller(['dataset' => 'site:zuiddrecht'])->runAction(actionId: 'load-demo-data')->getData();

		$this->assertTrue($data['success']);
		$this->assertSame('site:zuiddrecht', $this->written['demo_dataset']);
	}

	/**
	 * Without OpenRegister nothing is written and the pick is not recorded.
	 *
	 * @spec openspec/specs/first-time-setup/spec.md#scenario-openregister-is-missing
	 */
	public function testASiteWithoutOpenRegisterRecordsNothing(): void {
		$this->siteInstaller->method('install')->willReturn(['available' => false]);

		$data = $this->controller(['dataset' => 'site:zuiddrecht'])->runAction(actionId: 'load-demo-data')->getData();

		$this->assertFalse($data['success']);
		$this->assertSame([], $this->written);
	}

	public function testARefusedSetRecordsNothing(): void {
		$this->sets->method('load')->willReturn(['success' => false, 'message' => 'refused', 'passwords' => [], 'refusals' => ['x']]);

		$data = $this->controller(['dataset' => 'zuiddrecht'])->runAction(actionId: 'load-demo-data')->getData();

		$this->assertFalse($data['success']);
		$this->assertSame([], $this->written);
	}

	public function testNewAccountPasswordsAreShownOnceInTheMessage(): void {
		$this->sets->method('load')->willReturn(
			['success' => true, 'message' => 'Example set "zuiddrecht" loaded.', 'passwords' => ['anna' => 'pw-1', 'bram' => 'pw-2'], 'refusals' => []]
		);

		$response = $this->controller(['dataset' => 'zuiddrecht'])->runAction(actionId: 'load-demo-data');
		$data     = $response->getData();

		$this->assertTrue($data['success']);
		$this->assertSame('Example set "zuiddrecht" loaded. New accounts, shown only now: anna: pw-1, bram: pw-2.', $data['message']);
		$this->assertSame(['anna' => 'pw-1', 'bram' => 'pw-2'], $data['passwords']);
	}

	public function testASiteThatDidNotAllArriveSaysSoAndIsStillRecorded(): void {
		$this->siteInstaller->method('install')->willReturn(['available' => true, 'ok' => false]);

		$data = $this->controller(['dataset' => 'site:zuiddrecht'])->runAction(actionId: 'load-demo-data')->getData();

		$this->assertStringContainsString('installed, but not everything arrived', $data['message']);
		$this->assertStringContainsString('occ portaliq:example-site:install zuiddrecht', $data['message']);
		$this->assertSame('site:zuiddrecht', $this->written['demo_dataset']);
	}
}
