<?php

/**
 * Activity Controller (staff)
 *
 * Staff raise the contribution for an activity's confirmed places through
 * shillinq (activity-offer-contract-fix). Requires a Nextcloud session, the
 * same posture as `EventController` and `NewsController`. Creating, opening,
 * closing and supervising an activity, its roster and attendance moved to
 * learniq's staff side (decision 286; activity-staff-side-lives-in-learniq).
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

use OCA\Portaliq\Kernel\AppIdentity;
use OCA\Portaliq\Kernel\Contracts\ActionAuthServiceInterface;
use OCA\Portaliq\Kernel\Contracts\ActivityContributionServiceInterface;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;
use OCP\IUserSession;

/**
 * Contribution raise for activities, the one staff call portaliq keeps.
 *
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-staff-must-be-able-to-raise-the-contribution-for-an-activitys-confirmed-places-and-portaliq-must-write-the-reference
 * @spec openspec/changes/archive/2026-11-29-activity-staff-side-lives-in-learniq/tasks.md
 */
class ActivityController extends Controller {
	use StaffActionGuard;

	/**
	 * The ADR-023 action the contribution raise is gated by.
	 */
	public const ACTION = 'portal.manage-activity';

	/**
	 * HTTP status per contribution raise refusal (activity-offer-contract-fix).
	 */
	private const CONTRIBUTION_STATUS = [
		ActivityContributionServiceInterface::REASON_NOT_FOUND => Http::STATUS_NOT_FOUND,
		ActivityContributionServiceInterface::REASON_NOT_REQUESTED => Http::STATUS_UNPROCESSABLE_ENTITY,
		ActivityContributionServiceInterface::REASON_UNAVAILABLE => Http::STATUS_BAD_GATEWAY,
		ActivityContributionServiceInterface::ERROR_INVALID => Http::STATUS_BAD_REQUEST,
		ActivityContributionServiceInterface::ERROR_FORBIDDEN => Http::STATUS_FORBIDDEN,
		ActivityContributionServiceInterface::ERROR_SHILLINQ_UNAVAILABLE => Http::STATUS_SERVICE_UNAVAILABLE,
		ActivityContributionServiceInterface::ERROR_FAILED => Http::STATUS_BAD_GATEWAY,
	];

	/**
	 * Constructor.
	 *
	 * @param IRequest $request The request.
	 * @param IUserSession $userSession Confirms a Nextcloud user reached this endpoint.
	 * @param ActivityContributionServiceInterface $contributions Raises the contribution per confirmed
	 *                                                   place through shillinq (activity-offer-contract-fix).
	 * @param ActionAuthServiceInterface $actionAuth Decides whether this staff user may manage activities (ADR-023).
	 */
	public function __construct(
		IRequest $request,
		private readonly IUserSession $userSession,
		private readonly ActivityContributionServiceInterface $contributions,
		private readonly ActionAuthServiceInterface $actionAuth,
	) {
		parent::__construct(appName: AppIdentity::APP_ID, request: $request);
	}//end __construct()

	/**
	 * Raise the activity's contribution for every confirmed place that has no
	 * payment request yet, and write each returned reference into its sign-up.
	 * The body carries `amount`, `voluntary` and `administrationId`, and may
	 * carry `description`, `invoiceDate`, `dueDate`, `revenueAccount`,
	 * `language` and `currency`. Portaliq keeps none of it; shillinq holds the
	 * amount and checks its own `payment.request` action for this user.
	 *
	 * @param string $id The activity id or slug.
	 *
	 * @return JSONResponse `{raised, skipped, failed, results}`, or 400 / 403 / 404 / 422 / 502 / 503.
	 *
	 * @spec openspec/specs/portaliq-cms/spec.md#requirement-staff-must-be-able-to-raise-the-contribution-for-an-activitys-confirmed-places-and-portaliq-must-write-the-reference
	 */
	#[NoAdminRequired]
	public function contributions(string $id): JSONResponse {
		$this->requireAuthenticatedStaff();

		$result = $this->contributions->raise(activityId: $id, params: $this->request->getParams());
		if (isset($result['error']) === true) {
			return new JSONResponse(['error' => $result['error']], (self::CONTRIBUTION_STATUS[$result['error']] ?? Http::STATUS_BAD_GATEWAY));
		}

		return new JSONResponse($result);
	}//end contributions()
}//end class
