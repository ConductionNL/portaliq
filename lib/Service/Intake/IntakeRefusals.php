<?php

/**
 * Portaliq Intake Refusals
 *
 * The refusals the intake routes answer with: a form that is no longer offered, an external
 * or empty form, a missing sign-in level, a staff-only mode, a missing co-signer. Split out
 * of the intake controller (phpmd class size).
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
use OCA\Portaliq\Kernel\Contracts\PortalFormAvailabilityInterface;
use OCA\Portaliq\Kernel\Contracts\PortalFormBindingResolverInterface;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\JSONResponse;

/**
 * Builds the intake routes' refusal responses.
 *
 * @spec openspec/specs/portal-intake-form/spec.md
 */
class IntakeRefusals {

	/**
	 * Constructor.
	 *
	 * @param PortalFormBindingResolverInterface $bindings     Resolves a binding to its form.
	 * @param PortalApplicantPrefillInterface    $prefill      Prefills the applicant.
	 * @param PortalFormAvailabilityInterface|null $availability Whether a form is still offered.
	 */
	public function __construct(
		private readonly PortalFormBindingResolverInterface $bindings,
		private readonly PortalApplicantPrefillInterface $prefill,
		private readonly ?PortalFormAvailabilityInterface $availability = null,
	) {
	}//end __construct()

	/**
	 * The form answer for a binding whose form is no longer offered.
	 *
	 * @param array<string, mixed> $unavailable Why the form is unavailable.
	 *
	 * @return JSONResponse
	 *
	 * @spec openspec/specs/portal-intake-form/spec.md
	 */
	public function unavailableForm(array $unavailable): JSONResponse {
		return new JSONResponse(
			[
				'kind' => PortalFormBindingResolverInterface::KIND_HOSTED,
				'resolvesToNoForm' => true,
				'reason' => 'unavailable',
				'unavailable' => $unavailable,
				'fields' => [],
			]
		);
	}//end unavailableForm()

	/**
	 * The 409 when the page no longer offers the form, else null.
	 *
	 * @param array<string, mixed> $binding The form binding.
	 *
	 * @return JSONResponse|null
	 *
	 * @spec openspec/specs/portal-intake-form/spec.md
	 */
	public function unavailable(array $binding): ?JSONResponse {
		$unavailable = $this->availability?->unavailable(binding: $binding);
		if ($unavailable === null) {
			return null;
		}

		// The server refuses what the page no longer offers (REQ-FGV-001).
		return new JSONResponse(['error' => 'form_unavailable', 'unavailable' => $unavailable], Http::STATUS_CONFLICT);
	}//end unavailable()

	/**
	 * The 403 for a form the portal cannot accept: none, or an external one.
	 *
	 * @param array<string, mixed> $render The rendered form.
	 *
	 * @return JSONResponse|null
	 *
	 * @spec openspec/specs/portal-intake-form/spec.md
	 */
	public function notSubmittable(array $render): ?JSONResponse {
		if (($render['resolvesToNoForm'] ?? false) === true || ($render['kind'] ?? '') === PortalFormBindingResolverInterface::KIND_EXTERNAL) {
			// An external intake is filled in at its own host; the portal has
			// nothing to accept here.
			return new JSONResponse(['error' => 'form_not_submittable'], Http::STATUS_FORBIDDEN);
		}

		return null;
	}//end notSubmittable()

	/**
	 * The refusal the form's sign-in level gives the caller, or null.
	 *
	 * @param array<string, mixed>      $site    The portal.
	 * @param array<string, mixed>      $binding The form binding.
	 * @param array<string, mixed>      $render  The rendered form.
	 * @param array<string, mixed>|null $subject The resolved session, or null.
	 *
	 * @return JSONResponse|null
	 *
	 * @spec openspec/specs/portal-intake-form/spec.md
	 */
	public function signIn(array $site, array $binding, array $render, ?array $subject): ?JSONResponse {
		$gate = new FormSignInGate(bindings: $this->bindings, prefill: $this->prefill);

		return $gate->refusal(site: $site, binding: $binding, render: $render, subject: $subject);
	}//end signIn()

	/**
	 * The refusal a resident's submission meets: not submittable, else (unless a
	 * desk employee sends it) the sign-in level.
	 *
	 * @param array<string, mixed>      $form    The site, binding, render and desk of the submission.
	 * @param array<string, mixed>|null $subject The resolved session, or null.
	 *
	 * @return JSONResponse|null
	 *
	 * @spec openspec/specs/portal-intake-form/spec.md
	 */
	public function resident(array $form, ?array $subject): ?JSONResponse {
		$refusal = $this->notSubmittable(render: $form['render']);
		// A desk employee sends it, so the resident's sign-in level does not apply.
		if ($refusal !== null || $form['desk'] !== []) {
			return $refusal;
		}

		return $this->signIn(site: $form['site'], binding: $form['binding'], render: $form['render'], subject: $subject);
	}//end resident()

	/**
	 * The 403 for a staff-only mode asked of a non-staff caller.
	 *
	 * @return JSONResponse
	 *
	 * @spec openspec/specs/portal-intake-form/spec.md
	 */
	public static function staff(): JSONResponse {
		return new JSONResponse(['error' => 'staff_mode_refused'], Http::STATUS_FORBIDDEN);
	}//end staff()

	/**
	 * The answer when the case's co-signer cannot be reached.
	 *
	 * @param array<string, mixed>|null $waiting The co-sign attempt, with its errors when invalid.
	 *
	 * @return JSONResponse
	 *
	 * @spec openspec/specs/portal-intake-form/spec.md
	 */
	public static function cosignerMissing(?array $waiting): JSONResponse {
		if (isset($waiting['errors']) === true) {
			return new JSONResponse(['errors' => $waiting['errors']], Http::STATUS_BAD_REQUEST);
		}

		return new JSONResponse(['error' => 'cosign_unavailable'], Http::STATUS_SERVICE_UNAVAILABLE);
	}//end cosignerMissing()
}//end class
