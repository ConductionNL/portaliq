<?php

/**
 * Portaliq Portal Contribution Provider Interface
 *
 * The client-facing extension of the integration registry (ADR-019 / ADR-046).
 * A domain app implements this and registers it under the service alias
 * `OCA\Portaliq\Contribution\IPortalContributionProvider::{appId}` so Portaliq's
 * PortalContributionRegistry can discover it (mirrors OpenRegister's MCP tool
 * provider discovery). The provider declares — per external audience — which
 * OpenRegister collections a subject may see, which actions they may take, and
 * which notification keys they receive. No portal logic lives in the app; no
 * domain logic lives in Portaliq.
 *
 * Contract v2 (ADR-046 amendment 2026-07-06) additions are DUCK-TYPED — the
 * interface stays optional, so a contributing app never hard-depends on it:
 *
 * - `getAudiences(): array` — preferred over getAudience() when present; the
 *   provider is consulted for every audience in the list (open vocabulary).
 * - Collection fields: `minTrust` (`low|substantial|high`, default `low`),
 *   `scopeClaim` (`"claimName"` or `"appId.claimName"` — scope by a
 *   server-managed portalAccount claim instead of the subjectRef), and
 *   `via` (`{register, schema, scopeField, targetField}` — one-hop join
 *   scoping; exactly one hop, deeper chains are rejected fail-closed).
 * - Endpoint actions: `{id, label, endpoint, method?, minTrust?}` — an
 *   instance-local absolute path Portaliq forwards to server-to-server with a
 *   short-lived signed `X-Portal-Subject` assertion (never the client bearer).
 *
 * Every v2 field is optional with a v1-equivalent default, so v1 providers and
 * manifests keep working unchanged.
 *
 * Contribution-manifest-v3 (ADR-063) adds an optional, PRESENTATION-ONLY UI
 * configuration vocabulary, also duck-typed and additive — it NEVER widens data
 * access (the `fields` whitelist, collection scope, and read-side projection stay
 * the sole authorities; a fail-closed server-side normaliser sanitises it):
 *
 * - Collections: `columns` (`[{field, label?, render?}]`, render ∈ text|date|
 *   datetime|badge|currency|boolean|link), `detail` (`{layout: card|timeline,
 *   fields?[]}`), `defaultSort` (`{field, direction: asc|desc}`), `defaultFilters`,
 *   `timeline` (`{label?, provider}`: `provider` names a public method on this
 *   provider taking one object id and returning that object's history; the
 *   portal calls it only after the subject's scoped read of the object
 *   succeeded, and renders the entries as returned, so the provider decides
 *   what is public. A name that is not a plain identifier, or names a
 *   contract method, drops the key; portaliq#723), and on a `kind: inbox`
 *   collection `messageBox` (`{recipientProvider}`: a public method on this
 *   provider taking one message id and returning the recipient identity for
 *   the government message box, or null to keep the message in the portal;
 *   return null for a letter the app sends there itself. Held to the timeline
 *   rule; portaliq passes the value to integriq and keeps it nowhere;
 *   inbox-berichtenbox-channel), and on a case collection `documents`
 *   (`{label?, provider}`: a public method on this provider taking one case
 *   id and returning the documents a resident may see on it, each
 *   `{id, title, kind: decision|document, date, file: {register, schema, id,
 *   fileId}, mimeType?, size?}`; the file reference never leaves the server,
 *   and a download is looked up again in the method's answer; held to the
 *   timeline rule; cases-documents-on-the-case), and `fieldConfigs`
 *   (per-field `{label?, valueLabels?}`: how a field the detail card shows
 *   reads, also when it is no column; a column's own wins).
 * - Actions: `fieldConfigs` (per-whitelisted-field `{label?, visible?, required?,
 *   disabled?, size?, placeholder?, help?}` — a config for a non-whitelisted field
 *   is dropped), `optionsProviders` (per-field `{type: static, options[]}` or
 *   `{type: collection, register, schema, labelField, valueField}` — a collection
 *   dropdown is populated through the SUBJECT-SCOPED collection endpoint, so it can
 *   only offer values the subject may already read), `submitLabel`, `successMessage`.
 * - Create actions: `followUp` (`{action, collection, skipLabel, note?}`): the submit button
 *   creates the record, then runs the row action `action` on it through the collection
 *   `collection` (the ordinary row-action forward, scope and `rowWhen` checked); a second
 *   button labelled `skipLabel` creates it only; `note` stands under the buttons. A malformed
 *   one is dropped (create-action-follow-up).
 * - Create actions: `receipt` (bool, default true): `false` writes no receipt message and
 *   no proof-log record after a successful create, for a create that is no submission to
 *   a government body (a booking, a pupil's hand-in); its own record is the proof
 *   (create-action-may-write-no-receipt).
 * - Create actions: `onCase` (`{crossRef, order, window?: {from, days}, closedText?}`) places
 *   the action on the page of the case its `crossRefs[crossRef]` points at, in `order`; the
 *   window opens the day after the case's `from` date and lasts `days` days, Europe/Amsterdam.
 *   The server fills the cross-reference field in. A malformed `onCase` is dropped, the action
 *   kept (case-page-objection-and-complaint REQ-COC-001).
 * - Contributions: `pages` (`[{id, label?, icon?, group?, blocks[]}]`) composing typed
 *   blocks (`collection`/`action`/`detail`/`richText`/`cta`) whose references
 *   resolve within the SAME contribution; absent → one default page per listable
 *   collection is synthesised (v2 rendering preserved). A page's `group` is a
 *   short label in the reader's language; pages of any app with the same group
 *   share one heading in the site's resident menu, and a page without one sits
 *   under its app's name.
 *
 * portal-page-provisioning adds one further optional, duck-typed field, on
 * BOTH collections and actions:
 *
 * - `anonymous` (`bool`, default `false`) — when `true`, the entry is
 *   surfaced by `PortalContributionRegistry::aggregateAnonymous()` and
 *   reachable with NO bearer session at all (a `type: create` action) or
 *   readable with no session (a collection). Mutually exclusive with a
 *   non-`low` `minTrust` on the SAME entry — `PortalManifestNormaliser`
 *   drops `anonymous` fail-closed when both are declared, so a malformed
 *   manifest can never widen access. A provider that never sets `anonymous`
 *   is byte-identical to today: every entry stays bearer-required.
 *
 * site-member-voting-record-and-confidential-papers adds two optional, duck-typed keys:
 *
 * - `publicRecords` (`[{id, label, group?, listProvider, recordProvider}]`) — record lists
 *   read with no subject. Both providers name public methods on the provider (a plain
 *   identifier, never a contract method). `listProvider()` returns `[{id, title, subtitle?,
 *   image?}]`, `recordProvider(id)` returns `{title, subtitle?, summary[], columns[],
 *   rows[], note?}` or null. Portaliq fetches a record only for an id the list holds.
 * - `documents.opened` on a collection — a public method called before a paper streams,
 *   with the object id, the document id and the session's subject (subjectRef, trust,
 *   identityType, audience). Anything but `true` streams nothing (fail-closed, 503).
 *
 * a-report-without-an-account (REQ-RWA-008) adds one optional, duck-typed key:
 *
 * - `reportCaseTypes` (`[{id, label, register?, schema?}]`) — the case types this app takes a
 *   report filed without an account on. Read with no subject; the page designer offers them
 *   when an author places a report block, and a choice sets the block's `caseType`, `register`
 *   and `schema`. Configuration only: a report is still checked against the case type's own
 *   declaration when it is filed.
 * - `reportThreadFacts` (`string`) — a public method of the provider (a plain identifier, never a
 *   contract method) that portaliq calls with a report id when the reporter opens the thread of a
 *   report on one of this app's `reportCaseTypes`. It returns `[{key, value, label?, kind?}]`:
 *   what the app shows the reporter about the case, such as where it stands. `kind` is `status`
 *   (drawn as the pill beside the subject), `date` or `text`. Portaliq keeps ten facts at most,
 *   plain text only; an app that declares nothing shows nothing (REQ-RWA-003).
 *
 * @category Contribution
 * @package  OCA\Portaliq\Contribution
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
 * @spec openspec/changes/archive/2026-09-07-contract-v2/tasks.md#T2
 * @spec openspec/specs/portal-page-provisioning/spec.md#requirement-anonymous-submission-must-be-available-without-an-identity-provider
 */

declare(strict_types=1);

namespace OCA\Portaliq\Contribution;

/**
 * Contract a domain app implements to contribute to a subject's portal.
 *
 * @spec openspec/changes/archive/2026-12-02-supplier-portal/tasks.md#T04
 */
interface IPortalContributionProvider {
	/**
	 * The external audience this provider contributes to.
	 *
	 * @return string "supplier" or "client".
	 *
	 * @spec openspec/changes/archive/2026-12-02-supplier-portal/tasks.md#T04
	 */
	public function getAudience(): string;

	/**
	 * Describe this app's contribution for a specific authenticated subject, or
	 * null when the app has nothing to contribute to that subject.
	 *
	 * The returned array is a declarative manifest — never raw domain data:
	 * `app`, `label`, `collections` (each with register/schema/label), `actions`
	 * (each with id/label/endpoint), and `notifications` (rule keys). Portaliq
	 * renders it and reads the collections through OpenRegister, RBAC-scoped to
	 * the subject; the app is never called to *list* data (ADR-022).
	 *
	 * @param array<string, mixed> $subject The resolved subject (subjectRef,
	 *                                      audience, organisation, ...), all
	 *                                      server-derived.
	 *
	 * @return array<string, mixed>|null The contribution manifest, or null.
	 *
	 * @spec openspec/changes/archive/2026-12-02-supplier-portal/tasks.md#T04
	 */
	public function getContribution(array $subject): ?array;
}//end interface
