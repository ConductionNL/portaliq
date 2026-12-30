<?php

/**
 * Push Subscription Controller
 *
 * Guardian self-service: subscribe/unsubscribe a Web Push endpoint
 * (push-notifications-quiet-hours). Guarded by `PortalAuthMiddleware` via
 * the `PortalProtected` marker; the subject is read from the validated
 * bearer, never from a client parameter.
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
 * @spec openspec/changes/archive/2026-09-28-push-notifications-quiet-hours/design.md#api-design
 */

declare(strict_types=1);

namespace OCA\Portaliq\Controller;

use OCA\OpenRegister\Kernel\Contracts\Value\ObjectFindTarget;
use OCA\OpenRegister\Kernel\Contracts\Value\ObjectSaveOptions;
use OCA\Portaliq\Auth\PortalProtected;
use OCA\Portaliq\Kernel\AppIdentity;
use OCA\Portaliq\Kernel\Contracts\BearerSessionResolverInterface;
use OCA\Portaliq\Service\ObjectRowNormaliser;
use OCA\Portaliq\Service\ObjectServiceLookup;
use OCA\Portaliq\Service\PagedObjectReads;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\AnonRateLimit;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\Attribute\PublicPage;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * @spec openspec/changes/archive/2026-09-28-push-notifications-quiet-hours/design.md#api-design
 *
 * @SuppressWarnings(PHPMD.CouplingBetweenObjects) -- the count includes the route attributes
 *   (NoAdminRequired, NoCSRFRequired, ...) a controller declares.
 */
class PushSubscriptionController extends Controller implements PortalProtected {
	use ObjectRowNormaliser;
	use ObjectServiceLookup;
	use PagedObjectReads;

	private const OBJECT_SERVICE = 'OCA\\OpenRegister\\Service\\ObjectService';

	private const REGISTER = 'portaliq';

	private const SCHEMA = 'pushSubscription';

	/**
	 * The browsers' push services an endpoint may point at (a host is one of
	 * these or a sub-domain of one). Once a real Web Push sender replaces the
	 * logging one, the server calls the stored endpoint, so it must never be
	 * an address the caller chose freely.
	 */
	private const PUSH_SERVICE_HOSTS = [
		'fcm.googleapis.com',
		'updates.push.services.mozilla.com',
		'push.apple.com',
		'notify.windows.com',
	];

	/**
	 * Constructor.
	 *
	 * @param IRequest $request The request.
	 * @param BearerSessionResolverInterface $session Resolves the subject from the bearer.
	 * @param ContainerInterface $container For resolving OpenRegister services.
	 * @param LoggerInterface $logger The logger.
	 */
	public function __construct(
		IRequest $request,
		private readonly BearerSessionResolverInterface $session,
		private readonly ContainerInterface $container,
		private readonly LoggerInterface $logger,
	) {
		parent::__construct(appName: AppIdentity::APP_ID, request: $request);
	}//end __construct()

	/**
	 * Subscribe the calling guardian's push endpoint.
	 *
	 * @param string $endpoint The push endpoint URL.
	 * @param array<string, mixed> $keys `{p256dh, auth}`.
	 * @param string $deviceRef Optional device reference.
	 *
	 * @return JSONResponse 204 on success, 400 for an endpoint that is not an
	 *                      https address of a known push service, 401 without
	 *                      a resolved subject.
	 *
	 * @spec openspec/changes/archive/2026-09-28-push-notifications-quiet-hours/design.md#api-design
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 20, period: 60)]
	public function subscribe(string $endpoint, array $keys = [], string $deviceRef = ''): JSONResponse {
		$subject = $this->subject();
		if ($subject === null) {
			return new JSONResponse(['error' => 'unauthorized'], Http::STATUS_UNAUTHORIZED);
		}

		if ($this->isPushServiceEndpoint(endpoint: $endpoint) === false) {
			return new JSONResponse(['error' => 'invalid_request'], Http::STATUS_BAD_REQUEST);
		}

		$objectService = $this->objectService();
		if ($objectService === null) {
			return new JSONResponse(['error' => 'server_error'], Http::STATUS_INTERNAL_SERVER_ERROR);
		}

		$subjectRef = (string)($subject['subjectRef'] ?? '');
		$existingId = $this->findExistingId(objectService: $objectService, subjectRef: $subjectRef, endpoint: $endpoint);
		$subscription = ['subjectRef' => $subjectRef, 'endpoint' => $endpoint, 'keys' => $keys, 'deviceRef' => $deviceRef];

		return $this->saveSubscription(objectService: $objectService, subscription: $subscription, existingId: $existingId);
	}//end subscribe()

	/**
	 * Store one push subscription, over the existing one when there is one.
	 *
	 * @param object               $objectService The OpenRegister object service.
	 * @param array<string, mixed> $subscription  The subject, endpoint, keys and device.
	 * @param string|null          $existingId    The id of the stored subscription, or null.
	 *
	 * @return JSONResponse 204 when stored, 500 when the save failed.
	 */
	private function saveSubscription(object $objectService, array $subscription, ?string $existingId): JSONResponse {
		try {
			$objectService->saveObject(
				object: $subscription + ['createdAt' => gmdate('c'), 'active' => true],
				options: new ObjectSaveOptions(
					target: new ObjectFindTarget(register: self::REGISTER, schema: self::SCHEMA),
					uuid: $existingId
				),
				_rbac: false,
				_multitenancy: false
			);
		} catch (Throwable $e) {
			$this->logger->warning('Portaliq: push subscription save failed', ['reason' => $e->getMessage()]);
			return new JSONResponse(['error' => 'server_error'], Http::STATUS_INTERNAL_SERVER_ERROR);
		}

		return new JSONResponse([], Http::STATUS_NO_CONTENT);
	}//end saveSubscription()

	/**
	 * Deactivate the calling guardian's own subscription for an endpoint.
	 * The row is kept (not deleted) so its history is auditable — only
	 * `active` flips to false.
	 *
	 * @param string $endpoint The push endpoint URL.
	 *
	 * @return JSONResponse 204 on success (including "was not subscribed"), 401 without a resolved subject.
	 *
	 * @spec openspec/changes/archive/2026-09-28-push-notifications-quiet-hours/design.md#api-design
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 20, period: 60)]
	public function unsubscribe(string $endpoint): JSONResponse {
		$subject = $this->subject();
		if ($subject === null) {
			return new JSONResponse(['error' => 'unauthorized'], Http::STATUS_UNAUTHORIZED);
		}

		$objectService = $this->objectService();
		if ($objectService === null) {
			return new JSONResponse(['error' => 'server_error'], Http::STATUS_INTERNAL_SERVER_ERROR);
		}

		$subjectRef = (string)($subject['subjectRef'] ?? '');
		$existingId = $this->findExistingId(objectService: $objectService, subjectRef: $subjectRef, endpoint: $endpoint);
		if ($existingId === null) {
			// Nothing to deactivate — the end state the caller wants is
			// already true, so this is a success, not a 404.
			return new JSONResponse([], Http::STATUS_NO_CONTENT);
		}

		try {
			$objectService->saveObject(
				object: ['subjectRef' => $subjectRef, 'endpoint' => $endpoint, 'active' => false],
				options: new ObjectSaveOptions(
					target: new ObjectFindTarget(register: self::REGISTER, schema: self::SCHEMA),
					uuid: $existingId
				),
				_rbac: false,
				_multitenancy: false
			);
		} catch (Throwable $e) {
			$this->logger->warning('Portaliq: push unsubscribe save failed', ['reason' => $e->getMessage()]);
			return new JSONResponse(['error' => 'server_error'], Http::STATUS_INTERNAL_SERVER_ERROR);
		}

		return new JSONResponse([], Http::STATUS_NO_CONTENT);
	}//end unsubscribe()

	/**
	 * Whether an endpoint is an https address on one of the browsers' push
	 * services.
	 *
	 * @param string $endpoint The push endpoint URL.
	 *
	 * @return bool
	 */
	private function isPushServiceEndpoint(string $endpoint): bool {
		if (strtolower((string)parse_url($endpoint, PHP_URL_SCHEME)) !== 'https') {
			return false;
		}

		$host = strtolower((string)parse_url($endpoint, PHP_URL_HOST));
		foreach (self::PUSH_SERVICE_HOSTS as $service) {
			if ($host === $service || str_ends_with($host, '.' . $service) === true) {
				return true;
			}
		}

		return false;
	}//end isPushServiceEndpoint()

	/**
	 * The id of an existing subscription for this subject+endpoint, if any.
	 *
	 * @param object $objectService OpenRegister's ObjectService.
	 * @param string $subjectRef The subject's own subjectRef.
	 * @param string $endpoint The push endpoint URL.
	 *
	 * @return string|null
	 */
	private function findExistingId(object $objectService, string $subjectRef, string $endpoint): ?string {
		$rows = $this->subscriptionRows(objectService: $objectService, subjectRef: $subjectRef, endpoint: $endpoint);
		if (is_array($rows) === false) {
			return null;
		}

		return $this->matchingId(rows: $rows, subjectRef: $subjectRef, endpoint: $endpoint);
	}//end findExistingId()

	/**
	 * The subscription rows filtered on subject and endpoint, or null when the lookup failed.
	 *
	 * @param object $objectService OpenRegister's ObjectService.
	 * @param string $subjectRef    The subject's own subjectRef.
	 * @param string $endpoint      The push endpoint URL.
	 *
	 * @return array<int, mixed>|null
	 */
	private function subscriptionRows(object $objectService, string $subjectRef, string $endpoint): array|null {
		try {
			$rows = $this->readEveryPage(
				objectService: $objectService,
				register: self::REGISTER,
				schema: self::SCHEMA,
				filters: ['subjectRef' => $subjectRef, 'endpoint' => $endpoint]
			);
		} catch (Throwable $e) {
			$this->logger->warning('Portaliq: push subscription lookup failed', ['reason' => $e->getMessage()]);
			return null;
		}

		return $rows;
	}//end subscriptionRows()

	/**
	 * The id of the first row that really is this subject's subscription for this endpoint.
	 *
	 * @param array<mixed> $rows       The filtered rows.
	 * @param string       $subjectRef The subject's own subjectRef.
	 * @param string       $endpoint   The push endpoint URL.
	 *
	 * @return string|null
	 */
	private function matchingId(array $rows, string $subjectRef, string $endpoint): string|null {
		foreach ($rows as $row) {
			$normalised = $this->normalise(row: $row);
			if ($normalised === null) {
				continue;
			}

			if ($this->isSubscriptionOf(row: $normalised, subjectRef: $subjectRef, endpoint: $endpoint) === true) {
				return $this->rowId(row: $normalised);
			}
		}

		return null;
	}//end matchingId()

	/**
	 * Whether the row is the subject's subscription for the endpoint.
	 *
	 * @param array<string, mixed> $row        The normalised row.
	 * @param string               $subjectRef The subject's own subjectRef.
	 * @param string               $endpoint   The push endpoint URL.
	 *
	 * @return bool
	 */
	private function isSubscriptionOf(array $row, string $subjectRef, string $endpoint): bool {
		return (string)($row['subjectRef'] ?? '') === $subjectRef && (string)($row['endpoint'] ?? '') === $endpoint;
	}//end isSubscriptionOf()

	/**
	 * The row's id/uuid, from a flat property or its `@self` envelope.
	 *
	 * @param array<string, mixed> $row The row.
	 *
	 * @return string|null
	 */
	private function rowId(array $row): ?string {
		if (isset($row['id']) === true) {
			return (string)$row['id'];
		}

		$self = $row['@self'] ?? [];
		if (is_array($self) === true && isset($self['id']) === true) {
			return (string)$self['id'];
		}

		return null;
	}//end rowId()

	/**
	 * Resolve the subject from the bearer (fail-closed).
	 *
	 * @return array<string, mixed>|null
	 */
	private function subject(): ?array {
		return $this->session->resolveFromBearer($this->request->getHeader('Authorization'));
	}//end subject()
}//end class
