<?php

/**
 * Unit tests for PortalSignInOverlay
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Service\Cms
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @link https://conduction.nl
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Cms;

use OCA\Portaliq\Service\Cms\PortalSignInOverlay;
use PHPUnit\Framework\TestCase;

/**
 * An overlay's sign-in words merge over the portal's own, card by card.
 *
 * @covers \OCA\Portaliq\Service\Cms\PortalSignInOverlay
 */
class PortalSignInOverlayTest extends TestCase {

	/**
	 * Nothing on either side gives two empty blocks.
	 *
	 * @return void
	 */
	public function testNothingGivesEmptyBlocks(): void {
		$overlay = new PortalSignInOverlay();
		$this->assertSame(['modeLabels' => [], 'signInPage' => []], $overlay->merged([], []));
		$this->assertSame(
			['modeLabels' => [], 'signInPage' => []],
			$overlay->merged(['modeLabels' => 'x', 'signInPage' => 3], ['modeLabels' => 'y', 'signInPage' => null])
		);
	}//end testNothingGivesEmptyBlocks()

	/**
	 * Mode cards merge key by key; a non-array card is ignored.
	 *
	 * @return void
	 */
	public function testModeCardsMerge(): void {
		$merged = (new PortalSignInOverlay())->merged(
			['modeLabels' => ['digid' => ['title' => 'DigiD', 'hint' => 'Old'], 'eherk' => ['title' => 'eH']]],
			['modeLabels' => ['digid' => ['hint' => 'New'], 'eherk' => 'junk', 'email' => ['title' => 'Mail']]]
		);
		$this->assertSame(
			['digid' => ['title' => 'DigiD', 'hint' => 'New'], 'eherk' => ['title' => 'eH'], 'email' => ['title' => 'Mail']],
			$merged['modeLabels']
		);
	}//end testModeCardsMerge()

	/**
	 * Notice and staff link merge; other page keys are replaced.
	 *
	 * @return void
	 */
	public function testPageKeysMergeOrReplace(): void {
		$merged = (new PortalSignInOverlay())->merged(
			['signInPage' => ['title' => 'Old', 'notice' => ['text' => 'T', 'tone' => 'info'], 'staffLink' => 'bad', 'intro' => ['a' => 1]]],
			['signInPage' => ['title' => 'New', 'notice' => ['tone' => 'warning'], 'staffLink' => ['label' => 'Staff'], 'intro' => ['b' => 2]]]
		);
		$this->assertSame(
			['title' => 'New', 'notice' => ['text' => 'T', 'tone' => 'warning'], 'staffLink' => ['label' => 'Staff'], 'intro' => ['b' => 2]],
			$merged['signInPage']
		);
	}//end testPageKeysMergeOrReplace()
}//end class
