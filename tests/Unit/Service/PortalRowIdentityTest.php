<?php

/**
 * Tests for the row identity trait the portal services share.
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
use OCA\Portaliq\Service\PortalRowRefs;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * PortalRowIdentity: the ids a row answers to and whether a row belongs to an organisation.
 */
#[UsesClass(PortalRowRefs::class)]
class PortalRowIdentityTest extends TestCase {

	/**
	 * A small host that exposes the trait's private methods.
	 *
	 * @return object
	 */
	private function host(): object {
		return new class () {
			use PortalRowIdentity;

			/**
			 * Expose rowIds.
			 *
			 * @param array $row The row.
			 *
			 * @return array
			 */
			public function ids(array $row): array {
				return $this->rowIds(row: $row);
			}

			/**
			 * Expose organisationMatches.
			 *
			 * @param array  $row          The row.
			 * @param string $organisation The organisation.
			 *
			 * @return bool
			 */
			public function matches(array $row, string $organisation): bool {
				return $this->organisationMatches(row: $row, organisation: $organisation);
			}
		};
	}//end host()

	/**
	 * It lists the row's own ids first and the ids of its @self block after them.
	 *
	 * @return void
	 */
	public function testRowIdsListsOwnAndSelfIdentifiers(): void {
		$ids = $this->host()->ids(row: ['id' => 'a', 'uuid' => 'b', '@self' => ['id' => 'c', 'uuid' => 'd']]);

		$this->assertSame(expected: ['a', 'b', 'c', 'd'], actual: $ids);
	}

	/**
	 * It skips empty and non-scalar identifiers.
	 *
	 * @return void
	 */
	public function testRowIdsSkipsEmptyValues(): void {
		$ids = $this->host()->ids(row: ['id' => '', 'uuid' => ['x'], '@self' => ['id' => 7]]);

		$this->assertSame(expected: ['7'], actual: $ids);
	}

	/**
	 * Provide organisation pairs and whether they match.
	 *
	 * @return array<string, array{0: string, 1: string, 2: bool}>
	 */
	public static function organisationCases(): array {
		return [
			'same organisation'         => ['org-1', 'org-1', true],
			'different organisation'    => ['org-1', 'org-2', false],
			'no organisation asked'     => ['org-1', '', true],
			'row without organisation'  => ['', 'org-2', true],
		];
	}

	/**
	 * It matches the same organisation and treats an empty side as a match, never a different one.
	 *
	 * @param string $rowOrganisation The organisation on the row.
	 * @param string $asked           The organisation asked for.
	 * @param bool   $expected        Whether the row matches.
	 *
	 * @return void
	 */
	#[DataProvider('organisationCases')]
	public function testOrganisationMatches(string $rowOrganisation, string $asked, bool $expected): void {
		$row = [];
		if ($rowOrganisation !== '') {
			$row = ['organisation' => $rowOrganisation];
		}

		$this->assertSame(expected: $expected, actual: $this->host()->matches(row: $row, organisation: $asked));
	}
}//end class
