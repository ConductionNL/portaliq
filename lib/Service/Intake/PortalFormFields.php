<?php

/**
 * Portaliq Form Fields (portal-intake-form-as-an-object)
 *
 * The fields of a published form, in order, with their presets and reference lists.
 *
 * @category Service
 * @package  OCA\Portaliq\Service\Intake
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
 * @spec openspec/specs/portal-intake-form/spec.md
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Intake;

/**
 * Reads the fields of a published form.
 *
 * @spec openspec/specs/portal-intake-form/spec.md
 */
class PortalFormFields {
	/**
	 * Constructor.
	 *
	 * @param PortalReferenceLists|null $lists Fills a field's `options.referenceList`. Absent
	 *                                         leaves such a field with no options, which
	 *                                         closes it.
	 * @param ProductVariants|null      $variants Fills a `productVariant` field's options from the
	 *                                            portal's catalogue. Absent closes such a field.
	 */
	public function __construct(
		private readonly ?PortalReferenceLists $lists = null,
		private readonly ?ProductVariants $variants = null,
	) {
	}//end __construct()

	/**
	 * The form's fields, in the order the form declares, with its presets.
	 *
	 * @param array<string, mixed> $form   The published form.
	 * @param string               $portal The portal the form is served on (reads a product's variants).
	 *
	 * @return array<int, array<string, mixed>>
	 *
	 * @spec openspec/specs/portal-intake-form/spec.md
	 * @spec openspec/changes/archive/2026-12-02-data-lookups-and-checks-in-forms/tasks.md#t06
	 */
	public function fieldsOf(array $form, string $portal = ''): array {
		$fields = ($form['fields'] ?? []);
		if (is_array($fields) === false) {
			return [];
		}

		$presets = (array)($form['presets'] ?? []);
		$out     = $this->collected(fields: $fields, presets: $presets, portal: $portal);

		usort(
			$out,
			static function (array $first, array $second): int {
				return ((int)($first['order'] ?? 0) <=> (int)($second['order'] ?? 0));
			}
		);

		return $out;
	}//end fieldsOf()

	/**
	 * The named fields with their presets and reference lists, in declaration order.
	 *
	 * @param array<mixed>         $fields  The form's declared fields.
	 * @param array<string, mixed> $presets The form's presets by field name.
	 * @param string               $portal  The portal the form is served on.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function collected(array $fields, array $presets, string $portal): array {
		$out = [];
		foreach ($fields as $field) {
			if (is_array($field) === false) {
				continue;
			}

			$prepared = $this->prepared(field: $field, presets: $presets, portal: $portal);
			if ($prepared !== null) {
				$out[] = $prepared;
			}
		}

		return $out;
	}//end collected()

	/**
	 * One field with its preset and reference list, or null when it has no name.
	 *
	 * @param array<string, mixed> $field   The field.
	 * @param array<string, mixed> $presets The form's presets by field name.
	 * @param string               $portal  The portal the form is served on.
	 *
	 * @return array<string, mixed>|null
	 *
	 * @spec openspec/changes/archive/2026-12-02-data-lookups-and-checks-in-forms/tasks.md#t06
	 */
	private function prepared(array $field, array $presets, string $portal): array|null {
		$name = (string)($field['name'] ?? '');
		if ($name === '') {
			return null;
		}

		if (array_key_exists($name, $presets) === true) {
			$field['preset'] = $presets[$name];
		}

		if (($field['type'] ?? '') === ProductVariants::FIELD_TYPE) {
			return $this->withVariants(field: $field, portal: $portal);
		}

		return $this->withReferenceList(field: $field);
	}//end prepared()

	/**
	 * A `productVariant` field gets its product's variants from the portal's
	 * catalogue as its options, read on the server (REQ-DIF-006). No variants
	 * mark the field closed, as an empty reference list does, so the
	 * validator refuses every value instead of accepting any.
	 *
	 * @param array<string, mixed> $field  The field.
	 * @param string               $portal The portal the form is served on.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/changes/archive/2026-12-02-data-lookups-and-checks-in-forms/tasks.md#t06
	 */
	private function withVariants(array $field, string $portal): array {
		$options = [];
		if ($this->variants !== null) {
			$options = $this->variants->optionsOf(portal: $portal, product: (string)($field['product'] ?? ''));
		}

		$field['options'] = $options;
		if ($options === []) {
			$field['referenceListEmpty'] = true;
		}

		return $field;
	}//end withVariants()

	/**
	 * A field that names a reference list gets that list's active items as
	 * its options. A list that comes back empty marks the field closed, so
	 * the validator refuses every value instead of accepting any.
	 *
	 * @param array<string, mixed> $field The field.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/changes/archive/2026-12-02-data-lookups-and-checks-in-forms/tasks.md#t03
	 */
	private function withReferenceList(array $field): array {
		$options = ($field['options'] ?? null);
		if (is_array($options) === false || is_string($options['referenceList'] ?? null) === false) {
			return $field;
		}

		$items = [];
		if ($this->lists !== null) {
			$items = $this->lists->items(list: $options['referenceList']);
		}

		$field['options'] = $items;
		if ($items === []) {
			$field['referenceListEmpty'] = true;
		}

		return $field;
	}//end withReferenceList()
}//end class
