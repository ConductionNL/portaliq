<?php

/**
 * Unit tests for CmsRowShapes: each method answers what the shape class behind it answers.
 *
 * @category Tests
 * @package  OCA\Portaliq\Tests\Unit\Service
 * @author   Conduction B.V. <info@conduction.nl>
 * @license  EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 * @link     https://github.com/ConductionNL/portaliq
 *
 * @spec exclude Delegating facade over the row shapes, no functional requirement of its own.
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service;

use OCA\Portaliq\Service\Cms\PortalHelp;
use OCA\Portaliq\Service\Cms\PortalShell;
use OCA\Portaliq\Service\CmsMenuShape;
use OCA\Portaliq\Service\CmsPageLayout;
use OCA\Portaliq\Service\CmsRowShapes;
use PHPUnit\Framework\TestCase;

/**
 * The facade the CMS read uses for its row shapes.
 */
class CmsRowShapesTest extends TestCase {

	/**
	 * A menu row is shaped like CmsMenuShape shapes it.
	 *
	 * @return void
	 */
	public function testMenuDelegatesToTheMenuShape(): void {
		$row = ['label' => 'Home', 'page' => 'home', 'order' => 1];

		$this->assertSame((new CmsMenuShape())->shape($row), (new CmsRowShapes())->menu($row));
	}

	/**
	 * The layout keys of a page body are those CmsPageLayout keeps.
	 *
	 * @return void
	 */
	public function testLayoutKeysDelegateToThePageLayout(): void {
		$body = ['layout' => 'wide', 'blocks' => []];

		$this->assertSame((new CmsPageLayout())->keys($body), (new CmsRowShapes())->layoutKeys($body));
	}

	/**
	 * Help text is read like PortalHelp reads it, and is always text.
	 *
	 * @return void
	 */
	public function testHelpTextDelegatesToPortalHelp(): void {
		$shapes = new CmsRowShapes();

		foreach (['Some help', ['nl' => 'Hulp', 'en' => 'Help'], 5, null] as $value) {
			$this->assertSame((new PortalHelp())->pageText($value), $shapes->helpText($value));
		}
	}

	/**
	 * The shell is projected by the injected PortalShell.
	 *
	 * @return void
	 */
	public function testShellUsesTheInjectedProjection(): void {
		$portal = ['name' => 'Portal', 'menu' => []];
		$shell = new PortalShell();

		$this->assertEquals($shell->project($portal), (new CmsRowShapes($shell))->shell($portal));
	}
}//end class
