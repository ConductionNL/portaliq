<?php

/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Cms;

use OCA\Portaliq\Service\Cms\GridBlockReference;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * The reference a grid cell keeps to an app's block, and which block it names.
 */
#[CoversClass(GridBlockReference::class)]
class GridBlockReferenceTest extends TestCase {

	/**
	 * A block that gathers its rows keeps that in its reference, and the
	 * reference names that block and no block of another type or collection.
	 *
	 * @return void
	 */
	public function testATogetherBlockIsNamedByTypeCollectionAndTogetherness(): void {
		$refs  = new GridBlockReference();
		$block = ['type' => 'list', 'collection' => 'zaken', 'together' => true];
		$ref   = $refs->reference(block: $block, app: 'dossiq', pageId: 'home');

		$this->assertSame(['app' => 'dossiq', 'page' => 'home', 'type' => 'list', 'collection' => 'zaken', 'blockTogether' => true], $ref);
		$this->assertTrue($refs->matches(ref: $ref, block: $block, app: 'dossiq', pageId: 'home'));
		$this->assertFalse($refs->matches(ref: $ref, block: ['type' => 'list', 'collection' => 'zaken'], app: 'dossiq', pageId: 'home'));
		$this->assertFalse($refs->matches(ref: $ref, block: (['type' => 'detail'] + $block), app: 'dossiq', pageId: 'home'));
		$this->assertFalse($refs->matches(ref: $ref, block: (['collection' => 'other'] + $block), app: 'dossiq', pageId: 'home'));
		$this->assertFalse($refs->matches(ref: $ref, block: $block, app: 'dossiq', pageId: 'other'));
	}//end testATogetherBlockIsNamedByTypeCollectionAndTogetherness()
}//end class
