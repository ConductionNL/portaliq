<?php

/**
 * The remote instances a site form may post to, as the administrator allowed them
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
use OCA\Portaliq\Kernel\LocalEndpoint;
use OCP\IAppConfig;

/**
 * Reads the administrator's allowlist of remote form destinations.
 *
 * The allowlist lives in portaliq's app config, never in a site definition: a
 * site form only names a remote (`destination.remote`), and the base address
 * that name stands for is set by the instance's operator. A name that is not
 * on the list, or a base address that is not plain https, is refused.
 *
 * @spec openspec/changes/site-form-posts-to-an-allowed-remote-endpoint/specs/landing-page-provisioning/spec.md#requirement-a-site-form-may-post-to-an-allowed-remote-endpoint-req-lfe-004
 */
class RemoteFormDestinations {
	/**
	 * The app-config key: a JSON object of remote name to base address.
	 */
	public const KEY = 'remoteFormDestinations';

	/**
	 * Constructor.
	 *
	 * @param IAppConfig $appConfig Holds the allowlist.
	 *
	 * @return void
	 */
	public function __construct(
		private readonly IAppConfig $appConfig,
	) {
	}//end __construct()

	/**
	 * Whether a destination names a remote instance at all.
	 *
	 * @param mixed $destination A form action's destination.
	 *
	 * @return bool
	 *
	 * @spec openspec/changes/site-form-posts-to-an-allowed-remote-endpoint/specs/landing-page-provisioning/spec.md#requirement-a-site-form-may-post-to-an-allowed-remote-endpoint-req-lfe-004
	 */
	public function isRemote(mixed $destination): bool {
		return is_array($destination) === true && array_key_exists('remote', $destination) === true;
	}//end isRemote()

	/**
	 * The allowed remotes: name to base address without a trailing slash.
	 * Entries that are not a plain https address are left out.
	 *
	 * @return array<string, string>
	 *
	 * @spec openspec/changes/site-form-posts-to-an-allowed-remote-endpoint/specs/landing-page-provisioning/spec.md#requirement-a-site-form-may-post-to-an-allowed-remote-endpoint-req-lfe-004
	 */
	public function all(): array {
		$decoded = json_decode($this->appConfig->getValueString(app: AppIdentity::APP_ID, key: self::KEY, default: ''), true);
		if (is_array($decoded) === false) {
			return [];
		}

		$allowed = [];
		foreach ($this->accepted(remotes: $decoded) as $name => $base) {
			$allowed[trim((string)$name)] = $base;
		}

		return $allowed;
	}//end all()

	/**
	 * The entries of a proposed allowlist that are a name with a plain https
	 * base address, under their original keys, base addresses cleaned.
	 *
	 * @param array<mixed> $remotes Name to base address.
	 *
	 * @return array<string, string>
	 *
	 * @spec openspec/changes/site-form-posts-to-an-allowed-remote-endpoint/specs/landing-page-provisioning/spec.md#requirement-a-site-form-may-post-to-an-allowed-remote-endpoint-req-lfe-004
	 */
	public function accepted(array $remotes): array {
		$accepted = [];
		foreach ($remotes as $name => $base) {
			$clean = $this->cleanBase(base: $base);
			if (is_string($name) === true && trim($name) !== '' && $clean !== null) {
				$accepted[$name] = $clean;
			}
		}

		return $accepted;
	}//end accepted()

	/**
	 * Store the allowlist, keeping only the entries {@see all()} accepts.
	 *
	 * @param array<mixed> $remotes Name to base address.
	 *
	 * @return array<string, string> What was stored.
	 *
	 * @spec openspec/changes/site-form-posts-to-an-allowed-remote-endpoint/specs/landing-page-provisioning/spec.md#requirement-a-site-form-may-post-to-an-allowed-remote-endpoint-req-lfe-004
	 */
	public function store(array $remotes): array {
		$kept = [];
		foreach ($this->accepted(remotes: $remotes) as $name => $base) {
			$kept[trim((string)$name)] = $base;
		}

		$this->appConfig->setValueString(app: AppIdentity::APP_ID, key: self::KEY, value: (string)json_encode($kept, JSON_UNESCAPED_SLASHES));

		return $kept;
	}//end store()

	/**
	 * The full address a remote destination posts to, or null when it is not allowed.
	 *
	 * @param mixed $destination A form action's destination.
	 *
	 * @return string|null
	 *
	 * @spec openspec/changes/site-form-posts-to-an-allowed-remote-endpoint/specs/landing-page-provisioning/spec.md#requirement-a-site-form-may-post-to-an-allowed-remote-endpoint-req-lfe-004
	 */
	public function urlOf(mixed $destination): ?string {
		if ($this->finding(destination: $destination) !== null) {
			return null;
		}

		$destination = (array)$destination;

		return $this->all()[trim((string)$destination['remote'])].trim((string)$destination['endpoint']);
	}//end urlOf()

	/**
	 * Why a remote destination is refused, or null when it is allowed.
	 *
	 * @param mixed $destination A form action's destination.
	 *
	 * @return string|null The finding.
	 *
	 * @spec openspec/changes/site-form-posts-to-an-allowed-remote-endpoint/specs/landing-page-provisioning/spec.md#scenario-a-destination-that-is-not-allowed-is-refused
	 */
	public function finding(mixed $destination): ?string {
		$remote = $this->remoteName(destination: $destination);
		if ($remote === '') {
			return 'The form destination must name an allowed remote instance.';
		}

		if (array_key_exists($remote, $this->all()) === false) {
			return sprintf('The remote "%s" is not on the administrator\'s list of allowed form destinations.', $remote);
		}

		if ((new LocalEndpoint())->endpointOf(destination: $destination) === null) {
			return 'The form destination\'s endpoint must be a path on the remote instance, starting with "/".';
		}

		return null;
	}//end finding()

	/**
	 * The remote a destination names, trimmed; '' when it names none.
	 *
	 * @param mixed $destination A form action's destination.
	 *
	 * @return string
	 */
	private function remoteName(mixed $destination): string {
		$remote = '';
		if ($this->isRemote(destination: $destination) === true && is_string(((array)$destination)['remote']) === true) {
			$remote = trim(((array)$destination)['remote']);
		}

		return $remote;
	}//end remoteName()

	/**
	 * A base address as https without path noise, or null when it is not one.
	 *
	 * @param mixed $base The configured base address.
	 *
	 * @return string|null
	 */
	private function cleanBase(mixed $base): ?string {
		if (is_string($base) === false) {
			return null;
		}

		$base  = rtrim(trim($base), '/');
		$parts = (array)parse_url($base);
		$plain = array_intersect_key($parts, ['user' => true, 'pass' => true, 'query' => true, 'fragment' => true]) === [];
		if (($parts['scheme'] ?? '') !== 'https' || ($parts['host'] ?? '') === '' || $plain === false) {
			return null;
		}

		return $base;
	}//end cleanBase()
}//end class
