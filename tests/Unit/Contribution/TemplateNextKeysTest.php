<?php

/**
 * TemplateNextKeys: the `next` lookup of a text block filled from the record.
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Contribution
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @link https://conduction.nl
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Contribution;

use OCA\Portaliq\Contribution\TemplateNextKeys;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * Tests for TemplateNextKeys.
 */
#[CoversClass(TemplateNextKeys::class)]
class TemplateNextKeysTest extends TestCase {

	/**
	 * A collection that declares no projected fields accepts any well-formed
	 * field name; one that does refuses a field it does not project.
	 *
	 * @return void
	 */
	public function testProjectedFieldsNarrowOnlyWhenDeclared(): void {
		$block = [
			'template' => 'Status: {{ status }}',
			'next' => ['collection' => 'steps', 'startField' => 'start', 'titleField' => 'title', 'recordField' => 'zaak', 'recordGroupsField' => '1bad'],
		];

		$open = (new TemplateNextKeys())->keys(block: $block, collectionIds: ['steps'], collections: [['id' => 'other', 'fields' => ['x']]]);
		$narrow = (new TemplateNextKeys())->keys(block: $block, collectionIds: ['steps'], collections: [['id' => 'steps', 'fields' => ['start', 7]]]);

		$this->assertSame(['next' => ['collection' => 'steps', 'startField' => 'start', 'titleField' => 'title', 'recordField' => 'zaak']], $open);
		$this->assertSame([], $narrow);
	}//end testProjectedFieldsNarrowOnlyWhenDeclared()

	/**
	 * A block without a text template, a `next` that is not a list, a collection of another
	 * contribution and a `next` that narrows to no record all answer no keys.
	 *
	 * @return void
	 */
	public function testAMalformedNextAnswersNoKeys(): void {
		$next  = ['collection' => 'steps', 'startField' => 'start', 'titleField' => 'title', 'recordField' => 'zaak'];
		$keys  = new TemplateNextKeys();
		$cases = [
			'no template'      => [['next' => $next], ['steps']],
			'next not a list'  => [['template' => 'x', 'next' => 'steps'], ['steps']],
			'foreign collection' => [['template' => 'x', 'next' => $next], ['other']],
			'no narrowing'     => [['template' => 'x', 'next' => ['collection' => 'steps', 'startField' => 'start', 'titleField' => 'title']], ['steps']],
			'title not a field' => [['template' => 'x', 'next' => array_merge($next, ['titleField' => '1bad'])], ['steps']],
		];

		foreach ($cases as $name => [$block, $ids]) {
			$this->assertSame(expected: [], actual: $keys->keys(block: $block, collectionIds: $ids, collections: []), message: $name);
		}
	}//end testAMalformedNextAnswersNoKeys()
}//end class
