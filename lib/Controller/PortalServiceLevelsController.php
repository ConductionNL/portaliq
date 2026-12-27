<?php

/**
 * PortalServiceLevelsController
 *
 * Serves one organisation's month against the service levels of its
 * agreement (board conduction/PtTickets "De maand tegen de afspraken"). The
 * record is proven to be the caller's through the same scoped read as a
 * timeline, so a foreign or absent id is one 404 and the contributing app's
 * provider is never asked (client-support-contract REQ-CSP-004).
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
 * @spec openspec/changes/client-support-contract/specs/portal-contribution-contract/spec.md
 */

declare(strict_types=1);

namespace OCA\Portaliq\Controller;

use OCA\Portaliq\Auth\PortalProtected;
use OCA\Portaliq\Contribution\ServiceLevelsProviderMethod;
use OCA\Portaliq\Kernel\Contracts\PortalTimelineReaderInterface;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\AnonRateLimit;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\Attribute\PublicPage;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;

/**
 * Serves one record's service levels to the organisation it is about.
 *
 * @spec openspec/changes/client-support-contract/specs/portal-contribution-contract/spec.md#requirement-one-records-service-levels-are-served-to-its-organisation
 */
class PortalServiceLevelsController extends Controller implements PortalProtected {

	/**
	 * The app this controller belongs to.
	 *
	 * @var string
	 */
	private const APP_ID = 'portaliq';

	/**
	 * Constructor.
	 *
	 * @param IRequest                      $request   The request.
	 * @param ProvenTimelineObject          $proof     Proves the record is the subject's before any provider is asked.
	 * @param PortalTimelineReaderInterface $providers Calls the declared provider method.
	 */
	public function __construct(
		IRequest $request,
		private readonly ProvenTimelineObject $proof,
		private readonly PortalTimelineReaderInterface $providers,
	) {
		parent::__construct(appName: self::APP_ID, request: $request);
	}//end __construct()

	/**
	 * The month against the targets for one record the subject may read: what
	 * its app's `serviceLevels` provider answers, held to
	 * `{kind, label, month, target, average, measured, margin}`. The register
	 * and schema come from the route, as for the timeline.
	 *
	 * @param string $id The record id (never trusted; ownership proven first).
	 *
	 * @return JSONResponse `{label, serviceLevels}`, or 401 / 403 / 404 / 502.
	 *
	 * @spec openspec/changes/client-support-contract/specs/portal-contribution-contract/spec.md#requirement-one-records-service-levels-are-served-to-its-organisation
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 60, period: 60)]
	public function show(string $id): JSONResponse {
		$target = [
			'register' => (string)$this->request->getParam('register', ''),
			'schema'   => (string)$this->request->getParam('schema', ''),
			'id'       => $id,
			'key'      => ServiceLevelsProviderMethod::KEY,
		];
		$proven = $this->proof->prove(request: $this->request, target: $target);
		if ($proven instanceof JSONResponse) {
			return $proven;
		}

		return $this->answer(proven: $proven, id: $id);
	}//end show()

	/**
	 * The provider's rows under the declared label, or a 502 when they could not be read.
	 *
	 * @param array{app: string, declared: array<string, mixed>} $proven The proven app and declaration.
	 * @param string                                             $id     The record id.
	 *
	 * @return JSONResponse
	 *
	 * @spec openspec/changes/client-support-contract/specs/portal-contribution-contract/spec.md#requirement-one-records-service-levels-are-served-to-its-organisation
	 */
	private function answer(array $proven, string $id): JSONResponse {
		$entries = $this->providers->entries(appId: $proven['app'], method: (string)$proven['declared']['provider'], id: $id);
		if ($entries === null) {
			// Figures that could not be read are not a month without tickets.
			return new JSONResponse(['error' => 'service_levels_unavailable'], Http::STATUS_BAD_GATEWAY);
		}

		$rows = (new ServiceLevelsProviderMethod())->rows(entries: $entries);

		return new JSONResponse(['label' => (string)($proven['declared']['label'] ?? ''), 'serviceLevels' => $rows]);
	}//end answer()
}//end class
