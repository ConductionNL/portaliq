<?php

/**
 * A landing-page form that posts to an app endpoint on this instance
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
 * @version GIT: <git-id>
 *
 * @link https://conduction.nl
 *
 * @spec openspec/changes/archive/2026-11-30-landing-form-posts-to-an-app-endpoint/specs/landing-page-provisioning/spec.md#requirement-a-landing-page-form-may-post-to-an-app-endpoint-on-this-instance-req-lfe-001
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Intake;

use OCA\Portaliq\Kernel\Contracts\PortalActionForwarderInterface;
use OCA\Portaliq\Kernel\Contracts\PortalRateLimitInterface;
use OCA\Portaliq\Kernel\LocalEndpoint;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\JSONResponse;
use OCP\Http\Client\IResponse;
use Throwable;

/**
 * Forwards the whitelisted answers of an anonymous landing-page form to the
 * instance-local endpoint its destination names, and turns the endpoint's
 * answer into the visitor's answer. Nothing is stored in portaliq.
 *
 * @spec openspec/changes/archive/2026-11-30-landing-form-posts-to-an-app-endpoint/specs/landing-page-provisioning/spec.md#requirement-a-landing-page-form-may-post-to-an-app-endpoint-on-this-instance-req-lfe-001
 */
final class EndpointFormSubmit {
	/**
	 * The rate-limit bucket of anonymous endpoint submits, per visitor address.
	 */
	public const RATE_LIMIT_ENDPOINT = 'form-endpoint';

	/**
	 * The endpoint statuses that refuse the answers themselves: the visitor
	 * reads the endpoint's message and can correct the form.
	 */
	private const REFUSING_STATUSES = [400, 409, 422];

	/**
	 * The subject an anonymous forward asserts: nobody, at the lowest trust.
	 */
	private const ANONYMOUS_SUBJECT = ['subjectRef' => '', 'audience' => 'anonymous', 'organisation' => '', 'trust' => 'low'];

	/**
	 * Constructor.
	 *
	 * @param PortalActionForwarderInterface $forwarder Sends the forward through the instance loopback.
	 * @param PortalRateLimitInterface|null  $rateLimit Limits anonymous submits per visitor address.
	 * @param RemoteFormDestinations|null    $remotes   The administrator's allowed remote destinations.
	 * @param RemoteFormPost|null            $remote    Posts to an allowed remote instance, server side.
	 * @param SubmitFailureLog|null          $failures  Gives a failed remote post its error code and log line.
	 */
	public function __construct(
		private readonly PortalActionForwarderInterface $forwarder,
		private readonly ?PortalRateLimitInterface $rateLimit = null,
		private readonly ?RemoteFormDestinations $remotes = null,
		private readonly ?RemoteFormPost $remote = null,
		private readonly ?SubmitFailureLog $failures = null,
	) {
	}//end __construct()

	/**
	 * Why a remote destination is refused, or null when the administrator
	 * allowed it. Without the allowlist every remote is refused.
	 *
	 * @param array<string, mixed> $destination The endpoint destination naming a remote.
	 *
	 * @return string|null The finding.
	 *
	 * @spec openspec/changes/site-form-posts-to-an-allowed-remote-endpoint/specs/landing-page-provisioning/spec.md#requirement-a-site-form-may-post-to-an-allowed-remote-endpoint-req-lfe-004
	 */
	public function remoteFinding(array $destination): ?string {
		if ($this->remotes === null) {
			return 'Remote form destinations are not available on this instance.';
		}

		return $this->remotes->finding(destination: $destination);
	}//end remoteFinding()

	/**
	 * Whether an action's destination is an instance-local endpoint.
	 *
	 * @param array<string, mixed> $action The matched landing-page action.
	 *
	 * @return bool
	 *
	 * @spec openspec/changes/archive/2026-11-30-landing-form-posts-to-an-app-endpoint/specs/landing-page-provisioning/spec.md#requirement-a-landing-page-form-may-post-to-an-app-endpoint-on-this-instance-req-lfe-001
	 */
	public function isEndpointDestination(array $action): bool {
		return (new LocalEndpoint())->endpointOf(destination: ($action['destination'] ?? null)) !== null;
	}//end isEndpointDestination()

	/**
	 * Forward the answers to the endpoint and answer the visitor: the
	 * endpoint's body on 2xx, its messages on a refusal, else try again later.
	 * Past the visitor's limit portaliq answers 429 and calls nothing.
	 *
	 * @param array<string, mixed> $action  The matched landing-page action.
	 * @param array<string, mixed> $answers The whitelisted answers.
	 *
	 * @return JSONResponse
	 *
	 * @spec openspec/changes/archive/2026-11-30-landing-form-posts-to-an-app-endpoint/specs/landing-page-provisioning/spec.md#requirement-the-endpoints-answer-is-the-visitors-answer-req-lfe-002
	 */
	public function submit(array $action, array $answers): JSONResponse {
		$limited = $this->rateLimit?->refusal(endpoint: self::RATE_LIMIT_ENDPOINT, subject: null);
		if ($limited !== null) {
			return $limited;
		}

		$destination = (array)$action['destination'];
		if (array_key_exists('remote', $destination) === true) {
			return $this->submitRemote(action: $action, answers: $answers);
		}

		$response = $this->send(endpoint: (string)$destination['endpoint'], body: $this->body(destination: $destination, answers: $answers));
		if ($response === null) {
			return $this->tryAgainLater();
		}

		return $this->answer(response: $response);
	}//end submit()

	/**
	 * Post the answers to an allowed remote instance and answer the visitor.
	 * A remote that is not on the administrator's list is refused and nothing
	 * is posted.
	 *
	 * @param array<string, mixed> $action  The matched landing-page action, its destination remote.
	 * @param array<string, mixed> $answers The whitelisted answers.
	 *
	 * @return JSONResponse
	 *
	 * @spec openspec/changes/site-form-posts-to-an-allowed-remote-endpoint/specs/landing-page-provisioning/spec.md#requirement-a-site-form-may-post-to-an-allowed-remote-endpoint-req-lfe-004
	 */
	private function submitRemote(array $action, array $answers): JSONResponse {
		$destination = (array)$action['destination'];
		$url         = $this->remotes?->urlOf(destination: $destination);
		if ($url === null || $this->remote === null) {
			$finding = ($this->remotes?->finding(destination: $destination) ?? 'Remote form destinations are not available.');
			return new JSONResponse(['error' => 'destination_not_allowed', 'errors' => ['_form' => $finding]], Http::STATUS_UNPROCESSABLE_ENTITY);
		}

		$response = $this->remote->post(url: $url, body: $this->body(destination: $destination, answers: $answers));

		return $this->remoteAnswer(response: $response, action: $action);
	}//end submitRemote()

	/**
	 * The visitor's answer for what the remote answered. When nothing usable
	 * came back, the "try again later" answer carries the code of its entry in
	 * the submit failure log (REQ-FGV-003).
	 *
	 * @param IResponse|null       $response What the remote answered, null when nothing.
	 * @param array<string, mixed> $action   The matched action, its destination remote.
	 *
	 * @return JSONResponse
	 *
	 * @spec openspec/changes/site-form-posts-to-an-allowed-remote-endpoint/specs/landing-page-provisioning/spec.md#requirement-a-site-form-may-post-to-an-allowed-remote-endpoint-req-lfe-004
	 */
	private function remoteAnswer(?IResponse $response, array $action): JSONResponse {
		$answer = $this->tryAgainLater();
		if ($response !== null) {
			$answer = $this->answer(response: $response);
		}

		if ($answer->getStatus() !== Http::STATUS_SERVICE_UNAVAILABLE || $this->failures === null) {
			return $answer;
		}

		$code = $this->failures->record(
			binding: ['portal' => (string)($action['portal'] ?? ''), 'route' => (string)($action['route'] ?? ''), 'title' => (string)($action['title'] ?? '')],
			status: ($response?->getStatusCode() ?? 0),
			message: 'remote form post to '.trim((string)($action['destination']['remote'] ?? '')).' failed'
		);

		return $answer->setData(['error' => 'try_again_later', 'code' => $code]);
	}//end remoteAnswer()

	/**
	 * The forwarded body: the answers, the destination's `fixed` values over
	 * them, wrapped under `bodyKey` when it names one.
	 *
	 * @param array<string, mixed> $destination The endpoint destination.
	 * @param array<string, mixed> $answers     The whitelisted answers.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/changes/archive/2026-11-30-landing-form-posts-to-an-app-endpoint/specs/landing-page-provisioning/spec.md#requirement-a-landing-page-form-may-post-to-an-app-endpoint-on-this-instance-req-lfe-001
	 */
	public function body(array $destination, array $answers): array {
		$body = array_merge($answers, (array)($destination['fixed'] ?? []));

		$bodyKey = ($destination['bodyKey'] ?? null);
		if (is_string($bodyKey) === true && $bodyKey !== '') {
			return [$bodyKey => $body];
		}

		return $body;
	}//end body()

	/**
	 * Send the forward as an anonymous POST; null when it did not arrive.
	 *
	 * @param string               $endpoint The instance-local endpoint.
	 * @param array<string, mixed> $body     The forwarded body.
	 *
	 * @return IResponse|null
	 */
	private function send(string $endpoint, array $body): ?IResponse {
		try {
			return $this->forwarder->forward(
				action: ['endpoint' => $endpoint, 'method' => 'POST'],
				subject: self::ANONYMOUS_SUBJECT,
				whitelisted: $body
			);
		} catch (Throwable) {
			// No signing key, or a failure before the transport: the request
			// did not arrive, which is what the visitor is told.
			return null;
		}
	}//end send()

	/**
	 * The visitor's answer for what the endpoint answered.
	 *
	 * @param IResponse $response The endpoint's answer.
	 *
	 * @return JSONResponse
	 *
	 * @spec openspec/changes/archive/2026-11-30-landing-form-posts-to-an-app-endpoint/specs/landing-page-provisioning/spec.md#requirement-the-endpoints-answer-is-the-visitors-answer-req-lfe-002
	 */
	private function answer(IResponse $response): JSONResponse {
		$status = $response->getStatusCode();
		if ($status >= 200 && $status < 300) {
			return new JSONResponse(['object' => $this->forwarder->decodeBody(response: $response)]);
		}

		if (in_array($status, self::REFUSING_STATUSES, true) === true) {
			$errors = $this->errorsOf(body: $this->forwarder->decodeBody(response: $response));
			if ($errors !== []) {
				// The same shape as a destination's 422 (DestinationRefusal).
				return new JSONResponse(['error' => 'refused_by_destination', 'errors' => $errors], Http::STATUS_UNPROCESSABLE_ENTITY);
			}
		}

		return $this->tryAgainLater();
	}//end answer()

	/**
	 * The endpoint's messages: per field where its body names `errors` as a
	 * field map, else its `message` above the form (`_form`).
	 *
	 * @param array<mixed> $body The endpoint's decoded body.
	 *
	 * @return array<string, string>
	 */
	private function errorsOf(array $body): array {
		$errors = $this->fieldErrors(body: $body);
		if ($errors === [] && is_string($body['message'] ?? null) === true && $body['message'] !== '') {
			$errors['_form'] = $body['message'];
		}

		return $errors;
	}//end errorsOf()

	/**
	 * The per-field messages of an endpoint's `errors` map: named fields with a text message.
	 *
	 * @param array<mixed> $body The endpoint's decoded body.
	 *
	 * @return array<string, string>
	 */
	private function fieldErrors(array $body): array {
		$errors = [];
		foreach ((array)($body['errors'] ?? []) as $field => $message) {
			if (is_string($field) === true && $field !== '' && is_string($message) === true && $message !== '') {
				$errors[$field] = $message;
			}
		}

		return $errors;
	}//end fieldErrors()

	/**
	 * The refusal that keeps the answers and says to try again later.
	 *
	 * @return JSONResponse
	 */
	private function tryAgainLater(): JSONResponse {
		// The same shape as an unanswered destination submit (DestinationRefusal).
		return new JSONResponse(['error' => 'try_again_later'], Http::STATUS_SERVICE_UNAVAILABLE);
	}//end tryAgainLater()
}//end class
