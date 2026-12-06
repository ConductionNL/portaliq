<?php

declare(strict_types=1);

/**
 * Register authorization guard.
 *
 * 🔴 THIS TEST EXISTS BECAUSE THE REGISTER LOOKS HALF-FINISHED.
 *
 * Every schema in `portaliq_register.json` grants `read` and lists no write
 * action at all. A reader who does not know OpenRegister's rule sees an
 * incomplete block and completes it — and completing it hands every
 * authenticated user the ability to rewrite portal sessions, portal accounts
 * and OIDC state by PUTing the OpenRegister objects API directly.
 *
 * I am that reader. On 2026-08-15 I measured that declaring a `read`-only
 * block flips a non-admin write from 201 to 403, concluded it was an
 * accidental side effect of the `publicRead` sweep, and opened five PRs
 * granting `create`/`update`/`delete` to `authenticated` across the fleet.
 * hermiq's `AgentAuthorizationTest` — which exists for exactly this reason —
 * failed and stopped it. portaliq had no such guard. Now it does.
 *
 * THE RULE: OpenRegister fails closed on an action a NON-EMPTY authorization
 * block does not list. `MagicRbacHandler` — "an omitted action yields
 * owner-only rows"; `PermissionHandler` — "if authorization is configured but
 * the action is not granted, access is denied". Owners and admins are admitted
 * before that check, so the owner keeps full control of their own rows.
 * **Omission IS the mechanism**, not an oversight.
 *
 * @category Tests
 * @package  OCA\Portaliq\Tests\Unit\Settings
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @link https://conduction.nl
 */

namespace OCA\Portaliq\Tests\Unit\Settings;

use PHPUnit\Framework\TestCase;

/**
 * @coversNothing Guards a declarative register file, not a PHP class.
 */
class RegisterAuthorizationTest extends TestCase {


	/**
	 * The register's schemas.
	 *
	 * @return array<string, mixed> The schemas.
	 */
	private function schemas(): array {
		$path = __DIR__.'/../../../lib/Settings/portaliq_register.json';
		$this->assertFileExists($path, 'The register file must exist.');
		$register = json_decode((string)file_get_contents($path), true);
		$this->assertIsArray($register, 'The register must be valid JSON.');

		return (array)($register['components']['schemas'] ?? []);

	}//end schemas()


	/**
	 * No schema may grant a WRITE action to a broad group.
	 *
	 * The schemas holding a citizen's session, account and OIDC state are the
	 * whole reason this matters: a `create`/`update`/`delete` grant to
	 * `authenticated` or `public` lets any signed-in visitor rewrite another
	 * visitor's session record through the generic objects API, with no
	 * portaliq code involved and nothing in portaliq's logs.
	 *
	 * @return void
	 */
	public function testNoSchemaGrantsAWriteActionToABroadGroup(): void {
		$broad = ['authenticated', 'public'];
		$offenders = [];

		foreach ($this->schemas() as $name => $body) {
			$authorization = ($body['authorization'] ?? null);
			if (is_array($authorization) === false) {
				continue;
			}

			foreach (['create', 'update', 'delete'] as $verb) {
				foreach ((array)($authorization[$verb] ?? []) as $rule) {
					$group = $rule;
					if (is_array($rule) === true) {
						$group = ($rule['group'] ?? '');
					}

					if (in_array($group, $broad, true) === true) {
						$offenders[] = "{$name}.{$verb} -> {$group}";
					}
				}
			}
		}

		$this->assertSame(
			[],
			$offenders,
			"A write action was granted to a broad group. The omission of write "
			."actions is DELIBERATE — OpenRegister fails closed on an action a "
			."non-empty authorization block does not list, while owners and "
			."admins are admitted before that check. Completing the block "
			."hands every authenticated user write access to these rows "
			."through the generic objects API. If a specific schema genuinely "
			."needs a broad write grant, change THIS TEST in the same commit "
			."and say why.\nOffenders: ".implode(', ', $offenders)
		);

	}//end testNoSchemaGrantsAWriteActionToABroadGroup()


	/**
	 * Every schema still declares a READ rule.
	 *
	 * The pair to the assertion above. A register that granted nothing at all
	 * would satisfy the write check trivially while serving no content — the
	 * failure that looks exactly like a working security control.
	 *
	 * @return void
	 */
	public function testEverySchemaStillDeclaresAReadRule(): void {
		$missing = [];
		foreach ($this->schemas() as $name => $body) {
			$read = (($body['authorization'] ?? [])['read'] ?? null);
			if (is_array($read) === false || $read === []) {
				$missing[] = $name;
			}
		}

		$this->assertSame([], $missing, 'Schemas with no read rule: '.implode(', ', $missing));

	}//end testEverySchemaStillDeclaresAReadRule()


	/**
	 * What a reporter gave about themselves is readable by no broad group.
	 *
	 * The schema's own description says nothing in it is reachable except
	 * through a reveal the named custodian allowed, and portaliq reads it only
	 * inside that reveal, with RBAC off. A `read` grant to `authenticated`
	 * handed every signed-in Nextcloud user the reporter's name, e-mail
	 * address and phone number through OpenRegister's own objects API
	 * (portaliq#800). `admin` is the tightest rule the register can state, the
	 * same one the traffic and activity schemas carry.
	 *
	 * @return void
	 */
	public function testTheReporterContactIsReadableByNoBroadGroup(): void {
		$read = (($this->schemas()['portalReporterContact']['authorization'] ?? [])['read'] ?? null);

		$this->assertSame(['admin'], $read);

	}//end testTheReporterContactIsReadableByNoBroadGroup()



	/**
	 * The schemas whose read rules admit the `public` group.
	 *
	 * A rule is either a bare group name or an object with a `group` key (and
	 * optionally a `match` condition); both shapes count.
	 *
	 * @param array<string, mixed> $authorization One authorization block.
	 *
	 * @return array<int, mixed> The read rules that name `public`.
	 */
	private function publicReadRules(array $authorization): array {
		$rules = [];
		foreach ((array)($authorization['read'] ?? []) as $rule) {
			$group = $rule;
			if (is_array(value: $rule) === true) {
				$group = ($rule['group'] ?? '');
			}

			if ($group === 'public') {
				$rules[] = $rule;
			}
		}

		return $rules;

	}//end publicReadRules()


	/**
	 * The anonymous read set is pinned by schema NAME, not by count.
	 *
	 * A count passes while the wrong schemas are marked. These are the CMS
	 * schemas the public site reads: the menu, the glossary and the published
	 * pages. `portal` stays off the list: no public page reads a portal row
	 * through OpenRegister's RBAC, and the 29 Nov decision on
	 * rbac-default-authenticated narrows the public set to what a public
	 * controller actually reads.
	 *
	 * @spec openspec/changes/archive/2026-11-30-portal-public-search/tasks.md#task-1-grant-the-public-read-group-to-the-cms-schemas
	 *
	 * @return void
	 */
	public function testThePublicReadSetIsPinnedBySchemaName(): void {
		$public = [];
		foreach ($this->schemas() as $name => $body) {
			if ($this->publicReadRules(authorization: (array)($body['authorization'] ?? [])) !== []) {
				$public[] = $name;
			}
		}

		sort(array: $public);

		$this->assertSame(
			expected: ['glossaryTerm', 'menu', 'page'],
			actual: $public,
			message: 'The schemas an anonymous visitor may read changed. Add or remove '
			.'a schema here only in the same commit that changes its rule, and '
			.'say why.'
		);

	}//end testThePublicReadSetIsPinnedBySchemaName()


	/**
	 * A page is public only once it is published.
	 *
	 * RBAC answers "may this caller read this row", publication answers "is
	 * this row ready to be seen"; for pages the public rule carries both.
	 *
	 * @spec openspec/changes/archive/2026-11-30-portal-public-search/tasks.md#task-1-grant-the-public-read-group-to-the-cms-schemas
	 *
	 * @return void
	 */
	public function testThePagePublicRuleAdmitsOnlyPublishedPages(): void {
		$rules = $this->publicReadRules(authorization: (array)($this->schemas()['page']['authorization'] ?? []));

		$this->assertSame(expected: [['group' => 'public', 'crossOrganisation' => true, 'match' => ['status' => 'published']]], actual: $rules);

	}//end testThePagePublicRuleAdmitsOnlyPublishedPages()


	/**
	 * The rows carrying a visitor's identity or submissions are never public.
	 *
	 * These are the rows that must never appear in a public search; the
	 * assertion exists so a later edit cannot quietly add them. A schema not
	 * (or no longer) in the register trivially holds.
	 *
	 * @spec openspec/changes/archive/2026-11-30-portal-public-search/tasks.md#task-1-grant-the-public-read-group-to-the-cms-schemas
	 *
	 * @return void
	 */
	public function testVisitorIdentityAndSubmissionSchemasAreNotPublic(): void {
		$schemas = $this->schemas();
		$names   = [
			'portalSession',
			'portalAccount',
			'portalSubmission',
			'portalMessage',
			'portalAuditEntry',
			'portalOidcState',
			'portalIntakeSubmission',
		];

		$offenders = [];
		foreach ($names as $name) {
			$authorization = (array)(($schemas[$name] ?? [])['authorization'] ?? []);
			if ($this->publicReadRules(authorization: $authorization) !== []) {
				$offenders[] = $name;
			}

			foreach ((array)($authorization['export'] ?? []) as $rule) {
				$group = $rule;
				if (is_array($rule) === true) {
					$group = ($rule['group'] ?? '');
				}

				if (in_array(needle: $group, haystack: ['public', 'authenticated'], strict: true) === true) {
					$offenders[] = $name.'.export';
				}
			}
		}

		$this->assertSame(expected: [], actual: $offenders, message: 'Visitor rows readable by a broad group: '.implode(', ', $offenders));

	}//end testVisitorIdentityAndSubmissionSchemasAreNotPublic()


	/**
	 * Every schema states its own authorization block; none leans on a default.
	 *
	 * Once OpenRegister's absent-authorization default flips to authenticated
	 * (rbac-default-authenticated), a schema with no block changes meaning; an
	 * explicit block on every schema keeps this register's meaning fixed. The
	 * register-level block is not public either, so it opens nothing a schema
	 * leaves out.
	 *
	 * @spec openspec/changes/archive/2026-11-30-portal-public-search/tasks.md#task-1-grant-the-public-read-group-to-the-cms-schemas
	 *
	 * @return void
	 */
	public function testEverySchemaDeclaresItsOwnAuthorizationBlock(): void {
		$missing = [];
		foreach ($this->schemas() as $name => $body) {
			$authorization = ($body['authorization'] ?? null);
			if (is_array($authorization) === false || $authorization === []) {
				$missing[] = $name;
			}
		}

		$this->assertSame(
			expected: [],
			actual: $missing,
			message: 'Schemas without their own authorization block: '.implode(separator: ', ', array: $missing)
		);

		$path     = __DIR__.'/../../../lib/Settings/portaliq_register.json';
		$register = json_decode(json: (string)file_get_contents(filename: $path), associative: true);
		foreach ((array)($register['components']['registers'] ?? []) as $name => $body) {
			$this->assertSame(
				expected: [],
				actual: $this->publicReadRules(authorization: (array)($body['authorization'] ?? [])),
				message: "Register {$name} must not open a public read for every schema."
			);
		}

	}//end testEverySchemaDeclaresItsOwnAuthorizationBlock()


}//end class
