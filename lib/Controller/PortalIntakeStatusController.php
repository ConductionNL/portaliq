<?php

/**
 * Portaliq Portal Intake Status Controller
 *
 * What happens after a submission: the state of a submitted request, the
 * payment for it, and the resident's family to choose from while filling in.
 *
 * @category Controller
 * @package  OCA\Portaliq\Controller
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

namespace OCA\Portaliq\Controller;

use OCA\Portaliq\Auth\PortalProtected;
use OCA\Portaliq\Kernel\AppIdentity;
use OCA\Portaliq\Kernel\Contracts\DestinationLookupInterface;
use OCA\Portaliq\Kernel\Contracts\PortalAccountServiceInterface;
use OCA\Portaliq\Kernel\Contracts\PortalActionForwarderInterface;
use OCA\Portaliq\Kernel\Contracts\PortalContributionRegistryInterface;
use OCA\Portaliq\Kernel\Contracts\PortalDeepLinkBuilderInterface;
use OCA\Portaliq\Kernel\Contracts\PortalFamilyMembersInterface;
use OCA\Portaliq\Kernel\Contracts\PortalFeeInterface;
use OCA\Portaliq\Kernel\Contracts\PortalFormBindingResolverInterface;
use OCA\Portaliq\Kernel\Contracts\PortalIntakePaymentsInterface;
use OCA\Portaliq\Kernel\Contracts\PortalResolverInterface;
use OCA\Portaliq\Kernel\Contracts\PortalSessionServiceInterface;
use OCA\Portaliq\Service\Intake\AccountRecordChoices;
use OCA\Portaliq\Service\Intake\IntakeApplicant;
use OCA\Portaliq\Service\Intake\PortalIntakePayments;
use OCA\Portaliq\Service\Intake\PublishedFormFee;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\AnonRateLimit;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\Attribute\PublicPage;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;

/**
 * Reports on a submission, takes its payment and lists the resident's family.
 *
 * @spec openspec/specs/portal-intake-form/spec.md
 *
 * @SuppressWarnings(PHPMD.ExcessiveParameterList) -- one dependency per step
 * of the payment and the family lookup, as the intake controller does.
 * @SuppressWarnings(PHPMD.CouplingBetweenObjects)  -- see above.
 */
class PortalIntakeStatusController extends Controller implements PortalProtected {
	/**
	 * Takes the payment for a submission and reads its state; built on first use.
	 *
	 * @var PortalIntakePaymentsInterface|null
	 */
	private ?PortalIntakePaymentsInterface $paymentsMemo = null;

	/**
	 * The applicant-bound answers, here the family list; built on first use.
	 *
	 * @var IntakeApplicant|null
	 */
	private ?IntakeApplicant $applicantMemo = null;

	/**
	 * Constructor.
	 *
	 * @param IRequest $request The request.
	 * @param PortalResolverInterface $portals Resolves the portal being visited.
	 * @param PortalSessionServiceInterface $session Resolves the subject from the bearer.
	 * @param PortalFormBindingResolverInterface $bindings Resolves the binding a fee is published on.
	 * @param PortalFamilyMembersInterface|null $family Lists and re-checks the resident's family from the BRP.
	 * @param PortalFeeInterface|null $fees Checks a fee and the address a resident may be sent to pay at.
	 * @param PortalContributionRegistryInterface|null $registry Finds the case app's pay action in the subject's own manifest.
	 * @param PortalActionForwarderInterface|null $forwarder Forwards the pay action with a server-built body.
	 * @param PortalDeepLinkBuilderInterface|null $deepLinks Builds the address the resident returns to.
	 * @param DestinationLookupInterface|null $lookup Finds the object a reference belongs to.
	 * @param AccountRecordChoices|null $accountRecords Offers the resident's own records as choices in a form.
	 * @param PortalAccountServiceInterface|null $accounts Finds the resident's portal account.
	 */
	public function __construct(
		IRequest $request,
		private readonly PortalResolverInterface $portals,
		private readonly PortalSessionServiceInterface $session,
		private readonly PortalFormBindingResolverInterface $bindings,
		private readonly ?PortalFamilyMembersInterface $family = null,
		private readonly ?PortalFeeInterface $fees = null,
		private readonly ?PortalContributionRegistryInterface $registry = null,
		private readonly ?PortalActionForwarderInterface $forwarder = null,
		private readonly ?PortalDeepLinkBuilderInterface $deepLinks = null,
		private readonly ?DestinationLookupInterface $lookup = null,
		private readonly ?AccountRecordChoices $accountRecords = null,
		private readonly ?PortalAccountServiceInterface $accounts = null,
	) {
		parent::__construct(appName: AppIdentity::APP_ID, request: $request);
	}//end __construct()

	/**
	 * The payments of a submission. The pay route charges the published form's
	 * own fee when it serves one, as the form page showed (intake-pay-on-submit T09).
	 *
	 * @return PortalIntakePaymentsInterface
	 */
	private function payments(): PortalIntakePaymentsInterface {
		return ($this->paymentsMemo ??= new PortalIntakePayments(
			lookup: $this->lookup,
			fees: $this->formFees(),
			registry: $this->registry,
			forwarder: $this->forwarder,
			deepLinks: $this->deepLinks
		));
	}//end payments()

	/**
	 * The fee reader that looks up the binding's published form, or null when no fee is read.
	 *
	 * @return PortalFeeInterface|null
	 */
	private function formFees(): ?PortalFeeInterface {
		if ($this->fees === null) {
			return null;
		}

		return new PublishedFormFee(fees: $this->fees, forms: $this->bindings);
	}//end formFees()

	/**
	 * The applicant-bound answers.
	 *
	 * @return IntakeApplicant
	 */
	private function applicant(): IntakeApplicant {
		return ($this->applicantMemo ??= new IntakeApplicant(accountRecords: $this->accountRecords, accounts: $this->accounts, family: $this->family));
	}//end applicant()

	/**
	 * The resident's partner and children to choose from, DigiD only.
	 *
	 * Reads the BSN from the session's own account, never from the request.
	 * A visitor without a DigiD session, and a BRP that cannot be asked, get
	 * the same answer: nothing to choose from here.
	 *
	 * The request may carry `sameAddressOnly` (default true): keep only members living at the
	 * resident's address. It is read from the request, not bound, so the method takes no flag.
	 *
	 * @return JSONResponse `{members: [...], address?: string}`, 401 without a session, 404 when nothing can be offered.
	 *
	 * @spec openspec/changes/archive/2026-12-02-data-lookups-and-checks-in-forms/tasks.md#t04
	 * @spec openspec/changes/archive/2026-12-02-data-lookups-and-checks-in-forms/tasks.md#t08
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 20, period: 60)]
	public function family(): JSONResponse {
		$subject = $this->subject();
		if ($subject === null) {
			return new JSONResponse(['error' => 'unauthorized'], Http::STATUS_UNAUTHORIZED);
		}

		$answer = $this->applicant()->familyAnswer(
			subjectRef: (string)($subject['subjectRef'] ?? ''),
			sameAddressOnly: $this->sameAddressOnly()
		);
		if ($answer === null) {
			return new JSONResponse(['error' => 'family_unavailable'], Http::STATUS_NOT_FOUND);
		}

		return new JSONResponse($answer);
	}//end family()

	/**
	 * The request's `sameAddressOnly`, cast as the framework casts a bound
	 * bool; absent means only the resident's own address.
	 *
	 * @return bool
	 */
	private function sameAddressOnly(): bool {
		$raw = $this->request->getParam('sameAddressOnly');

		return $raw === null || ($raw !== 'false' && (bool)$raw === true);
	}//end sameAddressOnly()

	/**
	 * What became of a submission.
	 *
	 * @param string $reference The reference the citizen was given.
	 * @param string $portal The portal's slug, as the site renderer names it inside Nextcloud; empty resolves the portal from the host.
	 *
	 * @return JSONResponse The real state, including a create that failed.
	 *
	 * @spec openspec/specs/portal-intake-form/spec.md
	 * @spec openspec/changes/archive/2026-11-29-pay-returns-to-the-form-page/tasks.md#t04
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 60, period: 60)]
	public function status(string $reference, string $portal = ''): JSONResponse {
		$site = $this->site(portal: $portal);
		if ($site === null) {
			return new JSONResponse(['error' => 'portal_not_found'], Http::STATUS_NOT_FOUND);
		}

		// The object the request created, with the payment state it holds;
		// an earlier reference resolves through the object's externalReference.
		// For the signed-in owner the case app is asked the payment state live
		// (pay-returns-to-the-form-page T04).
		$slug    = (string)($site['slug'] ?? '');
		$subject = $this->subject();
		$status  = $this->payments()->statusWithPayment(
			reference: $reference,
			portal: $slug,
			subjectRef: (string)($subject['subjectRef'] ?? ''),
			subject: $subject
		);
		if ($status === null) {
			return new JSONResponse(['error' => 'reference_not_found'], Http::STATUS_NOT_FOUND);
		}

		return new JSONResponse($status);
	}//end status()

	/**
	 * Take the payment for a submission: forward the case app's pay action
	 * with an amount the portal built, and answer the checkout address.
	 *
	 * Order of refusals: 401 without a session, 404 unless the submission is
	 * the subject's own, 409 when the case type declares no fee or the
	 * request is paid, 403 when the declared pay action is not in the
	 * subject's own manifest, 502 for an answer without a usable checkout on
	 * a declared host. Nothing is forwarded on the first four.
	 *
	 * @param string $reference   The submission's reference.
	 * @param string $portal      The portal's slug.
	 * @param string $returnRoute The site route of the page the resident pays from, or ''.
	 *
	 * @return JSONResponse `{checkoutUrl}` or the refusal.
	 *
	 * @spec openspec/changes/archive/2026-11-29-intake-pay-on-submit/tasks.md#t04
	 * @spec openspec/changes/archive/2026-11-29-pay-returns-to-the-form-page/tasks.md#t01
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 10, period: 60)]
	public function pay(string $reference, string $portal = '', string $returnRoute = ''): JSONResponse {
		$subject = $this->subject();
		if ($subject === null) {
			return new JSONResponse(['error' => 'unauthorized'], Http::STATUS_UNAUTHORIZED);
		}

		return $this->payments()->start(subject: $subject, site: $this->site(portal: $portal), reference: $reference, returnRoute: $returnRoute);
	}//end pay()

	/**
	 * The subject behind the bearer, or null.
	 *
	 * @return array<string, mixed>|null
	 */
	private function subject(): ?array {
		return $this->session->resolveFromBearer($this->request->getHeader('Authorization'));
	}//end subject()

	/**
	 * The portal being visited, or null.
	 *
	 * @param string $portal The portal's slug, or empty for the host.
	 *
	 * @return array<string, mixed>|null
	 */
	private function site(string $portal = ''): ?array {
		if ($portal === '') {
			return $this->portals->resolve(request: $this->request, portalSlug: null);
		}

		return $this->portals->resolve(request: $this->request, portalSlug: $portal);
	}//end site()
}//end class
