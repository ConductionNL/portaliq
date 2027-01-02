<?php

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Settings;

use OCA\Portaliq\Service\Identity\ContactAddressBook;
use OCA\Portaliq\Service\Identity\ContactAddressValues;
use Opis\JsonSchema\Validator;
use PHPUnit\Framework\TestCase;

/**
 * Guards the contract-v2 register config delta (the WHOLE config change of
 * this slice): portalAccount gains the server-managed `claims` object property
 * with a nil-UUID example, both versions bump to 0.2.0 for the repair-path
 * re-import, `required` stays untouched (union-merge caution, migration.md),
 * and the dev seed accounts carry placeholders only.
 *
 * @spec openspec/changes/archive/2026-09-07-contract-v2/tasks.md#T4
 * @spec openspec/changes/archive/2026-09-07-contract-v2/tasks.md#T9
 */
class PortaliqRegisterConfigTest extends TestCase {

	private const NIL_UUID = '00000000-0000-0000-0000-000000000000';

	/**
	 * @var array<string, mixed>
	 */
	private static array $register = [];

	/**
	 * Assert a schema is NOT readable by an anonymous visitor.
	 *
	 * Reads `authorization.read`, which is the only thing that decides this.
	 * OpenRegister has a special `public` group; its presence in a read rule
	 * is what grants anonymous access, and its absence is what withholds it.
	 *
	 * @param string $name The schema name.
	 *
	 * @return void
	 */
	private function assertNeverPublic(string $name): void {
		$schema = self::$register['components']['schemas'][$name];
		$read = $schema['authorization']['read'] ?? [];

		$this->assertNotEmpty($read, $name . ' must declare its read authorization');

		$groups = array_map(
			static fn ($rule) => is_array($rule) ? ($rule['group'] ?? null) : $rule,
			$read
		);

		$this->assertNotContains('public', $groups, $name . ' must never be anonymously readable');
	}//end assertNeverPublic()


	public static function setUpBeforeClass(): void {
		$json = (string)file_get_contents(__DIR__ . '/../../../lib/Settings/portaliq_register.json');
		self::$register = (array)json_decode($json, true);

	}//end setUpBeforeClass()

	public function testRegisterJsonParsesAndVersionsAreBumped(): void {
		$this->assertNotSame([], self::$register, 'register JSON must parse');
		// 0.12.0: declared `components.registers.portaliq` — the register
		// itself. OpenRegister's ImportHandler creates a Register row from that
		// key and nowhere else on the main/beta lines, so until now a clean
		// install created 9 schemas and ZERO registers and every
		// GET /api/objects/portaliq/<schema> answered HTTP 404
		// "Register not found: 'portaliq'". The version bump is load-bearing:
		// importFromApp is version-gated, so a frozen info.version would never
		// re-import and the register would stay absent on existing installs.
		// 0.11.0 (portalSession 0.3.0): declared `authTime` on portalSession.
		// PortalSessionService::mintSession() has always written it, but the
		// schema never described it, so OpenRegister's MagicMapper discarded it
		// on EVERY session mint ("Discarding 1 property the schema \"Portal
		// Session\" does not declare: authTime") and the stored row silently
		// lost the origin-login timestamp. Additive.
		// 0.10.0 (portalPage 0.2.0): re-seeded the SUPPLIER demo portalPage that
		// portal-page-provisioning deleted without carrying over (only the
		// citizen page shipped, so a fresh install contributed nothing to a
		// supplier), and declared the contract-v3 vocabulary the normaliser
		// already consumes but the schema never described — `label`/`kind`/
		// `rowActions`/`defaultSort`/`filesUpload`/`filesDownload` on
		// collections, `submitLabel`/`successMessage`/`fieldConfigs`/
		// `optionsProviders` on actions, and the contribution-level
		// `notifications` opt-in. All additive.
		// 0.9.0: renamed portalAuditEntry's `id` property to `targetId` so it no
		// longer collides with OpenRegister's reserved object-id key (which made
		// every append-only audit write fail). 0.8.0 added the `portalPage` schema
		// (data-provisioned portal contributions, ADR-046). Both additive.
		// 0.14.0 (portal 0.2.0): declared `tagline` — the supporting line under
		// the portal name in the footer's logo block. The reference carries one
		// and this schema had no field for it, so every portal's footer showed
		// a bare title with no way to change it.
		// 0.15.0 (page 0.2.0): declared `draftBody` — a page's unpublished layout,
		// in exactly the shape of `body`, written by the page designer and never
		// projected by the content API — and closed the schema's write rules,
		// which did not exist at all. A schema with no create/update/delete rule
		// is default-OPEN to every authenticated user in OpenRegister, so any
		// account on the instance could rewrite a published portal page; the
		// rules now name the configured editor groups (empty = admins only).
		// 0.17.0 (page 0.3.0, portal 0.3.0): two changes met there. Development
		// declared `kind` (site or external) and the `traffic` block, and added
		// the `portalTrafficEvent` and `portalTrafficDaily` schemas
		// (portal-traffic-analytics); contribution-landing-page-action added
		// the `form` and `landingPageSubmission` schemas and `heroImage` on
		// `page`. 0.18.0 (portalTrafficDaily 0.2.0): `returningVisitors` and
		// `accounts` arrive and `newVisitors` becomes nullable
		// (portal-traffic-visitors-and-geo): null in cookieless mode, because
		// a daily hash cannot say whether it was here yesterday and a zero
		// would claim it can. 0.19.0 (portalTrafficDaily 0.3.0, portal 0.4.0,
		// portalTrafficEvent 0.2.0): goals, funnels, forms, missing pages and
		// custom dimensions (portal-traffic-outcomes); the form and
		// not-found events join the enum. 0.20.0 (portalTrafficDaily 0.4.0,
		// portal 0.5.0, portalTrafficEvent 0.3.0): segments, roll-ups,
		// scheduled reports, alerts, the server token and script errors
		// (portal-traffic-reporting); `js_error` joins the enum and the daily
		// record gains `segment`, `rollupOf`, `members` and `errors`. 0.21.0
		// (portalTrafficDaily 0.5.0, portal 0.6.0, portalTrafficEvent 0.4.0,
		// portalTrafficRecording 0.1.0 new): page experiments, heatmaps and
		// session recording (portal-traffic-experiments); `heat_click` and
		// `heat_scroll` join the enum, the daily record gains `experiments`
		// and `heatmaps`, and the recording schema arrives, admin-readable
		// like the raw events. Additive. 0.22.0 (portalAuditEntry 0.2.0,
		// portalCaseType 0.1.0 new, portalCase 0.1.0 new): `complete` joins
		// the audit verb enum — a seam-confirmed portal-task completion is
		// audited like a create (WOO-569); hardValidation would otherwise
		// refuse the write silently. And the demo case and its type arrive,
		// so what a citizen may write on their own case is demonstrable
		// without a case app installed
		// (what-the-citizen-may-write-on-their-own-case). Both are
		// authenticated-read only, like every other portal-facing schema:
		// what may be WRITTEN is decided by the case type, through portaliq,
		// never by a grant on the schema. 0.23.0 (portalPage 0.3.0): the
		// `citizenCase` block type joins the page block enum, which the
		// resolver already accepted, so a contribution carrying the citizen
		// case block can be saved at all. Additive. 0.24.0 (portalAccount
		// 0.8.0): the repair of a drift, not a feature. Seven schemas landed
		// between #596 and #616 (portalMandate, portalInvitation,
		// portalReferenceLink, portalAccessRequest, portalFormBinding,
		// portalIntakeSubmission, changeProposal) and portalAccount went
		// 0.5.0 -> 0.8.0 with them, while `info.version` stayed at 0.23.0 and
		// `components.registers.portaliq.schemas` was never extended. The
		// seven therefore provisioned as schemas and bound to no register,
		// which is the silent partial outage the sibling test below exists to
		// make loud, and the unchanged info.version meant no upgrade would
		// have re-imported the fix either. This test could not say so: every
		// PHPUnit cell aborted before it ran, on `occ app:enable dossiq`.
		// Additive.
		// 0.25.0: `traffic` declares `widget: "json"`, so the block renders in
		// the portal form at all. `fieldsFromSchema` (nextcloud-vue
		// src/utils/schema.js) drops an object property carrying neither a
		// widget nor a $ref, which is why measurement could not be switched on
		// from the interface. Its own CONFIGURATION version because 0.24.0 was
		// already taken by the schema-binding fix: a change that shares a
		// version with one already imported never re-imports, and the field
		// would have stayed missing.
		// 0.27.0 (portalTrafficDaily 0.6.0): each row of `pages` gains
		// `sessions`, `visitors`, `engagedSessions`, `referrers` and
		// `outbound` (portal-page-traffic), and `path` is the in-site route.
		// Additive: a row written before them simply lacks them, and the
		// page endpoint reads the absence as "not counted", never zero.
		// Written as 0.26.0 on its branch; development took 0.26.0 first for
		// portalAuditEntry (below), so this change moved to 0.27.0 or it
		// would never re-import on an instance already at 0.26.0.
		// The `portal` SCHEMA version deliberately stays at 0.6.0. An earlier
		// draft of this comment said 0.7.0 and the assertion below said 0.6.0;
		// the assertion was right. ImportHandler treats a schema's version as
		// "an OPTIMISATION, not the source of truth" and re-imports whenever
		// `schemaContentDiffers()` sees different `properties`, which adding a
		// `widget` key does. Bumping it here would not help either: this
		// configuration version is already published, and a version-only edit
		// under the SAME configuration version is exactly the no-op the
		// paragraph above describes.
		// That the pattern reaches the form is not assumed: integriq's
		// `consumer` schema already stores three `type: object` properties
		// carrying `widget: "json"` (authorizationConfiguration, rateLimit,
		// quota), so OpenRegister demonstrably persists the key rather than
		// dropping it on save.
		// 0.26.0 (portalAuditEntry 0.2.0): `complete` joins the audit verb
		// enum. Described under 0.22.0 above, where this branch first wrote
		// it; development reached 0.24.0 and then 0.25.0 first, so it is
		// re-parented here.
		// The bump is the point, not bookkeeping: OpenRegister re-imports a
		// register only when `info.version` moves, so leaving this at 0.25.0
		// would ship the enum to a clean install and to nobody else --
		// exactly the silent non-upgrade the 0.24.0 and 0.25.0 notes above
		// describe.
		// Additive.
		// 0.28.0 (portalAccount 0.9.0): `notificationChannels` joins the
		// schema (notification-preferences-per-role) -- shipped on its own
		// branch with the schema property added but NO version bump anywhere,
		// which is exactly the silent-non-upgrade failure mode this test
		// exists to catch: an instance already on any prior version would
		// never have picked the property up. Caught and fixed at merge time,
		// moved to 0.28.0 because development had already taken 0.27.0 for
		// portalTrafficDaily's per-page rows (above) by the time this merged.
		// Additive.
		// 0.27.0 (portalPoll/portalPollResponse): written as 0.27.0 on its own
		// branch, added `portalPoll`/`portalPollResponse` (parent-polls,
		// learniq round-1 finding 9.9) and listed both in
		// `components.registers.portaliq.schemas`. Development took 0.27.0
		// first for portalTrafficDaily's per-page `pages` rows (a parallel
		// branch, same race the 0.26.0 note above describes), so THIS change
		// moved to 0.28.0 on merge, and then to 0.29.0 because development
		// took 0.28.0 for portalAccount's `notificationChannels` (above) first.
		// It would never re-import on an instance already at 0.28.0 otherwise.
		// Additive; no content conflict with either change, only the version
		// number.
		// 0.30.0 (newsItem/newsletter/guardianAudienceFixture): added on the
		// news-and-newsletter-authoring branch with NO version bump (it still
		// read 0.27.0), so an instance already on 0.29.0 would never import
		// the three schemas. Bumped past development's 0.29.0 at merge time.
		// Additive.
		// 0.31.0 (schoolEvent/eventRsvp/eventSignup): added on the
		// events-and-signups branch with NO version bump (it still read
		// 0.27.0). That branch also carried its own copy of
		// guardianAudienceFixture; development's (0.30.0, news) copy is the
		// one kept. Bumped past development's 0.30.0 at merge time. Additive.
		// 0.32.0 (messageThread/guardianMessage/groupStaffFixture): added on the
		// guardian-direct-messages branch with NO version bump (it still read
		// 0.27.0); its own guardianAudienceFixture copy was a subset of
		// development's, which is kept. Bumped past development's 0.31.0 at
		// merge time. Additive.
		// 0.33.0 (pushSubscription/notificationQuietHours/pendingPush): added on the
		// push-notifications-quiet-hours branch with NO version bump (it still
		// read 0.27.0); its own guardianAudienceFixture copy was a subset of
		// development's, which is kept. Bumped past development's 0.32.0 at
		// merge time. Additive.
		// 0.33.1: no schema change; bumped past development's 0.33.0 when the assignment-portal-file-upload branch landed.
		// 0.34.0 (activityOffer/activitySignup/activityAttendance): term-long
		// activities with places, a waiting list and attendance per session
		// (extracurricular-activity-offer). Sign-ups and attendance hold
		// children's data, so their read rule is `admin` only. Additive.
		// 0.35.0 (activityOffer 0.2.0, activitySignup 0.2.0): an activity can
		// require a guardian's consent to a stated text, kept on the sign-up as
		// agreed, and say photos are taken (activity-parental-consent). Additive.
		// 0.35.1: no schema change; bumped past development's 0.35.0 when the portal-take-assessment branch landed.
		// 0.35.2: no schema change; bumped past development's 0.35.1 when the contribution-pay-screen branch landed.
		// 0.35.3 (activityOffer 0.2.1, activitySignup 0.2.1): descriptions only;
		// portaliq, not shillinq, writes `paymentRequestRef` from the raise
		// answer (activity-offer-contract-fix). The branch read 0.35.2, which
		// development had already taken; bumped past it at merge time.
		// 0.36.0 (portalAccount 0.10.0, guardianMessage 0.2.0): a guardian picks
		// the language school messages are shown in (`messageLanguage`), and a
		// message keeps its AI translations with their provenance next to the
		// original body (`translations`) (translated-message-notice, D24). Additive.
		// 0.36.1 (portalCaseType 0.2.0): the report declaration names an optional
		// `handlerGroup`, the group whose members may read, answer and ask about
		// a report beside the custodian group (portaliq#799). Additive.
		// 0.36.2 (portalReporterContact 0.2.0): what a reporter gave is readable
		// by `admin` only, not by every signed-in user; portaliq reads it only
		// inside an allowed reveal, with RBAC off (portaliq#800).
		// 0.37.0 (newsItem 0.2.0): a news item keeps its AI translations with
		// their provenance next to the original body (`translations`), the
		// same shape a guardianMessage keeps (news-item-translation, D24). Additive.
		// 0.37.1 (newsItem 0.2.1): a translation entry also carries the title,
		// translated with the body under the same notice
		// (news-title-and-newsletter-translation). Description only.
		// 0.38.0 (newsletter 0.2.0): a newsletter keeps the AI translations of
		// its own title (`translations`), in the shape a newsItem keeps
		// (newsletter-title-translation). Additive.
		// 0.39.0 (portalMessage 0.5.0, portalNotification 0.2.0, portalAccount
		// 0.11.0): a message names the record it is about (`recordLink`), a
		// notification attempt can be a `push`, and an account keeps its
		// per-kind notice choices (`notificationPreferences`)
		// (inbox-notifications-and-preferences). Additive.
		// 0.40.0 (portal 0.7.0): a portal lists the case types it does not
		// show to residents (`hiddenCaseTypes`) (operate-show-per-case-type).
		// Additive; empty shows every case type, as before.
		// 0.41.0 (portalAvailabilityDaily 0.1.0, portalAvailabilityOutage
		// 0.1.0): each published portal's availability per day and its
		// outages, read by administrators only (operate-availability-report).
		// Additive.
		// Every new schema is listed in
		// `components.registers.portaliq.schemas` (ImportHandler binds only
		// what is listed there) and declares a non-empty `read` rule.
		// 0.42.0 (portalNotification 0.3.0, portalAccount 0.12.0): the
		// government message box channel (inbox-berichtenbox-channel). The
		// channel enum gains `messageBox`, the status enum `delivered`, `read`
		// and `simulated`; `externalMessageId`, `recordLink` and `refusalCode`
		// are new; the account's preferences describe `messageBox.enabled`.
		// Additive.
		// 0.43.0 (page 0.4.0): a page's search-engine fields `seoTitle`,
		// `seoDescription`, `seoNoindex` and `seoImage`
		// (site-page-seo-history-and-media). Additive.
		// 0.44.0 (media 0.1.0): a portal's media library
		// (site-page-seo-history-and-media T06). New schema, additive.
		// 0.45.0 (portalOidcState 0.2.0): a state row names its login `route`,
		// and `codeVerifier` is no longer required, because an integriq broker
		// row has none (signin-integriq-broker-login T03). Additive.
		// 0.47.0 (portalNotice 0.1.0): a portal's maintenance and warning
		// notices (operate-maintenance-notice T01). New schema, additive.
		// 0.46.0 (portal 0.8.0): the portal's shell, `headerVariant`,
		// `authentication.register` and `registerLabel`, `footer` and
		// `regions` (portal-theme-blocks-and-contributed-pages tasks 4-7);
		// page 0.5.0: `body.clearedRegions` and `draftBody.clearedRegions`.
		// Additive.
		// 0.48.0: `portalAuditEntry` leaves the register; the portal's proof
		// records live in OpenRegister's audit trail
		// (consume-or-audit-trail-proof-records). The repair step
		// MovePortalAuditEntries moves the existing records.
		// 0.49.0 (page 0.6.0): a page's place in the portal's page tree,
		// `parent` and `order` (portal-in-place-editing A3). Additive.
		// 0.50.0 (portalOidcState 0.3.0): the optional `silent` flag of a
		// silent sign-in (signin-session-idle-warning-and-sso T07). Additive.
		// 0.51.0 (portal 0.9.0): the optional `registeredDetails` form
		// bindings of the "My details" section (identity-registered-details
		// T06). Additive.
		// 0.53.0 (portalAccount 0.13.0; 0.52.0 is taken by the woo-journey PR #983): `contactAddresses`, `contactChannel`
		// and `pendingEmailMode` (identity-profile-page T02). Additive; an
		// account from before reads as channel `portal` with its `email` as
		// the one preferred address.
		// 0.54.0 (portalMessage 0.6.0): the optional `ruleKey` of a message
		// another app writes, so it is also sent by email
		// (woo-journey-entry-points T07). Additive.
		// 0.57.0 (portalPage 0.5.0): the wave 6 block keys.
		// 0.56.1 (portalPage 0.4.1): `records` is one type, as OpenRegister's
		// importer requires (EveryRegisterPropertyFitsTheImporterTest).
		// 0.56.0 (portalPage 0.4.0): a page record may declare what the
		// resolvers accept (site-mijn-omgeving-components, PortalPageSchemaTest).
		// 0.55.0 (portalAccount 0.14.0): `activationTokenHash` and
		// `activationExpiresAt`, the activation link of a self-registration
		// (identity-ways-in-screens T03). Additive.
		// 0.58.0 (newsItem 0.3.0): `publishedAt`, the moment staff published
		// the item, stamped by NewsController::publish and back-filled by the
		// repair step BackfillNewsPublishedAt (news-publish-date). Additive.
		// 0.59.0 (portalFormBinding 0.2.0, portalIntakeSubmission 0.2.0):
		// `deliverTo` routes a Woo-request form to opencatalogi's intake, and
		// a submission keeps the `externalReference` and `dueAt` that intake
		// armed (woo-request-intake-through-opencatalogi). Additive.
		// 0.5.0: `destination` replaces caseRegister/caseSchema/deliverTo (decision 179); those stay, deprecated.
		// 0.6.0: `intro.enabled`, the form settings page's switch for the introduction (form-statements-intro-and-confirmation-mail T06). Additive.
		// 0.7.0: `availability` (form-governance-availability-retention-and-routing REQ-FGV-001). Additive.
		// 0.8.0: `destinationRules` (REQ-FGV-002, rewritten onto the direct submit). Additive.
		// 0.9.0: `journeyRef`, the journey the form's drafts are runs of (intake-conditional-questions-and-drafts T06). Additive.
		// 0.10.0: `translations`, the form's words per language (form-in-reader-language). Additive.
		// 0.11.0: `progress: line`, `progressFrom`, `aside`, `stepButtons`, `helpLink` and a statement's `step`
		// (board rijkshuisstijl/PtForm, a form that opens with a step 0 beside cards). Additive.
		$this->assertSame(expected: '0.11.0', actual: self::$register['components']['schemas']['portalFormBinding']['version']);
		$this->assertSame(expected: 'uuid', actual: self::$register['components']['schemas']['portalFormBinding']['properties']['journeyRef']['format']);
		$this->assertSame(
			expected: 'array',
			actual: self::$register['components']['schemas']['portalFormBinding']['properties']['destinationRules']['type']
		);
		$this->assertSame('boolean', self::$register['components']['schemas']['portalFormBinding']['properties']['intro']['properties']['enabled']['type']);
		$this->assertSame(['case', 'wooRequest'], self::$register['components']['schemas']['portalFormBinding']['properties']['deliverTo']['enum']);
		// 0.60.0 (portalAccount 0.15.0): `claimTokenHash` and `claimExpiresAt`,
		// the one-time secret of a waiting account's invitation, and
		// `claimAttempts` with `claimAttemptsSince`, the wrong secrets an
		// account offered (invitation-secret-joins-the-signed-in-account).
		// Additive.
		// 0.61.0 (portalAccount 0.16.0): `claimCodeHash`, the short code of an
		// invitation letter (invitation-code-from-a-letter). Additive.
		// 0.62.0 (portalAccount 0.17.0): the five `claim*` fields are readable
		// and writable by administrators only (security review M4).
		// 0.63.0 (newsItem 0.4.0): `public`, `portal` and `audienceLabel`, so
		// staff can put an item on one portal's public website
		// (site-school-blocks). Additive; an item from before is not public.
		// 0.64.0 (portalPage 0.6.0): the school display keys, the greeting
		// block and `visibleFromField` (site-school-blocks wave 2). Additive.
		// 0.65.0 (portal 0.10.0): `headerSearch`, `accountLabel`, `footer.cta`,
		// `footer.contact`, `authentication.modeLabels` and
		// `authentication.signInPage` (site-chrome-follows-the-design). Additive.
		// 0.66.0 (portal 0.11.0): `residentMenu.cardLabel`
		// (resident-menu-badges-and-cards). Additive.
		// 0.67.0 (portalPage 0.7.0): the timetable keys (calendar-timetable-display, #1212)
		// 0.68.0 (messageThread 0.2.0): record, subject and contact copies (site-messages-per-record)
		// 0.69.0 (portal 0.12.0): `residentMenu.groups` and `myCases.display`
		// (zuiddrecht-resident-pages-match-the-boards). Additive.
		// 0.70.0 (portal 0.13.0): `residentMenu.leaveOut` (resident-menu-leave-out). Additive.
		// 0.74.0 (portal 0.16.0, form 0.2.0, page 0.7.0): help details and section help texts (help-texts-and-form-help). Additive.
		// 0.82.0 (portalMailTemplate 0.1.0, portalMailLog 0.1.0 new): mail texts per portal and the send log (mail-templates-admin-screen). Additive.
		// 0.90.0 (portal 0.22.0): `breadcrumb` (site-breadcrumb-follows-the-school-boards). Additive.
		// 0.89.0 (portalTrafficDaily 0.7.0): zeroResultSearches and searchesWithoutCount (portal-traffic-zero-result-searches). Additive.
		// 0.88.0 (portalPlan 0.1.0, portalPlanTemplate 0.1.0, portalAction 0.2.0, portal 0.21.0: plansEnabled): shared plans with a caseworker. Additive.
		// 0.87.0 (portal 0.20.0): themes, the life domains a portal groups a resident's items by (life-domain-theme-pages). Additive.
		// 0.86.0 (portalFormBinding 0.4.0, portalIntakeSubmission 0.6.0): cosign, staffMayFill and yiviAttributes on the binding; filledBy, applicant, cosign and verifiedEmails on the submission (resident-identity-in-forms). Additive.
		// 0.85.0 (own-contacts-and-invitations: portalContact schema)
		// 0.84.0 (own-contacts-and-invitations: portalContact schema)
		// 0.83.0 (portalFaq 0.1.0, portalFinder 0.1.0 new): the FAQ and the product finder (public-faq-and-product-finder). Additive.
		// 0.84.0 (sharedBlock 0.1.0 new): page blocks shared by the portals of one organisation (site-shared-page-blocks). Additive.
		// 0.81.0 (portalCaseType 0.4.0, portalIntakeSubmission 0.5.0, portal 0.19.0): portalFee, paymentIntentId and paymentHosts (intake-pay-on-submit). Additive.
		// 0.80.0 (portalIntakeSubmission 0.4.0): `computed` and `decisions` on the submission (form-flow-repeating-groups-calculations-and-decisions). Additive.
		// 0.79.0 (portalMessage 0.7.0): readReceiptRequested, readAt and sendingRef (inbox-read-receipt-on-request). Additive.
		// 0.77.0 (portalFormBinding 0.3.0, portalIntakeSubmission 0.3.0, portal 0.17.0): intro, statements, confirmation and confirmationMail on the binding, accepted statements on the submission, statement texts on the portal (form-statements-intro-and-confirmation-mail). Additive.
		// 0.78.0 (portal 0.18.0): `assistant` and the `assistant_asked` traffic event (search-assistant-from-public-content). Additive.
		// 0.76.0 (portalCase 0.2.0, portalCaseType 0.3.0): `plannedDecisionDate`, `legalDecisionDate` and `portalStatusActions`, `caseField` on a collection (case-page-tasks-decision-dates-and-next-step). Additive.
		// 0.73.0 (menu 0.1.1): a sub-item that declares its own `items` is rejected (portal-cms-content-model). Tightens, loses no deployed shape.
		// 0.72.0 (portal 0.15.0): `tokens` (portal-theme-blocks-and-contributed-pages). Additive.
		// 0.71.0 (portal 0.14.0): `searchInsideDocuments` (portal-federated-search) and the
		// `portalDraft` schema (site-multi-step-forms). Additive.
		// 0.91.0 (portal 0.23.0, accessibilityMeasurement 0.1.0): `accessibilityAudit`, `accessibilityRegisterUrl`, `accessibilityPages` and the measurement schema (site-accessibility-statement). Additive.
		// 0.92.0 (portalPage 0.8.0): an action's `summary` is the start tile's string, the answer sentence moves to `answerSummary`, plus `audiences` (decision 127, site-nlds-widget-palette D6). Tightens `summary`; MoveActionSummarySentence moves the stored object shape first. portalSession 0.4.0: read by admins only (security review S3).
		// 0.93.0 (portal 0.24.0, portalAccount 0.18.0, portalEmailLink 0.1.0): the `email-link` sign-in mode, identity type `email`, the account's own `signInAddress` and the one-time link record (sign-in-with-an-email-link). Additive.
		// 0.94.0 (portal 0.25.0): `domains[].certificateValidUntil`, `certificateCheckedAt` and `editors` (portal-domains-and-editors). Additive.
		// 0.95.0 (portalFormBinding 0.5.0): `destination { register, schema, subjectField, paymentField, fields, fixed }` replaces `caseRegister`, `caseSchema` and `deliverTo`, which MoveBindingDestination moves (submit-creates-the-case-directly, decision 179). Additive; the old fields stay, deprecated, until the drain reports zero.
		$this->assertSame('object', self::$register['components']['schemas']['portalFormBinding']['properties']['destination']['type']);
		// 0.96.0 (form 0.3.0): a landing-page form's `destination { register, schema, fields, fixed }`; a submit creates that object directly (submit-creates-the-case-directly 3.2). Additive.
		// 0.97.0 (register only): the register's authorization names only the staff group, and every schema's `authenticated` read is the staff group (close-portaliq-register-to-staff). OpenRegister writes a register's own fields only when its version is newer.
		// 0.98.0: the portal schema declares `authentication.registration.businessGroup` and `businessAudience` (business-audience-group).
		// 0.99.0 (media 0.2.0): `usedOn`, how many records of its portal use the item (media-usage-count). Additive.
		// 0.100.0 (portal 0.27.0): `myCases.display` takes `folders`, the board folders (mijn-case-folder-card). Additive.
		// 0.101.0 (form 0.4.0): a form field's `optionLabels`, the words shown per option (site-organisation-registration-form). Additive.
		// 0.102.0 (portalPlan 0.2.0): a plan's `files`, each file with its series and version (shared-plans-with-a-caseworker T04). Additive.
		// 0.103.0 (portalAction 0.3.0, portal: actionsEnabled): an action's `fileName`, `editedBy` and `editedAt`, and the portal's switch for Mijn acties (personal-action-list T02, T03, T05). Additive.
		$this->assertSame(expected: 'string', actual: self::$register['components']['schemas']['portalAction']['properties']['editedBy']['type']);
		// 0.104.0 (portalSubmission 0.3.0): a submission's `actionTitle`, the name the Submissions list shows (board PtSubmissions). Additive.
		$this->assertSame(expected: 'string', actual: self::$register['components']['schemas']['portalSubmission']['properties']['actionTitle']['type']);
		// 0.105.0 (portalPage 0.9.0): a rows block's `statusNoteAtField`, the moment its status was set, and a cta's `labelWhenEmpty` (guardian-pages-follow-the-wilgenboom-boards). Additive.
		// 0.106.0 (guardianMessage 0.3.0): a message's `readAt`, when the other side first read it (message-read-time). Additive.
		// 0.108.0 (portalPage 0.10.0): a cta's `messageTo`, the field naming whom the message form opens for (guardian-message-to-and-whole-day). Additive.
		// 0.109.0 (portalFormBinding 0.6.0): `intro.enabled`, whether the form opens with its introduction (form-statements-intro-and-confirmation-mail T06). Additive.
		// 0.110.0 (portal 0.29.0): a portal's `favicon` and `heroImage`, and a `logo` that may be a media reference (portal-identity-from-the-admin). Additive.
		// 0.111.0 (portalFormBinding 0.7.0): a binding's `availability`, its active period, limit per period, maintenance window and successor (form-governance-availability-retention-and-routing REQ-FGV-001). Additive.
		$this->assertSame(expected: ['total', 'month', 'year'], actual: self::$register['components']['schemas']['portalFormBinding']['properties']['availability']['properties']['limit']['properties']['per']['enum']);
		// 0.112.0 (portal 0.30.0): a portal's `adminGroups`, the groups whose members look after that portal (operate-portals-per-organisation T10). Additive; moved past development's 0.111.0 at merge time.
		$this->assertSame(expected: 'string', actual: self::$register['components']['schemas']['portal']['properties']['adminGroups']['items']['type']);
		// The portal form offers a group picker for it (operate-portals-per-organisation T12).
		$this->assertSame(expected: 'nextcloud-group', actual: self::$register['components']['schemas']['portal']['properties']['adminGroups']['items']['referenceType']);
		// Only an instance administrator is offered the picker (x-admin-only, nextcloud-vue fieldsFromSchema); PortalAdminWriteGate still refuses anyone else.
		$this->assertTrue(self::$register['components']['schemas']['portal']['properties']['adminGroups']['x-admin-only']);
		// article 0.1.0, page 0.8.0: marketing articles move here from pipelinq, and a markdown page body may name one as `articleRef` (marketing-articles-from-pipelinq). Additive.
		$this->assertSame(expected: 'string', actual: self::$register['components']['schemas']['page']['properties']['body']['properties']['articleRef']['type']);
		$this->assertSame(expected: '0.1.0', actual: self::$register['components']['schemas']['article']['version']);
		// 0.113.0 (portalAccount 0.19.0): identity type `yivi`, a sign-in through the broker that shares only what a form asks (resident-identity-in-forms T05). Additive; moved past development's 0.112.0 at merge time.
		// 0.114.0 (portal 0.31.0): a portal's `authentication.deskGroup`, the Nextcloud group whose members may fill a form in for a resident (resident-identity-in-forms T06). Additive; portal moved past development's 0.30.0.
		// 0.115.0 (portal 0.32.0): `traffic.excludedPaths`, the pages the collector writes no visitor row for (intake-report-pages T07). Additive; moved past development's 0.114.0 and portal 0.31.0 at merge time.
		// 0.116.0: a submission's state can be `awaiting-cosign` (held for a co-signer) or `not-cosigned` (refused or lapsed) (resident-identity-in-forms T04). Additive; moved past development's 0.115.0 at merge time.
		$this->assertSame(expected: 'string', actual: self::$register['components']['schemas']['portal']['properties']['authentication']['properties']['deskGroup']['type']);
		// 0.115.0 (portal 0.32.0): a portal's `organisationType` and `organisationTypeLabel` (portal-identity-from-the-admin REQ-PIA-003), with the marketing articles above. Additive; moved past development's 0.114.0 at merge time.
		// 0.116.0 (portal 0.33.0): a portal's `organisationTypeSchemeId`, the scheme uuid the type picker filters on (portal-identity-from-the-admin REQ-PIA-003). Additive.
		$this->assertSame(expected: 'uuid', actual: self::$register['components']['schemas']['portal']['properties']['organisationTypeSchemeId']['format']);
		// 0.150.0 (portal 0.46.0): `footer.ground` and `footer.brandColumn`, a light footer with only its menu columns (board rijkshuisstijl/PtFooter). Additive.
		$this->assertSame(expected: ['brand', 'light'], actual: self::$register['components']['schemas']['portal']['properties']['footer']['properties']['ground']['enum']);
		$this->assertSame(expected: 'boolean', actual: self::$register['components']['schemas']['portal']['properties']['footer']['properties']['brandColumn']['type']);
		// 0.151.0 (portal 0.47.0): header shape `emblem` (board rijkshuisstijl/PtHeader). Additive.
		$this->assertSame(expected: ['double', 'single', 'emblem'], actual: self::$register['components']['schemas']['portal']['properties']['headerVariant']['enum']);
		// 0.152.0 (portal 0.48.0): `residentMenu.inHeader`, the resident menu in the header bar (board rijkshuisstijl/PtHeader). Additive.
		$this->assertSame(expected: 'boolean', actual: self::$register['components']['schemas']['portal']['properties']['residentMenu']['properties']['inHeader']['type']);
		// 0.153.0 (portal 0.49.0): `blockNotes`, the portal's own note under a contributed block (board zuidwaard/PtOverview's Onderhoudscontract). Additive. 0.245.0 made `text` optional (block-note-widget-display).
		$this->assertSame(expected: ['collection'], actual: self::$register['components']['schemas']['portal']['properties']['blockNotes']['items']['required']);
		// 0.154.0 (portal 0.50.0): `blockLayout`, the portal's layout of contributed blocks, and a note's `place` (board rijkshuisstijl/PtCase). Additive.
		$this->assertSame(expected: ['type', 'collection'], actual: self::$register['components']['schemas']['portal']['properties']['blockLayout']['items']['required']);
		$this->assertSame(expected: ['top', 'main', 'aside'], actual: self::$register['components']['schemas']['portal']['properties']['blockLayout']['items']['properties']['place']['enum']);
		// 0.155.0 (portal 0.51.0): a side-column note filled from the open record: `fromRecord`, `figure`, `figureNote`, `term`, `display` (board rijkshuisstijl/PtCase's Termijn and Wie ziet deze zaak). Additive.
		// 0.159.0 (portal 0.54.0) adds `terms`, below; 0.196.0 (portal 0.86.0) adds `person`,
		// a person tile filled from the record (board kvk/PtStatus 'Behandeld door'). Additive.
		$displayEnum = self::$register['components']['schemas']['portal']['properties']['blockNotes']['items']['properties']['display']['enum'];
		// `cards` (a37c9321a, a note above its block draws its rows as cards) went into the enum on main without this pin.
		$this->assertSame(expected: ['text', 'rows', 'cards', 'terms', 'person', 'widget'], actual: $displayEnum);
		// 0.156.0 (portal 0.52.0): `recordHeads`, the portal's own head over an open record (board rijkshuisstijl/PtCase). Additive.
		$this->assertSame(expected: ['collection'], actual: self::$register['components']['schemas']['portal']['properties']['recordHeads']['items']['required']);
		// 0.171.0 (portal 0.64.0) adds `action`: the closing line of a collection's detailAction card (board zuidwaard/PtInvoices). Additive.
		// 0.237.0 (portal 0.120.0), one bump for three boards (supersedes #4916, #4934, #4936): a blockLayout timeline entry's `oldestFirst`, `upcoming` and `notYet`/`notYets`, a timeline drawn as a lifecycle (board conduction/PtTicket Tijdlijn); a detail block's fieldWords `note`/`notes`, the sentence under a paused meter (PtTicket Afspraak); and fieldWords `values`, the portal's word per stored value of a field, per language (PtTicket Status 'Wacht op jou'). Additive; past main's 0.236.0.
		$this->assertSame(expected: 'boolean', actual: self::$register['components']['schemas']['portal']['properties']['blockLayout']['items']['properties']['oldestFirst']['type']);
		$this->assertSame(expected: 'string', actual: self::$register['components']['schemas']['portal']['properties']['blockLayout']['items']['properties']['fieldWords']['additionalProperties']['properties']['note']['type']);
		$this->assertSame(expected: 'object', actual: self::$register['components']['schemas']['portal']['properties']['blockLayout']['items']['properties']['fieldWords']['additionalProperties']['properties']['values']['type']);
		// 0.238.0 (portal 0.121.0): a key figure's `against`, the second source it is measured against, and a state rule's `share` (figure-measured-against, board commonground/PtStart 'van 2 TB', 'Bijna vol', '8 licenties vrij'). Additive; past main's 0.237.0.
		$figureProps = self::$register['components']['schemas']['portal']['properties']['overview']['items']['properties']['figures']['items']['properties'];
		$this->assertSame(expected: 'object', actual: $figureProps['against']['type']);
		$this->assertSame(expected: 'boolean', actual: $figureProps['stateRules']['items']['properties']['share']['type']);
		// 0.244.0 (portal 0.127.0): `residentMenu.descriptions`, a one-line description under a dropdown item (board conduction/PtChrome). Additive; past the 0.240.0-0.243.0 open branches and main's 0.239.0.
		// 0.250.0 (portal 0.133.0): `residentMenu.summaries`, a counted line at the foot of a dropdown (board conduction/PtChrome: '3 open, 1 waiting for you'). Additive; past the open branches up to 0.248.0 (portal 0.131.0); moved to 0.261.0 (portal 0.144.0) past main's 0.260.0 (portal 0.143.0), then to 0.272.0 (portal 0.154.0) past main's 0.271.0 (portal 0.153.0), at merge time.
		// 0.254.0 (portal 0.137.0): blockNotes `display` widget, a side note that is only its live widget, where a note's text is no longer required (block-note-widget-display, board conduction/PtEnvironment 'Onderhoudsvenster'). Additive; above every version the open portaliq PRs claim (main at 0.253.0 / portal 0.136.0).
		$this->assertContains(needle: 'widget', haystack: self::$register['components']['schemas']['portal']['properties']['blockNotes']['items']['properties']['display']['enum']);
		// 0.255.0 (portal 0.138.0): a messages blockLayout entry's `staffOrganisation`/`staffOrganisations`, the words beside a staff post's name when the app names no organisation (board conduction/PtTicket 'Jules · Conduction support'). Additive; written as 0.240.0 (portal 0.123.0) on its branch, moved past main's 0.246.0 (portal 0.129.0), then past main's 0.254.0 (portal 0.135.0), at merge time.
		// 0.257.0 (portal 0.140.0): a figures overview block's `stateFirst`, each figure opening with its state chip and its label kept for screen readers only (figure-state-first, board commonground/PtStart). Additive; written as 0.256.0 (portal 0.139.0) on its branch, moved past main's 0.256.0 at merge time.
		$this->assertSame(expected: 'string', actual: self::$register['components']['schemas']['portal']['properties']['blockLayout']['items']['properties']['staffOrganisation']['type']);
		// 0.268.0 (portal 0.151.0): `residentMenu.descriptions`, a one-line description under a dropdown item (board conduction/PtChrome). Additive; written as 0.244.0, moved past main's 0.262.0 (portal 0.145.0), then 0.264.0 (portal 0.147.0), then 0.267.0 (portal 0.150.0), at merge time.
		// 0.256.0 (portal 0.139.0): `blockNotes` holds at most 24 entries instead of 12; mijn-conduction places 13 (block-notes-limit). Widening only.
		$this->assertSame(expected: 24, actual: self::$register['components']['schemas']['portal']['properties']['blockNotes']['maxItems']);
		// 0.273.0 (portal 0.154.0): `headerTools.compactMenu`, the phone's menu as an icon on the logo row (mijn-conduction-compact-phone-menu, board conduction/PtHomePhone). Additive; above main's 0.272.0 (portal 0.153.0), moved there at merge time.
		$this->assertSame(expected: 'boolean', actual: self::$register['components']['schemas']['portal']['properties']['headerTools']['properties']['compactMenu']['type']);
		// 0.272.0 (glossaryTerm 0.2.2): a term's `relations` items carry `$ref: glossaryTerm`, so OpenRegister resolves them as relations (#5416). Additive.
		// 0.266.0 (portal 0.149.0): `headerTools.accountEntryRoute`, the route the account menu's first entry opens (board conduction/PtChrome: Account opens PtAccount). Additive; above main's 0.265.0 (portal 0.148.0), moved there at merge time.
		$this->assertSame(expected: 'string', actual: self::$register['components']['schemas']['portal']['properties']['headerTools']['properties']['accountEntryRoute']['type']);
		// 0.264.0 (portal 0.147.0): a figure's `href`, the path in the site it opens (figure-link, boards conduction/PtHome and commonground/PtStart). Additive; above main's 0.263.0 (portal 0.146.0), moved there at merge time.
		$this->assertSame(expected: 'string', actual: self::$register['components']['schemas']['portal']['properties']['overview']['items']['properties']['figures']['items']['properties']['href']['type']);
		// 0.262.0 (portal 0.145.0): a status-line or heading-state clause's `silentWhenEmpty`, saying nothing while its collection holds no rows (client-environment-status, portaliq#5326). Additive.
		$this->assertSame(expected: 'boolean', actual: self::$register['components']['schemas']['portal']['properties']['overview']['items']['properties']['statusLine']['items']['items']['properties']['silentWhenEmpty']['type']);
		// 0.261.0 (portal 0.144.0): an overview collection block's `columns` may hold `{field, label, labels}`, a column it heads itself (overview-column-heading, board conduction/PtHome). Widening only.
		$this->assertSame(expected: 'object', actual: self::$register['components']['schemas']['portal']['properties']['overview']['items']['properties']['columns']['items']['oneOf'][1]['type']);
		// 0.260.0 (portal 0.143.0): `greetingLineFacts`, facts of the greeting line from the client's rows (greeting-line-row-facts, board commonground/PtStart). Additive; above #5248's 0.259.0.
		// 0.259.0 (portal 0.142.0): a greeting block's `headingState`, a state said after the name (greeting-heading-state, board commonground/PtStart). Additive.
		// 0.258.0 (portal 0.141.0): a figure's `counts` and `noteCounted`, a note naming counts of its own rows (figure-subset-counts, board commonground/PtStart '1 wacht op jou'). Additive; above main's 0.257.0 (portal 0.140.0), moved there at merge time.
		$this->assertSame(expected: 'array', actual: self::$register['components']['schemas']['portal']['properties']['overview']['items']['properties']['figures']['items']['properties']['counts']['type']);
		// 0.239.0 (portal 0.122.0): `inboxSplit.empty`, what an empty inbox shows (inbox-empty-state, board conduction/PtMessagesEmpty). Additive; past main's 0.238.0.
		$this->assertSame(expected: 'object', actual: self::$register['components']['schemas']['portal']['properties']['inboxSplit']['properties']['empty']['type']);
		// 0.277.0 (portal 0.157.0): a list's `rows.subtitleTemplateFields`, the fields whose value picks a `subtitleTemplates` entry, first match wins (rows-subtitle-by-fields, board commonground/PtStart 'vraag van Team Communicatie'). Additive; past main's 0.276.0 (portal 0.146.0), bumped again at merge time.
		foreach (['overview', 'blockLayout'] as $holder) {
			$rowsProps = self::$register['components']['schemas']['portal']['properties'][$holder]['items']['properties']['rows']['properties'];
			$this->assertSame(expected: 'array', actual: $rowsProps['subtitleTemplateFields']['type']);
		}
		// 0.244.0 (portal 0.127.0): pageHeads rows `sizes`, the number of items in a list field of the first own row (page-head-list-sizes, board conduction/PtEnvironment 'met zeven apps'). Additive; above every version the open portaliq PRs claim (0.243.0 on #4991).
		$this->assertSame(expected: ['field', 'as'], actual: self::$register['components']['schemas']['portal']['properties']['pageHeads']['additionalProperties']['properties']['rows']['items']['properties']['sizes']['items']['required']);
		// 0.243.0 (portal 0.126.0): pageHeads `filledEyebrow`, the eyebrow filled from own rows (page-head-eyebrow-from-rows, board conduction/PtEnvironment 'Omgeving · zuiddrecht.conduction.cloud'). Additive; above every version the open portaliq PRs claim (0.242.0 on #4985).
		// 0.246.0 (portal 0.129.0): a pageHeads `sizes` rule's `asOne`, the placeholder a list of one item fills, and up to four filled-template alternatives (page-head-list-size-one, board conduction/PtEnvironment 'met één app'). Additive; above every version the open portaliq PRs claim (0.245.0 on #4997, #5144, #5150).
		$this->assertSame(expected: 4, actual: self::$register['components']['schemas']['portal']['properties']['pageHeads']['additionalProperties']['properties']['filledEyebrow']['oneOf'][1]['maxItems']);
		$this->assertSame(expected: 4, actual: self::$register['components']['schemas']['portal']['properties']['pageHeads']['additionalProperties']['properties']['filledLede']['oneOf'][1]['maxItems']);
		$this->assertSame(expected: 'string', actual: self::$register['components']['schemas']['portal']['properties']['pageHeads']['additionalProperties']['properties']['rows']['items']['properties']['sizes']['items']['properties']['asOne']['type']);
		// 0.240.0 (portal 0.123.0): `inboxSplit.empty.aside`, the live widget beside the empty inbox (inbox-empty-state 2.2, 'Wie leest je bericht'). Additive; past main's 0.239.0.
		$this->assertSame(expected: ['widgetKey'], actual: self::$register['components']['schemas']['portal']['properties']['inboxSplit']['properties']['empty']['properties']['aside']['required']);
		// 0.247.0 (portal 0.130.0): an overview collection block's own `lead` and `leads`, with an average sentence (overview-lead-average, board conduction/PtHome 'Reactietijd deze maand'). Additive; past main's 0.246.0.
		$this->assertSame(expected: 'object', actual: self::$register['components']['schemas']['portal']['properties']['overview']['items']['properties']['leads']['type']);
		// 0.262.0 (portal 0.145.0): a blockLayout tab's own `field` (tab-own-field, board commonground/PtTickets 'Storingen en onderhoud' reads requestType). Additive; written as 0.242.0, moved past main's 0.252.0, then past main's 0.255.0 (portal 0.138.0) main's 0.257.0 (portal 0.140.0) and main's 0.261.0 (portal 0.144.0), at merge time.
		$this->assertSame(expected: 'string', actual: self::$register['components']['schemas']['portal']['properties']['blockLayout']['items']['properties']['tabs']['properties']['items']['items']['properties']['field']['type']);
		// 0.236.0 (portal 0.119.0): pageHeads rows `counts`, own rows counted per state into the head (board commonground/PtTickets "4 open, 1 wacht op jou"). Additive; past main's 0.235.0 (#4924).
		$this->assertSame(expected: ['field', 'values', 'as'], actual: self::$register['components']['schemas']['portal']['properties']['pageHeads']['additionalProperties']['properties']['rows']['items']['properties']['counts']['items']['required']);
		// 0.234.0 (portal 0.117.0): a messages block's `askForm`, its reply form in the portal's own words (board conduction/PtTicket). Additive; past 0.233.0, which #4916 and #4924 hold.
		$this->assertSame(expected: 'object', actual: self::$register['components']['schemas']['portal']['properties']['blockLayout']['items']['properties']['askForm']['type']);
		// 0.235.0 (portal 0.118.0): pageHeads `tabs`, links to sibling pages under a page head (board commonground/PtInvoices Facturen, Contract en afspraken). Additive; moved past main's 0.234.0 at merge time.
		$this->assertSame(expected: ['route', 'label'], actual: self::$register['components']['schemas']['portal']['properties']['pageHeads']['additionalProperties']['properties']['tabs']['items']['required']);
		// 0.232.0 (portal 0.115.0): a blockLayout column's `emphasis` strong (board commonground/PtInvoices Periode and Bedrag). Additive; landed in #4918 under 0.230.0, which installed registers already carried; 0.231.0 is held by #4916.
		// 0.230.0 (portal 0.113.0): a blockLayout column's `render` open with `word`/`words` (board commonground/PtInvoices pdf · UBL). Additive; landed in #4886 under 0.229.0, which an installed register never re-imported.
		// 0.229.0 (portal 0.112.0) adds `foot`: a card in a row of cards under the page's blocks (board commonground/PtTickets). Additive; moved past main's 0.227.0 at merge time.
		$this->assertSame(expected: ['below', 'aside', 'foot', 'action'], actual: self::$register['components']['schemas']['portal']['properties']['blockNotes']['items']['properties']['place']['enum']);
		// 0.157.0 (portal 0.53.0): `recordHeads[].buttons`, head buttons that open a call to action of the page (board rijkshuisstijl/PtCase). Additive.
		// 0.228.0 (portal 0.111.0): a head button may carry `href` in place of `action`, and a head an `eyebrow`
		// (board commonground/PtEnvironment, record-head-link-buttons). Additive; only `label` stays required.
		// Moved past main's 0.227.0 (sign-in-panel-holds-help) at merge time.
		$headItem = self::$register['components']['schemas']['portal']['properties']['recordHeads']['items']['properties'];
		$this->assertSame(expected: ['label'], actual: $headItem['buttons']['items']['required']);
		$this->assertSame(expected: 300, actual: $headItem['buttons']['items']['properties']['href']['maxLength']);
		$this->assertSame(expected: 'string', actual: $headItem['eyebrow']['type']);
		// 0.158.0 (portalFormBinding 0.10.0): `translations`, a form's words per language (form-in-reader-language). Additive.
		$this->assertSame(expected: 'object', actual: self::$register['components']['schemas']['portalFormBinding']['properties']['translations']['type']);
		// 0.159.0 (portal 0.54.0): a blockLayout entry's `hidden`, `order` and `blockDisplay`, the displays of a `cases` block, and a note's `terms` display (board rijkshuisstijl/PtOverview). Additive; moved past development's 0.158.0 at merge time.
		$layoutItem = self::$register['components']['schemas']['portal']['properties']['blockLayout']['items']['properties'];
		$this->assertSame(expected: 'boolean', actual: $layoutItem['hidden']['type']);
		$this->assertSame(expected: 99, actual: $layoutItem['order']['maximum']);
		$this->assertContains(needle: 'row', haystack: $layoutItem['display']['enum']);
		// 0.160.0 (portal 0.55.0): a blockLayout entry's `line` and `lines`, one line under each item filled from its record (board rijkshuisstijl/PtOverview's 'organisation · number · ingediend'). Additive.
		$this->assertSame(expected: 80, actual: $layoutItem['line']['maxLength']);
		$this->assertSame(expected: 'object', actual: $layoutItem['lines']['type']);
		// 0.161.0 (portal 0.56.0): a note's `emptyText` and `emphasis`, so the side column can name whom the person acts for (board rijkshuisstijl/PtOverview's Machtigingen). Additive; moved past development's 0.160.0 at merge time.
		$noteItem = self::$register['components']['schemas']['portal']['properties']['blockNotes']['items']['properties'];
		$this->assertSame(expected: 'string', actual: $noteItem['emptyText']['type']);
		$this->assertSame(expected: ['viewer', 'mandates'], actual: $noteItem['emphasis']['items']['enum']);
		// 0.162.0 (portal 0.57.0): a blockLayout entry's `open`, so a cases block an app marks open-only lists the closed cases too (board rijkshuisstijl/PtOverview's granted parking permit, Afgerond). Additive.
		$this->assertSame(expected: 'boolean', actual: $layoutItem['open']['type']);
		// 0.163.0 (portal 0.58.0): `residentMenu.actingForInHeader`, the acting-for chooser beside the name in the header (board rijkshuisstijl/PtOverview: 'Kies boven in het menu voor wie u kijkt'). Additive.
		$this->assertSame(expected: 'boolean', actual: self::$register['components']['schemas']['portal']['properties']['residentMenu']['properties']['actingForInHeader']['type']);
		// 0.164.0 (portal 0.59.0): `residentMenu.labels`, a contributed page under the portal's own name per language (board zuidwaard/PtInvoices: Facturen). Additive.
		$this->assertSame(expected: 'object', actual: self::$register['components']['schemas']['portal']['properties']['residentMenu']['properties']['labels']['type']);
		// 0.165.0 (portal 0.60.0): a blockLayout entry's `drafts`, a tasks block that also lists the resident's unfinished forms (board frankendesk/PtOverview: the draft Uittreksel). Additive.
		$this->assertSame(expected: 'boolean', actual: $layoutItem['drafts']['type']);
		// 0.166.0 (portalSession 0.5.0): `device`, the kind, system and browser a session was signed in on (board zuidwaard/PtAccount: Inloggen en veiligheid). Additive.
		$this->assertSame(expected: 'object', actual: self::$register['components']['schemas']['portalSession']['properties']['device']['type']);
		// 0.167.0 (portalSession 0.6.0): `way`, how the session's login came in (board zuidwaard/PtAccount: 'ingelogd via de link van 24 november'). Additive.
		$this->assertSame(expected: 'string', actual: self::$register['components']['schemas']['portalSession']['properties']['way']['type']);
		// 0.168.0 (portal 0.61.0): `inboxFromLine`, sender and record on one line under a message's text (board warmtepompacademie/Berichten). Additive.
		$this->assertSame(expected: 'boolean', actual: self::$register['components']['schemas']['portal']['properties']['inboxFromLine']['type']);
		// 0.169.0 (portal 0.62.0): `detailsIntro` and `detailsIntros`, the sentence under My details (board zuidwaard/PtAccount). Additive.
		$this->assertSame(expected: 'string', actual: self::$register['components']['schemas']['portal']['properties']['detailsIntro']['type']);
		// 0.170.0 (portal 0.63.0): `detailsCards`, the portal's own cards at the end of My details (board zuidwaard/PtAccount: Je gegevens en privacy). Additive.
		$this->assertSame(expected: 'array', actual: self::$register['components']['schemas']['portal']['properties']['detailsCards']['type']);
		// 0.172.0 (portal 0.65.0): a `detailsCards` row's `action: exportAll`, download everything as one zip (download-everything-we-hold). Additive.
		$this->assertSame(expected: ['exportAll'], actual: self::$register['components']['schemas']['portal']['properties']['detailsCards']['items']['properties']['rows']['items']['properties']['action']['enum']);
		// 0.173.0 (portal 0.66.0): a blockLayout entry's `blockTogether`, so the papers of the shown row and those gathered in one card are told apart (board zuidwaard/PtInvoices' two columns). Additive.
		$this->assertSame(expected: 'boolean', actual: self::$register['components']['schemas']['portal']['properties']['blockLayout']['items']['properties']['blockTogether']['type']);
		// 0.174.0 (portal 0.67.0): `detailsNotices`, the notice kinds My details sums up (board zuidwaard/PtAccount: Berichten en meldingen). Additive.
		$this->assertSame(expected: ['case.updated', 'message.created', 'news'], actual: self::$register['components']['schemas']['portal']['properties']['detailsNotices']['items']['enum']);
		// 0.175.0 (portal 0.68.0): a blockLayout entry's `opensRow`, the row a detail block shows before the resident picks one (board zuidwaard/PtInvoices opens on the open invoice). Additive.
		$this->assertSame(expected: ['field', 'in'], actual: self::$register['components']['schemas']['portal']['properties']['blockLayout']['items']['properties']['opensRow']['required']);
		// 0.176.0 (portal 0.69.0): a blockLayout entry's `rows`, how a collection table drawn as a list reads (board zuidwaard/PtInvoices: Al je facturen). Additive.
		$this->assertSame(expected: 'object', actual: self::$register['components']['schemas']['portal']['properties']['blockLayout']['items']['properties']['rows']['type']);
		// 0.183.0 (portal 0.75.0): `inboxSplit`, the messages as a list beside the open message (board kvk/PtMessages). Additive.
		$this->assertSame(expected: 'object', actual: self::$register['components']['schemas']['portal']['properties']['inboxSplit']['type']);
		// 0.184.0 (portal 0.76.0): `detailsRecord`, My details drawn from the account's linked record (board kvk/PtCompany). Additive.
		$this->assertSame(expected: 'object', actual: self::$register['components']['schemas']['portal']['properties']['detailsRecord']['type']);
		// 0.185.0 (portal 0.77.0): `inboxSplit.detailNoteIconPath`, a mark before the note in the open message (board kvk/PtMessages). Additive.
		$this->assertSame(expected: 'string', actual: self::$register['components']['schemas']['portal']['properties']['inboxSplit']['properties']['detailNoteIconPath']['type']);
		// 0.186.0 (portalMessage 0.10.0): `withFiles`, an own message whose sender added files lists them (own-message-files). Additive.
		$this->assertSame(expected: 'boolean', actual: self::$register['components']['schemas']['portalMessage']['properties']['withFiles']['type']);
		// 0.187.0 (portal 0.78.0): `inboxSplit.readOnOpen` and `inboxSplit.markUnread` (inbox-mark-unread). Additive.
		$this->assertSame(expected: 'boolean', actual: self::$register['components']['schemas']['portal']['properties']['inboxSplit']['properties']['readOnOpen']['type']);
		$this->assertSame(expected: 'boolean', actual: self::$register['components']['schemas']['portal']['properties']['inboxSplit']['properties']['markUnread']['type']);
		// 0.188.0 (portal 0.79.0): `inboxSplit.openFiles`, Openen beside Downloaden (inbox-open-file). Additive.
		$this->assertSame(expected: 'boolean', actual: self::$register['components']['schemas']['portal']['properties']['inboxSplit']['properties']['openFiles']['type']);
		// 0.189.0 (portalMessage 0.11.0): `waitsForYou`, the list marks a message the sender waits on the resident for (inbox-waits-for-you). Additive.
		$this->assertSame(expected: 'boolean', actual: self::$register['components']['schemas']['portalMessage']['properties']['waitsForYou']['type']);
		// 0.191.0 (portal 0.81.0, portalMessage 0.12.0): `inboxSplit` file, download and settings icons, `downloadAtEnd`, `compactFileButtons`; a message's `about`, `details` and `fileNote` (inbox-message-details, board kvk/PtMessages). Additive.
		$this->assertSame(expected: 'boolean', actual: self::$register['components']['schemas']['portal']['properties']['inboxSplit']['properties']['downloadAtEnd']['type']);
		$this->assertSame(expected: 'boolean', actual: self::$register['components']['schemas']['portal']['properties']['inboxSplit']['properties']['compactFileButtons']['type']);
		$this->assertSame(expected: 2000, actual: self::$register['components']['schemas']['portal']['properties']['inboxSplit']['properties']['fileIconPath']['maxLength']);
		$this->assertSame(expected: 'array', actual: self::$register['components']['schemas']['portalMessage']['properties']['details']['type']);
		$this->assertSame(expected: 'string', actual: self::$register['components']['schemas']['portalMessage']['properties']['about']['type']);
		$this->assertSame(expected: 'string', actual: self::$register['components']['schemas']['portalMessage']['properties']['fileNote']['type']);
		// 0.190.0 (portal 0.80.0): blockLayout `upload` (a documents block without its add button) and a recordHeads button's `secondary` (record-cards, board kvk/PtStatus). Additive.
		$this->assertSame(expected: 'boolean', actual: self::$register['components']['schemas']['portal']['properties']['blockLayout']['items']['properties']['upload']['type']);
		$this->assertSame(expected: 'boolean', actual: self::$register['components']['schemas']['portal']['properties']['recordHeads']['items']['properties']['buttons']['items']['properties']['secondary']['type']);
		// 0.191.0 (portal 0.81.0): recordHeads `trail`, `trailCurrent` and `foot`, the links around an open record (record-head-trail-and-foot, board kvk/PtStatus). Additive.
		$this->assertSame(expected: 4, actual: self::$register['components']['schemas']['portal']['properties']['recordHeads']['items']['properties']['trail']['maxItems']);
		$this->assertSame(expected: ['label', 'route'], actual: self::$register['components']['schemas']['portal']['properties']['recordHeads']['items']['properties']['foot']['items']['required']);
		// 0.192.0 (portal 0.82.0): blockLayout display `pairs` and a detail block's heading `link` (detail-facts-as-pairs, board kvk/PtStatus). Additive.
		$this->assertContains(needle: 'pairs', haystack: self::$register['components']['schemas']['portal']['properties']['blockLayout']['items']['properties']['display']['enum']);
		$this->assertSame(expected: ['label', 'route'], actual: self::$register['components']['schemas']['portal']['properties']['blockLayout']['items']['properties']['link']['required']);
		// 0.177.0: the world-readable read rules (menu, glossaryTerm, a published page)
		// carry crossOrganisation true (openregister rbac-cross-organisation-is-explicit).
		foreach (['menu', 'glossaryTerm', 'page'] as $slug) {
			$rule = self::$register['components']['schemas'][$slug]['authorization']['read'][0];
			$this->assertTrue(condition: $rule['crossOrganisation'] ?? false, message: $slug.' reads across organisations.');
		}
		// 0.178.0 (portal 0.70.0): `ownAreaBreadcrumb`, whether the own area's pages show the breadcrumb trail (board kvk/PtHome has none). Additive; default true. Written as 0.177.0 on its branch, moved past development's 0.177.0 (crossOrganisation read rules) at merge time.
		$this->assertSame(expected: 'boolean', actual: self::$register['components']['schemas']['portal']['properties']['ownAreaBreadcrumb']['type']);
		$this->assertTrue(condition: self::$register['components']['schemas']['portal']['properties']['ownAreaBreadcrumb']['default']);
		// 0.282.0 (portal 0.162.0): `installOffer`, whether the site offers to install the portal as an app (install-offer-is-opt-in). Additive; default false.
		$this->assertSame(expected: 'boolean', actual: self::$register['components']['schemas']['portal']['properties']['installOffer']['type']);
		$this->assertFalse(condition: self::$register['components']['schemas']['portal']['properties']['installOffer']['default']);
		// 0.179.0 (portal 0.71.0): `factsCheck`, `overviewAside` and organisationCard `placement`, `intro`, `link` and a row's `change` (overview-facts-check-and-aside, board kvk/PtHome). Additive.
		$portal = self::$register['components']['schemas']['portal']['properties'];
		$this->assertSame(expected: ['', 'aside'], actual: $portal['organisationCard']['properties']['placement']['enum']);
		$this->assertSame(expected: ['label', 'route'], actual: $portal['factsCheck']['properties']['rows']['items']['properties']['change']['required']);
		$this->assertSame(expected: 4, actual: $portal['overviewAside']['maxItems']);
		// 0.180.0 (portal 0.72.0): `greetingComma` and `greetingDateCapitalised`, how the greeting and its date are written (greeting-punctuation-and-date-case, board kvk/PtHome). Additive; both default true.
		$this->assertTrue(condition: $portal['greetingComma']['default']);
		$this->assertTrue(condition: $portal['greetingDateCapitalised']['default']);
		// 0.181.0 (portal 0.73.0): `greetingLineStrong` and `greetingOrganisation`, the line's bold values and the organisation button under it (greeting-intro-and-organisation-chooser, board kvk/PtHome). Additive.
		$this->assertSame(expected: 10, actual: $portal['greetingLineStrong']['maxItems']);
		$this->assertSame(expected: 80, actual: $portal['greetingOrganisation']['properties']['label']['maxLength']);
		// 0.193.0 (portal 0.83.0): `greetingCounts`, the counted sentence after the greeting line (greeting-intro-and-organisation-chooser, board kvk/PtHome). Additive; written as 0.192.0 (portal 0.82.0) on its branch, moved past development's 0.192.0 (detail-facts-as-pairs) at merge time.
		// 0.212.0 (portal 0.96.0): `unread` joins them (board rijkshuisstijl/PtOverview).
		$this->assertSame(expected: ['closedToday', 'yourTurn', 'unread'], actual: $portal['greetingCounts']['items']['properties']['count']['enum']);
		$this->assertSame(expected: 120, actual: $portal['greetingCounts']['items']['properties']['one']['maxLength']);
		// 0.194.0 (portal 0.84.0): a steps block's `reached` and its count line `count`/`counts` (steps-reached-and-count, board kvk/PtStatus). Additive; without them every step draws, as before.
		$blockItem = $portal['blockLayout']['items']['properties'];
		$this->assertSame(expected: 'boolean', actual: $blockItem['reached']['type']);
		$this->assertSame(expected: 80, actual: $blockItem['count']['maxLength']);
		// 0.195.0 (portal 0.85.0): a tasks block's `checklist` display and its `doneWhen` (tasks-checklist-display, board kvk/PtStatus). Additive; without them a tasks block draws its action rows, as before.
		$this->assertContains(needle: 'checklist', haystack: $blockItem['display']['enum']);
		$this->assertSame(expected: 20, actual: $blockItem['doneWhen']['properties']['in']['maxItems']);
		// 0.196.0 (portal 0.86.0): a note's `person` display and its `action` (note-person-display, board kvk/PtStatus 'Behandeld door'). Additive; a note without them draws as before.
		$noteItem = $portal['blockNotes']['items']['properties'];
		$this->assertContains(needle: 'person', haystack: $noteItem['display']['enum']);
		$this->assertSame(expected: '^[A-Za-z][A-Za-z0-9_]{0,63}$', actual: $noteItem['action']['pattern']);
		// 0.197.0 (portal 0.87.0): a detail block's `omit` (detail-omit-fields, board kvk/PtStatus). Additive; without it every field shows, as before.
		// Raised from 20 to 40 in 0.291.0: the mijn-conduction contract block hides 26 fields on purpose.
		$this->assertSame(expected: 40, actual: $blockItem['omit']['maxItems']);
		// 0.198.0 (portal 0.88.0): a note's `figureDisplay` (note-figure-bar, board kvk/PtStatus Termijn). Additive; without it the figure draws large, as before.
		$this->assertSame(expected: ['large', 'bar'], actual: $noteItem['figureDisplay']['enum']);
		// 0.199.0 (portal 0.89.0): a note's `tone` (note-tint-tone, board kvk/PtStatus 'Wat andere organisaties nu doen'). Additive; without it a note is plain, as before.
		// 0.220.0 (portal 0.103.0): `inverse`, a card on the set's primary colour with an accent button (board conduction/PtTickets 'Storing? Bel direct.'). Additive.
		$this->assertSame(expected: ['plain', 'tint', 'inverse'], actual: $noteItem['tone']['enum']);
		// 0.221.0 (portal 0.104.0): a note's `icon`, a Material Design Icons name; on an inverse note a tile above the title (board conduction/PtTickets alert hexagon). Additive.
		$this->assertSame(expected: '^[A-Z][A-Za-z0-9]{0,63}$', actual: $noteItem['icon']['pattern']);
		// 0.222.0 (portal 0.105.0): a page head button's `icon`, a Material Design Icons name before its words (board conduction/PtTickets: Exporteren, Nieuw ticket). Additive.
		$this->assertSame(expected: '^[A-Z][A-Za-z0-9]{0,63}$', actual: self::$register['components']['schemas']['portal']['properties']['pageHeads']['additionalProperties']['properties']['actions']['items']['properties']['icon']['pattern']);
		// 0.223.0 (portal 0.106.0): `headerTools.languagesInMenu`, the other languages in the account menu instead of a switch in the header (board conduction/PtHeader). Additive; unset, the header keeps its switch.
		$this->assertFalse(condition: self::$register['components']['schemas']['portal']['properties']['headerTools']['properties']['languagesInMenu']['default']);
		// 0.247.0 (portal 0.130.0): `headerTools.accountEntryFirst`, the own area before the portal's own menu entries (board conduction/PtChrome: Account, Team, Uitloggen). Additive; unset, the entries come first.
		$this->assertFalse(condition: self::$register['components']['schemas']['portal']['properties']['headerTools']['properties']['accountEntryFirst']['default']);
		// 0.248.0 (portal 0.131.0): `headerTools.languageMenu`, the languages as one globe button beside the bell (board conduction/PtChrome). Additive; unset, the header keeps its language links.
		$this->assertFalse(condition: self::$register['components']['schemas']['portal']['properties']['headerTools']['properties']['languageMenu']['default']);
		// 0.252.0 (portal 0.135.0): `headerTools.organisationSwitch`, a person at several clients switches the organisation from the account menu (board conduction/PtChrome). Additive; unset, no switch.
		// 0.253.0 (portal 0.136.0): `overview.figures[].shareAsValue`, a figure shows its share of what it is measured against as its value (figure-share-as-value, board commonground/PtStart). Additive; moved past main's 0.252.0 at merge time.
		// 0.258.0 (portal 0.141.0): `formPresentation`, the request form shown as steps, one page or compact for the whole portal (board PtForm). Additive; unset, steps. Moved past main's 0.252.0 and the 0.253.0 claimed by #5197 at merge time; now 0.262.0 (portal 0.145.0), past main's 0.260.0 and the 0.261.0 claimed by #5021.
		$this->assertFalse(condition: self::$register['components']['schemas']['portal']['properties']['headerTools']['properties']['organisationSwitch']['default']);
		// 0.224.0 (portal 0.107.0): a greeting action's `primary`, the main action when it is not the first button, and its `icon` (board conduction/PtHome: 'Nieuw ticket' second, filled, with a plus). Additive; unset, the first is the main action and no icon draws.
		$this->assertFalse(condition: self::$register['components']['schemas']['portal']['properties']['greetingActions']['items']['properties']['primary']['default']);
		$this->assertSame(expected: '^[A-Z][A-Za-z0-9]{0,63}$', actual: self::$register['components']['schemas']['portal']['properties']['greetingActions']['items']['properties']['icon']['pattern']);
		// 0.225.0 (portal 0.108.0): a greeting block's `eyebrow`/`eyebrows`, the line over the greeting instead of today's date (board conduction/PtHome: 'Gemeente Zuiddrecht · klant sinds 2024'). Additive; unset, the date stands.
		$this->assertSame(expected: 120, actual: self::$register['components']['schemas']['portal']['properties']['overview']['items']['properties']['eyebrow']['maxLength']);
		$this->assertSame(expected: 'string', actual: self::$register['components']['schemas']['portal']['properties']['overview']['items']['properties']['eyebrows']['additionalProperties']['type']);
		// 0.200.0 (portal 0.90.0): a side-column note's `at`, `top` to stand above the blocks placed there
		// (case-appointments-in-the-side-column, board kvk/PtStatus Termijn over Afspraak). Additive; without it a note stands under them.
		$this->assertSame(expected: ['', 'top'], actual: $noteItem['at']['enum']);
		// 0.203.0 (portal 0.91.0): `previewAccounts`, the accounts a page editor may preview a Mijn page as (mijn-pages-on-grid REQ-MPG-009). Additive; empty offers the example residents only.
		$this->assertSame(expected: ['account'], actual: self::$register['components']['schemas']['portal']['properties']['previewAccounts']['items']['required']);
		// 0.206.0 (portal 0.92.0): `inboxSplit`'s list head, tabs, record filters and open-message layout (inbox-split-record-filters, board frankendesk/PtMessages). Additive.
		$this->assertSame(expected: ['all', 'unread', 'files'], actual: array_slice(self::$register['components']['schemas']['portal']['properties']['inboxSplit']['properties']['tabs']['items']['enum'], 0, 3));
		// 0.209.0 (portal 0.93.0): a record head's `back` and a citizenCase block's `withdraw`, each dropping a button the
		// portal words elsewhere (board rijkshuisstijl/PtCase). Additive; without them both buttons stand, as before.
		$this->assertSame(expected: 'boolean', actual: self::$register['components']['schemas']['portal']['properties']['recordHeads']['items']['properties']['back']['type']);
		$this->assertSame(expected: 'boolean', actual: $blockItem['withdraw']['type']);
		// 0.210.0 (portal 0.94.0): a detail block's `fieldOrder` and `joinFacts` (board rijkshuisstijl/PtCase: Periode on one
		// line, Contact after Behandeld door). Additive; without them the app's order, each fact on its own.
		$this->assertSame(expected: 'array', actual: $blockItem['fieldOrder']['type']);
		$this->assertSame(expected: ['field', 'facts', 'label', 'template'], actual: $blockItem['joinFacts']['items']['required']);
		// 0.211.0 (portal 0.95.0): a statement wording's `links` and `translations` (board rijkshuisstijl/PtForm: 'privacyverklaring'
		// links, the wording in English). Additive; without them a statement reads as before.
		$this->assertSame(expected: 'array', actual: self::$register['components']['schemas']['portal']['properties']['statementTexts']['properties']['privacy']['properties']['links']['type']);
		// 0.213.0 (portal 0.97.0): a block layout entry's `heading` false and a tasks block's `button` secondary (board
		// rijkshuisstijl/PtOverview: the to-do card under the greeting without a heading, its button white). Additive.
		$this->assertSame(expected: 'boolean', actual: $blockItem['heading']['type']);
		$this->assertSame(expected: ['secondary'], actual: $blockItem['button']['enum']);
		// 0.214.0 (portal 0.98.0): an inbox or cases block's `allCount`, the count after its all-link (board
		// rijkshuisstijl/PtOverview: 'Alle berichten (14)', 'Alle zaken (5)'). Additive.
		$this->assertSame(expected: 'boolean', actual: $blockItem['allCount']['type']);
		// 0.215.0 (portal 0.99.0, portalAccount 0.20.0): `greetingSalutation` and `greetingDateLine`, and the account's
		// `previousLoginAt`, `salutation` and `salutations` (board rijkshuisstijl/PtOverview: 'Laatst ingelogd op ...',
		// 'Welkom, mevrouw Van Dam'). Additive; unset, the greeting reads as before.
		$portalProps = self::$register['components']['schemas']['portal']['properties'];
		$this->assertFalse(condition: $portalProps['greetingSalutation']['default']);
		$this->assertSame(expected: ['today', 'lastLogin'], actual: $portalProps['greetingDateLine']['enum']);
		$accountProps = self::$register['components']['schemas']['portalAccount']['properties'];
		$this->assertSame(expected: 'date-time', actual: $accountProps['previousLoginAt']['format']);
		$this->assertSame(expected: 100, actual: $accountProps['salutation']['maxLength']);
		$this->assertSame(expected: 'object', actual: $accountProps['salutations']['type']);
		// 0.216.0 (portal 0.100.0): `accountLabels`, the own area's button per language (board kvk/PtStart: 'Inloggen',
		// 'Log in'). Additive; unset, the button reads accountLabel.
		$this->assertSame(expected: 'string', actual: $portalProps['accountLabels']['additionalProperties']['type']);
		// 0.218.0 (portal 0.101.0): `hiddenFields`, `clientLink` and `authentication.secondStepTrust` (client-organisation-users, client-environment-status). Additive.
		// 0.227.0 (portal 0.110.0): `authentication.signInPage.panel.holds` "help" (sign-in-panel-holds-help, board
		// commonground/PtSignIn). Additive; unset, the card keeps its head and help. portal 0.109.0 was bumped on main
		// without this pin, which left it red.
		// 0.268.0 (portal 0.151.0): residentMenu.descriptions, moved past main's 0.267.0 (portal 0.150.0) at merge time.
		// 0.269.0 (portal 0.152.0): a form's `label` and `submitLabel`, the words of the action's button and its submit button per language (ticket-pages-english). Additive.
		// 0.270.0 (portal 0.153.0): `headerTools.accountEntryRoute`, the route the account menu's first entry opens (board conduction/PtChrome: Account opens PtAccount); moved past main's 0.269.0 at merge time. Additive.
		// 0.273.0 (portal 0.154.0): `headerTools.compactMenu`, the phone's menu as an icon on the logo row (mijn-conduction-compact-phone-menu); moved past main's 0.271.0, then 0.272.0, at merge time. Additive.
		// 0.274.0 (portal 0.155.0): `formPresentation`, how the portal's forms are laid out when a form block names no presentation (PtForm). Additive; moved past main's 0.273.0 at merge time.
		// 0.275.0 (portal 0.156.0): a tab names its own `field`, the field it reads in place of the tabs' field (tab-own-field, board commonground/PtTickets); moved past main's 0.271.0, 0.273.0, then 0.274.0, at merge time. Additive.
		// 0.279.0 (portal 0.159.0): a pageHeads tab's `currentOn`, the record pages on which it is the current tab (record-page-head-tabs, board commonground/PtEnvironment); moved past main's 0.278.0 (portal 0.158.0) at merge time. Additive.
		// 0.280.0 (portal 0.160.0): a block column may render a date as `longDate`, its month written out (collection-row-pairs, board conduction/PtEnvironment 'Klant sinds'). Additive; moved past main's 0.278.0 (portal 0.158.0), then 0.279.0 (portal 0.159.0), at merge time.
		// 0.281.0 (portal 0.161.0): `residentMenu.summaries`, the counted line that closes a menu dropdown (board conduction/PtChrome); moved past main's 0.280.0 (portal 0.160.0) at merge time. Additive.
		// 0.285.0 (portal 0.165.0): `headerTools.phoneMenuHoldsAccount`, one phone menu with the nav items and the account part (mijn-conduction-one-phone-menu, board conduction/PtChromePhone). Additive; unset, the phone keeps its two buttons.
		$this->assertFalse(condition: self::$register['components']['schemas']['portal']['properties']['headerTools']['properties']['phoneMenuHoldsAccount']['default']);
		// 0.287.0 (portal 0.167.0): `residentMenu.summaries.*.placement`, the counted line under its own item instead of the dropdown's foot (mijn-conduction-counted-ticket-line, board conduction/PtChrome). Additive, default foot; past the 0.285.0 and 0.286.0 of the two open mijn-conduction PRs.
		$this->assertSame(expected: ['foot', 'item'], actual: self::$register['components']['schemas']['portal']['properties']['residentMenu']['properties']['summaries']['additionalProperties']['properties']['placement']['enum']);
		// 0.288.0 (portal 0.168.0): a `residentMenu.groups` item may be `{item, name, names}`, a named item under a menu name of its own (mijn-conduction-my-tickets-in-the-menu, board conduction/PtChrome: Mijn tickets). Additive; moved past main's 0.287.0 (portal 0.167.0) at merge time.
		$this->assertSame(expected: ['item'], actual: self::$register['components']['schemas']['portal']['properties']['residentMenu']['properties']['groups']['items']['properties']['items']['items']['oneOf'][2]['required']);
		// 0.289.0 (portal 0.169.0): a `residentMenu.summaries.*.texts` entry may be `{one, other, by}`, the form following the count it names (portaliq-summary-text-plural-forms, board conduction/PtChrome). Additive.
		$this->assertSame(
			expected: ['one', 'other'],
			actual: self::$register['components']['schemas']['portal']['properties']['residentMenu']['properties']['summaries']['additionalProperties']['properties']['texts']['additionalProperties']['oneOf'][1]['required']
		);
		// 0.284.0 (portal 0.164.0): the `clientLink` description names the several-clients rule, the chosen client else the first by client id (client-organisation-switch task 2.2). Description only; moved past main's 0.283.0 at merge time.
		$this->assertSame(expected: '0.169.0', actual: self::$register['components']['schemas']['portal']['version']);
		$this->assertStringContainsString(needle: 'PUT /portal/api/organisations/active', haystack: self::$register['components']['schemas']['portal']['properties']['clientLink']['description']);
		// 0.283.0 (portal 0.163.0): `tokensDark`, the token overrides a portal sets when the page shows dark (portal-display-scheme-dark-tokens); moved past main's 0.282.0 (portal 0.162.0, `installOffer`) at merge time. Additive.
		$this->assertSame(expected: 'object', actual: self::$register['components']['schemas']['portal']['properties']['tokensDark']['type']);
		// 0.276.0 (portalAccount 0.23.0): the account's `clientOrganisation` and `invitedBy`, so the client team can be read (client-organisation-users REQ-COU-002, REQ-COU-003). Additive; moved past main's 0.271.0, then 0.275.0, at merge time.
		$this->assertSame(expected: 'string', actual: self::$register['components']['schemas']['portalAccount']['properties']['clientOrganisation']['type']);
		$this->assertSame(expected: 'string', actual: self::$register['components']['schemas']['portalAccount']['properties']['invitedBy']['type']);
		// 0.271.0 (portalAccount 0.22.0): `displayScheme`, the light, dark or device scheme a person chooses for the portal (portal-display-scheme); moved past main's 0.270.0 at merge time. Additive.
		$this->assertSame(expected: '0.23.0', actual: self::$register['components']['schemas']['portalAccount']['version']);
		// 0.117.0 (portalPage 0.11.0): a collection's `messages` provider and the `messages` block with its `askAction` and `askLabel` (capability-rows-said-and-planned T07). Additive; moved past 0.116.0 (portal-identity-from-the-admin) at merge time.
		$this->assertContains(needle: 'messages', haystack: self::$register['components']['schemas']['portalPage']['properties']['pages']['items']['properties']['blocks']['items']['properties']['type']['enum']);
		// development's 0.115.0 (portal 0.32.0): `traffic.excludedPaths`, the pages the collector writes no visitor row for (intake-report-pages T07). Additive; moved past development's 0.114.0 and portal 0.31.0 at merge time.
		$traffic = self::$register['components']['schemas']['portal']['properties']['traffic']['properties'];
		$this->assertSame(expected: 'string', actual: $traffic['excludedPaths']['items']['type']);
		// 0.118.0 (portal 0.34.0): development's 0.115.0 (`traffic.excludedPaths`, intake-report-pages T07) merged with this branch's 0.115.0-0.117.0 above. Additive; both sides kept.
		// 0.119.0 (portal 0.35.0): `traffic.allowSlugFallback`, so a portal can refuse events that merely NAME it. The collector resolves host first and falls back to the slug, which asks for no other credential. Defaults to true: the fallback is the only route for an external portal on its own domain. Written as 0.26.0 (portal 0.7.0) on its branch; moved past development's 0.118.0 (portal 0.34.0) at merge time. Additive.
		$this->assertSame(expected: 'boolean', actual: $traffic['allowSlugFallback']['type']);
		$this->assertTrue(condition: $traffic['allowSlugFallback']['default']);
		// 0.119.0: this branch's 0.116.0 (submission states `awaiting-cosign` and `not-cosigned`, resident-identity-in-forms T04) merged past development's 0.118.0. Additive.
		// 0.120.0 (menu 0.2.0, glossaryTerm 0.2.0): `locale`, so a menu and a
		// glossary term can be translated like a page (#703). Additive; a row
		// without it is served in every language.
		// 0.121.0 (portal 0.35.0): this branch's `traffic.allowSlugFallback` (0.119.0 above, portal 0.35.0) moved past development's 0.120.0 at merge time. Additive; both sides kept.
		// 0.109.0 (portalMessage 0.8.0): the read-only x-openregister-mcp dialect on the portal inbox (portaliq-mcp-adoption). Additive.
		// 0.122.0 (portalSubmission 0.4.0, portalNotification 0.4.0): read-only x-openregister-mcp dialects on the operational records (hermiq-ai-tooling). Additive; written as 0.111.0 on its branch, moved past development's 0.121.0 at merge time.
		// 0.124.0 (portal 0.36.0): a domain's `reverifyMisses` and `unboundAt`, kept by the periodic re-check that unbinds a domain whose record is gone (portal-scoping-and-auth Task 2). Additive.
		// 0.125.0 (portalOidcState 0.4.0): a login state row names the `portal` the login started on, so the OIDC and broker callbacks bind the session to it (portal-scoping-and-auth Task 4). Additive; a row without it binds the session to no portal.
		// 0.126.0 (portal 0.37.0): `authentication.oidc` declares `issuer` and `clientId`, the one OIDC provider a portal accepts (portal-scoping-and-auth Task 4). Additive; a portal without them accepts its organisation's provider.
		$domainItem = self::$register['components']['schemas']['portal']['properties']['domains']['items']['properties'];
		$this->assertSame(expected: 'integer', actual: $domainItem['reverifyMisses']['type']);
		$this->assertSame(expected: 'date-time', actual: $domainItem['unboundAt']['format']);
		// 0.122.0 (portalSubmission 0.4.0): the optional `formBinding`, the request form a submission came through (submission-row-actions). Additive; written as 0.111.0 on its branch, moved past development's 0.121.0 at merge time, then to 0.127.0 (portalSubmission 0.5.0) past development's 0.126.0 (portalSubmission 0.4.0 is hermiq-ai-tooling's); the register is 0.128.0 since publication-error-reports-and-withheld-notices merged after it.
		// 0.129.0: portalCase carries closedAt, resultPublicLabel and resultPublicDescription,
		// the fields a cases collection names for its outcome (case-outcome-on-the-case-page).
		// 0.130.0 (portalCase 0.5.0): decisionSentAt and againstCaseId (case-page-objection-and-complaint).
		// 0.132.0 (portalPage 0.12.0): a rows block's `statusNotes` (rows-status-note-per-state).
		// 0.133.0 (portalPage 0.13.0): an action may be `propose-change` with its `proposable` list (change-proposal-queue).
		// 0.134.0 (portalFormBinding 0.8.0): destinationRules (form-governance REQ-FGV-002).
		// 0.135.0 (portalFormBinding 0.9.0): journeyRef, the journey a bound form saves its drafts in (intake-conditional-questions-and-drafts T06).
		// 0.136.0 (portalCaseType 0.5.0): portalFee.statusAction, the live payment state (pay-returns-to-the-form-page T04).
		// 0.137.0 (form 0.5.0): a landing-page form's `destination.endpoint` and `bodyKey`, the app endpoint on this
		// instance a submit posts to (landing-form-posts-to-an-app-endpoint). Additive.
		// 0.138.0 (messageThread 0.3.0): `recordUrl`, where a staff member opens the record (staff-screen-for-record-messages). Additive.
		// 0.139.0 (portalPage 0.14.0): a cta's `groupHeading` and `groupLead`, the heading a run of tiles stands under (zuiddrecht-resident-pages-match-the-boards). Additive.
		// 0.140.0 (portalPage 0.15.0): a cta's `icon` and `iconPath`, the icon a tile under a heading draws before its label (zuiddrecht-resident-pages-match-the-boards). Additive.
		// 0.141.0 (portal 0.39.0): `greetingActions`, the buttons beside the overview's greeting (greeting-actions-from-the-portal). Additive.
		// 0.142.0 (portal 0.40.0): a resident-menu group's `titles`, its heading per language (english-block-headings). Additive.
		// 0.143.0 (page 0.9.0): `body.bands`, rows a grid page paints on a band of the theme (rows-on-a-band). Additive.
		// 0.144.0 (portal 0.41.0): `authentication.translations`, the sign-in cards and page text per language. Additive.
		// 0.145.0 (portal 0.42.0): `footer.translations`, the footer per language. Additive.
		// 0.146.0 (portal 0.43.0): `texts`, a portal's own words for the site's texts per language. Additive.
		// 0.147.0 (portal 0.44.0): `organisationCard`, the signed-in company's facts on the overview (example-site-mijn-kvk T03). Additive.
		// 0.148.0 (portal 0.45.0): `greetingLines` and `residentMenu.cardLabels`, the greeting line and the menu card label per language (greeting-line-in-the-page-language). Additive.
		// 0.149.0 (portalMessage 0.9.0): `senderRole`, who sent the message as the resident reads it (the inbox block's line names it). Additive.
		$this->assertSame(expected: 120, actual: self::$register['components']['schemas']['portalPage']['properties']['pages']['items']['properties']['blocks']['items']['properties']['groupHeading']['maxLength']);
		$this->assertSame(expected: 400, actual: self::$register['components']['schemas']['portalPage']['properties']['pages']['items']['properties']['blocks']['items']['properties']['iconPath']['maxLength']);
		// 0.194.0-0.200.0: the checklist tasks block, a note's person, a detail block's omit,
		// a note's figure bar, its tint and its place (asserted above). Additive.
		// 0.201.0: `portalIntakeSubmission`, `landingPageSubmission` and `portalDraft` removed; every submit and
		// draft lives in its destination (submit-creates-the-case-directly 4.3/5.5, the demo-host drain read zero).
		// 0.202.0 (portalPageGrid 0.1.0 new): a Mijn page's grid in its own object (mijn-pages-on-grid REQ-MPG-002). Additive.
		// 0.203.0 (portal 0.91.0): the portal's `previewAccounts` (mijn-pages-on-grid REQ-MPG-009). Additive.
		// 0.204.0 (page 0.10.0): a page's `portal` offers the existing portals to pick from (`x-options-from`). Additive.
		// 0.205.0 (portalPageGrid 0.2.0): one grid per portal, app and page, refused at the write (mijn-pages-on-grid REQ-MPG-010).
		// 0.206.0 (portal 0.92.0): `inboxSplit` layout keys (inbox-split-record-filters). Additive.
		// 0.207.0 (page 0.11.0): `body.trail`, the crumbs a page names above itself (board frankendesk/PtService). Additive.
		// 0.208.0 (page 0.12.0): `body.columnGap`, the room between a page's columns (board rijkshuisstijl/PtStart). Additive.
		// 0.209.0 (portal 0.93.0): recordHeads `back` and the citizenCase block's `withdraw` (board rijkshuisstijl/PtCase). Additive.
		// 0.210.0 (portal 0.94.0): a detail block's `fieldOrder` and `joinFacts` (board rijkshuisstijl/PtCase). Additive.
		// 0.211.0 (portal 0.95.0, portalFormBinding 0.11.0): a form that opens with a step 0 beside cards (board rijkshuisstijl/PtForm). Written as 0.210.0 (portal 0.94.0) on its branch; moved past development's 0.210.0 at merge time. Additive.
		// 0.212.0 (portal 0.96.0): greetingCounts `count` unread, the person's unread messages (board rijkshuisstijl/PtOverview). Additive.
		// 0.213.0 (portal 0.97.0): blockLayout `heading` false and a tasks block's `button` secondary (board rijkshuisstijl/PtOverview). Additive.
		// 0.214.0 (portal 0.98.0): blockLayout `allCount` on an inbox or cases block (board rijkshuisstijl/PtOverview). Additive.
		// 0.215.0 (portal 0.99.0, portalAccount 0.20.0): greetingSalutation, greetingDateLine and the account's previousLoginAt and salutation(s) (board rijkshuisstijl/PtOverview). Additive.
		// 0.216.0 (portal 0.100.0): accountLabels, the own area's button per language (board kvk/PtStart). Additive.
		// 0.217.0 (glossaryTerm 0.2.1): a glossary term is named by its `term` (objectNameField), so a delete confirm names the term, not its uuid. Additive.
		// 0.218.0 (portal 0.101.0, portalAccount 0.21.0): `hiddenFields`, `clientLink` and `authentication.secondStepTrust`, and the account's `clientRole` (client-organisation-users, client-environment-status). Additive.
		// 0.219.0 (portal 0.102.0): `footer.layout` bar, the footer as one light row (board conduction/PtFooter). Additive.
		$this->assertSame(expected: 'term', actual: self::$register['components']['schemas']['glossaryTerm']['configuration']['objectNameField']);
		$this->assertContains(needle: 'unread', haystack: self::$register['components']['schemas']['portal']['properties']['greetingCounts']['items']['properties']['count']['enum']);
		// 0.278.0 (portal 0.158.0): `clientLink.derivedClaims`, claims the client link writes in other apps' namespaces (client-link-derived-claims). Additive.
		$this->assertSame(expected: ['app', 'claim', 'register', 'schema', 'field'], actual: self::$register['components']['schemas']['portal']['properties']['clientLink']['properties']['derivedClaims']['items']['required']);
		$this->assertSame(expected: '0.291.0', actual: self::$register['info']['version']);
		$this->assertSame(expected: '0.291.0', actual: self::$register['components']['registers']['portaliq']['version']);
		$this->assertSame(expected: 160, actual: self::$register['components']['schemas']['page']['properties']['body']['properties']['columnGap']['maximum']);
		$this->assertSame(expected: 'slug', actual: self::$register['components']['schemas']['page']['properties']['portal']['x-options-from']['valueField']);
		$this->assertSame(expected: '0.3.0', actual: self::$register['components']['schemas']['messageThread']['version']);
		$this->assertContains('portalPageGrid', self::$register['components']['registers']['portaliq']['schemas']);
		$grid = self::$register['components']['schemas']['portalPageGrid'];
		$this->assertSame(expected: ['portal', 'app', 'page'], actual: $grid['required']);
		$this->assertSame(expected: ['portaliq-medewerkers'], actual: $grid['authorization']['read']);
		$this->assertSame(expected: ['grid'], actual: $grid['properties']['draftBody']['properties']['type']['enum']);
		$this->assertSame(expected: 'string', actual: self::$register['components']['schemas']['messageThread']['properties']['recordUrl']['type']);
		$this->assertSame(expected: '0.5.0', actual: self::$register['components']['schemas']['portalSubmission']['version']);
		$this->assertSame(expected: 'uuid', actual: self::$register['components']['schemas']['portalSubmission']['properties']['formBinding']['format']);
		$this->assertNotContains(needle: 'formBinding', haystack: self::$register['components']['schemas']['portalSubmission']['required']);
		foreach (['menu' => '0.2.0', 'glossaryTerm' => '0.2.2'] as $translatable => $version) {
			$this->assertSame(expected: $version, actual: self::$register['components']['schemas'][$translatable]['version']);
			$this->assertSame(expected: 'string', actual: self::$register['components']['schemas'][$translatable]['properties']['locale']['type']);
		}
		// 0.123.0 (portalCase 0.3.0): the case app's `termNote` and `resultLink` (woo-dossier-in-my-cases). Additive; written as 0.110.0 on its branch, moved past development's 0.122.0 at merge time.
		$case = self::$register['components']['schemas']['portalCase'];
		// 0.129.0 (portalCase 0.4.0): closedAt and the public outcome a cases collection names (case-outcome-on-the-case-page). Additive.
		$this->assertSame(expected: '0.5.0', actual: $case['version']);
		foreach (['closedAt', 'resultPublicLabel', 'resultPublicDescription', 'decisionSentAt', 'againstCaseId'] as $field) {
			$this->assertArrayHasKey(key: $field, array: $case['properties'], message: $field);
		}
		$this->assertSame(expected: ['type' => 'string', 'maxLength' => 200], actual: array_intersect_key($case['properties']['termNote'], ['type' => 1, 'maxLength' => 1]));
		$this->assertSame(expected: 80, actual: $case['properties']['resultLink']['properties']['label']['maxLength']);
		$this->assertSame(expected: 'uri', actual: $case['properties']['resultLink']['properties']['url']['format']);
		// 0.122.0 (portal 0.36.0): the portal's `publicationErrorReports`, `publicationErrorReportOwner` and `showWithheldNotices`, all off by default (publication-error-reports-and-withheld-notices REQ-PER-001, REQ-PER-003). Additive.
		$this->assertSame(expected: false, actual: self::$register['components']['schemas']['portal']['properties']['showWithheldNotices']['default']);
		// 0.122.0 also adds `publicationErrorReport`, a visitor's report with no address or user agent (REQ-PER-002).
		$this->assertSame(expected: ['new', 'handled', 'not-applicable'], actual: self::$register['components']['schemas']['publicationErrorReport']['properties']['status']['enum']);
		$this->assertSame(expected: 2000, actual: self::$register['components']['schemas']['publicationErrorReport']['properties']['description']['maxLength']);
		$this->assertContains(needle: 'publicationErrorReport', haystack: self::$register['components']['registers']['portaliq']['schemas']);
		// The contact e-mail is read by the report's owner only (REQ-PER-002): the owner user, or a member of the owner
		// group, stamped on the report as `reportOwner`, which only an administrator may change. Staff read the rest.
		$report = self::$register['components']['schemas']['publicationErrorReport']['properties'];
		$this->assertSame(
			expected: [
				['group' => 'portaliq-medewerkers', 'match' => ['reportOwner' => '$userId']],
				['group' => 'portaliq-medewerkers', 'match' => ['reportOwner' => ['$in' => '$user.groups']]],
			],
			actual: $report['contactEmail']['authorization']['read']
		);
		$this->assertSame(expected: ['update' => ['admin']], actual: $report['reportOwner']['authorization']);
		// Written as 0.111.0 (portal 0.30.0) on its branch; moved past development's 0.121.0 (portal 0.35.0) at merge time, then to 0.123.0 past development's 0.122.0 (the x-openregister-mcp dialects above), then to 0.124.0 past development's 0.123.0 (woo-dossier-in-my-cases above), then to 0.127.0 (portal 0.38.0) past development's 0.126.0 (portal 0.37.0, portal-scoping-and-auth above), then to 0.128.0 past development's 0.127.0 (submission-row-actions above), so an install already on it imports these.
		// 0.129.0: portalCase carries closedAt, resultPublicLabel and resultPublicDescription,
		// the fields a cases collection names for its outcome (case-outcome-on-the-case-page).
		// 0.130.0 (portalCase 0.5.0): decisionSentAt and againstCaseId (case-page-objection-and-complaint).
		// 0.132.0 (portalPage 0.12.0): a rows block's `statusNotes` (rows-status-note-per-state).
		// 0.133.0 (portalPage 0.13.0): an action may be `propose-change` with its `proposable` list (change-proposal-queue).
		// 0.134.0 (portalFormBinding 0.8.0): destinationRules (form-governance REQ-FGV-002).
		// 0.135.0 (portalFormBinding 0.9.0): journeyRef, the journey a bound form saves its drafts in (intake-conditional-questions-and-drafts T06).
		// 0.136.0 (portalCaseType 0.5.0): portalFee.statusAction, the live payment state (pay-returns-to-the-form-page T04).
		// 0.137.0 (form 0.5.0): a landing-page form's `destination.endpoint` and `bodyKey`, the app endpoint on this
		// instance a submit posts to (landing-form-posts-to-an-app-endpoint). Additive.
		// 0.138.0 (messageThread 0.3.0): `recordUrl`, where a staff member opens the record (staff-screen-for-record-messages). Additive.
		// 0.139.0 (portalPage 0.14.0): a cta's `groupHeading` and `groupLead`, the heading a run of tiles stands under (zuiddrecht-resident-pages-match-the-boards). Additive.
		// 0.140.0 (portalPage 0.15.0): a cta's `icon` and `iconPath`, the icon a tile under a heading draws before its label (zuiddrecht-resident-pages-match-the-boards). Additive.
		// 0.141.0 (portal 0.39.0): `greetingActions`, the buttons beside the overview's greeting (greeting-actions-from-the-portal). Additive.
		// 0.142.0 (portal 0.40.0): a resident-menu group's `titles`, its heading per language (english-block-headings). Additive.
		// 0.143.0 (page 0.9.0): `body.bands`, rows a grid page paints on a band of the theme (rows-on-a-band). Additive.
		// 0.144.0 (portal 0.41.0): `authentication.translations`, the sign-in cards and page text per language. Additive.
		// 0.145.0 (portal 0.42.0): `footer.translations`, the footer per language. Additive.
		// 0.146.0 (portal 0.43.0): `texts`, a portal's own words for the site's texts per language. Additive.
		// 0.147.0 (portal 0.44.0): `organisationCard`, the signed-in company's facts on the overview (example-site-mijn-kvk T03). Additive.
		// 0.148.0 (portal 0.45.0): `greetingLines` and `residentMenu.cardLabels`, the greeting line and the menu card label per language (greeting-line-in-the-page-language). Additive.
		// 0.149.0 (portalMessage 0.9.0): `senderRole`, who sent the message as the resident reads it (the inbox block's line names it). Additive.
		$this->assertSame(expected: '0.291.0', actual: self::$register['info']['version']);
		$this->assertSame(expected: '0.291.0', actual: self::$register['components']['registers']['portaliq']['version']);
		$this->assertSame(expected: 'string', actual: self::$register['components']['schemas']['portalPage']['properties']['pages']['items']['properties']['blocks']['items']['properties']['messageTo']['type']);
		$this->assertContains(needle: 'yivi', haystack: self::$register['components']['schemas']['portalAccount']['properties']['identityType']['enum']);
		$this->assertSame(expected: 'date-time', actual: self::$register['components']['schemas']['guardianMessage']['properties']['readAt']['format']);
		// 0.107.0 (portal 0.28.0): a portal's `caseTypeColumns`, how each case type's columns read in Mijn zaken (case-type-columns-in-my-cases). Additive.
		$this->assertSame(expected: ['text', 'link', 'qr', 'date'], actual: self::$register['components']['schemas']['portal']['properties']['caseTypeColumns']['additionalProperties']['items']['properties']['render']['enum']);
		$this->assertSame(expected: 'boolean', actual: self::$register['components']['schemas']['portal']['properties']['actionsEnabled']['type']);
		$this->assertSame(expected: '0.3.0', actual: self::$register['components']['schemas']['media']['version']);
		$this->assertSame(expected: 'integer', actual: self::$register['components']['schemas']['media']['properties']['usedOn']['type']);
		$this->assertSame(expected: '0.5.0', actual: self::$register['components']['schemas']['form']['version']);
		$this->assertSame('object', self::$register['components']['schemas']['form']['properties']['destination']['type']);
		$destination = self::$register['components']['schemas']['form']['properties']['destination'];
		$this->assertSame(expected: 'string', actual: $destination['properties']['endpoint']['type']);
		$this->assertSame(expected: '0.15.0', actual: self::$register['components']['schemas']['portalPage']['version']);
		$action = self::$register['components']['schemas']['portalPage']['properties']['actions']['items']['properties'];
		$this->assertContains(needle: 'propose-change', haystack: $action['type']['enum']);
		$this->assertSame(expected: 'string', actual: $action['proposable']['items']['type']);
		$this->assertSame(200, self::$register['components']['schemas']['portalPage']['properties']['actions']['items']['properties']['summary']['maxLength']);
		$this->assertSame('object', self::$register['components']['schemas']['portalPage']['properties']['actions']['items']['properties']['answerSummary']['type']);
		$this->assertSame('string', self::$register['components']['schemas']['portalAccount']['properties']['claimCodeHash']['type']);
		$this->assertSame('string', self::$register['components']['schemas']['portalAccount']['properties']['claimTokenHash']['type']);
		$this->assertSame('date-time', self::$register['components']['schemas']['portalAccount']['properties']['claimExpiresAt']['format']);
		$this->assertSame('integer', self::$register['components']['schemas']['portalAccount']['properties']['claimAttempts']['type']);
		$this->assertSame('date-time', self::$register['components']['schemas']['portalAccount']['properties']['claimAttemptsSince']['format']);
		$this->assertSame('0.4.0', self::$register['components']['schemas']['newsItem']['version']);
		$this->assertSame('boolean', self::$register['components']['schemas']['newsItem']['properties']['public']['type']);
		$this->assertFalse(self::$register['components']['schemas']['newsItem']['properties']['public']['default']);
		$this->assertSame('string', self::$register['components']['schemas']['newsItem']['properties']['portal']['type']);
		$this->assertSame('date-time', self::$register['components']['schemas']['newsItem']['properties']['publishedAt']['format']);
		$this->assertSame('0.23.0', self::$register['components']['schemas']['portalAccount']['version']);
		$this->assertSame('date-time', self::$register['components']['schemas']['portalAccount']['properties']['activationExpiresAt']['format']);
		$this->assertSame('0.12.0', self::$register['components']['schemas']['portalMessage']['version']);
		$this->assertSame('string', self::$register['components']['schemas']['portalMessage']['properties']['senderRole']['type']);
		$this->assertSame('string', self::$register['components']['schemas']['portalMessage']['properties']['ruleKey']['type']);
		$this->assertSame('0.4.0', self::$register['components']['schemas']['portalOidcState']['version']);
		$this->assertSame('string', self::$register['components']['schemas']['portalOidcState']['properties']['portal']['type']);
		$this->assertSame('boolean', self::$register['components']['schemas']['portalOidcState']['properties']['silent']['type']);
		// Page 0.8.2: `body.markdown` is the summary field, so a page's prose reaches OpenRegister's `_search`.
		// Page 0.9.0: `body.bands` (rows-on-a-band).
		// Page 0.10.0: `portal` offers the existing portals to pick from.
		// Page 0.11.0: `body.trail`, the crumbs a page names above itself.
		// Page 0.12.0: `body.columnGap`. Page 0.13.0: a row band may stand on the surface tone.
		$this->assertSame(expected: '0.13.0', actual: self::$register['components']['schemas']['page']['version']);
		$this->assertSame(expected: 5, actual: self::$register['components']['schemas']['page']['properties']['body']['properties']['trail']['maxItems']);
		$this->assertSame(expected: 'body.markdown', actual: self::$register['components']['schemas']['page']['configuration']['objectSummaryField']);
		$this->assertSame(70, self::$register['components']['schemas']['page']['properties']['seoTitle']['maxLength']);
		$this->assertSame(160, self::$register['components']['schemas']['page']['properties']['seoDescription']['maxLength']);
		$this->assertSame('boolean', self::$register['components']['schemas']['page']['properties']['seoNoindex']['type']);
		foreach (['portalAvailabilityDaily', 'portalAvailabilityOutage'] as $availability) {
			$this->assertSame('0.1.0', self::$register['components']['schemas'][$availability]['version']);
			$this->assertSame(['admin'], self::$register['components']['schemas'][$availability]['authorization']['read']);
			$this->assertContains($availability, self::$register['components']['registers']['portaliq']['schemas']);
		}
		$this->assertSame(['site-error', 'timeout', 'health-degraded', 'no-check'], self::$register['components']['schemas']['portalAvailabilityOutage']['properties']['cause']['enum']);
		$this->assertSame('array', self::$register['components']['schemas']['portal']['properties']['hiddenCaseTypes']['type']);
		$this->assertSame(['typeId'], self::$register['components']['schemas']['portal']['properties']['hiddenCaseTypes']['items']['required']);
		$this->assertSame('object', self::$register['components']['schemas']['portalMessage']['properties']['recordLink']['type']);
		$this->assertSame('object', self::$register['components']['schemas']['portalAccount']['properties']['notificationPreferences']['type']);
		$this->assertSame('0.2.0', self::$register['components']['schemas']['newsletter']['version']);
		$this->assertArrayHasKey('translations', self::$register['components']['schemas']['newsletter']['properties']);
		$this->assertSame('array', self::$register['components']['schemas']['newsletter']['properties']['translations']['type']);
		$this->assertStringContainsString('title', self::$register['components']['schemas']['newsletter']['properties']['translations']['description']);
		$this->assertStringContainsString('title', self::$register['components']['schemas']['newsItem']['properties']['translations']['description']);
		$this->assertArrayHasKey('translations', self::$register['components']['schemas']['newsItem']['properties']);
		$this->assertSame('0.2.0', self::$register['components']['schemas']['portalReporterContact']['version']);
		$caseType = self::$register['components']['schemas']['portalCaseType'];
		$this->assertSame(expected: '0.5.0', actual: $caseType['version']);
		$this->assertSame(expected: 'string', actual: $caseType['properties']['portalFee']['properties']['statusAction']['type']);
		$this->assertArrayHasKey('handlerGroup', self::$register['components']['schemas']['portalCaseType']['properties']['portalReportDeclaration']['properties']);
		$this->assertSame('0.3.0', self::$register['components']['schemas']['guardianMessage']['version']);
		$this->assertArrayHasKey('translations', self::$register['components']['schemas']['guardianMessage']['properties']);
		$this->assertArrayHasKey('messageLanguage', self::$register['components']['schemas']['portalAccount']['properties']);
		$this->assertSame('0.2.1', self::$register['components']['schemas']['activityOffer']['version']);
		$this->assertSame('0.2.1', self::$register['components']['schemas']['activitySignup']['version']);
		$this->assertSame('0.1.0', self::$register['components']['schemas']['activityAttendance']['version']);
		$this->assertArrayHasKey('consent', self::$register['components']['schemas']['activitySignup']['properties']);

		$this->assertSame(['admin'], self::$register['components']['schemas']['activitySignup']['authorization']['read']);
		$this->assertSame(['admin'], self::$register['components']['schemas']['activityAttendance']['authorization']['read']);
		$this->assertArrayNotHasKey('fee', self::$register['components']['schemas']['activityOffer']['properties'], 'D19: an activity holds no amount');
		$this->assertArrayNotHasKey('amount', self::$register['components']['schemas']['activityOffer']['properties'], 'D19: an activity holds no amount');
		$this->assertSame(expected: '0.5.0', actual: self::$register['components']['schemas']['portalCase']['version']);
		$this->assertSame(['portaliq-medewerkers'], self::$register['components']['schemas']['portalCase']['authorization']['read']);
		$this->assertSame('0.7.0', self::$register['components']['schemas']['portalTrafficDaily']['version']);
		$this->assertSame('0.4.0', self::$register['components']['schemas']['portalTrafficEvent']['version']);
		$this->assertSame('0.1.0', self::$register['components']['schemas']['portalTrafficRecording']['version']);
		$this->assertSame(['admin'], self::$register['components']['schemas']['portalTrafficRecording']['authorization']['read']);
		$this->assertContains('portalTrafficRecording', self::$register['components']['registers']['portaliq']['schemas']);
		$this->assertSame(expected: '0.13.0', actual: self::$register['components']['schemas']['page']['version']);
		$this->assertSame(expected: '0.169.0', actual: self::$register['components']['schemas']['portal']['version']);
		$this->assertSame('string', self::$register['components']['schemas']['portal']['properties']['greetingLines']['additionalProperties']['type']);
		$this->assertSame('string', self::$register['components']['schemas']['portal']['properties']['residentMenu']['properties']['cardLabels']['additionalProperties']['type']);
		$this->assertSame('string', self::$register['components']['schemas']['portal']['properties']['texts']['additionalProperties']['additionalProperties']['type']);
		$this->assertSame('string', self::$register['components']['schemas']['portal']['properties']['authentication']['properties']['registration']['properties']['businessGroup']['type']);
		$this->assertSame('string', self::$register['components']['schemas']['portal']['properties']['tokens']['additionalProperties']['type']);
		$this->assertTrue(self::$register['components']['schemas']['portal']['properties']['searchInsideDocuments']['default']);
		foreach (['portalIntakeSubmission', 'landingPageSubmission', 'portalDraft'] as $removed) {
			$this->assertArrayNotHasKey($removed, self::$register['components']['schemas'], $removed . ' is removed (0.201.0)');
			$this->assertNotContains($removed, self::$register['components']['registers']['portaliq']['schemas']);
		}
		$this->assertSame('0.23.0', self::$register['components']['schemas']['portalAccount']['version']);
		$this->assertSame(expected: '0.15.0', actual: self::$register['components']['schemas']['portalPage']['version']);
		$this->assertSame('0.3.0', self::$register['components']['schemas']['messageThread']['version']);
		$this->assertArrayHasKey('recordRef', self::$register['components']['schemas']['messageThread']['properties']);
		$this->assertSame('0.6.0', self::$register['components']['schemas']['portalSession']['version']);
		// Security review S3: session rows (subject, tenant, trust, jti) are read by admins only.
		$this->assertSame(['admin'], self::$register['components']['schemas']['portalSession']['authorization']['read']);

	}//end testRegisterJsonParsesAndVersionsAreBumped()

	/**
	 * The register must declare ITSELF, listing exactly its own schemas.
	 *
	 * OpenRegister's ImportHandler creates a Register row only from
	 * `components.registers` (ImportHandler.php:1514) on the main/beta lines.
	 * Without it a clean install provisions the schemas and no register, the
	 * import still reports success, and every object route 404s — a silent
	 * outage this test exists to make loud.
	 *
	 * The schema list is asserted to be the EXACT set of schema SLUGS, not
	 * components.schemas keys: ImportHandler keys its schemasMap by
	 * $schema->getSlug(), so a register listing the keys binds ZERO schemas
	 * while still looking correctly declared. A register listing only SOME
	 * schemas is the same silent partial outage, one schema at a time.
	 */
	public function testRegisterDeclaresItselfWithExactlyItsOwnSchemaSlugs(): void {
		$registers = (self::$register['components']['registers'] ?? []);
		$this->assertArrayHasKey('portaliq', $registers, 'the portaliq register must be declared');

		$declared = $registers['portaliq'];
		$this->assertSame('portaliq', $declared['slug']);
		$this->assertSame(
			self::$register['info']['version'],
			$declared['version'],
			'the register version must track info.version, or a later schema change never re-imports'
		);

		$expected = [];
		foreach ((self::$register['components']['schemas'] ?? []) as $key => $schema) {
			$expected[] = ($schema['slug'] ?? $key);
		}

		sort($expected);
		$actual = $declared['schemas'];
		sort($actual);

		$this->assertSame($expected, $actual, 'the register must list exactly its own schema slugs');

	}//end testRegisterDeclaresItselfWithExactlyItsOwnSchemaSlugs()

	/**
	 * Every property `PortalSessionService::mintSession()` writes MUST be
	 * declared on the portalSession schema. An undeclared key is not an error
	 * anywhere in the stack — OpenRegister's MagicMapper drops it with a log
	 * line and the write still returns success — so this is the only place the
	 * loss is detectable. Regression guard for the discarded `authTime`.
	 *
	 * @return void
	 */
	public function testPortalSessionDeclaresEveryPropertyTheMinterWrites(): void {
		$declared = array_keys(
			(array)self::$register['components']['schemas']['portalSession']['properties']
		);

		// The literal payload of PortalSessionService::mintSession()'s
		// createObject() call. Keep in step with it.
		$written = [
			'subjectRef',
			'audience',
			'organisation',
			'jti',
			'trustLevel',
			'issuedAt',
			'expiresAt',
			'revoked',
			'authTime',
		];

		foreach ($written as $property) {
			$this->assertContains(
				$property,
				$declared,
				"portalSession must declare `$property` — mintSession() writes it, and MagicMapper silently discards anything the schema does not declare."
			);
		}

	}//end testPortalSessionDeclaresEveryPropertyTheMinterWrites()

	/**
	 * The `audience` property on portalAccount and portalSession MUST be an
	 * open string (no enum) so contract-v2 audiences (citizen, student, parent,
	 * …) can be persisted without a schema change. Regression guard for #20:
	 * the closed [supplier, client] enum blocked every new-audience account at
	 * the data layer.
	 *
	 * @return void
	 */
	public function testAudienceIsOpenStringNotEnumConstrained(): void {
		foreach (['portalAccount', 'portalSession'] as $slug) {
			$audience = self::$register['components']['schemas'][$slug]['properties']['audience'];
			$this->assertSame('string', $audience['type']);
			$this->assertArrayNotHasKey('enum', $audience, "$slug.audience must not be enum-constrained (#20)");
		}

	}//end testAudienceIsOpenStringNotEnumConstrained()

	public function testPortalAccountClaimsPropertyIsServerManagedShape(): void {
		$account = self::$register['components']['schemas']['portalAccount'];

		$claims = $account['properties']['claims'];
		$this->assertSame('object', $claims['type']);
		// The documented example demonstrates {appId: {claimName: uuid}} with a
		// nil UUID — placeholders only, never a real identifier.
		$this->assertSame(self::NIL_UUID, $claims['example']['pipelinq']['linkedContactId']);

		// The claim map lives on a never-public schema (Risk 3 in proposal.md).
		$this->assertNeverPublic('portalAccount');

	}//end testPortalAccountClaimsPropertyIsServerManagedShape()

	/**
	 * The five `claim*` fields of a waiting account's invitation are readable
	 * and writable by administrators only, so no other user reads a secret's
	 * hash, expiry or attempt count through the OpenRegister API.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-identity-space/spec.md
	 */
	public function testTheInvitationClaimFieldsAreAdministratorsOnly(): void {
		$properties = self::$register['components']['schemas']['portalAccount']['properties'];
		$names      = ['claimTokenHash', 'claimCodeHash', 'claimExpiresAt', 'claimAttempts', 'claimAttemptsSince'];

		foreach ($names as $name) {
			$this->assertArrayHasKey($name, $properties);
			$this->assertSame(['read' => ['admin'], 'update' => ['admin']], $properties[$name]['authorization'], $name . ' must be administrators only');
		}

		$claimFields = array_values(array_filter(array_keys($properties), static fn (string $name): bool => str_starts_with($name, 'claim') === true && $name !== 'claims'));
		sort($claimFields);
		sort($names);
		$this->assertSame($names, $claimFields, 'a new claim* field needs its own authorization decision');
	}//end testTheInvitationClaimFieldsAreAdministratorsOnly()

	public function testPortalAccountRequiredListIsUnchanged(): void {
		// Union-merge caution (migration.md): the additive property must not
		// touch the required list — claims stays OPTIONAL.
		$this->assertSame(
			['audience', 'subjectRef', 'organisation'],
			self::$register['components']['schemas']['portalAccount']['required']
		);

	}//end testPortalAccountRequiredListIsUnchanged()

	/**
	 * portal-notifications-dispatch T01: the new `portalNotification` log
	 * schema is never publicly readable/writable, and `portalAccount` gains the
	 * optional `needsAlternativeContact` fallback flag (WMEBV notificatieplicht,
	 * ~Awb 2:11) without touching the `required` list.
	 */
	public function testPortalNotificationSchemaIsAddedAndNeverPublic(): void {
		$schemas = self::$register['components']['schemas'];
		$this->assertArrayHasKey('portalNotification', $schemas, 'portalNotification schema must exist');

		$notification = $schemas['portalNotification'];
		$this->assertNeverPublic('portalNotification');
		$this->assertSame(
			['accountRef', 'ruleKey', 'channel', 'status', 'attempts', 'lastAttemptAt'],
			$notification['required']
		);
		$this->assertSame(['email', 'push', 'messageBox'], $notification['properties']['channel']['enum']);
		$this->assertSame(['sent', 'failed', 'delivered', 'read', 'simulated'], $notification['properties']['status']['enum']);

		$account = $schemas['portalAccount'];
		$this->assertSame('boolean', $account['properties']['needsAlternativeContact']['type']);
		// Union-merge caution (migration.md): the additive property must not
		// touch the required list — needsAlternativeContact stays OPTIONAL.
		$this->assertSame(['audience', 'subjectRef', 'organisation'], $account['required']);

	}//end testPortalNotificationSchemaIsAddedAndNeverPublic()

	/**
	 * portal-oidc-broker-login T01/T08: `portalAccount.identityType` gains the
	 * additive `generic` enum member (a broker-agnostic OIDC provider preset
	 * for a broker that is none of digid/eherkenning/eidas), and the new
	 * `portalOidcState` schema (single-use start→callback state/nonce/PKCE
	 * storage) is never publicly readable/writable and never touches
	 * `portalAccount`'s `required` list.
	 */
	public function testPortalOidcStateSchemaIsAddedAndNeverPublic(): void {
		$schemas = self::$register['components']['schemas'];
		$this->assertArrayHasKey('portalOidcState', $schemas, 'portalOidcState schema must exist');

		$state = $schemas['portalOidcState'];
		$this->assertNeverPublic('portalOidcState');
		$this->assertSame(
			['state', 'nonce', 'org', 'provider', 'expiresAt'],
			$state['required']
		);
		$this->assertSame('0.4.0', $state['version']);
		$this->assertSame(['oidc', 'broker'], $state['properties']['route']['enum']);

		$account = $schemas['portalAccount'];
		$this->assertSame(
			['eherkenning', 'digid', 'eidas', 'yivi', 'generic', 'dev', 'email'],
			$account['properties']['identityType']['enum']
		);
		// Union-merge caution (migration.md): the additive enum member must not
		// touch the required list.
		$this->assertSame(['audience', 'subjectRef', 'organisation'], $account['required']);

	}//end testPortalOidcStateSchemaIsAddedAndNeverPublic()

	public function testSeedAccountsUsePlaceholdersAndProveBothClaimStates(): void {
		$objects = (array)(self::$register['components']['objects'] ?? []);
		$accounts = [];
		foreach ($objects as $object) {
			if ((($object['@self']['schema'] ?? '') === 'portalAccount') === true) {
				$accounts[$object['@self']['slug']] = $object;
			}
		}

		$this->assertArrayHasKey('dev-supplier-account', $accounts);
		$this->assertArrayHasKey('dev-client-account', $accounts);
		$this->assertArrayHasKey('second-supplier-account', $accounts);

		// Object 1 proves the claim shape end-to-end (nil UUID only)...
		$supplier = $accounts['dev-supplier-account'];
		$this->assertSame(self::NIL_UUID, $supplier['claims']['portaliq']['exampleContactId']);
		$this->assertSame('dev-supplier', $supplier['subjectRef']);

		// ...and Object 2 proves the fail-closed-empty path (no claims).
		$this->assertSame([], $accounts['dev-client-account']['claims']);

		// Placeholders only: every seeded identityRef screams EXAMPLE.
		foreach ($accounts as $slug => $account) {
			$this->assertStringStartsWith('EXAMPLE_', (string)$account['identityRef'], "seed '{$slug}' must use placeholder identityRef");
		}

	}//end testSeedAccountsUsePlaceholdersAndProveBothClaimStates()

	/**
	 * Every value the message box channel writes into a `portalNotification`
	 * fits the schema, checked with a JSON Schema validator against the real
	 * fragment (inbox-berichtenbox-channel, REQ-MBC-003): the row a send
	 * writes, and each status integriq can report back. And the schema holds
	 * no property that could carry the recipient.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-message-box-channel/spec.md#requirement-portaliq-asks-integriq-to-send-and-records-the-answer-req-mbc-003
	 */
	/**
	 * identity-profile-page T02 (REQ-IPP-003, REQ-IPP-004): the account rows
	 * PortalContactAddressService and confirmEmail() write fit the real
	 * portalAccount fragment, validated with Opis; an account from before
	 * reads with contact channel `portal`.
	 *
	 * @return void
	 */
	public function testTheAccountCarriesAddressesAndAContactChannel(): void {
		$schema = self::$register['components']['schemas']['portalAccount'];
		$this->assertSame('portal', $schema['properties']['contactChannel']['default']);
		$this->assertSame(['portal', 'email', 'phone', 'post'], $schema['properties']['contactChannel']['enum']);
		$jsonSchema = json_decode((string)json_encode(['type' => 'object', 'required' => $schema['required'], 'properties' => $schema['properties']]), false);

		$book = new ContactAddressBook();
		$entries = $book->add(entries: $book->entries(['email' => 'a@example.nl']), kind: 'email', value: 'b@example.nl')['entries'];
		$entries = $book->add(entries: $entries, kind: 'phone', value: '+31612345678')['entries'];
		$row = [
			'audience' => 'citizen',
			'subjectRef' => 'subject-1',
			'organisation' => 'gemeente-x',
			'email' => 'a@example.nl',
			'contactAddresses' => $entries,
			'contactChannel' => 'post',
			'verifiedEmail' => true,
		] + (new ContactAddressValues())->pendingFields(email: 'b@example.nl', token: 'secret-1', mode: 'add');
		$result = (new Validator())->validate(json_decode((string)json_encode($row), false), $jsonSchema);
		$this->assertTrue($result->isValid(), 'the written account fits the schema');

		$confirmed = ['contactAddresses' => $book->confirm(entries: $entries, email: 'b@example.nl', mode: 'add'), 'email' => 'a@example.nl', 'pendingEmail' => '', 'pendingEmailTokenHash' => ''] + $row;
		$this->assertTrue((new Validator())->validate(json_decode((string)json_encode($confirmed), false), $jsonSchema)->isValid(), 'the confirmed account fits the schema');

		$this->assertFalse((new Validator())->validate(json_decode((string)json_encode(['contactChannel' => 'pigeon'] + $row), false), $jsonSchema)->isValid(), 'an unknown channel is refused');
		$wrongKind = $row;
		$wrongKind['contactAddresses'][] = ['kind' => 'fax', 'value' => '0201234567', 'confirmed' => false, 'preferred' => false];
		$this->assertFalse((new Validator())->validate(json_decode((string)json_encode($wrongKind), false), $jsonSchema)->isValid(), 'an unknown kind is refused');

	}//end testTheAccountCarriesAddressesAndAContactChannel()

	public function testTheMessageBoxRowsFitThePortalNotificationSchema(): void {
		$schema = self::$register['components']['schemas']['portalNotification'];
		$this->assertSame('0.4.0', $schema['version']);
		// portalAccount 0.21.0: `clientRole`, the person's role for the client organisation they act for (client-organisation-users). Additive.
		$this->assertSame('0.23.0', self::$register['components']['schemas']['portalAccount']['version']);
		$jsonSchema = json_decode((string)json_encode(['type' => 'object', 'required' => $schema['required'], 'properties' => $schema['properties']]), false);

		$row = [
			'accountRef' => 'account-1',
			'organisation' => 'venray',
			'ruleKey' => 'message.created',
			'appId' => 'dossiq',
			'channel' => 'messageBox',
			'status' => 'sent',
			'attempts' => 0,
			'lastAttemptAt' => '2026-09-29T10:00:00+00:00',
			'externalMessageId' => 'b1e2c3d4-0000-4000-8000-000000000001',
			'recordLink' => ['app' => 'dossiq', 'collection' => 'berichten', 'id' => 'bericht-1'],
		];
		foreach (['sent', 'failed', 'delivered', 'read', 'simulated'] as $status) {
			$result = (new Validator())->validate(json_decode((string)json_encode(['status' => $status] + $row), false), $jsonSchema);
			$this->assertTrue($result->isValid(), "status {$status} fits the schema");
		}

		$refused = ['status' => 'failed', 'refusalCode' => 'not_installed'] + $row;
		unset($refused['externalMessageId']);
		$result = (new Validator())->validate(json_decode((string)json_encode($refused), false), $jsonSchema);
		$this->assertTrue($result->isValid(), 'a refusal fits the schema');

		$result = (new Validator())->validate(json_decode((string)json_encode(['channel' => 'postcard'] + $row), false), $jsonSchema);
		$this->assertFalse($result->isValid(), 'the channel enum still refuses an unknown channel');

		foreach (array_keys($schema['properties']) as $property) {
			$this->assertDoesNotMatchRegularExpression('/recipient|bsn|identity/i', $property, 'no property can carry the recipient');
		}

	}//end testTheMessageBoxRowsFitThePortalNotificationSchema()

	/**
	 * site-page-seo-history-and-media T06 (REQ-SPH-004): a media item names its
	 * portal, kind and status, validated with the real schema fragment. The
	 * alternative-text rule for an image is portaliq's own
	 * (MediaRulesTest): OpenRegister keeps no conditional schema rule.
	 *
	 * @return void
	 */
	public function testAMediaItemNamesItsPortalKindAndStatus(): void {
		$schema = self::$register['components']['schemas']['media'];
		// 0.282.0 (media 0.3.0): a media item's `description`, where the item comes from (example-site-media). Additive.
		$this->assertSame(expected: '0.3.0', actual: $schema['version']);
		$this->assertContains('media', self::$register['components']['registers']['portaliq']['schemas']);
		$jsonSchema = json_decode((string)json_encode(['type' => 'object', 'required' => $schema['required'], 'properties' => $schema['properties']]), false);

		$valid = static fn (array $item): bool => (new Validator())->validate(json_decode((string)json_encode($item), false), $jsonSchema)->isValid();

		$this->assertTrue($valid(['portal' => 'gemeente', 'title' => 'Stadhuis', 'kind' => 'image', 'status' => 'published', 'alt' => 'Het stadhuis aan de Markt']));
		$this->assertTrue($valid(['portal' => 'gemeente', 'title' => 'Reglement', 'kind' => 'file', 'status' => 'draft']));
		$this->assertFalse($valid(['portal' => 'gemeente', 'title' => 'X', 'kind' => 'video', 'status' => 'draft']), 'the kind is image or file');
		$this->assertFalse($valid(['title' => 'X', 'kind' => 'file', 'status' => 'draft']), 'an item belongs to a portal');
		$this->assertArrayNotHasKey('if', $schema, 'OpenRegister would drop a conditional rule on import');

		$groups = array_map(static fn ($rule) => is_array($rule) ? ($rule['group'] ?? null) : $rule, $schema['authorization']['read']);
		$this->assertNotContains('public', $groups, 'the public reach an item through the content API, never through OpenRegister');
	}//end testAMediaItemNamesItsPortalKindAndStatus()


	/**
	 * operate-maintenance-notice T01 (REQ-OMN-001, REQ-OMN-003): a notice has
	 * a required end, a level, the surfaces it shows on and a status,
	 * validated with the real schema fragment. The public never read it
	 * through OpenRegister: only the active notices reach them, from
	 * portaliq's own endpoints.
	 *
	 * @return void
	 */
	public function testANoticeNeedsAnEndAndNamesWhereItShows(): void {
		$schema = self::$register['components']['schemas']['portalNotice'];
		$this->assertSame('0.1.0', $schema['version']);
		$this->assertContains('portalNotice', self::$register['components']['registers']['portaliq']['schemas']);
		$jsonSchema = json_decode((string)json_encode(['type' => 'object', 'required' => $schema['required'], 'properties' => $schema['properties']]), false);

		$valid = static fn (array $notice): bool => (new Validator())->validate(json_decode((string)json_encode($notice), false), $jsonSchema)->isValid();
		$notice = [
			'portal'   => 'gemeente',
			'message'  => 'Saturday from 22:00 to 02:00 you cannot submit requests.',
			'level'    => 'warning',
			'startsAt' => '2026-10-03T10:00:00+02:00',
			'endsAt'   => '2026-10-04T02:00:00+02:00',
			'surfaces' => ['site', 'portal'],
			'status'   => 'published',
		];

		$this->assertTrue($valid($notice));
		$this->assertTrue($valid($notice + ['linkLabel' => 'Meer over het onderhoud', 'linkUrl' => 'https://www.example.nl/onderhoud']));
		$this->assertFalse($valid(array_diff_key($notice, ['endsAt' => true])), 'no notice without an end');
		$this->assertFalse($valid(['surfaces' => ['intranet']] + $notice), 'a notice shows on the site or the portal');
		$this->assertFalse($valid(['surfaces' => []] + $notice), 'a notice shows somewhere');
		$this->assertFalse($valid(['level' => 'critical'] + $notice), 'information or a warning');
		$this->assertFalse($valid(['message' => str_repeat('x', 281)] + $notice), 'at most 280 characters');
		$this->assertFalse($valid(['linkUrl' => 'http://www.example.nl'] + $notice), 'only an https link');

		$groups = array_map(static fn ($rule) => is_array($rule) ? ($rule['group'] ?? null) : $rule, $schema['authorization']['read']);
		$this->assertNotContains('public', $groups, 'the public reach only the active notices, through portaliq');
	}//end testANoticeNeedsAnEndAndNamesWhereItShows()

	/**
	 * portal-theme-blocks-and-contributed-pages REQ-PTB-004: the portal
	 * declares its header shape and register destination, validated with the
	 * real schema fragment. An undeclared field would be accepted, echoed and
	 * not stored (045b168), so each one is a schema property.
	 *
	 * @return void
	 */
	public function testThePortalDeclaresItsHeaderShapeAndRegisterPage(): void {
		$schema = self::$register['components']['schemas']['portal'];
		$valid  = $this->portalValidator(schema: $schema);

		$this->assertTrue($valid(['title' => 'Docs', 'slug' => 'docs', 'headerVariant' => 'single', 'authentication' => ['modes' => ['digid'], 'register' => '/registreren', 'registerLabel' => 'Account maken']]));
		$this->assertFalse($valid(['title' => 'Docs', 'slug' => 'docs', 'headerVariant' => 'triple']), 'the header shape is double or single');
		$this->assertNotEmpty($schema['properties']['headerVariant']['description']);
		$this->assertNotEmpty($schema['properties']['authentication']['properties']['register']['description']);
	}//end testThePortalDeclaresItsHeaderShapeAndRegisterPage()

	/**
	 * portal-theme-blocks-and-contributed-pages REQ-PTB-005: the footer the
	 * content API projects is a schema property, validated with the real
	 * fragment.
	 *
	 * @return void
	 */
	public function testThePortalDeclaresItsFooter(): void {
		$schema = self::$register['components']['schemas']['portal'];
		$valid  = $this->portalValidator(schema: $schema);

		$this->assertTrue($valid(['title' => 'Docs', 'footer' => [
			'description' => 'Eén loket',
			'colophon'    => 'Gemeente Voorbeeld',
			'socials'     => [['label' => 'Mastodon', 'href' => 'https://social.example', 'icon' => 'mastodon']],
			'legalLinks'  => [['label' => 'Privacy', 'href' => '/privacy']],
			'badges'      => [['label' => 'ISO 27001', 'href' => 'https://cert.example']],
		]]));
		$this->assertFalse($valid(['title' => 'Docs', 'footer' => ['socials' => 'https://social.example']]), 'socials is a list');
		$this->assertTrue($valid(['title' => 'Docs', 'footer' => ['ground' => 'light', 'brandColumn' => false]]));
		$this->assertFalse($valid(['title' => 'Docs', 'footer' => ['ground' => 'dark']]), 'ground is brand or light');
		// 0.219.0 (portal 0.102.0): `footer.layout`, a footer drawn as one light row (board conduction/PtFooter). Additive.
		$this->assertTrue($valid(['title' => 'Docs', 'footer' => ['layout' => 'bar']]));
		$this->assertFalse($valid(['title' => 'Docs', 'footer' => ['layout' => 'stack']]), 'layout is columns or bar');
		$this->assertSame(['description', 'ground', 'brandColumn', 'layout', 'colophon', 'socials', 'legalLinks', 'badges', 'cta', 'contact', 'translations'], array_keys($schema['properties']['footer']['properties']));
	}//end testThePortalDeclaresItsFooter()

	/**
	 * site-chrome-follows-the-design: the keys the learniq lane writes for a
	 * school portal validate against the real portal schema, and a wrong
	 * shape does not.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/site-chrome/spec.md#requirement-the-header-must-carry-the-search-box-and-one-way-to-the-own-area
	 */
	public function testThePortalDeclaresItsChrome(): void {
		$schema = self::$register['components']['schemas']['portal'];
		$valid  = $this->portalValidator(schema: $schema);

		$this->assertTrue($valid([
			'title'          => 'Mijn Wilgenboom',
			'headerSearch'   => ['label' => 'Zoeken op de website', 'route' => '/zoeken'],
			'accountLabel'   => 'Mijn Wilgenboom',
			'footer'         => [
				'cta'     => ['label' => 'Contact en schooltijden', 'href' => '/contact'],
				'contact' => ['title' => 'Contact', 'lines' => [['text' => 'Wilgenlaan 12, Zuiddrecht'], ['text' => 'E-mail', 'href' => 'mailto:info@example.org']]],
			],
			'authentication' => [
				'modes'      => ['public', 'digid'],
				'modeLabels' => ['digid' => ['title' => 'Ouder of verzorger', 'text' => 'Met de DigiD-app', 'button' => 'Inloggen met DigiD']],
				'signInPage' => ['title' => 'Inloggen bij Mijn Wilgenboom', 'notice' => ['text' => 'Logt u voor het eerst in?'], 'panel' => ['title' => 'Alles over school', 'items' => [['title' => 'Afwezig melden']]]],
			],
		]));
		$this->assertFalse($valid(['title' => 'X', 'headerSearch' => 'ja']), 'the search box is an object');
		$this->assertFalse($valid(['title' => 'X', 'footer' => ['contact' => ['lines' => 'Wilgenlaan 12']]]), 'contact lines are a list');
		// site-breadcrumb-follows-the-school-boards: the words of the last crumb.
		$this->assertTrue($valid(['title' => 'X', 'breadcrumb' => 'page']));
		$this->assertFalse($valid(['title' => 'X', 'breadcrumb' => 'title']), 'menu or page only');
	}//end testThePortalDeclaresItsChrome()

	/**
	 * portal-theme-blocks-and-contributed-pages REQ-PTB-009: a portal fills
	 * regions and a page empties them, validated with the real fragments.
	 *
	 * @return void
	 */
	public function testThePortalFillsRegionsAndAPageEmptiesThem(): void {
		$portal = self::$register['components']['schemas']['portal'];
		$valid  = $this->portalValidator(schema: $portal);

		$this->assertTrue($valid(['title' => 'Docs', 'regions' => ['hero' => [['widgetKey' => 'hero', 'props' => ['title' => 'Welkom']]], 'footer' => []]]));
		$this->assertFalse($valid(['title' => 'Docs', 'regions' => ['hero' => [['props' => ['title' => 'Welkom']]]]]), 'a region widget names its widget key');
		$this->assertSame(['header', 'hero', 'main', 'aside', 'footer'], array_keys($portal['properties']['regions']['properties']));

		$page = self::$register['components']['schemas']['page'];
		foreach (['body', 'draftBody'] as $body) {
			$fragment = json_decode((string)json_encode($page['properties'][$body]), false);
			$check    = static fn (array $value): bool => (new Validator())->validate(json_decode((string)json_encode($value), false), $fragment)->isValid();
			$this->assertTrue($check(['type' => 'grid', 'widgets' => [], 'clearedRegions' => ['hero', 'aside']]), $body);
			$this->assertFalse($check(['type' => 'grid', 'widgets' => [], 'clearedRegions' => ['sidebar']]), $body.' clears known regions only');
		}
	}//end testThePortalFillsRegionsAndAPageEmptiesThem()

	/**
	 * identity-registered-details T06: a portal names the two form bindings of
	 * its "My details" section, validated with the real fragment.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/registered-details/spec.md#requirement-a-resident-can-ask-for-a-correction-req-ird-004
	 */
	public function testThePortalNamesTheFormsOfMyDetails(): void {
		$schema = self::$register['components']['schemas']['portal'];
		$valid  = $this->portalValidator(schema: $schema);

		$this->assertTrue($valid(['title' => 'Mijn gemeente', 'registeredDetails' => [
			'correctionFormBinding'           => 'binding-correction',
			'addressInvestigationFormBinding' => 'binding-address',
		]]));
		$this->assertTrue($valid(['title' => 'Mijn gemeente', 'registeredDetails' => ['correctionFormBinding' => 'binding-correction']]), 'each link is optional');
		$this->assertFalse($valid(['title' => 'Mijn gemeente', 'registeredDetails' => ['correctionFormBinding' => ['id' => 'x']]]), 'a binding is named by its id');
		$this->assertFalse($valid(['title' => 'Mijn gemeente', 'registeredDetails' => ['brpUrl' => 'https://brp.example']]), 'the portal holds no source of its own');
	}//end testThePortalNamesTheFormsOfMyDetails()

	/**
	 * A validator for portal records against the real schema fragment.
	 *
	 * @param array $schema The portal schema.
	 *
	 * @return \Closure(array): bool
	 */
	private function portalValidator(array $schema): \Closure {
		$jsonSchema = json_decode((string)json_encode(['type' => 'object', 'properties' => $schema['properties']]), false);

		return static fn (array $portal): bool => (new Validator())->validate(json_decode((string)json_encode($portal), false), $jsonSchema)->isValid();
	}//end portalValidator()

	/**
	 * The public surface, pinned BY NAME.
	 *
	 * This is the list that decides what an anonymous visitor can read once
	 * `portal-public-search` ships, so it is asserted per schema rather than
	 * by count — a count passes while the wrong three are public, and the
	 * wrong ones here are sessions and submissions.
	 *
	 * ⚠️ `x-openregister.publicRead` / `publicWrite` USED TO SIT ON THESE
	 * SCHEMAS AND WERE NEVER A THING. Not an unenforced flag — not part of
	 * OpenRegister's schema contract at all: zero consumers in its lib, its
	 * JS, its migrations, or as a property on the Schema entity. They came in
	 * with the app scaffold (`nextcloud-app-template`, which ships them and no
	 * `authorization` block) and were removed here. Public access is granted
	 * ONLY by OR's special `public` group in a read rule.
	 *
	 * @return void
	 */
	/**
	 * consume-or-audit-trail-proof-records T04: the portal keeps no proof
	 * record schema of its own, and no demo row names one.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/archive/2026-09-30-consume-or-audit-trail-proof-records/tasks.md#T04
	 */
	public function testNoProofRecordSchemaIsLeft(): void {
		$this->assertArrayNotHasKey('portalAuditEntry', self::$register['components']['schemas']);
		$this->assertNotContains('portalAuditEntry', self::$register['components']['registers']['portaliq']['schemas']);
		$mock = (string)file_get_contents(__DIR__ . '/../../../lib/Settings/portaliq_mock_register.json');
		$this->assertStringNotContainsString('portalAuditEntry', $mock);
		$seed = (string)file_get_contents(__DIR__ . '/../../e2e/ci-seed.sh');
		$this->assertStringNotContainsString('portalAuditEntry', $seed);
	}//end testNoProofRecordSchemaIsLeft()

	/**
	 * consume-or-audit-trail-proof-records T04: nothing in lib/ names the
	 * retired schema but the repair step that moves its records.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/archive/2026-09-30-consume-or-audit-trail-proof-records/tasks.md#T04
	 */
	public function testNothingInLibNamesTheOldProofRecordButTheMove(): void {
		$lib = realpath(__DIR__ . '/../../../lib');
		$naming = [];
		$files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($lib, \FilesystemIterator::SKIP_DOTS));
		foreach ($files as $file) {
			if (str_contains((string)file_get_contents($file->getPathname()), 'portalAuditEntry') === true) {
				$naming[] = substr($file->getPathname(), strlen($lib) + 1);
			}
		}

		sort($naming);
		$this->assertSame(['Repair/MovePortalAuditEntries.php'], $naming);
	}//end testNothingInLibNamesTheOldProofRecordButTheMove()

	/**
	 * own-contacts T02: a contact row is written by the contact routes only.
	 * No portal page declares a create or update action on `portalContact`,
	 * because a generic action would let a resident set `approved` on their
	 * own row and skip the other side's approval (REQ-ROC-002).
	 *
	 * @return void
	 *
	 * @spec openspec/changes/archive/2026-11-25-own-contacts-and-invitations/tasks.md#t02
	 */
	public function testNoPortalPageDeclaresAContactWrite(): void {
		$pages = array_filter(
			(array)self::$register['components']['objects'],
			static fn (array $object): bool => (($object['@self']['schema'] ?? '') === 'portalPage')
		);
		$this->assertNotSame([], $pages, 'control: the seed pages are read');

		foreach ($pages as $page) {
			foreach ((array)($page['actions'] ?? []) as $action) {
				$this->assertNotSame('portalContact', $action['schema'] ?? '', 'a contact row is written by the contact routes only');
			}
		}

		$this->assertSame(['portaliq-medewerkers'], self::$register['components']['schemas']['portalContact']['authorization']['read']);
	}//end testNoPortalPageDeclaresAContactWrite()

	public function testExactlyThreeSchemasAreReadableByAnonymousVisitors(): void {
		$schemas = self::$register['components']['schemas'];

		$public = [];
		foreach ($schemas as $name => $schema) {
			foreach (($schema['authorization']['read'] ?? []) as $rule) {
				$group = is_array($rule) ? ($rule['group'] ?? null) : $rule;
				if ($group === 'public') {
					$public[] = $name;
				}
			}
		}

		sort($public);
		$this->assertSame(
			['glossaryTerm', 'menu', 'page'],
			$public,
			'the anonymous-readable set changed — this is the portal public surface'
		);
	}//end testExactlyThreeSchemasAreReadableByAnonymousVisitors()


	/**
	 * Every schema declares its authorization; none relies on the default.
	 *
	 * OpenRegister's absent-authorization default is fail-OPEN today
	 * (`rbac-default-authenticated` changes that). Until it does, a schema
	 * that declares nothing is readable — so "we did not say" must not be a
	 * state any portaliq schema is in, whichever way the default lands.
	 *
	 * @return void
	 */
	public function testNoSchemaFallsThroughToTheRbacDefault(): void {
		$unmarked = [];
		foreach (self::$register['components']['schemas'] as $name => $schema) {
			if (empty($schema['authorization']['read'] ?? []) === true) {
				$unmarked[] = $name;
			}
		}

		$this->assertSame([], $unmarked, 'these schemas would inherit whatever the default happens to be');
	}//end testNoSchemaFallsThroughToTheRbacDefault()


	/**
	 * The portal record is NOT anonymously readable, and that is deliberate.
	 *
	 * `portal` carries `domains[].verificationToken` — the DNS proof-of-control
	 * nonce — and `authentication.oidc` provider configuration. A blanket
	 * public read would hand any anonymous caller another tenant's
	 * verification token, which is the whole of what stops a tenant claiming a
	 * domain it does not own.
	 *
	 * The portal's PUBLIC face is a curated projection served by the content
	 * API (title, slug, theme, logo, locales, authentication.modes) — chosen
	 * fields, not the row.
	 *
	 * @return void
	 */
	public function testThePortalRecordIsNotAnonymouslyReadable(): void {
		$portal = self::$register['components']['schemas']['portal'];

		$groups = array_map(
			static fn ($rule) => is_array($rule) ? ($rule['group'] ?? null) : $rule,
			$portal['authorization']['read']
		);

		$this->assertNotContains('public', $groups);
		$this->assertNotContains('authenticated', $groups);
		$this->assertContains('portaliq-medewerkers', $groups);

		// The fields that make this decision non-negotiable. If either is ever
		// removed from the schema, revisit the rule rather than the test.
		$this->assertArrayHasKey('verificationToken', $portal['properties']['domains']['items']['properties']);
		$this->assertArrayHasKey('oidc', $portal['properties']['authentication']['properties']);
	}//end testThePortalRecordIsNotAnonymouslyReadable()


	/**
	 * A published page is anonymously readable; a draft is not.
	 *
	 * Expressed as a MATCH inside the rule rather than left to the reader,
	 * mirroring how opencatalogi gates `publication` on `publicationDate`. RBAC
	 * then answers both questions at once — may this caller read it, and is it
	 * ready to be seen — instead of relying on every call site to remember the
	 * second.
	 *
	 * @return void
	 */
	public function testPageIsPublicOnlyWhilePublished(): void {
		$read = self::$register['components']['schemas']['page']['authorization']['read'];

		$publicRule = null;
		foreach ($read as $rule) {
			if (is_array($rule) === true && ($rule['group'] ?? null) === 'public') {
				$publicRule = $rule;
			}
		}

		$this->assertNotNull($publicRule, 'page must carry a public read rule');
		$this->assertSame(['status' => 'published'], $publicRule['match'] ?? null);
		$this->assertNotContains('authenticated', $read, 'a signed-in account outside the staff must not read drafts');
		$this->assertContains('portaliq-medewerkers', $read, 'staff still read drafts; the editor groups are added by PageEditorService');
	}//end testPageIsPublicOnlyWhilePublished()

	// The read-only dialect on portalMessage, and the derived catalog it yields,
	// is asserted in PortaliqMcpSurfaceTest. The shape that once kept
	// portalMessage from importing (no `enabled` gate, verbs outside `tools`)
	// is guarded by RegisterMcpAnnotationTest.

	/**
	 * portaliq-mcp-adoption T03: `portalAccount` (raw IdP claims),
	 * `portalSession` (live session/credential metadata) and `exampleDocument`
	 * (template scaffold, not a domain noun) MUST NOT carry `x-openregister-mcp`
	 * — for read verbs as well as write verbs, so no derived tool can ever
	 * return an IdP claims blob or a session `jti`.
	 *
	 * @return void
	 */
	public function testIdentityAndSessionSchemasCarryNoMcpDialect(): void {
		$schemas = self::$register['components']['schemas'];

		foreach (['portalAccount', 'portalSession', 'exampleDocument'] as $slug) {
			$this->assertArrayNotHasKey(
				'x-openregister-mcp',
				$schemas[$slug],
				"{$slug} must never declare x-openregister-mcp (Risk 1, portaliq-mcp-adoption)"
			);
		}

	}//end testIdentityAndSessionSchemasCarryNoMcpDialect()

	/**
	 * Security review M4: the invitation fields are readable only by
	 * administrators, through OpenRegister's property authorization. An
	 * ordinary staff member (the schema's staff-group read) gets the account
	 * without them.
	 *
	 * @return void
	 */
	public function testTheInvitationFieldsAreReadableByAdministratorsOnly(): void {
		$account = self::$register['components']['schemas']['portalAccount'];
		$this->assertSame(['portaliq-medewerkers'], $account['authorization']['read'], 'The object read the property rule narrows.');
		foreach (['claimTokenHash', 'claimCodeHash', 'claimExpiresAt', 'claimAttempts', 'claimAttemptsSince'] as $field) {
			$this->assertSame(['read' => ['admin'], 'update' => ['admin']], $account['properties'][$field]['authorization'] ?? null, $field);
		}

	}//end testTheInvitationFieldsAreReadableByAdministratorsOnly()

	/**
	 * search-assistant-from-public-content: the assistant is off unless the
	 * portal says so, and the traffic event it counts is a known one.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/archive/2026-11-29-search-assistant-from-public-content/tasks.md#t02
	 */
	public function testThePortalDeclaresTheAssistantOffByDefault(): void {
		$assistant = self::$register['components']['schemas']['portal']['properties']['assistant'];

		$this->assertSame('object', $assistant['type']);
		$this->assertFalse($assistant['properties']['enabled']['default']);
		$this->assertSame('array', $assistant['properties']['excludedRoutes']['type']);
		$events = self::$register['components']['schemas']['portal']['properties']['traffic']['properties']['events']['items']['enum'] ?? [];
		$this->assertContains('assistant_asked', $events);

	}//end testThePortalDeclaresTheAssistantOffByDefault()

	/**
	 * portal-traffic-zero-result-searches: the daily record names the terms
	 * that found nothing and the searches whose count is unknown.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-traffic-reporting/spec.md#requirement-the-roll-up-counts-searches-that-found-nothing-req-pzr-001
	 */
	public function testTheDailyRecordDeclaresZeroResultSearches(): void {
		$daily = self::$register['components']['schemas']['portalTrafficDaily']['properties'];

		$this->assertSame('array', $daily['zeroResultSearches']['type']);
		$this->assertSame('string', $daily['zeroResultSearches']['items']['properties']['term']['type']);
		$this->assertSame('integer', $daily['zeroResultSearches']['items']['properties']['count']['type']);
		$this->assertSame('integer', $daily['searchesWithoutCount']['type']);

	}//end testTheDailyRecordDeclaresZeroResultSearches()
	/**
	 * site-accessibility-statement REQ-SAS-001 and REQ-SAS-003: the run and
	 * the portal's audit settings are declared.
	 *
	 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-product-measures-its-own-pages-on-this-instance-req-sas-001
	 */
	public function testTheMeasurementSchemaIsDeclared(): void {
		$schemas = self::$register['components']['schemas'];
		$this->assertContains('accessibilityMeasurement', self::$register['components']['registers']['portaliq']['schemas']);
		$measurement = $schemas['accessibilityMeasurement'];
		$this->assertSame(['admin'], $measurement['authorization']['read']);
		foreach (['portal', 'measuredAt', 'measuredBy', 'axeVersion', 'tags', 'pages'] as $key) {
			$this->assertContains($key, $measurement['required']);
		}

		$page = $measurement['properties']['pages']['items'];
		$this->assertSame(['url', 'measured'], $page['required']);
		$this->assertSame(['minor', 'moderate', 'serious', 'critical'], $page['properties']['violations']['items']['properties']['impact']['enum']);

		$portal = $schemas['portal']['properties'];
		$this->assertSame(['A', 'B', 'C', 'D'], $portal['accessibilityAudit']['properties']['result']['enum']);
		$this->assertSame('string', $portal['accessibilityRegisterUrl']['type']);
		$this->assertSame('array', $portal['accessibilityPages']['type']);

	}//end testTheMeasurementSchemaIsDeclared()
	/**
	 * A portal declares its favicon and hero image as media references, and a logo may be one.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-portals-favicon-logo-and-hero-image-come-from-the-media-library-req-pia-001
	 */
	public function testThePortalDeclaresFaviconAndHeroImage(): void {
		$properties = self::$register['components']['schemas']['portal']['properties'];

		foreach (['favicon', 'heroImage', 'logo'] as $field) {
			$this->assertSame(expected: 'string', actual: $properties[$field]['type'], message: $field);
			$this->assertStringContainsString(needle: 'media:<id>', haystack: $properties[$field]['description'], message: $field);
			$this->assertStringStartsWith(prefix: 'media:', string: $properties[$field]['example'], message: $field);
		}

		$this->assertStringContainsString(needle: 'PNG, SVG or ICO', haystack: $properties['favicon']['description']);
		$this->assertNotContains(needle: 'favicon', haystack: (self::$register['components']['schemas']['portal']['required'] ?? []));
		$this->assertNotContains(needle: 'heroImage', haystack: (self::$register['components']['schemas']['portal']['required'] ?? []));
	}//end testThePortalDeclaresFaviconAndHeroImage()

	/**
	 * REQ-PIA-003: the portal names its organisation type by a TOOI concept uri,
	 * with the label stored beside it, and neither is required.
	 *
	 * @return void
	 */
	public function testThePortalDeclaresItsOrganisationType(): void {
		$portal = self::$register['components']['schemas']['portal'];

		$this->assertSame(expected: 'string', actual: $portal['properties']['organisationType']['type']);
		$this->assertSame(expected: 'uri', actual: $portal['properties']['organisationType']['format']);
		$this->assertStringContainsString(needle: 'TOOI', haystack: $portal['properties']['organisationType']['description']);
		$this->assertSame(expected: 'string', actual: $portal['properties']['organisationTypeLabel']['type']);
		$this->assertNotContains(needle: 'organisationType', haystack: ($portal['required'] ?? []));
		$this->assertNotContains(needle: 'organisationTypeLabel', haystack: ($portal['required'] ?? []));
	}//end testThePortalDeclaresItsOrganisationType()

	/**
	 * Every `pattern` in the register compiles the way OpenRegister's validator
	 * (opis/json-schema) compiles it: as a PCRE regex with the u flag, without \Z.
	 * One pattern that does not refuses every write to its schema (0.210.0 spelled
	 * a range as \u0000-\u001f, and no portal could be written until 0.211.0).
	 *
	 * @return void
	 */
	public function testEveryPatternIsARegexOpenRegisterAccepts(): void {
		$bad = [];
		$walk = function (mixed $node, string $path) use (&$walk, &$bad): void {
			if (is_array($node) === false) {
				return;
			}

			foreach ($node as $key => $value) {
				if ($key === 'pattern' && is_string($value) === true
					&& (str_contains($value, '\\Z') === true || @preg_match("\x07{$value}\x07u", '') === false)
				) {
					$bad[] = $path . '/pattern: ' . $value;
				}

				$walk($value, $path . '/' . $key);
			}
		};
		$walk(self::$register, '');

		$this->assertSame(expected: [], actual: $bad);
	}//end testEveryPatternIsARegexOpenRegisterAccepts()
}//end class
