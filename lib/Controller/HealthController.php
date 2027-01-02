<?php

/**
 * Portaliq Health Controller
 *
 * Public health check endpoint (ADR-006).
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
 * @version GIT: <git-id>
 *
 * @link https://conduction.nl
 *
 * @spec openspec/specs/observability/spec.md#REQ-OBS-002
 *   (Illustrative stub per ADR-006 — every app MUST expose `GET /api/health`
 *   returning JSON, publicly accessible. Health check MUST verify OpenRegister
 *   connectivity for apps that depend on it.
 *
 *   Point @spec at the canonical spec under `openspec/specs/`, never at
 *   `openspec/changes/<name>/` — see ConductionNL/.github#228.)
 */

declare(strict_types=1);

namespace OCA\Portaliq\Controller;

use OCA\Portaliq\Kernel\AppIdentity;
use OCA\Portaliq\Kernel\Contracts\SettingsServiceInterface;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\AnonRateLimit;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;
use Psr\Log\LoggerInterface;

/**
 * Public health check endpoint (ADR-006).
 *
 * Verifies OpenRegister connectivity. Returns 200 when healthy, 503 otherwise.
 * Public (`@PublicPage` + `@NoCSRFRequired`) so external probes (Prometheus
 * blackbox exporter, K8s liveness/readiness) can poll without auth.
 */
class HealthController extends Controller {
	/**
	 * Constructor.
	 *
	 * @param IRequest $request The request object
	 * @param SettingsServiceInterface $settingsService For OpenRegister availability check
	 * @param LoggerInterface $logger The logger
	 *
	 * @return void
	 *
	 * @spec openspec/specs/observability/spec.md#REQ-OBS-002
	 */
	public function __construct(
		IRequest $request,
		private SettingsServiceInterface $settingsService,
		private LoggerInterface $logger,
	) {
		parent::__construct(appName: AppIdentity::APP_ID, request: $request);
	}//end __construct()

	/**
	 * Health check JSON. Public endpoint.
	 *
	 * The rate limit is deliberately generous: monitoring polls this on a
	 * short interval, and a ceiling that trips on a normal probe cadence turns
	 * the health check into the outage it was meant to detect.
	 *
	 * (Folded into this docblock rather than left as a `//` comment above the
	 * attribute — phpcs reads the last comment before a declaration as its
	 * function comment, so a `//` there is an ERROR, and moving it above the
	 * docblock does not help either.)
	 *
	 * @PublicPage
	 * @NoCSRFRequired
	 *
	 * @return JSONResponse
	 *
	 * @spec openspec/specs/observability/spec.md#REQ-OBS-002
	 */
	#[AnonRateLimit(limit: 240, period: 60)]
	public function index(): JSONResponse {
		try {
			return $this->report(openRegister: $this->settingsService->isOpenRegisterAvailable());
		} catch (\Throwable $e) {
			$this->logger->error('Portaliq: health check failed', ['exception' => $e]);
			return new JSONResponse(
				['status' => 'error', 'message' => 'Health check failed'],
				Http::STATUS_INTERNAL_SERVER_ERROR
			);
		}//end try
	}//end index()

	/**
	 * The health report for whether OpenRegister is available: ok (200) or degraded (503).
	 *
	 * @param bool $openRegister Whether OpenRegister is available.
	 *
	 * @return JSONResponse
	 */
	private function report(bool $openRegister): JSONResponse {
		$healthy = ($openRegister === true);
		$body    = ['status' => 'degraded', 'app' => AppIdentity::APP_ID, 'version' => '0.1.0', 'dependencies' => ['openregister' => $openRegister]];
		if ($healthy === true) {
			$body['status'] = 'ok';
		}

		return new JSONResponse($body, ($healthy === true) ? Http::STATUS_OK : Http::STATUS_SERVICE_UNAVAILABLE);
	}//end report()
}//end class
