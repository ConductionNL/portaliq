<?php

/**
 * PublicationReportSwitch: whether a portal takes publication error reports.
 *
 * @category Tests
 * @package  OCA\Portaliq\Tests\Unit\Service\Publication
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @link https://conduction.nl
 *
 * @spec openspec/changes/archive/2026-11-29-publication-error-reports-and-withheld-notices/specs/portal-federated-search/spec.md#requirement-error-reports-are-opt-in-and-need-a-named-owner-req-per-001
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Publication;

use OCA\Portaliq\Service\Publication\PublicationReportSwitch;
use OCA\Portaliq\Service\PortalReportOwnerCheck;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The publication report switch.
 */
class PublicationReportSwitchTest extends TestCase {
	/**
	 * Portal records and whether they take error reports.
	 *
	 * @return array<string, array{0: array<string, mixed>, 1: bool}>
	 */
	public static function portals(): array {
		return [
			'switched on with an owner' => [[PortalReportOwnerCheck::SWITCH => true, PortalReportOwnerCheck::OWNER => 'jan'], true],
			'switched on without an owner' => [[PortalReportOwnerCheck::SWITCH => true], false],
			'switched on with a blank owner' => [[PortalReportOwnerCheck::SWITCH => true, PortalReportOwnerCheck::OWNER => '   '], false],
			'switched on with an owner that is no string' => [[PortalReportOwnerCheck::SWITCH => true, PortalReportOwnerCheck::OWNER => 7], false],
			'switched off with an owner' => [[PortalReportOwnerCheck::SWITCH => false, PortalReportOwnerCheck::OWNER => 'jan'], false],
			'switch given as a string' => [[PortalReportOwnerCheck::SWITCH => 'true', PortalReportOwnerCheck::OWNER => 'jan'], false],
			'no switch at all' => [[PortalReportOwnerCheck::OWNER => 'jan'], false],
			'an empty record' => [[], false],
		];
	}//end portals()

	/**
	 * Reports are on only for a true switch and a named owner.
	 *
	 * @param array<string, mixed> $portal   The portal record.
	 * @param bool                 $expected Whether reports are on.
	 *
	 * @return void
	 */
	#[DataProvider('portals')]
	public function testReportsAreOnOnlyForATrueSwitchAndANamedOwner(array $portal, bool $expected): void {
		$this->assertSame(expected: $expected, actual: (new PublicationReportSwitch())->isOn(portal: $portal));
	}//end testReportsAreOnOnlyForATrueSwitchAndANamedOwner()
}//end class
