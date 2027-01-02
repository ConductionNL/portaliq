<?php

/**
 * Portaliq Closed Destination Write
 *
 * A destination closed to the public can still take a portal submit when its
 * own schema grants portaliq the create (`"create": ["app:portaliq"]`). Then
 * the write runs for the portal's organisation with portaliq acting, through
 * OpenRegister's `runForOrganisationAsApp()`, and the binding is checked with
 * the `portal-system` audience. The grant lives on the destination's schema,
 * so the destination app opens and closes this door itself.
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
 * @link https://conduction.nl
 *
 * @spec openspec/specs/portal-intake-form/spec.md
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Intake;

use OCA\Portaliq\Kernel\Contracts\PublishedPortalsInterface;
use OCA\Portaliq\Service\Tenancy\CannotActAsApp;
use OCA\Portaliq\Service\Tenancy\PortalTenantContext;

/**
 * Writes a portal submit into a destination that grants portaliq its create.
 *
 * @spec openspec/specs/portal-intake-form/spec.md
 */
class ClosedDestinationWrite {
	/**
	 * The app that acts.
	 */
	public const APP_ID = 'portaliq';

	/**
	 * The principal a destination's create rule names to grant it.
	 */
	public const PRINCIPAL = 'app:' . self::APP_ID;

	/**
	 * The validator audience of a binding written this way.
	 */
	public const AUDIENCE = 'portal-system';

	/**
	 * Constructor.
	 *
	 * @param PortalTenantContext       $tenant  Runs the write for the organisation with portaliq acting.
	 * @param PublishedPortalsInterface $portals The published portals, to find a portal's organisation.
	 */
	public function __construct(
		private readonly PortalTenantContext $tenant,
		private readonly PublishedPortalsInterface $portals,
	) {
	}//end __construct()

	/**
	 * Whether a destination schema is closed to the public and grants portaliq its create.
	 *
	 * Mirrors what OpenRegister admits for the app principal: only a `create`
	 * rule that names `app:portaliq`, as a string or as a rule's `group`.
	 * A schema without a block, with `public: true`, or whose create rule
	 * already admits `public`, is not closed: it takes the anonymous write.
	 *
	 * OpenRegister's Schema entity answers getAuthorization() through its
	 * magic getter, so the accessor is looked up as callable: method_exists()
	 * is false for it, and every closed destination read as not granting
	 * (found live, 29 Nov 2026).
	 *
	 * @param object|null $schema The destination schema entity, or null.
	 *
	 * @return bool
	 *
	 * @spec openspec/specs/portal-intake-form/spec.md#requirement-only-a-destination-that-grants-portaliq-its-create-is-written-this-way-req-pcd-002
	 */
	public function grants(?object $schema): bool {
		$create = $this->createRuleOf(schema: $schema);
		if ($create === null) {
			return false;
		}

		$groups = $this->groupsOf(rule: $create);
		return in_array('public', $groups, true) === false && in_array(self::PRINCIPAL, $groups, true) === true;
	}//end grants()

	/**
	 * The create rule of a schema that is not public, or null when it has none to read.
	 *
	 * @param object|null $schema The destination schema entity, or null.
	 *
	 * @return array<int|string, mixed>|null The create rule's entries.
	 */
	private function createRuleOf(?object $schema): ?array {
		$authorization = $this->authorizationOf(schema: $schema);
		if ($authorization === null) {
			return null;
		}

		$create = ($authorization['create'] ?? null);
		if (is_array($create) === true && $create !== []) {
			return $create;
		}

		return null;
	}//end createRuleOf()

	/**
	 * The authorization block of a schema that is not public, or null.
	 *
	 * @param object|null $schema The destination schema entity, or null.
	 *
	 * @return array<int|string, mixed>|null The block.
	 */
	private function authorizationOf(?object $schema): ?array {
		if ($schema === null || is_callable([$schema, 'getAuthorization']) === false) {
			return null;
		}

		$authorization = $schema->getAuthorization();
		if (is_array($authorization) === true && ($authorization['public'] ?? null) !== true) {
			return $authorization;
		}

		return null;
	}//end authorizationOf()

	/**
	 * The groups a rule names: each entry as a string, or a rule's `group`.
	 *
	 * @param array<int|string, mixed> $rule The rule's entries.
	 *
	 * @return array<int, string>
	 */
	private function groupsOf(array $rule): array {
		$groups = [];
		foreach ($rule as $entry) {
			if (is_array($entry) === true) {
				$entry = ($entry['group'] ?? null);
			}

			if (is_string($entry) === true) {
				$groups[] = $entry;
			}
		}

		return $groups;
	}//end groupsOf()

	/**
	 * Whether OpenRegister can write for an organisation with portaliq acting.
	 *
	 * @return bool
	 *
	 * @spec openspec/specs/portal-intake-form/spec.md#requirement-a-closed-destination-is-written-as-portaliq-for-the-portals-organisation-req-pcd-001
	 */
	public function available(): bool {
		return $this->tenant->canActAsApp();
	}//end available()

	/**
	 * Run the write for the organisation of this portal, with portaliq acting.
	 *
	 * @param string   $portal    The portal slug the submit came through.
	 * @param callable $operation The write.
	 *
	 * @return mixed What the write returns.
	 *
	 * @throws CannotActAsApp When the portal names no organisation, it does not resolve, or OpenRegister cannot act as an app.
	 *
	 * @spec openspec/specs/portal-intake-form/spec.md#requirement-a-closed-destination-is-written-as-portaliq-for-the-portals-organisation-req-pcd-001
	 */
	public function run(string $portal, callable $operation): mixed {
		$organisation = $this->organisationOf(portal: $portal);
		if ($organisation === '') {
			throw new CannotActAsApp(message: 'The portal names no organisation.');
		}

		return $this->tenant->runAsAppFor(appId: self::APP_ID, organisation: $organisation, operation: $operation);
	}//end run()

	/**
	 * The organisation slug of the published portal with this slug, or ''.
	 *
	 * @param string $portal The portal slug.
	 *
	 * @return string
	 */
	private function organisationOf(string $portal): string {
		if ($portal === '') {
			return '';
		}

		foreach ($this->portals->allPublishedPortals() as $site) {
			if (is_array($site) === true && (string)($site['slug'] ?? '') === $portal) {
				return trim((string)($site['organisation'] ?? ''));
			}
		}

		return '';
	}//end organisationOf()
}//end class
