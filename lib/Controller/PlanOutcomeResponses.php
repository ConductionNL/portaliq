<?php

/**
 * Portaliq Plan Outcome Responses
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
 * @spec exclude Shared response helper of the plan and action controllers; the @spec of each route covers what it answers.
 */

declare(strict_types=1);

namespace OCA\Portaliq\Controller;

use OCA\Portaliq\Kernel\Contracts\PortalPlanServiceInterface;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\JSONResponse;

/**
 * The answers of a controller that turns PortalPlanService outcomes into HTTP.
 *
 * @spec exclude Shared response helper of the plan and action controllers; the @spec of each route covers what it answers.
 */
trait PlanOutcomeResponses {
	/**
	 * The answer for a service outcome.
	 *
	 * @param string $result One of the PortalPlanService outcomes.
	 *
	 * @return JSONResponse
	 */
	private function answer(string $result): JSONResponse {
		return (new PlanOutcomeAnswer())->for(result: $result);
	}//end answer()

	/**
	 * The answer to a create: 201 with the new id, or the refusal's answer.
	 *
	 * @param array{status: string, id?: string} $result What the service returned.
	 *
	 * @return JSONResponse
	 */
	private function created(array $result): JSONResponse {
		if ($result['status'] !== PortalPlanServiceInterface::OK) {
			return $this->answer(result: $result['status']);
		}

		return new JSONResponse(['id' => $result['id']], Http::STATUS_CREATED);
	}//end created()

	/**
	 * The fields of the request that the route allows, nothing else.
	 *
	 * The using controller provides `$request`.
	 *
	 * @param array<int, string> $allowed The field names.
	 *
	 * @return array<string, mixed>
	 */
	private function sent(array $allowed): array {
		return array_intersect_key($this->request->getParams(), array_flip($allowed));
	}//end sent()
}//end trait
