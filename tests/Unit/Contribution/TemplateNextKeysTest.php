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
}//end class
