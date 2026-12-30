<?php

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Cms;

use OCA\Portaliq\Service\Cms\ResidentMenuDescriptions;
use PHPUnit\Framework\TestCase;

/**
 * The one-line descriptions of the resident menu keep only well-formed items, languages and texts.
 *
 * @spec openspec/specs/site-resident-menu/spec.md#requirement-a-portal-may-draw-the-resident-menu-in-the-header-bar
 */
class ResidentMenuDescriptionsTest extends TestCase {

	/**
	 * Something that is not a list of items gives no descriptions.
	 *
	 * @return void
	 */
	public function testANonArrayDeclarationGivesNothing(): void {
		$descriptions = new ResidentMenuDescriptions();

		$this->assertSame([], $descriptions->project(declared: null));
		$this->assertSame([], $descriptions->project(declared: 'text'));
		$this->assertSame([], $descriptions->project(declared: []));

	}//end testANonArrayDeclarationGivesNothing()

	/**
	 * A text per language is kept, trimmed, for an item name, a theme item and a route.
	 *
	 * @return void
	 */
	public function testItemNamesThemeItemsAndRoutesKeepTheirTrimmedTexts(): void {
		$out = (new ResidentMenuDescriptions())->project(
			declared: [
				'my-cases'          => ['nl' => '  Je lopende zaken ', 'en-GB' => 'Your open cases'],
				'__theme__:support' => ['nl' => 'Hulp'],
				'/mijn/zaken'       => ['nl' => 'Alle zaken'],
			]
		);

		$this->assertSame(
			[
				'my-cases'          => ['nl' => 'Je lopende zaken', 'en-GB' => 'Your open cases'],
				'__theme__:support' => ['nl' => 'Hulp'],
				'/mijn/zaken'       => ['nl' => 'Alle zaken'],
			],
			$out
		);

	}//end testItemNamesThemeItemsAndRoutesKeepTheirTrimmedTexts()

	/**
	 * Bad item names, bad language codes and empty or non-text texts are dropped, and an item left bare is dropped too.
	 *
	 * @return void
	 */
	public function testMalformedEntriesAreDropped(): void {
		$out = (new ResidentMenuDescriptions())->project(
			declared: [
				'Bad Name!'   => ['nl' => 'x'],
				'//evil.test' => ['nl' => 'x'],
				'0'           => ['nl' => 'integer key stays out of string names'],
				'good'        => ['nl' => 'ok', 'dutch' => 'bad locale', 'fr' => '   ', 'de' => ['array'], 'it' => 5],
				'only-bad'    => ['xx1' => 'no'],
				'not-list'    => 'text',
			]
		);

		$this->assertSame(['good' => ['nl' => 'ok', 'it' => '5']], $out);

	}//end testMalformedEntriesAreDropped()

	/**
	 * At most MAX_DESCRIBED items are read.
	 *
	 * @return void
	 */
	public function testOnlyTheFirstFortyItemsAreRead(): void {
		$declared = [];
		for ($i = 1; $i <= 45; $i++) {
			$declared['item-' . $i] = ['nl' => 'tekst ' . $i];
		}

		$out = (new ResidentMenuDescriptions())->project(declared: $declared);

		$this->assertCount(ResidentMenuDescriptions::MAX_DESCRIBED, $out);
		$this->assertArrayHasKey('item-40', $out);
		$this->assertArrayNotHasKey('item-41', $out);

	}//end testOnlyTheFirstFortyItemsAreRead()
}//end class
