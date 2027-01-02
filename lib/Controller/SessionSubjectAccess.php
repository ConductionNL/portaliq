<?php

/**
 * Portaliq Session Subject Access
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
 * @spec exclude Shared sign-in helper of the controllers; the @spec of each route covers what it answers.
 */

declare(strict_types=1);

namespace OCA\Portaliq\Controller;

use OCP\AppFramework\Http;
use OCP\AppFramework\Http\JSONResponse;

/**
 * The subject behind the bearer session, and the 401 answer when there is none.
 *
 * The using controller provides `$session` (BearerSessionResolverInterface) and `$request`.
 *
 * @spec exclude Shared sign-in helper of the controllers; the @spec of each route covers what it answers.
 */
trait SessionSubjectAccess {
	/**
	 * The subject behind the bearer, or null.
	 *
	 * @return array<string, mixed>|null
	 */
	private function subject(): ?array {
		return $this->session->resolveFromBearer($this->request->getHeader('Authorization'));
	}//end subject()

	/**
	 * The 401 answer of a request without a signed-in subject.
	 *
	 * @return JSONResponse
	 */
	private function unauthorized(): JSONResponse {
		return new JSONResponse(['error' => 'unauthorized'], Http::STATUS_UNAUTHORIZED);
	}//end unauthorized()

	/**
	 * The 401 answer of a session route that reports whether the caller is signed in.
	 *
	 * @return JSONResponse
	 */
	private function notAuthenticated(): JSONResponse {
		return new JSONResponse(['authenticated' => false], Http::STATUS_UNAUTHORIZED);
	}//end notAuthenticated()
}//end trait
