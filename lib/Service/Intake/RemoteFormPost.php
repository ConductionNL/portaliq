<?php

/**
 * Posts a site form's answers to an allowed remote instance, server side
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
 * @spec openspec/changes/site-form-posts-to-an-allowed-remote-endpoint/specs/landing-page-provisioning/spec.md#requirement-a-site-form-may-post-to-an-allowed-remote-endpoint-req-lfe-004
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Intake;

use OCA\Portaliq\Kernel\AppIdentity;
use OCP\Http\Client\IClientService;
use OCP\Http\Client\IResponse;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Sends one JSON POST to an allowed remote address through Nextcloud's HTTP
 * client. The browser never calls the remote instance: the site's
 * Content-Security-Policy keeps it on its own origin.
 *
 * Every post carries a fresh Idempotency-Key, so a remote endpoint that
 * honours it never creates the same record twice when the visitor retries.
 *
 * @spec openspec/changes/site-form-posts-to-an-allowed-remote-endpoint/specs/landing-page-provisioning/spec.md#requirement-a-site-form-may-post-to-an-allowed-remote-endpoint-req-lfe-004
 */
class RemoteFormPost {
	/**
	 * Seconds to wait for the remote instance; a visitor should not wait longer.
	 */
	public const TIMEOUT = 8;

	/**
	 * Constructor.
	 *
	 * @param IClientService  $clients Nextcloud's HTTP client factory.
	 * @param LoggerInterface $logger  Logs a post that did not arrive.
	 *
	 * @return void
	 */
	public function __construct(
		private readonly IClientService $clients,
		private readonly LoggerInterface $logger,
	) {
	}//end __construct()

	/**
	 * Post the body; null when nothing came back (timeout, refused connection).
	 *
	 * @param string               $url  The allowed remote address.
	 * @param array<string, mixed> $body The mapped answers.
	 *
	 * @return IResponse|null
	 *
	 * @spec openspec/changes/site-form-posts-to-an-allowed-remote-endpoint/specs/landing-page-provisioning/spec.md#requirement-a-site-form-may-post-to-an-allowed-remote-endpoint-req-lfe-004
	 */
	public function post(string $url, array $body): ?IResponse {
		try {
			return $this->clients->newClient()->post($url, self::options(body: $body));
		} catch (Throwable $failure) {
			$this->logger->warning(
				sprintf('[portaliq] remote form post to %s did not arrive: %s', $url, $failure->getMessage()),
				['app' => AppIdentity::APP_ID]
			);
			return null;
		}
	}//end post()

	/**
	 * The request options: a JSON body, a fresh Idempotency-Key, the timeout,
	 * and neither redirects nor exceptions for an error status.
	 *
	 * @param array<string, mixed> $body The mapped answers.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/changes/site-form-posts-to-an-allowed-remote-endpoint/specs/landing-page-provisioning/spec.md#requirement-a-site-form-may-post-to-an-allowed-remote-endpoint-req-lfe-004
	 */
	public static function options(array $body): array {
		return [
			'body' => (string)json_encode($body, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
			'headers' => ['Content-Type' => 'application/json', 'Accept' => 'application/json', 'Idempotency-Key' => self::newKey()],
			'timeout' => self::TIMEOUT,
			'http_errors' => false,
			'allow_redirects' => false,
		];
	}//end options()

	/**
	 * A random version-4 UUID for the Idempotency-Key header.
	 *
	 * @return string
	 *
	 * @spec openspec/changes/site-form-posts-to-an-allowed-remote-endpoint/specs/landing-page-provisioning/spec.md#requirement-a-site-form-may-post-to-an-allowed-remote-endpoint-req-lfe-004
	 */
	public static function newKey(): string {
		$bytes    = random_bytes(16);
		$bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
		$bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);

		return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
	}//end newKey()
}//end class
