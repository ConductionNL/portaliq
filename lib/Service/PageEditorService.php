<?php

/**
 * Portaliq Page Editor Service
 *
 * Decides who may edit portal pages, and makes that decision REAL by writing
 * it into the `page` schema's authorization block rather than keeping it in
 * the interface that offers the editing.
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
 * @spec openspec/specs/portal-page-designer/spec.md#requirement-who-may-edit-pages-must-be-configurable-and-enforced-at-the-write
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service;

use OCA\Portaliq\Kernel\AppIdentity;
use OCA\Portaliq\Kernel\Contracts\PageEditorServiceInterface;
use OCA\Portaliq\Service\Tenancy\PortalGrantRules;
use OCP\IAppConfig;
use OCP\IGroupManager;
use OCP\IUser;
use OCP\IUserSession;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Resolves and enforces who may edit portal pages.
 *
 * THE SETTING IS NOT THE ENFORCEMENT, AND THAT DISTINCTION IS THE WHOLE POINT
 * OF THIS CLASS. The designer writes pages through OpenRegister's object API
 * (ADR-022) — no Portaliq controller sits in front of that write to check
 * anything. So a configured group only means something once it is named in the
 * schema's `create`/`update`/`delete` rules, where OpenRegister evaluates it on
 * every write regardless of which client made it.
 *
 * {@see mayEdit()} exists for the INTERFACE — whether to offer a floating
 * editing control, whether to open the designer. It is deliberately the same
 * predicate, but it is not the guard: hiding a button is a courtesy, and the
 * refusal that matters happens in OpenRegister.
 *
 * @spec openspec/specs/portal-page-designer/spec.md#requirement-who-may-edit-pages-must-be-configurable-and-enforced-at-the-write
 */
class PageEditorService implements PageEditorServiceInterface {
	/**
	 * OpenRegister's schema mapper, resolved lazily from the container.
	 *
	 * @var string
	 */
	private const SCHEMA_MAPPER = 'OCA\\OpenRegister\\Db\\SchemaMapper';

	/**
	 * The slug of the schema whose write rules this service governs.
	 *
	 * @var string
	 */
	private const PAGE_SLUG = 'page';

	/**
	 * The media library's schema, written by the same editor groups
	 * (site-page-seo-history-and-media T06): whoever may edit pages may upload
	 * the images they use.
	 *
	 * @var string
	 */
	private const MEDIA_SLUG = 'media';

	/**
	 * The portal menus, written by the same editor groups
	 * (portal-in-place-editing REQ-PIE-012): whoever may edit pages from the
	 * portal may edit the menu that links them, and nobody else may.
	 *
	 * @var string
	 */
	private const MENU_SLUG = 'menu';

	/**
	 * The portal notices' schema, written by the same editor groups
	 * (operate-maintenance-notice T01): whoever may edit pages may announce
	 * maintenance above them.
	 *
	 * @var string
	 */
	private const NOTICE_SLUG = 'portalNotice';

	/**
	 * The shared page blocks follow the pages as well (site-shared-page-blocks).
	 *
	 * @var string
	 */
	private const SHARED_BLOCK_SLUG = 'sharedBlock';

	/**
	 * The grid of a Mijn page (mijn-pages-on-grid REQ-MPG-007): its writes
	 * are the editor groups exactly, with no portal administrators' grants,
	 * and its read rule is never touched (residents read it only through the
	 * portal API).
	 */
	private const GRID_SLUG = 'portalPageGrid';

	/**
	 * The actions the editor groups are granted on that schema.
	 *
	 * `read` is deliberately absent: it carries the public rule that serves
	 * published pages anonymously, and rewriting it here would take a portal
	 * offline for every visitor to configure who may edit it.
	 *
	 * @var array<string>
	 */
	private const WRITE_ACTIONS = [
		'create',
		'update',
		'delete',
	];

	/**
	 * Constructor.
	 *
	 * @param IAppConfig         $appConfig    Stores the configured groups.
	 * @param IGroupManager      $groupManager Resolves membership and admin rights.
	 * @param IUserSession       $userSession  The calling user, when there is one.
	 * @param ContainerInterface $container    For the lazy OpenRegister lookup.
	 * @param LoggerInterface    $logger       Records a schema write that did not happen.
	 *
	 * @return void
	 */
	public function __construct(
		private readonly IAppConfig $appConfig,
		private readonly IGroupManager $groupManager,
		private readonly IUserSession $userSession,
		private readonly ContainerInterface $container,
		private readonly LoggerInterface $logger,
	) {
	}//end __construct()

	/**
	 * The configured editor groups.
	 *
	 * @return array<string> The group ids, possibly empty.
	 *
	 * @spec openspec/specs/portal-page-designer/spec.md#requirement-who-may-edit-pages-must-be-configurable-and-enforced-at-the-write
	 */
	public function getEditorGroups(): array {
		$raw = $this->appConfig->getValueString(AppIdentity::APP_ID, self::CONFIG_KEY, '');
		if ($raw === '') {
			return [];
		}

		$decoded = json_decode($raw, true);
		if (is_array($decoded) === false) {
			// A value written by hand, or by an older format: treat a bare
			// string as one group rather than silently configuring none.
			return $this->normalise(groups: [$raw]);
		}

		return $this->normalise(groups: $decoded);
	}//end getEditorGroups()

	/**
	 * Configure the editor groups and push them into the schema.
	 *
	 * The persisted value and the schema are written together on purpose. A
	 * setting that saved but did not reach the schema would show the operator
	 * their chosen groups on every subsequent visit while OpenRegister kept
	 * refusing (or, worse, kept allowing) exactly as before.
	 *
	 * @param array<mixed> $groups The requested group ids.
	 *
	 * @return array<string> The normalised, stored group ids.
	 *
	 * @spec openspec/specs/portal-page-designer/spec.md#requirement-who-may-edit-pages-must-be-configurable-and-enforced-at-the-write
	 */
	public function setEditorGroups(array $groups): array {
		$normalised = $this->normalise(groups: $groups);
		$previous   = $this->getEditorGroups();
		$this->appConfig->setValueString(
			AppIdentity::APP_ID,
			self::CONFIG_KEY,
			json_encode(array_values($normalised))
		);

		$this->applyToSchema(groups: $normalised, previous: $previous);

		return $normalised;
	}//end setEditorGroups()

	/**
	 * Whether a user may edit portal pages.
	 *
	 * Fail-closed in both directions that matter: no session is never an
	 * editor, and a configured-groups list that is empty leaves only the
	 * administrators — it does not fall back to "everyone signed in", which is
	 * what an empty authorization list would mean if this predicate were
	 * written as "not restricted".
	 *
	 * @param IUser|null $user The user to test, or null for the current session.
	 *
	 * @return bool True when the user may edit.
	 *
	 * @spec openspec/specs/portal-page-designer/spec.md#requirement-the-site-must-offer-an-editing-entry-point-only-to-a-visitor-who-may-edit
	 */
	public function mayEdit(?IUser $user = null): bool {
		$subject = ($user ?? $this->userSession->getUser());
		if ($subject === null) {
			return false;
		}

		if ($this->groupManager->isAdmin($subject->getUID()) === true) {
			return true;
		}

		foreach ($this->getEditorGroups() as $gid) {
			if ($this->groupManager->isInGroup($subject->getUID(), $gid) === true) {
				return true;
			}
		}

		return false;
	}//end mayEdit()

	/**
	 * Every group on the instance, for the admin settings picker.
	 *
	 * @return array<array{id: string, label: string}> The groups, id-sorted.
	 *
	 * @spec openspec/specs/portal-page-designer/spec.md#requirement-who-may-edit-pages-must-be-configurable-and-enforced-at-the-write
	 */
	public function availableGroups(): array {
		$groups = [];
		foreach ($this->groupManager->search('') as $group) {
			$groups[] = [
				'id'    => $group->getGID(),
				'label' => $group->getDisplayName(),
			];
		}

		usort($groups, static fn (array $a, array $b) => strcasecmp($a['id'], $b['id']));

		return $groups;
	}//end availableGroups()

	/**
	 * Write the configured groups into the `page` schema's write rules.
	 *
	 * Scoped to the schema PORTALIQ OWNS. `page` is about as generic as a slug
	 * gets and this instance runs ~20 apps in one OpenRegister; a global
	 * slug lookup would happily hand back another app's schema and this method
	 * would then rewrite the authorization of content it has no business
	 * touching.
	 *
	 * An empty group list writes empty rules, which OpenRegister reads as
	 * "grant to nobody" — administrators still bypass RBAC, so the schema
	 * falls back to admin-only rather than to the default-open behaviour a
	 * schema with no write rules at all still has.
	 *
	 * @param array<string> $groups   The normalised group ids.
	 * @param array<string> $previous The groups configured before, which leave the read rule.
	 *
	 * @return bool True when the schema was updated.
	 *
	 * @spec openspec/specs/portal-page-designer/spec.md#requirement-who-may-edit-pages-must-be-configurable-and-enforced-at-the-write
	 * @spec openspec/specs/portal-in-place-editing/spec.md#requirement-writes-to-the-menu-must-be-governed-by-the-editor-groups-req-pie-012
	 * @spec openspec/changes/site-shared-page-blocks/tasks.md#t07
	 */
	public function applyToSchema(array $groups, array $previous=[]): bool {
		$mapper = $this->schemaMapper();
		if ($mapper === null) {
			$this->logger->warning('Portaliq: editor groups saved but OpenRegister is unavailable, page schema not updated');
			return false;
		}

		try {
			return $this->governSchemas(mapper: $mapper, groups: $groups, previous: $previous);
		} catch (Throwable $e) {
			$this->logger->error('Portaliq: failed to write the page schema authorization', ['reason' => $e->getMessage()]);
			return false;
		}
	}//end applyToSchema()

	/**
	 * Write the editor groups into the page schema and the schemas that follow it.
	 *
	 * @param object        $mapper   The schema mapper.
	 * @param array<string> $groups   The normalised group ids.
	 * @param array<string> $previous The groups configured before, which leave the read rule.
	 *
	 * @return bool False when the page schema is not imported yet.
	 *
	 * @spec openspec/specs/portal-page-designer/spec.md#requirement-who-may-edit-pages-must-be-configurable-and-enforced-at-the-write
	 * @spec openspec/specs/portal-in-place-editing/spec.md#requirement-writes-to-the-menu-must-be-governed-by-the-editor-groups-req-pie-012
	 * @spec openspec/changes/site-shared-page-blocks/tasks.md#t07
	 */
	private function governSchemas(object $mapper, array $groups, array $previous): bool {
		$schema = $mapper->findByApplicationAndSlug(slug: self::PAGE_SLUG, application: AppIdentity::APP_ID);
		if ($schema === null) {
			$this->logger->warning('Portaliq: editor groups saved but the page schema is not imported yet');
			return false;
		}

		$this->grantWrites(mapper: $mapper, schema: $schema, groups: $groups, previous: $previous);
		$this->governFollowers(mapper: $mapper, groups: $groups, previous: $previous);
		$this->governGrid(mapper: $mapper, groups: $groups, previous: $previous);

		return true;
	}//end governSchemas()

	/**
	 * Write the editor groups into the schemas that follow the pages.
	 *
	 * The media library, the menus and the notices follow the pages. Any
	 * of them is absent on an instance whose register predates it, which
	 * leaves the pages governed.
	 *
	 * @param object        $mapper   The schema mapper.
	 * @param array<string> $groups   The normalised group ids.
	 * @param array<string> $previous The groups configured before, which leave the read rule.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-page-designer/spec.md#requirement-who-may-edit-pages-must-be-configurable-and-enforced-at-the-write
	 * @spec openspec/specs/portal-in-place-editing/spec.md#requirement-writes-to-the-menu-must-be-governed-by-the-editor-groups-req-pie-012
	 * @spec openspec/changes/site-shared-page-blocks/tasks.md#t07
	 */
	private function governFollowers(object $mapper, array $groups, array $previous): void {
		foreach ([self::MEDIA_SLUG, self::MENU_SLUG, self::NOTICE_SLUG, self::SHARED_BLOCK_SLUG] as $slug) {
			$follower = $mapper->findByApplicationAndSlug(slug: $slug, application: AppIdentity::APP_ID);
			if ($follower !== null) {
				$this->grantWrites(mapper: $mapper, schema: $follower, groups: $groups, previous: $previous);
			}
		}
	}//end governFollowers()

	/**
	 * Write the editor groups into the Mijn page grid schema's create, update
	 * and delete rules, and add them to its read rule: a portal's
	 * administrators get no grant of their own. The editor groups read the
	 * grid because OpenRegister finds an object under its read rule before it
	 * updates or deletes it. With no editor groups only administrators write
	 * (REQ-MPG-007).
	 *
	 * @param object        $mapper   The OpenRegister schema mapper.
	 * @param array<string> $groups   The editor groups.
	 * @param array<string> $previous The groups configured before, which leave the read rule.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-mijn-page-grid/spec.md#requirement-writes-to-a-mijn-pages-grid-must-be-governed-by-the-editor-groups-req-mpg-007
	 */
	private function governGrid(object $mapper, array $groups, array $previous): void {
		$schema = $mapper->findByApplicationAndSlug(slug: self::GRID_SLUG, application: AppIdentity::APP_ID);
		if ($schema === null) {
			return;
		}

		$authorization = $this->authorizationOf(schema: $schema);

		foreach (self::WRITE_ACTIONS as $action) {
			$authorization[$action] = array_values($groups);
		}

		$this->saveAuthorization(mapper: $mapper, schema: $schema, authorization: $authorization, groups: $groups, previous: $previous);
	}//end governGrid()

	/**
	 * Write the editor groups into one schema's write rules, and add them to `read`.
	 *
	 * @param object        $mapper   The schema mapper.
	 * @param object        $schema   The schema entity.
	 * @param array<string> $groups   The normalised group ids.
	 * @param array<string> $previous The groups configured before, which leave the read rule.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/close-portaliq-register-to-staff/specs/admin-ui/spec.md#requirement-only-staff-may-open-portaliqs-nextcloud-app-and-read-its-register
	 */
	private function grantWrites(object $mapper, object $schema, array $groups, array $previous=[]): void {
		$authorization = $this->authorizationOf(schema: $schema);

		// A portal's own administrators keep their grants on that portal's rows
		// (operate-portals-per-organisation REQ-OPO-005).
		foreach (self::WRITE_ACTIONS as $action) {
			$authorization[$action] = array_merge(array_values($groups), (new PortalGrantRules())->grantsIn(rules: ($authorization[$action] ?? [])));
		}

		$this->saveAuthorization(mapper: $mapper, schema: $schema, authorization: $authorization, groups: $groups, previous: $previous);
	}//end grantWrites()

	/**
	 * A schema's authorization as an array, empty when it has none.
	 *
	 * @param object $schema The schema entity.
	 *
	 * @return array<string, mixed>
	 */
	private function authorizationOf(object $schema): array {
		$authorization = ($schema->getAuthorization() ?? []);
		if (is_array($authorization) === false) {
			return [];
		}

		return $authorization;
	}//end authorizationOf()

	/**
	 * Put the editor groups in the read rule, then store the authorization on the schema.
	 *
	 * @param object               $mapper        The schema mapper.
	 * @param object               $schema        The schema entity.
	 * @param array<string, mixed> $authorization The authorization with its write rules already set.
	 * @param array<string>        $groups        The normalised group ids.
	 * @param array<string>        $previous      The groups configured before, which leave the read rule.
	 *
	 * @return void
	 */
	private function saveAuthorization(object $mapper, object $schema, array $authorization, array $groups, array $previous): void {
		$authorization['read'] = $this->readRule(rules: (array)($authorization['read'] ?? []), groups: $groups, previous: $previous);

		$schema->setAuthorization($authorization);
		$mapper->update($schema);
	}//end saveAuthorization()

	/**
	 * The read rule with the editor groups in it.
	 *
	 * The editor groups also read the schema. The register names only the
	 * staff group, so an editor outside it would otherwise be granted the
	 * write and refused the draft it edits. Groups the setting no longer
	 * names leave the read rule; every other rule (the public rule on
	 * published pages, the staff group) stays as it is.
	 *
	 * @param array         $rules    The schema's read rules.
	 * @param array<string> $groups   The normalised group ids.
	 * @param array<string> $previous The groups configured before, which leave the read rule.
	 *
	 * @return array
	 *
	 * @spec openspec/changes/close-portaliq-register-to-staff/specs/admin-ui/spec.md#requirement-only-staff-may-open-portaliqs-nextcloud-app-and-read-its-register
	 */
	private function readRule(array $rules, array $groups, array $previous): array {
		$read = $this->keptReads(rules: $rules, groups: $groups, previous: $previous);
		foreach ($groups as $gid) {
			if (in_array($gid, $read, true) === false) {
				$read[] = $gid;
			}
		}

		return $read;
	}//end readRule()

	/**
	 * The read rules that stay: all but the groups the setting no longer names.
	 *
	 * @param array         $rules    The schema's read rules.
	 * @param array<string> $groups   The normalised group ids.
	 * @param array<string> $previous The groups configured before.
	 *
	 * @return array
	 *
	 * @spec openspec/changes/close-portaliq-register-to-staff/specs/admin-ui/spec.md#requirement-only-staff-may-open-portaliqs-nextcloud-app-and-read-its-register
	 */
	private function keptReads(array $rules, array $groups, array $previous): array {
		$read = [];
		foreach ($rules as $rule) {
			if (is_string($rule) === true && in_array($rule, $previous, true) === true && in_array($rule, $groups, true) === false) {
				continue;
			}

			$read[] = $rule;
		}

		return $read;
	}//end keptReads()

	/**
	 * Normalise a requested group list to unique, non-empty group ids.
	 *
	 * Accepts both the bare ids the API stores and the `{id, label}` objects
	 * the settings picker hands back, because a picker that round-trips its own
	 * option objects is the normal case and silently storing `[null, null]`
	 * would configure nobody while looking configured.
	 *
	 * @param array<mixed> $groups The requested groups.
	 *
	 * @return array<string> The normalised ids.
	 */
	private function normalise(array $groups): array {
		$ids = [];
		foreach ($groups as $entry) {
			$gid = '';
			if (is_string($entry) === true) {
				$gid = trim($entry);
			} else if (is_array($entry) === true && isset($entry['id']) === true && is_string($entry['id']) === true) {
				$gid = trim($entry['id']);
			}

			if ($gid !== '' && in_array($gid, $ids, true) === false) {
				$ids[] = $gid;
			}
		}

		return $ids;
	}//end normalise()

	/**
	 * Resolve OpenRegister's SchemaMapper, or null when unavailable.
	 *
	 * @return object|null The mapper, or null.
	 */
	private function schemaMapper(): ?object {
		return (new ContainerService(container: $this->container))->get(id: self::SCHEMA_MAPPER);
	}//end schemaMapper()
}//end class
