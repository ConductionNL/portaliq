<?php

/**
 * ArticleSlugText: a title or a client's slug becomes a slug.
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Service\Articles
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
 * @spec openspec/changes/archive/2026-11-24-marketing-articles-from-pipelinq/specs/marketing-articles/spec.md#requirement-an-article-holds-its-body-as-markdown-and-its-own-identity
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Articles;

use OCA\Portaliq\Service\Articles\ArticleSlugText;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * Turns a title or a client's slug into a slug.
 */
#[CoversClass(ArticleSlugText::class)]
final class ArticleSlugTextTest extends TestCase {

	/**
	 * Lower case, runs of other characters become one dash, no dash at the ends.
	 *
	 * @return void
	 */
	public function testATitleBecomesALowerCaseDashedSlug(): void {
		$this->assertSame(expected: 'nieuw-in-de-wijk-2026', actual: (new ArticleSlugText())->slugOf(value: '  Nieuw in de wijk: 2026! '));
	}//end testATitleBecomesALowerCaseDashedSlug()

	/**
	 * Accents are written in ASCII where the platform can.
	 *
	 * @return void
	 */
	public function testAccentsAreWrittenInAscii(): void {
		$slug = (new ArticleSlugText())->slugOf(value: 'Café');

		$this->assertMatchesRegularExpression(pattern: '/^caf[a-z-]*$/', string: $slug);
	}//end testAccentsAreWrittenInAscii()

	/**
	 * Nothing usable left answers an empty slug.
	 *
	 * @return void
	 */
	public function testNothingUsableAnswersEmpty(): void {
		$this->assertSame(expected: '', actual: (new ArticleSlugText())->slugOf(value: '!!! ---'));
	}//end testNothingUsableAnswersEmpty()

	/**
	 * A slug is at most 255 characters and never ends on a dash.
	 *
	 * @return void
	 */
	public function testASlugIsAtMost255Characters(): void {
		$slug = (new ArticleSlugText())->slugOf(value: str_repeat('a', 254) . ' b');

		$this->assertSame(expected: str_repeat('a', 254), actual: $slug);
	}//end testASlugIsAtMost255Characters()

	/**
	 * Bytes iconv cannot read are slugged as they are, keeping their ASCII
	 * letters, instead of losing the whole value.
	 *
	 * @return void
	 */
	public function testUnreadableBytesFallBackToTheRawValue(): void {
		$notices = [];
		set_error_handler(static function (int $errno, string $errstr) use (&$notices): bool {
			$notices[] = $errstr;
			return true;
		});
		try {
			$slug = (new ArticleSlugText())->slugOf(value: "Ab\xffCd");
		} finally {
			restore_error_handler();
		}

		$this->assertSame(expected: 'ab-cd', actual: $slug);
		$this->assertNotSame(expected: [], actual: $notices);
	}//end testUnreadableBytesFallBackToTheRawValue()
}//end class
