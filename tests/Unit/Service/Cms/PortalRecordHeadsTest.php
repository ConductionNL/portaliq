<?php

/**
 * Tests for PortalRecordHeads: a portal's own head over an open record.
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
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-word-the-head-of-an-open-record
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Cms;

use OCA\Portaliq\Service\Cms\PortalRecordHeads;
use OCA\Portaliq\Service\Cms\PortalShell;
use PHPUnit\Framework\TestCase;

/**
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-word-the-head-of-an-open-record
 */
class PortalRecordHeadsTest extends TestCase {

	/**
	 * The ministry's case head keeps its badge field, its words and its English.
	 *
	 * @return void
	 */
	public function testAHeadKeepsItsBadgeWordsAndLanguages(): void {
		$heads = (new PortalRecordHeads())->project(
			heads: [
				[
					'collection'   => 'mijnZaken',
					'app'          => 'dossiq',
					'badgeField'   => 'statusPublicLabel',
					'meta'         => ' Ministerie van Voorbeeldzaken · zaaknummer {identifier} ',
					'intro'        => 'Ingediend op {startDate}.',
					'translations' => [
						'en'  => ['meta' => 'Ministry of Example Affairs', 'intro' => 'Submitted on {startDate}.'],
						'x y' => ['meta' => 'dropped'],
						'de'  => 'dropped',
					],
				],
			],
		);

		$this->assertSame(
			expected: [
				[
					'collection'   => 'mijnZaken',
					'app'          => 'dossiq',
					'badgeField'   => 'statusPublicLabel',
					'meta'         => 'Ministerie van Voorbeeldzaken · zaaknummer {identifier}',
					'intro'        => 'Ingediend op {startDate}.',
					'translations' => ['en' => ['meta' => 'Ministry of Example Affairs', 'intro' => 'Submitted on {startDate}.']],
				],
			],
			actual: $heads,
		);
	}//end testAHeadKeepsItsBadgeWordsAndLanguages()

	/**
	 * A head without a collection, or with nothing to show, is left out; a bad field name is dropped.
	 *
	 * @return void
	 */
	public function testIllFormedHeadsAreLeftOut(): void {
		$heads = new PortalRecordHeads();
		$this->assertSame(expected: [], actual: $heads->project(heads: [['meta' => 'No collection.']]));
		$this->assertSame(expected: [], actual: $heads->project(heads: [['collection' => 'mijnZaken']]));
		$this->assertSame(expected: [], actual: $heads->project(heads: [['collection' => 'mijnZaken', 'badgeField' => '../x']]));
		$this->assertSame(expected: [], actual: $heads->project(heads: 'x'));
		$this->assertSame(expected: [], actual: $heads->project(heads: ['a' => ['collection' => 'x', 'meta' => 'y']]));
		$many = array_fill(start_index: 0, count: 20, value: ['collection' => 'x', 'meta' => 'y']);
		$this->assertCount(expectedCount: PortalRecordHeads::MAX, haystack: $heads->project(heads: $many));
	}//end testIllFormedHeadsAreLeftOut()

	/**
	 * The shell serves the portal's heads to the site.
	 *
	 * @return void
	 */
	public function testTheShellServesTheHeads(): void {
		$shell = (new PortalShell())->project(
			portal: ['recordHeads' => [['collection' => 'mijnZaken', 'badgeField' => 'statusPublicLabel']]],
		);
		$this->assertSame(expected: [['collection' => 'mijnZaken', 'badgeField' => 'statusPublicLabel']], actual: $shell['recordHeads']);
		$this->assertSame(expected: [], actual: (new PortalShell())->project(portal: [])['recordHeads']);
	}//end testTheShellServesTheHeads()
}//end class
