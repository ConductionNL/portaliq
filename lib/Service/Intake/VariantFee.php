<?php

/**
 * Portaliq Variant Fee (data-lookups-and-checks-in-forms)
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
 * @spec openspec/changes/data-lookups-and-checks-in-forms/tasks.md#t06
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Intake;

use OCA\Portaliq\Kernel\Contracts\PortalFormBindingResolverInterface;

/**
 * Puts the chosen product variant's catalogue price over the case type's fee
 * when the binding's form has a `productVariant` field; leaves the case
 * type's fee as it is otherwise (decision 29 Nov 2026, REQ-DIF-006). The pay
 * action stays the case type's. Never an amount from the browser.
 *
 * @spec openspec/changes/data-lookups-and-checks-in-forms/tasks.md#t06
 */
class VariantFee {
	/**
	 * Constructor.
	 *
	 * @param ProductVariants                    $variants Reads and prices a product's variants.
	 * @param PortalFormBindingResolverInterface $forms    Finds the published form of a binding.
	 */
	public function __construct(
		private readonly ProductVariants $variants,
		private readonly PortalFormBindingResolverInterface $forms,
	) {
	}//end __construct()

	/**
	 * The fee to charge for a stored request.
	 *
	 * @param array<string, mixed>                                               $fee   The case type's fee.
	 * @param array{object: array<string, mixed>, binding: array<string, mixed>} $found The stored request and its binding.
	 *
	 * @return array<string, mixed>|null Null when the chosen variant cannot be priced, so nothing may be charged.
	 *
	 * @spec openspec/changes/data-lookups-and-checks-in-forms/tasks.md#t06
	 */
	public function priced(array $fee, array $found): ?array {
		$priced = $this->variants->feeFor(
			form: $this->forms->publishedForm(binding: $found['binding']),
			binding: $found['binding'],
			object: (array)($found['object'] ?? [])
		);
		if ($priced['applies'] === false) {
			return $fee;
		}

		if ($priced['fee'] === null) {
			return null;
		}

		return array_merge($fee, $priced['fee']);
	}//end priced()
}//end class
