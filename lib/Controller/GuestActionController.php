<?php

/**
 * Portaliq Guest Action Controller
 *
 * The two public routes behind the guest page for signed links
 * (identity-guest-page-for-signed-links D3). A person without a portal
 * account holds a link a contributing app signed and mailed them; the page
 * posts its token here and portaliq forwards it to the action the app
 * declared for the `guest` audience. Portaliq verifies nothing about the
 * token, the app that signed it does, and nothing here creates an account or
 * a session.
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
 * @spec openspec/changes/archive/2026-10-01-identity-guest-page-for-signed-links/tasks.md#T02
 */

declare(strict_types=1);

namespace OCA\Portaliq\Controller;

use OCA\Portaliq\Kernel\AppIdentity;
use OCA\Portaliq\Kernel\Contracts\AuditTrailServiceInterface;
use OCA\Portaliq\Kernel\Contracts\GuestActionRegistryInterface;
use OCA\Portaliq\Kernel\Contracts\PortalActionForwarderInterface;
use OCA\Portaliq\Kernel\Contracts\PortalResolverInterface;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\AnonRateLimit;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\Attribute\PublicPage;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;
use OCA\Portaliq\Kernel\Contracts\RequestedPortalInterface;
use OCA\Portaliq\Kernel\Contracts\RequiredFieldsGuardInterface;

/**
 * Forwards one declared guest action, or its preview, for a signed token.
 *
 * @spec openspec/changes/archive/2026-10-01-identity-guest-page-for-signed-links/tasks.md#T02
 */
class GuestActionController extends Controller {
	/**
	 * The longest token accepted; a signed link is far shorter.
	 */
	private const MAX_TOKEN_LENGTH = 2048;

	/**
	 * Constructor.
	 *
	 * @param IRequest $request The request.
	 * @param GuestActionRegistryInterface $registry Finds the declared guest action.
	 * @param PortalActionForwarderInterface $forwarder Forwards with the signed assertion.
	 * @param PortalResolverInterface $portals Resolves the serving portal for its organisation.
	 * @param AuditTrailServiceInterface $auditor Records each forward with the token's hash.
	 * @param RequestedPortalInterface $requestedPortal The RequestedPortal helper.
	 * @param RequiredFieldsGuardInterface $requiredFieldsGuard The RequiredFieldsGuard helper.
	 */
	public function __construct(
		IRequest $request,
		private readonly GuestActionRegistryInterface $registry,
		private readonly PortalActionForwarderInterface $forwarder,
		private readonly PortalResolverInterface $portals,
		private readonly AuditTrailServiceInterface $auditor,
		private readonly RequestedPortalInterface $requestedPortal,
		private readonly RequiredFieldsGuardInterface $requiredFieldsGuard,
	) {
		parent::__construct(appName: AppIdentity::APP_ID, request: $request);
	}//end __construct()

	/**
	 * Forward the token to the action's preview endpoint and relay the answer:
	 * what the link is for and whether the act is still possible.
	 *
	 * @param string $appId The contributing app.
	 * @param string $actionId The declared guest action.
	 *
	 * @return JSONResponse The relayed answer, or 400 / 404 / 502.
	 *
	 * @spec openspec/changes/archive/2026-10-01-identity-guest-page-for-signed-links/tasks.md#T02
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 20, period: 60)]
	public function preview(string $appId, string $actionId): JSONResponse {
		$token = $this->token();
		if ($token === null) {
			return new JSONResponse(['error' => 'token_missing'], Http::STATUS_BAD_REQUEST);
		}

		$action = $this->registry->guestAction(appId: $appId, actionId: $actionId);
		if ($action === null || is_string(($action['previewEndpoint'] ?? null)) === false) {
			return $this->notFound();
		}

		$preview = ['endpoint' => $action['previewEndpoint'], 'method' => 'POST'];

		$answer = $this->relay(
			action: $preview,
			call: [
				'appId'   => $appId,
				'auditAs' => $actionId . ':preview',
				'token'   => $token,
				'body'    => [(string)$action['tokenField'] => $token],
			]
		);
		if ($answer->getStatus() === Http::STATUS_BAD_GATEWAY) {
			return $answer;
		}

		// The page shows the app's summary next to what the action declares:
		// its button label, confirmation, fields, never its endpoints.
		return new JSONResponse(
			['preview' => $answer->getData(), 'action' => $this->declaration(action: $action)],
			$answer->getStatus()
		);
	}//end preview()

	/**
	 * What the guest page may know of an action: the texts it shows and the
	 * fields it asks for, without the token field and without any endpoint.
	 *
	 * @param array<string, mixed> $action The declared guest action.
	 *
	 * @return array<string, mixed>
	 */
	private function declaration(array $action): array {
		$fields      = $this->declaredFields(action: $action);
		$declaration = ['fields' => $fields] + $this->declaredTexts(action: $action);

		$configs = $this->declaredConfigs(action: $action, fields: $fields);
		if ($configs !== []) {
			$declaration['fieldConfigs'] = $configs;
		}

		return $declaration;
	}//end declaration()

	/**
	 * The fields the action asks for, without the token field.
	 *
	 * @param array<string, mixed> $action The declared guest action.
	 *
	 * @return array<int, string>
	 */
	private function declaredFields(array $action): array {
		$tokenField = (string)$action['tokenField'];
		return array_values(
			array_filter(
				(array)($action['fields'] ?? []),
				static fn ($field) => is_string($field) === true && $field !== $tokenField
			)
		);
	}//end declaredFields()

	/**
	 * The action's label, confirmation and success texts it declares.
	 *
	 * @param array<string, mixed> $action The declared guest action.
	 *
	 * @return array<string, string>
	 */
	private function declaredTexts(array $action): array {
		$texts = [];
		foreach (['label', 'confirmText', 'successText'] as $key) {
			if (is_string(($action[$key] ?? null)) === true) {
				$texts[$key] = $action[$key];
			}
		}

		return $texts;
	}//end declaredTexts()

	/**
	 * The field configs of the fields the page asks for.
	 *
	 * @param array<string, mixed> $action The declared guest action.
	 * @param array<int, string>   $fields The fields the page asks for.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	private function declaredConfigs(array $action, array $fields): array {
		$configs = [];
		foreach ((array)($action['fieldConfigs'] ?? []) as $field => $config) {
			if (in_array($field, $fields, true) === true && is_array($config) === true) {
				$configs[$field] = $config;
			}
		}

		return $configs;
	}//end declaredConfigs()

	/**
	 * Forward the confirmed act: the declared fields only, with the token
	 * stamped under the action's `tokenField` over any client value.
	 *
	 * @param string $appId The contributing app.
	 * @param string $actionId The declared guest action.
	 *
	 * @return JSONResponse The relayed answer, or 400 / 404 / 502.
	 *
	 * @spec openspec/changes/archive/2026-10-01-identity-guest-page-for-signed-links/tasks.md#T02
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 20, period: 60)]
	public function act(string $appId, string $actionId): JSONResponse {
		$token = $this->token();
		if ($token === null) {
			return new JSONResponse(['error' => 'token_missing'], Http::STATUS_BAD_REQUEST);
		}

		$action = $this->registry->guestAction(appId: $appId, actionId: $actionId);
		if ($action === null) {
			return $this->notFound();
		}

		return $this->guardedRelay(action: $action, appId: $appId, actionId: $actionId, token: $token);
	}//end act()

	/**
	 * Forward the act unless a required field is missing.
	 *
	 * @param array<string, mixed> $action   The declared guest action.
	 * @param string               $appId    The contributing app.
	 * @param string               $actionId The declared guest action's id.
	 * @param string               $token    The signed token.
	 *
	 * @return JSONResponse
	 *
	 * @spec openspec/changes/archive/2026-10-01-identity-guest-page-for-signed-links/tasks.md#T02
	 */
	private function guardedRelay(array $action, string $appId, string $actionId, string $token): JSONResponse {
		$body = $this->actBody(action: $action, token: $token);

		// The action's required fields (REQ-SMF-024): refused before the audit
		// and the forward.
		$missing = $this->requiredFieldsGuard->refusal(action: $action, body: $body);
		if ($missing !== null) {
			return $missing;
		}

		return $this->relay(
			action: $action,
			call: ['appId' => $appId, 'auditAs' => $actionId, 'token' => $token, 'body' => $body]
		);
	}//end guardedRelay()

	/**
	 * The declared fields the request carries, with the token stamped under
	 * the action's `tokenField` over any client value.
	 *
	 * @param array<string, mixed> $action The declared guest action.
	 * @param string               $token  The signed token.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/changes/archive/2026-10-01-identity-guest-page-for-signed-links/tasks.md#T02
	 */
	private function actBody(array $action, string $token): array {
		$body = [];
		foreach ((array)($action['fields'] ?? []) as $field) {
			if (is_string($field) === false) {
				continue;
			}

			$value = $this->request->getParam($field);
			if ($value !== null) {
				$body[$field] = $value;
			}
		}

		$body[(string)$action['tokenField']] = $token;
		return $body;
	}//end actBody()

	/**
	 * Audit, forward with a guest subject, and relay status and body. An
	 * answer's `redirectUrl` reaches the page only when it is `https`.
	 *
	 * @param array<string, mixed> $action The action (or preview) to forward to.
	 * @param array{appId: string, auditAs: string, token: string, body: array<string, mixed>} $call The contributing app, the action id the audit row names, the signed token and the whole forwarded body.
	 *
	 * @return JSONResponse
	 *
	 * @spec openspec/changes/archive/2026-10-01-identity-guest-page-for-signed-links/tasks.md#T02
	 */
	private function relay(array $action, array $call): JSONResponse {
		['appId' => $appId, 'auditAs' => $auditAs, 'token' => $token, 'body' => $body] = $call;
		$subject = $this->guestSubject(token: $token);

		$this->auditor->record(
			verb: 'forward',
			fact: [
				'subjectRef' => $subject['subjectRef'],
				'organisation' => $subject['organisation'],
				'register' => $appId,
				'schema' => $auditAs,
				'id' => '',
				'jti' => $subject['jti'],
			],
		);

		$response = $this->forwarder->forward(action: $action, subject: $subject, whitelisted: $body);
		if ($response === null) {
			// Transport failure: 502, or 504 when the app did not answer in
			// time (action-forward-survives-a-slow-answer).
			return $this->forwarder->failureResponse();
		}

		$decoded = $this->forwarder->decodeBody(response: $response);
		if (array_key_exists('redirectUrl', $decoded) === true
			&& (is_string($decoded['redirectUrl']) === false || str_starts_with($decoded['redirectUrl'], 'https://') === false)
		) {
			unset($decoded['redirectUrl']);
		}

		return new JSONResponse($decoded, $response->getStatusCode());
	}//end relay()

	/**
	 * The guest subject of design D3: a hashed token as the subject, audience
	 * `guest`, trust `low`, the serving portal's organisation and a fresh jti.
	 *
	 * @param string $token The signed token.
	 *
	 * @return array{subjectRef: string, audience: string, organisation: string, trust: string, jti: string}
	 */
	private function guestSubject(string $token): array {
		$site = $this->portals->resolve(request: $this->request, portalSlug: $this->requestedPortal->slug(request: $this->request));

		return [
			'subjectRef' => 'guest:' . hash('sha256', $token),
			'audience' => GuestActionRegistryInterface::GUEST_AUDIENCE,
			'organisation' => (string)($site['organisation'] ?? ''),
			'trust' => 'low',
			'jti' => bin2hex(random_bytes(16)),
		];
	}//end guestSubject()

	/**
	 * The posted token, or null when it is missing, not a string or too long.
	 *
	 * @return string|null
	 */
	private function token(): ?string {
		$token = $this->request->getParam('token');
		if (is_string($token) === false || $token === '' || strlen($token) > self::MAX_TOKEN_LENGTH) {
			return null;
		}

		return $token;
	}//end token()

	/**
	 * The one refusal for an unknown app, an unknown action and an action
	 * without a preview, so the route is no oracle (REQ-GST-003).
	 *
	 * @return JSONResponse
	 */
	private function notFound(): JSONResponse {
		return new JSONResponse(['error' => 'not_found'], Http::STATUS_NOT_FOUND);
	}//end notFound()
}//end class
