<?php

/**
 * Portaliq Case List Source
 *
 * One declared case collection and the app that contributes it, the source
 * every listed case row names.
 *
 * @category Service
 * @package  OCA\Portaliq\Service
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
 * @spec openspec/specs/portal-identity-space/spec.md
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service;

/**
 * A case collection with its app.
 *
 * @spec openspec/specs/portal-identity-space/spec.md#requirement-my-cases-lists-what-the-claim-scopes-req-pis-004
 */
final class CaseListSource {

	/**
	 * The contributing app.
	 *
	 * @var string
	 */
	public readonly string $appId;

	/**
	 * The contributing app's label, its id when it has none.
	 *
	 * @var string
	 */
	public readonly string $label;

	/**
	 * Constructor.
	 *
	 * @param array<string, mixed> $contribution The app's contribution.
	 * @param array<string, mixed> $collection   The declared case collection.
	 */
	public function __construct(
		array $contribution,
		public readonly array $collection,
	) {
		$this->appId = (string)($contribution['app'] ?? '');
		$this->label = (string)($contribution['label'] ?? $this->appId);
	}//end __construct()

	/**
	 * Where a listed row came from.
	 *
	 * @return array{appId: string, label: string, register: string, schema: string, collection: string}
	 *
	 * @spec openspec/specs/portal-identity-space/spec.md#requirement-my-cases-lists-what-the-claim-scopes-req-pis-004
	 */
	public function stamp(): array {
		return [
			'appId' => $this->appId,
			'label' => $this->label,
			'register' => (string)($this->collection['register'] ?? ''),
			'schema' => (string)($this->collection['schema'] ?? ''),
			'collection' => (string)($this->collection['id'] ?? ''),
		];
	}//end stamp()

	/**
	 * The case type id of a row, from the collection's `caseTypeField`: a
	 * plain id, or a reference object carrying `id` or `uuid`.
	 *
	 * @param array<string, mixed> $row The case row.
	 *
	 * @return string
	 *
	 * @spec openspec/specs/portal-case-type-visibility/spec.md#requirement-a-hidden-case-type-does-not-reach-residents-req-osc-002
	 */
	public function typeOf(array $row): string {
		$value = ($row[(string)($this->collection['caseTypeField'] ?? 'caseType')] ?? '');
		if (is_scalar($value) === true) {
			return (string)$value;
		}

		$reference = '';
		if (is_array($value) === true) {
			$reference = ($value['id'] ?? $value['uuid'] ?? '');
		}

		if (is_scalar($reference) === false) {
			return '';
		}

		return (string)$reference;
	}//end typeOf()

	/**
	 * Whether the contribution declares this case type reachable through a
	 * parent mandate. Silence is a refusal (REQ-PTV-002).
	 *
	 * @param string $caseType The case's type.
	 *
	 * @return bool
	 *
	 * @spec openspec/specs/portal-visibility-and-the-party-tree/spec.md
	 */
	public function reachableThroughAParent(string $caseType): bool {
		$declared = ($this->collection['parentReachableTypes'] ?? []);
		if (is_array($declared) === false || $declared === []) {
			return false;
		}

		return in_array($caseType, $declared, true);
	}//end reachableThroughAParent()

	/**
	 * Whether nothing scopes this collection for the subject: no subject
	 * reference, or no field, claim or via. An unscoped read would list every
	 * subject's cases, so the reader reads nothing instead.
	 *
	 * @param array<string, mixed> $subject The resolved subject.
	 *
	 * @return bool
	 *
	 * @spec openspec/specs/portal-identity-space/spec.md
	 */
	public function isUnscopedFor(array $subject): bool {
		$scopeField = (string)($this->collection['scopeField'] ?? 'subjectRef');
		$scopeClaim = (string)($this->collection['scopeClaim'] ?? '');

		return (string)($subject['subjectRef'] ?? '') === ''
			|| ($scopeField === '' && $scopeClaim === '' && ($this->collection['via'] ?? null) === null);
	}//end isUnscopedFor()
}//end class
