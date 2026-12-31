<?php

/**
 * SiteOrganisation: naming a portal's organisation by id and name.
 *
 * @category Tests
 * @package  OCA\Portaliq\Tests\Unit\Service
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
 * @spec openspec/specs/portal-federated-search/spec.md#requirement-the-organisation-filter-reads-the-organisations-name
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service;

use OCA\Portaliq\Service\PortalOrganisationConfigService;
use OCA\Portaliq\Service\SiteOrganisation;
use PHPUnit\Framework\TestCase;

/**
 * The site organisation.
 */
class SiteOrganisationTest extends TestCase {
	/**
	 * A portal without an organisation slug has no organisation and nothing is resolved.
	 *
	 * @return void
	 */
	public function testAPortalWithoutASlugHasNoOrganisation(): void {
		$organisations = $this->createMock(originalClassName: PortalOrganisationConfigService::class);
		$organisations->expects($this->never())->method(constraint: 'resolve');

		$this->assertNull(actual: (new SiteOrganisation(organisations: $organisations))->forPortal(portal: ['organisation' => '']));
		$this->assertNull(actual: (new SiteOrganisation(organisations: $organisations))->forPortal(portal: []));
	}//end testAPortalWithoutASlugHasNoOrganisation()

	/**
	 * A slug that names no organisation gives null.
	 *
	 * @return void
	 */
	public function testASlugThatNamesNoOrganisationGivesNull(): void {
		$organisations = $this->createMock(originalClassName: PortalOrganisationConfigService::class);
		$organisations->method('resolve')->willReturn(['organisationId' => '']);

		$this->assertNull(actual: (new SiteOrganisation(organisations: $organisations))->forPortal(portal: ['organisation' => 'gone']));
	}//end testASlugThatNamesNoOrganisationGivesNull()

	/**
	 * The organisation resolved for the portal's slug is returned by id and name.
	 *
	 * @return void
	 */
	public function testTheResolvedOrganisationIsReturnedByIdAndName(): void {
		$organisations = $this->createMock(originalClassName: PortalOrganisationConfigService::class);
		$organisations->expects($this->once())->method(constraint: 'resolve')->with('tilburg')
			->willReturn(['organisationId' => 'org-1', 'organisationName' => 'Tilburg']);

		$this->assertSame(
			expected: ['id' => 'org-1', 'name' => 'Tilburg'],
			actual: (new SiteOrganisation(organisations: $organisations))->forPortal(portal: ['organisation' => 'tilburg'])
		);
	}//end testTheResolvedOrganisationIsReturnedByIdAndName()

	/**
	 * An organisation without a name is returned with an empty name.
	 *
	 * @return void
	 */
	public function testAnOrganisationWithoutANameHasAnEmptyName(): void {
		$organisations = $this->createMock(originalClassName: PortalOrganisationConfigService::class);
		$organisations->method('resolve')->willReturn(['organisationId' => 'org-2']);

		$this->assertSame(
			expected: ['id' => 'org-2', 'name' => ''],
			actual: (new SiteOrganisation(organisations: $organisations))->forPortal(portal: ['organisation' => 'x'])
		);
	}//end testAnOrganisationWithoutANameHasAnEmptyName()
}//end class
