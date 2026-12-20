<?php

/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Controller;

use OCA\Portaliq\Controller\SiteReloadController;
use OCA\Portaliq\Kernel\Contracts\ExampleSiteCatalogueInterface;
use OCA\Portaliq\Kernel\Contracts\ExampleSiteInstallerInterface;
use OCA\Portaliq\Service\ExampleSite\ExampleSiteReloadMode;
use OCA\Portaliq\Service\ExampleSiteSetup;
use OCP\IRequest;
use PHPUnit\Framework\TestCase;

/**
 * @spec openspec/changes/example-site-reload/specs/example-site/spec.md#requirement-an-administrator-reloads-a-shipped-site-without-losing-edits
 */
class SiteReloadControllerTest extends TestCase {
	private ?ExampleSiteReloadMode $mode = null;

	private bool $available = true;

	public function testAReloadAnswersWhatWasReplacedAndWhatWasKept(): void {
		$response = $this->controller()->reload(portal: 'mijn-conduction');

		$this->assertSame(200, $response->getStatus());
		$data = $response->getData();
		$this->assertTrue($data['success']);
		$this->assertSame('reloaded', $data['status']);
		$this->assertSame('mijn-conduction', $data['site']);
		$this->assertSame(['page' => ['/']], $data['replaced']);
		$this->assertSame(['page' => ['/contact']], $data['edited']);
		$this->assertFalse($this->mode->replacesUnrecorded);
	}//end testAReloadAnswersWhatWasReplacedAndWhatWasKept()

	public function testReplacingUnrecordedObjectsIsAskedForExplicitly(): void {
		$this->controller()->reload(portal: 'mijn-conduction', unrecorded: 'replace');

		$this->assertTrue($this->mode->replacesUnrecorded);
	}//end testReplacingUnrecordedObjectsIsAskedForExplicitly()

	public function testAnUnknownChoiceIsRefused(): void {
		$response = $this->controller()->reload(portal: 'mijn-conduction', unrecorded: 'yes');

		$this->assertSame(400, $response->getStatus());
		$this->assertNull($this->mode);
	}//end testAnUnknownChoiceIsRefused()

	public function testTheApplyListReachesTheReload(): void {
		$response = $this->controller()->reload(portal: 'mijn-conduction', apply: ['closed', 'residentMenu.onlyDeclared', 'closed']);

		$this->assertSame(200, $response->getStatus());
		$this->assertSame(['closed', 'residentMenu.onlyDeclared'], $this->mode->apply);
	}//end testTheApplyListReachesTheReload()

	public function testAnApplyListThatIsNoListOfPathsIsRefused(): void {
		foreach (['closed', ['closed' => true], ['../closed'], [1]] as $apply) {
			$this->mode = null;
			$response   = $this->controller()->reload(portal: 'mijn-conduction', apply: $apply);

			$this->assertSame(400, $response->getStatus());
			$this->assertNull($this->mode);
		}
	}//end testAnApplyListThatIsNoListOfPathsIsRefused()

	public function testAPortalNoShippedSiteDefinesIsNotFound(): void {
		$response = $this->controller()->reload(portal: 'elders');

		$this->assertSame(404, $response->getStatus());
		$this->assertNull($this->mode);
	}//end testAPortalNoShippedSiteDefinesIsNotFound()

	public function testWithoutOpenRegisterNothingIsReloaded(): void {
		$this->available = false;

		$this->assertSame(503, $this->controller()->reload(portal: 'mijn-conduction')->getStatus());
	}//end testWithoutOpenRegisterNothingIsReloaded()

	private function controller(): SiteReloadController {
		$catalogue = $this->createMock(ExampleSiteCatalogueInterface::class);
		$catalogue->method('ids')->willReturn(['zuiddrecht', 'mijn-conduction']);
		$catalogue->method('byId')->willReturnCallback(
			static fn (string $id): array => ['id' => $id, 'portal' => ['slug' => $id]]
		);

		$installer = $this->createMock(ExampleSiteInstallerInterface::class);
		$installer->method('install')->willReturnCallback(
			function (array $site, ?ExampleSiteReloadMode $mode = null): array {
				$this->mode = $mode;

				return [
					'available'  => $this->available,
					'ok'         => true,
					'replaced'   => ['page' => ['/']],
					'edited'     => ['page' => ['/contact']],
					'unrecorded' => [],
				];
			}
		);

		return new SiteReloadController($this->createMock(IRequest::class), new ExampleSiteSetup($catalogue, $installer));
	}//end controller()
}//end class
