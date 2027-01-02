<?php

/**
 * Activity Guardian Controller
 *
 * The guardian side of term-long activities (extracurricular-activity-offer):
 * read the activities in reach, sign one of their own children up, withdraw.
 * Portal bearer, never a Nextcloud session; the subject comes from the bearer,
 * never from a client parameter.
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
 * @spec openspec/changes/archive/2026-09-28-extracurricular-activity-offer/contract.md
 */

declare(strict_types=1);

namespace OCA\Portaliq\Controller;

use OCA\Portaliq\Auth\PortalProtected;
use OCA\Portaliq\Kernel\AppIdentity;
use OCA\Portaliq\Kernel\Contracts\ActivityFeedReaderInterface;
use OCA\Portaliq\Kernel\Contracts\ActivitySignupServiceInterface;
use OCA\Portaliq\Kernel\Contracts\BearerSessionResolverInterface;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\AnonRateLimit;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\Attribute\PublicPage;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;

/**
 * Guardian read, sign-up and withdraw for activities.
 *
 * @spec openspec/changes/archive/2026-09-28-extracurricular-activity-offer/contract.md
 */
class ActivityGuardianController extends Controller implements PortalProtected {
	/**
	 * HTTP status per sign-up refusal.
	 */
	private const REFUSAL_STATUS = [
		ActivitySignupServiceInterface::REASON_NOT_FOUND => Http::STATUS_NOT_FOUND,
		ActivitySignupServiceInterface::REASON_CLOSED => Http::STATUS_UNPROCESSABLE_ENTITY,
		ActivitySignupServiceInterface::REASON_FULL => Http::STATUS_UNPROCESSABLE_ENTITY,
		ActivitySignupServiceInterface::REASON_DUPLICATE => Http::STATUS_CONFLICT,
		ActivitySignupServiceInterface::REASON_UNAVAILABLE => Http::STATUS_BAD_GATEWAY,
		ActivitySignupServiceInterface::REASON_CONSENT_REQUIRED => Http::STATUS_UNPROCESSABLE_ENTITY,
	];

	/**
	 * Constructor.
	 *
	 * @param IRequest $request The request.
	 * @param BearerSessionResolverInterface $session Resolves the subject from the bearer.
	 * @param ActivityFeedReaderInterface $feedReader The guardian-scoped read.
	 * @param ActivitySignupServiceInterface $signups Sign-up and withdraw.
	 */
	public function __construct(
		IRequest $request,
		private readonly BearerSessionResolverInterface $session,
		private readonly ActivityFeedReaderInterface $feedReader,
		private readonly ActivitySignupServiceInterface $signups,
	) {
		parent::__construct(appName: AppIdentity::APP_ID, request: $request);
	}//end __construct()

	/**
	 * Every activity in the calling guardian's reach, with the places left and
	 * their own children's sign-ups.
	 *
	 * @return JSONResponse
	 *
	 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-guardian-must-be-able-to-sign-up-one-of-their-own-children-with-a-waiting-list-when-full
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 60, period: 60)]
	public function feed(): JSONResponse {
		$subjectRef = $this->subjectRef();
		if ($subjectRef === '') {
			return new JSONResponse(['error' => 'unauthorized'], Http::STATUS_UNAUTHORIZED);
		}

		return new JSONResponse($this->feedReader->feedFor(subjectRef: $subjectRef));
	}//end feed()

	/**
	 * Sign one of the guardian's own children up.
	 *
	 * @param string $id The activity id or slug.
	 * @param string $childRef The child.
	 * @param string $note An optional note for the supervisor.
	 * @param string $acceptedStatement The consent text the guardian agreed to, when the activity needs consent.
	 *
	 * @return JSONResponse `{status, position?}`, or 401 / 404 / 409 / 422 / 502.
	 *
	 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-guardian-must-be-able-to-sign-up-one-of-their-own-children-with-a-waiting-list-when-full
	 * @spec openspec/specs/portaliq-cms/spec.md#requirement-an-activity-must-be-able-to-require-a-guardians-consent-recorded-on-the-sign-up
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 20, period: 60)]
	public function signup(string $id, string $childRef, string $note = '', string $acceptedStatement = ''): JSONResponse {
		$subjectRef = $this->subjectRef();
		if ($subjectRef === '') {
			return new JSONResponse(['error' => 'unauthorized'], Http::STATUS_UNAUTHORIZED);
		}

		$result = $this->signups->signUp(
			subjectRef: $subjectRef,
			signup: ['activityId' => $id, 'childRef' => $childRef, 'note' => $note, 'acceptedStatement' => $acceptedStatement]
		);
		if (isset($result['error']) === true) {
			return new JSONResponse(['error' => $result['error']], self::REFUSAL_STATUS[$result['error']]);
		}

		return new JSONResponse($result);
	}//end signup()

	/**
	 * Withdraw a child's sign-up.
	 *
	 * @param string $id The activity id or slug.
	 * @param string $childRef The child.
	 *
	 * @return JSONResponse 204, or 401 / 404 / 502.
	 *
	 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-freed-place-must-go-to-the-child-who-waited-longest
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 20, period: 60)]
	public function withdraw(string $id, string $childRef): JSONResponse {
		$subjectRef = $this->subjectRef();
		if ($subjectRef === '') {
			return new JSONResponse(['error' => 'unauthorized'], Http::STATUS_UNAUTHORIZED);
		}

		$reason = $this->signups->withdraw(subjectRef: $subjectRef, activityId: $id, childRef: $childRef);
		if ($reason !== null) {
			return new JSONResponse(['error' => $reason], self::REFUSAL_STATUS[$reason]);
		}

		return new JSONResponse([], Http::STATUS_NO_CONTENT);
	}//end withdraw()

	/**
	 * The guardian's subjectRef from the bearer, or '' (fail closed).
	 *
	 * @return string
	 */
	private function subjectRef(): string {
		$subject = $this->session->resolveFromBearer($this->request->getHeader('Authorization'));
		return (string)($subject['subjectRef'] ?? '');
	}//end subjectRef()
}//end class
