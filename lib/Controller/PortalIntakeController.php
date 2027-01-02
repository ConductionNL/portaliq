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

use OCA\Portaliq\Auth\PortalProtected;
use OCA\Portaliq\Kernel\AppIdentity;
use OCA\Portaliq\Kernel\Contracts\DestinationIntakeInterface;
use OCA\Portaliq\Kernel\Contracts\FormConfirmationMailerInterface;
use OCA\Portaliq\Kernel\Contracts\FormStatementsInterface;
use OCA\Portaliq\Kernel\Contracts\OnBehalfFillingInterface;
use OCA\Portaliq\Kernel\Contracts\PortalAccountServiceInterface;
use OCA\Portaliq\Kernel\Contracts\PortalAddressLookupInterface;
use OCA\Portaliq\Kernel\Contracts\PortalApplicantPrefillInterface;
use OCA\Portaliq\Kernel\Contracts\PortalCatalogueReaderInterface;
use OCA\Portaliq\Kernel\Contracts\PortalChallengeServiceInterface;
use OCA\Portaliq\Contribution\SessionPartyField;
use OCA\Portaliq\Kernel\Contracts\PortalContributionRegistryInterface;
use OCA\Portaliq\Kernel\Contracts\PortalEmailVerificationInterface;
use OCA\Portaliq\Kernel\Contracts\PortalFamilyMembersInterface;
use OCA\Portaliq\Kernel\Contracts\PortalFormAvailabilityInterface;
use OCA\Portaliq\Kernel\Contracts\PortalFormBindingResolverInterface;
use OCA\Portaliq\Kernel\Contracts\PortalFormCalculatorInterface;
use OCA\Portaliq\Kernel\Contracts\PortalFormDecisionInterface;
use OCA\Portaliq\Kernel\Contracts\PortalFormFetchInterface;
use OCA\Portaliq\Kernel\Contracts\PortalFormValidatorInterface;
use OCA\Portaliq\Kernel\Contracts\PortalResolverInterface;
use OCA\Portaliq\Kernel\Contracts\PortalSessionServiceInterface;
use OCA\Portaliq\Kernel\Contracts\PortalSubmissionChecksInterface;
use OCA\Portaliq\Service\Intake\AccountRecordChoices;
use OCA\Portaliq\Service\Intake\IntakeApplicant;
use OCA\Portaliq\Service\Intake\IntakeDelivery;
use OCA\Portaliq\Service\Intake\IntakeDesk;
use OCA\Portaliq\Service\Intake\IntakeFormCompanions;
use OCA\Portaliq\Service\Intake\IntakeRefusals;
use OCA\Portaliq\Service\Intake\CaseCosign;
use OCA\Portaliq\Service\Intake\PortalIntakeConfirmation;
use OCA\Portaliq\Service\Intake\PortalSubmissionChecks;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\AnonRateLimit;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\Attribute\PublicPage;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;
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
	use SessionSubjectAccess;

	/**
	 * The checks between a validated form and a recorded submission.
	 *
	 * @var PortalSubmissionChecksInterface
	 */
	private readonly PortalSubmissionChecksInterface $checks;

	/**
	 * Delivers a prepared submission and answers the resident.
	 *
	 * @var IntakeDelivery
	 */
	private readonly IntakeDelivery $delivery;

	/**
	 * The intake routes' refusal responses.
	 *
	 * @var IntakeRefusals
	 */
	private readonly IntakeRefusals $refusals;

	/**
	 * The applicant-bound parts of an intake render.
	 *
	 * @var IntakeApplicant
	 */
	private readonly IntakeApplicant $applicant;

	/**
	 * A desk employee's on-behalf filling.
	 *
	 * @var IntakeDesk
	 */
	private readonly IntakeDesk $desk;

	/**
	 * The visitor-dependent parts of a rendered form.
	 *
	 * @var IntakeFormCompanions
	 */
	private readonly IntakeFormCompanions $companions;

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
	 * @param PortalContributionRegistryInterface|null $registry Finds the case app's pay action in the subject's own manifest.
	 * @param PortalEmailVerificationInterface|null $emailVerification Checks the proof that an e-mail address was verified.
	 * @param DestinationIntakeInterface|null $intake Submits the answers into the binding's destination (decision 179).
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
		DestinationMappingInterface $destinationMapping,
		private readonly ?PortalAddressLookupInterface $addresses = null,
		?PortalFamilyMembersInterface $family = null,
		?FormStatementsInterface $statements = null,
		?FormConfirmationMailerInterface $confirmationMail = null,
		?PortalFormCalculatorInterface $calculator = null,
		?PortalFormDecisionInterface $decision = null,
		?PortalContributionRegistryInterface $registry = null,
		?PortalEmailVerificationInterface $emailVerification = null,
		?DestinationIntakeInterface $intake = null,
		private readonly ?PortalFormAvailabilityInterface $availability = null,
		?OnBehalfFillingInterface $onBehalf = null,
		?PortalFormFetchInterface $fetches = null,
		?CaseCosign $caseCosign = null,
		?AccountRecordChoices $accountRecords = null,
		?PortalAccountServiceInterface $accounts = null,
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
		$this->refusals     = new IntakeRefusals(bindings: $bindings, prefill: $prefill, availability: $availability);
		$this->delivery     = new IntakeDelivery(
			refusals: $this->refusals,
			destinationMapping: $destinationMapping,
			confirmation: new PortalIntakeConfirmation(confirmationMail: $confirmationMail),
			caseLinks: SubmittedCaseLink::over(registry: $registry),
			caseCosign: $caseCosign,
			intake: $intake
		);
		$this->applicant    = new IntakeApplicant(accountRecords: $accountRecords, accounts: $accounts, family: $family);
		$this->desk         = new IntakeDesk(refusals: $this->refusals, onBehalf: $onBehalf);
		$this->companions   = new IntakeFormCompanions(
			prefill: $prefill,
			checks: $this->checks,
			challenge: $challenge,
			applicant: $this->applicant
		);
	}//end __construct()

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
			return $this->refusals->unavailableForm(unavailable: $unavailable);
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
		$render  = $this->applicant->withAccountRecords(render: $this->bindings->render(binding: $binding), subject: $subject);
		$employee = $this->desk->employee(site: $site, binding: $binding, subject: $subject);
		if ($employee instanceof JSONResponse) {
			return $employee;
		}

		$refusal = null;
		if ($employee === null) {
			$refusal = $this->refusals->signIn(site: $site, binding: $binding, render: $render, subject: $subject);
		}

		if ($refusal !== null) {
			return $refusal;
		}

		return new JSONResponse($this->companions->add(render: $render, site: $site, subject: $subject, binding: $binding, employee: $employee));
	}//end renderForm()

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

		return $this->accept(
			form: ['site' => $site, 'binding' => $binding, 'render' => $render, 'route' => $route],
			sent: $this->sentBy(
				who: ['subject' => $subject, 'desk' => $desk],
				content: ['answers' => $answers, 'statements' => $statements, 'verifiedEmails' => $verifiedEmails],
				proof: ['nonce' => $nonce, 'solution' => $solution, 'expiresAt' => $expiresAt, 'signature' => $signature]
			)
		);
	}//end submit()

	/**
	 * What one submission sent, in the shape accept() reads.
	 *
	 * @param array<string, mixed> $who     The admitted `subject` and the `desk`.
	 * @param array<string, mixed> $content The `answers`, `statements` and `verifiedEmails`.
	 * @param array<string, mixed> $proof   The anti-abuse `nonce`, `solution`, `expiresAt` and `signature`.
	 *
	 * @return array<string, mixed>
	 */
	private function sentBy(array $who, array $content, array $proof): array {
		return [
			'subject'        => $who['subject'],
			'desk'           => $who['desk'],
			'answers'        => $content['answers'],
			'statements'     => $content['statements'],
			'verifiedEmails' => $content['verifiedEmails'],
			'proof'          => $proof,
		];
	}//end sentBy()

	/**
	 * Check the challenge and the answers of an admitted submission and deliver it.
	 *
	 * @param array<string, mixed> $form The form: `site`, `binding`, `render` and `route`.
	 * @param array<string, mixed> $sent What was sent: the `subject` and the desk employee's server values `desk`, the `answers`,
	 *        `statements`, `verifiedEmails` and the challenge `proof`.
	 *
	 * @return JSONResponse The reference, the per-field errors, or a refusal.
	 *
	 * @spec openspec/specs/portal-intake-form/spec.md
	 */
	private function accept(array $form, array $sent): JSONResponse {
		if ($this->companions->challengeFailed(site: $form['site'], render: $form['render'], answers: $sent['answers'], proof: $sent['proof']) === true) {
			return new JSONResponse(['error' => 'challenge_failed'], Http::STATUS_FORBIDDEN);
		}

		$prepared = $this->prepared(form: $form, sent: $sent);
		if ($prepared instanceof JSONResponse) {
			return $prepared;
		}

		return $this->deliver(form: $form, sent: $sent + ['prepared' => $prepared]);
	}//end accept()

	/**
	 * Check the answers of a submission whose challenge held.
	 *
	 * @param array<string, mixed> $form The form: `site`, `binding`, `render` and `route`.
	 * @param array<string, mixed> $sent What was sent, as accept() takes it.
	 *
	 * @return array<string, mixed>|JSONResponse The prepared submission, or the per-field errors.
	 */
	private function prepared(array $form, array $sent): array|JSONResponse {
		return $this->checks->prepare(
			render: $form['render'],
			site: $form['site'],
			route: $form['route'],
			answers: $sent['answers'],
			subject: $sent['subject'],
			statements: $sent['statements'],
			verifiedEmails: $sent['verifiedEmails']
		);
	}//end prepared()

	/**
	 * Hand a prepared submission to the form's delivery.
	 *
	 * @param array<string, mixed> $form The form: `site`, `binding`, `render` and `route`.
	 * @param array<string, mixed> $sent What was sent, as accept() takes it, plus the `prepared` submission.
	 *
	 * @return JSONResponse The reference or a refusal.
	 */
	private function deliver(array $form, array $sent): JSONResponse {
		return $this->delivery->deliver(
			binding: $form['binding'],
			render: $form['render'],
			prepared: $sent['prepared'],
			subject: $sent['subject'],
			site: $form['site'],
			extra: $sent['desk'],
			request: ['origin' => (string)$this->request->getHeader('Origin'), 'idempotencyKey' => (string)$this->request->getHeader('Idempotency-Key')]
		);
	}//end deliver()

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
		$closed = $this->refusals->unavailable(binding: $binding);
		if ($closed !== null) {
			return $closed;
		}

		$subject = $this->subject();
		$render = $this->applicant->withAccountRecords(render: $this->bindings->render(binding: $binding), subject: $subject);
		$desk = $this->desk->submission(site: $site, binding: $binding, subject: $subject, onBehalf: $onBehalf);
		if ($desk instanceof JSONResponse) {
			return $desk;
		}

		$subject = $this->desk->subjectAfter(subject: $subject, desk: $desk);
		$refusal = $this->refusals->resident(form: compact('site', 'binding', 'render', 'desk'), subject: $subject);

		return ($refusal ?? [$render, $subject, $desk + (new SessionPartyField())->serverValue(subject: $subject)]);
	}//end admitted()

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

		$employee = $this->desk->employee(site: $site, binding: $binding, subject: $this->subject());
		if ($employee === null || $employee instanceof JSONResponse) {
			return ($employee ?? $this->refusals->staff());
		}

		$found = $this->desk->lookUp(
			site: $site,
			employee: $employee,
			render: $this->bindings->render(binding: $binding),
			raw: ['kind' => $kind, 'value' => $value]
		);
		if ($found === null) {
			return new JSONResponse(['error' => 'invalid_applicant'], Http::STATUS_BAD_REQUEST);
		}

		return new JSONResponse($found);
	}//end onBehalf()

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
		$refusal = $this->refusals->signIn(site: $site, binding: $binding, render: $render, subject: $this->subject());
		if ($refusal !== null) {
			return $refusal;
		}

		return $this->checks->decideStep(render: $render, step: $step, answers: $answers);
	}//end decide()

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
