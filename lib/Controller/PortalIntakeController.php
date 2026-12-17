<?php

/**
 * Portaliq Portal Intake Controller
 *
 * The citizen's way into a case: the entry point listing the published
 * catalogue, the form page a binding resolves to, the submission, and the
 * reference page afterwards.
 *
 * Every route here is anonymous by design. A signed-in citizen gets their own
 * applicant block filled in; a visitor with no session gets an empty one, and
 * nothing in the answer says a value existed.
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

use DateTimeImmutable;
use OCA\Portaliq\Auth\PortalProtected;
use OCA\Portaliq\Kernel\AppIdentity;
use OCA\Portaliq\Kernel\Contracts\DestinationIntakeInterface;
use OCA\Portaliq\Kernel\Contracts\DestinationLookupInterface;
use OCA\Portaliq\Kernel\Contracts\FormConfirmationMailerInterface;
use OCA\Portaliq\Kernel\Contracts\FormStatementsInterface;
use OCA\Portaliq\Kernel\Contracts\OnBehalfFillingInterface;
use OCA\Portaliq\Kernel\Contracts\PortalAccountServiceInterface;
use OCA\Portaliq\Kernel\Contracts\PortalActionForwarderInterface;
use OCA\Portaliq\Kernel\Contracts\PortalAddressLookupInterface;
use OCA\Portaliq\Kernel\Contracts\PortalApplicantPrefillInterface;
use OCA\Portaliq\Kernel\Contracts\PortalCatalogueReaderInterface;
use OCA\Portaliq\Kernel\Contracts\PortalChallengeServiceInterface;
use OCA\Portaliq\Contribution\SessionPartyField;
use OCA\Portaliq\Kernel\Contracts\PortalContributionRegistryInterface;
use OCA\Portaliq\Kernel\Contracts\PortalDeepLinkBuilderInterface;
use OCA\Portaliq\Kernel\Contracts\PortalEmailVerificationInterface;
use OCA\Portaliq\Kernel\Contracts\PortalFamilyMembersInterface;
use OCA\Portaliq\Kernel\Contracts\PortalFeeInterface;
use OCA\Portaliq\Kernel\Contracts\PortalFormAvailabilityInterface;
use OCA\Portaliq\Kernel\Contracts\PortalFormBindingResolverInterface;
use OCA\Portaliq\Kernel\Contracts\PortalFormCalculatorInterface;
use OCA\Portaliq\Kernel\Contracts\PortalFormDecisionInterface;
use OCA\Portaliq\Kernel\Contracts\PortalFormFetchInterface;
use OCA\Portaliq\Kernel\Contracts\PortalFormValidatorInterface;
use OCA\Portaliq\Kernel\Contracts\PortalIntakeConfirmationInterface;
use OCA\Portaliq\Kernel\Contracts\PortalIntakePaymentsInterface;
use OCA\Portaliq\Kernel\Contracts\PortalResolverInterface;
use OCA\Portaliq\Kernel\Contracts\PortalSessionServiceInterface;
use OCA\Portaliq\Kernel\Contracts\PortalSubmissionChecksInterface;
use OCA\Portaliq\Service\Intake\AccountRecordChoices;
use OCA\Portaliq\Service\Intake\FormSignInGate;
use OCA\Portaliq\Service\Intake\CaseCosign;
use OCA\Portaliq\Service\Intake\DestinationLookup;
use OCA\Portaliq\Service\Intake\PortalIntakeConfirmation;
use OCA\Portaliq\Service\Intake\PortalIntakePayments;
use OCA\Portaliq\Service\Intake\PortalSubmissionChecks;
use OCA\Portaliq\Service\Intake\PublishedFormFee;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\AnonRateLimit;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\Attribute\PublicPage;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;
use OCA\Portaliq\Kernel\DestinationRefusal;
use OCA\Portaliq\Kernel\Contracts\DestinationMappingInterface;

/**
 * Renders the intake form, takes the submission and reports on it.
 *
 * @spec openspec/specs/portal-intake-form/spec.md
 *
 * @SuppressWarnings(PHPMD.ExcessiveParameterList) -- one dependency per step
 * of the intake: resolve, prefill, validate, challenge, submit, list.
 * @SuppressWarnings(PHPMD.CouplingBetweenObjects)  -- see above.
 * @SuppressWarnings(PHPMD.StaticAccess)            -- PortalSessionService::trustSatisfies,
 * the one trust ordering every portal gate shares.
 */
class PortalIntakeController extends Controller implements PortalProtected {
	/**
	 * The checks between a validated form and a recorded submission.
	 *
	 * @var PortalSubmissionChecksInterface
	 */
	private readonly PortalSubmissionChecksInterface $checks;

	/**
	 * Takes the payment for a submission and reads its state.
	 *
	 * @var PortalIntakePaymentsInterface
	 */
	private readonly PortalIntakePaymentsInterface $payments;

	/**
	 * Mails the resident the confirmation of a submission.
	 *
	 * @var PortalIntakeConfirmationInterface
	 */
	private readonly PortalIntakeConfirmationInterface $confirmation;

	/**
	 * Names the case a signed-in resident's submission became, or null without a registry.
	 *
	 * @var SubmittedCaseLink|null
	 */
	private readonly ?SubmittedCaseLink $caseLinks;

	/**
	 * Constructor.
	 *
	 * @param IRequest $request The request.
	 * @param PortalResolverInterface $portals Resolves the portal being visited.
	 * @param PortalSessionServiceInterface $session Resolves the subject from the bearer.
	 * @param PortalFormBindingResolverInterface $bindings Resolves the binding.
	 * @param PortalApplicantPrefillInterface $prefill Fills the applicant block.
	 * @param PortalFormValidatorInterface $validator Validates a submission.
	 * @param PortalChallengeServiceInterface $challenge The portal's own challenge.
	 * @param PortalCatalogueReaderInterface $catalogue The published request entries.
	 * @param DestinationMappingInterface $destinationMapping The DestinationMapping helper.
	 * @param PortalAddressLookupInterface|null $addresses Finds street and town for a postcode and number.
	 * @param PortalFamilyMembersInterface|null $family Lists and re-checks the resident's family from the BRP.
	 * @param FormStatementsInterface|null $statements Resolves and checks the statements a form asks.
	 * @param FormConfirmationMailerInterface|null $confirmationMail Mails the resident the reference and a summary.
	 * @param PortalFormCalculatorInterface|null $calculator Works out the form's calculated fields again on submit.
	 * @param PortalFormDecisionInterface|null $decision Asks the rule engine for the decisions a form's steps declare.
	 * @param PortalFeeInterface|null $fees Checks a fee and the address a resident may be sent to pay at.
	 * @param PortalContributionRegistryInterface|null $registry Finds the case app's pay action in the subject's own manifest.
	 * @param PortalActionForwarderInterface|null $forwarder Forwards the pay action with a server-built body.
	 * @param PortalDeepLinkBuilderInterface|null $deepLinks Builds the address the resident returns to.
	 * @param PortalEmailVerificationInterface|null $emailVerification Checks the proof that an e-mail address was verified.
	 * @param DestinationIntakeInterface|null $intake Submits the answers into the binding's destination (decision 179).
	 * @param DestinationLookupInterface|null $lookup Finds the object a reference belongs to.
	 * @param PortalFormAvailabilityInterface|null $availability Whether a form takes submissions now (REQ-FGV-001).
	 * @param OnBehalfFillingInterface|null $onBehalf The desk employee who fills a form in for a resident (resident-identity-in-forms T06).
	 * @param PortalFormFetchInterface|null $fetches Runs the fetches a form step declares through integriq (data-lookups-and-checks-in-forms T05).
	 * @param CaseCosign|null $caseCosign Writes the co-signer onto the case the submit creates (cosign-waits-on-the-case).
	 * @param AccountRecordChoices|null $accountRecords Offers the resident's own records as choices in a form.
	 * @param PortalAccountServiceInterface|null $accounts Finds the resident's portal account, for the name a statement may carry.
	 */
	public function __construct(
		IRequest $request,
		private readonly PortalResolverInterface $portals,
		private readonly PortalSessionServiceInterface $session,
		private readonly PortalFormBindingResolverInterface $bindings,
		private readonly PortalApplicantPrefillInterface $prefill,
		PortalFormValidatorInterface $validator,
		private readonly PortalChallengeServiceInterface $challenge,
		private readonly PortalCatalogueReaderInterface $catalogue,
		private readonly DestinationMappingInterface $destinationMapping,
		private readonly ?PortalAddressLookupInterface $addresses = null,
		private readonly ?PortalFamilyMembersInterface $family = null,
		?FormStatementsInterface $statements = null,
		?FormConfirmationMailerInterface $confirmationMail = null,
		?PortalFormCalculatorInterface $calculator = null,
		?PortalFormDecisionInterface $decision = null,
		?PortalFeeInterface $fees = null,
		?PortalContributionRegistryInterface $registry = null,
		?PortalActionForwarderInterface $forwarder = null,
		?PortalDeepLinkBuilderInterface $deepLinks = null,
		?PortalEmailVerificationInterface $emailVerification = null,
		private readonly ?DestinationIntakeInterface $intake = null,
		private readonly ?DestinationLookupInterface $lookup = null,
		private readonly ?PortalFormAvailabilityInterface $availability = null,
		private readonly ?OnBehalfFillingInterface $onBehalf = null,
		?PortalFormFetchInterface $fetches = null,
		private readonly ?CaseCosign $caseCosign = null,
		private readonly ?AccountRecordChoices $accountRecords = null,
		private readonly ?PortalAccountServiceInterface $accounts = null,
	) {
		parent::__construct(appName: AppIdentity::APP_ID, request: $request);
		$this->checks       = new PortalSubmissionChecks(
			validator: $validator,
			family: $family,
			statements: $statements,
			calculator: $calculator,
			decision: $decision,
			emailVerification: $emailVerification,
			fetches: $fetches
		);
		$this->payments     = new PortalIntakePayments(
			lookup: $lookup,
			// The pay route charges the published form's own fee when it
			// serves one, as the form page showed (intake-pay-on-submit T09).
			fees: $this->feesWithForm(fees: $fees, forms: $bindings),
			registry: $registry,
			forwarder: $forwarder,
			deepLinks: $deepLinks
		);
		$this->confirmation = new PortalIntakeConfirmation(confirmationMail: $confirmationMail);
		$this->caseLinks    = SubmittedCaseLink::over(registry: $registry);
	}//end __construct()

	/**
	 * The fee reader the pay route uses: one that looks up the binding's
	 * published form, or null when the portal reads no fees.
	 *
	 * @param PortalFeeInterface|null            $fees  The fee reader.
	 * @param PortalFormBindingResolverInterface $forms Finds the published form of a binding.
	 *
	 * @return PortalFeeInterface|null
	 *
	 * @spec openspec/changes/archive/2026-11-29-intake-pay-on-submit/tasks.md#t09
	 */
	private function feesWithForm(?PortalFeeInterface $fees, PortalFormBindingResolverInterface $forms): ?PortalFeeInterface {
		if ($fees === null) {
			return null;
		}

		return new PublishedFormFee(fees: $fees, forms: $forms);
	}//end feesWithForm()

	/**
	 * The entry point: the published catalogue, by topic.
	 *
	 * @param string $portal The portal's slug, as the site renderer names it inside Nextcloud; empty resolves the portal from the host.
	 *
	 * @return JSONResponse The topics and their requests.
	 *
	 * @spec openspec/specs/portal-intake-form/spec.md
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 60, period: 60)]
	public function catalogue(string $portal = ''): JSONResponse {
		$site = $this->site(portal: $portal);
		if ($site === null) {
			return new JSONResponse(['error' => 'portal_not_found'], Http::STATUS_NOT_FOUND);
		}

		return new JSONResponse(['topics' => $this->catalogue->topicsFor(portal: (string)($site['slug'] ?? ''))]);
	}//end catalogue()

	/**
	 * Street and town for a postcode and house number.
	 *
	 * Public, because forms can be anonymous, and throttled per client. A miss
	 * and a register that cannot be read answer the same 404, so the form
	 * falls back to typing the street and town by hand.
	 *
	 * @param string $postcode The postcode.
	 * @param string $number   The house number.
	 * @param string $letter   The house letter.
	 * @param string $addition The addition.
	 *
	 * @return JSONResponse `{street, town}` or 404.
	 *
	 * @spec openspec/changes/archive/2026-12-02-data-lookups-and-checks-in-forms/tasks.md#t01
	 *
	 * @no-admin-idor-exempt Postcode and house number are public address data from the
	 * BAG, not a tenant's object: the lookup answers street and town for any caller and
	 * touches no account, case or organisation record. It is rate limited per client.
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 30, period: 60)]
	public function address(string $postcode='', string $number='', string $letter='', string $addition=''): JSONResponse {
		$found = $this->addresses?->find(postcode: $postcode, number: $number, letter: $letter, addition: $addition);
		if ($found === null) {
			return new JSONResponse(['error' => 'address_not_found'], Http::STATUS_NOT_FOUND);
		}

		return new JSONResponse($found);
	}//end address()

	/**
	 * The form a route is bound to, as it stands right now.
	 *
	 * @param string $route The in-portal route of the form page.
	 * @param string $portal The portal's slug, as the site renderer names it inside Nextcloud; empty resolves the portal from the host.
	 *
	 * @return JSONResponse The render payload, or a refusal.
	 *
	 * @spec openspec/specs/portal-intake-form/spec.md
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 60, period: 60)]
	public function form(string $route, string $portal = ''): JSONResponse {
		$bound = $this->bound(route: $route, portal: $portal);
		if ($bound instanceof JSONResponse) {
			return $bound;
		}

		[$site, $binding] = $bound;
		$unavailable      = $this->availability?->unavailable(binding: $binding);
		if ($unavailable !== null) {
			// Closed, replaced, in maintenance or full: the page shows that
			// situation instead of the form; a saved draft is not touched
			// (form-governance-availability-retention-and-routing REQ-FGV-001).
			return $this->unavailableForm(unavailable: $unavailable);
		}

		return $this->renderForm(site: $site, binding: $binding);
	}//end form()

	/**
	 * The portal and the form binding a route names, or the not-found answer.
	 *
	 * @param string $route  The in-portal route of the form page.
	 * @param string $portal The portal's slug; empty resolves the portal from the host.
	 *
	 * @return array{0: array<string, mixed>, 1: array<string, mixed>}|JSONResponse The portal and the binding, or a 404.
	 *
	 * @spec openspec/specs/portal-intake-form/spec.md
	 */
	private function bound(string $route, string $portal): array|JSONResponse {
		$site = $this->site(portal: $portal);
		if ($site === null) {
			return new JSONResponse(['error' => 'portal_not_found'], Http::STATUS_NOT_FOUND);
		}

		$binding = $this->bindings->bindingFor(portal: (string)($site['slug'] ?? ''), route: $route);
		if ($binding === null) {
			return new JSONResponse(['error' => 'form_not_found'], Http::STATUS_NOT_FOUND);
		}

		return [$site, $binding];
	}//end bound()

	/**
	 * The render payload of a form that is not available: no fields, only the situation.
	 *
	 * @param array<string, mixed> $unavailable The situation and what its page shows.
	 *
	 * @return JSONResponse
	 *
	 * @spec openspec/specs/portal-intake-form/spec.md
	 */
	private function unavailableForm(array $unavailable): JSONResponse {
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
	 * The render payload of an available form, or the sign-in refusal.
	 *
	 * @param array<string, mixed> $site    The portal.
	 * @param array<string, mixed> $binding The form binding.
	 *
	 * @return JSONResponse
	 *
	 * @spec openspec/specs/portal-intake-form/spec.md
	 */
	private function renderForm(array $site, array $binding): JSONResponse {
		$subject = $this->subject();
		$render  = $this->withAccountRecords(render: $this->bindings->render(binding: $binding), subject: $subject);
		$employee = $this->deskEmployee(site: $site, binding: $binding, subject: $subject);
		if ($employee instanceof JSONResponse) {
			return $employee;
		}

		$refusal = null;
		if ($employee === null) {
			$refusal = $this->signInRefusal(site: $site, binding: $binding, render: $render, subject: $subject);
		}

		if ($refusal !== null) {
			return $refusal;
		}

		return new JSONResponse($this->withCompanions(render: $render, site: $site, subject: $subject, binding: $binding, employee: $employee));
	}//end renderForm()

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
	private function withCompanions(array $render, array $site, array|null $subject, array $binding, array|null $employee): array {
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
			$render['applicantName'] = $this->applicantName(subject: $subject);
		}

		$render['steps']      = $this->checks->stepsForTheBrowser(steps: (array)($render['steps'] ?? []));

		if (($render['settings']['challenge'] ?? false) === true) {
			$render['challenge'] = $this->challenge->issue(site: $site, surface: 'form');
		}

		return $render;
	}//end withCompanions()

	/**
	 * Submit a form.
	 *
	 * @param string $route The form page submitted.
	 * @param array<string, mixed> $answers What the citizen answered.
	 * @param string $nonce The challenge nonce, when one was issued.
	 * @param string $solution The solution to it.
	 * @param int $expiresAt The expiry issued with the nonce.
	 * @param string $signature This instance's signature over the nonce.
	 * @param string $portal The portal's slug, as the site renderer names it inside Nextcloud; empty resolves the portal from the host.
	 * @param array<int, string> $statements The keys of the statements the citizen ticked.
	 * @param array<string, string> $verifiedEmails Proofs of verified e-mail addresses, by address.
	 * @param array<string, mixed> $onBehalf The applicant a desk employee fills the form in for: `{kind, value}`.
	 *
	 * @return JSONResponse The reference, the per-field errors, or a refusal.
	 *
	 * @spec openspec/specs/portal-intake-form/spec.md
	 * @spec openspec/specs/portal-form-identity/spec.md#requirement-an-employee-can-fill-in-a-form-for-a-resident-or-company-req-rif-005
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 20, period: 60)]
	public function submit(
		string $route,
		array $answers = [],
		string $nonce = '',
		string $solution = '',
		int $expiresAt = 0,
		string $signature = '',
		string $portal = '',
		array $statements = [],
		array $verifiedEmails = [],
		array $onBehalf = [],
	): JSONResponse {
		$bound = $this->bound(route: $route, portal: $portal);
		if ($bound instanceof JSONResponse) {
			return $bound;
		}

		[$site, $binding] = $bound;
		$admitted         = $this->admitted(site: $site, binding: $binding, onBehalf: $onBehalf);
		if ($admitted instanceof JSONResponse) {
			return $admitted;
		}

		[$render, $subject, $desk] = $admitted;
		$proof = ['nonce' => $nonce, 'solution' => $solution, 'expiresAt' => $expiresAt, 'signature' => $signature];
		if ($this->challengeFailed(site: $site, render: $render, answers: $answers, proof: $proof) === true) {
			return new JSONResponse(['error' => 'challenge_failed'], Http::STATUS_FORBIDDEN);
		}

		$prepared = $this->checks->prepare(
			render: $render,
			site: $site,
			route: $route,
			answers: $answers,
			subject: $subject,
			statements: $statements,
			verifiedEmails: $verifiedEmails
		);
		if ($prepared instanceof JSONResponse) {
			return $prepared;
		}

		return $this->deliver(binding: $binding, render: $render, prepared: $prepared, subject: $subject, site: $site, extra: $desk);
	}//end submit()

	/**
	 * Whether the form takes this submission at all: available, submittable here,
	 * and the session meets its sign-in level.
	 *
	 * @param array<string, mixed> $site    The portal.
	 * @param array<string, mixed> $binding The form binding.
	 * @param array<string, mixed> $onBehalf The request's applicant, for a desk employee's submission.
	 *
	 * @return array{0: array<string, mixed>, 1: array<string, mixed>|null, 2: array<string, mixed>}|JSONResponse The rendered
	 *         form, the subject and the desk employee's server values, or the refusal.
	 *
	 * @spec openspec/specs/portal-intake-form/spec.md
	 * @spec openspec/specs/portal-form-identity/spec.md#requirement-an-employee-can-fill-in-a-form-for-a-resident-or-company-req-rif-005
	 */
	private function admitted(array $site, array $binding, array $onBehalf = []): array|JSONResponse {
		$closed = $this->unavailableRefusal(binding: $binding);
		if ($closed !== null) {
			return $closed;
		}

		$subject = $this->subject();
		$render = $this->withAccountRecords(render: $this->bindings->render(binding: $binding), subject: $subject);
		$desk = $this->deskSubmission(site: $site, binding: $binding, subject: $subject, onBehalf: $onBehalf);
		if ($desk instanceof JSONResponse) {
			return $desk;
		}

		$subject = $this->subjectAfterDesk(subject: $subject, desk: $desk);
		$refusal = $this->residentRefusal(form: compact('site', 'binding', 'render', 'desk'), subject: $subject);

		return ($refusal ?? [$render, $subject, $desk + (new SessionPartyField())->serverValue(subject: $subject)]);
	}//end admitted()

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
	private function subjectAfterDesk(?array $subject, array $desk): ?array {
		if ($desk !== []) {
			return null;
		}

		return $subject;
	}//end subjectAfterDesk()

	/**
	 * The refusal for a form the page no longer offers, or null while it is offered.
	 *
	 * @param array<string, mixed> $binding The form binding.
	 *
	 * @return JSONResponse|null The 409, or null.
	 *
	 * @spec openspec/specs/portal-intake-form/spec.md
	 */
	private function unavailableRefusal(array $binding): ?JSONResponse {
		$unavailable = $this->availability?->unavailable(binding: $binding);
		if ($unavailable === null) {
			return null;
		}

		// The server refuses what the page no longer offers (REQ-FGV-001).
		return new JSONResponse(['error' => 'form_unavailable', 'unavailable' => $unavailable], Http::STATUS_CONFLICT);
	}//end unavailableRefusal()

	/**
	 * The refusal for a form that cannot be submitted here or by this session, or null.
	 *
	 * @param array<string, array<string, mixed>> $form    The `site`, the form `binding`, the `render`ed form and the `desk` values.
	 * @param array<string, mixed>|null           $subject The resident's session subject.
	 *
	 * @return JSONResponse|null The refusal, or null.
	 *
	 * @spec openspec/specs/portal-intake-form/spec.md
	 */
	private function residentRefusal(array $form, ?array $subject): ?JSONResponse {
		$refusal = $this->notSubmittable(render: $form['render']);
		// A desk employee sends it, so the resident's sign-in level does not apply.
		if ($refusal !== null || $form['desk'] !== []) {
			return $refusal;
		}

		return $this->signInRefusal(site: $form['site'], binding: $form['binding'], render: $form['render'], subject: $subject);
	}//end residentRefusal()

	/**
	 * Look up the applicant a desk employee fills the form in for, and
	 * prefill the form from the BRP or the KvK. Every lookup writes an audit
	 * line naming the employee and the number.
	 *
	 * @param string $route The form page.
	 * @param string $portal The portal's slug; empty resolves the portal from the host.
	 * @param string $kind `bsn`, `kvk` or `named`.
	 * @param string $value The BSN, the KvK number or the applicant's name.
	 *
	 * @return JSONResponse `{applicant, filledBy, available, prefill, reason}`, or 400, 403 or 404.
	 *
	 * @spec openspec/specs/portal-form-identity/spec.md#requirement-an-employee-can-fill-in-a-form-for-a-resident-or-company-req-rif-005
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 20, period: 60)]
	public function onBehalf(string $route = '', string $portal = '', string $kind = '', string $value = ''): JSONResponse {
		$site = $this->site(portal: $portal);
		$binding = null;
		if ($site !== null) {
			$binding = $this->bindings->bindingFor(portal: (string)($site['slug'] ?? ''), route: $route);
		}

		if ($site === null || $binding === null) {
			return new JSONResponse(['error' => 'form_not_found'], Http::STATUS_NOT_FOUND);
		}

		$employee = $this->deskEmployee(site: $site, binding: $binding, subject: $this->subject());
		if ($employee === null || $employee instanceof JSONResponse) {
			return ($employee ?? self::staffRefused());
		}

		$applicant = $this->onBehalf?->applicant(raw: ['kind' => $kind, 'value' => $value]);
		if ($applicant === null || $this->onBehalf === null) {
			return new JSONResponse(['error' => 'invalid_applicant'], Http::STATUS_BAD_REQUEST);
		}

		$render = $this->bindings->render(binding: $binding);
		$found  = $this->onBehalf->lookUp(site: $site, employee: $employee, applicant: $applicant, fields: (array)($render['fields'] ?? []));

		return new JSONResponse(['applicant' => $applicant, 'filledBy' => $employee] + $found);
	}//end onBehalf()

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
	private function deskEmployee(array $site, array $binding, ?array $subject): array|JSONResponse|null {
		if ($subject === null || ($subject['provider'] ?? '') !== OnBehalfFillingInterface::PROVIDER) {
			return null;
		}

		$employee = $this->onBehalf?->employee(site: $site, binding: $binding, uid: (string)($subject['subjectRef'] ?? ''));
		if ($employee === null) {
			return self::staffRefused();
		}

		return $employee;
	}//end deskEmployee()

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
	 */
	private function deskSubmission(array $site, array $binding, ?array $subject, array $onBehalf): array|JSONResponse {
		$employee = $this->deskEmployee(site: $site, binding: $binding, subject: $subject);
		if ($employee instanceof JSONResponse) {
			return $employee;
		}

		if ($employee === null) {
			// Only an employee names an applicant; anybody else who does is refused, not ignored.
			if ($onBehalf !== []) {
				return self::staffRefused();
			}

			return [];
		}

		$applicant = $this->onBehalf?->applicant(raw: $onBehalf);
		if ($applicant === null || $this->onBehalf === null) {
			return new JSONResponse(['error' => 'invalid_applicant'], Http::STATUS_BAD_REQUEST);
		}

		return $this->onBehalf->serverValues(employee: $employee, applicant: $applicant);
	}//end deskSubmission()

	/**
	 * The refusal of staff mode.
	 *
	 * @return JSONResponse 403 `staff_mode_refused`.
	 */
	private static function staffRefused(): JSONResponse {
		return new JSONResponse(['error' => 'staff_mode_refused'], Http::STATUS_FORBIDDEN);
	}//end staffRefused()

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
	private function challengeFailed(array $site, array $render, array $answers, array $proof): bool {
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

	/**
	 * Hand the prepared answers to the destination intake, with what the
	 * server knows about the submission, and answer the citizen: the
	 * destination's refusal, or the reference and confirmation moments after
	 * the confirmation mail went out.
	 *
	 * @param array<string, mixed> $binding The form binding.
	 * @param array<string, mixed> $render The rendered form.
	 * @param array<string, mixed> $prepared The checked answers and their server-side companions.
	 * @param array<string, mixed>|null $subject The signed-in subject, if any.
	 * @param array<string, mixed> $site The portal.
	 * @param array<string, mixed> $extra More server values: `filledBy` and `applicant` for a desk employee's submission.
	 *
	 * @return JSONResponse The acknowledgement or the refusal.
	 *
	 * @spec openspec/specs/portal-intake-form/spec.md
	 */
	private function deliver(array $binding, array $render, array $prepared, ?array $subject, array $site, array $extra = []): JSONResponse {
		$waiting = $this->caseCosign?->prepare(binding: $binding, render: $render, answers: $prepared['answers'], now: new DateTimeImmutable());
		if (($binding['cosign']['required'] ?? false) === true && ($waiting === null || isset($waiting['errors']) === true)) {
			return self::cosignerMissing(waiting: $waiting);
		}

		$submitted = $this->intake?->submit(
			binding: $binding,
			render: $render,
			answers: $prepared['answers'],
			subjectRef: (string)($subject['subjectRef'] ?? ''),
			server: $this->serverFacts(site: $site, prepared: $prepared) + $extra + (array)($waiting['server'] ?? []),
			idempotencyKey: (string)$this->request->getHeader('Idempotency-Key')
		);
		if ($submitted === null || $submitted['ok'] === false) {
			$refusal = (new DestinationRefusal())->forSubmission(submitted: $submitted);
			return new JSONResponse($refusal['body'], $refusal['status']);
		}

		$answer   = (array)($submitted['answer'] ?? []);
		$caseLink = $this->caseLinks?->forSubmission(subject: $subject, binding: $binding, answer: $answer);

		return $this->acknowledged(
			submitted: $submitted,
			site: $site,
			render: $render,
			prepared: $prepared,
			waiting: $waiting,
			caseLink: $caseLink
		);
	}//end deliver()

	/**
	 * A form that needs a co-signer and could not name one on the case: the
	 * co-signer field's error, or 503 when the destination does not declare
	 * `intakeObligations` (the portal no longer holds requests itself).
	 *
	 * @param array<string, mixed>|null $waiting What CaseCosign::prepare() answered.
	 *
	 * @return JSONResponse The co-signer field's error, or 503.
	 *
	 * @spec openspec/changes/archive/2026-12-07-cosign-waits-on-the-case/specs/portal-form-identity/spec.md
	 */
	private static function cosignerMissing(?array $waiting): JSONResponse {
		if (isset($waiting['errors']) === true) {
			return new JSONResponse(['errors' => $waiting['errors']], Http::STATUS_BAD_REQUEST);
		}

		return new JSONResponse(['error' => 'cosign_unavailable'], Http::STATUS_SERVICE_UNAVAILABLE);
	}//end cosignerMissing()

	/**
	 * What the server knows about the submission, for the destination intake.
	 *
	 * @param array<string, mixed> $site     The portal.
	 * @param array<string, mixed> $prepared The checked answers and their server-side companions.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/specs/portal-intake-form/spec.md
	 */
	private function serverFacts(array $site, array $prepared): array {
		return [
			'portal' => (string)($site['slug'] ?? ''),
			'origin' => (string)$this->request->getHeader('Origin'),
			'statements' => $prepared['statements'],
			'decisions' => $prepared['decisions'],
			'verifiedEmails' => $prepared['verified'],
			'fieldMeta' => $this->destinationMapping->fieldMeta(computed: $prepared['computed']),
		];
	}//end serverFacts()

	/**
	 * Send the confirmation mail and answer the citizen with the reference and the confirmation moments.
	 *
	 * @param array<string, mixed> $submitted The intake's accepted answer.
	 * @param array<string, mixed> $site      The portal.
	 * @param array<string, mixed> $render    The rendered form.
	 * @param array<string, mixed> $prepared  The checked answers and their server-side companions.
	 * @param array<string, mixed>|null $waiting The co-signer the case waits on (CaseCosign::prepare()), or null.
	 * @param array<string, string>|null $caseLink The case the submission became, in the resident's own collections, or null.
	 *
	 * @return JSONResponse
	 *
	 * @spec openspec/specs/portal-intake-form/spec.md
	 * @spec openspec/specs/portal-form-statements/spec.md#requirement-the-confirmation-page-opens-the-case-the-submission-became-req-fci-004
	 */
	private function acknowledged(
		array $submitted,
		array $site,
		array $render,
		array $prepared,
		?array $waiting=null,
		?array $caseLink=null
	): JSONResponse {
		$invited = $this->caseCosign?->invited(site: $site, render: $render, prepared: $waiting, submitted: $submitted, answers: $prepared['answers']);
		[$prepared['answers'], $more] = ($invited ?? [$prepared['answers'], []]);
		$answer    = $submitted['answer'];
		$reference = (string)($answer['reference'] ?? '');
		$moments   = (array)($answer['confirmation'] ?? []);
		$mailedTo  = $this->confirmation->send(site: $site, render: $render, answers: $prepared['answers'], reference: $reference, moments: $moments);

		return new JSONResponse(
			array_merge(
				$moments,
				$this->acknowledgement(answer: $answer, reference: $reference, render: $render, mailedTo: $mailedTo),
				$more,
				['caseLink' => $caseLink]
			)
		);
	}//end acknowledged()

	/**
	 * The acknowledgement fields next to the confirmation moments.
	 *
	 * @param array<string, mixed> $answer    The intake's answer.
	 * @param string               $reference The case reference.
	 * @param array<string, mixed> $render    The rendered form.
	 * @param string               $mailedTo  The address the mail went to, or empty.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/specs/portal-intake-form/spec.md
	 */
	private function acknowledgement(array $answer, string $reference, array $render, string $mailedTo): array {
		return [
			'reference' => $reference,
			'id' => (string)($answer['id'] ?? ''),
			'receivedAt' => (string)($answer['receivedAt'] ?? ''),
			'state' => DestinationLookup::STATE_REGISTERED,
			'confirmationText' => (string)($render['settings']['confirmationText'] ?? ''),
			'confirmation' => ($render['settings']['confirmation'] ?? null),
			'mailedTo' => $mailedTo,
		];
	}//end acknowledgement()

	/**
	 * Decide one step at the step change: ask the rule engine on the server and
	 * answer with the outcome, the field it fills and the step it opens. The
	 * rule and its table never reach the browser.
	 *
	 * @param string $route The form page.
	 * @param string $step The id of the step that declares the decision.
	 * @param array<string, mixed> $answers The answers so far.
	 * @param string $portal The portal's slug; empty resolves it from the host.
	 *
	 * @return JSONResponse `{outcome, output, nextStep}`, 503 when the engine does not answer, or 404.
	 *
	 * @spec openspec/changes/archive/2026-11-25-form-flow-repeating-groups-calculations-and-decisions/tasks.md#t05
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 30, period: 60)]
	public function decide(string $route, string $step, array $answers = [], string $portal = ''): JSONResponse {
		$site = $this->site(portal: $portal);
		if ($site === null) {
			return new JSONResponse(['error' => 'portal_not_found'], Http::STATUS_NOT_FOUND);
		}

		$binding = $this->bindings->bindingFor(portal: (string)($site['slug'] ?? ''), route: $route);
		if ($binding === null) {
			return new JSONResponse(['error' => 'form_not_found'], Http::STATUS_NOT_FOUND);
		}

		$render  = $this->bindings->render(binding: $binding);
		$refusal = $this->signInRefusal(site: $site, binding: $binding, render: $render, subject: $this->subject());
		if ($refusal !== null) {
			return $refusal;
		}

		return $this->checks->decideStep(render: $render, step: $step, answers: $answers);
	}//end decide()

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

		$members = $this->familyMembers(subjectRef: (string)($subject['subjectRef'] ?? ''));
		if ($members === null) {
			return new JSONResponse(['error' => 'family_unavailable'], Http::STATUS_NOT_FOUND);
		}

		// The resident's own street and number for the board's line "Ze staan
		// op <adres> ingeschreven" (FormFamilyMembers); only when the list
		// is the people at that address.
		$answer = ['members' => $members];
		if ($this->sameAddressOnly() === true && $this->family !== null) {
			$answer['address'] = $this->family->homeOf(subjectRef: (string)($subject['subjectRef'] ?? ''));
		}

		return new JSONResponse($answer);
	}//end family()

	/**
	 * The resident's family from the BRP: at their own address unless the
	 * request asks for all; null when there is no BRP to ask or it does not answer.
	 *
	 * @param string $subjectRef The session's own subjectRef.
	 *
	 * @return array<int, array<string, mixed>>|null
	 *
	 * @spec openspec/changes/archive/2026-12-02-data-lookups-and-checks-in-forms/tasks.md#t04
	 */
	private function familyMembers(string $subjectRef): ?array {
		if ($this->family === null) {
			return null;
		}

		if ($this->sameAddressOnly() === true) {
			return $this->family->forSubject(subjectRef: $subjectRef);
		}

		return $this->family->allForSubject(subjectRef: $subjectRef);
	}//end familyMembers()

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
		$status  = $this->payments->statusWithPayment(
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

		return $this->payments->start(subject: $subject, site: $this->site(portal: $portal), reference: $reference, returnRoute: $returnRoute);
	}//end pay()

	/**
	 * The refusal for a form the portal accepts no submission for at all, or null.
	 *
	 * @param array<string, mixed> $render What the binding renders to.
	 *
	 * @return JSONResponse|null
	 */
	private function notSubmittable(array $render): ?JSONResponse {
		if (($render['resolvesToNoForm'] ?? false) === true || ($render['kind'] ?? '') === PortalFormBindingResolverInterface::KIND_EXTERNAL) {
			// An external intake is filled in at its own host; the portal has
			// nothing to accept here.
			return new JSONResponse(['error' => 'form_not_submittable'], Http::STATUS_FORBIDDEN);
		}

		return null;
	}//end notSubmittable()

	/**
	 * The refusal for a visitor whose session does not meet the form's
	 * sign-in level, or null when the visitor may go on.
	 *
	 * The level is the strictest of the portal's, the binding's and the
	 * form's own (portaliq#725). No session is a 401 so the page can offer the
	 * sign-in; a session below the level is a 403.
	 *
	 * @param array<string, mixed> $site The portal.
	 * @param array<string, mixed> $binding The binding.
	 * @param array<string, mixed> $render What the binding renders to.
	 * @param array<string, mixed>|null $subject The subject, or null.
	 *
	 * @return JSONResponse|null
	 */
	private function signInRefusal(array $site, array $binding, array $render, ?array $subject): ?JSONResponse {
		$gate = new FormSignInGate(bindings: $this->bindings, prefill: $this->prefill);

		return $gate->refusal(site: $site, binding: $binding, render: $render, subject: $subject);
	}//end signInRefusal()

	/**
	 * The rendered form with the options a field takes from the account's own
	 * records (choices-from-the-accounts-own-records). The page and the submit
	 * fill them the same way, so the server takes only a row the account holds.
	 *
	 * @param array<string, mixed>      $render  The rendered form.
	 * @param array<string, mixed>|null $subject The signed-in subject, or null.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/specs/portal-form-data/spec.md#requirement-a-choice-field-may-offer-the-accounts-own-records-req-dif-007
	 */
	private function withAccountRecords(array $render, ?array $subject): array {
		if ($this->accountRecords === null) {
			return $render;
		}

		return $this->accountRecords->filled(render: $render, subject: $subject);
	}//end withAccountRecords()

	/**
	 * The signed-in resident's own name from their portal account, or ''
	 * without a session, an account or a name that is one (never the
	 * reference or a number, as the header's rule).
	 *
	 * @param array<string, mixed>|null $subject The signed-in subject, if any.
	 *
	 * @return string The name, or ''.
	 *
	 * @spec openspec/specs/portal-intake-form/spec.md#requirement-a-form-may-open-with-a-step-0-beside-cards-as-its-board-draws-it
	 */
	private function applicantName(?array $subject): string {
		$subjectRef = (string)($subject['subjectRef'] ?? '');
		if ($subjectRef === '' || $this->accounts === null) {
			return '';
		}

		$account = $this->accounts->findBySubjectRef(subjectRef: $subjectRef);
		$name    = trim((string)($account['displayName'] ?? ''));
		if ($name === '' || $name === $subjectRef || $name === trim((string)($account['identityRef'] ?? '')) || ctype_digit($name) === true) {
			return '';
		}

		return $name;
	}//end applicantName()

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
