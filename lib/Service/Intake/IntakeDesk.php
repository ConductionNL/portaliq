<?php

/**
 * Portaliq Intake Desk
 *
 * A desk employee filling an intake form in for an applicant: who the
 * employee is and the server values of an on-behalf submission. Split out of
 * the intake controller (phpmd class complexity).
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

use OCA\Portaliq\Kernel\Contracts\OnBehalfFillingInterface;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\JSONResponse;

/**
 * Resolves a desk employee's on-behalf submission.
 *
 * @spec openspec/specs/portal-intake-form/spec.md
 */
class IntakeDesk {

	/**
	 * Constructor.
	 *
	 * @param IntakeRefusals                $refusals The intake routes' refusal responses.
	 * @param OnBehalfFillingInterface|null $onBehalf Looks up applicants for an employee.
	 */
	public function __construct(
		private readonly IntakeRefusals $refusals,
		private readonly ?OnBehalfFillingInterface $onBehalf = null,
	) {
	}//end __construct()

	/**
	 * The desk employee behind a desk session, checked again now: null for
	 * any other session or none, 403 for a desk session whose user may no
	 * longer fill this form in (out of the desk group, or the form no longer
	 * allows staff).
	 *
	 * @param array<string, mixed> $site The portal.
	 * @param array<string, mixed> $binding The binding.
	 * @param array<string, mixed>|null $subject The subject, or null.
	 *
	 * @return array{uid: string, displayName: string}|JSONResponse|null
	 *
	 * @spec openspec/specs/portal-form-identity/spec.md#requirement-an-employee-can-fill-in-a-form-for-a-resident-or-company-req-rif-005
	 */
	public function employee(array $site, array $binding, ?array $subject): array|JSONResponse|null {
		if ($subject === null || ($subject['provider'] ?? '') !== OnBehalfFillingInterface::PROVIDER) {
			return null;
		}

		$employee = $this->onBehalf?->employee(site: $site, binding: $binding, uid: (string)($subject['subjectRef'] ?? ''));
		if ($employee === null) {
			return $this->refusals->staff();
		}

		return $employee;
	}//end employee()

	/**
	 * What a desk employee's submission records: `filledBy` and `applicant`;
	 * [] for a resident's own submission; 403 when a resident sends an
	 * applicant or the employee may not fill this form in; 400 for an
	 * applicant that is not one.
	 *
	 * @param array<string, mixed> $site The portal.
	 * @param array<string, mixed> $binding The binding.
	 * @param array<string, mixed>|null $subject The subject, or null.
	 * @param array<string, mixed> $onBehalf The request's applicant.
	 *
	 * @return array<string, mixed>|JSONResponse
	 *
	 * @spec openspec/specs/portal-form-identity/spec.md#requirement-an-employee-can-fill-in-a-form-for-a-resident-or-company-req-rif-005
	 */
	public function submission(array $site, array $binding, ?array $subject, array $onBehalf): array|JSONResponse {
		$employee = $this->employee(site: $site, binding: $binding, subject: $subject);
		if ($employee instanceof JSONResponse) {
			return $employee;
		}

		if ($employee === null) {
			// Only an employee names an applicant; anybody else who does is refused, not ignored.
			if ($onBehalf !== []) {
				return $this->refusals->staff();
			}

			return [];
		}

		$applicant = $this->onBehalf?->applicant(raw: $onBehalf);
		if ($applicant === null || $this->onBehalf === null) {
			return new JSONResponse(['error' => 'invalid_applicant'], Http::STATUS_BAD_REQUEST);
		}

		return $this->onBehalf->serverValues(employee: $employee, applicant: $applicant);
	}//end submission()

	/**
	 * Looks an applicant up for a desk employee: the applicant, who fills the
	 * form in, and what the register knows of them; null when the applicant is
	 * not one.
	 *
	 * @param array<string, mixed> $site     The portal.
	 * @param array<string, mixed> $employee The desk employee.
	 * @param array<string, mixed> $render   The rendered form.
	 * @param array<string, string> $raw     The `kind` and `value` the employee typed.
	 *
	 * @return array<string, mixed>|null
	 *
	 * @spec openspec/specs/portal-form-identity/spec.md#requirement-an-employee-can-fill-in-a-form-for-a-resident-or-company-req-rif-005
	 */
	public function lookUp(array $site, array $employee, array $render, array $raw): ?array {
		$applicant = $this->onBehalf?->applicant(raw: $raw);
		if ($applicant === null || $this->onBehalf === null) {
			return null;
		}

		$found = $this->onBehalf->lookUp(site: $site, employee: $employee, applicant: $applicant, fields: (array)($render['fields'] ?? []));

		return ['applicant' => $applicant, 'filledBy' => $employee] + $found;
	}//end lookUp()

	/**
	 * The session subject, or none when a desk employee sends the form: the
	 * resident's own session plays no part then.
	 *
	 * @param array<string, mixed>|null $subject The session subject.
	 * @param array<string, mixed>      $desk    The desk employee's server values.
	 *
	 * @return array<string, mixed>|null The subject.
	 *
	 * @spec openspec/specs/portal-form-identity/spec.md#requirement-an-employee-can-fill-in-a-form-for-a-resident-or-company-req-rif-005
	 */
	public function subjectAfter(?array $subject, array $desk): ?array {
		if ($desk !== []) {
			return null;
		}

		return $subject;
	}//end subjectAfter()
}//end class
