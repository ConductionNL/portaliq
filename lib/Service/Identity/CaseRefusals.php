<?php

/**
 * Portaliq Case Refusals
 *
 * The refusals a citizen case write answers with: a closed window or document
 * set, a field the portal may not change, a save that failed, a case that is
 * not the caller's. Split out of the case controller (phpmd class size).
 *
 * @category Service
 * @package  OCA\Portaliq\Service\Identity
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
 * @spec openspec/specs/portal-visibility-and-the-party-tree/spec.md
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Identity;

use OCP\AppFramework\Http;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IL10N;
use Psr\Log\LoggerInterface;

/**
 * Builds the refusal responses of the citizen case writes.
 *
 * @spec openspec/specs/portal-visibility-and-the-party-tree/spec.md
 */
class CaseRefusals {

	/**
	 * Constructor.
	 *
	 * @param IL10N           $l10n   The translator.
	 * @param LoggerInterface $logger Logs a save that failed.
	 */
	public function __construct(
		private readonly IL10N $l10n,
		private readonly LoggerInterface $logger,
	) {
	}//end __construct()

	/**
	 * A refusal answer: a message for the person and a stable slug.
	 *
	 * @param string $message The message shown to the person.
	 * @param string $slug    The stable error slug.
	 * @param int    $status  The HTTP status.
	 *
	 * @return JSONResponse
	 *
	 * @spec openspec/specs/portal-visibility-and-the-party-tree/spec.md
	 */
	public static function refuse(string $message, string $slug, int $status): JSONResponse {
		return new JSONResponse(['message' => $message, 'error' => $slug], $status);
	}//end refuse()

	/**
	 * The 409 when the amendment window is closed, else null.
	 *
	 * @param array<string, mixed> $set The writable set of the case.
	 *
	 * @return JSONResponse|null
	 *
	 * @spec openspec/specs/portal-visibility-and-the-party-tree/spec.md
	 */
	public function amendmentWindow(array $set): ?JSONResponse {
		if (($set['window']['open'] ?? false) === true) {
			return null;
		}

		return self::refuse(
			message: (string)($set['window']['reason'] ?? ''),
			slug: 'amendment-window-closed',
			status: Http::STATUS_CONFLICT
		);
	}//end amendmentWindow()

	/**
	 * The 409 when adding documents is closed, else null.
	 *
	 * @param array<string, mixed> $set The writable set of the case.
	 *
	 * @return JSONResponse|null
	 *
	 * @spec openspec/specs/portal-visibility-and-the-party-tree/spec.md
	 */
	public function documentsClosed(array $set): ?JSONResponse {
		if (($set['documents']['open'] ?? false) === true) {
			return null;
		}

		return self::refuse(
			message: (string)($set['documents']['reason'] ?? ''),
			slug: 'documents-closed',
			status: Http::STATUS_CONFLICT
		);
	}//end documentsClosed()

	/**
	 * The 422 for a field the portal may not change.
	 *
	 * @param array<string, mixed> $set   The writable set of the case.
	 * @param string               $field The field the caller tried to change.
	 *
	 * @return JSONResponse
	 *
	 * @spec openspec/specs/portal-visibility-and-the-party-tree/spec.md
	 */
	public function fieldNotWritable(array $set, string $field): JSONResponse {
		$reason = (string)($set['fields'][$field]['reason'] ?? '');
		if ($reason === '') {
			$reason = $this->l10n->t('This answer cannot be changed from the portal.');
		}

		return self::refuse(message: $reason, slug: 'field-not-writable', status: Http::STATUS_UNPROCESSABLE_ENTITY);
	}//end fieldNotWritable()

	/**
	 * The 500 for an amendment that could not be saved; the cause is logged.
	 *
	 * @param \Throwable $error What failed.
	 *
	 * @return JSONResponse
	 *
	 * @spec openspec/specs/portal-visibility-and-the-party-tree/spec.md
	 */
	public function amendmentNotSaved(\Throwable $error): JSONResponse {
		$this->logger->error('Citizen amendment failed: ' . $error->getMessage(), ['exception' => $error]);
		return self::refuse(
			message: $this->l10n->t('The change could not be saved. Please try again.'),
			slug: 'amendment-not-saved',
			status: Http::STATUS_INTERNAL_SERVER_ERROR
		);
	}//end amendmentNotSaved()

	/**
	 * The 500 for a withdrawal that could not be saved; the cause is logged.
	 *
	 * @param \Throwable $error What failed.
	 *
	 * @return JSONResponse
	 *
	 * @spec openspec/specs/portal-visibility-and-the-party-tree/spec.md
	 */
	public function withdrawalNotSaved(\Throwable $error): JSONResponse {
		$this->logger->error('Citizen withdrawal failed: ' . $error->getMessage(), ['exception' => $error]);
		return self::refuse(
			message: $this->l10n->t('The request could not be withdrawn. Please try again.'),
			slug: 'withdrawal-not-saved',
			status: Http::STATUS_INTERNAL_SERVER_ERROR
		);
	}//end withdrawalNotSaved()

	/**
	 * The 403 for a case that is not the caller's.
	 *
	 * @return JSONResponse
	 *
	 * @spec openspec/specs/portal-visibility-and-the-party-tree/spec.md
	 */
	public function caseNotYours(): JSONResponse {
		return self::refuse(
			message: $this->l10n->t('This case is not yours.'),
			slug: 'case-not-yours',
			status: Http::STATUS_FORBIDDEN
		);
	}//end caseNotYours()
}//end class
