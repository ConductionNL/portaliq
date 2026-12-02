<?php

/**
 * MediaReferenceCheck: a stored value is a media library reference only when
 * it is a string with the `media:` prefix.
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
 * @spec openspec/specs/site-page-seo-history-and-media/spec.md
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Cms;

use OCA\Portaliq\Service\Cms\MediaReferenceCheck;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * Tells a media library reference from any other stored value.
 */
#[CoversClass(MediaReferenceCheck::class)]
final class MediaReferenceCheckTest extends TestCase {

	/**
	 * Only a string starting with `media:` is a reference.
	 *
	 * @return void
	 */
	public function testOnlyAPrefixedStringIsAReference(): void {
		$check = new MediaReferenceCheck();
		$this->assertTrue(condition: $check->isReference(value: 'media:abc-1'));
		$this->assertFalse(condition: $check->isReference(value: 'https://example.org/a.png'));
		$this->assertFalse(condition: $check->isReference(value: ' media:abc-1'));
		$this->assertFalse(condition: $check->isReference(value: null));
		$this->assertFalse(condition: $check->isReference(value: ['media:abc-1']));
	}//end testOnlyAPrefixedStringIsAReference()
}//end class
