<?php

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Intake;

use OCA\Portaliq\Service\Intake\PortalFormFields;
use OCA\Portaliq\Service\Intake\PortalReferenceLists;
use OCA\Portaliq\Service\Intake\ProductVariants;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * Preparing a form's declared fields: presets, ordering and reference lists.
 */
#[CoversClass(PortalFormFields::class)]
class PortalFormFieldsTest extends TestCase {
	/**
	 * Fields are filtered, given their preset and ordered.
	 *
	 * @return void
	 */
	public function testFieldsAreFilteredPresetAndOrdered(): void {
		$out = (new PortalFormFields())->fieldsOf([
			'fields' => [
				['name' => 'b', 'order' => 2],
				'junk',
				['order' => 1],
				['name' => 'a', 'order' => 1],
			],
			'presets' => ['a' => 'x'],
		]);

		$this->assertSame(['a', 'b'], array_column($out, 'name'));
		$this->assertSame('x', $out[0]['preset']);
		$this->assertArrayNotHasKey('preset', $out[1]);
		$this->assertSame([], (new PortalFormFields())->fieldsOf(['fields' => 'nope']));
		$this->assertSame([], (new PortalFormFields())->fieldsOf([]));
	}//end testFieldsAreFilteredPresetAndOrdered()

	/**
	 * A reference-list option is replaced by the list's items; an empty list is flagged.
	 *
	 * @return void
	 */
	public function testReferenceLists(): void {
		$lists = $this->createMock(PortalReferenceLists::class);
		$lists->method('items')->willReturnCallback(static fn (string $list): array => ($list === 'known' ? [['value' => 'a']] : []));
		$fields = new PortalFormFields($lists);

		$out = $fields->fieldsOf(['fields' => [
			['name' => 'k', 'options' => ['referenceList' => 'known']],
			['name' => 'e', 'options' => ['referenceList' => 'empty']],
			['name' => 'plain', 'options' => [['value' => 1]]],
		]]);

		$this->assertSame([['value' => 'a']], $out[0]['options']);
		$this->assertArrayNotHasKey('referenceListEmpty', $out[0]);
		$this->assertSame([], $out[1]['options']);
		$this->assertTrue($out[1]['referenceListEmpty']);
		$this->assertSame([['value' => 1]], $out[2]['options']);

		$none = (new PortalFormFields())->fieldsOf(['fields' => [['name' => 'e', 'options' => ['referenceList' => 'x']]]]);
		$this->assertTrue($none[0]['referenceListEmpty']);
	}//end testReferenceLists()
	/**
	 * A productVariant field gets its product's variants on the form's
	 * portal as options; no variants, or no catalogue, close the field.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/archive/2026-12-02-data-lookups-and-checks-in-forms/tasks.md#t06
	 */
	public function testAProductVariantFieldOffersTheCataloguesVariants(): void {
		$offered  = [['value' => 'first-car', 'label' => 'Eerste auto, € 62,40 per jaar', 'description' => '']];
		$variants = $this->createMock(originalClassName: ProductVariants::class);
		$variants->expects(matcher: $this->any())->method(constraint: 'optionsOf')->willReturnCallback(
			callback: static function (string $portal, string $product) use ($offered): array {
				if ($portal === 'zuid' && $product === 'permit') {
					return $offered;
				}

				return [];
			}
		);
		$form = ['fields' => [
			['name' => 'v', 'type' => 'productVariant', 'product' => 'permit', 'options' => [['value' => 'forged']]],
			['name' => 'w', 'type' => 'productVariant', 'product' => 'unknown'],
		]];

		$out = (new PortalFormFields(variants: $variants))->fieldsOf(form: $form, portal: 'zuid');
		$this->assertSame(expected: $offered, actual: $out[0]['options']);
		$this->assertArrayNotHasKey(key: 'referenceListEmpty', array: $out[0]);
		$this->assertSame(expected: [], actual: $out[1]['options']);
		$this->assertTrue(condition: $out[1]['referenceListEmpty']);

		$none = (new PortalFormFields())->fieldsOf(form: $form, portal: 'zuid');
		$this->assertTrue(condition: $none[0]['referenceListEmpty']);
		$this->assertSame(expected: [], actual: $none[0]['options']);
	}//end testAProductVariantFieldOffersTheCataloguesVariants()
}//end class
