<?php

/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Cms;

use OCA\Portaliq\Service\Cms\MediaReferenceCheck;
use OCA\Portaliq\Service\Cms\MediaReferences;
use OCA\Portaliq\Service\Cms\PortalImageField;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * A portal image field is the address the site can load: a plain value as stored,
 * a media reference as the published item's address, '' when it does not resolve.
 *
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-site-head-and-the-hero-use-the-portals-images-req-pia-002
 */
#[CoversClass(PortalImageField::class)]
#[UsesClass(MediaReferenceCheck::class)]
class PortalImageFieldTest extends TestCase {

	public function testAPlainValueIsSentAsStored(): void {
		$field = new PortalImageField();

		$this->assertSame('/img/logo.svg', $field->resolve(portal: ['logo' => '/img/logo.svg'], field: 'logo'));
	}//end testAPlainValueIsSentAsStored()

	public function testAMissingOrNonStringFieldIsEmpty(): void {
		$field = new PortalImageField();

		$this->assertSame('', $field->resolve(portal: [], field: 'logo'));
		$this->assertSame('', $field->resolve(portal: ['logo' => ['x']], field: 'logo'));
	}//end testAMissingOrNonStringFieldIsEmpty()

	public function testAMediaReferenceWithoutMediaIsEmpty(): void {
		$field = new PortalImageField();

		$this->assertSame('', $field->resolve(portal: ['logo' => MediaReferences::PREFIX . 'abc'], field: 'logo'));
	}//end testAMediaReferenceWithoutMediaIsEmpty()

	public function testAMediaReferenceResolvesThroughThePortalsMedia(): void {
		$media = $this->createMock(MediaReferences::class);
		$media->expects($this->once())->method('image')
			->with('acme', MediaReferences::PREFIX . 'abc')
			->willReturn('/p/acme/media/abc');
		$field = new PortalImageField(media: $media);

		$this->assertSame(
			'/p/acme/media/abc',
			$field->resolve(portal: ['slug' => 'acme', 'heroImage' => MediaReferences::PREFIX . 'abc'], field: 'heroImage')
		);
	}//end testAMediaReferenceResolvesThroughThePortalsMedia()
}//end class
