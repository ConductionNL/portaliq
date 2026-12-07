<?php

/**
 * Portaliq TLS Certificate Probe
 *
 * Reads the end date of the certificate a host presents on port 443, for
 * the domain list's certificate column. The chain is not verified and no
 * request is sent; a host that resolves to a private or reserved address
 * is never contacted.
 *
 * @category Service
 * @package  OCA\Portaliq\Service\Cms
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
 * @spec openspec/changes/archive/2026-10-12-portal-domains-and-editors/tasks.md#t03
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Cms;

/**
 * Reads the end of a host's TLS certificate.
 *
 * @spec openspec/changes/archive/2026-10-12-portal-domains-and-editors/tasks.md#t03
 */
final class TlsCertificateProbe {
	/**
	 * Read the end of the certificate a host presents on port 443. The chain is
	 * not verified and no request is sent: only the end date is read. A host that
	 * resolves to a private or reserved address is not contacted.
	 *
	 * @param string $host The host name.
	 *
	 * @return int|null The end as a timestamp, null when the host gave no certificate.
	 *
	 * @spec openspec/changes/archive/2026-10-12-portal-domains-and-editors/tasks.md#t03
	 */
	public function endOf(string $host): ?int {
		$address = $this->publicAddress(host: $host);
		if ($address === null) {
			return null;
		}

		$certificate = $this->peerCertificate(host: $host, address: $address);
		if ($certificate === null) {
			return null;
		}

		$parsed = openssl_x509_parse($certificate);
		if ($parsed === false || isset($parsed['validTo_time_t']) === false) {
			return null;
		}

		return (int)$parsed['validTo_time_t'];
	}//end endOf()

	/**
	 * The address a host resolves to, unless it is private or reserved.
	 *
	 * @param string $host The host name.
	 *
	 * @return string|null The address, null when the host must not be contacted.
	 */
	private function publicAddress(string $host): ?string {
		$address = gethostbyname($host);
		if ($address === $host || $this->isGlobalAddress(address: $address) === false) {
			return null;
		}

		return $address;
	}//end publicAddress()

	/**
	 * Whether an address is globally routable: not private, reserved, shared
	 * (CGNAT), benchmarking or documentation space.
	 *
	 * @param string $address The IP address.
	 *
	 * @return bool
	 */
	private function isGlobalAddress(string $address): bool {
		$flags = (FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE | FILTER_FLAG_GLOBAL_RANGE);

		return filter_var($address, FILTER_VALIDATE_IP, $flags) !== false;
	}//end isGlobalAddress()

	/**
	 * The certificate a host presents on port 443 of an address already checked.
	 * The connection goes to the address, so a second lookup cannot redirect it.
	 *
	 * @param string $host    The host name, sent as the TLS server name.
	 * @param string $address The checked address.
	 *
	 * @return mixed The certificate, null when the connection failed or gave none.
	 */
	private function peerCertificate(string $host, string $address): mixed {
		$errorCode    = 0;
		$errorMessage = '';
		$context      = $this->tlsContext(host: $host);

		set_error_handler(static fn (): bool => true);
		try {
			$socket = stream_socket_client(
				address: 'ssl://' . $address . ':443',
				error_code: $errorCode,
				error_message: $errorMessage,
				timeout: 5,
				flags: STREAM_CLIENT_CONNECT,
				context: $context
			);
		} finally {
			restore_error_handler();
		}

		if ($socket === false || ($errorCode !== 0 && $errorMessage !== '')) {
			return null;
		}

		$params = stream_context_get_params($socket);
		fclose($socket);

		return ($params['options']['ssl']['peer_certificate'] ?? null);
	}//end peerCertificate()

	/**
	 * A TLS context that captures the peer's certificate without verifying the chain.
	 *
	 * @param string $host The host name, sent as the TLS server name.
	 *
	 * @return resource The context.
	 */
	private function tlsContext(string $host) {
		return stream_context_create(
			[
				'ssl' => [
					'capture_peer_cert' => true,
					'verify_peer'       => false,
					'verify_peer_name'  => false,
					'peer_name'         => $host,
					'SNI_enabled'       => true,
					'SNI_server_name'   => $host,
				],
			]
		);
	}//end tlsContext()
}//end class
