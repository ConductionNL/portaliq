<?php

/**
 * PortalSiteText: trimmed, length-capped text, text per language tag and a
 * link to a page of the site.
 *
 * @category Tests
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
 * @spec openspec/changes/overview-facts-check-and-aside/specs/portal-contribution-contract/spec.md
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Cms;

use OCA\Portaliq\Service\Cms\PortalSiteText;
use PHPUnit\Framework\TestCase;

/**
 * The portal site text helper.
 */
class PortalSiteTextTest extends TestCase {
	/**
	 * Text is trimmed and cut to the length.
	 *
	 * @return void
	 */
	public function testTextIsTrimmedAndCapped(): void {
		$text = new PortalSiteText();
		$this->assertSame(expected: 'hello', actual: $text->text(value: "  hello \n", length: 50));
		$this->assertSame(expected: 'hel', actual: $text->text(value: 'hello', length: 3));
		$this->assertSame(expected: 'éé', actual: $text->text(value: 'ééé', length: 2));
	}//end testTextIsTrimmedAndCapped()

	/**
	 * Anything that is not a scalar is empty text.
	 *
	 * @return void
	 */
	public function testNonScalarTextIsEmpty(): void {
		$text = new PortalSiteText();
		$this->assertSame(expected: '', actual: $text->text(value: ['a'], length: 10));
		$this->assertSame(expected: '', actual: $text->text(value: null, length: 10));
		$this->assertSame(expected: '12', actual: $text->text(value: 12, length: 10));
	}//end testNonScalarTextIsEmpty()

	/**
	 * Only well-formed language tags with text are kept.
	 *
	 * @return void
	 */
	public function testPerLanguageKeepsOnlyLanguageTagsWithText(): void {
		$text = new PortalSiteText();
		$values = ['en' => ' Apps ', 'nl-NL' => 'Toepassingen', 'EN' => 'Upper', 'english' => 'Long', 'de' => '   ', 'fr' => ['x'], 0 => 'zero'];
		$this->assertSame(expected: ['en' => 'Apps', 'nl-NL' => 'Toepassingen'], actual: $text->perLanguage(values: $values, length: 40));
		$this->assertSame(expected: [], actual: $text->perLanguage(values: 'en', length: 40));
	}//end testPerLanguageKeepsOnlyLanguageTagsWithText()

	/**
	 * A link with a label and a local route keeps its labels per language.
	 *
	 * @return void
	 */
	public function testLinkKeepsLabelRouteAndLabels(): void {
		$text = new PortalSiteText();
		$link = ['label' => ' Apps ', 'route' => '/mijn/apps', 'labels' => ['en' => 'Apps']];
		$this->assertSame(expected: ['label' => 'Apps', 'route' => '/mijn/apps', 'labels' => ['en' => 'Apps']], actual: $text->link(link: $link));
		$this->assertSame(expected: ['label' => 'Apps', 'route' => '/mijn/apps'], actual: $text->link(link: ['label' => 'Apps', 'route' => '/mijn/apps']));
	}//end testLinkKeepsLabelRouteAndLabels()

	/**
	 * A link without a label, or with a route that leaves the site, is dropped.
	 *
	 * @return void
	 */
	public function testLinkIsDroppedWhenLabelOrRouteIsUnusable(): void {
		$text = new PortalSiteText();
		$this->assertSame(expected: [], actual: $text->link(link: 'nope'));
		$this->assertSame(expected: [], actual: $text->link(link: ['route' => '/a']));
		$this->assertSame(expected: [], actual: $text->link(link: ['label' => 'A', 'route' => 'https://evil.example']));
		$this->assertSame(expected: [], actual: $text->link(link: ['label' => 'A', 'route' => '//evil.example']));
		$this->assertSame(expected: [], actual: $text->link(link: ['label' => 'A', 'route' => '/has space']));
	}//end testLinkIsDroppedWhenLabelOrRouteIsUnusable()

	/**
	 * A link label is capped at 80 characters.
	 *
	 * @return void
	 */
	public function testLinkLabelIsCappedAtEighty(): void {
		$text = new PortalSiteText();
		$link = $text->link(link: ['label' => str_repeat('a', 120), 'route' => '/x']);
		$this->assertSame(expected: 80, actual: mb_strlen(string: $link['label']));
	}//end testLinkLabelIsCappedAtEighty()
}//end class
