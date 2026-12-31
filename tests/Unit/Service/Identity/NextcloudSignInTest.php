<?php

/**
 * Portaliq Nextcloud Sign In Test
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Service\Identity
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @link https://conduction.nl
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Identity;

use OCA\Portaliq\Kernel\Contracts\PortalAccountServiceInterface;
use OCA\Portaliq\Kernel\Contracts\PortalSessionServiceInterface;
use OCA\Portaliq\Service\Identity\NextcloudSignIn;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\JSONResponse;
use OCP\AppFramework\Http\RedirectResponse;
use OCP\IURLGenerator;
use OCP\IUser;
use OCP\IUserSession;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/**
 * The Nextcloud way in: who is signed in, which portals offer it, the session
 * minted for a portal account (always eIDAS low, below DigiD), the refusals
 * and where the visitor goes back to.
 *
 * @covers \OCA\Portaliq\Service\Identity\NextcloudSignIn
 * @uses   \OCA\Portaliq\Auth\PortalAuthConfig
 *
 * @spec openspec/specs/portal-scoping-and-auth/spec.md
 */
class NextcloudSignInTest extends TestCase {

	private PortalSessionServiceInterface&MockObject $session;

	private PortalAccountServiceInterface&MockObject $accounts;

	private IUserSession&MockObject $userSession;

	private IURLGenerator&MockObject $urls;

	private NextcloudSignIn $signIn;

	protected function setUp(): void {
		$this->session     = $this->createMock(PortalSessionServiceInterface::class);
		$this->accounts    = $this->createMock(PortalAccountServiceInterface::class);
		$this->userSession = $this->createMock(IUserSession::class);
		$this->urls        = $this->createMock(IURLGenerator::class);

		$this->signIn = new NextcloudSignIn($this->session, $this->accounts, $this->userSession, $this->urls);
	}//end setUp()

	public function testUidIsEmptyWithoutASignedInUser(): void {
		$this->userSession->method('getUser')->willReturn(null);

		$this->assertSame('', $this->signIn->uid());
	}//end testUidIsEmptyWithoutASignedInUser()

	public function testUidIsTheSignedInUsersUid(): void {
		$user = $this->createMock(IUser::class);
		$user->method('getUID')->willReturn('noor');
		$this->userSession->method('getUser')->willReturn($user);

		$this->assertSame('noor', $this->signIn->uid());
	}//end testUidIsTheSignedInUsersUid()

	public function testASignedOutVisitorGoesToThePortalsOwnSignInPageNeverTheWorkplaceLogin(): void {
		$this->urls->expects($this->never())->method('linkToRoute');

		$redirect = $this->signIn->signInPageRedirect('/mijn/zaken');

		$this->assertInstanceOf(RedirectResponse::class, $redirect);
		$this->assertSame(Http::STATUS_FOUND, $redirect->getStatus());
		$this->assertSame('/mijn?returnTo=%2Fmijn%2Fzaken', $redirect->getRedirectURL());
	}//end testASignedOutVisitorGoesToThePortalsOwnSignInPageNeverTheWorkplaceLogin()

	public function testTheSignInPageRedirectCarriesNoForeignOrEmptyReturnAddress(): void {
		$this->assertSame('/mijn', $this->signIn->signInPageRedirect()->getRedirectURL());
		$this->assertSame('/mijn', $this->signIn->signInPageRedirect('https://evil.example/x')->getRedirectURL());
		$this->assertSame('/mijn', $this->signIn->signInPageRedirect('//evil.example/x')->getRedirectURL());
		$this->assertSame('/mijn', $this->signIn->signInPageRedirect('/\\evil.example/x')->getRedirectURL());
	}//end testTheSignInPageRedirectCarriesNoForeignOrEmptyReturnAddress()

	public function testAnUnknownPortalAndAPortalWithoutTheModeAnswerTheSame404(): void {
		$unknown = $this->signIn->portalOffering(null);
		$other   = $this->signIn->portalOffering(['authentication' => ['modes' => ['public']]]);
		$none    = $this->signIn->portalOffering(['slug' => 'p']);

		$this->assertInstanceOf(JSONResponse::class, $unknown);
		$this->assertSame(Http::STATUS_NOT_FOUND, $unknown->getStatus());
		$this->assertSame(['error' => 'portal_not_found'], $unknown->getData());
		foreach ([$other, $none] as $refused) {
			$this->assertInstanceOf(JSONResponse::class, $refused);
			$this->assertSame(Http::STATUS_NOT_FOUND, $refused->getStatus());
			$this->assertSame(['error' => 'mode_not_offered'], $refused->getData());
		}
	}//end testAnUnknownPortalAndAPortalWithoutTheModeAnswerTheSame404()

	public function testAPortalOfferingNextcloudIsReturned(): void {
		$site = ['slug' => 'p', 'authentication' => ['modes' => ['nextcloud']]];

		$this->assertSame($site, $this->signIn->portalOffering($site));
	}//end testAPortalOfferingNextcloudIsReturned()

	public function testSessionRefusesAUserWithoutAPortalAccount(): void {
		$this->accounts->method('findBySubjectRef')->with('noor')->willReturn(null);
		$this->session->expects($this->never())->method('issueSession');

		$refused = $this->signIn->session(['slug' => 'p'], 'noor');

		$this->assertInstanceOf(JSONResponse::class, $refused);
		$this->assertSame(Http::STATUS_FORBIDDEN, $refused->getStatus());
		$this->assertSame(['error' => 'no_portal_account'], $refused->getData());
	}//end testSessionRefusesAUserWithoutAPortalAccount()

	public function testSessionRefusesAnAccountThatIsNotActive(): void {
		$this->accounts->method('findBySubjectRef')->willReturn(['status' => 'blocked']);
		$this->session->expects($this->never())->method('issueSession');

		$refused = $this->signIn->session(['slug' => 'p'], 'noor');

		$this->assertInstanceOf(JSONResponse::class, $refused);
		$this->assertSame(Http::STATUS_FORBIDDEN, $refused->getStatus());
	}//end testSessionRefusesAnAccountThatIsNotActive()

	public function testSessionIssuesALowTrustNextcloudSessionAndStampsTheLogin(): void {
		$account = ['audience' => 'resident', 'organisation' => 'org-1'];
		$this->accounts->method('findBySubjectRef')->willReturn($account);
		$this->session->expects($this->once())->method('issueSession')->with(
			'noor',
			'resident',
			'org-1',
			'low',
			['resident:read'],
			'',
			'nextcloud',
			'',
			[],
			'p'
		)->willReturn(['token' => 't']);
		$this->accounts->expects($this->once())->method('stampLogin')->with($account);

		$this->assertSame(['token' => 't'], $this->signIn->session(['slug' => 'p'], 'noor'));
	}//end testSessionIssuesALowTrustNextcloudSessionAndStampsTheLogin()

	public function testSessionDefaultsTheAudienceAndOrganisation(): void {
		$this->accounts->method('findBySubjectRef')->willReturn([]);
		$this->session->expects($this->once())->method('issueSession')
			->with('noor', 'client', 'dev-org', 'low', ['client:read'])
			->willReturn(['token' => 't']);

		$this->assertSame(['token' => 't'], $this->signIn->session([], 'noor'));
	}//end testSessionDefaultsTheAudienceAndOrganisation()

	public function testSessionAnswers503WhenSessionsAreNotConfigured(): void {
		$this->accounts->method('findBySubjectRef')->willReturn(['audience' => 'client']);
		$this->session->method('issueSession')->willReturn(null);
		$this->accounts->expects($this->never())->method('stampLogin');

		$refused = $this->signIn->session(['slug' => 'p'], 'noor');

		$this->assertInstanceOf(JSONResponse::class, $refused);
		$this->assertSame(Http::STATUS_SERVICE_UNAVAILABLE, $refused->getStatus());
		$this->assertSame(['error' => 'not_configured'], $refused->getData());
	}//end testSessionAnswers503WhenSessionsAreNotConfigured()

	public function testForBrowserHandsBackTheSiteOnlyToANonJsonCaller(): void {
		$site = ['slug' => 'p'];

		$this->assertNull($this->signIn->forBrowser('application/json, text/plain', $site));
		$this->assertSame($site, $this->signIn->forBrowser('text/html', $site));
	}//end testForBrowserHandsBackTheSiteOnlyToANonJsonCaller()

	public function testReturnToDefaultsToThePortalsSiteAndKeepsAGivenTarget(): void {
		$this->assertSame('/apps/portaliq/site?portal=my%20portal', $this->signIn->returnTo(['slug' => 'my portal'], ''));
		$this->assertSame('/apps/portaliq/site?portal=', $this->signIn->returnTo([], ''));
		$this->assertSame('/apps/portaliq/site?portal=x&page=y', $this->signIn->returnTo(['slug' => 'p'], '/apps/portaliq/site?portal=x&page=y'));
	}//end testReturnToDefaultsToThePortalsSiteAndKeepsAGivenTarget()

	public function testRefusalWithoutAnAccountSendsTheVisitorBackToTheSignInWithANotice(): void {
		$this->urls->method('getAbsoluteURL')->willReturnCallback(static fn (string $path): string => 'https://nc.test' . $path);
		$refusal = new JSONResponse(['error' => 'no_portal_account'], Http::STATUS_FORBIDDEN);

		$response = $this->signIn->refusal($refusal, ['slug' => 'p']);

		$this->assertInstanceOf(RedirectResponse::class, $response);
		$this->assertSame('https://nc.test/apps/portaliq/site?portal=p#signin=no-access', $response->getRedirectURL());
	}//end testRefusalWithoutAnAccountSendsTheVisitorBackToTheSignInWithANotice()

	public function testOtherRefusalsAndRefusalsWithoutASiteStayAsTheyWere(): void {
		$other = new JSONResponse(['error' => 'not_configured'], Http::STATUS_SERVICE_UNAVAILABLE);
		$noAccount = new JSONResponse(['error' => 'no_portal_account'], Http::STATUS_FORBIDDEN);

		$this->assertSame($other, $this->signIn->refusal($other, ['slug' => 'p']));
		$this->assertSame($noAccount, $this->signIn->refusal($noAccount, null));
	}//end testOtherRefusalsAndRefusalsWithoutASiteStayAsTheyWere()
}//end class
