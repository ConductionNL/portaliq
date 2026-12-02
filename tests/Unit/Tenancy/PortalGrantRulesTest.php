<?php

/**
 * PortalGrantRules: only `{group, match: {<field>: <portal>}}` is a per-portal grant rule.
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Tenancy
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
 * @spec openspec/changes/archive/2026-11-29-operate-portals-per-organisation/specs/portal-tenancy/spec.md#requirement-each-organisation-looks-after-its-own-portal-on-a-shared-installation-req-opo-005
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Tenancy;

use OCA\Portaliq\Service\Tenancy\PortalGrantRules;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * Tells the per-portal grant rules from any other rule.
 */
#[CoversClass(PortalGrantRules::class)]
final class PortalGrantRulesTest extends TestCase {

	/**
	 * Only the per-portal rules are found, and a non-list finds none.
	 *
	 * @return void
	 */
	public function testGrantsInFindsOnlyThePerPortalRules(): void {
		$rules = [
			'redactie',
			['group' => 'public', 'match' => ['status' => 'published']],
			['group' => 'zeist-beheer', 'match' => ['portal' => 'zeist']],
			['group' => 'x', 'match' => ['portal' => 'zeist', 'status' => 'draft']],
		];

		$grants = new PortalGrantRules();
		$this->assertSame(expected: [['group' => 'zeist-beheer', 'match' => ['portal' => 'zeist']]], actual: $grants->grantsIn(rules: $rules));
		$this->assertSame(expected: [], actual: $grants->grantsIn(rules: 'redactie'));
	}//end testGrantsInFindsOnlyThePerPortalRules()

	/**
	 * A rule names its portal through the given field only.
	 *
	 * @return void
	 */
	public function testPortalOfReadsTheNamedFieldOnly(): void {
		$grants = new PortalGrantRules();
		$this->assertSame(expected: 'zeist', actual: $grants->portalOf(rule: ['group' => 'g', 'match' => ['slug' => 'zeist']], field: 'slug'));
		$this->assertNull(actual: $grants->portalOf(rule: ['group' => 'g', 'match' => ['slug' => 'zeist']], field: 'portal'));
		$this->assertNull(actual: $grants->portalOf(rule: ['group' => 'g', 'match' => ['portal' => 7]], field: 'portal'));
	}//end testPortalOfReadsTheNamedFieldOnly()
}//end class
