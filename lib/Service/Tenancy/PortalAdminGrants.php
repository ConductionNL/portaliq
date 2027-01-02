<?php

/**
 * Portaliq Portal Admin Grants
 *
 * Writes a portal's `adminGroups` into the write rules of the content it
 * owns, as conditional rules that only match that portal's rows.
 *
 * @category Service
 * @package  OCA\Portaliq\Service\Tenancy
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
 * @spec openspec/changes/archive/2026-11-29-operate-portals-per-organisation/specs/portal-tenancy/spec.md#requirement-each-organisation-looks-after-its-own-portal-on-a-shared-installation-req-opo-005
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Tenancy;

use OCA\Portaliq\Kernel\AppIdentity;
use OCA\Portaliq\Kernel\Contracts\PortalAdminGrantsInterface;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Grants a portal's administrators the content of that portal, and nothing else.
 *
 * Pages, menus, notices and media are written through OpenRegister's object
 * API, so the grant that counts is the schema rule OpenRegister evaluates. A
 * portal's groups enter each rule as `{group, match: {portal: <slug>}}`, which
 * holds only for that portal's rows; on the portal schema itself the match is
 * on `slug`. Rules of any other shape (the instance-wide editor groups, the
 * public rule on published pages) are left as they are.
 *
 * Only an action the schema lists is touched. OpenRegister reads an empty
 * list as "nobody", so a grant there opens that portal's rows to its groups
 * only; a missing list reads as open to every signed-in user, so a grant
 * there would close it to everyone else, and it is left alone. The PortalAdminWriteGuardListener refuses what a rule cannot express
 * (moving a row to another portal, changing `adminGroups`).
 *
 * @spec openspec/changes/archive/2026-11-29-operate-portals-per-organisation/specs/portal-tenancy/spec.md#requirement-each-organisation-looks-after-its-own-portal-on-a-shared-installation-req-opo-005
 */
class PortalAdminGrants implements PortalAdminGrantsInterface {

	/**
	 * The actions a portal's administrators are granted on its content.
	 *
	 * @var array<int, string>
	 */
	public const ACTIONS = ['read', 'create', 'update', 'delete'];

	/**
	 * OpenRegister's schema mapper, resolved lazily from the container.
	 */
	private const SCHEMA_MAPPER = 'OCA\\OpenRegister\\Db\\SchemaMapper';

	/**
	 * Constructor.
	 *
	 * @param ContainerInterface $container For the lazy OpenRegister lookup.
	 * @param LoggerInterface    $logger    Records a schema write that did not happen.
	 */
	public function __construct(
		private readonly ContainerInterface $container,
		private readonly LoggerInterface $logger,
	) {
	}//end __construct()

	/**
	 * Write one portal's groups into the rules of every schema it owns.
	 *
	 * @param string             $slug         The portal slug; '' removes the grants of `$previousSlug` only.
	 * @param array<int, string> $groups       The portal's `adminGroups`.
	 * @param string             $previousSlug The slug before this write, whose grants are removed.
	 *
	 * @return bool True when every schema that exists was updated.
	 *
	 * @spec openspec/changes/archive/2026-11-29-operate-portals-per-organisation/tasks.md#t11
	 */
	public function apply(string $slug, array $groups, string $previousSlug = ''): bool {
		try {
			$mapper = $this->container->get(self::SCHEMA_MAPPER);
			$portal = ['slug' => $slug, 'groups' => $groups, 'previousSlug' => $previousSlug];
			foreach (self::SCHEMAS as $schemaSlug => $field) {
				$this->applyToSchema(mapper: $mapper, target: ['schema' => $schemaSlug, 'field' => $field], portal: $portal);
			}
		} catch (Throwable $e) {
			$this->logger->error('Portaliq: the portal administrators were not written into the schema rules', ['reason' => $e->getMessage()]);
			return false;
		}//end try

		return true;
	}//end apply()

	/**
	 * Write the portal's administrator groups into one schema's rules; a schema that does not exist is skipped.
	 *
	 * @param object               $mapper The schema mapper.
	 * @param array<string, mixed> $target The schema slug and the rule field.
	 * @param array<string, mixed> $portal The portal slug, its groups and its previous slug.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/archive/2026-11-29-operate-portals-per-organisation/tasks.md#t11
	 */
	private function applyToSchema(object $mapper, array $target, array $portal): void {
		$schema = $mapper->findByApplicationAndSlug(slug: $target['schema'], application: AppIdentity::APP_ID);
		if ($schema === null) {
			return;
		}

		$authorization = $this->rulesOf(schema: $schema);
		$updated       = $this->withPortalRules(authorization: $authorization, target: $target, portal: $portal);
		if ($updated !== $authorization) {
			$schema->setAuthorization($updated);
			$mapper->update($schema);
		}
	}//end applyToSchema()

	/**
	 * The schema's authorization rules; none stored counts as empty.
	 *
	 * @param object $schema The schema.
	 *
	 * @return array<string, mixed> The rules.
	 *
	 * @spec openspec/changes/archive/2026-11-29-operate-portals-per-organisation/tasks.md#t11
	 */
	private function rulesOf(object $schema): array {
		$authorization = $schema->getAuthorization();

		if (is_array($authorization) === false) {
			return [];
		}

		return $authorization;
	}//end rulesOf()

	/**
	 * The rules with the portal's administrator groups written in.
	 *
	 * @param array<string, mixed> $authorization The rules now.
	 * @param array<string, mixed> $target        The schema slug and the rule field.
	 * @param array<string, mixed> $portal        The portal slug, its groups and its previous slug.
	 *
	 * @return array<string, mixed> The rules.
	 *
	 * @spec openspec/changes/archive/2026-11-29-operate-portals-per-organisation/tasks.md#t11
	 */
	private function withPortalRules(array $authorization, array $target, array $portal): array {
		return self::withPortal(
			authorization: $authorization,
			field: $target['field'],
			slug: $portal['slug'],
			groups: $portal['groups'],
			previousSlug: $portal['previousSlug']
		);
	}//end withPortalRules()

	/**
	 * The authorization block with this portal's rules replaced.
	 *
	 * @param array<string, mixed> $authorization The schema's block.
	 * @param string               $field         The row field naming the portal.
	 * @param string               $slug          The portal slug; '' adds nothing.
	 * @param array<int, string>   $groups        The portal's groups.
	 * @param string               $previousSlug  A former slug whose rules are removed too.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/changes/archive/2026-11-29-operate-portals-per-organisation/tasks.md#t11
	 */
	public static function withPortal(array $authorization, string $field, string $slug, array $groups, string $previousSlug = ''): array {
		$drop   = array_values(array_filter([$slug, $previousSlug], static fn (string $candidate): bool => $candidate !== ''));
		$groups = (new PortalAdminGroups())->adminGroupsOf(portal: ['adminGroups' => $groups]);

		$portal = ['field' => $field, 'slug' => $slug, 'drop' => $drop, 'groups' => $groups];
		foreach (self::ACTIONS as $action) {
			if (isset($authorization[$action]) === false || is_array($authorization[$action]) === false) {
				continue;
			}

			$authorization[$action] = self::rulesWithPortal(rules: $authorization[$action], portal: $portal);
		}

		return $authorization;
	}//end withPortal()

	/**
	 * One action's rules without the portal's old rules, plus one rule per group of the portal.
	 *
	 * @param array<mixed>         $rules  The action's rules.
	 * @param array<string, mixed> $portal `field`, `slug` ('' adds nothing), `drop` (slugs whose rules go) and `groups`.
	 *
	 * @return list<mixed>
	 */
	private static function rulesWithPortal(array $rules, array $portal): array {
		$kept = [];
		foreach ($rules as $rule) {
			if (in_array((new PortalGrantRules())->portalOf(rule: $rule, field: $portal['field']), $portal['drop'], true) === false) {
				$kept[] = $rule;
			}
		}

		if ($portal['slug'] === '') {
			return $kept;
		}

		foreach ($portal['groups'] as $gid) {
			$kept[] = ['group' => $gid, 'match' => [$portal['field'] => $portal['slug']]];
		}

		return $kept;
	}//end rulesWithPortal()
}//end class
