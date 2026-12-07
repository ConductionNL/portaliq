<?php

/**
 * Portaliq Portal Task Gateway
 *
 * The server-to-server client for openregister's portal task seam
 * (openregister `feature/flow-portal-task`): subject-scoped list/detail reads
 * and the multipart completion, each authorised by a short-lived signed
 * `X-Portal-Subject` assertion minted HERE, per request, from the resolved
 * bearer subject — the resident's browser never holds the assertion and never
 * calls openregister directly (no CORS surface). The transport posture is
 * PortalActionForwarder's: instance-local absolute URL, the client bearer is
 * never forwarded, non-2xx answers are relayed rather than thrown, transport
 * failure degrades to null and the caller answers 502.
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
 * @spec openspec/specs/portal-task-delivery/spec.md#requirement-the-task-proxy-is-the-only-path-and-the-assertion-never-reaches-the-browser
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service;

use OCA\Portaliq\Kernel\Support\SubjectAssertionIssuer;
use OCA\Portaliq\Kernel\Contracts\PortalTaskGatewayInterface;
use OCP\App\IAppManager;
use OCP\Http\Client\IResponse;
use OCP\IURLGenerator;
use Psr\Log\LoggerInterface;
use RuntimeException;
use Throwable;

/**
 * Forwards portal task reads and completions to openregister, assertion-signed.
 *
 * @spec openspec/specs/portal-task-delivery/spec.md#requirement-the-task-proxy-is-the-only-path-and-the-assertion-never-reaches-the-browser
 */
class PortalTaskGateway implements PortalTaskGatewayInterface {
	/**
	 * The seam's routes on the co-installed openregister, BY NAME. The URL is
	 * built from the route table (`linkToRoute()` + `getAbsoluteURL()`), never
	 * from a hard-coded path: a bare `/apps/openregister/api/...` string put
	 * through `getAbsoluteURL()` loses `index.php` on every instance without
	 * pretty URLs (`htaccess.RewriteBase` unset — nextcloud-docker-dev's
	 * default), and the whole seam then answers the webserver's 404 (WOO-568).
	 */
	private const ROUTE_INDEX = 'openregister.portalTask.index';

	private const ROUTE_SHOW = 'openregister.portalTask.show';

	private const ROUTE_COMPLETE = 'openregister.portalTask.complete';

	/**
	 * The seam route that raises a task. Used server to server, as the handler
	 * who asked, never from a browser.
	 *
	 * @spec openspec/specs/partner-tasks-in-the-portal/spec.md
	 */
	private const ROUTE_CREATE = 'openregister.portalTask.create';

	/**
	 * Timeout (seconds) for a task forward. Completion carries uploads, so it
	 * gets more room than the 10s action forward.
	 */
	private const FORWARD_TIMEOUT = 30;

	/**
	 * Constructor.
	 *
	 * @param InstanceLoopback $loopback Sends the server-to-server forward to this instance.
	 * @param IURLGenerator $urlGenerator Resolves the instance-local seam path.
	 * @param SubjectAssertionIssuer $session Mints the signed `X-Portal-Subject` assertion.
	 * @param IAppManager $appManager Answers whether openregister is installed at all.
	 * @param LoggerInterface $logger Where transport failures are reported.
	 */
	public function __construct(
		private readonly InstanceLoopback $loopback,
		private readonly IURLGenerator $urlGenerator,
		private readonly SubjectAssertionIssuer $session,
		private readonly IAppManager $appManager,
		private readonly LoggerInterface $logger,
	) {
	}//end __construct()

	/**
	 * Whether the task seam can be reached at all: openregister is installed,
	 * the dedicated signing secret the assertion needs is configured, AND the
	 * route table knows the seam. Drives the `tasks: {enabled}` announcement
	 * on the contributions aggregate — the SPA never shows a "Mijn taken"
	 * entry that can only 502.
	 *
	 * 🔴 THE ROUTE PROBE IS PART OF THE GATE. An openregister that is installed
	 * but pre-dates the portal-task routes makes every list/detail/complete
	 * relay degrade to null (see forward()); without this probe the tile would
	 * be announced and then fail on every click (review of WOO-568).
	 *
	 * @return bool
	 *
	 * @spec openspec/specs/portal-task-delivery/spec.md#requirement-mijn-taken-lists-details-and-completes-the-partys-open-tasks
	 */
	public function isAvailable(): bool {
		if ($this->appManager->isInstalled('openregister') === false || $this->session->isConfigured() === false) {
			return false;
		}

		try {
			$this->seamUrl(route: self::ROUTE_INDEX, parameters: []);
		} catch (RuntimeException $unroutable) {
			$this->logger->warning('[PortalTaskGateway] Tasks announced unavailable: ' . $unroutable->getMessage());
			return false;
		}

		return true;
	}//end isAvailable()

	/**
	 * Whether the engine can take a raised task: the seam is available and
	 * openregister's route table knows the create route. An openregister
	 * without that route answers every ask unavailable, before a partner
	 * account is looked up or pre-provisioned.
	 *
	 * @return bool
	 *
	 * @spec openspec/specs/partner-tasks-in-the-portal/spec.md
	 */
	public function canRaise(): bool {
		if ($this->isAvailable() === false) {
			return false;
		}

		try {
			$this->seamUrl(route: self::ROUTE_CREATE, parameters: []);
		} catch (Throwable $unroutable) {
			$this->logger->warning('[PortalTaskGateway] Partner asks announced unavailable: ' . $unroutable->getMessage());
			return false;
		}

		return true;
	}//end canRaise()

	/**
	 * The subject's open portal tasks, paged.
	 *
	 * @param array<string, mixed> $subject The resolved bearer subject.
	 * @param int $limit Page size.
	 * @param int $offset Page offset.
	 *
	 * @return array{status: int, body: array<string, mixed>}|null The relayed
	 *         answer, or null on transport failure / an unmintable assertion.
	 *
	 * @spec openspec/specs/portal-task-delivery/spec.md#requirement-the-task-proxy-is-the-only-path-and-the-assertion-never-reaches-the-browser
	 */
	public function listTasks(array $subject, int $limit = 25, int $offset = 0): ?array {
		$call = new SeamCall(method: 'GET', route: self::ROUTE_INDEX);
		$call->parameters = ['limit' => max(1, $limit), 'offset' => max(0, $offset)];
		return $this->forward(subject: $subject, call: $call);
	}//end listTasks()

	/**
	 * One portal task, if it is the subject's.
	 *
	 * @param array<string, mixed> $subject The resolved bearer subject.
	 * @param string $uuid The task uuid.
	 *
	 * @return array{status: int, body: array<string, mixed>}|null The relayed
	 *         answer, or null on transport failure / an unmintable assertion.
	 *
	 * @spec openspec/specs/portal-task-delivery/spec.md#requirement-the-task-proxy-is-the-only-path-and-the-assertion-never-reaches-the-browser
	 */
	public function getTask(array $subject, string $uuid): ?array {
		$call = new SeamCall(method: 'GET', route: self::ROUTE_SHOW);
		$call->parameters = ['uuid' => $uuid];
		return $this->forward(subject: $subject, call: $call);
	}//end getTask()

	/**
	 * Complete a portal task as the subject, relaying answers, comment,
	 * outcome and the uploaded files as multipart.
	 *
	 * @param array<string, mixed> $subject The resolved bearer subject.
	 * @param string $uuid The task uuid.
	 * @param array<string, mixed> $answers The submitted answer fields.
	 * @param string|null $comment The resident's comment, when any.
	 * @param string $outcome The outcome to record ('' = the seam's default).
	 * @param array<int, array<string, mixed>> $files The uploads, each an
	 *                                                IRequest::getUploadedFile
	 *                                                shape {name, type, tmp_name, size}.
	 *
	 * @return array{status: int, body: array<string, mixed>}|null The relayed
	 *         answer, or null on transport failure / an unmintable assertion.
	 *
	 * @spec openspec/specs/portal-task-delivery/spec.md#requirement-the-task-proxy-is-the-only-path-and-the-assertion-never-reaches-the-browser
	 */
	public function completeTask(
		array $subject,
		string $uuid,
		array $answers = [],
		?string $comment = null,
		string $outcome = '',
		array $files = [],
	): ?array {
		$call = new SeamCall(method: 'POST', route: self::ROUTE_COMPLETE);
		$call->parameters = ['uuid' => $uuid];
		$call->multipart  = array_merge(
			$this->answerParts(subject: $subject, answers: $answers),
			$this->noteParts(comment: $comment, outcome: $outcome),
			$this->fileParts(files: $files)
		);
		return $this->forward(subject: $subject, call: $call);
	}//end completeTask()

	/**
	 * The answers and the account that gave them.
	 *
	 * Which account answered, said explicitly as well as carried by the
	 * assertion: a partner task's answer has to name the party that gave it,
	 * and a header nobody stores is not a record
	 * (partner-tasks-in-the-portal REQ-PTP-003).
	 *
	 * @param array<string, mixed> $subject The resolved bearer subject.
	 * @param array<string, mixed> $answers The submitted answer fields.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function answerParts(array $subject, array $answers): array {
		return [
			['name' => 'answers', 'contents' => (string)json_encode($answers)],
			['name' => 'completedBy', 'contents' => (string)($subject['subjectRef'] ?? '')],
		];
	}//end answerParts()

	/**
	 * The comment and the outcome, each only when given.
	 *
	 * @param string|null $comment The resident's comment, when any.
	 * @param string      $outcome The outcome to record ('' = the seam's default).
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function noteParts(?string $comment, string $outcome): array {
		$parts = [];
		if ($comment !== null && $comment !== '') {
			$parts[] = ['name' => 'comment', 'contents' => $comment];
		}

		if ($outcome !== '') {
			$parts[] = ['name' => 'outcome', 'contents' => $outcome];
		}

		return $parts;
	}//end noteParts()

	/**
	 * One file part per readable upload.
	 *
	 * @param array<int, array<string, mixed>> $files The uploads.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function fileParts(array $files): array {
		$parts = [];
		foreach ($files as $file) {
			$part = $this->filePart(file: $file);
			if ($part !== null) {
				$parts[] = $part;
			}
		}

		return $parts;
	}//end fileParts()

	/**
	 * Raise a portal task, server to server, as the handler who asked for it.
	 *
	 * The subject on the wire is the HANDLER, not the partner: the task is
	 * created by the person who asked and addressed to the account that must
	 * answer it. The due date and the upload rules travel with it and are the
	 * task's own from then on, so editing the case type later does not change
	 * what a partner was already asked for.
	 *
	 * @param array<string, mixed> $handler The handler's subject shape.
	 * @param string $subjectRef The account the task is addressed to.
	 * @param array<string, mixed> $task Title, description, dueAt, uploadRules
	 *                                   and the case the task hangs on.
	 *
	 * @return array{status: int, body: array<string, mixed>}|null The relayed
	 *         answer, or null on transport failure.
	 *
	 * @spec openspec/specs/partner-tasks-in-the-portal/spec.md
	 */
	public function createTask(array $handler, string $subjectRef, array $task): ?array {
		if ($subjectRef === '') {
			return null;
		}

		$multipart = [
			['name' => 'subjectRef', 'contents' => $subjectRef],
			['name' => 'task', 'contents' => (string)json_encode($task)],
		];

		$call = new SeamCall(method: 'POST', route: self::ROUTE_CREATE);
		$call->multipart = $multipart;
		return $this->forward(subject: $handler, call: $call);
	}//end createTask()

	/**
	 * One multipart file part from an IRequest::getUploadedFile() entry, or
	 * null when the entry carries no readable upload.
	 *
	 * @param array<string, mixed> $file The upload entry {name, type, tmp_name, size}.
	 *
	 * @return array<string, mixed>|null
	 */
	private function filePart(array $file): ?array {
		$tmpName = (string)($file['tmp_name'] ?? '');
		if ($tmpName === '' || is_readable($tmpName) === false) {
			return null;
		}

		$handle = fopen($tmpName, 'rb');
		if ($handle === false) {
			return null;
		}

		return [
			'name' => 'files[]',
			'contents' => $handle,
			'filename' => (string)($file['name'] ?? 'upload'),
			'headers' => ['Content-Type' => (string)($file['type'] ?? 'application/octet-stream')],
		];
	}//end filePart()

	/**
	 * Perform one assertion-signed, instance-local forward.
	 *
	 * The client's own Authorization header is NEVER part of the request: the
	 * only credential on the wire is the fresh, short-lived assertion. Non-2xx
	 * answers are relayed (the seam's named refusals must reach the proxy's
	 * mapping); only transport-level failure degrades to null.
	 *
	 * @param array<string, mixed> $subject The resolved bearer subject.
	 * @param SeamCall             $call    The seam call.
	 *
	 * @return array{status: int, body: array<string, mixed>}|null
	 *
	 * @spec openspec/specs/portal-task-delivery/spec.md#requirement-the-task-proxy-is-the-only-path-and-the-assertion-never-reaches-the-browser
	 */
	private function forward(array $subject, SeamCall $call): ?array {
		$assertion = $this->assertionFor(subject: $subject);
		if ($assertion === null) {
			return null;
		}

		$url = $this->routedUrl(call: $call);
		if ($url === null) {
			return null;
		}

		$call->url = $url;
		return $this->answerOf(call: $call, options: $this->forwardOptions(assertion: $assertion, call: $call));
	}//end forward()

	/**
	 * A fresh portal-subject assertion, or null when none can be minted.
	 *
	 * @param array<string, mixed> $subject The resolved bearer subject.
	 *
	 * @return string|null
	 */
	private function assertionFor(array $subject): ?string {
		try {
			return $this->session->issueAssertion($subject);
		} catch (RuntimeException $unconfigured) {
			// No dedicated signing secret: the seam refuses everything anyway.
			// isAvailable() already keeps the surface hidden; log for the
			// operator and let the caller answer unavailable.
			$this->logger->warning('[PortalTaskGateway] Cannot mint the portal-subject assertion: ' . $unconfigured->getMessage());

			return null;
		}
	}//end assertionFor()

	/**
	 * The seam route's path, or null when the route table does not know the
	 * seam (openregister absent or too old): same posture as a transport
	 * failure — the caller answers unavailable, nothing is thrown at the
	 * resident.
	 *
	 * @param SeamCall $call The seam call.
	 *
	 * @return string|null
	 */
	private function routedUrl(SeamCall $call): ?string {
		try {
			return $this->seamUrl(route: $call->route, parameters: $call->parameters);
		} catch (Throwable $unroutable) {
			$this->logger->warning('[PortalTaskGateway] Cannot resolve the seam route ' . $call->route . ': ' . $unroutable->getMessage());

			return null;
		}
	}//end routedUrl()

	/**
	 * The client options of a forward: the assertion as the only credential.
	 *
	 * @param string   $assertion The portal-subject assertion.
	 * @param SeamCall $call      The seam call.
	 *
	 * @return array<string, mixed>
	 */
	private function forwardOptions(string $assertion, SeamCall $call): array {
		$options = [
			'headers' => ['X-Portal-Subject' => $assertion, 'Accept' => 'application/json'],
			'timeout' => self::FORWARD_TIMEOUT,
			// Relay the seam's named refusals (401/400/404/409) instead of
			// throwing, so the proxy's refusal mapping sees them.
			'http_errors' => false,
			// The seam is instance-local by contract, so the request
			// legitimately targets our own (possibly private) address.
			'nextcloud' => ['allow_local_address' => true],
		];
		if ($call->multipart !== null) {
			$options['multipart'] = $call->multipart;
		}

		return $options;
	}//end forwardOptions()

	/**
	 * The seam's answer, relayed whatever its status; null on a transport
	 * failure.
	 *
	 * @param SeamCall             $call    The seam call, with its path.
	 * @param array<string, mixed> $options The client options.
	 *
	 * @return array{status: int, body: array<string, mixed>}|null
	 */
	private function answerOf(SeamCall $call, array $options): ?array {
		try {
			$response = $this->send(method: $call->method, url: $call->url, options: $options);
		} catch (Throwable $failure) {
			$this->logger->warning('[PortalTaskGateway] Task forward failed in transport: ' . $failure->getMessage());

			return null;
		}

		return ['status' => (int)$response->getStatusCode(), 'body' => $this->decodedBody(response: $response)];
	}//end answerOf()

	/**
	 * The answer's JSON body, or an empty one.
	 *
	 * @param IResponse $response The seam's answer.
	 *
	 * @return array<string, mixed>
	 */
	private function decodedBody(IResponse $response): array {
		$body = $response->getBody();
		$decoded = null;
		if (is_string($body) === true && $body !== '') {
			$decoded = json_decode($body, true);
		}

		if (is_array($decoded) === false) {
			$decoded = [];
		}

		return $decoded;
	}//end decodedBody()

	/**
	 * The instance-local path of one seam route; InstanceLoopback turns it
	 * into the address that answers.
	 *
	 * `linkToRoute()` consults the route table, so the result carries
	 * `index.php` exactly when this instance needs it (no `htaccess.RewriteBase`)
	 * and omits it when pretty URLs are on — the one thing a hard-coded path can
	 * never get right on both kinds of instance. Unknown route parameters
	 * (`limit`, `offset`) become the query string, the same way the SPA's own
	 * `generateUrl()` calls behave.
	 *
	 * @param string $route The route name.
	 * @param array<string, int|string> $parameters Route + query parameters.
	 *
	 * @return string
	 *
	 * @throws RuntimeException When the route table does not know the route.
	 *   Nextcloud's router does NOT throw for an unknown route name: it logs
	 *   and returns an empty path (verified on 35.0.0-dev, WOO-568), and
	 *   `getAbsoluteURL('')` would then be the instance root — a URL that is
	 *   never the seam. The empty path is turned into the exception so that
	 *   `forward()` degrades to null instead of calling the wrong URL.
	 *
	 * @spec openspec/specs/portal-task-delivery/spec.md#requirement-the-task-proxy-is-the-only-path-and-the-assertion-never-reaches-the-browser
	 */
	private function seamUrl(string $route, array $parameters): string {
		$path = $this->urlGenerator->linkToRoute($route, $parameters);
		if ($path === '') {
			throw new RuntimeException('The route table does not know ' . $route . ' (is openregister installed and current?)');
		}

		return $path;
	}//end seamUrl()

	/**
	 * Perform the HTTP call for one forward.
	 *
	 * Goes through InstanceLoopback, so a public address the server cannot
	 * reach from inside (port mapping, reverse proxy, split DNS) falls back
	 * to the loopback instead of failing every task call with cURL error 7.
	 *
	 * @param string $method GET or POST.
	 * @param string $url The instance-local seam path (route-resolved, see seamUrl()).
	 * @param array<string, mixed> $options The prepared client options.
	 *
	 * @return IResponse
	 *
	 * @spec openspec/changes/instance-loopback-self-calls/specs/instance-loopback/spec.md#requirement-every-call-to-this-instance-goes-through-one-loopback-service
	 */
	private function send(string $method, string $url, array $options): IResponse {
		return $this->loopback->request(method: $method, path: $url, options: $options);
	}//end send()
}//end class
