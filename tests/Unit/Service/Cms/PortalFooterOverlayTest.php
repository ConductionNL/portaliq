<?php

/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Cms;

use OCA\Portaliq\Service\Cms\PortalFooterOverlay;
use PHPUnit\Framework\TestCase;

/**
 * Each language of footer.translations is written over the site's own footer.
 *
 * @spec openspec/specs/site-chrome/spec.md#requirement-the-footer-may-speak-each-language-of-the-site
 */
class PortalFooterOverlayTest extends TestCase {

	public function testALanguageOverwritesTheSitesFooterAndKeepsTheRest(): void {
		$footer = [
			'description'  => 'Own',
			'colophon'     => 'Own colophon',
			'translations' => ['nl' => ['description' => 'Eigen']],
		];

		$out = (new PortalFooterOverlay())->languages(footer: $footer);

		$this->assertSame(['nl'], array_keys($out));
		$this->assertSame('Eigen', $out['nl']['description']);
		$this->assertSame('Own colophon', $out['nl']['colophon']);
		$this->assertArrayNotHasKey('translations', $out['nl']);
	}

	public function testTheButtonIsMergedKeyByKeySoALabelKeepsTheAddress(): void {
		$footer = [
			'cta'          => ['label' => 'Contact', 'url' => '/contact'],
			'translations' => ['en-GB' => ['cta' => ['label' => 'Get in touch']]],
		];

		$out = (new PortalFooterOverlay())->languages(footer: $footer);

		$this->assertSame(['label' => 'Get in touch', 'url' => '/contact'], $out['en-GB']['cta']);
	}

	public function testBadLanguageTagsAndNonBlockOverlaysAreLeftOut(): void {
		$footer = [
			'translations' => [
				'english' => ['description' => 'x'],
				'nl'      => 'text',
				'de'      => ['description' => 'Hallo'],
				0         => ['description' => 'y'],
			],
		];

		$out = (new PortalFooterOverlay())->languages(footer: $footer);

		$this->assertSame(['de'], array_keys($out));
	}

	public function testAFooterWithoutTranslationsGivesNothing(): void {
		$this->assertSame([], (new PortalFooterOverlay())->languages(footer: ['description' => 'x']));
		$this->assertSame([], (new PortalFooterOverlay())->languages(footer: ['translations' => 'nope']));
	}
}
