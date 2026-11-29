<?php

/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service;

use OCA\Portaliq\Service\TextPropertiesAsText;
use PHPUnit\Framework\TestCase;

/**
 * A text-only property the store read back as a structure goes back as text;
 * nothing else changes.
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-an-update-must-send-a-stored-text-property-back-as-text
 */
class TextPropertiesAsTextTest extends TestCase {

	private const SCHEMA = [
		'properties' => [
			'statusHistory' => ['type' => 'string'],
			'activity' => ['type' => ['string', 'null']],
			'note' => ['type' => 'string'],
			'tags' => ['type' => 'array'],
			'geometry' => ['type' => ['string', 'object']],
			'loose' => 'not a definition',
		],
	];

	public function testATextPropertyHoldingAStructureGoesBackAsText(): void {
		$row = (new TextPropertiesAsText())->encode(
			schema: self::SCHEMA,
			row: ['statusHistory' => [['status' => 'é/1']], 'activity' => ['a' => 1], 'note' => 'plain'],
			written: []
		);

		$this->assertSame('[{"status":"é/1"}]', $row['statusHistory']);
		$this->assertSame('{"a":1}', $row['activity']);
		$this->assertSame('plain', $row['note']);
	}//end testATextPropertyHoldingAStructureGoesBackAsText()

	public function testAFieldTheWriteSetsIsSentAsWritten(): void {
		$row = (new TextPropertiesAsText())->encode(
			schema: self::SCHEMA,
			row: ['statusHistory' => ['x']],
			written: ['statusHistory' => ['x']]
		);

		$this->assertSame(['x'], $row['statusHistory']);
	}//end testAFieldTheWriteSetsIsSentAsWritten()

	public function testOtherTypesAndUnreadableSchemasChangeNothing(): void {
		$row = ['tags' => ['woo'], 'geometry' => ['type' => 'Point'], 'loose' => ['k'], 'undeclared' => ['k']];

		$this->assertSame($row, (new TextPropertiesAsText())->encode(schema: self::SCHEMA, row: $row, written: []));
		$this->assertSame(['statusHistory' => ['x']], (new TextPropertiesAsText())->encode(schema: null, row: ['statusHistory' => ['x']], written: []));
	}//end testOtherTypesAndUnreadableSchemasChangeNothing()
}//end class
