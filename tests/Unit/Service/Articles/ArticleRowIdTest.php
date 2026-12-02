<?php

/**
 * ArticleRowId: an article's id is its uuid or id, from the row or its `@self`.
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

use OCA\Portaliq\Service\Articles\ArticleRowId;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * Reads an article row's own id.
 */
#[CoversClass(ArticleRowId::class)]
final class ArticleRowIdTest extends TestCase {

	/**
	 * The id comes from the row's uuid, else its id, else those under `@self`.
	 *
	 * @return void
	 */
	public function testTheIdComesFromTheRowOrItsSelf(): void {
		$ids = new ArticleRowId();
		$this->assertSame(expected: 'u-1', actual: $ids->idOf(row: ['uuid' => 'u-1', 'id' => 7]));
		$this->assertSame(expected: '7', actual: $ids->idOf(row: ['id' => 7]));
		$this->assertSame(expected: 's-1', actual: $ids->idOf(row: ['@self' => ['id' => 's-1']]));
		$this->assertSame(expected: '', actual: $ids->idOf(row: ['slug' => 'een']));
	}//end testTheIdComesFromTheRowOrItsSelf()
}//end class
