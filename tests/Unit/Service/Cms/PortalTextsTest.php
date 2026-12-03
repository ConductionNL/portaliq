<?php

// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Cms;

use OCA\Portaliq\Service\Cms\PortalShell;
use OCA\Portaliq\Service\Cms\PortalTexts;
use PHPUnit\Framework\TestCase;

/**
 * A portal's own words for the site's strings: only text reaches a visitor.
 *
 * @spec openspec/specs/site-chrome/spec.md#requirement-a-portal-may-word-the-sites-own-strings
 */
class PortalTextsTest extends TestCase {

	private const PROMPT = 'Add an e-mail address so we can tell you when something changes.';

	public function testTheShellServesThePortalsWordsPerLanguage(): void {
		$shell = (new PortalShell())->project(portal: [
			'texts' => ['NL' => [self::PROMPT => ' Voeg een e-mailadres toe. Dan laten we je weten als er iets verandert. ']],
		]);

		$this->assertSame(
			expected: ['nl' => [self::PROMPT => 'Voeg een e-mailadres toe. Dan laten we je weten als er iets verandert.']],
			actual: $shell['texts']
		);
	}//end testTheShellServesThePortalsWordsPerLanguage()

	public function testAPortalWithoutTextsServesNone(): void {
		$this->assertSame(expected: [], actual: (new PortalShell())->project(portal: [])['texts']);
		$this->assertSame(expected: [], actual: (new PortalTexts())->project(texts: 'nl'));
	}//end testAPortalWithoutTextsServesNone()

	public function testOnlyTextUnderALanguageCodeIsServed(): void {
		$texts = (new PortalTexts())->project(texts: [
			'dutch' => [self::PROMPT => 'Nee'],
			'nl-be' => [
				self::PROMPT => 'Geef een e-mailadres.',
				'Number'     => 7,
				'Empty'      => '  ',
				'Long'       => str_repeat('a', 1001),
			],
			'en'    => 'not a list',
			'de'    => [],
		]);

		$this->assertSame(expected: ['nl-be' => [self::PROMPT => 'Geef een e-mailadres.']], actual: $texts);
	}//end testOnlyTextUnderALanguageCodeIsServed()

	public function testAtMostTwoHundredStringsPerLanguageAreServed(): void {
		$many = [];
		for ($i = 0; $i < 250; $i++) {
			$many['Text '.$i] = 'Tekst '.$i;
		}

		$this->assertCount(expectedCount: 200, haystack: (new PortalTexts())->project(texts: ['nl' => $many])['nl']);
	}//end testAtMostTwoHundredStringsPerLanguageAreServed()
}//end class
