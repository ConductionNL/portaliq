<?php

/**
 * Portaliq Portal Cosign Controller
 *
 * The co-signer's side of a form that needs a second signature: open the
 * request with the code from the invitation, read it, then co-sign or refuse.
 * Every call needs the co-signer's own DigiD session at level substantial.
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
 * @spec openspec/specs/portal-form-identity/spec.md#requirement-a-form-can-require-a-second-person-to-co-sign-req-rif-003
 */

declare(strict_types=1);

namespace OCA\Portaliq\Controller;

use OCA\Portaliq\Auth\PortalProtected;
use OCA\Portaliq\Kernel\AppIdentity;
use OCA\Portaliq\Kernel\Contracts\PortalResolverInterface;
use OCA\Portaliq\Kernel\Contracts\PortalSessionServiceInterface;
use OCA\Portaliq\Kernel\Support\SessionTrust;
use OCA\Portaliq\Service\Intake\PortalCosignFlow;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\AnonRateLimit;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\Attribute\PublicPage;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;

/**
 * Open, co-sign or refuse a request that waits for a co-signer.
 *
 * @spec openspec/specs/portal-form-identity/spec.md#requirement-a-form-can-require-a-second-person-to-co-sign-req-rif-003
 */
class PortalCosignController extends Controller implements PortalProtected {

	/**
	 * The sign-in level a co-signer needs: their own DigiD.
	 */
	public const MIN_TRUST = 'substantial';

	/**
	 * The state a co-signed request reaches.
	 *
	 * @var string
	 */
	public const SIGNED = 'signed';

	/**
	 * The state a refused request reaches.
	 *
	 * @var string
	 */
	public const REFUSED = 'refused';

	/**
	 * The HTTP status for each reason the core refuses.
	 *
	 * @var array<string, int>
	 */
	private const STATUS = [
		'no-subject' => Http::STATUS_UNAUTHORIZED,
		'unknown' => Http::STATUS_NOT_FOUND,
		'expired' => Http::STATUS_GONE,
		'same-subject' => Http::STATUS_FORBIDDEN,
	];

	/**
	 * Constructor.
	 *
	 * @param IRequest                      $request The request.
	 * @param PortalResolverInterface       $portals Resolves the portal being visited.
	 * @param PortalSessionServiceInterface $session Reads the co-signer's session.
	 * @param PortalCosignFlow              $flow    Reads and answers on the case.
	 */
	public function __construct(
		IRequest $request,
		private readonly PortalResolverInterface $portals,
		private readonly PortalSessionServiceInterface $session,
		private readonly PortalCosignFlow $flow,
	) {
		parent::__construct(appName: AppIdentity::APP_ID, request: $request);
	}//end __construct()

	/**
	 * The request to co-sign, read-only.
	 *
	 * @param string $code   The code from the invitation.
	 * @param string $portal The portal's slug; empty resolves it from the host.
	 * @param string $case   The case that waits; a link without one (the removed portal hold) is unknown.
	 * @param string $kind   The obligation kind on that case.
	 *
	 * @return JSONResponse `{submission}`, or the refusal with its reason.
	 *
	 * @spec openspec/specs/portal-form-identity/spec.md#requirement-a-form-can-require-a-second-person-to-co-sign-req-rif-003
	 * @spec openspec/changes/archive/2026-12-07-cosign-waits-on-the-case/specs/portal-form-identity/spec.md
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 10, period: 60)]
	public function open(string $code = '', string $portal = '', string $case = '', string $kind = ''): JSONResponse {
		return $this->onTheCase(portal: $portal, claim: ['case' => $case, 'kind' => $kind, 'code' => $code], answer: '');
	}//end open()

	/**
	 * Co-sign: only after the co-signer confirmed they read the request.
	 *
	 * The `confirmed` request parameter says whether "Ik heb de aanvraag gelezen en onderteken mee." is ticked.
	 *
	 * @param string $code   The code from the invitation.
	 * @param string $portal The portal's slug; empty resolves it from the host.
	 * @param string $case   The case that waits; a link without one (the removed portal hold) is unknown.
	 * @param string $kind   The obligation kind on that case.
	 *
	 * @return JSONResponse `{state: signed, reference}`, or the refusal.
	 *
	 * @spec openspec/specs/portal-form-identity/spec.md#requirement-a-form-can-require-a-second-person-to-co-sign-req-rif-003
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 10, period: 60)]
	public function sign(string $code = '', string $portal = '', string $case = '', string $kind = ''): JSONResponse {
		if (filter_var(value: $this->request->getParam(key: 'confirmed', default: false), filter: FILTER_VALIDATE_BOOLEAN) !== true) {
			return new JSONResponse(['error' => 'not_confirmed'], Http::STATUS_BAD_REQUEST);
		}

		return $this->onTheCase(portal: $portal, claim: ['case' => $case, 'kind' => $kind, 'code' => $code], answer: 'sign');
	}//end sign()

	/**
	 * Refuse to co-sign: the case app records it and the case shows it to the submitter.
	 *
	 * @param string $code   The code from the invitation.
	 * @param string $portal The portal's slug; empty resolves it from the host.
	 * @param string $case   The case that waits; a link without one (the removed portal hold) is unknown.
	 * @param string $kind   The obligation kind on that case.
	 *
	 * @return JSONResponse `{state: refused, reference}`, or the refusal.
	 *
	 * @spec openspec/specs/portal-form-identity/spec.md#requirement-a-form-can-require-a-second-person-to-co-sign-req-rif-003
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 10, period: 60)]
	public function refuse(string $code = '', string $portal = '', string $case = '', string $kind = ''): JSONResponse {
		return $this->onTheCase(portal: $portal, claim: ['case' => $case, 'kind' => $kind, 'code' => $code], answer: 'refuse');
	}//end refuse()

	/**
	 * Read, sign or refuse a request that waits on its case: the case app
	 * decides, with the co-signer's assertion and the invitation's code.
	 *
	 * @param string                $portal The portal's slug.
	 * @param array<string, string> $claim  `case`, `kind` and `code`.
	 * @param string                $answer `sign`, `refuse`, or '' to read.
	 *
	 * @return JSONResponse `{submission}` or `{state, reference}`, or the refusal.
	 *
	 * @spec openspec/changes/archive/2026-12-07-cosign-waits-on-the-case/specs/portal-form-identity/spec.md
	 */
	private function onTheCase(string $portal, array $claim, string $answer): JSONResponse {
		$signedIn = $this->signedIn(portal: $portal);
		if ($signedIn instanceof JSONResponse) {
			return $signedIn;
		}

		if ($claim['case'] === '') {
			return self::refusal(reason: 'unknown');
		}

		if ($answer === '') {
			$read = $this->flow->onCase(subject: $signedIn['subject'], claim: $claim, answer: '');
			if ($read['ok'] === false) {
				return self::refusal(reason: $read['reason']);
			}

			return new JSONResponse(['submission' => $read['submission']]);
		}

		$state = self::REFUSED;
		if ($answer === 'sign') {
			$state = self::SIGNED;
		}

		return $this->answered(result: $this->flow->onCase(subject: $signedIn['subject'], claim: $claim, answer: $answer), state: $state);
	}//end onTheCase()

	/**
	 * The portal and a co-signer signed in at the needed level.
	 *
	 * @param string $portal The portal's slug.
	 *
	 * @return array{site: array<string, mixed>, subject: array<string, mixed>, subjectRef: string, trust: string}|JSONResponse
	 */
	private function signedIn(string $portal): array|JSONResponse {
		$slug = null;
		if ($portal !== '') {
			$slug = $portal;
		}

		$site = $this->portals->resolve(request: $this->request, portalSlug: $slug);
		if ($site === null) {
			return new JSONResponse(['error' => 'portal_not_found'], Http::STATUS_NOT_FOUND);
		}

		$subject = $this->session->resolveFromBearer($this->request->getHeader('Authorization'));
		$trust   = (new SessionTrust())->normaliseTrust(trust: ($subject['trust'] ?? ''));
		if ($subject === null || (new SessionTrust())->trustSatisfies(subjectTrust: $trust, minTrust: self::MIN_TRUST) === false) {
			return new JSONResponse(['error' => 'sign_in_required', 'minTrust' => self::MIN_TRUST], Http::STATUS_UNAUTHORIZED);
		}

		return ['site' => $site, 'subject' => $subject, 'subjectRef' => (string)($subject['subjectRef'] ?? ''), 'trust' => $trust];
	}//end signedIn()

	/**
	 * The answer to a sign or refuse.
	 *
	 * @param array{ok: bool, reason: string, reference: string} $result What the core answered.
	 * @param string                                             $state  The state it reached.
	 *
	 * @return JSONResponse
	 */
	private function answered(array $result, string $state): JSONResponse {
		if ($result['ok'] === false) {
			return self::refusal(reason: $result['reason']);
		}

		return new JSONResponse(['state' => $state, 'reference' => $result['reference']]);
	}//end answered()

	/**
	 * A refusal with its reason and the status that fits it.
	 *
	 * @param string $reason The core's reason.
	 *
	 * @return JSONResponse
	 */
	private static function refusal(string $reason): JSONResponse {
		return new JSONResponse(
			['error' => str_replace('-', '_', $reason)],
			(self::STATUS[$reason] ?? Http::STATUS_SERVICE_UNAVAILABLE)
		);
	}//end refusal()
}//end class
