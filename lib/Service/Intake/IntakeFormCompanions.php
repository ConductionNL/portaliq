<?php

/**
 * Portaliq Intake Form Companions
 *
 * The parts of a rendered intake form that depend on the visitor: prefill,
 * Yivi attributes, statements, steps and the challenge. Split out of the intake
 * controller (phpmd class complexity).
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

use OCA\Portaliq\Kernel\Contracts\PortalApplicantPrefillInterface;
use OCA\Portaliq\Kernel\Contracts\PortalChallengeServiceInterface;
use OCA\Portaliq\Kernel\Contracts\PortalSubmissionChecksInterface;

/**
 * Adds the visitor-dependent parts to a rendered form.
 *
 * @spec openspec/specs/portal-intake-form/spec.md
 */
class IntakeFormCompanions {

	/**
	 * Constructor.
	 *
	 * @param PortalApplicantPrefillInterface $prefill   Prefills the applicant.
	 * @param PortalSubmissionChecksInterface $checks    The checks between a form and a submission.
	 * @param PortalChallengeServiceInterface $challenge Issues the form challenge.
	 * @param IntakeApplicant                 $applicant The applicant-bound parts of a render.
	 */
	public function __construct(
		private readonly PortalApplicantPrefillInterface $prefill,
		private readonly PortalSubmissionChecksInterface $checks,
		private readonly PortalChallengeServiceInterface $challenge,
		private readonly IntakeApplicant $applicant,
	) {
	}//end __construct()

	/**
	 * The render payload with the prefill, the statements, the browser steps and the challenge added.
	 *
	 * @param array<string, mixed>      $render  The rendered form.
	 * @param array<string, mixed>      $site    The portal.
	 * @param array<string, mixed>|null $subject The signed-in subject, if any.
	 * @param array<string, mixed>      $binding  The form binding.
	 * @param array<string, mixed>|null $employee The desk employee filling the form in, if any.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/specs/portal-intake-form/spec.md
	 * @spec openspec/specs/portal-form-identity/spec.md#requirement-an-employee-can-fill-in-a-form-for-a-resident-or-company-req-rif-005
	 */
	public function add(array $render, array $site, array|null $subject, array $binding, array|null $employee): array {
		// An employee's own account never prefills the applicant: the
		// applicant's details come from the lookup on the BSN or KvK number.
		$render['prefill'] = [];
		$render['staff'] = $employee;
		if ($employee === null) {
			$render['prefill'] = $this->prefill->forSubject(
				subject: $subject,
				fields: (array)($render['fields'] ?? []),
				binding: $binding
			);
		}
		// The Yivi attributes the form asks for, listed before the Yivi app
		// opens (resident-identity-in-forms REQ-RIF-004).
		$render['yiviAttributes'] = $this->prefill->yiviRequest(binding: $binding);

		$render['statements'] = $this->checks->askedStatements(render: $render, site: $site);
		// The applicant's own name, for a statement such as "Ik dien het verzoek in als {name}";
		// never an employee's, who fills the form in for someone else.
		$render['applicantName'] = '';
		if ($employee === null) {
			$render['applicantName'] = $this->applicant->name(subject: $subject);
		}

		$render['steps']      = $this->checks->stepsForTheBrowser(steps: (array)($render['steps'] ?? []));

		if (($render['settings']['challenge'] ?? false) === true) {
			$render['challenge'] = $this->challenge->issue(site: $site, surface: 'form');
		}

		return $render;
	}//end add()

	/**
	 * Whether the form asks for a challenge and the one sent does not hold.
	 * A form without a challenge never fails it.
	 *
	 * @param array<string, mixed> $site The portal.
	 * @param array<string, mixed> $render The rendered form.
	 * @param array<string, mixed> $answers What the citizen answered.
	 * @param array{nonce: string, solution: string, expiresAt: int, signature: string} $proof The nonce, the
	 *        solution to it, the expiry issued with it and this instance's signature over it.
	 *
	 * @return bool True when the submission must be refused.
	 *
	 * @spec openspec/specs/portal-intake-form/spec.md
	 */
	public function challengeFailed(array $site, array $render, array $answers, array $proof): bool {
		if (($render['settings']['challenge'] ?? false) !== true) {
			return false;
		}

		return $this->challenge->accepts(
			site: $site,
			surface: 'form',
			submission: $answers,
			nonce: $proof['nonce'],
			solution: $proof['solution'],
			expiresAt: $proof['expiresAt'],
			signature: $proof['signature']
		) === false;
	}//end challengeFailed()
}//end class
