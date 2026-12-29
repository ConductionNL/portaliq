<?php

/**
 * Portaliq Portal Display Scheme Controller
 *
 * Reads and changes the display scheme the bearer chose for the portal:
 * light, dark or following their device. The account is always the
 * bearer's own; nothing takes an account identifier from the request.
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
 * @spec openspec/changes/portal-display-scheme/specs/portal-profile/spec.md#requirement-you-choose-light-dark-or-your-devices-scheme-req-ipp-009
 */

declare(strict_types=1);

namespace OCA\Portaliq\Controller;

use OCA\Portaliq\Auth\PortalProtected;
use OCA\Portaliq\Kernel\AppIdentity;
use OCA\Portaliq\Kernel\Contracts\BearerSessionResolverInterface;
use OCA\Portaliq\Service\Identity\OwnDisplayScheme;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\AnonRateLimit;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\Attribute\PublicPage;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;

/**
 * The bearer's own display scheme.
 *
 * @spec openspec/changes/portal-display-scheme/specs/portal-profile/spec.md#requirement-you-choose-light-dark-or-your-devices-scheme-req-ipp-009
 */
class PortalDisplaySchemeController extends Controller implements PortalProtected {

	/**
	 * Constructor.
	 *
	 * @param IRequest                       $request The request.
	 * @param OwnDisplayScheme               $schemes The person's stored display scheme.
	 * @param BearerSessionResolverInterface $session Resolves the subject from the bearer.
	 */
	public function __construct(
		IRequest $request,
		private readonly OwnDisplayScheme $schemes,
		private readonly BearerSessionResolverInterface $session,
	) {
		parent::__construct(appName: AppIdentity::APP_ID, request: $request);
	}//end __construct()

	/**
	 * The bearer's own display scheme.
	 *
	 * @return JSONResponse `{displayScheme}`, 401 without a session, 404 without an account.
	 *
	 * @spec openspec/changes/portal-display-scheme/specs/portal-profile/spec.md#requirement-you-choose-light-dark-or-your-devices-scheme-req-ipp-009
	 */
	#[PublicPage]
	#[AnonRateLimit(limit: 60, period: 60)]
	#[NoCSRFRequired]
	public function show(): JSONResponse {
		$subjectRef = $this->subjectRef();
		if ($subjectRef === null) {
			return new JSONResponse(['authenticated' => false], Http::STATUS_UNAUTHORIZED);
		}

		$scheme = $this->schemes->read(subjectRef: $subjectRef);
		if ($scheme === null) {
			return new JSONResponse(['error' => 'not_found'], Http::STATUS_NOT_FOUND);
		}

		return new JSONResponse(['displayScheme' => $scheme]);
	}//end show()

	/**
	 * Change the bearer's own display scheme.
	 *
	 * @param string $displayScheme The chosen scheme: device, light or dark.
	 *
	 * @return JSONResponse `{displayScheme}`, 401 without a session, 400 when refused.
	 *
	 * @spec openspec/changes/portal-display-scheme/specs/portal-profile/spec.md#requirement-you-choose-light-dark-or-your-devices-scheme-req-ipp-009
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 20, period: 60)]
	public function update(string $displayScheme = ''): JSONResponse {
		$subjectRef = $this->subjectRef();
		if ($subjectRef === null) {
			return new JSONResponse(['authenticated' => false], Http::STATUS_UNAUTHORIZED);
		}

		$saved = $this->schemes->choose(subjectRef: $subjectRef, scheme: $displayScheme);
		if ($saved === null) {
			return new JSONResponse(['error' => 'refused'], Http::STATUS_BAD_REQUEST);
		}

		return new JSONResponse(['displayScheme' => $saved]);
	}//end update()

	/**
	 * The bearer's subjectRef, or null without a session.
	 *
	 * @return string|null
	 */
	private function subjectRef(): ?string {
		$subject = $this->session->resolveFromBearer($this->request->getHeader('Authorization'));
		if ($subject === null) {
			return null;
		}

		return (string)($subject['subjectRef'] ?? '');
	}//end subjectRef()
}//end class
