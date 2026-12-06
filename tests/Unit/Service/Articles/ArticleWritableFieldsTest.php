<?php

/**
 * ArticleWritableFields: only the fields a client may write leave a request.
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

use OCA\Portaliq\Service\Articles\ArticleWritableFields;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * Keeps the writable fields of an article request.
 */
#[CoversClass(ArticleWritableFields::class)]
final class ArticleWritableFieldsTest extends TestCase {

	/**
	 * Text fields are trimmed and kept; fields the server owns are dropped.
	 *
	 * @return void
	 */
	public function testTextFieldsAreTrimmedAndServerFieldsDropped(): void {
		$clean = (new ArticleWritableFields())->writableOf(payload: [
			'title'       => '  Een titel ',
			'summary'     => 12,
			'status'      => 'published',
			'author'      => 'someone',
			'publishedAt' => '2026-01-01',
		]);

		$this->assertSame(expected: ['title' => 'Een titel', 'summary' => '12'], actual: $clean);
	}//end testTextFieldsAreTrimmedAndServerFieldsDropped()

	/**
	 * A text field that is not a scalar is dropped.
	 *
	 * @return void
	 */
	public function testANonScalarTextFieldIsDropped(): void {
		$this->assertSame(expected: [], actual: (new ArticleWritableFields())->writableOf(payload: ['body' => ['x'], 'slug' => null]));
	}//end testANonScalarTextFieldIsDropped()

	/**
	 * List fields are kept only as lists, re-indexed.
	 *
	 * @return void
	 */
	public function testListFieldsAreKeptOnlyAsLists(): void {
		$clean = (new ArticleWritableFields())->writableOf(payload: ['tags' => ['a' => 'x', 'b' => 'y'], 'links' => 'not a list']);

		$this->assertSame(expected: ['tags' => ['x', 'y']], actual: $clean);
	}//end testListFieldsAreKeptOnlyAsLists()
}//end class
