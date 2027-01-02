<?php

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Controller;

use OCA\Portaliq\Controller\PortalIntakeController;
use OCA\Portaliq\Service\Identity\PortalChallengeService;
use OCA\Portaliq\Service\Intake\PortalApplicantPrefill;
use OCA\Portaliq\Service\Intake\PortalCatalogueReader;
use OCA\Portaliq\Service\Intake\PortalFormBindingResolver;
use OCA\Portaliq\Service\Intake\PortalFormValidator;
use OCA\Portaliq\Service\Intake\DestinationIntake;
use OCA\Portaliq\Service\Intake\DestinationLookup;
use OCA\Portaliq\Service\Intake\DestinationMapping;
use OCA\Portaliq\Service\Intake\DestinationSubmit;
use OCA\Portaliq\Service\PortalSchemaReader;
use OCA\Portaliq\Tests\Unit\Service\Intake\Fakes\FormSubmitFake;
use Psr\Log\LoggerInterface;
use OCA\Portaliq\Service\PortalResolver;
use OCA\Portaliq\Service\PortalSessionService;
use OCP\AppFramework\Http;
use OCP\IL10N;
use OCP\IRequest;
use PHPUnit\Framework\TestCase;

/**
 * portal-intake-form-as-an-object, the order of the intake: an invalid
 * submission is refused before anything is recorded and long before the case
 * app is called, an external binding accepts nothing, and the reference page
 * answers the submission's real state.
 *
 * @spec openspec/specs/portal-intake-form/spec.md
 */
class PortalIntakeControllerTest extends TestCase {

	/**
	 * The doubles the controller under test is built from.
	 *
	 * @var array<string, mixed>
	 */
	private array $doubles = [];

	/**
	 * The request fields the next submit reads.
	 *
	 * @var array<string, mixed>
	 */
	private array $params = [];

	/**
	 * The status controller built beside the intake controller by controller().
	 *
	 * @var \OCA\Portaliq\Controller\PortalIntakeStatusController|null
	 */
	private ?\OCA\Portaliq\Controller\PortalIntakeStatusController $statusSide = null;

	/**
	 * OpenRegister's submit service, faked: the only writer a submit reaches.
	 *
	 * @var FormSubmitFake
	 */
	private FormSubmitFake $submit;

	/**
	 * Set by a test in which nothing may reach the destination.
	 *
	 * @var bool
	 */
	private bool $forbidSubmit = false;

	/**
	 * The register lookup and the audit trail behind the desk staff mode.
	 *
	 * @var array<string, mixed>
	 */
	private array $deskDoubles = [];

	/**
	 * A refused submit stores nothing: OpenRegister's submit service was never asked.
	 *
	 * @return void
	 */
	protected function assertPostConditions(): void {
		if ($this->forbidSubmit === true) {
			$this->assertSame([], $this->submit->calls, 'nothing may reach the destination');
		}
	}//end assertPostConditions()

	public function testAnInvalidSubmissionIsRefusedBeforeAnythingIsRecorded(): void {
		$controller = $this->controller(render: $this->hostedForm());
		$this->forbidSubmit = true;

		$response = $this->asked(controller: $controller, params: ['route' => 'aanvragen/verhuizing', 'answers' => ['toelichting' => 'Ik verhuis.']])->submit();

		$this->assertSame(Http::STATUS_BAD_REQUEST, $response->getStatus());
		$this->assertArrayHasKey('postcode', $response->getData()['errors']);

	}//end testAnInvalidSubmissionIsRefusedBeforeAnythingIsRecorded()

	public function testAValidSubmissionIsAcknowledgedWithTheFormsConfirmation(): void {
		$controller = $this->controller(render: $this->hostedForm());

		$data = $this->asked(controller: $controller, params: ['route' => 'aanvragen/verhuizing', 'answers' => ['postcode' => '1234 AB']])->submit()->getData();

		$this->assertSame('2026-0042', $data['reference']);
		$this->assertSame('registered', $data['state']);
		$this->assertSame('2026-10-11T09:00:00+00:00', $data['receivedAt']);
		$this->assertSame('2026-10-13T09:00:00+02:00', $data['termStartsAt']);
		$this->assertSame('2026-11-24', $data['deadline']);
		$this->assertSame('Bedankt, u hoort van ons.', $data['confirmationText']);
		$this->assertSame(['register' => 'dossiq', 'schema' => 'case'], $this->submit->calls[0]['destination']);
		$this->assertSame(['postcode' => '1234 AB'], $this->submit->calls[0]['payload']);
		// Anonymous: no subject stamped, and OpenRegister gets no user.
		$this->assertArrayNotHasKey('portalSubject', $this->submit->calls[0]['mapping']['fixed']);
		$this->assertNull($this->submit->calls[0]['subject']);

	}//end testAValidSubmissionIsAcknowledgedWithTheFormsConfirmation()

	public function testAnExternalBindingAcceptsNoSubmission(): void {
		$controller = $this->controller(render: ['kind' => 'external', 'resolvesToNoForm' => false, 'destination' => 'formulieren.example.org', 'settings' => []]);
		$this->forbidSubmit = true;

		$response = $this->asked(controller: $controller, params: ['route' => 'aanvragen/verhuizing', 'answers' => []])->submit();

		$this->assertSame(Http::STATUS_FORBIDDEN, $response->getStatus());

	}//end testAnExternalBindingAcceptsNoSubmission()

	public function testABindingThatResolvesToNoFormAcceptsNothing(): void {
		$controller = $this->controller(render: ['kind' => 'hosted', 'resolvesToNoForm' => true, 'fields' => [], 'settings' => []]);
		$this->forbidSubmit = true;

		$this->assertSame(Http::STATUS_FORBIDDEN, $this->asked(controller: $controller, params: ['route' => 'aanvragen/verhuizing', 'answers' => []])->submit()->getStatus());

	}//end testABindingThatResolvesToNoFormAcceptsNothing()

	public function testAnUnsolvedChallengeStopsTheSubmissionBeforeValidation(): void {
		$render = $this->hostedForm();
		$render['settings']['challenge'] = true;
		$controller = $this->controller(render: $render);
		$this->doubles['challenge']->method('accepts')->willReturn(false);
		$this->forbidSubmit = true;

		$response = $this->asked(controller: $controller, params: ['route' => 'aanvragen/verhuizing', 'answers' => ['postcode' => '1234 AB'], 'nonce' => 'nonce-1', 'solution' => 'nonsense'])->submit();

		$this->assertSame(['error' => 'challenge_failed'], $response->getData());

	}//end testAnUnsolvedChallengeStopsTheSubmissionBeforeValidation()

	public function testASubmitToAnUnknownPortalIsNotFound(): void {
		$controller = $this->controller(render: $this->hostedForm(), site: null);
		$this->forbidSubmit = true;

		$response = $this->asked(controller: $controller, params: ['route' => 'aanvragen/verhuizing', 'answers' => ['postcode' => '1234 AB']])->submit();

		$this->assertSame(Http::STATUS_NOT_FOUND, $response->getStatus());
		$this->assertSame(['error' => 'portal_not_found'], $response->getData());

	}//end testASubmitToAnUnknownPortalIsNotFound()

	public function testASolvedChallengeIsCheckedWithWhatWasSentAndTheSubmissionProceeds(): void {
		$render = $this->hostedForm();
		$render['settings']['challenge'] = true;
		$controller = $this->controller(render: $render);
		$this->doubles['challenge']->expects($this->once())->method('accepts')->with(
			['slug' => 'gemeente-x', 'organisation' => 'gemeente-x'],
			'form',
			['postcode' => '1234 AB'],
			'nonce-1',
			'solved',
			1700000000,
			'sig-1'
		)->willReturn(true);

		$data = $this->asked(controller: $controller, params: ['route' => 'aanvragen/verhuizing', 'answers' => ['postcode' => '1234 AB'], 'nonce' => 'nonce-1', 'solution' => 'solved', 'expiresAt' => 1700000000, 'signature' => 'sig-1'])->submit()->getData();

		$this->assertSame('2026-0042', $data['reference']);
		$this->assertSame('u-1', $data['id']);
		$this->assertCount(1, $this->submit->calls);

	}//end testASolvedChallengeIsCheckedWithWhatWasSentAndTheSubmissionProceeds()

	/**
	 * The submission's fields arrive as the form posts them: an expiry as a
	 * numeric string reaches the challenge as an integer, and a field of the
	 * wrong type (a string sent as `answers`, a list sent as `nonce`) reads as
	 * the old default, an empty list or an empty string.
	 *
	 * @return void
	 */
	public function testSubmittedFieldsReachTheChallengeInTheirTypes(): void {
		$render = $this->hostedForm();
		$render['settings']['challenge'] = true;
		$controller = $this->controller(render: $render);
		$this->doubles['challenge']->expects($this->once())->method('accepts')->with(
			$this->anything(),
			$this->identicalTo('form'),
			$this->identicalTo([]),
			$this->identicalTo(''),
			$this->identicalTo('solved'),
			$this->identicalTo(1700000000),
			$this->identicalTo('sig-1')
		)->willReturn(false);

		$this->asked(controller: $controller, params: ['route' => 'aanvragen/verhuizing', 'answers' => 'postcode=1234AB', 'nonce' => ['nonce-1'], 'solution' => 'solved', 'expiresAt' => '1700000000', 'signature' => 'sig-1'])->submit();

		$this->assertCount(0, $this->submit->calls);

	}//end testSubmittedFieldsReachTheChallengeInTheirTypes()

	public function testAnUnknownRouteIsNotAForm(): void {
		$controller = $this->controller(render: $this->hostedForm(), binding: null);

		$this->assertSame(Http::STATUS_NOT_FOUND, $controller->form(route: 'aanvragen/bestaat-niet')->getStatus());
		$this->assertSame(Http::STATUS_NOT_FOUND, $this->asked(controller: $controller, params: ['route' => 'aanvragen/bestaat-niet'])->submit()->getStatus());

	}//end testAnUnknownRouteIsNotAForm()

	public function testTheRenderCarriesThePrefillAndTheFormsFields(): void {
		$controller = $this->controller(render: $this->hostedForm());
		$this->doubles['prefill']->method('forSubject')->willReturn(['applicantName' => 'Ans de Vries']);
		$this->doubles['prefill']->method('yiviRequest')->willReturn(['pbdf.gemeente.personalData.fullname']);

		$data = $controller->form(route: 'aanvragen/verhuizing')->getData();

		$this->assertSame(['postcode'], array_column($data['fields'], 'name'));
		$this->assertSame(['applicantName' => 'Ans de Vries'], $data['prefill']);
		$this->assertSame(['pbdf.gemeente.personalData.fullname'], $data['yiviAttributes']);

	}//end testTheRenderCarriesThePrefillAndTheFormsFields()


	/**
	 * The applicant's name comes from their account's display name, never a blank, the subject ref, the identity ref or a number.
	 *
	 * @return void
	 */
	public function testTheRenderNamesTheApplicantByTheirAccountsDisplayName(): void {
		$names = [
			'Ans de Vries' => 'Ans de Vries',
			'  ' => '',
			'bsn:999993653' => '',
			'999993653' => '',
			'id-anna' => '',
		];
		foreach ($names as $displayName => $expected) {
			$accounts = $this->createMock(\OCA\Portaliq\Kernel\Contracts\PortalAccountServiceInterface::class);
			$accounts->method('findBySubjectRef')->with('bsn:999993653')->willReturn(['displayName' => $displayName, 'identityRef' => 'id-anna']);
			$controller = $this->controller(
				render: $this->hostedForm(),
				subject: ['subjectRef' => 'bsn:999993653', 'trust' => 'substantial'],
				accounts: $accounts
			);

			$this->assertSame(
				expected: $expected,
				actual: $controller->form(route: 'aanvragen/verhuizing')->getData()['applicantName'],
				message: 'display name ' . $displayName
			);
		}

	}//end testTheRenderNamesTheApplicantByTheirAccountsDisplayName()

	public function testAnUnknownReferenceIsNotFound(): void {
		$controller = $this->controller(render: $this->hostedForm());
		$this->doubles['lookup']->method('find')->willReturn(null);

		$this->assertSame(Http::STATUS_NOT_FOUND, $this->side($controller)->status(reference: 'AANVRAAG-NOPE')->getStatus());

	}//end testAnUnknownReferenceIsNotFound()

	public function testTheEntryPointListsWhatTheCatalogueSaysToday(): void {
		$controller = $this->controller(render: $this->hostedForm());
		$this->doubles['catalogue']->method('topicsFor')->willReturn([['topic' => 'Wonen', 'entries' => [['title' => 'Verhuizing doorgeven', 'route' => 'aanvragen/verhuizing', 'summary' => '']]]]);

		$data = $controller->catalogue()->getData();

		$this->assertSame('Wonen', $data['topics'][0]['topic']);

	}//end testTheEntryPointListsWhatTheCatalogueSaysToday()

	/**
	 * The public site inside Nextcloud names its portal by slug, as the
	 * content API does; every intake endpoint resolves that portal rather
	 * than falling back to the host alone.
	 *
	 * @return void
	 */
	public function testTheSiteNamesItsPortalBySlugOnEveryIntakeEndpoint(): void {
		$controller = $this->controller(render: $this->hostedForm());
		$this->doubles['portals']->expects($this->exactly(4))
			->method('resolve')
			->with($this->anything(), 'gemeente-y');
		$this->doubles['catalogue']->method('topicsFor')->willReturn([]);

		$controller->catalogue(portal: 'gemeente-y');
		$controller->form(route: 'aanvragen/verhuizing', portal: 'gemeente-y');
		$this->asked(controller: $controller, params: ['route' => 'aanvragen/verhuizing', 'answers' => ['postcode' => '1234 AB'], 'portal' => 'gemeente-y'])->submit();
		$this->side($controller)->status(reference: 'AANVRAAG-1', portal: 'gemeente-y');

	}//end testTheSiteNamesItsPortalBySlugOnEveryIntakeEndpoint()

	/**
	 * Without a slug the portal is resolved from the host, as before.
	 *
	 * @return void
	 */
	public function testWithoutASlugThePortalComesFromTheHost(): void {
		$controller = $this->controller(render: $this->hostedForm());
		$this->doubles['portals']->expects($this->once())
			->method('resolve')
			->with($this->anything(), null);
		$this->doubles['catalogue']->method('topicsFor')->willReturn([]);

		$controller->catalogue();

	}//end testWithoutASlugThePortalComesFromTheHost()

	public function testAFormRequiringDigidIsNotRenderedToAnAnonymousVisitor(): void {
		// portaliq#725: on the portal's own page a form above `low` needs a
		// session at or above that level before it is rendered.
		$controller = $this->controller(render: $this->hostedForm() + ['minTrust' => 'substantial']);
		$this->doubles['prefill']->expects($this->never())->method('forSubject');

		$response = $controller->form(route: 'aanvragen/verhuizing');

		$this->assertSame(Http::STATUS_UNAUTHORIZED, $response->getStatus());
		$this->assertSame('sign_in_required', $response->getData()['error']);
		$this->assertSame('substantial', $response->getData()['minTrust']);

	}//end testAFormRequiringDigidIsNotRenderedToAnAnonymousVisitor()

	/**
	 * A form needing `substantial` does not open for a Yivi session the broker stated `low` for, and names the level it needs.
	 *
	 * @return void
	 */
	public function testAFormDoesNotOpenForASessionBelowItsLevelAndNamesTheLevel(): void {
		$controller = $this->controller(
			render: $this->hostedForm() + ['minTrust' => 'substantial'],
			subject: ['subjectRef' => 'yivi:abc', 'trust' => 'low']
		);
		$this->doubles['prefill']->expects($this->never())->method('forSubject');

		$response = $controller->form(route: 'aanvragen/verhuizing');

		$this->assertSame(Http::STATUS_FORBIDDEN, $response->getStatus());
		$this->assertSame('sign_in_required', $response->getData()['error']);
		$this->assertSame('substantial', $response->getData()['minTrust']);

	}//end testAFormDoesNotOpenForASessionBelowItsLevelAndNamesTheLevel()

	public function testAFormRequiringDigidAcceptsNothingFromAnAnonymousVisitor(): void {
		$controller = $this->controller(render: $this->hostedForm() + ['minTrust' => 'substantial']);
		$this->forbidSubmit = true;

		$response = $this->asked(controller: $controller, params: ['route' => 'aanvragen/verhuizing', 'answers' => ['postcode' => '1234 AB']])->submit();

		$this->assertSame(Http::STATUS_UNAUTHORIZED, $response->getStatus());
		$this->assertSame('sign_in_required', $response->getData()['error']);

	}//end testAFormRequiringDigidAcceptsNothingFromAnAnonymousVisitor()

	public function testASessionBelowTheFormsLevelIsRefused(): void {
		$controller = $this->controller(
			render: $this->hostedForm() + ['minTrust' => 'high'],
			subject: ['subjectRef' => 'bsn:999993653', 'trust' => 'substantial']
		);
		$this->forbidSubmit = true;

		$response = $this->asked(controller: $controller, params: ['route' => 'aanvragen/verhuizing', 'answers' => ['postcode' => '1234 AB']])->submit();

		$this->assertSame(Http::STATUS_FORBIDDEN, $response->getStatus());
		$this->assertSame('sign_in_required', $response->getData()['error']);

	}//end testASessionBelowTheFormsLevelIsRefused()

	public function testASessionAtTheFormsLevelIsAccepted(): void {
		$controller = $this->controller(
			render: $this->hostedForm() + ['minTrust' => 'substantial'],
			subject: ['subjectRef' => 'bsn:999993653', 'trust' => 'substantial']
		);
		$data = $this->asked(controller: $controller, params: ['route' => 'aanvragen/verhuizing', 'answers' => ['postcode' => '1234 AB']])->submit()->getData();

		$this->assertSame('2026-0042', $data['reference']);
		$this->assertSame('bsn:999993653', $this->submit->calls[0]['mapping']['fixed']['portalSubject']);

	}//end testASessionAtTheFormsLevelIsAccepted()

	/**
	 * binding-stamps-the-sessions-party: a binding that names `partyField`
	 * gets the party the session files for; a company signed in with
	 * eHerkenning files as its company, anyone else as themselves.
	 *
	 * @spec openspec/specs/portal-intake-form/spec.md#requirement-a-binding-may-name-the-field-that-holds-the-sessions-party
	 */
	public function testABindingNamingAPartyFieldGetsTheSessionsParty(): void {
		$binding = ['portal' => 'gemeente-x', 'route' => 'aanvragen/verhuizing', 'destination' => ['register' => 'dossiq', 'schema' => 'case', 'subjectField' => 'portalSubject', 'partyField' => 'portalParty']];
		foreach ([
			'kvk:12345678' => ['subjectRef' => 'eh-1', 'trust' => 'substantial', 'provider' => 'eherkenning', 'kvk' => '12345678'],
			'subject:bsn:999993653' => ['subjectRef' => 'bsn:999993653', 'trust' => 'substantial', 'provider' => 'digid'],
		] as $party => $subject) {
			$controller = $this->controller(render: $this->hostedForm(), binding: $binding, subject: $subject);
			$this->asked(controller: $controller, params: ['route' => 'aanvragen/verhuizing', 'answers' => ['postcode' => '1234 AB']])->submit();

			$this->assertSame($party, $this->submit->calls[0]['mapping']['fixed']['portalParty']);
		}
	}//end testABindingNamingAPartyFieldGetsTheSessionsParty()

	public function testAPortalRequiringIdentifiedIntakeAcceptsNothingAnonymous(): void {
		$controller = $this->controller(
			render: $this->hostedForm(),
			site: ['slug' => 'gemeente-x', 'authentication' => ['requiresIdentifiedIntake' => true]]
		);
		$this->forbidSubmit = true;

		$this->assertSame(Http::STATUS_UNAUTHORIZED, $this->asked(controller: $controller, params: ['route' => 'aanvragen/verhuizing', 'answers' => ['postcode' => '1234 AB']])->submit()->getStatus());

	}//end testAPortalRequiringIdentifiedIntakeAcceptsNothingAnonymous()

	/**
	 * A hosted form requiring a postcode.
	 *
	 * @return array<string, mixed>
	 */
	private function hostedForm(): array {
		return [
			'kind' => 'hosted',
			'resolvesToNoForm' => false,
			'fields' => [['name' => 'postcode', 'required' => true]],
			'settings' => ['challenge' => false, 'confirmationText' => 'Bedankt, u hoort van ons.'],
		];
	}//end hostedForm()

	/**
	 * resident-identity-in-forms REQ-RIF-002: a form that asks for a verified
	 * address refuses a submit whose address has no proof, and a proof of
	 * another address, and records the address that has one.
	 *
	 * @spec openspec/changes/archive/2026-12-03-resident-identity-in-forms/tasks.md#t03
	 */
	public function testASubmitWithoutTheProofOfAVerifiedAddressIsRefused(): void {
		$render = $this->hostedForm();
		$render['fields'][] = ['name' => 'mail', 'type' => 'email', 'verify' => true, 'required' => true];
		$l10n = $this->createMock(IL10N::class);
		$l10n->method('t')->willReturnCallback(static fn (string $text): string => $text);
		$crypto = $this->createMock(\OCP\Security\ICrypto::class);
		$crypto->method('calculateHMAC')->willReturnCallback(static fn (string $text): string => hash('sha256', 'k'.$text));
		$verification = new \OCA\Portaliq\Service\Intake\PortalEmailVerification(
			$this->createMock(\OCP\ICacheFactory::class),
			$this->createMock(\OCP\Security\ISecureRandom::class),
			$crypto,
			$this->createMock(\OCA\Portaliq\Service\Intake\FormEmailCodeMailer::class),
			$l10n
		);
		$controller = $this->controller(render: $render, pay: ['verification' => $verification]);
		$answers = ['postcode' => '1234 AB', 'mail' => 'Sanne@Example.nl'];
		$none = $this->asked(controller: $controller, params: ['route' => 'aanvragen/verhuizing', 'answers' => $answers])->submit();
		$this->assertSame(Http::STATUS_BAD_REQUEST, $none->getStatus());
		$this->assertArrayHasKey('mail', $none->getData()['errors']);

		$foreign = $this->asked(controller: $controller, params: ['route' => 'aanvragen/verhuizing', 'answers' => $answers, 'verifiedEmails' => ['sanne@example.nl' => '9999999999.bogus']])->submit();
		$this->assertSame(Http::STATUS_BAD_REQUEST, $foreign->getStatus());

		$proof = $this->proofFor(verification: $verification, email: 'sanne@example.nl');
		$ok = $this->asked(controller: $controller, params: ['route' => 'aanvragen/verhuizing', 'answers' => $answers, 'verifiedEmails' => ['sanne@example.nl' => $proof]])->submit();
		$this->assertSame(Http::STATUS_OK, $ok->getStatus());
		$this->assertCount(1, $this->submit->calls);
		$this->assertSame('sanne@example.nl', $this->submit->calls[0]['mapping']['fixed']['verifiedEmails'][0]['address']);
	}//end testASubmitWithoutTheProofOfAVerifiedAddressIsRefused()

	/**
	 * A proof, minted the way the check route mints one.
	 *
	 * @param \OCA\Portaliq\Service\Intake\PortalEmailVerification $verification The service.
	 * @param string $email The address.
	 *
	 * @return string
	 */
	private function proofFor(\OCA\Portaliq\Service\Intake\PortalEmailVerification $verification, string $email): string {
		$method = new \ReflectionMethod($verification, 'proofFor');
		return $method->invoke($verification, 'gemeente-x', 'aanvragen/verhuizing', $email, time());
	}//end proofFor()

	/**
	 * Give the controller the request fields the next submit reads.
	 *
	 * @param PortalIntakeController $controller The controller under test.
	 * @param array<string, mixed>   $params     The request fields.
	 *
	 * @return PortalIntakeController The same controller.
	 */
	private function asked(PortalIntakeController $controller, array $params): PortalIntakeController {
		$this->params = $params;
		return $controller;

	}//end asked()

	/**
	 * The controller over doubles, with a real validator so the ordering test
	 * exercises the validation the controller really runs.
	 *
	 * @param array<string, mixed> $render What the binding renders to.
	 * @param array<string, mixed>|null $binding The binding found, or null.
	 * @param array<string, mixed>|null $subject The signed-in subject, or null.
	 * @param array<string, mixed> $site The portal resolved.
	 * @param \OCA\Portaliq\Service\Intake\PortalFormAvailability|null $availability Whether the form is open.
	 * @param \OCA\Portaliq\Service\Intake\OnBehalfFilling|null $onBehalf The desk employee filling the form in.
	 * @param \OCA\Portaliq\Kernel\Contracts\PortalAccountServiceInterface|null $accounts The resident's portal account, for the applicant's name.
	 *
	 * @return PortalIntakeController
	 */
	private function controller(
		array $render,
		?array $binding = ['portal' => 'gemeente-x', 'route' => 'aanvragen/verhuizing', 'destination' => ['register' => 'dossiq', 'schema' => 'case', 'subjectField' => 'portalSubject']],
		?array $subject = null,
		?array $site = ['slug' => 'gemeente-x', 'organisation' => 'gemeente-x'],
		?\OCA\Portaliq\Service\Intake\PortalAddressLookup $addresses = null,
		?\OCA\Portaliq\Service\Intake\PortalFamilyMembers $family = null,
		?\OCA\Portaliq\Service\Intake\FormStatements $statements = null,
		?\OCA\Portaliq\Service\Intake\FormConfirmationMailer $mailer = null,
		?\OCA\Portaliq\Service\Intake\PortalFormCalculator $calculator = null,
		?\OCA\Portaliq\Service\Intake\PortalFormDecision $decision = null,
		array $pay = [],
		?\OCA\Portaliq\Service\Intake\PortalFormAvailability $availability = null,
		?\OCA\Portaliq\Service\Intake\OnBehalfFilling $onBehalf = null,
		?\OCA\Portaliq\Service\Intake\PortalFormFetch $fetches = null,
		?\OCA\Portaliq\Service\Intake\CaseCosign $caseCosign = null,
		?\OCA\Portaliq\Service\Intake\AccountRecordChoices $accountRecords = null,
		?\OCA\Portaliq\Kernel\Contracts\PortalAccountServiceInterface $accounts = null,
	): PortalIntakeController {
		$request = $this->createMock(IRequest::class);
		$request->method('getHeader')->willReturn('');
		$request->method('getParam')->willReturnCallback(
			fn (string $key, mixed $default = null): mixed => ($this->params[$key] ?? $default)
		);

		$portals = $this->double(PortalResolver::class, ['resolve']);
		$portals->method('resolve')->willReturn($site);

		$session = $this->double(PortalSessionService::class, ['resolveFromBearer']);
		$session->method('resolveFromBearer')->willReturn($subject);

		$bindings = $this->double(PortalFormBindingResolver::class, ['bindingFor', 'render']);
		$bindings->method('bindingFor')->willReturn($binding);
		$bindings->method('render')->willReturn($render);

		$l10n = $this->createMock(IL10N::class);
		$l10n->method('t')->willReturnCallback(static fn (string $text): string => $text);

		$this->doubles = [
			'portals' => $portals,
			'prefill' => $this->double(PortalApplicantPrefill::class, ['forSubject', 'yiviRequest']),
			'challenge' => $this->double(PortalChallengeService::class, ['issue', 'accepts']),
			'catalogue' => $this->double(PortalCatalogueReader::class, ['topicsFor']),
		];

		$this->submit = new FormSubmitFake(outcome: [
			'reference' => '2026-0042',
			'id' => 'u-1',
			'receivedAt' => '2026-10-11T09:00:00+00:00',
			'confirmation' => ['identifier' => '2026-0042', 'receivedAt' => '2026-10-11T09:00:00+00:00', 'termStartsAt' => '2026-10-13T09:00:00+02:00', 'deadline' => '2026-11-24'],
			'objects' => [],
		]);
		$schemas = $this->createMock(PortalSchemaReader::class);
		$schemas->method('readSchema')->willReturn(['properties' => array_fill_keys(['postcode', 'mail', 'startdatum', 'einddatum', 'soortVergunning', 'statements', 'decisions', 'verifiedEmails', 'fieldMeta', 'portalSubject', 'externalReference', 'filledBy', 'applicant', 'intakeObligations', 'portalParty'], ['type' => 'string'])]);
		$intake = new DestinationIntake(
			submitter: new DestinationSubmit($this->submit->container(), $this->createMock(LoggerInterface::class)),
			mapping: new DestinationMapping(),
			schemas: $schemas
		);
		$this->doubles['lookup'] = $this->createMock(DestinationLookup::class);

		$this->statusSide = new \OCA\Portaliq\Controller\PortalIntakeStatusController(
			request: $request,
			portals: $portals,
			session: $session,
			bindings: $bindings,
			fees: $pay['fees'] ?? null,
			registry: $pay['registry'] ?? null,
			forwarder: $pay['forwarder'] ?? null,
			deepLinks: null,
			lookup: $this->doubles['lookup'],
			applicant: new \OCA\Portaliq\Service\Intake\IntakeApplicant(accountRecords: $accountRecords, accounts: $accounts, family: $family)
		);

		return new PortalIntakeController(
			request: $request,
			portals: $portals,
			session: $session,
			bindings: $bindings,
			prefill: $this->doubles['prefill'],
			validator: new PortalFormValidator($l10n),
			challenge: $this->doubles['challenge'],
			catalogue: $this->doubles['catalogue'],
			addresses: $addresses,
			family: $family,
			statements: $statements,
			confirmationMail: $mailer,
			calculator: $calculator,
			decision: $decision,
			registry: $pay['registry'] ?? null,
			emailVerification: $pay['verification'] ?? null,
			intake: $intake,
			destinationMapping: new DestinationMapping(),
			availability: $availability,
			onBehalf: $onBehalf,
			fetches: $fetches,
			caseCosign: $caseCosign,
			accountRecords: $accountRecords,
			accounts: $accounts
		);
	}//end controller()

	/**
	 * The desk staff mode, built on doubles of the group manager, the user
	 * manager, the register lookup and the audit trail.
	 *
	 * @param bool $inGroup Whether the user is in the desk group.
	 *
	 * @return \OCA\Portaliq\Service\Intake\OnBehalfFilling
	 */
	private function onBehalf(bool $inGroup = true): \OCA\Portaliq\Service\Intake\OnBehalfFilling {
		$groups = $this->createMock(\OCP\IGroupManager::class);
		$groups->method('isInGroup')->willReturnCallback(static fn (string $uid, string $group): bool => $inGroup && $uid === 'balie1' && $group === 'balie');
		$user = $this->createMock(\OCP\IUser::class);
		$user->method('getDisplayName')->willReturn('Bart Balie');
		$users = $this->createMock(\OCP\IUserManager::class);
		$users->method('get')->willReturn($user);
		$this->deskDoubles['details'] = $this->createMock(\OCA\Portaliq\Kernel\Contracts\PortalRegisteredDetailsServiceInterface::class);
		$this->deskDoubles['audit'] = $this->createMock(\OCA\Portaliq\Service\AuditTrailService::class);

		return new \OCA\Portaliq\Service\Intake\OnBehalfFilling(
			groups: $groups,
			users: $users,
			details: $this->deskDoubles['details'],
			audit: $this->deskDoubles['audit']
		);
	}//end onBehalf()

	/**
	 * The binding and portal of a form that allows staff on a portal with a desk group.
	 *
	 * @return array{binding: array<string, mixed>, site: array<string, mixed>, subject: array<string, mixed>}
	 */
	private static function deskSetting(): array {
		return [
			'binding' => ['portal' => 'gemeente-x', 'route' => 'aanvragen/verhuizing', 'staffMayFill' => true, 'destination' => ['register' => 'dossiq', 'schema' => 'case', 'subjectField' => 'portalSubject', 'partyField' => 'portalParty']],
			'site' => ['slug' => 'gemeente-x', 'organisation' => 'gemeente-x', 'authentication' => ['deskGroup' => 'balie']],
			'subject' => ['subjectRef' => 'balie1', 'trust' => 'low', 'provider' => 'desk'],
		];
	}//end deskSetting()

	/**
	 * resident-identity-in-forms REQ-RIF-005 "At the desk": an employee's
	 * submission names the resident as applicant and the employee as
	 * filledBy, without the resident's subject, past the form's DigiD level.
	 *
	 * @spec openspec/specs/portal-form-identity/spec.md#requirement-an-employee-can-fill-in-a-form-for-a-resident-or-company-req-rif-005
	 */
	public function testAnEmployeeSendsTheFormForAResidentAndBothAreRecorded(): void {
		$desk = self::deskSetting();
		$controller = $this->controller(
			render: $this->hostedForm() + ['minTrust' => 'substantial'],
			binding: $desk['binding'],
			subject: $desk['subject'],
			site: $desk['site'],
			onBehalf: $this->onBehalf()
		);

		$data = $this->asked(controller: $controller, params: ['route' => 'aanvragen/verhuizing', 'answers' => ['postcode' => '1234 AB'], 'onBehalf' => ['kind' => 'bsn', 'value' => '999993653']])->submit()->getData();

		$this->assertSame('2026-0042', $data['reference']);
		$fixed = $this->submit->calls[0]['mapping']['fixed'];
		$this->assertSame(['uid' => 'balie1', 'displayName' => 'Bart Balie'], $fixed['filledBy']);
		$this->assertSame(['kind' => 'bsn', 'value' => '999993653'], $fixed['applicant']);
		// The employee is not the subject of the case, nor its party.
		$this->assertArrayNotHasKey('portalSubject', $fixed);
		$this->assertArrayNotHasKey('portalParty', $fixed);
	}//end testAnEmployeeSendsTheFormForAResidentAndBothAreRecorded()

	/**
	 * REQ-RIF-005 "Not in the desk group": a desk session of a user taken out
	 * of the desk group is refused, on the form and on the submit.
	 *
	 * @spec openspec/specs/portal-form-identity/spec.md#requirement-an-employee-can-fill-in-a-form-for-a-resident-or-company-req-rif-005
	 */
	public function testADeskSessionOutsideTheDeskGroupIsRefused(): void {
		$desk = self::deskSetting();
		$controller = $this->controller(render: $this->hostedForm(), binding: $desk['binding'], subject: $desk['subject'], site: $desk['site'], onBehalf: $this->onBehalf(inGroup: false));
		$this->forbidSubmit = true;

		$submit = $this->asked(controller: $controller, params: ['route' => 'aanvragen/verhuizing', 'answers' => ['postcode' => '1234 AB'], 'onBehalf' => ['kind' => 'bsn', 'value' => '999993653']])->submit();
		$form = $controller->form(route: 'aanvragen/verhuizing');

		$this->assertSame([Http::STATUS_FORBIDDEN, ['error' => 'staff_mode_refused']], [$submit->getStatus(), $submit->getData()]);
		$this->assertSame([Http::STATUS_FORBIDDEN, ['error' => 'staff_mode_refused']], [$form->getStatus(), $form->getData()]);
	}//end testADeskSessionOutsideTheDeskGroupIsRefused()

	/**
	 * A form that does not allow staff refuses a desk session, even of a user in the desk group.
	 *
	 * @spec openspec/specs/portal-form-identity/spec.md#requirement-an-employee-can-fill-in-a-form-for-a-resident-or-company-req-rif-005
	 */
	public function testAFormThatDoesNotAllowStaffRefusesADeskSession(): void {
		$desk = self::deskSetting();
		$desk['binding']['staffMayFill'] = false;
		$controller = $this->controller(render: $this->hostedForm(), binding: $desk['binding'], subject: $desk['subject'], site: $desk['site'], onBehalf: $this->onBehalf());
		$this->forbidSubmit = true;

		$response = $this->asked(controller: $controller, params: ['route' => 'aanvragen/verhuizing', 'answers' => ['postcode' => '1234 AB'], 'onBehalf' => ['kind' => 'bsn', 'value' => '999993653']])->submit();

		$this->assertSame(['error' => 'staff_mode_refused'], $response->getData());
	}//end testAFormThatDoesNotAllowStaffRefusesADeskSession()

	/**
	 * A resident who names an applicant is refused, not quietly treated as staff;
	 * an employee who names no valid applicant is refused too.
	 *
	 * @spec openspec/specs/portal-form-identity/spec.md#requirement-an-employee-can-fill-in-a-form-for-a-resident-or-company-req-rif-005
	 */
	public function testOnlyAnEmployeeNamesAnApplicantAndOnlyAValidOne(): void {
		$desk = self::deskSetting();
		$resident = $this->controller(render: $this->hostedForm(), binding: $desk['binding'], subject: ['subjectRef' => 'bsn:999993653', 'trust' => 'substantial', 'provider' => 'digid'], site: $desk['site'], onBehalf: $this->onBehalf());
		$this->forbidSubmit = true;

		$asResident = $this->asked(controller: $resident, params: ['route' => 'aanvragen/verhuizing', 'answers' => ['postcode' => '1234 AB'], 'onBehalf' => ['kind' => 'bsn', 'value' => '999993653']])->submit();

		$employee = $this->controller(render: $this->hostedForm(), binding: $desk['binding'], subject: $desk['subject'], site: $desk['site'], onBehalf: $this->onBehalf());
		$badBsn = $this->asked(controller: $employee, params: ['route' => 'aanvragen/verhuizing', 'answers' => ['postcode' => '1234 AB'], 'onBehalf' => ['kind' => 'bsn', 'value' => '123456789']])->submit();
		$none = $this->asked(controller: $employee, params: ['route' => 'aanvragen/verhuizing', 'answers' => ['postcode' => '1234 AB']])->submit();

		$this->assertSame([Http::STATUS_FORBIDDEN, 'staff_mode_refused'], [$asResident->getStatus(), $asResident->getData()['error']]);
		$this->assertSame([Http::STATUS_BAD_REQUEST, 'invalid_applicant'], [$badBsn->getStatus(), $badBsn->getData()['error']]);
		$this->assertSame([Http::STATUS_BAD_REQUEST, 'invalid_applicant'], [$none->getStatus(), $none->getData()['error']]);
	}//end testOnlyAnEmployeeNamesAnApplicantAndOnlyAValidOne()

	/**
	 * The employee's form render carries the employee and no prefill from
	 * their own account; the lookup route prefills from the BRP and writes
	 * the audit line with the employee and the BSN.
	 *
	 * @spec openspec/specs/portal-form-identity/spec.md#requirement-an-employee-can-fill-in-a-form-for-a-resident-or-company-req-rif-005
	 */
	public function testTheEmployeeLooksTheResidentUpAndTheLookupIsAudited(): void {
		$desk = self::deskSetting();
		$render = $this->hostedForm();
		$render['fields'][] = ['name' => 'applicantName'];
		$controller = $this->controller(render: $render, binding: $desk['binding'], subject: $desk['subject'], site: $desk['site'], onBehalf: $this->onBehalf());
		$this->doubles['prefill']->expects($this->never())->method('forSubject');
		$this->deskDoubles['details']->expects($this->once())->method('forBsn')->with('999993653')
			->willReturn(['available' => true, 'kind' => 'person', 'person' => ['name' => 'Sanne de Vries', 'address' => ['postcode' => '1234 AB']]]);
		$this->deskDoubles['audit']->expects($this->once())->method('record')->with(
			'desk.lookup',
			$this->callback(fn (array $fact): bool =>
				$this->equalTo('balie1')->evaluate($fact['subjectRef'] ?? null, '', true) &&
				$this->equalTo('gemeente-x')->evaluate($fact['organisation'] ?? null, '', true) &&
				$this->equalTo('brp')->evaluate($fact['register'] ?? null, '', true) &&
				$this->equalTo('bsn')->evaluate($fact['schema'] ?? null, '', true) &&
				$this->equalTo('')->evaluate($fact['id'] ?? null, '', true) &&
				$this->equalTo('')->evaluate($fact['jti'] ?? '', '', true) &&
				$this->equalTo(\OCA\Portaliq\Kernel\AppIdentity::APP_ID)->evaluate($fact['appId'] ?? \OCA\Portaliq\Kernel\AppIdentity::APP_ID, '', true) &&
				$this->equalTo(['employee' => 'balie1', 'kind' => 'bsn', 'value' => '999993653'])->evaluate($fact['detail'] ?? [], '', true)
			),
		);

		$form = $controller->form(route: 'aanvragen/verhuizing')->getData();
		$found = $controller->onBehalf(route: 'aanvragen/verhuizing', kind: 'bsn', value: '999993653')->getData();

		$this->assertSame(['uid' => 'balie1', 'displayName' => 'Bart Balie'], $form['staff']);
		$this->assertSame([], $form['prefill']);
		$this->assertTrue($found['available']);
		$this->assertSame(['applicantName' => 'Sanne de Vries'], $found['prefill']);
		$this->assertSame(['kind' => 'bsn', 'value' => '999993653'], $found['applicant']);
	}//end testTheEmployeeLooksTheResidentUpAndTheLookupIsAudited()

	/**
	 * The lookup route answers only a desk session: a resident gets 403 and no lookup happens.
	 *
	 * @spec openspec/specs/portal-form-identity/spec.md#requirement-an-employee-can-fill-in-a-form-for-a-resident-or-company-req-rif-005
	 */
	/**
	 * The sign-in refusal tells the page what to show beside the choice: the
	 * Yivi attributes the form asks for and whether staff may fill it in.
	 *
	 * @spec openspec/specs/portal-form-identity/spec.md#requirement-a-resident-can-sign-in-with-yivi-and-share-only-what-the-form-asks-req-rif-004
	 */
	public function testTheSignInRefusalNamesTheYiviAttributesAndTheStaffMode(): void {
		$desk = self::deskSetting();
		$controller = $this->controller(render: $this->hostedForm() + ['minTrust' => 'substantial'], binding: $desk['binding'], site: $desk['site']);
		$this->doubles['prefill']->method('yiviRequest')->willReturn(['pbdf.gemeente.personalData.fullname']);

		$data = $controller->form(route: 'aanvragen/verhuizing')->getData();

		$this->assertSame(['pbdf.gemeente.personalData.fullname'], $data['yiviAttributes']);
		$this->assertTrue($data['staffMayFill']);
	}//end testTheSignInRefusalNamesTheYiviAttributesAndTheStaffMode()

	public function testTheLookupRouteRefusesAnyoneButAnEmployee(): void {
		$desk = self::deskSetting();
		$controller = $this->controller(render: $this->hostedForm(), binding: $desk['binding'], subject: ['subjectRef' => 'bsn:999993653', 'trust' => 'substantial'], site: $desk['site'], onBehalf: $this->onBehalf());
		$this->deskDoubles['details']->expects($this->never())->method('forBsn');
		$this->deskDoubles['audit']->expects($this->never())->method('record');

		$response = $controller->onBehalf(route: 'aanvragen/verhuizing', kind: 'bsn', value: '999993653');

		$this->assertSame([Http::STATUS_FORBIDDEN, ['error' => 'staff_mode_refused']], [$response->getStatus(), $response->getData()]);
	}//end testTheLookupRouteRefusesAnyoneButAnEmployee()

	/**
	 * data-lookups-and-checks-in-forms T01: the address route answers street
	 * and town, or the same 404 for a miss and for a lookup that is absent.
	 *
	 * @spec openspec/changes/archive/2026-12-02-data-lookups-and-checks-in-forms/tasks.md#t01
	 */
	public function testTheAddressRouteAnswersStreetAndTownOrNotFound(): void {
		$lookup = $this->double(\OCA\Portaliq\Service\Intake\PortalAddressLookup::class, ['find']);
		$lookup->method('find')->willReturnCallback(
			static fn (string $postcode, string $number): ?array => $number === '12' ? ['street' => 'Lindelaan', 'town' => 'Zuiddrecht'] : null
		);
		$controller = $this->controller(render: [], addresses: $lookup);

		$found = $controller->address('1234AB', '12');
		$this->assertSame(Http::STATUS_OK, $found->getStatus());
		$this->assertSame(['street' => 'Lindelaan', 'town' => 'Zuiddrecht'], $found->getData());
		$this->assertSame(Http::STATUS_NOT_FOUND, $controller->address('1234AB', '99')->getStatus());
		$this->assertSame(Http::STATUS_NOT_FOUND, $this->controller(render: [])->address('1234AB', '12')->getStatus());
	}//end testTheAddressRouteAnswersStreetAndTownOrNotFound()

	/**
	 * data-lookups-and-checks-in-forms T04: the family route needs a session,
	 * and answers 404 when nothing can be offered.
	 *
	 * @spec openspec/changes/archive/2026-12-02-data-lookups-and-checks-in-forms/tasks.md#t04
	 */
	public function testTheFamilyRouteNeedsASessionAndOffersOnlyWhatTheBrpBacks(): void {
		$family = $this->double(class: \OCA\Portaliq\Service\Intake\PortalFamilyMembers::class, methods: ['forSubject', 'homeOf']);
		$family->method('forSubject')->willReturn([['ref' => 'partner-aaaaaaaaaaaaaaaaaaaa', 'name' => 'Henk', 'relation' => 'partner', 'birthYear' => '1983']]);
		$family->method('homeOf')->willReturnMap([['sub-1', 'Lindelaan 14']]);
		$subject = ['subjectRef' => 'sub-1'];

		$this->assertSame(Http::STATUS_UNAUTHORIZED, $this->side($this->controller(render: [], family: $family))->family()->getStatus());
		$ok = $this->side($this->controller(render: [], subject: $subject, family: $family))->family();
		$this->assertSame(Http::STATUS_OK, $ok->getStatus());
		$this->assertSame('Henk', $ok->getData()['members'][0]['name']);
		// Data-lookups-and-checks-in-forms T08: the board's line names the
		// resident's own street and number.
		$this->assertSame(expected: 'Lindelaan 14', actual: $ok->getData()['address']);
		$this->assertSame(Http::STATUS_NOT_FOUND, $this->side($this->controller(render: [], subject: $subject))->family()->getStatus());
	}//end testTheFamilyRouteNeedsASessionAndOffersOnlyWhatTheBrpBacks()

	/**
	 * `sameAddressOnly` absent or true asks for the members at the resident's
	 * address, anything the framework casts to false asks for all of them;
	 * a BRP that cannot answer is 404.
	 *
	 * @spec openspec/changes/archive/2026-12-02-data-lookups-and-checks-in-forms/tasks.md#t04
	 */
	public function testTheFamilyRouteReadsSameAddressOnlyAsABoundBool(): void {
		$family = $this->double(class: \OCA\Portaliq\Service\Intake\PortalFamilyMembers::class, methods: ['forSubject', 'allForSubject', 'homeOf']);
		$family->method('forSubject')->willReturnCallback(static fn (string $subjectRef): array => [['ref' => 'same-' . $subjectRef]]);
		$family->method('homeOf')->willReturn('Lindelaan 14');
		$family->method('allForSubject')->willReturnCallback(static fn (string $subjectRef): array => [['ref' => 'all-' . $subjectRef]]);

		foreach ([[null, 'same'], ['true', 'same'], ['1', 'same'], ['yes', 'same'], ['false', 'all'], ['0', 'all'], ['', 'all']] as [$raw, $which]) {
			$controller = $this->controller(render: [], subject: ['subjectRef' => 'sub-1'], family: $family);
			$request    = $this->createMock(IRequest::class);
			$request->method('getParam')->willReturnCallback(static fn (string $key): mixed => ($key === 'sameAddressOnly' ? $raw : null));
			(new \ReflectionProperty(\OCP\AppFramework\Controller::class, 'request'))->setValue($controller, $request);
			(new \ReflectionProperty(\OCP\AppFramework\Controller::class, 'request'))->setValue($this->side($controller), $request);

			// Only the list of the people at the address carries that address.
			$expected = ['members' => [['ref' => $which . '-sub-1']]];
			if ($which === 'same') {
				$expected['address'] = 'Lindelaan 14';
			}

			$this->assertSame(expected: $expected, actual: $this->side($controller)->family()->getData(), message: var_export(value: $raw, return: true));
		}

		$unanswered = $this->double(\OCA\Portaliq\Service\Intake\PortalFamilyMembers::class, ['forSubject']);
		$unanswered->method('forSubject')->willReturn(null);
		$this->assertSame(Http::STATUS_NOT_FOUND, $this->side($this->controller(render: [], subject: ['subjectRef' => 'sub-1'], family: $unanswered))->family()->getStatus());
	}//end testTheFamilyRouteReadsSameAddressOnlyAsABoundBool()

	/**
	 * A forged family reference stops the submission before anything is recorded.
	 *
	 * @spec openspec/changes/archive/2026-12-02-data-lookups-and-checks-in-forms/tasks.md#t04
	 */
	public function testAForgedFamilyReferenceStopsTheSubmit(): void {
		$family = $this->double(\OCA\Portaliq\Service\Intake\PortalFamilyMembers::class, ['forged']);
		$family->method('forged')->willReturn(['partner-aaaaaaaaaaaaaaaaaaaa']);
		$render = ['kind' => 'hosted', 'resolvesToNoForm' => false, 'settings' => [], 'fields' => [['name' => 'mee', 'type' => 'familyMembers']]];
		$controller = $this->controller(render: $render, subject: ['subjectRef' => 'sub-1'], family: $family);
		$this->forbidSubmit = true;

		$response = $this->asked(controller: $controller, params: ['route' => 'aanvragen/verhuizing', 'answers' => ['mee' => ['partner-aaaaaaaaaaaaaaaaaaaa']]])->submit();

		$this->assertSame(Http::STATUS_BAD_REQUEST, $response->getStatus());
		$this->assertArrayHasKey('mee', $response->getData()['errors']);
	}//end testAForgedFamilyReferenceStopsTheSubmit()

	/**
	 * A form that asks both statements, on a portal that words them.
	 *
	 * @return array<string, mixed>
	 */
	private function formWithStatements(): array {
		$form = $this->hostedForm();
		$form['settings']['statementsDeclared'] = ['truth' => ['required' => true], 'privacy' => ['required' => true]];

		return $form;
	}//end formWithStatements()

	/**
	 * @return array<string, mixed>
	 */
	private function wordedSite(): array {
		return [
			'slug' => 'gemeente-x',
			'organisation' => 'gemeente-x',
			'statementTexts' => ['truth' => ['text' => 'Mijn antwoorden kloppen.', 'version' => '2'], 'privacy' => ['text' => 'Ik ga akkoord.', 'version' => '5']],
		];
	}//end wordedSite()

	/**
	 * form-statements-intro-and-confirmation-mail T03: a required statement
	 * that is not ticked stops the submission and names the statement.
	 *
	 * @spec openspec/changes/archive/2026-12-01-form-statements-intro-and-confirmation-mail/tasks.md#t03
	 */
	public function testAMissingRequiredStatementStopsTheSubmission(): void {
		$l10n = $this->createMock(IL10N::class);
		$l10n->method('t')->willReturnCallback(static fn (string $text): string => $text);
		$controller = $this->controller(render: $this->formWithStatements(), site: $this->wordedSite(), statements: new \OCA\Portaliq\Service\Intake\FormStatements($l10n));
		$this->forbidSubmit = true;

		$response = $this->asked(controller: $controller, params: ['route' => 'aanvragen/verhuizing', 'answers' => ['postcode' => '1234 AB'], 'statements' => ['truth']])->submit();

		$this->assertSame(Http::STATUS_BAD_REQUEST, $response->getStatus());
		$this->assertSame(['statement-privacy'], array_keys($response->getData()['errors']));
	}//end testAMissingRequiredStatementStopsTheSubmission()

	/**
	 * Both statements ticked: the submission records each with its text version.
	 *
	 * @spec openspec/changes/archive/2026-12-01-form-statements-intro-and-confirmation-mail/tasks.md#t03
	 */
	public function testAcceptedStatementsAreRecordedWithTheirTextVersion(): void {
		$l10n = $this->createMock(IL10N::class);
		$l10n->method('t')->willReturnCallback(static fn (string $text): string => $text);
		$controller = $this->controller(render: $this->formWithStatements(), site: $this->wordedSite(), statements: new \OCA\Portaliq\Service\Intake\FormStatements($l10n));
		$this->asked(controller: $controller, params: ['route' => 'aanvragen/verhuizing', 'answers' => ['postcode' => '1234 AB'], 'statements' => ['truth', 'privacy', 'invented']])->submit();
		$recorded = $this->submit->calls[0]['mapping']['fixed']['statements'];

		$this->assertSame(['truth', 'privacy'], array_column($recorded, 'key'));
		$this->assertSame(['2', '5'], array_column($recorded, 'textVersion'));
		$this->assertNotEmpty($recorded[0]['acceptedAt']);
	}//end testAcceptedStatementsAreRecordedWithTheirTextVersion()

	/**
	 * A required statement the portal has no wording for cannot be accepted.
	 *
	 * @spec openspec/changes/archive/2026-12-01-form-statements-intro-and-confirmation-mail/tasks.md#t03
	 */
	public function testARequiredStatementWithoutTextBlocksTheForm(): void {
		$l10n = $this->createMock(IL10N::class);
		$l10n->method('t')->willReturnCallback(static fn (string $text): string => $text);
		$controller = $this->controller(render: $this->formWithStatements(), statements: new \OCA\Portaliq\Service\Intake\FormStatements($l10n));
		$this->forbidSubmit = true;

		$response = $this->asked(controller: $controller, params: ['route' => 'aanvragen/verhuizing', 'answers' => ['postcode' => '1234 AB'], 'statements' => ['truth', 'privacy']])->submit();

		$this->assertSame(Http::STATUS_BAD_REQUEST, $response->getStatus());
		$this->assertCount(2, $response->getData()['errors']);
	}//end testARequiredStatementWithoutTextBlocksTheForm()

	/**
	 * With the confirmation mail on, the mail goes to the form's e-mail answer,
	 * the page learns where, and a refusal is recorded as failed.
	 *
	 * @spec openspec/changes/archive/2026-12-01-form-statements-intro-and-confirmation-mail/tasks.md#t05
	 */
	public function testTheConfirmationMailIsSentRecordedAndNamedOnThePage(): void {
		foreach ([true, false] as $sent) {
			$render = $this->hostedForm();
			$render['fields'][] = ['name' => 'mail', 'type' => 'email'];
			$render['settings']['confirmationMail'] = true;
			$mailer = $this->double(\OCA\Portaliq\Service\Intake\FormConfirmationMailer::class, ['addressIn', 'send']);
			$mailer->method('addressIn')->willReturn('sanne@example.nl');
			$mailer->expects($this->once())->method('send')->with(
				'sanne@example.nl',
				$this->callback(static fn (array $submission): bool => $submission['reference'] === '2026-0042'
					&& $submission['moments'] === ['identifier' => '2026-0042', 'receivedAt' => '2026-10-11T09:00:00+00:00', 'termStartsAt' => '2026-10-13T09:00:00+02:00', 'deadline' => '2026-11-24'])
			)->willReturn($sent);
			$controller = $this->controller(render: $render, mailer: $mailer);

			$data = $this->asked(controller: $controller, params: ['route' => 'aanvragen/verhuizing', 'answers' => ['postcode' => '1234 AB', 'mail' => 'sanne@example.nl']])->submit()->getData();

			$this->assertSame($sent ? 'sanne@example.nl' : '', $data['mailedTo']);
		}
	}//end testTheConfirmationMailIsSentRecordedAndNamedOnThePage()

	/**
	 * No mail is sent when the form does not ask for one.
	 *
	 * @spec openspec/changes/archive/2026-12-01-form-statements-intro-and-confirmation-mail/tasks.md#t05
	 */
	public function testNoMailGoesWhenTheFormDoesNotAskForOne(): void {
		$mailer = $this->double(\OCA\Portaliq\Service\Intake\FormConfirmationMailer::class, ['addressIn', 'send']);
		$mailer->expects($this->never())->method('send');
		$controller = $this->controller(render: $this->hostedForm(), mailer: $mailer);

		$data = $this->asked(controller: $controller, params: ['route' => 'aanvragen/verhuizing', 'answers' => ['postcode' => '1234 AB']])->submit()->getData();

		$this->assertSame('', $data['mailedTo']);
	}//end testNoMailGoesWhenTheFormDoesNotAskForOne()

	/**
	 * A form with a start date, a calculated end date, a decided kind of permit
	 * and a step that decides.
	 *
	 * @return array<string, mixed>
	 */
	private function flowForm(): array {
		return [
			'kind' => 'hosted',
			'resolvesToNoForm' => false,
			'fields' => [
				['name' => 'startdatum', 'type' => 'date', 'required' => true],
				['name' => 'einddatum', 'type' => 'date', 'required' => true, 'calculate' => ['op' => 'addDays', 'args' => ['startdatum', 365]]],
				['name' => 'soortVergunning', 'type' => 'string', 'computed' => true],
			],
			'steps' => [
				['id' => 'start', 'title' => 'Start', 'fields' => ['startdatum', 'einddatum']],
				['id' => 'route', 'title' => 'Route', 'fields' => ['soortVergunning'], 'decision' => [
					'rule' => 'parkeren-soort-vergunning', 'inputs' => ['woonplaats' => 'adres.plaats'], 'output' => 'soortVergunning',
					'nextStep' => ['bedrijf' => 'start'],
				]],
			],
			'settings' => ['challenge' => false, 'confirmationText' => ''],
		];
	}//end flowForm()

	/**
	 * A decision double: answers the outcome the test sets, or is down.
	 *
	 * @param string|null $outcome The outcome, or null for an engine that does not answer.
	 *
	 * @return \OCA\Portaliq\Service\Intake\PortalFormDecision
	 */
	private function decisionAnswering(?string $outcome): \OCA\Portaliq\Service\Intake\PortalFormDecision {
		$decision = $this->createMock(\OCA\Portaliq\Service\Intake\PortalFormDecision::class);
		$decision->method('decide')->willReturn(
			$outcome === null
				? ['status' => 'unavailable', 'outcome' => '', 'output' => 'soortVergunning', 'nextStep' => '']
				: ['status' => 'decided', 'outcome' => $outcome, 'output' => 'soortVergunning', 'nextStep' => 'start']
		);

		return $decision;
	}//end decisionAnswering()

	/**
	 * REQ-FFL-002: a value the browser sent for a calculated field is replaced
	 * by the server's own result before anything is recorded.
	 *
	 * @spec openspec/changes/archive/2026-11-25-form-flow-repeating-groups-calculations-and-decisions/tasks.md#t03
	 */
	public function testATamperedCalculatedValueIsReplacedBeforeItIsStored(): void {
		$controller = $this->controller(
			render: $this->flowForm(),
			calculator: new \OCA\Portaliq\Service\Intake\PortalFormCalculator(),
			decision: $this->decisionAnswering('bedrijf')
		);
		$this->asked(controller: $controller, params: ['route' => 'parkeren', 'answers' => ['startdatum' => '2026-11-01', 'einddatum' => '2030-01-01', 'soortVergunning' => 'gehackt']])->submit();
		$sent = $this->submit->calls[0];

		$this->assertSame('2027-11-01', $sent['payload']['einddatum']);
		$this->assertSame('bedrijf', $sent['payload']['soortVergunning']);
		$this->assertSame(['einddatum' => ['computed' => true], 'soortVergunning' => ['computed' => true]], $sent['mapping']['fixed']['fieldMeta']);
		$this->assertSame(['route' => 'bedrijf'], $sent['mapping']['fixed']['decisions']);

	}//end testATamperedCalculatedValueIsReplacedBeforeItIsStored()

	/**
	 * REQ-FFL-003: a rule engine that does not answer on submit records nothing.
	 *
	 * @spec openspec/changes/archive/2026-11-25-form-flow-repeating-groups-calculations-and-decisions/tasks.md#t05
	 */
	public function testASubmissionWhoseDecisionCannotBeAskedIsNotRecorded(): void {
		$controller = $this->controller(
			render: $this->flowForm(),
			calculator: new \OCA\Portaliq\Service\Intake\PortalFormCalculator(),
			decision: $this->decisionAnswering(null)
		);
		$this->forbidSubmit = true;

		$response = $this->asked(controller: $controller, params: ['route' => 'parkeren', 'answers' => ['startdatum' => '2026-11-01']])->submit();

		$this->assertSame(Http::STATUS_SERVICE_UNAVAILABLE, $response->getStatus());
		$this->assertSame(['error' => 'decision_unavailable'], $response->getData());

	}//end testASubmissionWhoseDecisionCannotBeAskedIsNotRecorded()

	/**
	 * REQ-DIF-005: the form the browser gets names the fields a step's fetch
	 * fills and its check label, but no source and no inputs.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/archive/2026-12-02-data-lookups-and-checks-in-forms/tasks.md#t05
	 */
	public function testTheFormTheBrowserGetsNamesNoFetchSource(): void {
		$render     = [
			'kind' => 'form',
			'fields' => [['name' => 'postcode', 'type' => 'text'], ['name' => 'eigenaar', 'type' => 'text']],
			'settings' => [],
			'steps' => [
				['id' => 'adres', 'title' => 'Adres', 'fields' => ['postcode']],
				[
					'id' => 'pand',
					'title' => 'Pand',
					'fields' => ['eigenaar'],
					'fetch' => [['id' => 'eigenaar', 'source' => 'kadaster-eigendom', 'inputs' => ['postcode' => 'postcode'], 'outputs' => ['eigenaarNaam' => 'eigenaar']]],
				],
			],
		];
		$controller = $this->controller(render: $render);

		$this->doubles['prefill']->method('forSubject')->willReturn([]);
		$form = json_encode($controller->form(route: 'pand')->getData());
		$this->assertStringNotContainsString('kadaster-eigendom', $form);
		$this->assertStringContainsString('"fetch":[{"id":"eigenaar","fields":["eigenaar"],"checkLabel":null}]', $form);
	}//end testTheFormTheBrowserGetsNamesNoFetchSource()

	/**
	 * REQ-FFL-003: the decide route answers outcome, field and next step, and
	 * the form the browser gets carries no rule.
	 *
	 * @spec openspec/changes/archive/2026-11-25-form-flow-repeating-groups-calculations-and-decisions/tasks.md#t05
	 */
	public function testTheDecideRouteAnswersTheOutcomeAndTheRuleStaysOnTheServer(): void {
		$controller = $this->controller(
			render: $this->flowForm(),
			calculator: new \OCA\Portaliq\Service\Intake\PortalFormCalculator(),
			decision: $this->decisionAnswering('bedrijf')
		);

		$decided = $controller->decide(route: 'parkeren', step: 'route', answers: ['adres' => ['plaats' => 'Zuiddrecht']]);
		$this->assertSame(['outcome' => 'bedrijf', 'output' => 'soortVergunning', 'nextStep' => 'start'], $decided->getData());
		$this->assertSame(Http::STATUS_NOT_FOUND, $controller->decide(route: 'parkeren', step: 'start', answers: [])->getStatus(), 'a step without a decision decides nothing');
		$this->assertSame(Http::STATUS_NOT_FOUND, $controller->decide(route: 'parkeren', step: 'nope', answers: [])->getStatus());

		$this->doubles['prefill']->method('forSubject')->willReturn([]);
		$form = json_encode($controller->form(route: 'parkeren')->getData());
		$this->assertStringNotContainsString('parkeren-soort-vergunning', $form);
		$this->assertStringNotContainsString('woonplaats', $form);
		$this->assertStringContainsString('"decides":true', $form);

	}//end testTheDecideRouteAnswersTheOutcomeAndTheRuleStaysOnTheServer()

	/**
	 * REQ-FFL-003: an engine that is down is a 503 the form can retry, with no answer lost.
	 *
	 * @spec openspec/changes/archive/2026-11-25-form-flow-repeating-groups-calculations-and-decisions/tasks.md#t05
	 */
	public function testTheDecideRouteIsUnavailableWhenTheEngineIsDown(): void {
		$controller = $this->controller(render: $this->flowForm(), decision: $this->decisionAnswering(null));

		$this->assertSame(Http::STATUS_SERVICE_UNAVAILABLE, $controller->decide(route: 'parkeren', step: 'route', answers: [])->getStatus());

	}//end testTheDecideRouteIsUnavailableWhenTheEngineIsDown()
	/**
	 * The pay route's parts: the fee, the manifest, the forwarder and the
	 * object the reference finds.
	 *
	 * @param array<string, mixed>|null $found     What DestinationLookup finds, or null.
	 * @param array<string, mixed>|null $fee       The fee the case type declares.
	 * @param int                       $status    The case app's answer status.
	 * @param array<string, mixed>      $answer    The case app's answer body.
	 * @param bool                      $hasAction Whether the subject's manifest holds the pay action.
	 *
	 * @return array<string, mixed>
	 */
	private function payParts(?array $found, ?array $fee, int $status=200, array $answer=[], bool $hasAction=true): array {
		$fees = $this->getMockBuilder(\OCA\Portaliq\Service\Intake\PortalFee::class)->disableOriginalConstructor()->onlyMethods(['forBinding'])->getMock();
		$fees->method('forBinding')->willReturn($fee);

		$registry = $this->double(\OCA\Portaliq\Contribution\PortalContributionRegistry::class, ['aggregateFor']);
		$registry->method('aggregateFor')->willReturn(['contributions' => $hasAction ? [['app' => 'dossiq', 'actions' => [['id' => 'create-payment', 'endpoint' => '/apps/dossiq/api/pay']]]] : []]);

		$response = $this->createMock(\OCP\Http\Client\IResponse::class);
		$response->method('getStatusCode')->willReturn($status);
		$forwarder = $this->double(\OCA\Portaliq\Service\PortalActionForwarder::class, ['forward', 'decodeBody', 'isForwardable']);
		$forwarder->method('isForwardable')->willReturn(true);
		$forwarder->method('forward')->willReturn($response);
		$forwarder->method('decodeBody')->willReturn($answer);

		return ['fees' => $fees, 'registry' => $registry, 'forwarder' => $forwarder, 'found' => $found];
	}//end payParts()

	/**
	 * The case a request created, as DestinationLookup finds it.
	 *
	 * @param string      $subjectRef   Whose it is.
	 * @param string|null $paymentState The payment state on the case, or null for none yet.
	 *
	 * @return array<string, mixed>
	 */
	private function ownCase(string $subjectRef = 'sub-1', ?string $paymentState = null): array {
		$object = ['identifier' => '2026-0042', 'portalSubject' => $subjectRef];
		if ($paymentState !== null) {
			$object['paymentState'] = $paymentState;
		}

		return [
			'object' => $object,
			'binding' => ['route' => 'parkeren', 'destination' => ['register' => 'dossiq', 'schema' => 'case', 'subjectField' => 'portalSubject', 'paymentField' => 'paymentState']],
			'schema' => [],
		];
	}//end ownCase()

	/**
	 * @return array<string, mixed>
	 */
	private function declaredFee(): array {
		return ['amount' => '38.50', 'currency' => 'EUR', 'description' => 'Parkeervergunning', 'payAction' => 'create-payment'];
	}//end declaredFee()

	/**
	 * The pay route over a signed-in subject and the given parts.
	 *
	 * @param array<string, mixed>      $parts   The parts from payParts().
	 * @param array<string, mixed>|null $subject The signed-in subject.
	 * @param array<string, mixed>      $site    The portal.
	 *
	 * @return \OCA\Portaliq\Controller\PortalIntakeStatusController
	 */
	private function payController(array $parts, ?array $subject = ['subjectRef' => 'sub-1'], array $site = ['slug' => 'gemeente-x', 'paymentHosts' => ['www.mollie.com']]): \OCA\Portaliq\Controller\PortalIntakeStatusController {
		$controller = $this->side($this->controller(render: [], subject: $subject, site: $site, pay: $parts));
		$this->doubles['lookup']->method('find')->willReturn($parts['found']);
		$this->doubles['lookup']->method('statusOf')->willReturn(['reference' => '2026-0042', 'state' => 'registered']);

		return $controller;
	}//end payController()

	/**
	 * The status controller that was built together with the given intake controller.
	 *
	 * @param PortalIntakeController $intake The controller controller() returned.
	 *
	 * @return \OCA\Portaliq\Controller\PortalIntakeStatusController
	 */
	private function side(PortalIntakeController $intake): \OCA\Portaliq\Controller\PortalIntakeStatusController {
		$this->assertNotNull($intake);

		return $this->statusSide;
	}//end side()

	/**
	 * intake-pay-on-submit T04, decision 181: the case exists first, and the
	 * case app is asked for exactly the declared amount against it.
	 *
	 * @spec openspec/changes/archive/2026-11-29-intake-pay-on-submit/tasks.md#t04
	 * @spec openspec/changes/archive/2026-12-07-submit-creates-the-case-directly/tasks.md#3.3
	 */
	public function testPayForwardsTheDeclaredAmount(): void {
		$parts = $this->payParts($this->ownCase(), $this->declaredFee(), answer: ['checkoutUrl' => 'https://www.mollie.com/checkout/abc', 'paymentIntentId' => 'pi-1']);
		$sent = null;
		$parts['forwarder']->expects($this->once())->method('forward')->willReturnCallback(
			function (array $action, array $subject, ?array $whitelisted = null, string $scopeValue = '') use (&$sent) {
				$sent = $whitelisted;
				$response = $this->createMock(\OCP\Http\Client\IResponse::class);
				$response->method('getStatusCode')->willReturn(200);
				return $response;
			}
		);

		$response = $this->payController($parts)->pay('2026-0042');

		$this->assertSame(Http::STATUS_OK, $response->getStatus());
		$this->assertSame(['checkoutUrl' => 'https://www.mollie.com/checkout/abc'], $response->getData());
		$this->assertSame(expected: '38.50', actual: $sent['amount']);
		$this->assertSame('EUR', $sent['currency']);
		$this->assertSame('2026-0042', $sent['reference']);
		$this->assertStringContainsString('reference=2026-0042', $sent['returnUrl']);
		$this->assertStringContainsString(rawurlencode('/parkeren'), $sent['returnUrl']);
	}//end testPayForwardsTheDeclaredAmount()

	/**
	 * @spec openspec/changes/archive/2026-11-29-intake-pay-on-submit/tasks.md#t04
	 */
	public function testPayNeedsASession(): void {
		$parts = $this->payParts($this->ownCase(), $this->declaredFee());
		$parts['forwarder']->expects($this->never())->method('forward');

		$this->assertSame(Http::STATUS_UNAUTHORIZED, $this->payController($parts, subject: null)->pay('2026-0042')->getStatus());
	}//end testPayNeedsASession()

	/**
	 * Someone else's case, and no case, give the same 404.
	 *
	 * @spec openspec/changes/archive/2026-11-29-intake-pay-on-submit/tasks.md#t04
	 */
	public function testForeignReferenceIs404(): void {
		$parts = $this->payParts($this->ownCase(subjectRef: 'someone-else'), $this->declaredFee());
		$parts['forwarder']->expects($this->never())->method('forward');

		$this->assertSame(Http::STATUS_NOT_FOUND, $this->payController($parts)->pay('AANVRAAG-1')->getStatus());

		$none = $this->payParts(null, $this->declaredFee());
		$none['forwarder']->expects($this->never())->method('forward');
		$this->assertSame(Http::STATUS_NOT_FOUND, $this->payController($none)->pay('AANVRAAG-9')->getStatus());
	}//end testForeignReferenceIs404()

	/**
	 * A case whose payment state reads paid has nothing left to pay.
	 *
	 * @spec openspec/changes/archive/2026-11-29-intake-pay-on-submit/tasks.md#t04
	 */
	public function testPaidSubmissionIs409(): void {
		$parts = $this->payParts($this->ownCase(paymentState: 'paid'), $this->declaredFee());
		$parts['fees'] = $this->getMockBuilder(\OCA\Portaliq\Service\Intake\PortalFee::class)->disableOriginalConstructor()->onlyMethods(['forBinding', 'stateOf'])->getMock();
		$parts['fees']->method('forBinding')->willReturn($this->declaredFee());
		$parts['fees']->method('stateOf')->willReturn('paid');
		$parts['forwarder']->expects($this->never())->method('forward');

		$this->assertSame(Http::STATUS_CONFLICT, $this->payController($parts)->pay('2026-0042')->getStatus());
	}//end testPaidSubmissionIs409()

	/**
	 * A case type without a fee has nothing to pay.
	 *
	 * @spec openspec/changes/archive/2026-11-29-intake-pay-on-submit/tasks.md#t04
	 */
	public function testNoFeeIs409(): void {
		$parts = $this->payParts($this->ownCase(), null);
		$parts['forwarder']->expects($this->never())->method('forward');

		$this->assertSame(Http::STATUS_CONFLICT, $this->payController($parts)->pay('2026-0042')->getStatus());
	}//end testNoFeeIs409()

	/**
	 * A pay action missing from the subject's own manifest is not forwarded.
	 *
	 * @spec openspec/changes/archive/2026-11-29-intake-pay-on-submit/tasks.md#t04
	 */
	public function testAPayActionOutsideTheManifestIs403(): void {
		$parts = $this->payParts($this->ownCase(), $this->declaredFee(), hasAction: false);
		$parts['forwarder']->expects($this->never())->method('forward');

		$this->assertSame(Http::STATUS_FORBIDDEN, $this->payController($parts)->pay('2026-0042')->getStatus());
	}//end testAPayActionOutsideTheManifestIs403()

	/**
	 * A checkout on a host the portal does not name is never handed on.
	 *
	 * @spec openspec/changes/archive/2026-11-29-intake-pay-on-submit/tasks.md#t04
	 */
	public function testUndeclaredCheckoutHostIsRefused(): void {
		foreach (['https://pay.example.org/checkout', 'http://www.mollie.com/checkout', 'https://www.mollie.com.evil.example/x', 'javascript:alert(1)'] as $checkout) {
			$parts = $this->payParts($this->ownCase(), $this->declaredFee(), answer: ['checkoutUrl' => $checkout, 'paymentIntentId' => 'pi-1']);
			$parts['fees'] = $this->getMockBuilder(\OCA\Portaliq\Service\Intake\PortalFee::class)->disableOriginalConstructor()->onlyMethods(['forBinding'])->getMock();
			$parts['fees']->method('forBinding')->willReturn($this->declaredFee());
			$this->doubles = [];

			$response = $this->payController($parts)->pay('2026-0042');

			$this->assertSame(Http::STATUS_BAD_GATEWAY, $response->getStatus(), $checkout);
			$this->assertSame('payment_unavailable', $response->getData()['error']);
		}
	}//end testUndeclaredCheckoutHostIsRefused()

	/**
	 * A case app that answers with an error gives the resident the same refusal.
	 *
	 * @spec openspec/changes/archive/2026-11-29-intake-pay-on-submit/tasks.md#t04
	 */
	public function testACaseAppFailureIs502(): void {
		$parts = $this->payParts($this->ownCase(), $this->declaredFee(), status: 500);

		$this->assertSame(Http::STATUS_BAD_GATEWAY, $this->payController($parts)->pay('2026-0042')->getStatus());
	}//end testACaseAppFailureIs502()

	/**
	 * intake-pay-on-submit T05, decision 181: the status carries the payment
	 * state the case holds, and an address that claims otherwise changes nothing.
	 *
	 * @spec openspec/changes/archive/2026-11-29-intake-pay-on-submit/tasks.md#t05
	 * @spec openspec/changes/archive/2026-12-07-submit-creates-the-case-directly/tasks.md#3.3
	 */
	public function testStatusReadsPaymentFromTheCase(): void {
		$expected = ['paid' => 'paid', 'authorized' => 'paid', 'pending' => 'unpaid', 'open' => 'unpaid', 'failed' => 'failed', 'canceled' => 'failed', 'expired' => 'failed', 'refunded' => 'unknown'];
		foreach ($expected as $status => $state) {
			$this->doubles = [];
			$parts = $this->payParts($this->ownCase(paymentState: $status), null);
			$parts['fees'] = new \OCA\Portaliq\Service\Intake\PortalFee($this->createMock(\OCA\Portaliq\Service\CaseTypeReader::class));

			$this->assertSame(['state' => $state], $this->payController($parts)->status('2026-0042')->getData()['payment'], $status);
		}
	}//end testStatusReadsPaymentFromTheCase()

	/**
	 * T05: a case with no payment state says nothing about one, and a
	 * query-string status is not read at all.
	 *
	 * @spec openspec/changes/archive/2026-11-29-intake-pay-on-submit/tasks.md#t05
	 */
	public function testQueryStringDoesNotSetPaymentState(): void {
		$parts = $this->payParts($this->ownCase(), null);
		$parts['fees'] = new \OCA\Portaliq\Service\Intake\PortalFee($this->createMock(\OCA\Portaliq\Service\CaseTypeReader::class));

		$this->assertArrayNotHasKey('payment', $this->payController($parts)->status('2026-0042')->getData(), 'no payment state on the case, no payment state');
		$source = (string)file_get_contents(__DIR__ . '/../../../lib/Controller/PortalIntakeStatusController.php');
		$this->assertDoesNotMatchRegularExpression('/getParam\(\s*.status/', $source, 'the controller never reads a status from the address');
	}//end testQueryStringDoesNotSetPaymentState()

	/**
	 * submit-creates-the-case-directly 4.3: with the queue removed, a reference
	 * no destination object carries is not found; nothing else is asked.
	 *
	 * @spec openspec/changes/archive/2026-12-07-submit-creates-the-case-directly/tasks.md#4.3
	 */
	public function testAReferenceNoObjectCarriesIsNotFound(): void {
		$controller = $this->controller(render: $this->hostedForm());
		$this->doubles['lookup']->expects($this->once())->method('find')->willReturn(null);

		$this->assertSame(Http::STATUS_NOT_FOUND, $this->side($controller)->status('AANVRAAG-1')->getStatus());
	}//end testAReferenceNoObjectCarriesIsNotFound()

	/**
	 * REQ-PIFO-004/005: a refusal from the destination comes back on its
	 * field, and an unreachable destination says try again later; neither
	 * stores anything in portaliq or sends the confirmation.
	 *
	 * @spec openspec/specs/portal-intake-form/spec.md#requirement-a-submission-is-validated-against-its-destinations-schema-before-anything-is-stored-req-pifo-004
	 */
	public function testADestinationRefusalComesBackOnTheFieldAndAnOutageSaysTryAgain(): void {
		$mailer = $this->double(\OCA\Portaliq\Service\Intake\FormConfirmationMailer::class, ['addressIn', 'send']);
		$mailer->expects($this->never())->method('send');
		$render = $this->hostedForm();
		$render['settings']['confirmationMail'] = true;

		$controller = $this->controller(render: $render, mailer: $mailer);
		$this->submit->outcome = FormSubmitFake::refusal(status: 422, findings: [['property' => 'postcode', 'code' => 'pattern', 'message' => 'Dit is geen postcode.']]);
		$refused = $this->asked(controller: $controller, params: ['route' => 'aanvragen/verhuizing', 'answers' => ['postcode' => '1234 AB']])->submit();
		$this->assertSame(Http::STATUS_UNPROCESSABLE_ENTITY, $refused->getStatus());
		$this->assertSame(['postcode' => 'Dit is geen postcode.'], $refused->getData()['errors']);

		$this->submit->outcome = new \RuntimeException('dossiq is down');
		$down = $this->asked(controller: $controller, params: ['route' => 'aanvragen/verhuizing', 'answers' => ['postcode' => '1234 AB']])->submit();
		$this->assertSame(Http::STATUS_SERVICE_UNAVAILABLE, $down->getStatus());
		$this->assertSame('try_again_later', $down->getData()['error']);
	}//end testADestinationRefusalComesBackOnTheFieldAndAnOutageSaysTryAgain()

	/**
	 * A binding that names no destination refuses with try again later and
	 * reaches nothing.
	 *
	 * @spec openspec/changes/archive/2026-12-07-submit-creates-the-case-directly/tasks.md#2.1
	 */
	public function testABindingWithoutADestinationSendsNothing(): void {
		$controller = $this->controller(render: $this->hostedForm(), binding: ['portal' => 'gemeente-x', 'deliverTo' => 'wooRequest']);
		$this->forbidSubmit = true;

		$this->assertSame(Http::STATUS_SERVICE_UNAVAILABLE, $this->asked(controller: $controller, params: ['route' => 'aanvragen/verhuizing', 'answers' => ['postcode' => '1234 AB']])->submit()->getStatus());
	}//end testABindingWithoutADestinationSendsNothing()

	/**
	 * A double of one class, limited to the methods it really has.
	 *
	 * @param string $class The class to double.
	 * @param array<int, string> $methods The methods to stub.
	 *
	 * @return mixed
	 */
	private function double(string $class, array $methods): mixed {
		return $this->getMockBuilder($class)
			->disableOriginalConstructor()
			->onlyMethods($methods)
			->getMock();
	}//end double()

	/**
	 * A form in maintenance shows that situation instead of the form, and a
	 * submission to it is refused with nothing written; an open form goes on.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-form-governance/spec.md#requirement-a-form-opens-and-closes-on-set-dates-and-after-a-set-number-of-submissions-req-fgv-001
	 */
	public function testAnUnavailableFormShowsItsSituationAndRefusesSubmissions(): void {
		$situation    = ['situation' => 'maintenance', 'from' => '2026-10-09T18:00', 'until' => '2026-10-09T22:00', 'text' => ''];
		$availability = $this->createMock(\OCA\Portaliq\Service\Intake\PortalFormAvailability::class);
		$availability->method('unavailable')->willReturn($situation);
		$controller = $this->controller(render: $this->hostedForm(), availability: $availability);

		$form = $controller->form(route: 'aanvragen/verhuizing');
		$this->assertSame(Http::STATUS_OK, $form->getStatus());
		$this->assertSame(
			['kind' => 'hosted', 'resolvesToNoForm' => true, 'reason' => 'unavailable', 'unavailable' => $situation, 'fields' => []],
			$form->getData()
		);

		$submit = $this->asked(controller: $controller, params: ['route' => 'aanvragen/verhuizing', 'answers' => ['postcode' => '1234 AB']])->submit();
		$this->assertSame(Http::STATUS_CONFLICT, $submit->getStatus());
		$this->assertSame(['error' => 'form_unavailable', 'unavailable' => $situation], $submit->getData());
		$this->assertSame([], $this->submit->calls);

		$open = $this->createMock(\OCA\Portaliq\Service\Intake\PortalFormAvailability::class);
		$open->method('unavailable')->willReturn(null);
		$controller = $this->controller(render: $this->hostedForm(), availability: $open);
		$this->assertSame(Http::STATUS_OK, $this->asked(controller: $controller, params: ['route' => 'aanvragen/verhuizing', 'answers' => ['postcode' => '1234 AB']])->submit()->getStatus());
		$this->assertCount(1, $this->submit->calls);
	}//end testAnUnavailableFormShowsItsSituationAndRefusesSubmissions()
	/**
	 * cosign-waits-on-the-case T05: the portal no longer holds a request. A form
	 * that needs a co-signer and names no co-signer address answers the field's
	 * error; one whose destination cannot keep the co-signer is a 503; neither
	 * is delivered.
	 *
	 * @spec openspec/changes/archive/2026-12-07-cosign-waits-on-the-case/specs/portal-form-identity/spec.md
	 */
	public function testACoSignedFormTheCaseCannotTakeIsRefusedAndNotDelivered(): void {
		$binding           = ['portal' => 'gemeente-x', 'route' => 'aanvragen/verhuizing', 'cosign' => ['required' => true], 'destination' => ['register' => 'dossiq', 'schema' => 'case', 'subjectField' => 'portalSubject']];
		$cases             = $this->createMock(\OCA\Portaliq\Service\Intake\CaseCosign::class);
		$cases->method('prepare')->willReturnOnConsecutiveCalls(['errors' => ['partner' => 'Fill it in.']], null);
		$controller         = $this->controller(render: $this->hostedForm(), binding: $binding, caseCosign: $cases);
		$this->forbidSubmit = true;

		$missing = $this->asked(controller: $controller, params: ['route' => 'aanvragen/verhuizing', 'answers' => ['postcode' => '1234 AB']])->submit();
		$down    = $this->asked(controller: $controller, params: ['route' => 'aanvragen/verhuizing', 'answers' => ['postcode' => '1234 AB']])->submit();

		$this->assertSame([Http::STATUS_BAD_REQUEST, ['errors' => ['partner' => 'Fill it in.']]], [$missing->getStatus(), $missing->getData()]);
		$this->assertSame([Http::STATUS_SERVICE_UNAVAILABLE, ['error' => 'cosign_unavailable']], [$down->getStatus(), $down->getData()]);
	}//end testACoSignedFormTheCaseCannotTakeIsRefusedAndNotDelivered()

	/**
	 * A form that needs no co-signer is delivered as before.
	 *
	 * @spec openspec/specs/portal-form-identity/spec.md#requirement-a-form-can-require-a-second-person-to-co-sign-req-rif-003
	 */
	public function testAFormWithoutCoSigningIsDelivered(): void {
		$hosted = $this->controller(render: $this->hostedForm());
		$data = $this->asked(controller: $hosted, params: ['route' => 'aanvragen/verhuizing', 'answers' => ['postcode' => '1234 AB']])->submit()->getData();

		$this->assertSame(['2026-0042', 'registered'], [$data['reference'], $data['state']]);
		$this->assertCount(1, $this->submit->calls);
	}//end testAFormWithoutCoSigningIsDelivered()
	/**
	 * cosign-waits-on-the-case: where the destination keeps the co-signer, the
	 * case is created at once with the entry it waits on, the co-signer is
	 * invited to that case, and the submitter reads the reference and the
	 * waiting line; nothing is held in the portal.
	 *
	 * @spec openspec/changes/archive/2026-12-07-cosign-waits-on-the-case/specs/portal-form-identity/spec.md
	 */
	public function testACoSignedFormCreatesTheCaseThatWaitsOnTheCoSigner(): void {
		$render             = $this->hostedForm();
		$render['fields'][] = ['name' => 'partner', 'type' => 'email', 'cosigner' => true];
		$entry   = ['kind' => 'cosign', 'holderName' => 'Henk', 'holderEmail' => 'henk@example.nl', 'dueAt' => '2026-10-22', 'state' => 'awaiting', 'claimDigest' => str_repeat('a', 64)];
		$waiting = ['entry' => $entry, 'code' => '7RQ-K3M', 'invitee' => ['email' => 'henk@example.nl', 'field' => 'partner', 'name' => 'Henk'], 'server' => ['intakeObligations' => [$entry]]];
		$cases   = $this->createMock(\OCA\Portaliq\Service\Intake\CaseCosign::class);
		$cases->expects($this->once())->method('prepare')->willReturn($waiting);
		$cases->expects($this->once())->method('invited')
			->with($this->anything(), $this->anything(), $waiting, $this->callback(static fn (array $submitted): bool => ($submitted['answer']['id'] ?? '') === 'u-1'))
			->willReturn([['postcode' => '1234 AB'], ['state' => 'awaiting-cosign', 'cosign' => ['state' => 'awaiting', 'name' => 'Henk', 'deadline' => '2026-10-22']]]);
		$binding    = ['portal' => 'gemeente-x', 'route' => 'aanvragen/verhuizing', 'cosign' => ['required' => true], 'destination' => ['register' => 'dossiq', 'schema' => 'case', 'subjectField' => 'portalSubject']];
		$controller = $this->controller(render: $render, binding: $binding, subject: ['subjectRef' => 'bsn-sanne', 'trust' => 'substantial'], caseCosign: $cases);

		$data = $this->asked(controller: $controller, params: ['route' => 'aanvragen/verhuizing', 'answers' => ['postcode' => '1234 AB', 'partner' => 'henk@example.nl']])->submit()->getData();

		$this->assertSame(['2026-0042', 'awaiting-cosign'], [$data['reference'], $data['state']]);
		$this->assertSame(['state' => 'awaiting', 'name' => 'Henk', 'deadline' => '2026-10-22'], $data['cosign']);
		$this->assertCount(1, $this->submit->calls);
		$this->assertSame([$entry], $this->submit->calls[0]['mapping']['fixed']['intakeObligations']);
	}//end testACoSignedFormCreatesTheCaseThatWaitsOnTheCoSigner()

	public function testEveryIntakeRouteAnswersPortalNotFoundForAnUnknownPortal(): void {
		$controller = $this->controller(render: $this->hostedForm(), site: null);
		$this->forbidSubmit = true;

		foreach ([
			$controller->catalogue(),
			$controller->decide(route: 'parkeren', step: 'route'),
			$this->side($controller)->status(reference: '2026-0042'),
		] as $response) {
			$this->assertSame([Http::STATUS_NOT_FOUND, ['error' => 'portal_not_found']], [$response->getStatus(), $response->getData()]);
		}

		$onBehalf = $controller->onBehalf(route: 'aanvragen/verhuizing', kind: 'bsn', value: '999993653');
		$this->assertSame([Http::STATUS_NOT_FOUND, ['error' => 'form_not_found']], [$onBehalf->getStatus(), $onBehalf->getData()]);
	}//end testEveryIntakeRouteAnswersPortalNotFoundForAnUnknownPortal()

	public function testTheDecideRouteOnAnUnknownFormIsNotFound(): void {
		$controller = $this->controller(render: $this->flowForm(), binding: null);

		$response = $controller->decide(route: 'bestaat-niet', step: 'route');

		$this->assertSame([Http::STATUS_NOT_FOUND, ['error' => 'form_not_found']], [$response->getStatus(), $response->getData()]);
	}//end testTheDecideRouteOnAnUnknownFormIsNotFound()

	public function testTheDecideRouteRefusesAnAnonymousVisitorOnADigidForm(): void {
		$controller = $this->controller(render: $this->flowForm() + ['minTrust' => 'substantial'], decision: $this->decisionAnswering('bedrijf'));

		$response = $controller->decide(route: 'parkeren', step: 'route');

		$this->assertSame(Http::STATUS_UNAUTHORIZED, $response->getStatus());
		$this->assertSame('sign_in_required', $response->getData()['error']);
	}//end testTheDecideRouteRefusesAnAnonymousVisitorOnADigidForm()

	public function testTheLookupRouteRefusesAnInvalidApplicant(): void {
		$desk = self::deskSetting();
		$controller = $this->controller(render: $this->hostedForm(), binding: $desk['binding'], subject: $desk['subject'], site: $desk['site'], onBehalf: $this->onBehalf());
		$this->deskDoubles['audit']->expects($this->never())->method('record');

		$response = $controller->onBehalf(route: 'aanvragen/verhuizing', kind: 'bsn', value: '123456789');

		$this->assertSame([Http::STATUS_BAD_REQUEST, ['error' => 'invalid_applicant']], [$response->getStatus(), $response->getData()]);
	}//end testTheLookupRouteRefusesAnInvalidApplicant()

	public function testAFormWithAChallengeCarriesAFreshlyIssuedPuzzle(): void {
		$render = $this->hostedForm();
		$render['settings']['challenge'] = true;
		$controller = $this->controller(render: $render);
		$this->doubles['prefill']->method('forSubject')->willReturn([]);
		$this->doubles['challenge']->expects($this->once())->method('issue')
			->with(['slug' => 'gemeente-x', 'organisation' => 'gemeente-x'], 'form')
			->willReturn(['nonce' => 'n-1', 'difficulty' => 4]);

		$data = $controller->form(route: 'aanvragen/verhuizing')->getData();

		$this->assertSame(['nonce' => 'n-1', 'difficulty' => 4], $data['challenge']);
	}//end testAFormWithAChallengeCarriesAFreshlyIssuedPuzzle()

	public function testTheFormOffersTheAccountsOwnRecordsWhenTheChoicesAreWired(): void {
		$records = $this->createMock(\OCA\Portaliq\Service\Intake\AccountRecordChoices::class);
		$records->expects($this->once())->method('filled')
			->with($this->hostedForm(), null)
			->willReturnCallback(static fn (array $render): array => ['fields' => [['name' => 'vergunning']]] + $render);
		$controller = $this->controller(render: $this->hostedForm(), accountRecords: $records);
		$this->doubles['prefill']->method('forSubject')->willReturn([]);

		$data = $controller->form(route: 'aanvragen/verhuizing')->getData();

		$this->assertSame(['vergunning'], array_column($data['fields'], 'name'));
	}//end testTheFormOffersTheAccountsOwnRecordsWhenTheChoicesAreWired()
}//end class
