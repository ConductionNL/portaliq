<?php

/**
 * Unit test for ThemeOverviewController.
 *
 * SPDX-License-Identifier: EUPL-1.2
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 *
 * @category  Test
 * @package   OCA\Portaliq
 * @author    Conduction <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 * @link      https://portaliq.conduction.nl
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Controller;

use OCA\Portaliq\Controller\ThemeOverviewController;
use OCA\Portaliq\Kernel\Contracts\PortalThemeOverviewInterface;
use OCP\IRequest;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * The Themes page answers the overview's rows as they are.
 */
#[CoversClass(ThemeOverviewController::class)]
class ThemeOverviewControllerTest extends TestCase {

	/**
	 * The overview's rows are the response body.
	 *
	 * @return void
	 */
	public function testThePortalsAreTheOverviewRows(): void {
		$rows = ['portals' => [['slug' => 'gemeente', 'poor' => true]], 'poorCount' => 1];
		$overview = $this->createMock(PortalThemeOverviewInterface::class);
		$overview->expects($this->once())->method('rows')->willReturn($rows);

		$response = (new ThemeOverviewController(request: $this->createStub(IRequest::class), overview: $overview))->portals();

		$this->assertSame(200, $response->getStatus());
		$this->assertSame($rows, $response->getData());
	}//end testThePortalsAreTheOverviewRows()
}//end class
