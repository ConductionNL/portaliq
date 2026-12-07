<?php

/**
 * Portaliq Schema Input Hint Normaliser (site-reaches-portal-parity, slice c)
 *
 * What the action's schema says a whitelisted field holds shapes its input on
 * the generic form: a `format: date` property becomes a date input, a number a
 * number input, and an `enum` a select. Without this a guardian types "the kind
 * of absence" into a free text box while the schema only accepts six values.
 *
 * The manifest wins: a field that already has an options provider keeps it, and
 * a file field is left alone. Only scalar enum values are offered, and only the
 * action's whitelisted fields are ever touched.
 *
 * @category Contribution
 * @package  OCA\Portaliq\Contribution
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
 * @spec openspec/specs/site-portal-parity/spec.md#requirement-a-schema-form-must-render-only-whitelisted-fields-req-srp-022
 */

declare(strict_types=1);

namespace OCA\Portaliq\Contribution;

/**
 * Adds `input` hints, value types and enum options from the action's schema.
 *
 * @spec openspec/specs/site-portal-parity/spec.md#requirement-a-schema-form-must-render-only-whitelisted-fields-req-srp-022
 * @spec openspec/specs/site-forms/spec.md#requirement-a-form-must-send-each-value-in-the-type-its-field-declares
 */
class SchemaInputHintNormaliser {
	/**
	 * The most enum values offered as options. A longer list is not a choice
	 * a resident makes from a dropdown.
	 */
	private const MAX_OPTIONS = 100;

	/**
	 * The `input` hint per JSON-schema `format`.
	 */
	private const FORMAT_INPUTS = [
		'date'      => 'date',
		'date-time' => 'datetime',
		'email'     => 'email',
	];

	/**
	 * The `input` hint per JSON-schema `type`.
	 */
	private const TYPE_INPUTS = [
		'integer' => 'number',
		'number'  => 'number',
	];

	/**
	 * The JSON-schema types the site sends as something other than a string
	 * (site-action-forms): their `valueType`. An `array` is sent as a list.
	 */
	private const VALUE_TYPES = ['integer', 'number', 'boolean', 'array'];

	/**
	 * Add the schema's hints to an action's field configs and options.
	 *
	 * @param array<string, mixed>      $action     The action, after its field configs and providers were normalised.
	 * @param array<int, string>        $whitelist  The action's whitelisted fields.
	 * @param array<string, mixed>|null $definition The action's schema definition, or null.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/specs/site-portal-parity/spec.md#requirement-a-schema-form-must-render-only-whitelisted-fields-req-srp-022
	 * @spec openspec/changes/archive/2026-11-29-array-field-sent-as-a-list/specs/site-forms/spec.md#requirement-a-field-that-holds-a-list-must-be-sent-as-a-list
	 */
	public function apply(array $action, array $whitelist, ?array $definition): array {
		$properties = ($definition['properties'] ?? null);
		if (is_array($properties) === false) {
			return $action;
		}

		foreach ($whitelist as $field) {
			$property = ($properties[$field] ?? $this->mappedProperty(properties: $properties, path: ($action['fieldMap'][$field] ?? null)));
			if (is_array($property) === true) {
				$action = $this->withHints(action: $action, hint: new SchemaFieldProperty(field: $field, property: $property));
			}
		}

		return $action;
	}//end apply()

	/**
	 * The property a field's `fieldMap` path names inside the schema
	 * (`wooRequest.documentSoorten` is `documentSoorten` under the object
	 * property `wooRequest`), or null when the path names none.
	 *
	 * @param array<string, mixed> $properties The schema's top-level properties.
	 * @param mixed                $path       The field's mapped path.
	 *
	 * @return array<string, mixed>|null
	 *
	 * @spec openspec/changes/archive/2026-11-29-array-field-sent-as-a-list/specs/site-forms/spec.md#requirement-a-field-that-holds-a-list-must-be-sent-as-a-list
	 */
	private function mappedProperty(array $properties, mixed $path): ?array {
		if (is_string($path) === false || $path === '') {
			return null;
		}

		$property = ['properties' => $properties];
		foreach (explode('.', $path) as $segment) {
			$property = ($property['properties'][$segment] ?? null);
			if (is_array($property) === false) {
				return null;
			}
		}

		return $property;
	}//end mappedProperty()

	/**
	 * Add one field's input, value type and enum options, unless the manifest
	 * declared it a file field.
	 *
	 * @param array<string, mixed> $action The action.
	 * @param SchemaFieldProperty  $hint   The field and its schema property.
	 *
	 * @return array<string, mixed>
	 */
	private function withHints(array $action, SchemaFieldProperty $hint): array {
		if ($this->isFileField(action: $action, field: $hint->field) === true) {
			return $action;
		}

		$action = $this->withInput(action: $action, hint: $hint);
		$action = $this->withValueType(action: $action, hint: $hint);
		return $this->withEnumOptions(action: $action, hint: $hint);
	}//end withHints()

	/**
	 * Whether the manifest declared the field a file field.
	 *
	 * @param array<string, mixed> $action The action.
	 * @param string               $field  The field.
	 *
	 * @return bool
	 */
	private function isFileField(array $action, string $field): bool {
		return (($action['fieldConfigs'][$field]['type'] ?? null) === FileFieldConfigNormaliser::TYPE_FILE);
	}//end isFileField()

	/**
	 * Set the field's `input` hint from its format or type.
	 *
	 * @param array<string, mixed> $action The action.
	 * @param SchemaFieldProperty  $hint   The field and its schema property.
	 *
	 * @return array<string, mixed>
	 */
	private function withInput(array $action, SchemaFieldProperty $hint): array {
		$input = $this->inputFor(property: $hint->property);
		if ($input === null) {
			return $action;
		}

		return $this->withConfig(action: $action, change: [$hint->field => ['input' => $input]]);
	}//end withInput()

	/**
	 * The `input` hint of a property's format, else of its type, else none.
	 *
	 * @param array<string, mixed> $property The schema property.
	 *
	 * @return string|null
	 */
	private function inputFor(array $property): ?string {
		$byFormat = $this->inputOf(inputs: self::FORMAT_INPUTS, key: ($property['format'] ?? null));

		return ($byFormat ?? $this->inputOf(inputs: self::TYPE_INPUTS, key: ($property['type'] ?? null)));
	}//end inputFor()

	/**
	 * The input hint a string key maps to, or null.
	 *
	 * @param array<string, string> $inputs The hints per key.
	 * @param mixed                 $key    The declared format or type.
	 *
	 * @return string|null
	 */
	private function inputOf(array $inputs, mixed $key): ?string {
		if (is_string($key) === false) {
			return null;
		}

		return ($inputs[$key] ?? null);
	}//end inputOf()

	/**
	 * Merge keys into one field's config; a field without one starts at medium size.
	 *
	 * @param array<string, mixed>                $action The action.
	 * @param array<string, array<string, mixed>> $change The field and the keys to merge in.
	 *
	 * @return array<string, mixed>
	 */
	private function withConfig(array $action, array $change): array {
		$configs = $this->configs(action: $action);
		foreach ($change as $field => $keys) {
			$configs[$field] = array_merge(($configs[$field] ?? ['size' => 'medium']), $keys);
		}

		$action['fieldConfigs'] = $configs;
		return $action;
	}//end withConfig()

	/**
	 * Set the field's `valueType` from its schema type, so the site sends an
	 * integer, a number or a boolean as one and not as a string, and a list
	 * as a list. A string field gets none: the site sends text by default.
	 *
	 * @param array<string, mixed> $action The action.
	 * @param SchemaFieldProperty  $hint   The field and its schema property.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/specs/site-forms/spec.md#requirement-a-form-must-send-each-value-in-the-type-its-field-declares
	 * @spec openspec/changes/archive/2026-11-29-array-field-sent-as-a-list/specs/site-forms/spec.md#requirement-a-field-that-holds-a-list-must-be-sent-as-a-list
	 */
	private function withValueType(array $action, SchemaFieldProperty $hint): array {
		$type = ($hint->property['type'] ?? null);
		if (is_string($type) === false || in_array($type, self::VALUE_TYPES, true) === false) {
			return $action;
		}

		return $this->withConfig(action: $action, change: [$hint->field => ['valueType' => $type]]);
	}//end withValueType()

	/**
	 * Offer the property's enum as static options, unless the manifest already
	 * gave the field an options provider. A list offers the enum of its items.
	 *
	 * @param array<string, mixed> $action The action.
	 * @param SchemaFieldProperty  $hint   The field and its schema property.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/changes/archive/2026-11-29-array-field-sent-as-a-list/specs/site-forms/spec.md#requirement-a-field-that-holds-a-list-must-be-sent-as-a-list
	 */
	private function withEnumOptions(array $action, SchemaFieldProperty $hint): array {
		$field     = $hint->field;
		$providers = $action['optionsProviders'] ?? [];
		if (is_array($providers) === false || isset($providers[$field]) === true) {
			return $action;
		}

		$labels  = (new ValueLabelsNormaliser())->normalise(value: ($action['fieldConfigs'][$field][ValueLabelsNormaliser::KEY] ?? null));
		$options = $this->enumOptions(property: $this->optionSource(property: $hint->property), labels: $labels);
		if ($options === []) {
			return $action;
		}

		$providers[$field] = ['type' => 'static', 'options' => $options];
		$action['optionsProviders'] = $providers;
		return $action;
	}//end withEnumOptions()

	/**
	 * Where a property's options are declared: a list's `items`, else the
	 * property itself.
	 *
	 * @param array<string, mixed> $property The schema property.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/changes/archive/2026-11-29-array-field-sent-as-a-list/specs/site-forms/spec.md#requirement-a-field-that-holds-a-list-must-be-sent-as-a-list
	 */
	private function optionSource(array $property): array {
		if (($property['type'] ?? null) === 'array' && is_array($property['items'] ?? null) === true) {
			return $property['items'];
		}

		return $property;
	}//end optionSource()

	/**
	 * The options of a property: its `oneOf` `const` and `title` pairs when it
	 * labels its values that way, else its `enum` with a readable label. A
	 * label the app declared in the field's `valueLabels` wins over both, so an
	 * app can put the options in the reader's language; the value submitted
	 * stays the raw one.
	 *
	 * @param array<string, mixed>  $property The schema property.
	 * @param array<string, string> $labels   The field's declared value labels.
	 *
	 * @return array<int, array{value: string, label: string}>
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-column-and-a-form-field-may-declare-how-their-values-read
	 */
	private function enumOptions(array $property, array $labels=[]): array {
		$options = $this->oneOfOptions(property: $property, labels: $labels);
		if ($options === []) {
			$options = $this->enumValueOptions(property: $property, labels: $labels);
		}

		return array_slice($options, 0, self::MAX_OPTIONS);
	}//end enumOptions()

	/**
	 * The `oneOf` `const` and `title` pairs, a declared label winning over the title.
	 *
	 * @param array<string, mixed>  $property The schema property.
	 * @param array<string, string> $labels   The field's declared value labels.
	 *
	 * @return array<int, array{value: string, label: string}>
	 */
	private function oneOfOptions(array $property, array $labels): array {
		$options = [];
		foreach ($this->listOf(value: ($property['oneOf'] ?? null)) as $entry) {
			if ($this->isLabelledValue(entry: $entry) === true) {
				$value     = (string) $entry['const'];
				$options[] = ['value' => $value, 'label' => ($labels[$value] ?? $entry['title'])];
			}
		}

		return $options;
	}//end oneOfOptions()

	/**
	 * Whether a `oneOf` entry pairs an option value with a text title.
	 *
	 * @param mixed $entry The entry.
	 *
	 * @return bool
	 */
	private function isLabelledValue(mixed $entry): bool {
		return is_array($entry) === true && $this->isScalar(value: ($entry['const'] ?? null)) === true && is_string($entry['title'] ?? null) === true;
	}//end isLabelledValue()

	/**
	 * The `enum` values, each with its declared label or a readable one.
	 *
	 * @param array<string, mixed>  $property The schema property.
	 * @param array<string, string> $labels   The field's declared value labels.
	 *
	 * @return array<int, array{value: string, label: string}>
	 */
	private function enumValueOptions(array $property, array $labels): array {
		$options = [];
		foreach ($this->listOf(value: ($property['enum'] ?? null)) as $value) {
			if ($this->isScalar(value: $value) === true) {
				$options[] = ['value' => (string) $value, 'label' => ($labels[(string) $value] ?? $this->readable(value: (string) $value))];
			}
		}

		return $options;
	}//end enumValueOptions()

	/**
	 * Whether a value can be an option's value.
	 *
	 * @param mixed $value The value.
	 *
	 * @return bool
	 */
	private function isScalar(mixed $value): bool {
		return (is_string($value) === true && $value !== '') || is_int($value) === true;
	}//end isScalar()

	/**
	 * A slug value as words: `medical-appointment` reads "Medical appointment".
	 *
	 * @param string $value The enum value.
	 *
	 * @return string
	 */
	private function readable(string $value): string {
		return ucfirst(str_replace(['-', '_'], ' ', $value));
	}//end readable()

	/**
	 * The action's field configs, as an array.
	 *
	 * @param array<string, mixed> $action The action.
	 *
	 * @return array<string, mixed>
	 */
	private function configs(array $action): array {
		return $this->listOf(value: ($action['fieldConfigs'] ?? null));
	}//end configs()

	/**
	 * A value as an array, or an empty array when it is not one.
	 *
	 * @param mixed $value The value.
	 *
	 * @return array<mixed>
	 */
	private function listOf(mixed $value): array {
		if (is_array($value) === true) {
			return $value;
		}

		return [];
	}//end listOf()
}//end class
