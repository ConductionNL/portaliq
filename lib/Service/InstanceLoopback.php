<?php

/**
 * Portaliq Instance Loopback
 *
 * The one way portaliq sends a request to its own Nextcloud instance: the task
 * seam on openregister, an endpoint action on a leaf app, the availability
 * probe. Those calls used the instance's public absolute URL, and behind a
 * port mapping (docker -p 8090:80), a reverse proxy or split DNS that address
 * does not answer from inside the server: every call failed with cURL error 7
 * and residents read "Uw taken konden niet worden geladen".
 *
 * Resolution order, per call:
 *  1. the internal base URL an administrator configured (app config
 *     `portaliq` / `internal_base_url`), when it is a valid http(s) address;
 *  2. otherwise the absolute URL, exactly as before;
 *  3. when (2) fails before any HTTP answer (DNS, refused, unreachable, a
 *     connect timeout), a retry on each address this server may answer on
 *     from inside itself (LoopbackOrigins: the address and port PHP was
 *     reached on, 127.0.0.1 on that port, overwrite.cli.url, 127.0.0.1),
 *     with the same path and the original `Host` header, so trusted_domains
 *     and routing still match. The first address that answers ends the
 *     retries. A real HTTP answer, whatever its status, is never retried.
 *
 * The address that worked is remembered for the rest of this PHP request
 * (the service is shared per request) and never across requests.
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
 * @spec openspec/specs/instance-loopback/spec.md#requirement-every-call-to-this-instance-goes-through-one-loopback-service
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service;

use OCA\Portaliq\Kernel\AppIdentity;
use OCP\Http\Client\IClient;
use OCP\Http\Client\IClientService;
use OCP\Http\Client\IResponse;
use OCP\IURLGenerator;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Sends a request to this instance, with a configured address, the absolute
 * URL and a loopback fallback.
 *
 * @spec openspec/specs/instance-loopback/spec.md#requirement-every-call-to-this-instance-goes-through-one-loopback-service
 */
class InstanceLoopback {
	/**
	 * cURL errors raised before a connection exists: couldn't resolve proxy (5),
	 * couldn't resolve host (6), couldn't connect (7), TLS handshake failed (35).
	 * Nothing of the request reached the server, so a retry cannot apply it twice.
	 */
	private const CONNECT_PHASE_ERRORS = [5, 6, 7, 35];

	/**
	 * cURL's timeout error. Before a connection it is a connect timeout and
	 * safe to retry; after one the request may have been applied, so it is not.
	 */
	private const CURL_TIMEOUT = 28;

	/**
	 * The address that answered in this request: 'absolute', or the loopback
	 * origin that answered. Null until a call has gone through.
	 *
	 * @var string|null
	 */
	private ?string $workingRoute = null;

	/**
	 * Constructor.
	 *
	 * @param IClientService $clientService Nextcloud's HTTP client factory.
	 * @param IURLGenerator $urlGenerator Builds the instance's absolute URL.
	 * @param InternalBaseUrl $internalBaseUrl The optional address an administrator set.
	 * @param LoggerInterface $logger Reports the fallback and a double failure.
	 * @param LoopbackOrigins|null $loopbackOrigins The addresses to retry on; without it only 127.0.0.1.
	 */
	public function __construct(
		private readonly IClientService $clientService,
		private readonly IURLGenerator $urlGenerator,
		private readonly InternalBaseUrl $internalBaseUrl,
		private readonly LoggerInterface $logger,
		private readonly ?LoopbackOrigins $loopbackOrigins = null,
	) {
	}//end __construct()

	/**
	 * Send one request to this instance.
	 *
	 * The caller's options travel unchanged, plus `allow_local_address` (the
	 * target is this server by construction) and, on the configured and the
	 * loopback address, the original `Host` header. Callers keep their own
	 * headers: nothing is added that the caller did not set, and nothing of
	 * the incoming request is forwarded.
	 *
	 * @param string $method The HTTP method (GET, POST, PUT, PATCH, DELETE).
	 * @param string $path A path on this instance, as linkToRoute() returns it
	 *                     or as getAbsoluteURL() accepts it.
	 * @param array<string, mixed> $options Nextcloud HTTP client options.
	 *
	 * @return IResponse Any HTTP answer, whatever its status.
	 *
	 * @throws Throwable When no address answered (the first transport failure).
	 *
	 * @spec openspec/specs/instance-loopback/spec.md#requirement-a-transport-failure-on-the-absolute-url-is-retried-on-the-addresses-this-server-answers-on
	 */
	public function request(string $method, string $path, array $options = []): IResponse {
		$absolute = $this->urlGenerator->getAbsoluteURL($this->frontControllerPath(path: $path));
		$options['nextcloud'] = array_merge((array)($options['nextcloud'] ?? []), ['allow_local_address' => true]);

		$configured = $this->internalBaseUrl->configured();
		if ($configured !== '') {
			return $this->send(
				method: $method,
				url: $configured . $this->instancePath(absolute: $absolute),
				options: $this->withHost(options: $options, absolute: $absolute)
			);
		}

		if ($this->workingRoute !== null && $this->workingRoute !== 'absolute') {
			return $this->sendLoopback(origin: $this->workingRoute, method: $method, absolute: $absolute, options: $options);
		}

		return $this->sendAbsolute(method: $method, absolute: $absolute, options: $options);
	}//end request()

	/**
	 * An app path as this instance routes it.
	 *
	 * A bare app path (`/apps/keepiq/api/...`) reaches the app only through
	 * index.php when the instance has no pretty URLs, so it gets the
	 * `/index.php` prefix then. The instance's own route URLs tell which case
	 * holds. Any other path travels unchanged.
	 *
	 * @param string $path A path on this instance.
	 *
	 * @return string The path to send.
	 *
	 * @spec openspec/specs/instance-loopback/spec.md#requirement-an-app-path-reaches-the-app-with-and-without-pretty-urls
	 */
	private function frontControllerPath(string $path): string {
		// Written without branches: the class sits at phpmd's complexity limit.
		$route  = $this->urlGenerator->linkToRoute('core.login.showLoginForm');
		$prefix = str_repeat('/index.php', (int)str_contains($route, '/index.php/'));
		return (string)preg_replace('#^/apps/#', $prefix . '/apps/', $path);
	}//end frontControllerPath()

	/**
	 * Send to the absolute URL; a connect-phase failure is retried on the loopback.
	 *
	 * @param string               $method   The HTTP method.
	 * @param string               $absolute The absolute URL.
	 * @param array<string, mixed> $options  Nextcloud HTTP client options.
	 *
	 * @return IResponse
	 *
	 * @throws Throwable Any failure that is not a connect-phase one.
	 *
	 * @spec openspec/specs/instance-loopback/spec.md#requirement-a-transport-failure-on-the-absolute-url-is-retried-on-the-addresses-this-server-answers-on
	 */
	private function sendAbsolute(string $method, string $absolute, array $options): IResponse {
		try {
			$response = $this->send(method: $method, url: $absolute, options: $options);
		} catch (Throwable $failure) {
			if ($this->isConnectPhaseFailure(failure: $failure) === false) {
				throw $failure;
			}

			return $this->retryOnLoopback(retry: new LoopbackRetry(method: $method, absolute: $absolute, options: $options, failure: $failure));
		}

		$this->workingRoute = 'absolute';
		return $response;
	}//end sendAbsolute()

	/**
	 * The retries on the loopback origins after a transport failure on the
	 * absolute URL. The next origin is tried only after a connect-phase
	 * failure, so a request that reached a server is never sent twice.
	 *
	 * @param LoopbackRetry $retry The request and its failure on the absolute URL.
	 *
	 * @return IResponse
	 *
	 * @throws Throwable The original failure when no loopback origin answers.
	 *
	 * @spec openspec/specs/instance-loopback/spec.md#requirement-a-transport-failure-on-the-absolute-url-is-retried-on-the-addresses-this-server-answers-on
	 */
	private function retryOnLoopback(LoopbackRetry $retry): IResponse {
		foreach ($this->loopbackOrigins(absolute: $retry->absolute) as $origin) {
			$response = $this->tryOrigin(retry: $retry, origin: $origin);
			if ($response !== null) {
				$this->remember(retry: $retry, origin: $origin);
				return $response;
			}

			if ($retry->stopped === true) {
				break;
			}
		}

		$this->giveUp(retry: $retry);
	}//end retryOnLoopback()

	/**
	 * Send the request to one loopback origin, or record why it failed.
	 *
	 * @param LoopbackRetry $retry  The retry.
	 * @param string        $origin The loopback origin.
	 *
	 * @return IResponse|null The answer, or null when the origin failed.
	 */
	private function tryOrigin(LoopbackRetry $retry, string $origin): ?IResponse {
		try {
			return $this->sendLoopback(origin: $origin, method: $retry->method, absolute: $retry->absolute, options: $this->rewound(options: $retry->options));
		} catch (Throwable $next) {
			$retry->failures[$origin] = $next->getMessage();
			$retry->stopped = ($this->isConnectPhaseFailure(failure: $next) === false);
			return null;
		}
	}//end tryOrigin()

	/**
	 * Remember the origin that answered for the rest of this request, so
	 * this runs, and logs, at most once per request.
	 *
	 * @param LoopbackRetry $retry  The retry.
	 * @param string        $origin The origin that answered.
	 *
	 * @return void
	 */
	private function remember(LoopbackRetry $retry, string $origin): void {
		$this->workingRoute = $origin;
		$this->logger->info(
			'[InstanceLoopback] The absolute URL did not answer from inside the server; calls to this instance use ' . $origin . ' for this request.'
			. ' Set internal_base_url to skip the failed attempt.',
			['app' => AppIdentity::APP_ID, 'reason' => $retry->failure->getMessage(), 'origin' => $origin]
		);
	}//end remember()

	/**
	 * Log that no address answered, and throw the original failure.
	 *
	 * @param LoopbackRetry $retry The retry.
	 *
	 * @return never
	 *
	 * @throws Throwable The original failure on the absolute URL.
	 */
	private function giveUp(LoopbackRetry $retry): never {
		$this->logger->warning(
			'[InstanceLoopback] This instance could not be reached at its absolute URL nor on the loopback.'
			. ' Set internal_base_url to the address the server reaches itself on.',
			[
				'app' => AppIdentity::APP_ID,
				'absolute' => $retry->failure->getMessage(),
				'loopback' => $retry->failures,
			]
		);

		throw $retry->failure;
	}//end giveUp()

	/**
	 * The origins to retry on, in order.
	 *
	 * @param string $absolute The absolute URL that failed.
	 *
	 * @return list<string>
	 */
	private function loopbackOrigins(string $absolute): array {
		if ($this->loopbackOrigins === null) {
			return [LoopbackOrigins::LOCALHOST];
		}

		return $this->loopbackOrigins->candidates(absolute: $absolute);
	}//end loopbackOrigins()

	/**
	 * Send the request to a loopback origin with the original Host header.
	 *
	 * @param string $origin The loopback origin.
	 * @param string $method The HTTP method.
	 * @param string $absolute The absolute URL whose path and host are kept.
	 * @param array<string, mixed> $options The client options.
	 *
	 * @return IResponse
	 */
	private function sendLoopback(string $origin, string $method, string $absolute, array $options): IResponse {
		return $this->send(
			method: $method,
			url: $origin . $this->absolutePath(absolute: $absolute),
			options: $this->withHost(options: $options, absolute: $absolute)
		);
	}//end sendLoopback()

	/**
	 * Perform the call with the client method matching the HTTP method.
	 *
	 * @param string $method The HTTP method.
	 * @param string $url The full URL.
	 * @param array<string, mixed> $options The client options.
	 *
	 * @return IResponse
	 */
	private function send(string $method, string $url, array $options): IResponse {
		$client = $this->clientService->newClient();

		return $this->dispatch(client: $client, method: strtoupper($method), url: $url, options: $options);
	}//end send()

	/**
	 * Call the client method for one HTTP method; anything unknown is a POST,
	 * as the action forwarder always treated it.
	 *
	 * @param IClient $client The client.
	 * @param string $method The upper-case HTTP method.
	 * @param string $url The full URL.
	 * @param array<string, mixed> $options The client options.
	 *
	 * @return IResponse
	 */
	private function dispatch(IClient $client, string $method, string $url, array $options): IResponse {
		return match ($method) {
			'GET' => $client->get($url, $options),
			'PUT' => $client->put($url, $options),
			'PATCH' => $client->patch($url, $options),
			'DELETE' => $client->delete($url, $options),
			default => $client->post($url, $options),
		};
	}//end dispatch()

	/**
	 * The options with the `Host` header of the absolute URL, so the request
	 * on another address still matches trusted_domains and the virtual host.
	 *
	 * @param array<string, mixed> $options The client options.
	 * @param string $absolute The absolute URL.
	 *
	 * @return array<string, mixed>
	 */
	private function withHost(array $options, string $absolute): array {
		$host = (string)parse_url($absolute, PHP_URL_HOST);
		if ($host === '') {
			return $options;
		}

		$port = parse_url($absolute, PHP_URL_PORT);
		if (is_int($port) === true) {
			$host .= ':' . $port;
		}

		$headers = (array)($options['headers'] ?? []);
		$headers['Host'] = $host;
		$options['headers'] = $headers;

		return $options;
	}//end withHost()

	/**
	 * Path and query of the absolute URL, web root included.
	 *
	 * @param string $absolute The absolute URL.
	 *
	 * @return string
	 */
	private function absolutePath(string $absolute): string {
		$path = (string)parse_url($absolute, PHP_URL_PATH);
		if ($path === '') {
			$path = '/';
		}

		$query = (string)parse_url($absolute, PHP_URL_QUERY);
		if ($query !== '') {
			return $path . '?' . $query;
		}

		return $path;
	}//end absolutePath()

	/**
	 * Path and query of the absolute URL with this instance's web root taken
	 * off, so the configured base URL (which carries its own web root) can be
	 * put in front.
	 *
	 * @param string $absolute The absolute URL.
	 *
	 * @return string
	 */
	private function instancePath(string $absolute): string {
		$full = $this->absolutePath(absolute: $absolute);
		$root = rtrim((string)parse_url($this->urlGenerator->getAbsoluteURL('/'), PHP_URL_PATH), '/');
		if ($root !== '' && str_starts_with($full, $root . '/') === true) {
			return substr($full, strlen($root));
		}

		return $full;
	}//end instancePath()

	/**
	 * Whether a failure happened before any connection existed, so the
	 * request cannot have reached the server. Read from the cURL error the
	 * client reports: the handler context when the exception carries one,
	 * the "cURL error N:" message otherwise. A failure that carries a
	 * response is never one.
	 *
	 * @param Throwable $failure The failure.
	 *
	 * @return bool
	 *
	 * @spec openspec/specs/instance-loopback/spec.md#requirement-a-real-http-answer-is-never-retried
	 */
	private function isConnectPhaseFailure(Throwable $failure): bool {
		if (method_exists($failure, 'getResponse') === true && $failure->getResponse() !== null) {
			return false;
		}

		$context = [];
		if (method_exists($failure, 'getHandlerContext') === true) {
			$context = (array)$failure->getHandlerContext();
		}

		$errno = $this->curlErrno(failure: $failure, context: $context);
		if (in_array($errno, self::CONNECT_PHASE_ERRORS, true) === true) {
			return true;
		}

		return $errno === self::CURL_TIMEOUT && $this->timedOutBeforeConnecting(failure: $failure, context: $context) === true;
	}//end isConnectPhaseFailure()

	/**
	 * The cURL error number: from the handler context, else from the
	 * "cURL error N:" message, else 0.
	 *
	 * @param Throwable $failure The failure.
	 * @param array<array-key, mixed> $context The handler context, possibly empty.
	 *
	 * @return int
	 */
	private function curlErrno(Throwable $failure, array $context): int {
		$errno = (int)($context['errno'] ?? 0);
		if ($errno === 0 && preg_match('/cURL error (\d+):/', $failure->getMessage(), $match) === 1) {
			$errno = (int)$match[1];
		}

		return $errno;
	}//end curlErrno()

	/**
	 * Whether a cURL timeout happened before a connection was made: cURL
	 * reports connect_time 0, or, without a context, says so in the message.
	 *
	 * @param Throwable $failure The timeout.
	 * @param array<array-key, mixed> $context The handler context, possibly empty.
	 *
	 * @return bool
	 */
	private function timedOutBeforeConnecting(Throwable $failure, array $context): bool {
		if (array_key_exists('connect_time', $context) === true) {
			return (float)$context['connect_time'] === 0.0;
		}

		return str_contains($failure->getMessage(), 'Connection timed out') === true
			|| str_contains($failure->getMessage(), 'Failed to connect') === true;
	}//end timedOutBeforeConnecting()

	/**
	 * The options with every stream in the body or a multipart part rewound,
	 * so a retry sends the same bytes the first attempt was handed.
	 *
	 * @param array<string, mixed> $options The client options.
	 *
	 * @return array<string, mixed>
	 */
	private function rewound(array $options): array {
		$this->rewindStream(stream: ($options['body'] ?? null));
		foreach ((array)($options['multipart'] ?? []) as $part) {
			if (is_array($part) === true) {
				$this->rewindStream(stream: ($part['contents'] ?? null));
			}
		}

		return $options;
	}//end rewound()

	/**
	 * Rewind one stream resource when it is seekable; anything else is left alone.
	 *
	 * @param mixed $stream A body or part content.
	 *
	 * @return void
	 */
	private function rewindStream(mixed $stream): void {
		if (is_resource($stream) === true && stream_get_meta_data($stream)['seekable'] === true) {
			rewind($stream);
		}
	}//end rewindStream()
}//end class
