<?php

/**
 * Tests for the row identity helpers a portal service shares.
 *
 * @category Test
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
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service;

use OCA\Portaliq\Service\PortalRowIdentity;
use PHPUnit\Framework\TestCase;

/**
 * PortalRowIdentity: which identifiers a row carries and whether it belongs to
 * an organisation.
 */
class PortalRowIdentityTest extends TestCase {

	/**
	 * An object that exposes the trait's private helpers.
	 *
	 * @return object The probe.
	 */
	private function probe(): object {
		return new class {
			use PortalRowIdentity;

			/**
			 * @param array<string, mixed> $row The row.
			 *
			 * @return array<int, string> The ids.
			 */
			public function ids(array $row): array {
				return $this->rowIds(row: $row);
			}

			/**
			 * @param array<string, mixed> $row          The row.
			 * @param string               $organisation The organisation.
			 *
			 * @return bool Whether it matches.
			 */
			public function matches(array $row, string $organisation): bool {
				return $this->organisationMatches(row: $row, organisation: $organisation);
			}
		};
	}//end probe()

	/**
	 * The row's own id and uuid come first, then the ones in @self.
	 *
	 * @return void
	 */
	public function testRowIdsListsTopLevelThenSelfIdentifiers(): void {
		$ids = $this->probe()->ids(row: [
			'id'    => 'a',
			'uuid'  => 'b',
			'@self' => ['id' => 'c', 'uuid' => 'd'],
		]);

		$this->assertSame(expected: ['a', 'b', 'c', 'd'], actual: $ids);
	}//end testRowIdsListsTopLevelThenSelfIdentifiers()

	/**
	 * Empty and non-scalar identifiers are left out, integers are cast.
	 *
	 * @return void
	 */
	public function testRowIdsSkipsEmptyAndNonScalarValues(): void {
		$ids = $this->probe()->ids(row: [
			'id'    => 7,
			'uuid'  => '',
			'@self' => ['id' => ['x'], 'uuid' => 'u-1'],
		]);

		$this->assertSame(expected: ['7', 'u-1'], actual: $ids);
		$this->assertSame(expected: [], actual: $this->probe()->ids(row: []));
	}//end testRowIdsSkipsEmptyAndNonScalarValues()

	/**
	 * A row of the same organisation matches, one of another does not.
	 *
	 * @return void
	 */
	public function testOrganisationMatchesComparesTheRowOrganisation(): void {
		$probe = $this->probe();

		$this->assertTrue(condition: $probe->matches(row: ['organisation' => 'org-1'], organisation: 'org-1'));
		$this->assertFalse(condition: $probe->matches(row: ['organisation' => 'org-2'], organisation: 'org-1'));
	}//end testOrganisationMatchesComparesTheRowOrganisation()

	/**
	 * An empty requested organisation or an unowned row matches everything.
	 *
	 * @return void
	 */
	public function testOrganisationMatchesIsOpenWhenEitherSideIsEmpty(): void {
		$probe = $this->probe();

		$this->assertTrue(condition: $probe->matches(row: ['organisation' => 'org-2'], organisation: ''));
		$this->assertTrue(condition: $probe->matches(row: [], organisation: 'org-1'));
		$this->assertTrue(condition: $probe->matches(row: ['organisation' => ''], organisation: 'org-1'));
	}//end testOrganisationMatchesIsOpenWhenEitherSideIsEmpty()
}//end class
