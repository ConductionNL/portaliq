<?php

/**
 * Unit tests for the wording of a key figure.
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
 * @spec openspec/changes/portal-declared-overview/specs/site-mijn-omgeving/spec.md#requirement-a-figures-block-shows-key-figures-and-a-calm-empty-value
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Cms;

use OCA\Portaliq\Service\Cms\PortalOverviewFigures;
use PHPUnit\Framework\TestCase;

/**
 * A text and its wording per language: which entries survive.
 */
class PortalFigureWordingTest extends TestCase {

	/**
	 * A text and a well formed wording per language both come through.
	 *
	 * @return void
	 */
	public function testATextAndItsLanguagesComeThrough(): void {
		$entry = ['empty' => ' Nothing yet ', 'empties' => ['nl' => 'Nog niets', 'en-GB' => 'Nothing yet']];

		$this->assertSame(
			expected: ['empty' => 'Nothing yet', 'empties' => ['nl' => 'Nog niets', 'en-GB' => 'Nothing yet']],
			actual: (new PortalOverviewFigures())->wording(entry: $entry, field: 'empty', plural: 'empties')
		);
	}//end testATextAndItsLanguagesComeThrough()

	/**
	 * The plural key defaults to the field followed by an s.
	 *
	 * @return void
	 */
	public function testThePluralKeyDefaultsToTheFieldWithAnS(): void {
		$entry = ['note' => 'A note', 'notes' => ['de' => 'Eine Notiz']];

		$this->assertSame(
			expected: ['note' => 'A note', 'notes' => ['de' => 'Eine Notiz']],
			actual: (new PortalOverviewFigures())->wording(entry: $entry, field: 'note')
		);
	}//end testThePluralKeyDefaultsToTheFieldWithAnS()

	/**
	 * Malformed language codes, empty texts and non-text values are left out, and an empty set leaves no key.
	 *
	 * @return void
	 */
	public function testMalformedLanguagesAndEmptyTextsAreLeftOut(): void {
		$figures = new PortalOverviewFigures();
		$entry   = ['notes' => ['nl' => 'Goed', 'english' => 'Bad code', 'EN' => 'Upper case', 'fr' => '  ', 'de' => ['x'], 7 => 'Numeric']];

		$this->assertSame(expected: ['notes' => ['nl' => 'Goed']], actual: $figures->wording(entry: $entry, field: 'note'));
		$this->assertSame(expected: [], actual: $figures->wording(entry: ['notes' => ['xx' => ' ', 'english' => 'Bad']], field: 'note'));
	}//end testMalformedLanguagesAndEmptyTextsAreLeftOut()

	/**
	 * Nothing given, or a wording that is not a list of languages, gives nothing.
	 *
	 * @return void
	 */
	public function testNothingOrANonListGivesNothing(): void {
		$figures = new PortalOverviewFigures();

		$this->assertSame(expected: [], actual: $figures->wording(entry: [], field: 'note'));
		$this->assertSame(expected: ['note' => 'Only text'], actual: $figures->wording(entry: ['note' => 'Only text', 'notes' => 'nl'], field: 'note'));
	}//end testNothingOrANonListGivesNothing()
}//end class
