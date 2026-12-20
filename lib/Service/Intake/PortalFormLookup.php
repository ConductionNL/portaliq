<?php

/**
 * Portaliq Portal Form Lookup
 *
 * Finds the published form a portal binding resolves to: the form leaf of the
 * binding's case type and audience, in the register and schema the binding
 * names (or buildiq's registrationForm).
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

use OCA\Portaliq\Service\PortalObjectReader;

/**
 * Reads the published form a binding resolves to.
 *
 * @spec openspec/specs/portal-intake-form/spec.md
 */
class PortalFormLookup {

	/**
	 * The register the published form leaf lives in, unless the binding names another one.
	 */
	private const DEFAULT_FORM_REGISTER = 'buildiq';

	/**
	 * The schema the published form leaf lives in, unless the binding names another one.
	 */
	private const DEFAULT_FORM_SCHEMA = 'registrationForm';

	/**
	 * The property of a published form that names the case type it serves:
	 * buildiq's `registrationForm` calls it `typeValue` (beside `typeProperty`).
	 */
	private const FORM_TYPE_FIELD = 'typeValue';

	/**
	 * Reads and prices a product's variants.
	 *
	 * @var ProductVariants
	 */
	private readonly ProductVariants $variants;

	/**
	 * Constructor.
	 *
	 * @param PortalObjectReader $reader Reads the form rows.
	 */
	public function __construct(
		private readonly PortalObjectReader $reader,
	) {
		$this->variants = new ProductVariants(reader: $reader);
	}//end __construct()

	/**
	 * Reads and prices a product's variants from the portal's catalogue.
	 *
	 * @return ProductVariants
	 *
	 * @spec openspec/specs/portal-intake-form/spec.md
	 */
	public function variants(): ProductVariants {
		return $this->variants;
	}//end variants()

	/**
	 * The fee a product-variant choice adds on a binding's published form.
	 *
	 * @param array<string, mixed> $binding The binding.
	 * @param array<string, mixed> $object  The submitted values.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/specs/portal-intake-form/spec.md
	 */
	public function variantFee(array $binding, array $object): array {
		return $this->variants->feeFor(form: $this->publishedForm(binding: $binding), binding: $binding, object: $object);
	}//end variantFee()

	/**
	 * The published form a binding resolves to today, or null.
	 *
	 * @param array<string, mixed> $binding The binding.
	 *
	 * @return array<string, mixed>|null
	 *
	 * @spec openspec/specs/portal-intake-form/spec.md
	 */
	public function publishedForm(array $binding): ?array {
		$typeId = (string)($binding['typeId'] ?? '');
		$audience = (string)($binding['audience'] ?? '');
		if ($typeId === '' || $audience === '') {
			return null;
		}

		return $this->matchingForm(binding: $binding, typeId: $typeId, audience: $audience);
	}//end publishedForm()

	/**
	 * The published form of a case type and audience that answers the binding.
	 *
	 * @param array<string, mixed> $binding  The binding being resolved.
	 * @param string               $typeId   The case type the binding names.
	 * @param string               $audience The audience the binding names.
	 *
	 * @return array<string, mixed>|null
	 *
	 * @spec openspec/specs/portal-intake-form/spec.md
	 */
	private function matchingForm(array $binding, string $typeId, string $audience): array|null {
		$rows = $this->formRows(binding: $binding, typeId: $typeId, audience: $audience);

		foreach ($rows as $row) {
			if (is_array($row) === true && $this->formAnswersTheBinding(row: $row, binding: $binding, typeId: $typeId, audience: $audience) === true) {
				return $row;
			}
		}

		return null;
	}//end matchingForm()

	/**
	 * The form rows of a case type and audience, from the binding's form store.
	 *
	 * @param array<string, mixed> $binding  The binding being resolved.
	 * @param string               $typeId   The case type the binding names.
	 * @param string               $audience The audience the binding names.
	 *
	 * @return array<int, mixed>
	 *
	 * @spec openspec/specs/portal-intake-form/spec.md
	 */
	private function formRows(array $binding, string $typeId, string $audience): array {
		return $this->reader->readCollection(
			register: (string)($binding['formRegister'] ?? self::DEFAULT_FORM_REGISTER),
			schema: (string)($binding['formSchema'] ?? self::DEFAULT_FORM_SCHEMA),
			scopeField: self::FORM_TYPE_FIELD,
			subjectRef: $typeId,
			organisation: '',
			limit: 20,
			filter: ['audience' => $audience]
		);
	}//end formRows()

	/**
	 * Whether one form row is the published form this binding asked for.
	 *
	 * The reader's filter narrows; this re-checks the answer, because
	 * rendering the WRONG audience's form would hand a citizen a supplier's
	 * questions.
	 *
	 * @param array<string, mixed> $row One row the reader returned.
	 * @param array<string, mixed> $binding The binding being resolved.
	 * @param string $typeId The case type the binding names.
	 * @param string $audience The audience the binding names.
	 *
	 * @return bool
	 *
	 * @spec openspec/specs/portal-intake-form/spec.md
	 */
	private function formAnswersTheBinding(array $row, array $binding, string $typeId, string $audience): bool {
		// Buildiq's typeValue, or caseType on a row written before it.
		$formType = (string)($row[self::FORM_TYPE_FIELD] ?? $row['caseType'] ?? '');
		if ($formType !== $typeId || ($row['audience'] ?? '') !== $audience) {
			return false;
		}

		if ((string)($row['status'] ?? 'published') !== 'published') {
			return false;
		}

		$name = (string)($binding['formName'] ?? '');

		return ($name === '' || (string)($row['name'] ?? '') === $name);
	}//end formAnswersTheBinding()
}//end class
