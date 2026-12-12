<?php

/**
 * Tests for the audiences an unbound account may move to.
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Service\Identity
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

namespace OCA\Portaliq\Tests\Unit\Service\Identity;

use OCA\Portaliq\Service\AuditTrailService;
use OCA\Portaliq\Service\Identity\AudienceMove;
use OCA\Portaliq\Service\Identity\PortalIdentityMailer;
use OCA\Portaliq\Service\Identity\UnboundAccount;
use OCA\Portaliq\Service\PortalOrganisationConfigService;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * @covers \OCA\Portaliq\Service\Identity\AudienceMove
 */
class AudienceMoveTest extends TestCase {

	/**
	 * A move service whose organisation lookup returns or throws.
	 *
	 * @param array<string, mixed>|null $presentation The presentation, or null to throw.
	 *
	 * @return AudienceMove
	 */
	private function move(?array $presentation): AudienceMove {
		$orgs = $this->createMock(PortalOrganisationConfigService::class);
		if ($presentation === null) {
			$orgs->expects($this->once())->method('presentationFor')->with('acme')->willThrowException(new RuntimeException('down'));
		} else {
			$orgs->expects($this->once())->method('presentationFor')->with('acme')->willReturn($presentation);
		}

		return new AudienceMove($orgs, $this->createMock(PortalIdentityMailer::class), $this->createMock(AuditTrailService::class));
	}//end move()

	/**
	 * A failing organisation lookup falls back to the default audiences.
	 *
	 * @return void
	 */
	public function testLookupFailureFallsBackToDefault(): void {
		$this->assertSame(AudienceMove::DEFAULT_AUDIENCES, $this->move(null)->audiences('acme'));
	}//end testLookupFailureFallsBackToDefault()

	/**
	 * No override yields the default audiences.
	 *
	 * @return void
	 */
	public function testNoOverrideYieldsDefault(): void {
		$this->assertSame(['parent'], $this->move(['overrides' => ['unboundAudiences' => 'x']])->audiences('acme'));
	}//end testNoOverrideYieldsDefault()

	/**
	 * An override drops blanks, non-strings, duplicates and the company audience.
	 *
	 * @return void
	 */
	public function testOverrideIsFiltered(): void {
		$move = $this->move(
			['overrides' => ['unboundAudiences' => ['carer', ' ', 7, 'carer', UnboundAccount::BUSINESS_AUDIENCE, 'parent']]]
		);

		$this->assertSame(['carer', 'parent'], $move->audiences('acme'));
	}//end testOverrideIsFiltered()

	/**
	 * An override naming nothing usable allows nothing.
	 *
	 * @return void
	 */
	public function testEmptyOverrideAllowsNothing(): void {
		$this->assertSame([], $this->move(['overrides' => ['unboundAudiences' => []]])->audiences('acme'));
	}//end testEmptyOverrideAllowsNothing()
}//end class
