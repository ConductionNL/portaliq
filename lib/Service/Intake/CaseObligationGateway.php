<?php

/**
 * Portaliq Case Obligation Gateway
 *
 * The co-sign page of a request that waits on its case reads and answers the
 * case's obligation in the case app, server to server, with the signed-in
 * co-signer's `X-Portal-Subject` assertion and the code from the invitation.
 * The case app decides who may answer; this only carries the call. The
 * address is the portal's configuration (`cosign_obligation_endpoint`), never
 * the browser's.
 *
 * @category Service
 * @package  OCA\Portaliq\Service\Intake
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
 * @spec openspec/changes/archive/2026-12-07-cosign-waits-on-the-case/specs/portal-form-identity/spec.md
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Intake;

use OCA\Portaliq\Kernel\AppIdentity;
use OCA\Portaliq\Kernel\Contracts\PortalActionForwarderInterface;
use OCP\IAppConfig;
use OCP\IL10N;

/**
 * Opens and settles an obligation on a case for the signed-in co-signer.
 *
 * @spec openspec/changes/archive/2026-12-07-cosign-waits-on-the-case/specs/portal-form-identity/spec.md
 */
class CaseObligationGateway {

	/**
	 * The app setting that names the case app's obligation routes.
	 *
	 * @var string
	 */
	public const ENDPOINT_KEY = 'cosign_obligation_endpoint';

	/**
	 * The case app's obligation routes when nothing is configured.
	 *
	 * @var string
	 */
	public const DEFAULT_ENDPOINT = '/index.php/apps/dossiq/api/portal/obligations';

	/**
	 * Constructor.
	 *
	 * @param PortalActionForwarderInterface $forwarder Sends the call with the subject's assertion.
	 * @param IAppConfig                     $appConfig Holds the configured address.
	 * @param IL10N                          $l10n      Labels the lines of the review.
	 */
	public function __construct(
		private readonly PortalActionForwarderInterface $forwarder,
		private readonly IAppConfig $appConfig,
		private readonly IL10N $l10n,
	) {
	}//end __construct()

	/**
	 * Read what the obligation asks the co-signer to answer.
	 *
	 * @param array<string, mixed> $subject The signed-in co-signer's resolved subject.
	 * @param array<string, string> $claim  `case`, `kind` and `code` from the invitation.
	 *
	 * @return array{status: int, body: array<string, mixed>}|null Null when the case app did not answer.
	 *
	 * @spec openspec/changes/archive/2026-12-07-cosign-waits-on-the-case/specs/portal-form-identity/spec.md
	 */
	public function open(array $subject, array $claim): ?array {
		return $this->call(verb: 'open', subject: $subject, body: self::claimOf(claim: $claim));
	}//end open()

	/**
	 * Sign or refuse the obligation.
	 *
	 * @param array<string, mixed>  $subject The signed-in co-signer's resolved subject.
	 * @param array<string, string> $claim   `case`, `kind` and `code` from the invitation.
	 * @param string                $answer  `sign` or `refuse`.
	 *
	 * @return array{status: int, body: array<string, mixed>}|null Null when the case app did not answer.
	 *
	 * @spec openspec/changes/archive/2026-12-07-cosign-waits-on-the-case/specs/portal-form-identity/spec.md
	 */
	public function settle(array $subject, array $claim, string $answer): ?array {
		return $this->call(verb: 'settle', subject: $subject, body: self::claimOf(claim: $claim) + ['answer' => $answer]);
	}//end settle()

	/**
	 * The request as the co-sign page shows it, or why it cannot be shown,
	 * in the reasons the portal-held co-sign uses.
	 *
	 * @param array<string, mixed>  $subject The signed-in co-signer's resolved subject.
	 * @param array<string, string> $claim   `case`, `kind` and `code` from the invitation.
	 *
	 * @return array{ok: bool, reason: string, submission: array<string, mixed>}
	 *
	 * @spec openspec/changes/archive/2026-12-07-cosign-waits-on-the-case/specs/portal-form-identity/spec.md
	 */
	public function review(array $subject, array $claim): array {
		$answered = $this->open(subject: $subject, claim: $claim);
		$reason   = self::reasonOf(answered: $answered);
		if ($reason !== '') {
			return ['ok' => false, 'reason' => $reason, 'submission' => []];
		}

		$body    = (array)$answered['body'];
		$request = (array)($body['request'] ?? []);
		$lines   = [
			$this->l10n->t('Request') => (string)($request['title'] ?? ''),
			$this->l10n->t('Description') => (string)($request['description'] ?? ''),
			$this->l10n->t('What is asked of you') => (string)($body['title'] ?? ''),
		];

		return [
			'ok' => true,
			'reason' => '',
			'submission' => [
				'reference' => (string)($request['reference'] ?? ''),
				'route' => '',
				'answers' => array_filter($lines, static fn (string $value): bool => trim($value) !== ''),
				'submittedAt' => (string)($request['receivedAt'] ?? ''),
				'deadline' => (string)($body['dueAt'] ?? ''),
			],
		];
	}//end review()

	/**
	 * Sign or refuse, answered in the reasons the portal-held co-sign uses.
	 *
	 * @param array<string, mixed>  $subject The signed-in co-signer's resolved subject.
	 * @param array<string, string> $claim   `case`, `kind` and `code` from the invitation.
	 * @param string                $answer  `sign` or `refuse`.
	 *
	 * @return array{ok: bool, reason: string, reference: string}
	 *
	 * @spec openspec/changes/archive/2026-12-07-cosign-waits-on-the-case/specs/portal-form-identity/spec.md
	 */
	public function answer(array $subject, array $claim, string $answer): array {
		$answered = $this->settle(subject: $subject, claim: $claim, answer: $answer);
		$reason   = self::reasonOf(answered: $answered);

		return ['ok' => $reason === '', 'reason' => $reason, 'reference' => ''];
	}//end answer()

	/**
	 * The portal's reason for the case app's answer, '' when it succeeded.
	 *
	 * The applicant is told apart; a wrong code, another person's entry and an
	 * unknown case all read as unknown, so a guess learns nothing.
	 *
	 * @param array{status: int, body: array<string, mixed>}|null $answered The case app's answer.
	 *
	 * @return string
	 */
	private static function reasonOf(?array $answered): string {
		$status = (int)($answered['status'] ?? 0);
		$error  = (string)($answered['body']['error'] ?? '');
		$reason = 'unavailable';
		if ($status === 200) {
			$reason = '';
		} else if ($status === 403 && $error === 'same_subject') {
			$reason = 'same-subject';
		} else if ($status === 409 && (string)($answered['body']['state'] ?? '') === 'expired') {
			$reason = 'expired';
		} else if (in_array($status, [403, 404, 409], true) === true) {
			$reason = 'unknown';
		}

		return $reason;
	}//end reasonOf()

	/**
	 * The three values the case app reads, and nothing else.
	 *
	 * @param array<string, string> $claim The claim.
	 *
	 * @return array{case: string, kind: string, code: string}
	 */
	private static function claimOf(array $claim): array {
		return [
			'case' => trim((string)($claim['case'] ?? '')),
			'kind' => trim((string)($claim['kind'] ?? '')),
			'code' => trim((string)($claim['code'] ?? '')),
		];
	}//end claimOf()

	/**
	 * Send one call and read its answer.
	 *
	 * @param string               $verb    `open` or `settle`.
	 * @param array<string, mixed> $subject The resolved subject the assertion is minted for.
	 * @param array<string, mixed> $body    The body.
	 *
	 * @return array{status: int, body: array<string, mixed>}|null
	 */
	private function call(string $verb, array $subject, array $body): ?array {
		$base = trim($this->appConfig->getValueString(app: AppIdentity::APP_ID, key: self::ENDPOINT_KEY, default: ''));
		if ($base === '') {
			$base = self::DEFAULT_ENDPOINT;
		}

		$response = $this->forwarder->forward(
			action: ['endpoint' => rtrim($base, '/') . '/' . $verb, 'method' => 'POST'],
			subject: $subject,
			whitelisted: $body
		);
		if ($response === null) {
			return null;
		}

		return ['status' => (int)$response->getStatusCode(), 'body' => $this->forwarder->decodeBody(response: $response)];
	}//end call()
}//end class
