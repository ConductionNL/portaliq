<?php

/**
 * Unit tests for ExampleSiteMedia.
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

namespace OCA\Portaliq\Tests\Unit\Service\ExampleSite;

use OCA\Portaliq\Service\ExampleSite\ExampleSiteMedia;
use OCA\Portaliq\Service\FileAttachment;
use OCA\Portaliq\Service\PortalFileWriter;
use PHPUnit\Framework\TestCase;

/**
 * A shipped file is found only under a safe name, attached only once its item
 * was created this run, and every news photo of a known title names the item's id.
 */
class ExampleSiteMediaTest extends TestCase {
	/**
	 * A shipped photo is found; an unsafe name or slug and a missing file are not.
	 *
	 * @spec openspec/changes/example-site-media/specs/example-site/spec.md#requirement-the-example-site-shows-a-rights-free-photo-with-each-news-item
	 *
	 * @return void
	 */
	public function testPathOfFindsOnlyASafeShippedFile(): void {
		$media = new ExampleSiteMedia();

		$found = (string)$media->pathOf(slug: 'zuiddrecht', file: 'havenpark.jpg');
		$this->assertStringEndsWith(suffix: '/Settings/sites/zuiddrecht-media/havenpark.jpg', string: $found);
		$this->assertNull(actual: $media->pathOf(slug: 'zuiddrecht', file: '../zuiddrecht.json'));
		$this->assertNull(actual: $media->pathOf(slug: '../sites/zuiddrecht', file: 'havenpark.jpg'));
		$this->assertNull(actual: $media->pathOf(slug: 'zuiddrecht', file: ''));
		$this->assertNull(actual: $media->pathOf(slug: 'zuiddrecht', file: 'absent.jpg'));
	}//end testPathOfFindsOnlyASafeShippedFile()

	/**
	 * Only an item created this run gets its file; the news photo of a known title
	 * becomes `media:<id>`, an unknown one stays as declared, and no `file` key is left.
	 *
	 * @spec openspec/changes/example-site-media/specs/example-site/spec.md#requirement-the-example-site-shows-a-rights-free-photo-with-each-news-item
	 *
	 * @return void
	 */
	public function testPlacedAttachesNewItemsAndNamesThemInTheNews(): void {
		$attached = [];
		$writer   = $this->createMock(PortalFileWriter::class);
		$writer->method('attachFile')->willReturnCallback(
			function (FileAttachment $attachment) use (&$attached): array {
				[$register, $schema, $id, $fileName, $content] = [$attachment->register, $attachment->schema, $attachment->id, $attachment->fileName, $attachment->content];
				$attached[] = [$schema, $id, $fileName];

				return ['id' => 1];
			}
		);

		$site = [
			'id'    => 'zuiddrecht',
			'media' => [
				['title' => 'Havenpark', 'file' => 'havenpark.jpg'],
				['title' => 'Stadskantoor', 'file' => 'stadskantoor.jpg'],
			],
			'news'  => [
				['title' => 'A', 'photoRefs' => ['media:Havenpark']],
				['title' => 'B', 'photoRefs' => ['media:Elsewhere', 'https://example.org/x.jpg']],
			],
		];

		$placed = (new ExampleSiteMedia(files: $writer))->placed(
			site: $site,
			installed: ['ids' => ['Havenpark' => 'm-1', 'Stadskantoor' => 'm-2'], 'created' => ['Havenpark']]
		);

		$this->assertSame(expected: [['media', 'm-1', 'havenpark.jpg']], actual: $attached);
		$this->assertSame(expected: ['media:m-1'], actual: $placed['news'][0]['photoRefs']);
		$this->assertSame(expected: ['media:Elsewhere', 'https://example.org/x.jpg'], actual: $placed['news'][1]['photoRefs']);
		$this->assertSame(expected: [['title' => 'Havenpark'], ['title' => 'Stadskantoor']], actual: $placed['media']);
	}//end testPlacedAttachesNewItemsAndNamesThemInTheNews()

	/**
	 * Without a file writer nothing is attached, and the answer says so.
	 *
	 * @return void
	 */
	public function testAttachWithoutAWriterAttachesNothing(): void {
		$media = new ExampleSiteMedia();

		$this->assertFalse(condition: $media->attach(id: 'm-1', path: (string)$media->pathOf(slug: 'zuiddrecht', file: 'havenpark.jpg')));
	}//end testAttachWithoutAWriterAttachesNothing()
}//end class
