<?php

/**
 * Portaliq Refuses Handler Reply
 *
 * The two steps a handler's reply on a report thread takes before it counts:
 * the refusals that come before anything lands, and the write itself.
 *
 * @category Controller
 * @package  OCA\Portaliq\Controller
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2027 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * SPDX-FileCopyrightText: 2027 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @link https://conduction.nl
 *
 * @spec openspec/specs/report-without-an-account/spec.md
 */

declare(strict_types=1);

namespace OCA\Portaliq\Controller;

use OCP\AppFramework\Http;
use OCP\AppFramework\Http\JSONResponse;

/**
 * For a controller that holds the report thread service as `$threads`.
 */
trait RefusesHandlerReply {

	/**
	 * Why a handler's reply cannot be written, before anything lands.
	 *
	 * @param array<string, mixed>|null $report         The report the user may handle, or null.
	 * @param bool                      $hiddenFeedback Whether the reply is feedback the reporter cannot read.
	 *
	 * @return JSONResponse|null The refusal, or null when the reply may be written.
	 */
	private function replyRefusal(?array $report, bool $hiddenFeedback): ?JSONResponse {
		if ($report === null) {
			return new JSONResponse(['error' => 'report_not_found'], Http::STATUS_NOT_FOUND);
		}

		// Feedback the reporter cannot read meets no term: refused before
		// anything lands, so the handler can correct the choice.
		if ($hiddenFeedback === true) {
			return new JSONResponse(['error' => 'feedback_must_be_visible'], Http::STATUS_BAD_REQUEST);
		}

		return null;
	}//end replyRefusal()

	/**
	 * Write the handler's reply on the thread.
	 *
	 * A note is internal unless the handler says otherwise. On this surface the
	 * safe default is the one that does not reach the reporter.
	 *
	 * @param string                                                            $id    The report.
	 * @param array{body: string, visibleToReporter: bool, authorName: string} $reply What to write.
	 *
	 * @return JSONResponse|null The refusal, or null when it was written.
	 */
	private function writeReply(string $id, array $reply): ?JSONResponse {
		$written = $this->threads->write(
			reportId: $id,
			author: 'handler',
			body: $reply['body'],
			visibleToReporter: $reply['visibleToReporter'],
			authorName: $reply['authorName']
		);
		if ($written === false) {
			return new JSONResponse(['error' => 'not_written'], Http::STATUS_BAD_REQUEST);
		}

		return null;
	}//end writeReply()
}//end trait
