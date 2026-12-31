<?php

/**
 * Unit tests for SignInWords.
 *
 * SPDX-License-Identifier: EUPL-1.2
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 *
 * @category  Test
 * @package   OCA\Portaliq
 * @author    Conduction <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 * @link      https://portaliq.conduction.nl
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Cms;

use OCA\Portaliq\Service\Cms\SignInWords;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * The plain-text helpers the sign-in projection reads authored values with.
 */
#[CoversClass(SignInWords::class)]
class SignInWordsTest extends TestCase {

	/**
	 * A field that knows one value keeps it, trimmed; anything else is empty.
	 *
	 * @return void
	 */
	public function testOneOfKeepsOnlyTheAllowedValue(): void {
		$words = new SignInWords();

		$this->assertSame(expected: 'split', actual: $words->oneOf(value: ' split ', allowed: 'split'));
		$this->assertSame(expected: '', actual: $words->oneOf(value: 'grid', allowed: 'split'));
		$this->assertSame(expected: '', actual: $words->oneOf(value: ['split'], allowed: 'split'));
		$this->assertSame(expected: '', actual: $words->oneOf(value: null, allowed: 'split'));
	}//end testOneOfKeepsOnlyTheAllowedValue()


	/**
	 * A list keeps its trimmed strings that say something, in order; a non-list gives nothing.
	 *
	 * @return void
	 */
	public function testStringsKeepsTheStringsThatSaySomething(): void {
		$words = new SignInWords();

		$this->assertSame(
			expected: ['ISO 27001', 'NEN 7510'],
			actual: $words->strings(source: [' ISO 27001 ', '  ', 42, ['x'], null, 'NEN 7510'])
		);
		$this->assertSame(expected: [], actual: $words->strings(source: 'ISO 27001'));
		$this->assertSame(expected: [], actual: $words->strings(source: []));
	}//end testStringsKeepsTheStringsThatSaySomething()

	public function testButtonsKeepOnlyThoseWithALabelAndOnlyAFollowableAddress(): void {
		$words   = new SignInWords();
		$buttons = [
			['label' => ' Inloggen ', 'href' => '/mijn', 'ignored' => 'x'],
			['label' => 'Extern', 'href' => 'https://example.org/a'],
			['label' => 'Mail', 'href' => 'mailto:a@b.nl'],
			['label' => 'Protocol relative', 'href' => '//evil.example'],
			['label' => 'Script', 'href' => 'javascript:alert(1)'],
			['label' => '', 'href' => '/zonder-label'],
			'not a button',
		];

		$this->assertSame(
			[
				['label' => 'Inloggen', 'href' => '/mijn'],
				['label' => 'Extern', 'href' => 'https://example.org/a'],
				['label' => 'Mail', 'href' => 'mailto:a@b.nl'],
				['label' => 'Protocol relative'],
				['label' => 'Script'],
			],
			$words->buttons($buttons, ['label', 'href'])
		);
		$this->assertSame([], $words->buttons(null, ['label']));
		$this->assertSame([], $words->buttons('x', ['label']));
	}//end testButtonsKeepOnlyThoseWithALabelAndOnlyAFollowableAddress()

	/**
	 * A link stays whole: with a label and a followable destination, or not at all.
	 *
	 * @return void
	 */
	public function testALinkStaysOnlyWithALabelAndAFollowableDestination(): void {
		$words = new SignInWords();

		$this->assertSame(
			['text' => 'x', 'linkLabel' => 'Kijk', 'linkHref' => '/demo-toegang'],
			$words->withFollowableLink(texts: ['text' => 'x', 'linkLabel' => 'Kijk', 'linkHref' => '/demo-toegang'], labelKey: 'linkLabel', hrefKey: 'linkHref')
		);
		$this->assertSame(
			['text' => 'x'],
			$words->withFollowableLink(texts: ['text' => 'x', 'linkLabel' => 'Kijk', 'linkHref' => 'javascript:alert(1)'], labelKey: 'linkLabel', hrefKey: 'linkHref')
		);
		$this->assertSame(['text' => 'x'], $words->withFollowableLink(texts: ['text' => 'x', 'linkHref' => '/a'], labelKey: 'linkLabel', hrefKey: 'linkHref'));
	}//end testALinkStaysOnlyWithALabelAndAFollowableDestination()
}//end class
