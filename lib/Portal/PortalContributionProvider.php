<?php

/**
 * Portaliq's built-in, config-driven Portal Contribution Provider
 *
 * A contributing app exposes its portal contribution by implementing the class
 * `OCA\{Namespace}\Portal\PortalContributionProvider` (implementing
 * IPortalContributionProvider). PortalContributionRegistry discovers each app's
 * provider by that concrete FQCN — the DI container constructs any autoloadable
 * class by reflection, so discovery works across apps (mirroring OpenRegister's
 * MCP tool-provider discovery).
 *
 * portal-page-provisioning replaces this class's previous hardcoded-demo body
 * (see git history) with a CONFIG-DRIVEN read: it reads ACTIVE (`status:
 * active`) `portalPage` OpenRegister objects (register `portaliq`, schema
 * `portalPage`) through the existing PortalObjectReader — no direct
 * OpenRegister client call in this class (ADR-022) — and converts each 1:1
 * into the manifest shape `IPortalContributionProvider::getContribution()`
 * already documents, before handing it to the SAME `PortalManifestNormaliser`
 * every provider's output passes through (no normaliser code change needed).
 * This is the designed replacement point the previous demo's own docblock
 * flagged ("delete it once real contributions exist" — see design.md Open
 * Question OQ1): provisioning a citizen-facing portal page becomes writing a
 * `portalPage` object through the standard OpenRegister objects API, zero
 * Portaliq PHP per page. The former hardcoded demo manifest now ships as a
 * seed `portalPage` object (`lib/Settings/portaliq_register.json`,
 * `dev-citizen-intake`), preserving the dev-exercisable-out-of-the-box
 * property this class always had.
 *
 * `readCollection()` is called with an EMPTY `scopeField`/`subjectRef` —
 * deliberately: `portalPage` objects are configuration, not subject data,
 * so there is no per-subject scope to enforce here. The `status: active`
 * filter is the only narrowing; PortalObjectReader's per-row
 * scope-verification is a no-op when `scopeField === ''` (its `verifyScope()`
 * guard is `$scopeField !== '' && …`), so every active `portalPage` object
 * legitimately comes back. A `draft` object is excluded by the filter and
 * therefore never appears in any aggregate — including `aggregateAnonymous()`,
 * which consults this SAME method (contract-v2's `getContribution()` duck
 * type, called once per active audience).
 *
 * @category Portal
 * @package  OCA\Portaliq\Portal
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
 * @spec openspec/changes/archive/2026-12-02-supplier-portal/tasks.md#T04
 * @spec openspec/changes/archive/2026-09-07-contract-v2/tasks.md#T9
 * @spec openspec/specs/portal-page-provisioning/spec.md#requirement-an-app-must-be-able-to-provision-a-portal-page-as-data
 * @spec openspec/specs/portal-page-provisioning/spec.md#requirement-an-app-must-be-able-to-provision-a-portal-page-as-data
 * @spec openspec/specs/portal-page-provisioning/spec.md#requirement-an-app-must-be-able-to-provision-a-portal-page-as-data
 */

declare(strict_types=1);

namespace OCA\Portaliq\Portal;

use OCA\Portaliq\Contribution\IPortalContributionProvider;
use OCA\Portaliq\Service\RowIdLookup;
use OCA\Portaliq\Service\ScopedCollectionReaderInterface;
use OCP\Security\ISecureRandom;
use Psr\Log\LoggerInterface;

/**
 * Config-driven contribution provider: reads active `portalPage` objects,
 * AND (landing-page-provisioning) folds active `form` objects into the
 * dedicated `anonymous` pseudo-audience as synthesised anonymous `type:
 * create` submission actions — see `synthesiseFormActions()`.
 *
 * @spec openspec/changes/archive/2026-12-02-supplier-portal/tasks.md#T04
 * @spec openspec/specs/portal-page-provisioning/spec.md#requirement-an-app-must-be-able-to-provision-a-portal-page-as-data
 * @spec openspec/specs/landing-page-provisioning/spec.md#requirement-a-landing-pages-form-is-submittable-with-no-portal-session
 */
class PortalContributionProvider implements IPortalContributionProvider {
	/**
	 * The register/schema `portalPage` objects live in.
	 */
	private const REGISTER = 'portaliq';

	private const SCHEMA = 'portalPage';

	/**
	 * The schema active `form` objects live in (landing-page-provisioning).
	 */
	private const FORM_SCHEMA = 'form';

	/**
	 * The dedicated pseudo-audience under which synthesised form-submission
	 * actions are surfaced — landing-page forms have no `portalAccount`
	 * audience of their own, unlike a `portalPage` contribution.
	 */
	private const ANONYMOUS_FORM_AUDIENCE = 'anonymous';

	/**
	 * Builds each active form's submission action.
	 *
	 * @var FormSubmitActions
	 */
	private readonly FormSubmitActions $formActions;

	/**
	 * The remembered reads by schema, with the write generation they were made in.
	 *
	 * @var array<string, array{generation: int, at: int, rows: array<int, array<string, mixed>>}>
	 */
	private array $reads = [];

	/**
	 * How long a read is kept at most, in nanoseconds. A web request ends
	 * well within it; a long-running process (a background job worker)
	 * still sees another process's writes after at most this long.
	 *
	 * @var integer
	 */
	private const READ_KEPT_NS = 1000000000;

	/**
	 * Constructor.
	 *
	 * @param ScopedCollectionReaderInterface $objectReader Reads `portalPage`/`form`
	 *                                         objects (ADR-022 — no direct OR
	 *                                         client call in this class).
	 * @param ISecureRandom $random Mints each submission action's per-request nonce.
	 * @param LoggerInterface $logger The logger.
	 * @param ContributionReadGeneration $generation Moves on with every object write; a read is kept until it does.
	 */
	public function __construct(
		private readonly ScopedCollectionReaderInterface $objectReader,
		private readonly ISecureRandom $random,
		private readonly LoggerInterface $logger,
		private readonly ContributionReadGeneration $generation=new ContributionReadGeneration(),
	) {
		$this->formActions = new FormSubmitActions(random: $this->random, logger: $logger);
	}//end __construct()

	/**
	 * {@inheritDoc}
	 *
	 * The v1 fallback the registry consults only when `getAudiences()` is
	 * absent — it never is here, since this class always implements it — kept
	 * for interface compliance (the method is NOT duck-typed/optional).
	 *
	 * @return string
	 *
	 * @spec openspec/changes/archive/2026-12-02-supplier-portal/tasks.md#T04
	 */
	public function getAudience(): string {
		$audiences = $this->getAudiences();
		return ($audiences[0] ?? '');
	}//end getAudience()

	/**
	 * The distinct `audience` values across every ACTIVE `portalPage` object
	 * (portal-page-provisioning) — dynamic, replacing the previous hardcoded
	 * `['supplier']`. Empty when no `portalPage` objects exist yet, or when
	 * OpenRegister is unavailable; this class degrades to contributing
	 * nothing, never null/throws (the same fail-closed "provider degrades to
	 * nothing" contract every duck-typed provider honours per
	 * `PortalContributionRegistry::aggregateFor()`'s try/catch).
	 *
	 * @return array<int, string>
	 *
	 * @spec openspec/specs/portal-page-provisioning/spec.md#requirement-an-app-must-be-able-to-provision-a-portal-page-as-data
	 */
	public function getAudiences(): array {
		$audiences = [];
		foreach ($this->activePortalPages() as $row) {
			$audience = ($row['audience'] ?? null);
			if (is_string($audience) === true && $audience !== '' && in_array($audience, $audiences, true) === false) {
				$audiences[] = $audience;
			}
		}

		// Landing-page-provisioning: at least one active `form` object makes
		// the dedicated anonymous pseudo-audience consultable, so its
		// synthesised submission action(s) reach `aggregateAnonymous()`.
		if (in_array(self::ANONYMOUS_FORM_AUDIENCE, $audiences, true) === false && count($this->activeForms()) > 0) {
			$audiences[] = self::ANONYMOUS_FORM_AUDIENCE;
		}

		return $audiences;
	}//end getAudiences()

	/**
	 * {@inheritDoc}
	 *
	 * Reads every ACTIVE `portalPage` object whose `audience` matches the
	 * subject's, converts the FIRST matching one (by object id, ascending —
	 * deterministic) 1:1 into the manifest shape. Multiple active objects for
	 * the SAME audience is a data-authoring concern (design.md, Open Question
	 * OQ2): this NEVER merges — merging two independently-authored manifests
	 * could silently combine an unrelated app's field whitelist with
	 * another's — it picks one deterministically and logs a warning on the
	 * collision.
	 *
	 * A collection/action entry that does not declare its OWN `minTrust`
	 * inherits the contribution-level `minTrust` (the schema's documented
	 * default-with-override semantics); an entry that DOES declare one is
	 * never touched — the entry's own value always wins.
	 *
	 * @param array<string, mixed> $subject The resolved subject.
	 *
	 * @return array<string, mixed>|null
	 *
	 * @spec openspec/changes/archive/2026-12-02-supplier-portal/tasks.md#T04
	 * @spec openspec/specs/portal-page-provisioning/spec.md#requirement-an-app-must-be-able-to-provision-a-portal-page-as-data
	 * @spec openspec/specs/portal-page-provisioning/spec.md#requirement-an-app-must-be-able-to-provision-a-portal-page-as-data
	 */
	public function getContribution(array $subject): ?array {
		$audience = (string)($subject['audience'] ?? '');
		if ($audience === '') {
			return null;
		}

		$contribution = $this->pageContribution(audience: $audience);

		// Landing-page-provisioning: fold every active `form` object's
		// synthesised anonymous submission action into the dedicated
		// pseudo-audience — additive, never displaces a portalPage-declared
		// contribution for the SAME audience.
		if ($audience === self::ANONYMOUS_FORM_AUDIENCE) {
			$contribution = $this->withFormActions(contribution: $contribution);
		}

		return $contribution;
	}//end getContribution()

	/**
	 * The contribution of the active portalPage for an audience; the lowest
	 * id wins when several match, and that is logged.
	 *
	 * @param string $audience The subject's audience.
	 *
	 * @return array<string, mixed>|null The contribution, or null when no page matches.
	 */
	private function pageContribution(string $audience): ?array {
		$matches = $this->pagesFor(audience: $audience);
		if ($matches === []) {
			return null;
		}

		usort($matches, fn (array $a, array $b): int => $this->rowId(row: $a) <=> $this->rowId(row: $b));
		if (count($matches) > 1) {
			$this->logger->warning(
				'Portaliq: multiple active portalPage objects for one audience — picking the first, not merging',
				['audience' => $audience, 'count' => count($matches)]
			);
		}

		return $this->toContribution(row: $matches[0]);
	}//end pageContribution()

	/**
	 * The active portalPage rows for an audience, in read order.
	 *
	 * @param string $audience The subject's audience.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function pagesFor(string $audience): array {
		$matches = [];
		foreach ($this->activePortalPages() as $row) {
			if (($row['audience'] ?? null) === $audience) {
				$matches[] = $row;
			}
		}

		return $matches;
	}//end pagesFor()

	/**
	 * The contribution with the forms' submission actions appended; an empty
	 * contribution is made for them when there is none.
	 *
	 * @param array<string, mixed>|null $contribution The page contribution, if any.
	 *
	 * @return array<string, mixed>|null The contribution, still null when no form is submittable.
	 */
	private function withFormActions(?array $contribution): ?array {
		$formActions = $this->synthesiseFormActions();
		if ($formActions === []) {
			return $contribution;
		}

		if ($contribution === null) {
			$contribution = ['label' => '', 'collections' => [], 'actions' => [], 'pages' => []];
		}

		$contribution['actions'] = array_merge($contribution['actions'], $formActions);

		return $contribution;
	}//end withFormActions()

	/**
	 * Convert one `portalPage` object row into the manifest shape every
	 * provider's `getContribution()` returns.
	 *
	 * @param array<string, mixed> $row The `portalPage` object row.
	 *
	 * @return array<string, mixed>
	 */
	private function toContribution(array $row): array {
		$contributionMinTrust = ($row['minTrust'] ?? null);
		if (is_string($contributionMinTrust) === false || $contributionMinTrust === '') {
			$contributionMinTrust = null;
		}

		$collections = (array)($row['collections'] ?? []);
		$actions = (array)($row['actions'] ?? []);

		$contribution = [
			'label' => (string)($row['label'] ?? ''),
			'collections' => $this->applyContributionMinTrust(entries: $collections, contributionMinTrust: $contributionMinTrust),
			'actions' => $this->applyContributionMinTrust(entries: $actions, contributionMinTrust: $contributionMinTrust),
			'pages' => (array)($row['pages'] ?? []),
		];

		// `notifications` is the per-rule-key opt-in NotificationDispatchService
		// reads straight off the contribution (`$contribution['notifications']`)
		// — an app declaring no matching key gets no out-of-band email for that
		// trigger. It is forwarded only when the row actually declares a list,
		// so the fail-closed default (no key => no email) is preserved exactly:
		// an absent or malformed value leaves the array key off entirely, which
		// is the same shape a provider that never declared one produces.
		//
		// Without this, `portal-page-provisioning`'s move to a config-driven
		// provider left the opt-in UNREACHABLE for a data-provisioned page: the
		// deleted hardcoded demo declared RULE_MESSAGE_CREATED and
		// RULE_STATUS_CHANGED, and nothing carried them over.
		$notifications = ($row['notifications'] ?? null);
		if (is_array($notifications) === true && $notifications !== []) {
			$contribution['notifications'] = array_values($notifications);
		}

		return $contribution;
	}//end toContribution()

	/**
	 * Fill the contribution-level `minTrust` default onto every entry that
	 * does not declare its OWN `minTrust`; an entry with its own value is
	 * never touched — the entry-level value always wins (the schema's
	 * documented default-with-override semantics).
	 *
	 * @param array<int, mixed> $entries The raw collections or actions.
	 * @param string|null $contributionMinTrust The contribution-level default, or null when absent.
	 *
	 * @return array<int, mixed>
	 */
	private function applyContributionMinTrust(array $entries, ?string $contributionMinTrust): array {
		if ($contributionMinTrust === null) {
			return $entries;
		}

		foreach ($entries as $index => $entry) {
			if (is_array($entry) === true && array_key_exists('minTrust', $entry) === false) {
				$entries[$index]['minTrust'] = $contributionMinTrust;
			}
		}

		return $entries;
	}//end applyContributionMinTrust()

	/**
	 * Read every ACTIVE `portalPage` object. `scopeField`/`subjectRef` are
	 * deliberately empty — `portalPage` rows are configuration, not subject
	 * data, so PortalObjectReader's per-row scope check (a no-op when
	 * `scopeField === ''`) never excludes a row; `status: active` is the
	 * only narrowing filter. Degrades to `[]` on any OpenRegister error
	 * (PortalObjectReader's own fail-closed contract).
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function activePortalPages(): array {
		return $this->activeRows(schema: self::SCHEMA);
	}//end activePortalPages()

	/**
	 * Read every ACTIVE `form` object (landing-page-provisioning). Same
	 * fail-closed/no-scope contract as `activePortalPages()` — `form`
	 * objects are configuration created by
	 * `LandingPageProvisioningService`, not subject data.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function activeForms(): array {
		return $this->activeRows(schema: self::FORM_SCHEMA);
	}//end activeForms()

	/**
	 * The ACTIVE rows of one of portaliq's configuration schemas, read once
	 * until the next object write (ContributionReadGeneration).
	 *
	 * One aggregate asks this provider for its audiences once per question
	 * and for each audience's contribution, and the change-rule index builds
	 * an aggregate on every object create of any app. Each question used to
	 * read the same rows again. A read is kept for at most READ_KEPT_NS, so
	 * a long-running process sees other processes' writes too.
	 *
	 * @param string $schema The schema slug: `portalPage` or `form`.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function activeRows(string $schema): array {
		$generation = $this->generation->current();
		$now        = hrtime(true);
		$kept       = ($this->reads[$schema] ?? null);
		if ($kept !== null && $kept['generation'] === $generation && ($now - $kept['at']) < self::READ_KEPT_NS) {
			return $kept['rows'];
		}

		$rows = $this->objectReader->readCollection(
			register: self::REGISTER,
			schema: $schema,
			scopeField: '',
			subjectRef: '',
			limit: 200,
			filter: ['status' => 'active']
		);
		$this->reads[$schema] = ['generation' => $generation, 'at' => $now, 'rows' => $rows];

		return $rows;
	}//end activeRows()

	/**
	 * Convert every active `form` object into ONE synthesised `anonymous:
	 * true`, `type: create` action targeting the form's own `destination`
	 * (decision 179: no `landingPageSubmission` in between), whitelisting the
	 * form's declared field ids plus the fixed tracking fields
	 * (`utmFirstTouch`/`utmLastTouch`/`referrer`), and carrying
	 * `formId`/`pageId`/`pageRoute`/`portal`/`sourceApp`/
	 * `externalReference`/`campaign`/`submittedAt`/`nonce` as `server`
	 * values a client can never override. A form without a destination is
	 * not submittable until an administrator names one; it is logged.
	 *
	 * `submittedAt`/`nonce` are minted freshly HERE, on every call — this
	 * method runs once per HTTP request that resolves the anonymous
	 * aggregate (`ContributionController::createAnonymous()` re-derives its
	 * authorised action on every submission, with no cross-request caching
	 * on this path today), so each submission attempt gets its own
	 * timestamp/nonce even though the `form` object itself is read-only
	 * configuration.
	 *
	 * A `form` with no resolvable id, or with zero declared field ids, is
	 * skipped (fail-closed — never a submittable action with an empty
	 * whitelist).
	 *
	 * @return array<int, array<string, mixed>>
	 *
	 * @spec openspec/specs/landing-page-provisioning/spec.md#requirement-a-landing-pages-form-is-submittable-with-no-portal-session
	 */
	private function synthesiseFormActions(): array {
		$actions = [];
		foreach ($this->activeForms() as $row) {
			$action = $this->formActions->action(row: $row, formId: $this->rowId(row: $row));
			if ($action !== null) {
				$actions[] = $action;
			}
		}

		return $actions;
	}//end synthesiseFormActions()

	/**
	 * Resolve a row's identifier (`id`/`uuid`, flat or in `@self`) for the
	 * deterministic first-match ordering.
	 *
	 * @param array<string, mixed> $row The normalised row.
	 *
	 * @return string
	 */
	private function rowId(array $row): string {
		return ((new RowIdLookup())->firstIdOrUuid(row: $row) ?? '');
	}//end rowId()
}//end class
