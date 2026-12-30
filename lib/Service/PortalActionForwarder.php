<?php

/**
 * Portaliq Portal Action Forwarder
 *
 * The transport half of the contract v2 A6 endpoint-action forward. The
 * AUTHORISATION half stays with the controller — this class is only ever
 * reached once the subject's own (already trust-filtered) manifest has proven
 * the action forwardable, so it never sees a call it should refuse.
 *
 * SECURITY: the short-lived signed `X-Portal-Subject` assertion is minted here;
 * the client's own Authorization header is NEVER forwarded. The endpoint is
 * instance-local by contract (the caller's SSRF guard rejects schemes and
 * protocol-relative paths before this runs), which is why the request is
 * allowed to target our own possibly-private address.
 *
 * @category Service
 * @package  OCA\Portaliq\Service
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
 * @spec openspec/changes/archive/2026-09-07-contract-v2/tasks.md#T8
 * @spec openspec/changes/archive/2026-07-24-portal-session-hardening-v2/tasks.md#T09
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-repeated-submission-carries-the-same-key-req-afs-001
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service;

use OCA\Portaliq\Kernel\LocalEndpoint;
use OCA\Portaliq\Kernel\Support\SubjectAssertionIssuer;
use OCA\Portaliq\Kernel\Contracts\PortalActionForwarderInterface;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\JSONResponse;
use OCP\Http\Client\IResponse;
use OCP\IRequest;
use Throwable;

/**
 * Performs the authorised server-to-server endpoint-action forward.
 *
 * @spec openspec/changes/archive/2026-09-07-contract-v2/tasks.md#T8
 */
class PortalActionForwarder implements PortalActionForwarderInterface {
	/**
	 * Timeout (seconds) for the server-to-server action forward.
	 *
	 * Thirty, like the task gateway: a request started from a dossier writes
	 * the case and links the dossier before it answers, and at ten seconds
	 * the forward gave up while the case was still being written, so the
	 * resident read a failure for a case that existed (action-forward-survives-a-slow-answer).
	 */
	private const FORWARD_TIMEOUT = 30;

	/**
	 * The header that names one submission, relayed to the domain app so a
	 * repeated send answers the first one's result instead of a second record.
	 */
	public const SUBMISSION_HEADER = 'Idempotency-Key';

	/**
	 * What a submission key may look like: a client-made uuid or token.
	 */
	private const SUBMISSION_KEY = '/^[A-Za-z0-9_-]{16,128}$/';

	/**
	 * Whether the last forward failed because the domain app did not answer in time.
	 *
	 * @var boolean
	 */
	private bool $timedOut = false;

	/**
	 * HTTP methods an endpoint action may declare (contract v2, A6).
	 */
	private const ALLOWED_METHODS = ['GET', 'POST', 'PUT', 'PATCH', 'DELETE'];

	/**
	 * Constructor.
	 *
	 * @param IRequest $request The request (source of the raw relayed body).
	 * @param InstanceLoopback $loopback Sends the A6 action forward to this instance.
	 * @param SubjectAssertionIssuer $session Mints the signed `X-Portal-Subject` assertion.
	 */
	public function __construct(
		private readonly IRequest $request,
		private readonly InstanceLoopback $loopback,
		private readonly SubjectAssertionIssuer $session,
	) {
	}//end __construct()

	/**
	 * Forward an already-authorised action to its domain endpoint.
	 *
	 * When the action declares a `fields` whitelist, the caller passes the
	 * rebuilt map and it becomes the ENTIRE forwarded body — an undeclared
	 * field (subjectRef, or anything else a client smuggles into the body) can
	 * never reach the domain app through the forward. A null `$whitelisted`
	 * means the action declares no `fields` and the raw request body is relayed
	 * as-is (contract v2, A6): forwards like shillinq's `pay` carry an opaque
	 * domain payload with no whitelist.
	 *
	 * @param array<string, mixed> $action The already-authorised action declaration.
	 * @param array<string, mixed> $subject The resolved subject.
	 * @param array<string, mixed>|null $whitelisted The rebuilt whitelisted body, or null to relay raw.
	 * @param string $scopeValue The server-resolved value of the action's declared `scopeClaim`,
	 *                           signed into the assertion; '' when the action declares none.
	 * @param list<array{name: string, type: string, tmp_name: string, size: int}> $files Checked uploads of a row action
	 *                                                                           that declares `files`; sent multipart.
	 *
	 * @return IResponse|null The domain app's response, or null on transport failure.
	 *
	 * @spec openspec/changes/archive/2026-09-07-contract-v2/tasks.md#T8
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-frozen-assertion-wire-format
	 * @spec openspec/specs/instance-loopback/spec.md#requirement-every-call-to-this-instance-goes-through-one-loopback-service
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-an-endpoint-row-action-may-carry-the-files-the-resident-adds-req-raf-001
	 */
	public function forward(array $action, array $subject, ?array $whitelisted = null, string $scopeValue = '', array $files = []): ?IResponse {
		$forward = new ActionForward(action: $action, subject: $subject);
		$forward->whitelisted = $whitelisted;
		$forward->scopeValue  = $scopeValue;
		$forward->files       = $files;
		return $this->send(forward: $forward, options: $this->forwardOptions(forward: $forward));
	}//end forward()

	/**
	 * The request options of a forward: JSON with the signed assertion, the
	 * submission key when the browser made one, multipart when it carries
	 * files.
	 *
	 * @param ActionForward $forward The forward.
	 *
	 * @return array<string, mixed>
	 */
	private function forwardOptions(ActionForward $forward): array {
		$options = $this->jsonOptions(forward: $forward);

		// The submission key the browser made when the form opened rides
		// along, so the domain app can answer a repeated send with the record
		// the first one made (action-forward-survives-a-slow-answer).
		$key = $this->submissionKey();
		if ($key !== '') {
			$options['headers'][self::SUBMISSION_HEADER] = $key;
		}

		// Files the action lets the resident add go multipart beside the
		// fields; without files the forward stays JSON, exactly as before
		// (row-action-carries-files REQ-RAF-001).
		$multipart = $this->multipart(forward: $forward);
		if ($multipart !== null) {
			unset($options['body'], $options['headers']['Content-Type']);
			$options['multipart'] = $multipart;
		}

		return $options;
	}//end forwardOptions()

	/**
	 * The JSON request options: the whitelisted body, or the raw request body
	 * when the action declares no whitelist, and the signed assertion.
	 *
	 * @param ActionForward $forward The forward.
	 *
	 * @return array<string, mixed>
	 */
	private function jsonOptions(ActionForward $forward): array {
		$body = $this->forwardBody(whitelisted: $forward->whitelisted);
		return [
			'headers' => $this->forwardHeaders(forward: $forward),
			'timeout' => self::FORWARD_TIMEOUT,
			'body' => $body,
			// Relay non-2xx domain responses instead of throwing, so the
			// domain app's own status codes (e.g. 422) reach the caller.
			'http_errors' => false,
			// The endpoint is instance-local by contract, so the request
			// legitimately targets our own (possibly private) address.
			'nextcloud' => ['allow_local_address' => true],
		];
	}//end jsonOptions()

	/**
	 * The forwarded body: the whitelisted map, else the raw request body.
	 *
	 * @param array<string, mixed>|null $whitelisted The rebuilt whitelisted body, or null to relay raw.
	 *
	 * @return string
	 */
	private function forwardBody(?array $whitelisted): string {
		$body = $this->requestBody();
		if ($whitelisted !== null) {
			$body = (string)json_encode($whitelisted);
		}

		return $body;
	}//end forwardBody()

	/**
	 * The forward's headers: the signed subject assertion, carrying the
	 * action's declared `scopeClaim` and its server-resolved value.
	 *
	 * @param ActionForward $forward The forward.
	 *
	 * @return array<string, string>
	 */
	private function forwardHeaders(ActionForward $forward): array {
		$scopeClaim = '';
		if (is_string($forward->action['scopeClaim'] ?? null) === true) {
			$scopeClaim = $forward->action['scopeClaim'];
		}

		return [
			'X-Portal-Subject' => $this->session->issueAssertion(
				subject: $this->subjectFor(forward: $forward),
				scopeClaim: $scopeClaim,
				scopeValue: $forward->scopeValue
			),
			'Content-Type' => 'application/json',
		];
	}//end forwardHeaders()

	/**
	 * The subject the assertion is minted for: the resolved subject, plus the client role the action
	 * required (which the guards checked before this forward) when it required one.
	 *
	 * @param ActionForward $forward The forward.
	 *
	 * @return array<string, mixed>
	 */
	private function subjectFor(ActionForward $forward): array {
		$role = ($forward->action['clientRole'] ?? '');
		if (is_string($role) === true && $role !== '') {
			return ($forward->subject + ['clientRole' => $role]);
		}

		return $forward->subject;
	}//end subjectFor()

	/**
	 * Send the forward through the instance loopback; null on a transport
	 * failure, remembering whether it timed out.
	 *
	 * @param ActionForward        $forward The forward.
	 * @param array<string, mixed> $options The request options.
	 *
	 * @return IResponse|null
	 */
	private function send(ActionForward $forward, array $options): ?IResponse {
		$this->timedOut = false;
		try {
			// InstanceLoopback picks the address that answers from inside the
			// server (configured, absolute, or the loopback after a transport
			// failure); the method maps as before, anything unknown is a POST.
			return $this->loopback->request(
				method: strtoupper((string)($forward->action['method'] ?? 'POST')),
				path: (string)$forward->action['endpoint'],
				options: $options
			);
		} catch (Throwable $failure) {
			// Transport failure. The caller mirrors the writer's 502 posture,
			// or 504 when the app did not answer in time; transport internals
			// never leak to the portal client.
			$this->timedOut = $this->isTimeout(failure: $failure);
			return null;
		}//end try
	}//end send()

	/**
	 * Whether the last forward failed because the domain app did not answer
	 * in time. The app may still finish the work, so the caller says so
	 * instead of reporting a failure.
	 *
	 * @return bool
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-forward-that-times-out-says-the-request-may-still-be-processing-req-afs-002
	 */
	public function lastForwardTimedOut(): bool {
		return $this->timedOut;
	}//end lastForwardTimedOut()

	/**
	 * The answer to the portal client when the forward failed on the way:
	 * 504 `forward_timeout` when the app did not answer in time (it may
	 * still finish, so the page says the request may still be processing),
	 * else 502 `forward_failed`. Transport internals never leak.
	 *
	 * @return JSONResponse
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-forward-that-times-out-says-the-request-may-still-be-processing-req-afs-002
	 */
	public function failureResponse(): JSONResponse {
		if ($this->timedOut === true) {
			return new JSONResponse(['error' => 'forward_timeout'], Http::STATUS_GATEWAY_TIMEOUT);
		}

		return new JSONResponse(['error' => 'forward_failed'], Http::STATUS_BAD_GATEWAY);
	}//end failureResponse()

	/**
	 * Whether a transport failure is a timeout: cURL error 28, or a message
	 * that says so anywhere in its chain.
	 *
	 * @param Throwable $failure The failure.
	 *
	 * @return bool
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-forward-that-times-out-says-the-request-may-still-be-processing-req-afs-002
	 */
	private function isTimeout(Throwable $failure): bool {
		for ($current = $failure; $current !== null; $current = $current->getPrevious()) {
			if (preg_match('/cURL error 28\b|timed out|timeout/i', $current->getMessage()) === 1) {
				return true;
			}
		}

		return false;
	}//end isTimeout()

	/**
	 * The submission key the browser sent, or '' when it sent none or one
	 * that is not a plain token.
	 *
	 * @return string
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-repeated-submission-carries-the-same-key-req-afs-001
	 */
	private function submissionKey(): string {
		$key = trim((string)$this->request->getHeader(self::SUBMISSION_HEADER));
		if (preg_match(self::SUBMISSION_KEY, $key) !== 1) {
			return '';
		}

		return $key;
	}//end submissionKey()

	/**
	 * The multipart parts of a forward that carries files, or null when it carries none.
	 *
	 * Each whitelisted field is one part (an array as its JSON), each file one
	 * part named `<files.field>[]` with its own name and type. A file that
	 * cannot be opened is left out rather than sent empty.
	 *
	 * @param ActionForward $forward The forward.
	 *
	 * @return list<array<string, mixed>>|null
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-an-endpoint-row-action-may-carry-the-files-the-resident-adds-req-raf-001
	 */
	private function multipart(ActionForward $forward): ?array {
		$field = ($forward->action['files']['field'] ?? null);
		if ($forward->files === [] || is_string($field) === false) {
			return null;
		}

		return array_merge(
			$this->fieldParts(whitelisted: ($forward->whitelisted ?? [])),
			$this->fileParts(field: $field, files: $forward->files)
		);
	}//end multipart()

	/**
	 * One multipart part per forwarded field; a value that is not a string
	 * goes as its JSON.
	 *
	 * @param array<string, mixed> $whitelisted The forwarded fields.
	 *
	 * @return list<array<string, mixed>>
	 */
	private function fieldParts(array $whitelisted): array {
		$parts = [];
		foreach ($whitelisted as $name => $value) {
			$contents = $value;
			if (is_string($value) === false) {
				$contents = (string)json_encode($value);
			}

			$parts[] = ['name' => (string)$name, 'contents' => $contents];
		}

		return $parts;
	}//end fieldParts()

	/**
	 * One multipart part per upload that can be opened, under the action's
	 * file field.
	 *
	 * @param string                                                               $field The action's file field.
	 * @param list<array{name: string, type: string, tmp_name: string, size: int}> $files The checked uploads.
	 *
	 * @return list<array<string, mixed>>
	 */
	private function fileParts(string $field, array $files): array {
		$parts = [];
		foreach ($files as $file) {
			$handle = $this->open(path: $file['tmp_name']);
			if ($handle === null) {
				continue;
			}

			$parts[] = [
				'name' => $field . '[]',
				'contents' => $handle,
				'filename' => $file['name'],
				'headers' => ['Content-Type' => $file['type']],
			];
		}

		return $parts;
	}//end fileParts()

	/**
	 * Open an uploaded file for reading, or null when it cannot be read.
	 *
	 * @param string $path The upload's temporary path.
	 *
	 * @return resource|null
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-an-endpoint-row-action-may-carry-the-files-the-resident-adds-req-raf-001
	 */
	protected function open(string $path) {
		if ($path === '' || is_readable($path) === false) {
			return null;
		}

		$handle = fopen($path, 'rb');
		if ($handle === false) {
			return null;
		}

		return $handle;
	}//end open()

	/**
	 * Whether an action may be forwarded at all: a non-empty INSTANCE-LOCAL
	 * endpoint path (SSRF guard: a leading slash, no protocol-relative `//`,
	 * no scheme) and an allowed method. Trust is the caller's check.
	 *
	 * The same rule `ContributionController::isForwardableAction()` applies to
	 * the id-addressed forward; the row-scoped forward reads it from here.
	 *
	 * @param array<string, mixed> $action The matched action declaration.
	 *
	 * @return bool
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-row-scoped-forward-must-prove-the-row-before-it-forwards
	 */
	public function isForwardable(array $action): bool {
		if ((new LocalEndpoint())->isLocal(endpoint: ($action['endpoint'] ?? null)) === false) {
			return false;
		}

		return in_array(strtoupper((string)($action['method'] ?? 'POST')), self::ALLOWED_METHODS, true);
	}//end isForwardable()

	/**
	 * Decode a relayed domain response body to an array, degrading to `[]` for
	 * an empty, non-string or non-array-decoding body.
	 *
	 * @param IResponse $response The domain app's response.
	 *
	 * @return array<mixed>
	 *
	 * @spec openspec/changes/archive/2026-09-07-contract-v2/tasks.md#T8
	 */
	public function decodeBody(IResponse $response): array {
		$body = $response->getBody();
		if (is_string($body) === false || $body === '') {
			return [];
		}

		$decoded = json_decode($body, true);
		if (is_array($decoded) === false) {
			return [];
		}

		return $decoded;
	}//end decodeBody()

	/**
	 * The raw request body to relay verbatim to the domain endpoint. Portaliq
	 * never interprets it: the domain app validates its own input.
	 *
	 * Nextcloud's runtime request declares getContent() protected, so it is
	 * called only when callable; otherwise the raw body comes from the input
	 * stream. A method_exists() guard let the protected call through and every
	 * forwarded action answered 500.
	 *
	 * @return string
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-row-scoped-forward-must-prove-the-row-before-it-forwards
	 */
	protected function requestBody(): string {
		if (is_callable([$this->request, 'getContent']) === true) {
			$content = $this->request->getContent();
			if (is_string($content) === true) {
				return $content;
			}
		}

		return $this->rawInput();
	}//end requestBody()

	/**
	 * The raw body of the current HTTP request, read from the input stream.
	 *
	 * @return string
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-row-scoped-forward-must-prove-the-row-before-it-forwards
	 */
	protected function rawInput(): string {
		$raw = file_get_contents('php://input');
		if (is_string($raw) === false) {
			return '';
		}

		return $raw;
	}//end rawInput()
}//end class
