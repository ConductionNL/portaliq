<?php

/**
 * Tests for the install offer opt-in.
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Service\Cms
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * @link https://conduction.nl
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Cms;

use OCA\Portaliq\Service\Cms\InstallOffer;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * Only a portal with a literal true `installOffer` offers an install.
 *
 * @spec openspec/changes/install-offer-is-opt-in/specs/site-portal-parity/spec.md#scenario-a-portal-that-has-not-opted-in-never-offers-an-install
 */
#[CoversClass(InstallOffer::class)]
class InstallOfferTest extends TestCase {

	/**
	 * A literal true opts in; a missing setting, false, a truthy string and no portal do not.
	 *
	 * @return void
	 */
	public function testOnlyALiteralTrueOptsIn(): void {
		$this->assertTrue((new InstallOffer())->isOn(portal: ['installOffer' => true]));
		$this->assertFalse((new InstallOffer())->isOn(portal: []));
		$this->assertFalse((new InstallOffer())->isOn(portal: ['installOffer' => false]));
		$this->assertFalse((new InstallOffer())->isOn(portal: ['installOffer' => 'yes']));
		$this->assertFalse((new InstallOffer())->isOn(portal: null));
	}//end testOnlyALiteralTrueOptsIn()

}//end class
