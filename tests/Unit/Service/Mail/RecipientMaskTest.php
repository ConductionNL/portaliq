<?php

/**
 * RecipientMask: an address with its middle hidden.
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Service\Mail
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

namespace OCA\Portaliq\Tests\Unit\Service\Mail;

use OCA\Portaliq\Service\Mail\RecipientMask;
use PHPUnit\Framework\TestCase;

/**
 * Masks the local part of an address.
 *
 * @covers \OCA\Portaliq\Service\Mail\RecipientMask
 */
final class RecipientMaskTest extends TestCase {

	/**
	 * The first letter and the domain survive, the rest is hidden.
	 *
	 * @return void
	 */
	public function testAnAddressKeepsItsFirstLetterAndDomain(): void {
		$this->assertSame('s***@example.nl', (new RecipientMask())->mask('  sanne@example.nl '));
	}//end testAnAddressKeepsItsFirstLetterAndDomain()

	/**
	 * The last at-sign separates the domain.
	 *
	 * @return void
	 */
	public function testTheLastAtSignStartsTheDomain(): void {
		$this->assertSame('a***@c.nl', (new RecipientMask())->mask('a@b@c.nl'));
	}//end testTheLastAtSignStartsTheDomain()

	/**
	 * Without an at-sign, or with nothing before it, everything is hidden.
	 *
	 * @return void
	 */
	public function testAValueWithoutALocalPartIsFullyHidden(): void {
		$mask = new RecipientMask();
		$this->assertSame('***', $mask->mask('no-address'));
		$this->assertSame('***', $mask->mask('@example.nl'));
		$this->assertSame('***', $mask->mask(''));
	}//end testAValueWithoutALocalPartIsFullyHidden()
}//end class
