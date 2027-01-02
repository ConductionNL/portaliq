<?php

/**
 * Tests for MediaReferencePrefix: the text in front of a library item's id in a page.
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @spec openspec/specs/site-page-seo-history-and-media/spec.md
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Cms;

use OCA\Portaliq\Service\Cms\MediaReferencePrefix;
use OCA\Portaliq\Service\Cms\MediaReferences;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * @spec openspec/specs/site-page-seo-history-and-media/spec.md
 */
#[CoversClass(MediaReferencePrefix::class)]
class MediaReferencePrefixTest extends TestCase {

	/**
	 * Pages in storage keep pointing at items: the prefix is still media:.
	 *
	 * @return void
	 */
	public function testThePrefixIsTheOneStoredInPages(): void {
		$this->assertSame(expected: 'media:', actual: MediaReferencePrefix::VALUE);
	}//end testThePrefixIsTheOneStoredInPages()

	/**
	 * The resolving class names the same prefix.
	 *
	 * @return void
	 */
	public function testTheResolverNamesTheSamePrefix(): void {
		$this->assertSame(expected: MediaReferencePrefix::VALUE, actual: MediaReferences::PREFIX);
	}//end testTheResolverNamesTheSamePrefix()
}//end class
