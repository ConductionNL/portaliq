<?php

/**
 * Portaliq Product Variants (data-lookups-and-checks-in-forms)
 *
 * The variants of a product in the portal's product catalogue, with their
 * price: the Kosten block of a published catalogue entry (board PtProduct).
 * A `productVariant` form field offers them, and the pay route charges the
 * chosen one's price, both read here on the server.
 *
 * @category Intake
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
 * @spec openspec/changes/archive/2026-12-02-data-lookups-and-checks-in-forms/tasks.md#t06
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Intake;

use OCA\Portaliq\Service\ScopedCollectionReaderInterface;
use Throwable;

/**
 * Reads a product's variants from the portal's catalogue and prices a chosen one.
 *
 * A published catalogue entry MAY carry `variants`, a list of
 * `{id, name, price, currency?, per?, description?}`. A variant without an id,
 * a name or a positive price of at most two decimals is left out.
 *
 * @spec openspec/changes/archive/2026-12-02-data-lookups-and-checks-in-forms/tasks.md#t06
 */
class ProductVariants {
	/**
	 * The register of the portal's catalogue entries: opencatalogi's 'publication' register.
	 */
	private const REGISTER = 'publication';

	/**
	 * The schema of one catalogue entry.
	 */
	private const SCHEMA = 'publication';

	/**
	 * The most entries read for one portal.
	 */
	private const ROW_LIMIT = 200;

	/**
	 * The field type that offers a product's variants.
	 */
	public const FIELD_TYPE = 'productVariant';

	/**
	 * Constructor.
	 *
	 * @param ScopedCollectionReaderInterface $reader Reads the portal's catalogue entries.
	 */
	public function __construct(private readonly ScopedCollectionReaderInterface $reader) {
	}//end __construct()

	/**
	 * The usable variants of a product on a portal, in the entry's order.
	 *
	 * @param string $portal  The portal slug.
	 * @param string $product The entry's uuid, id or route.
	 *
	 * @return array<int, array{id: string, name: string, amount: string, currency: string, per: string, description: string}>
	 *
	 * @spec openspec/changes/archive/2026-12-02-data-lookups-and-checks-in-forms/tasks.md#t06
	 */
	public function variantsOf(string $portal, string $product): array {
		$product = trim($product);
		if ($portal === '' || $product === '') {
			return [];
		}

		try {
			$rows = $this->reader->readCollection(
				filter: ['status' => 'published'],
				register: self::REGISTER,
				schema: self::SCHEMA,
				scopeField: 'portal',
				subjectRef: $portal,
				limit: self::ROW_LIMIT
			);
		} catch (Throwable) {
			// An unreadable catalogue offers nothing, so the field closes.
			return [];
		}

		foreach ($rows as $row) {
			if (self::isEntry(row: $row, portal: $portal, product: $product) === true) {
				return self::normalise(value: ($row['variants'] ?? null));
			}
		}

		return [];
	}//end variantsOf()

	/**
	 * The options a `productVariant` field offers: the variant's id as value,
	 * its name with its price as label ("Eerste auto, € 62,40 per jaar") so
	 * the review step repeats both, and its own line as description.
	 *
	 * @param string $portal  The portal slug.
	 * @param string $product The entry's uuid, id or route.
	 *
	 * @return array<int, array{value: string, label: string, description: string}>
	 *
	 * @spec openspec/changes/archive/2026-12-02-data-lookups-and-checks-in-forms/tasks.md#t06
	 */
	public function optionsOf(string $portal, string $product): array {
		$options = [];
		foreach ($this->variantsOf(portal: $portal, product: $product) as $variant) {
			$options[] = [
				'value' => $variant['id'],
				'label' => $variant['name'] . ', ' . self::priceText(variant: $variant),
				'description' => $variant['description'],
			];
		}

		return $options;
	}//end optionsOf()

	/**
	 * What a submitted request pays when its form offers a product's variants.
	 *
	 * @param array<string, mixed>|null $form    The published form, or null.
	 * @param array<string, mixed>      $binding The binding (its portal and destination renames).
	 * @param array<string, mixed>      $object  The stored destination object.
	 *
	 * @return array{applies: bool, fee: array{amount: string, currency: string, description: string}|null}
	 *         `applies` false: the form has no `productVariant` field, the
	 *         case type's fee stands. `applies` true with fee null: the chosen
	 *         variant cannot be priced, so nothing may be charged.
	 *
	 * @spec openspec/changes/archive/2026-12-02-data-lookups-and-checks-in-forms/tasks.md#t06
	 */
	public function feeFor(?array $form, array $binding, array $object): array {
		$field = self::variantField(form: $form);
		if ($field === null) {
			return ['applies' => false, 'fee' => null];
		}

		$chosen = $object[self::propertyOf(field: $field, binding: $binding)] ?? null;
		if (is_string($chosen) === false || $chosen === '') {
			return ['applies' => true, 'fee' => null];
		}

		$variants = $this->variantsOf(portal: (string)($binding['portal'] ?? ''), product: (string)($field['product'] ?? ''));
		foreach ($variants as $variant) {
			if ($variant['id'] === $chosen) {
				return [
					'applies' => true,
					'fee' => ['amount' => $variant['amount'], 'currency' => $variant['currency'], 'description' => $variant['name']],
				];
			}
		}

		return ['applies' => true, 'fee' => null];
	}//end feeFor()

	/**
	 * The variants of an entry in their safe shape.
	 *
	 * @param mixed $value The entry's `variants`.
	 *
	 * @return array<int, array{id: string, name: string, amount: string, currency: string, per: string, description: string}>
	 *
	 * @spec openspec/changes/archive/2026-12-02-data-lookups-and-checks-in-forms/tasks.md#t06
	 */
	public static function normalise(mixed $value): array {
		if (is_array($value) === false || array_is_list($value) === false) {
			return [];
		}

		$out  = [];
		$seen = [];
		foreach ($value as $variant) {
			$clean = self::variant(value: $variant);
			if ($clean === null || isset($seen[$clean['id']]) === true) {
				continue;
			}

			$seen[$clean['id']] = true;
			$out[] = $clean;
		}

		return $out;
	}//end normalise()

	/**
	 * One variant in its safe shape, or null when it is not usable.
	 *
	 * @param mixed $value One entry of `variants`.
	 *
	 * @return array{id: string, name: string, amount: string, currency: string, per: string, description: string}|null
	 *
	 * @spec openspec/changes/archive/2026-12-02-data-lookups-and-checks-in-forms/tasks.md#t06
	 */
	private static function variant(mixed $value): ?array {
		if (is_array($value) === false) {
			return null;
		}

		$id       = trim(self::text(value: ($value['id'] ?? '')));
		$name     = trim(self::text(value: ($value['name'] ?? '')));
		$price    = trim(self::text(value: ($value['price'] ?? '')));
		$currency = strtoupper(trim(self::text(value: ($value['currency'] ?? 'EUR'))));
		$priced = preg_match('/^\d{1,7}(\.\d{1,2})?$/', $price) === 1 && (float)$price > 0;
		if ($id === '' || $name === '' || $priced === false || preg_match('/^[A-Z]{3}$/', $currency) !== 1) {
			return null;
		}

		return [
			'id' => $id,
			'name' => $name,
			'amount' => number_format((float)$price, 2, '.', ''),
			'currency' => $currency,
			'per' => trim(self::text(value: ($value['per'] ?? ''))),
			'description' => trim(self::text(value: ($value['description'] ?? ''))),
		];
	}//end variant()

	/**
	 * A scalar as text: a number as its decimal text, anything else as ''.
	 *
	 * @param mixed $value The value.
	 *
	 * @return string
	 */
	private static function text(mixed $value): string {
		if (is_string($value) === true || is_int($value) === true || is_float($value) === true) {
			return (string)$value;
		}

		return '';
	}//end text()

	/**
	 * A variant's price as the board writes it: "€ 62,40 per jaar".
	 *
	 * @param array{amount: string, currency: string, per: string} $variant The variant.
	 *
	 * @return string
	 *
	 * @spec openspec/changes/archive/2026-12-02-data-lookups-and-checks-in-forms/tasks.md#t06
	 */
	public static function priceText(array $variant): string {
		$symbol = $variant['currency'] . ' ';
		if ($variant['currency'] === 'EUR') {
			$symbol = '€ ';
		}

		$text = $symbol . number_format((float)$variant['amount'], 2, ',', '.');
		if ($variant['per'] !== '') {
			$text .= ' ' . $variant['per'];
		}

		return $text;
	}//end priceText()

	/**
	 * The form's first `productVariant` field that names its product, or null.
	 *
	 * @param array<string, mixed>|null $form The published form.
	 *
	 * @return array<string, mixed>|null
	 *
	 * @spec openspec/changes/archive/2026-12-02-data-lookups-and-checks-in-forms/tasks.md#t06
	 */
	public static function variantField(?array $form): ?array {
		foreach ((array)($form['fields'] ?? []) as $field) {
			if (is_array($field) === true && ($field['type'] ?? '') === self::FIELD_TYPE && trim((string)($field['name'] ?? '')) !== '') {
				return $field;
			}
		}

		return null;
	}//end variantField()

	/**
	 * The destination property a field's answer is stored under: the
	 * binding's rename, else the field's own `property`, else its name.
	 *
	 * @param array<string, mixed> $field   The field.
	 * @param array<string, mixed> $binding The binding.
	 *
	 * @return string
	 */
	private static function propertyOf(array $field, array $binding): string {
		$name     = trim((string)($field['name'] ?? ''));
		$renames  = (array)($binding['destination']['fields'] ?? []);
		$property = trim((string)($renames[$name] ?? $field['property'] ?? ''));
		if ($property === '') {
			return $name;
		}

		return $property;
	}//end propertyOf()

	/**
	 * Whether a catalogue row is the named product, published on the portal.
	 *
	 * @param mixed  $row     The row.
	 * @param string $portal  The portal slug.
	 * @param string $product The entry's uuid, id or route.
	 *
	 * @return bool
	 */
	private static function isEntry(mixed $row, string $portal, string $product): bool {
		if (is_array($row) === false || ($row['portal'] ?? '') !== $portal || (string)($row['status'] ?? '') !== 'published') {
			return false;
		}

		foreach (['uuid', 'id', 'route'] as $key) {
			if (is_scalar($row[$key] ?? null) === true && (string)$row[$key] === $product) {
				return true;
			}
		}

		return false;
	}//end isEntry()
}//end class
