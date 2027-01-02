<?php

/**
 * Tests for PortalModeOffer: whether a portal offers one sign-in mode.
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Auth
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

namespace OCA\Portaliq\Tests\Unit\Auth;

use OCA\Portaliq\Auth\PortalAuthConfig;
use OCA\Portaliq\Auth\PortalModeOffer;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * The answer is the one PortalAuthConfig gives, failing closed without a block.
 */
#[CoversClass(PortalModeOffer::class)]
#[UsesClass(PortalAuthConfig::class)]
class PortalModeOfferTest extends TestCase {

	/**
	 * A mode the portal declares is offered; one it does not declare is not.
	 *
	 * @return void
	 */
	public function testADeclaredModeIsOfferedAndAnotherIsNot(): void {
		$portal = ['authentication' => ['modes' => ['digid', 'nextcloud']]];

		$this->assertTrue(condition: PortalModeOffer::offers(portal: $portal, mode: 'nextcloud'));
		$this->assertFalse(condition: PortalModeOffer::offers(portal: $portal, mode: 'email-link'));
	}//end testADeclaredModeIsOfferedAndAnotherIsNot()

	/**
	 * No portal, no block and a malformed block offer no mode.
	 *
	 * @return void
	 */
	public function testNoPortalNoBlockOrAMalformedBlockOffersNothing(): void {
		$this->assertFalse(condition: PortalModeOffer::offers(portal: null, mode: 'nextcloud'));
		$this->assertFalse(condition: PortalModeOffer::offers(portal: [], mode: 'nextcloud'));
		$this->assertFalse(condition: PortalModeOffer::offers(portal: ['authentication' => 'nextcloud'], mode: 'nextcloud'));
	}//end testNoPortalNoBlockOrAMalformedBlockOffersNothing()
}//end class
