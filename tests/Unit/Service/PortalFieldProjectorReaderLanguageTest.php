<?php

/**
 * PortalFieldProjector::projectRow(): a row reads in the reader's language
 * from the `portalTranslations` the app wrote beside its fields.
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
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service;

use OCA\Portaliq\Contribution\ContributionLanguage;
use OCA\Portaliq\Service\PortalFieldProjector;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use RuntimeException;

/**
 * The reader's language over a projected row.
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-record-reads-in-the-readers-language
 */
class PortalFieldProjectorReaderLanguageTest extends TestCase {
	/**
	 * A case as dossiq hands it: Dutch fields, English beside them.
	 *
	 * @var array<string, mixed>
	 */
	private const CASE_ROW = [
		'id'                 => 'c-1',
		'identifier'         => 'MVZ-2026-1187',
		'statusPublicLabel'  => 'In behandeling',
		'termNote'           => 'Wij hebben de termijn met vier weken verlengd.',
		'internalNote'       => 'niet voor de burger',
		'portalTranslations' => [
			'en' => [
				'statusPublicLabel' => 'In progress',
				'termNote'          => 'We extended the term by four weeks.',
				'internalNote'      => 'not for the resident',
				'id'                => 'other',
				'identifier'        => '   ',
			],
		],
	];

	/**
	 * A projector whose reader asks for the given language.
	 *
	 * @param string $language The reader's language.
	 *
	 * @return PortalFieldProjector The projector.
	 */
	private function projectorIn(string $language): PortalFieldProjector {
		$reader = $this->createMock(ContributionLanguage::class);
		$reader->expects($this->once())->method('languageFor')->willReturn($language);

		return new PortalFieldProjector(logger: new NullLogger(), language: $reader);
	}//end projectorIn()

	/**
	 * An English reader reads the English words of the fields the row shows,
	 * and nothing the projection left out comes back.
	 *
	 * @return void
	 */
	public function testAnEnglishReaderReadsTheEnglishWords(): void {
		$projector = $this->projectorIn(language: 'en_GB');
		$fields    = ['identifier', 'statusPublicLabel', 'termNote', 'portalTranslations'];

		$this->assertSame(
			['identifier' => 'MVZ-2026-1187', 'statusPublicLabel' => 'In progress', 'termNote' => 'We extended the term by four weeks.', 'id' => 'c-1'],
			$projector->projectRow(row: self::CASE_ROW, fields: $fields)
		);
		// The language is worked out once per request.
		$this->assertSame('In progress', $projector->projectRow(row: self::CASE_ROW, fields: $fields)['statusPublicLabel']);
	}//end testAnEnglishReaderReadsTheEnglishWords()

	/**
	 * A Dutch reader keeps the row's own words; the translations never reach the page.
	 *
	 * @return void
	 */
	public function testADutchReaderKeepsTheRowsOwnWords(): void {
		$row = $this->projectorIn(language: 'nl')->projectRow(row: self::CASE_ROW, fields: null);

		$this->assertSame('In behandeling', $row['statusPublicLabel']);
		$this->assertArrayNotHasKey('portalTranslations', $row);
	}//end testADutchReaderKeepsTheRowsOwnWords()

	/**
	 * Without a reader language, or when it cannot be worked out, the row keeps its words.
	 *
	 * @return void
	 */
	public function testNoLanguageLeavesTheWords(): void {
		$plain = new PortalFieldProjector(logger: new NullLogger());
		$this->assertSame('In behandeling', $plain->projectRow(row: self::CASE_ROW, fields: ['statusPublicLabel', 'portalTranslations'])['statusPublicLabel']);

		$failing = $this->createMock(ContributionLanguage::class);
		$failing->method('languageFor')->willThrowException(new RuntimeException('no portal'));
		$projector = new PortalFieldProjector(logger: new NullLogger(), language: $failing);
		$this->assertSame(
			['statusPublicLabel' => 'In behandeling', 'id' => 'c-1'],
			$projector->projectRow(row: self::CASE_ROW, fields: ['statusPublicLabel', 'portalTranslations'])
		);
	}//end testNoLanguageLeavesTheWords()

	/**
	 * Translations that are not a map of maps change nothing.
	 *
	 * @return void
	 */
	public function testMalformedTranslationsChangeNothing(): void {
		foreach (['en' => 'In progress'] as $bad) {
			$row = array_merge(self::CASE_ROW, ['portalTranslations' => ['en' => $bad]]);
			$this->assertSame('In behandeling', $this->projectorIn(language: 'en')->projectRow(row: $row, fields: null)['statusPublicLabel']);
		}

		$row = array_merge(self::CASE_ROW, ['portalTranslations' => 'In progress']);
		$this->assertSame('In behandeling', (new PortalFieldProjector(logger: new NullLogger(), language: $this->createMock(ContributionLanguage::class)))->projectRow(row: $row, fields: null)['statusPublicLabel']);
	}//end testMalformedTranslationsChangeNothing()
}//end class
