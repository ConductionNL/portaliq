<?php

/**
 * Portaliq Email Link Controller
 *
 * The e-mail link sign-in (sign-in-with-an-email-link, decision 127): ask for
 * a link, read what a link is before pressing the button, and spend it for a
 * fresh `low` session. Behind the instance switch, which is OFF by default:
 * while it is off every route answers like a portal that does not offer the
 * mode. Anonymous by design, so it does not carry the PortalProtected marker.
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
 * @spec openspec/changes/archive/2026-11-30-sign-in-with-an-email-link/tasks.md#5
 */

declare(strict_types=1);

namespace OCA\Portaliq\Controller;

use DateTime;
use DateTimeImmutable;
use OCA\Portaliq\BackgroundJob\EmailLinkRequestJob;
use OCA\Portaliq\Kernel\AppIdentity;
use OCA\Portaliq\Kernel\Contracts\EmailLinkAddressInterface;
use OCA\Portaliq\Kernel\Contracts\EmailLinkEligibilityInterface;
use OCA\Portaliq\Kernel\Contracts\EmailLinkLimitsInterface;
use OCA\Portaliq\Kernel\Contracts\EmailLinkSettingInterface;
use OCA\Portaliq\Kernel\Contracts\EmailLinkSettingKeys;
use OCA\Portaliq\Kernel\Contracts\EmailLinkTokensInterface;
use OCA\Portaliq\Kernel\Contracts\PortalIdentityMailerInterface;
use OCA\Portaliq\Kernel\Contracts\PortalResolverInterface;
use OCA\Portaliq\Kernel\Contracts\PortalSessionServiceInterface;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\AnonRateLimit;
use OCP\AppFramework\Http\Attribute\BruteForceProtection;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\Attribute\PublicPage;
use OCP\AppFramework\Http\Attribute\UserRateLimit;
use OCP\AppFramework\Http\JSONResponse;
use OCP\BackgroundJob\IJobList;
use OCP\ICache;
use OCP\ICacheFactory;
use OCP\IRequest;
use OCP\Security\ISecureRandom;
use Psr\Log\LoggerInterface;
use OCA\Portaliq\Kernel\Contracts\RequestedPortalInterface;

/**
 * Requests, describes and redeems e-mail links.
 *
 * @spec openspec/changes/archive/2026-11-30-sign-in-with-an-email-link/tasks.md#5
 *
 * @SuppressWarnings(PHPMD.ExcessiveParameterList) -- one dependency per check the
 * security review asks for; a facade would hide which one refused.
 * @SuppressWarnings(PHPMD.CouplingBetweenObjects)  -- see above.
 */
class EmailLinkController extends Controller {
	/**
	 * The short-lived cookie that binds a link to the browser that asked (M3).
	 */
	public const COOKIE = 'portaliq_email_link';

	/**
	 * How long the page-fetched value of the link page lives, in seconds.
	 */
	private const NONCE_TTL = 900;

	/**
	 * The cache the page-fetched values live in.
	 *
	 * @var ICache
	 */
	private ICache $nonces;

	/**
	 * Constructor.
	 *
	 * @param IRequest             $request      The request.
	 * @param PortalResolverInterface       $portals      Resolves the portal being visited.
	 * @param EmailLinkSettingInterface     $setting      The switch and the portal's modes.
	 * @param EmailLinkAddressInterface     $address      Normalises and hashes the address.
	 * @param EmailLinkLimitsInterface      $limits       The per-address counter.
	 * @param EmailLinkTokensInterface      $tokens       Reads and spends the link.
	 * @param EmailLinkEligibilityInterface $eligibility  Checks the account again at redeem.
	 * @param IJobList             $jobs         Queues the lookup and the mail.
	 * @param ISecureRandom        $random       Mints the cookie and the page value.
	 * @param ICacheFactory        $cacheFactory Keeps the page value.
	 * @param PortalSessionServiceInterface $sessions     Mints the `low` session.
	 * @param PortalIdentityMailerInterface $mailer       Mails the "you signed in" notice.
	 * @param LoggerInterface      $logger       Logs by account and address hash.
	 * @param RequestedPortalInterface $requestedPortal The RequestedPortal helper.
	 */
	public function __construct(
		IRequest $request,
		private readonly PortalResolverInterface $portals,
		private readonly EmailLinkSettingInterface $setting,
		private readonly EmailLinkAddressInterface $address,
		private readonly EmailLinkLimitsInterface $limits,
		private readonly EmailLinkTokensInterface $tokens,
		private readonly EmailLinkEligibilityInterface $eligibility,
		private readonly IJobList $jobs,
		private readonly ISecureRandom $random,
		ICacheFactory $cacheFactory,
		private readonly PortalSessionServiceInterface $sessions,
		private readonly PortalIdentityMailerInterface $mailer,
		private readonly LoggerInterface $logger,
		private readonly RequestedPortalInterface $requestedPortal,
	) {
		parent::__construct(appName: AppIdentity::APP_ID, request: $request);
		$this->nonces = $cacheFactory->createDistributed('portaliq-email-link');
	}//end __construct()

	/**
	 * Ask for a link. Every accepted request gets the same answer and queues
	 * one job, known address or not (M1); over the per-address limit the
	 * answer stays the same and nothing is queued (M5).
	 *
	 * @param string $email The address as typed.
	 *
	 * @return JSONResponse `{sent: true}`, 404 when the portal does not offer the mode, 400 for a malformed address.
	 *
	 * @spec openspec/changes/archive/2026-11-30-sign-in-with-an-email-link/specs/portal-ways-in/spec.md#requirement-the-e-mail-link-form-reveals-nothing-about-accounts-req-iwi-007
	 * @spec openspec/changes/archive/2026-11-30-sign-in-with-an-email-link/specs/portal-ways-in/spec.md#requirement-the-e-mail-link-form-is-rate-limited-per-mailbox-per-client-and-per-portal-req-iwi-008
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 20, period: 3600)]
	#[UserRateLimit(limit: 20, period: 3600)]
	public function request(string $email = ''): JSONResponse {
		$site = $this->site();
		if ($this->setting->offeredBy(portal: $site) === false) {
			// The same shape as an unknown portal: which modes a portal offers
			// is not for an anonymous prober to list.
			return new JSONResponse(['error' => 'mode_not_offered'], Http::STATUS_NOT_FOUND);
		}

		$normalised = $this->address->normalise(address: $email);
		if ($normalised === '' || filter_var($normalised, FILTER_VALIDATE_EMAIL) === false) {
			return new JSONResponse(['error' => 'invalid_email'], Http::STATUS_BAD_REQUEST);
		}

		$answer      = new JSONResponse(['sent' => true]);
		$addressHash = $this->address->hash(address: $normalised);
		if ($this->limits->countAddress(addressHash: $addressHash) === false) {
			$this->logger->info('Portaliq: e-mail link request over the per-address limit', ['addressHash' => $addressHash]);
			return $answer;
		}

		$cookie = $this->random->generate(32, (ISecureRandom::CHAR_LOWER . ISecureRandom::CHAR_DIGITS));
		$this->jobs->add(
			EmailLinkRequestJob::class,
			['portal' => (string)($site['slug'] ?? ''), 'address' => $normalised, 'cookieHash' => hash('sha256', $cookie)]
		);
		$answer->addCookie(self::COOKIE, $cookie, new DateTime('+15 minutes'), 'Strict');

		return $answer;
	}//end request()

	/**
	 * What a link is, before the button: the portal, the masked address of the
	 * account, whether this is the browser that asked, and the value the
	 * button's POST must carry. Spends nothing.
	 *
	 * @param string $token The token from the fragment.
	 *
	 * @return JSONResponse
	 *
	 * @spec openspec/changes/archive/2026-11-30-sign-in-with-an-email-link/specs/portal-ways-in/spec.md#requirement-a-link-opened-in-another-browser-asks-for-the-address-first-req-iwi-010
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 30, period: 300)]
	public function describe(string $token = ''): JSONResponse {
		$peek = $this->tokens->peek(token: $token);
		$row  = $peek['row'];
		if ($peek['state'] !== 'live' || $row === null || $this->setting->isEnabled() === false) {
			return $this->refusal(outcome: $peek['state']);
		}

		$account = $this->eligibility->stillEligible(subjectRef: (string)($row['subjectRef'] ?? ''), organisation: (string)($row['organisation'] ?? ''));
		if ($account === null) {
			return $this->refusal(outcome: EmailLinkTokensInterface::NOT_VALID);
		}

		$nonce = $this->random->generate(32, (ISecureRandom::CHAR_LOWER . ISecureRandom::CHAR_DIGITS));
		$this->nonces->set('nonce/' . hash('sha256', $token), $nonce, self::NONCE_TTL);

		return new JSONResponse([
			'portal'      => $this->portalName(slug: (string)($row['portal'] ?? '')),
			'address'     => $this->address->mask(address: (string)($account['signInAddress'] ?? '')),
			'sameBrowser' => $this->browserHash() !== '' && hash_equals((string)($row['cookieHash'] ?? ''), $this->browserHash()),
			'nonce'       => $nonce,
		]);
	}//end describe()

	/**
	 * Press "Inloggen": spend the link once and mint a fresh `low` session.
	 * A bearer sent along is never read, reused or upgraded (L2).
	 *
	 * @param string $token The token from the fragment.
	 * @param string $nonce The value describe() handed the page.
	 * @param string $email The typed address, in a browser without the cookie.
	 *
	 * @return JSONResponse The bearer and its times, or a refusal.
	 *
	 * @spec openspec/changes/archive/2026-11-30-sign-in-with-an-email-link/specs/portal-ways-in/spec.md#requirement-the-e-mail-link-token-is-strong-stored-as-a-hash-and-spent-once-req-iwi-009
	 * @spec openspec/changes/archive/2026-11-30-sign-in-with-an-email-link/specs/portal-ways-in/spec.md#requirement-an-e-mail-link-session-is-a-fresh-low-session-that-cannot-raise-itself-req-iwi-011
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 10, period: 300)]
	#[BruteForceProtection(action: 'portaliq_email_link')]
	public function redeem(string $token = '', string $nonce = '', string $email = ''): JSONResponse {
		$key = 'nonce/' . hash('sha256', $token);
		if ($this->mayRedeem(token: $token, nonce: $nonce, key: $key) === false) {
			$refused = $this->refusal(outcome: EmailLinkTokensInterface::NOT_VALID);
			$refused->throttle(['action' => 'portaliq_email_link']);
			return $refused;
		}

		$spent = $this->tokens->spend(token: $token, cookieHash: $this->browserHash(), addressHash: $this->addressHashOf(email: $email));
		if ($this->isSpent(spent: $spent) === false) {
			return $this->refusedRedeem(outcome: $spent['outcome'], key: $key);
		}

		$this->nonces->remove($key);

		return $this->signIn(row: $spent['row']);
	}//end redeem()

	/**
	 * Whether the sign-in is on, the token is present and the nonce is the one
	 * stored for it.
	 *
	 * @param string $token The token.
	 * @param string $nonce The nonce the page was served with.
	 * @param string $key   The nonce's storage key.
	 *
	 * @return bool
	 */
	private function mayRedeem(string $token, string $nonce, string $key): bool {
		$stored = $this->nonces->get($key);
		$known  = (is_string($stored) === true && $nonce !== '' && hash_equals($stored, $nonce) === true);

		return $this->setting->isEnabled() === true && $token !== '' && $known === true;
	}//end mayRedeem()

	/**
	 * The hash of the address the visitor typed, or an empty string for none.
	 *
	 * @param string $email The address as typed.
	 *
	 * @return string
	 */
	private function addressHashOf(string $email): string {
		if (trim($email) === '') {
			return '';
		}

		return $this->address->hash(address: $email);
	}//end addressHashOf()

	/**
	 * Whether spending the token succeeded and returned its row.
	 *
	 * @param array<string, mixed> $spent The spend result.
	 *
	 * @return bool
	 */
	private function isSpent(array $spent): bool {
		return $spent['outcome'] === EmailLinkTokensInterface::SPENT && $spent['row'] !== null;
	}//end isSpent()

	/**
	 * The session for a spent link's account, checked once more (L4).
	 *
	 * @param array<string, mixed> $row The spent link.
	 *
	 * @return JSONResponse
	 */
	private function signIn(array $row): JSONResponse {
		$organisation = (string)($row['organisation'] ?? '');
		$account      = $this->eligibility->stillEligible(subjectRef: (string)($row['subjectRef'] ?? ''), organisation: $organisation);
		if ($account === null) {
			// The link is spent either way.
			return $this->refusal(outcome: EmailLinkTokensInterface::NOT_VALID);
		}

		$session = $this->sessionFor(account: $account, organisation: $organisation, portal: (string)($row['portal'] ?? ''));
		if ($session === null) {
			return new JSONResponse(['error' => 'session_unavailable'], Http::STATUS_SERVICE_UNAVAILABLE);
		}

		$this->announceSignIn(account: $account, organisation: $organisation);

		return $this->sessionAnswer(session: $session);
	}//end signIn()

	/**
	 * A fresh `low` session for the account, read-only in its audience.
	 *
	 * @param array<string, mixed> $account      The account, still eligible.
	 * @param string               $organisation The link's organisation.
	 * @param string               $portal       The portal the link was asked on; the session is bound to it.
	 *
	 * @return array<string, mixed>|null The session, or null when none could be made.
	 *
	 * @spec openspec/specs/portal-scoping-and-auth/spec.md#requirement-a-session-must-be-scoped-to-the-portal-that-minted-it
	 */
	private function sessionFor(array $account, string $organisation, string $portal): ?array {
		$audience = (string)($account['audience'] ?? 'client');

		return $this->sessions->issueSession(
			subjectRef: (string)$account['subjectRef'],
			audience: $audience,
			organisation: $organisation,
			trust: 'low',
			roles: [$audience . ':read'],
			provider: EmailLinkSettingKeys::MODE,
			portal: $portal
		);
	}//end sessionFor()

	/**
	 * Tell the account's sign-in address that it signed in, and log it.
	 *
	 * @param array<string, mixed> $account      The account.
	 * @param string               $organisation The link's organisation.
	 *
	 * @return void
	 */
	private function announceSignIn(array $account, string $organisation): void {
		$this->mailer->sendSignedInNotice(
			email: (string)($account['signInAddress'] ?? ''),
			organisation: $organisation,
			portal: null,
			moment: new DateTimeImmutable()
		);
		$this->logger->info('Portaliq: signed in with an e-mail link', ['subjectRef' => (string)$account['subjectRef']]);
	}//end announceSignIn()

	/**
	 * The session's bearer and moments, with the page cookie cleared.
	 *
	 * @param array<string, mixed> $session The session.
	 *
	 * @return JSONResponse
	 */
	private function sessionAnswer(array $session): JSONResponse {
		$answer = new JSONResponse([
			'bearer'        => $session['token'],
			'expiresAt'     => $session['expiresAt'],
			'hardExpiresAt' => $session['hardExpiresAt'],
			'idleTimeout'   => $session['idleTimeout'],
		]);
		$answer->invalidateCookie(self::COOKIE);

		return $answer;
	}//end sessionAnswer()

	/**
	 * The answer to a spend that did not go through. A missing address is a
	 * question, not a guess, so it is not throttled; everything else is.
	 *
	 * @param string $outcome The spend's outcome.
	 * @param string $key     The page value's cache key.
	 *
	 * @return JSONResponse
	 */
	private function refusedRedeem(string $outcome, string $key): JSONResponse {
		$refused = $this->refusal(outcome: $outcome);
		if ($outcome === EmailLinkTokensInterface::ADDRESS_NEEDED || $outcome === EmailLinkTokensInterface::BUSY) {
			return $refused;
		}

		if ($outcome !== EmailLinkTokensInterface::ADDRESS_WRONG) {
			$this->nonces->remove($key);
		}

		$refused->throttle(['action' => 'portaliq_email_link']);

		return $refused;
	}//end refusedRedeem()

	/**
	 * One refusal per outcome. Used is told apart (the person asks for a new
	 * link); unknown, expired and voided are one answer.
	 *
	 * @param string $outcome The outcome.
	 *
	 * @return JSONResponse
	 */
	private function refusal(string $outcome): JSONResponse {
		$codes = [
			EmailLinkTokensInterface::USED           => ['link_used', Http::STATUS_FORBIDDEN],
			EmailLinkTokensInterface::ADDRESS_NEEDED => ['address_needed', Http::STATUS_FORBIDDEN],
			EmailLinkTokensInterface::ADDRESS_WRONG  => ['address_wrong', Http::STATUS_FORBIDDEN],
			EmailLinkTokensInterface::BUSY           => ['busy', Http::STATUS_SERVICE_UNAVAILABLE],
		];
		[$error, $status] = ($codes[$outcome] ?? ['link_not_valid', Http::STATUS_FORBIDDEN]);

		return new JSONResponse(['error' => $error], $status);
	}//end refusal()

	/**
	 * SHA-256 of this browser's request cookie, or '' without one.
	 *
	 * @return string
	 */
	private function browserHash(): string {
		$cookie = $this->request->getCookie(self::COOKIE);
		if (is_string($cookie) === false || $cookie === '') {
			return '';
		}

		return hash('sha256', $cookie);
	}//end browserHash()

	/**
	 * The portal's name for the link page.
	 *
	 * @param string $slug The portal slug.
	 *
	 * @return string
	 */
	private function portalName(string $slug): string {
		$portal = $this->portals->resolve(request: $this->request, portalSlug: $slug);

		return trim((string)($portal['title'] ?? ''));
	}//end portalName()

	/**
	 * The portal being visited, or null.
	 *
	 * @return array<string, mixed>|null
	 */
	private function site(): ?array {
		return $this->portals->resolve(request: $this->request, portalSlug: $this->requestedPortal->slug(request: $this->request));
	}//end site()
}//end class
