<?php

/**
 * Portaliq Bearer Subject Access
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

use OCP\AppFramework\Http\JSONResponse;

/**
 * The signed-in subject behind the bearer, and the 401 answer when there is none.
 *
 * The using controller provides `$session` (BearerSessionResolverInterface) and `$request`.
 *
 * @spec exclude Shared sign-in helper of the controllers; the @spec of each route covers what it answers.
 */
trait BearerSubjectAccess {
	/**
	 * The subject behind the bearer, or null.
	 *
	 * @return array<string, mixed>|null
	 */
	private function subject(): ?array {
		return (new SignedInSubject())->resolve(session: $this->session, request: $this->request);
	}//end subject()

	/**
	 * The 401 answer.
	 *
	 * @return JSONResponse
	 */
	private function unauthenticated(): JSONResponse {
		return (new SignedInSubject())->unauthenticated();
	}//end unauthenticated()
}//end trait
