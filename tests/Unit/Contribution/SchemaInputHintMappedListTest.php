<?php

/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Contribution;

use OCA\Portaliq\Contribution\SchemaInputHintNormaliser;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * A field the action maps into a nested property reads its hints there, and a
 * list is sent as a list (array-field-sent-as-a-list). The case is dossiq's
 * Woo request: `documentSoorten` lands on `wooRequest.documentSoorten`, an
 * array of four kinds, and was sent as a string, which the store refused.
 *
 * @spec openspec/changes/archive/2026-11-29-array-field-sent-as-a-list/specs/site-forms/spec.md#requirement-a-field-that-holds-a-list-must-be-sent-as-a-list
 */
#[CoversClass(SchemaInputHintNormaliser::class)]
#[UsesClass(\OCA\Portaliq\Contribution\SchemaFieldProperty::class)]
#[UsesClass(\OCA\Portaliq\Contribution\ValueLabelsNormaliser::class)]
class SchemaInputHintMappedListTest extends TestCase {
	/**
	 * The case schema of the Woo request: title on top, the request nested.
	 *
	 * @return array<string, mixed>
	 */
	private function caseDefinition(): array {
		return ['properties' => [
			'title'      => ['type' => 'string'],
			'tags'       => ['type' => 'array', 'items' => ['type' => 'string']],
			'wooRequest' => ['type' => 'object', 'properties' => [
				'documentSoorten' => ['type' => 'array', 'items' => ['type' => 'string', 'enum' => ['besluiten', 'rapporten']]],
				'periodeVan'      => ['type' => 'string', 'format' => 'date'],
				'aantal'          => ['type' => 'integer'],
			]],
		]];
	}//end caseDefinition()

	/**
	 * A mapped field reads its nested property: a list gets valueType array and
	 * its items' enum as options, a date its date input, a number its type.
	 *
	 * @return void
	 */
	public function testAMappedFieldReadsItsNestedProperty(): void {
		$action = [
			'fieldMap' => [
				'onderwerp'       => 'title',
				'documentSoorten' => 'wooRequest.documentSoorten',
				'periodeVan'      => 'wooRequest.periodeVan',
				'aantal'          => 'wooRequest.aantal',
			],
		];
		$out = (new SchemaInputHintNormaliser())->apply(
			action: $action,
			whitelist: ['onderwerp', 'documentSoorten', 'periodeVan', 'aantal'],
			definition: $this->caseDefinition()
		);

		$this->assertSame(expected: 'array', actual: $out['fieldConfigs']['documentSoorten']['valueType']);
		$this->assertSame(
			expected: ['type' => 'static', 'options' => [['value' => 'besluiten', 'label' => 'Besluiten'], ['value' => 'rapporten', 'label' => 'Rapporten']]],
			actual: $out['optionsProviders']['documentSoorten']
		);
		$this->assertSame(expected: 'date', actual: $out['fieldConfigs']['periodeVan']['input']);
		$this->assertSame(expected: 'integer', actual: $out['fieldConfigs']['aantal']['valueType']);
		$this->assertArrayNotHasKey(key: 'onderwerp', array: ($out['fieldConfigs'] ?? []), message: 'a plain string gets no hint');
	}//end testAMappedFieldReadsItsNestedProperty()

	/**
	 * A top-level list is a list too, and the app's own options provider wins.
	 *
	 * @return void
	 */
	public function testATopLevelListIsAListAndTheAppsOptionsWin(): void {
		$action = [
			'fieldMap'         => ['documentSoorten' => 'wooRequest.documentSoorten'],
			'optionsProviders' => ['documentSoorten' => ['type' => 'static', 'options' => [['value' => 'alles', 'label' => 'Alles']]]],
		];
		$out = (new SchemaInputHintNormaliser())->apply(action: $action, whitelist: ['tags', 'documentSoorten'], definition: $this->caseDefinition());

		$this->assertSame(expected: 'array', actual: $out['fieldConfigs']['tags']['valueType']);
		$this->assertArrayNotHasKey(key: 'tags', array: $out['optionsProviders'], message: 'a list without an enum offers no options');
		$this->assertSame(expected: $action['optionsProviders']['documentSoorten'], actual: $out['optionsProviders']['documentSoorten']);
	}//end testATopLevelListIsAListAndTheAppsOptionsWin()

	/**
	 * A path that names nothing, or is no text, adds no hint.
	 *
	 * @return void
	 */
	public function testAPathThatNamesNothingAddsNoHint(): void {
		$action = ['fieldMap' => ['a' => 'wooRequest.missing', 'b' => 'title.deeper', 'c' => 7, 'd' => '']];
		$out = (new SchemaInputHintNormaliser())->apply(action: $action, whitelist: ['a', 'b', 'c', 'd'], definition: $this->caseDefinition());

		$this->assertSame(expected: $action, actual: $out);
	}//end testAPathThatNamesNothingAddsNoHint()
}//end class
