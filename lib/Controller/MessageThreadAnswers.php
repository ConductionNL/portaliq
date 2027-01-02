<?php

/**
 * Portaliq Message Thread Answers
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
 * @spec exclude Shared answers of the message controllers; the @spec of each route covers what it does.
 */

declare(strict_types=1);

namespace OCA\Portaliq\Controller;

use OCP\AppFramework\Http;
use OCP\AppFramework\Http\JSONResponse;

/**
 * The answers the guardian and staff message controllers share.
 *
 * @spec exclude Shared answers of the message controllers; the @spec of each route covers what it does.
 */
trait MessageThreadAnswers {
	/**
	 * The answer to creating a thread: its id, or 403 when it was refused.
	 *
	 * @param string|null $id The new thread's id, or null when it was refused.
	 *
	 * @return JSONResponse
	 */
	private function createdThread(?string $id): JSONResponse {
		if ($id === null) {
			return new JSONResponse(['error' => 'forbidden'], Http::STATUS_FORBIDDEN);
		}

		return new JSONResponse(['id' => $id]);
	}//end createdThread()

	/**
	 * The answer to a write on one thread: 204 when it was done, 404 when the thread is not the caller's.
	 *
	 * @param bool $done Whether the messaging service did it.
	 *
	 * @return JSONResponse
	 */
	private function doneOrNotFound(bool $done): JSONResponse {
		if ($done === false) {
			return new JSONResponse(['error' => 'not_found'], Http::STATUS_NOT_FOUND);
		}

		return new JSONResponse([], Http::STATUS_NO_CONTENT);
	}//end doneOrNotFound()
}//end trait
