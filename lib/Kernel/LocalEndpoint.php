<?php

/**
 * The instance-local path rule of an endpoint portaliq forwards to
 *
 * @category Kernel
 * @package  OCA\Portaliq\Kernel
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

namespace OCA\Portaliq\Kernel;

/**
 * One rule for every forward: an endpoint is a path on this instance. It
 * starts with a single `/` and names no scheme or host, so a declared
 * endpoint can never send a request to another server (SSRF guard).
 *
 * @spec openspec/changes/archive/2026-11-30-landing-form-posts-to-an-app-endpoint/specs/landing-page-provisioning/spec.md#requirement-a-landing-page-form-may-post-to-an-app-endpoint-on-this-instance-req-lfe-001
 */
final class LocalEndpoint {
	/**
	 * Whether a value is an instance-local path: a string with a leading
	 * `/`, no protocol-relative `//` and no `://`.
	 *
	 * @param mixed $endpoint The declared endpoint.
	 *
	 * @return bool
	 *
	 * @spec openspec/changes/archive/2026-11-30-landing-form-posts-to-an-app-endpoint/specs/landing-page-provisioning/spec.md#requirement-a-landing-page-form-may-post-to-an-app-endpoint-on-this-instance-req-lfe-001
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-row-scoped-forward-must-prove-the-row-before-it-forwards
	 */
	public function isLocal(mixed $endpoint): bool {
		return is_string($endpoint) === true
			&& str_starts_with($endpoint, '/') === true
			&& str_starts_with($endpoint, '//') === false
			&& str_contains($endpoint, '://') === false
			&& str_contains($endpoint, '\\') === false;
	}//end isLocal()

	/**
	 * The instance-local endpoint a destination names, trimmed, or null when
	 * it names none or one that leaves this instance.
	 *
	 * @param mixed $destination A form's or binding's `destination`.
	 *
	 * @return string|null
	 *
	 * @spec openspec/changes/archive/2026-11-30-landing-form-posts-to-an-app-endpoint/specs/landing-page-provisioning/spec.md#requirement-an-endpoint-destination-is-checked-and-drained-as-such-req-lfe-003
	 */
	public function endpointOf(mixed $destination): ?string {
		if (is_array($destination) === false || is_string($destination['endpoint'] ?? null) === false) {
			return null;
		}

		$endpoint = trim($destination['endpoint']);
		if ($this->isLocal(endpoint: $endpoint) === false) {
			return null;
		}

		return $endpoint;
	}//end endpointOf()
}//end class
