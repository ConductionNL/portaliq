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

	/**
	 * A text-only and a nullable text property holding a structure go back as JSON text.
	 *
	 * @return void
	 */
	public function testATextPropertyHoldingAStructureGoesBackAsText(): void {
		$row = $this->encode(
			schema: self::SCHEMA,
			row: ['statusHistory' => [['status' => 'é/1']], 'activity' => ['a' => 1], 'note' => 'plain'],
			written: []
		);

		$this->assertSame(expected: '[{"status":"é/1"}]', actual: $row['statusHistory']);
		$this->assertSame(expected: '{"a":1}', actual: $row['activity']);
		$this->assertSame(expected: 'plain', actual: $row['note']);
	}//end testATextPropertyHoldingAStructureGoesBackAsText()

	/**
	 * A field the write sets is sent as written, so the store still judges it.
	 *
	 * @return void
	 */
	public function testAFieldTheWriteSetsIsSentAsWritten(): void {
		$row = $this->encode(schema: self::SCHEMA, row: ['statusHistory' => ['x']], written: ['statusHistory' => ['x']]);

		$this->assertSame(expected: ['x'], actual: $row['statusHistory']);
	}//end testAFieldTheWriteSetsIsSentAsWritten()

	/**
	 * Other types, loose definitions, undeclared keys and an unreadable schema change nothing.
	 *
	 * @return void
	 */
	public function testOtherTypesAndUnreadableSchemasChangeNothing(): void {
		$row = ['tags' => ['woo'], 'geometry' => ['type' => 'Point'], 'loose' => ['k'], 'undeclared' => ['k']];

		$this->assertSame(expected: $row, actual: $this->encode(schema: self::SCHEMA, row: $row, written: []));
		$this->assertSame(
			expected: ['statusHistory' => ['x']],
			actual: $this->encode(schema: null, row: ['statusHistory' => ['x']], written: [])
		);
	}//end testOtherTypesAndUnreadableSchemasChangeNothing()

	/**
	 * Run the trait's encoding.
	 *
	 * @param array<string, mixed>|null $schema  The schema definition.
	 * @param array<string, mixed>      $row     The row to save.
	 * @param array<string, mixed>      $written The fields the write set.
	 *
	 * @return array<string, mixed>
	 */
	private function encode(?array $schema, array $row, array $written): array {
		$subject = new class {
			use TextPropertiesAsText {
				textPropertiesAsText as public;
			}
		};

		return $subject->textPropertiesAsText(schema: $schema, row: $row, written: $written);
	}//end encode()
}//end class
