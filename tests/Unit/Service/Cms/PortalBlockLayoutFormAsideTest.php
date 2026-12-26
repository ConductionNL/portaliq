<?php

/**
 * Tests for PortalBlockLayoutForm: an action block's form in the portal's own steps and words.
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
 * @spec openspec/changes/request-form-steps-summary/specs/portal-contribution-contract/spec.md#requirement-a-stepped-action-form-may-show-a-summary-and-next-steps-column
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Cms;

use OCA\Portaliq\Service\Cms\PortalBlockLayoutForm;
use OCA\Portaliq\Service\Cms\PortalBlockLayoutFormAside;
use PHPUnit\Framework\TestCase;

/**
 * The column beside a stepped action form keeps a fixed shape.
 *
 * @spec openspec/changes/request-form-steps-summary/specs/portal-contribution-contract/spec.md#requirement-a-stepped-action-form-may-show-a-summary-and-next-steps-column
 */
class PortalBlockLayoutFormAsideTest extends TestCase {

	/**
	 * A summary keeps its title and well formed field ids; next keeps its lines per language.
	 *
	 * @return void
	 */
	public function testAnAsideKeepsItsSummaryAndNextLines(): void {
		$out = (new PortalBlockLayoutFormAside())->keep(
			aside: [
				'summary' => [
					'title'  => ' Je aanvraag ',
					'titles' => ['en' => 'Your request', 'bad key' => 'x'],
					'fields' => ['category', 'bad id', 3, 'title'],
				],
				'next'    => [
					'title' => 'Wat gebeurt er nu',
					'lines' => ['nl' => ['Je consultant belt je.', ' '], 'en' => ['Your consultant calls you.'], 'xx-yyy' => ['no']],
				],
				'other'   => 'dropped',
			]
		);

		$this->assertSame(
			expected: [
				'summary' => ['title' => 'Je aanvraag', 'titles' => ['en' => 'Your request'], 'fields' => ['category', 'title']],
				'next'    => [
					'title' => 'Wat gebeurt er nu',
					'lines' => ['nl' => ['Je consultant belt je.'], 'en' => ['Your consultant calls you.']],
				],
			],
			actual: $out
		);
	}//end testAnAsideKeepsItsSummaryAndNextLines()

	/**
	 * An aside without fields or lines keeps nothing, and a plain list of lines stays a list.
	 *
	 * @return void
	 */
	public function testAnEmptyAsideKeepsNothing(): void {
		$aside = new PortalBlockLayoutFormAside();

		$this->assertSame(expected: [], actual: $aside->keep(aside: 'text'));
		$this->assertSame(expected: [], actual: $aside->keep(aside: ['summary' => ['fields' => []], 'next' => ['lines' => [' ']]]));
		$this->assertSame(expected: ['next' => ['lines' => ['Klaar.']]], actual: $aside->keep(aside: ['next' => ['lines' => ['Klaar.']]]));
	}//end testAnEmptyAsideKeepsNothing()

	/**
	 * The form keeps its aside beside its steps.
	 *
	 * @return void
	 */
	public function testTheFormKeepsItsAside(): void {
		$out = (new PortalBlockLayoutForm())->forEntry(
			entry: ['form' => ['aside' => ['next' => ['lines' => ['Klaar.']]]]]
		);

		$this->assertSame(expected: ['form' => ['aside' => ['next' => ['lines' => ['Klaar.']]]]], actual: $out);
	}//end testTheFormKeepsItsAside()
}//end class
