<?php

/**
 * Portaliq Portal Journey Run Controller
 *
 * The portal-session proxy of OpenRegister's journey-run API, so a portal page
 * can mount nextcloud-vue's CnJourney for a published journey: the journey
 * itself, and its run's answer, save and resume, under
 * `/portal/api/journeys/{journeyId}`. The resident is not a Nextcloud user;
 * the subject is read from the portal bearer here and nowhere else, and the
 * run is that subject's.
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
 * @spec openspec/specs/portal-intake-payment/spec.md#requirement-a-portal-page-runs-a-published-journey-through-a-portal-session-proxy-req-ips-009
 */

declare(strict_types=1);

namespace OCA\Portaliq\Controller;

use OCA\Portaliq\Kernel\AppIdentity;
use OCA\Portaliq\Kernel\Contracts\PortalJourneyRunsInterface;
use OCA\Portaliq\Kernel\Contracts\PortalSessionServiceInterface;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\Attribute\AnonRateLimit;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\Attribute\PublicPage;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;

/**
 * The four journey routes of the portal. Without a portal session every one
 * answers 401 and reaches nothing.
 *
 * @spec openspec/specs/portal-intake-payment/spec.md#requirement-a-portal-page-runs-a-published-journey-through-a-portal-session-proxy-req-ips-009
 */
class PortalJourneyRunController extends Controller {

	/**
	 * Constructor.
	 *
	 * @param IRequest                      $request The request.
	 * @param PortalSessionServiceInterface $session Resolves the signed-in subject from the bearer.
	 * @param PortalJourneyRunsInterface    $runs    Runs the journey as that subject.
	 */
	public function __construct(
		IRequest $request,
		private readonly PortalSessionServiceInterface $session,
		private readonly PortalJourneyRunsInterface $runs,
	) {
		parent::__construct(appName: AppIdentity::APP_ID, request: $request);
	}//end __construct()

	/**
	 * The published journey, as CnJourney renders it.
	 *
	 * @param string $journeyId The journey object's uuid.
	 *
	 * @return JSONResponse `{journey}`; 401 without a session; OpenRegister's 401, 403 or 404; 503.
	 *
	 * @spec openspec/specs/portal-intake-payment/spec.md#requirement-a-portal-page-runs-a-published-journey-through-a-portal-session-proxy-req-ips-009
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 30, period: 60)]
	public function journey(string $journeyId): JSONResponse {
		return self::answered(outcome: $this->runs->journey(journeyId: $journeyId, subjectRef: $this->subjectRef()));
	}//end journey()

	/**
	 * Answer a step: `{ step, answers, _draft? }`; a writing step commits its writes, all or none.
	 *
	 * @param string $journeyId The journey object's uuid.
	 *
	 * @return JSONResponse `{journey, step, next, fields, committed}`; 401 without a session; OpenRegister's refusal; 503.
	 *
	 * @spec openspec/specs/portal-intake-payment/spec.md#requirement-a-portal-page-runs-a-published-journey-through-a-portal-session-proxy-req-ips-009
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 20, period: 60)]
	public function answer(string $journeyId): JSONResponse {
		$key = self::nullWhenBlank(value: $this->request->getHeader('Idempotency-Key'));

		return self::answered(
			outcome: $this->runs->answer(
				run: ['journeyId' => $journeyId, 'subjectRef' => $this->subjectRef(), 'draftId' => $this->draftParam()],
				step: ['stepId' => $this->stringParam(name: 'step'), 'answers' => $this->answersParam(), 'idempotencyKey' => $key]
			)
		);
	}//end answer()

	/**
	 * Save the run part-way: `{ step, answers, _draft? }`, kept as the subject's draft.
	 *
	 * @param string $journeyId The journey object's uuid.
	 *
	 * @return JSONResponse `{id, status}`; 401 without a session; OpenRegister's refusal; 503.
	 *
	 * @spec openspec/specs/portal-intake-payment/spec.md#requirement-a-portal-page-runs-a-published-journey-through-a-portal-session-proxy-req-ips-009
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 30, period: 60)]
	public function save(string $journeyId): JSONResponse {
		return self::answered(
			outcome: $this->runs->save(
				journeyId: $journeyId,
				subjectRef: $this->subjectRef(),
				stepId: $this->stringParam(name: 'step'),
				answers: $this->answersParam(),
				draftId: $this->draftParam()
			)
		);
	}//end save()

	/**
	 * Resume one of the subject's own saved runs: `?run=<id>` optional.
	 *
	 * @param string $journeyId The journey object's uuid.
	 *
	 * @return JSONResponse `{journey, run, step, fields, answers, updatedAt}`; 401 without a session; 404 for every other run; 503.
	 *
	 * @spec openspec/specs/portal-intake-payment/spec.md#requirement-a-portal-page-runs-a-published-journey-through-a-portal-session-proxy-req-ips-009
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 30, period: 60)]
	public function resume(string $journeyId): JSONResponse {
		$runId = self::nullWhenBlank(value: $this->stringParam(name: 'run'));

		return self::answered(outcome: $this->runs->resume(journeyId: $journeyId, subjectRef: $this->subjectRef(), runId: $runId));
	}//end resume()

	/**
	 * A trimmed value, or null when it is blank.
	 *
	 * @param string $value The raw value.
	 *
	 * @return string|null
	 */
	private static function nullWhenBlank(string $value): ?string {
		$trimmed = trim($value);
		if ($trimmed === '') {
			return null;
		}

		return $trimmed;
	}//end nullWhenBlank()

	/**
	 * The service's outcome as a response.
	 *
	 * @param array{status: int, body: array<string, mixed>} $outcome The outcome.
	 *
	 * @return JSONResponse
	 */
	private static function answered(array $outcome): JSONResponse {
		return new JSONResponse($outcome['body'], $outcome['status']);
	}//end answered()

	/**
	 * The signed-in subject's reference from the bearer, or ''.
	 *
	 * @return string
	 */
	private function subjectRef(): string {
		$subject = $this->session->resolveFromBearer($this->request->getHeader('Authorization'));

		return (string)($subject['subjectRef'] ?? '');
	}//end subjectRef()

	/**
	 * A string parameter, or '' when absent or not a string.
	 *
	 * @param string $name The parameter.
	 *
	 * @return string
	 */
	private function stringParam(string $name): string {
		$value = $this->request->getParam($name, '');
		if (is_string($value) === false) {
			return '';
		}

		return $value;
	}//end stringParam()

	/**
	 * The run's draft the request names (`_draft`), or null.
	 *
	 * @return string|null
	 */
	private function draftParam(): ?string {
		$draft = trim($this->stringParam(name: '_draft'));
		if ($draft === '') {
			return null;
		}

		return $draft;
	}//end draftParam()

	/**
	 * The answers, keyed by field name; empty when absent or not an object.
	 *
	 * @return array<string, mixed>
	 */
	private function answersParam(): array {
		$answers = $this->request->getParam('answers', []);
		if (is_array($answers) === false) {
			return [];
		}

		return $answers;
	}//end answersParam()
}//end class
