<?php
// SPDX-License-Identifier: EUPL-1.2

declare(strict_types=1);

// Every unversioned API route is also served under /api/v1/; see ApiPathAliases.
return \OCA\Portaliq\Middleware\Support\ApiPathAliases::withVersionedAliases([
    'routes' => [
        // The OpenAPI document of portaliq's own API, public, served under /api/v1/ too.
        ['name' => 'openApi#show', 'url' => '/api/openapi.json', 'verb' => 'GET'],
        // Dashboard + Settings.
        // First-time setup wizard (ADR-042) - the standard CnSetupWizard contract.
        ['name' => 'setup#status',    'url' => '/api/setup/status',            'verb' => 'GET'],
        ['name' => 'setup#runAction', 'url' => '/api/setup/action/{actionId}', 'verb' => 'POST', 'requirements' => ['actionId' => '[a-z0-9\\-]+']],
        ['name' => 'setup#saveConfig', 'url' => '/api/setup/config',           'verb' => 'POST'],
        // Load a portal's shipped site definition again (example-site-reload).
        ['name' => 'siteReload#reload', 'url' => '/api/sites/{portal}/reload',  'verb' => 'POST', 'requirements' => ['portal' => '[a-z0-9\\-]+']],
        ['name' => 'dashboard#page', 'url' => '/', 'verb' => 'GET'],
        ['name' => 'settings#index', 'url' => '/api/settings', 'verb' => 'GET'],
        ['name' => 'settings#create', 'url' => '/api/settings', 'verb' => 'POST'],
        // Canonical settings write per OpenRegister's AppHost dialect
        // (Routes::standard()): PUT is the write, POST above is the legacy
        // alias. Portaliq does not call Routes::standard(), so this entry has
        // to be declared locally — without it PUT /api/settings answers 405.
        ['name' => 'settings#update', 'url' => '/api/settings', 'verb' => 'PUT'],
        ['name' => 'settings#load',  'url' => '/api/settings/load', 'verb' => 'POST'],
        // Which remote instances a site form may post to, server side (REQ-LFE-004). Admin-only.
        ['name' => 'remoteFormDestinations#index', 'url' => '/api/settings/remote-form-destinations', 'verb' => 'GET'],
        ['name' => 'remoteFormDestinations#update', 'url' => '/api/settings/remote-form-destinations', 'verb' => 'PUT'],
        // Which groups may do which action (operate-roles-for-content-and-actions). Admin-only.
        ['name' => 'actionSettings#index', 'url' => '/api/settings/actions', 'verb' => 'GET'],
        ['name' => 'actionSettings#update', 'url' => '/api/settings/actions', 'verb' => 'PUT'],
        ['name' => 'actionSettings#byGroup', 'url' => '/api/settings/action-groups', 'verb' => 'GET'],

        // Generic per-user preferences (used by shared nextcloud-vue widgets, e.g. CnSupportDialog).
        ['name' => 'preferences#getPreference', 'url' => '/api/preferences/{key}', 'verb' => 'GET'],
        ['name' => 'preferences#setPreference', 'url' => '/api/preferences/{key}', 'verb' => 'PUT'],

        // Store plane (ADR-080, ADR-114 Decision 4): the engine's two store
        // routes, verbatim from OpenRegister's AppHost\Routes::standard()
        // table, which Portaliq does not call (see settings#update above).
        // The names resolve to Controller\StoreController, a class this app
        // does NOT ship — AppInfo\StorePlaneRegistrar aliases that name at
        // OpenRegister's GenericStoreController, and the auth posture lives
        // there (search: signed-in; install: the manifest's installAuth,
        // admin by default). ACCEPTED, NOT CHOSEN: search is reachable by any
        // signed-in user — one tier below the rest of this app's admin-only
        // /api/ — because the catalogue is publisher-side public and the
        // engine has no searchAuth key to narrow it (review of #500; raise it
        // with OpenRegister's apphost-store-plane spec if Portaliq ever wants
        // an admin-only catalogue). Without these entries the manifest's
        // `type: "store"` page called /api/store/items and the SPA catch-all
        // below answered it with HTML 200 ("The store registry did not
        // answer", WOO-559).
        ['name' => 'store#search', 'url' => '/api/store/items', 'verb' => 'GET'],
        [
            'name' => 'store#install',
            'url' => '/api/store/items/{slug}/install',
            'verb' => 'POST',
            'requirements' => ['slug' => '[a-z0-9][a-z0-9-]*[a-z0-9]'],
        ],
        // Invitations into the portal (portal-identity-and-the-organisations-cases).
        // Staff acts behind the same `portal.provision` action.
        ['name' => 'portalAccountAdmin#invite', 'url' => '/api/invitations', 'verb' => 'POST'],
        ['name' => 'portalAccountAdmin#invitations', 'url' => '/api/invitations', 'verb' => 'GET'],
        ['name' => 'portalAccountAdmin#revokeInvitation', 'url' => '/api/invitations/{id}/revoke', 'verb' => 'POST'],
        ['name' => 'portalAccountAdmin#resendInvitation', 'url' => '/api/invitations/{id}/resend', 'verb' => 'POST'],

        // The owner's side of an access request (identity-access-requests):
        // staff holding `portal.answer-access-request` list, grant and refuse.
        ['name' => 'accessRequestAdmin#index', 'url' => '/api/access-requests', 'verb' => 'GET'],
        // Which form a form binding resolves to today, for the admin's Form
        // bindings page (portal-intake-form-as-an-object T03). Admin-only.
        // The mail templates screen: kinds, preview, test mail, resend
        // (mail-templates-admin-screen T04). Admin-only.
        ['name' => 'mailTemplateAdmin#kinds', 'url' => '/api/mail-templates', 'verb' => 'GET'],
        ['name' => 'mailTemplateRows#index', 'url' => '/api/mail-templates/rows', 'verb' => 'GET'],
        ['name' => 'mailTemplateAdmin#preview', 'url' => '/api/mail-templates/preview', 'verb' => 'POST'],
        ['name' => 'mailTemplateAdmin#test', 'url' => '/api/mail-templates/test', 'verb' => 'POST'],
        ['name' => 'mailTemplateAdmin#resend', 'url' => '/api/mail-log/{id}/resend', 'verb' => 'POST'],
        ['name' => 'formBindingAdmin#preview', 'url' => '/api/form-bindings/preview', 'verb' => 'POST'],
        ['name' => 'formBindingAdmin#embedSnippet', 'url' => '/api/form-bindings/embed-snippet', 'verb' => 'POST'],
        ['name' => 'formBindingCounter#show', 'url' => '/api/form-bindings/{id}/counter', 'verb' => 'GET'],
        // A portal's "Case types" page: which case types residents see
        // (operate-show-per-case-type). Admin-only.
        ['name' => 'portalCaseTypes#index', 'url' => '/api/portals/{slug}/case-types', 'verb' => 'GET'],
        ['name' => 'portalCaseTypes#update', 'url' => '/api/portals/{slug}/case-types', 'verb' => 'PUT'],
        ['name' => 'portalCaseTypes#updateColumns', 'url' => '/api/portals/{slug}/case-types/{typeId}/columns', 'verb' => 'PUT'],
        // Which contributed pages a portal's menu shows, per audience, and in
        // which order (operate-pages-per-portal-and-client REQ-PGC-003).
        ['name' => 'portalNavigation#index', 'url' => '/api/portals/{slug}/navigation', 'verb' => 'GET'],
        ['name' => 'portalNavigation#update', 'url' => '/api/portals/{slug}/navigation', 'verb' => 'PUT'],
        // A portal's house style, picked from the theme app's catalogue with a
        // contrast verdict per set (nldesign-theme-integration). Admin-only.
        ['name' => 'portalTheme#index', 'url' => '/api/portals/{slug}/theme', 'verb' => 'GET'],
        ['name' => 'portalTheme#update', 'url' => '/api/portals/{slug}/theme', 'verb' => 'PUT'],
        // Every portal with its theme and contrast, for the Themes page (themes-contrast-column). Admin only.
        ['name' => 'themeOverview#portals', 'url' => '/api/themes/portals', 'verb' => 'GET'],
        // The Portals admin list for a non-administrator (operate-portals-per-organisation T12).
        ['name' => 'portalAdminList#index', 'url' => '/api/portal-admin/portals', 'verb' => 'GET'],
        // Whether the portal has a published page at its root, for the "Home
        // page" report on the portal's own page (portaliq-cms). Admin-only: it
        // says whether a DRAFT page sits at a route, which the public content
        // API withholds.
        ['name' => 'portalHomePage#index', 'url' => '/api/portals/{slug}/home-page', 'verb' => 'GET'],
        // How residents sign in to a portal's organisation: per provider the
        // route, and the integriq broker settings (signin-integriq-broker-login
        // T11). Admin-only.
        ['name' => 'portalSignin#index', 'url' => '/api/portals/{slug}/signin', 'verb' => 'GET'],
        ['name' => 'portalSignin#update', 'url' => '/api/portals/{slug}/signin', 'verb' => 'PUT'],
        // How each client organisation of a portal's operator signs in (its
        // identity provider, e-mail domain and since when), read by the
        // client's team page (portaliq#5772). Operator administrators only.
        ['name' => 'clientSignInSettings#index', 'url' => '/api/portals/{slug}/client-signin', 'verb' => 'GET'],
        ['name' => 'clientSignInSettings#update', 'url' => '/api/portals/{slug}/client-signin', 'verb' => 'PUT'],
        // The accessibility measurement and the audit its statement rests on
        // (site-accessibility-statement). Admin, or a group the action matrix
        // names for portal.measure-accessibility.
        ['name' => 'accessibility#index', 'url' => '/api/portals/{slug}/accessibility', 'verb' => 'GET'],
        ['name' => 'accessibility#update', 'url' => '/api/portals/{slug}/accessibility', 'verb' => 'PUT'],
        ['name' => 'accessibility#store', 'url' => '/api/portals/{slug}/accessibility/measurements', 'verb' => 'POST'],
        ['name' => 'accessRequestAdmin#grant', 'url' => '/api/access-requests/{id}/grant', 'verb' => 'POST'],
        ['name' => 'accessRequestAdmin#refuse', 'url' => '/api/access-requests/{id}/refuse', 'verb' => 'POST'],
        // Staff register a failed or pending submission receipt again (submission-row-actions).
        ['name' => 'submissionAdmin#registerAgain', 'url' => '/api/submissions/{id}/register-again', 'verb' => 'POST'],

        // The identity space (portal-identity-space). Staff acts, gated by
        // the ADR-023 action `portal.provision`; a citizen never reaches them.
        ['name' => 'portalAccountAdmin#provision', 'url' => '/api/accounts/provision', 'verb' => 'POST'],
        ['name' => 'nextcloudAccountAdmin#provision', 'url' => '/api/accounts/provision-user', 'verb' => 'POST'],
        ['name' => 'objectAccount#availability', 'url' => '/api/accounts/for-object', 'verb' => 'GET'],
        ['name' => 'objectAccount#create', 'url' => '/api/accounts/for-object', 'verb' => 'POST'],
        ['name' => 'objectAccount#resend', 'url' => '/api/accounts/for-object/resend', 'verb' => 'POST'],
        ['name' => 'portalAccountAdmin#void', 'url' => '/api/accounts/void', 'verb' => 'POST'],
        ['name' => 'portalAccountClose#close', 'url' => '/api/accounts/close', 'verb' => 'POST'],
        ['name' => 'portalAccountAdmin#approve', 'url' => '/api/accounts/{subjectRef}/approve', 'verb' => 'POST'],
        ['name' => 'portalAccountAdmin#refuse', 'url' => '/api/accounts/{subjectRef}/refuse', 'verb' => 'POST'],
        ['name' => 'portalAccountAdmin#signInAddress', 'url' => '/api/accounts/{subjectRef}/sign-in-address', 'verb' => 'POST'],
        // Link a portal account to a contact, or unlink it; each raises an event the contact's app hears.
        ['name' => 'portalAccountContactLink#link', 'url' => '/api/accounts/{subjectRef}/link', 'verb' => 'POST'],
        ['name' => 'portalAccountContactLink#unlink', 'url' => '/api/accounts/{subjectRef}/unlink', 'verb' => 'POST'],
        // The pages hidden for one client account, staff only
        // (operate-pages-per-portal-and-client REQ-PGC-002).
        ['name' => 'portalAccountPages#index', 'url' => '/api/accounts/{subjectRef}/pages', 'verb' => 'GET'],
        ['name' => 'portalAccountPages#update', 'url' => '/api/accounts/{subjectRef}/pages', 'verb' => 'PUT'],

        // Prometheus metrics endpoint.
        ['name' => 'metrics#index', 'url' => '/api/metrics', 'verb' => 'GET'],
        // Health check endpoint.
        ['name' => 'health#index', 'url' => '/api/health', 'verb' => 'GET'],
        // operate-availability-report: a portal's last twelve months, admin-only.
        ['name' => 'availability#index', 'url' => '/api/availability/{portal}', 'verb' => 'GET'],
        ['name' => 'availability#export', 'url' => '/api/availability/{portal}/export', 'verb' => 'GET'],
        // The same download as a POST, for the page's header action (an api-call download).
        ['name' => 'availability#export', 'url' => '/api/availability/{portal}/export', 'verb' => 'POST', 'postfix' => 'download'],
        // Dashboard-figures-across-portals: the dashboard's figures of all portals together, admin-only.
        ['name' => 'portalOverview#traffic', 'url' => '/api/overview/traffic', 'verb' => 'GET'],
        ['name' => 'portalOverview#availability', 'url' => '/api/overview/availability', 'verb' => 'GET'],

        // Headless content API (ADR-086 §1) — the CMS contract. Public and
        // read-only: a Docusaurus build or any third-party front-end reads
        // these with no Nextcloud session, which is what makes the CMS
        // headless rather than a portal with an API attached. Portaliq's own
        // built-in portal reads exactly the same endpoints and gets no
        // privileged path of its own.
        //
        // Registered BEFORE /portal so none of them is swallowed by the SPA
        // catch-all. The page route is a catch-all over the rest of the path,
        // because an in-site route is arbitrary depth ('/beleid/2026/woo').
        ['name' => 'content#site', 'url' => '/api/content/site', 'verb' => 'GET'],
        // The public accessibility statement of every portal (site-accessibility-statement).
        ['name' => 'contentAccessibility#statement', 'url' => '/api/content/accessibility', 'verb' => 'GET'],
        // The public start tiles of every portal (site-nlds-widget-palette D6).
        ['name' => 'contentStartTiles#index', 'url' => '/api/content/start-tiles', 'verb' => 'GET'],
        ['name' => 'content#menus', 'url' => '/api/content/menus', 'verb' => 'GET'],
        ['name' => 'content#pages', 'url' => '/api/content/pages', 'verb' => 'GET'],
        ['name' => 'content#glossary', 'url' => '/api/content/glossary', 'verb' => 'GET'],
        ['name' => 'content#faq', 'url' => '/api/content/faq', 'verb' => 'GET'],
        ['name' => 'content#finder', 'url' => '/api/content/finder', 'verb' => 'GET'],
        // The public search of the serving portal, over OpenRegister's object search (portal-public-search).
        ['name' => 'contentSearch#search', 'url' => '/api/content/search', 'verb' => 'GET'],
        // The contribution bridge (ADR-046 + ADR-086 §1). Anonymous surfaces
        // only; a visitor with a session reads their own aggregate through
        // `/api/contributions`, which is subject-scoped and never cacheable.
        ['name' => 'content#contributions', 'url' => '/api/content/contributions', 'verb' => 'GET'],
        ['name' => 'content#page', 'url' => '/api/content/page', 'verb' => 'GET'],
        // A published media library item of the serving portal
        // (site-page-seo-history-and-media T07); pages refer to it as media:<id>.
        ['name' => 'contentMedia#show', 'url' => '/api/content/media/{id}', 'verb' => 'GET'],
        // The news staff put on this portal's public website (site-school-blocks).
        ['name' => 'contentNews#index', 'url' => '/api/content/news', 'verb' => 'GET'],
        ['name' => 'contentNews#show', 'url' => '/api/content/news/{id}', 'verb' => 'GET'],
        // A portal's public catalogue: its news and every app's public index (portal-public-catalogue).
        ['name' => 'contentCatalogue#index', 'url' => '/api/content/catalogue', 'verb' => 'GET'],
        // The kinds an app's public index declares, for the editor's block forms (editor-blocks-read-public-app-data).
        ['name' => 'contentCatalogue#kinds', 'url' => '/api/content/catalogue/kinds', 'verb' => 'GET'],
        // One item of an app's public index on a page of its own (public-detail-page-for-a-provider-item).
        ['name' => 'contentCatalogue#detail', 'url' => '/api/content/catalogue/detail', 'verb' => 'GET'],
        // What one app answers for a reference and a postcode, without signing in
        // (a-visitor-follows-a-job-by-reference-and-postcode).
        ['name' => 'contentLookup#show', 'url' => '/api/content/lookup', 'verb' => 'GET'],
        [
            'name' => 'content#page',
            'url' => '/api/content/page/{route}',
            'verb' => 'GET',
            'requirements' => ['route' => '.+'],
            'postfix' => 'byroute',
        ],

        // News and newsletter authoring (news-and-newsletter-authoring,
        // findings 9.1/9.2). Staff authoring requires a Nextcloud session
        // (NoAdminRequired, same posture as the CMS admin surface); the
        // guardian-facing feed/read/archive routes are PortalProtected
        // (bearer session, never a client-supplied subject).
        ['name' => 'news#create', 'url' => '/api/news', 'verb' => 'POST'],
        ['name' => 'news#audiences', 'url' => '/api/news/audiences', 'verb' => 'GET'],
        ['name' => 'news#update', 'url' => '/api/news/{id}', 'verb' => 'PUT'],
        ['name' => 'news#publish', 'url' => '/api/news/{id}/publish', 'verb' => 'PUT'],
        ['name' => 'news#unpublish', 'url' => '/api/news/{id}/unpublish', 'verb' => 'PUT'],
        ['name' => 'newsletter#create', 'url' => '/api/newsletters', 'verb' => 'POST'],
        ['name' => 'newsletter#preflight', 'url' => '/api/newsletters/{id}/preflight', 'verb' => 'GET'],
        ['name' => 'newsletter#send', 'url' => '/api/newsletters/{id}/send', 'verb' => 'POST'],
        ['name' => 'newsGuardian#feed', 'url' => '/api/news/feed', 'verb' => 'GET'],
        ['name' => 'newsGuardian#markRead', 'url' => '/api/news/{id}/read', 'verb' => 'POST'],
        ['name' => 'newsGuardian#archive', 'url' => '/api/newsletters/archive', 'verb' => 'GET'],
        // Events and sign-ups (events-and-signups, findings 9.6, 9.8). Staff
        // authoring requires a Nextcloud session; the guardian-facing
        // feed/rsvp/signup routes are PortalProtected (bearer session).
        ['name' => 'event#index', 'url' => '/api/events', 'verb' => 'GET'],
        ['name' => 'event#create', 'url' => '/api/events', 'verb' => 'POST'],
        ['name' => 'event#publish', 'url' => '/api/events/{id}/publish', 'verb' => 'PUT'],
        ['name' => 'eventGuardian#feed', 'url' => '/api/events/feed', 'verb' => 'GET'],
        ['name' => 'eventGuardian#rsvp', 'url' => '/api/events/{id}/rsvp', 'verb' => 'POST'],
        ['name' => 'eventGuardian#signup', 'url' => '/api/events/{id}/signup', 'verb' => 'POST'],
        // Term-long activities (extracurricular-activity-offer). Guardian
        // (portal bearer): feed, sign-up, withdraw. Staff create, open, close,
        // supervisors, roster and attendance live in learniq (decision 286,
        // activity-staff-side-lives-in-learniq); the contribution raise stays
        // here. The literal /feed segment is registered before the {id} routes.
        ['name' => 'activityGuardian#feed', 'url' => '/api/activities/feed', 'verb' => 'GET'],
        // Raise the contribution per confirmed place through shillinq and write
        // each reference into its sign-up (activity-offer-contract-fix).
        ['name' => 'activity#contributions', 'url' => '/api/activities/{id}/contributions', 'verb' => 'POST'],
        ['name' => 'activityGuardian#signup', 'url' => '/api/activities/{id}/signup', 'verb' => 'POST'],
        ['name' => 'activityGuardian#withdraw', 'url' => '/api/activities/{id}/withdraw', 'verb' => 'POST'],
        // Guardian direct messages (guardian-direct-messages, finding 9.3).
        // Guardian routes are PortalProtected (bearer session); staff routes
        // require a Nextcloud session.
        ['name' => 'messageGuardian#createThread', 'url' => '/api/messages/threads', 'verb' => 'POST'],
        ['name' => 'messageGuardian#threads', 'url' => '/api/messages/threads', 'verb' => 'GET'],
        // Who a resident may write to, per record (site-messages-per-record).
        ['name' => 'messageGuardian#contacts', 'url' => '/api/messages/contacts', 'verb' => 'GET'],
        ['name' => 'messageGuardian#messages', 'url' => '/api/messages/threads/{id}/messages', 'verb' => 'GET'],
        ['name' => 'messageGuardian#post', 'url' => '/api/messages/threads/{id}/messages', 'verb' => 'POST'],
        ['name' => 'messageGuardian#markRead', 'url' => '/api/messages/threads/{id}/read', 'verb' => 'POST'],
        ['name' => 'messageStaff#createGroupThread', 'url' => '/api/staff/messages/threads/group', 'verb' => 'POST'],
        ['name' => 'messageStaff#threads', 'url' => '/api/staff/messages/threads', 'verb' => 'GET'],
        ['name' => 'messageStaff#messages', 'url' => '/api/staff/messages/threads/{id}/messages', 'verb' => 'GET'],
        ['name' => 'messageStaff#post', 'url' => '/api/staff/messages/threads/{id}/messages', 'verb' => 'POST'],
        ['name' => 'messageStaff#markRead', 'url' => '/api/staff/messages/threads/{id}/read', 'verb' => 'POST'],
        // The same staff threads in the shapes the manifest chat page reads and posts.
        ['name' => 'messageStaff#chatThreads', 'url' => '/api/staff/messages/chat/threads', 'verb' => 'GET'],
        ['name' => 'messageStaff#chatMarkAllRead', 'url' => '/api/staff/messages/chat/threads/read', 'verb' => 'POST'],
        ['name' => 'messageStaff#chatMessages', 'url' => '/api/staff/messages/chat/threads/{id}/messages', 'verb' => 'GET'],
        ['name' => 'messageStaff#chatPost', 'url' => '/api/staff/messages/chat/threads/{id}/messages', 'verb' => 'POST'],
        // teacher-inbox-per-group: the per-group inbox VIEW over the routes above.
        ['name' => 'messageStaff#inbox', 'url' => '/api/staff/messages/inbox', 'verb' => 'GET'],
        // Push notifications and quiet hours (push-notifications-quiet-hours,
        // findings 9.14, PA-new-1). Guardian routes are PortalProtected
        // (bearer session); staff routes require a Nextcloud session.
        ['name' => 'pushSubscription#subscribe', 'url' => '/api/push/subscribe', 'verb' => 'POST'],
        ['name' => 'pushSubscription#unsubscribe', 'url' => '/api/push/unsubscribe', 'verb' => 'POST'],
        ['name' => 'quietHoursGuardian#index', 'url' => '/api/quiet-hours', 'verb' => 'GET'],
        ['name' => 'quietHoursGuardian#update', 'url' => '/api/quiet-hours', 'verb' => 'POST'],
        ['name' => 'quietHoursStaff#index', 'url' => '/api/staff/quiet-hours', 'verb' => 'GET'],
        ['name' => 'quietHoursStaff#update', 'url' => '/api/staff/quiet-hours', 'verb' => 'POST'],
        ['name' => 'emergencyPush#send', 'url' => '/api/staff/emergency-push', 'verb' => 'POST'],

        // Traffic analytics (portal-traffic-analytics). Public like the
        // content API above, for the same reason: a visitor's browser on a
        // portal's own domain, or on a statically built site elsewhere, has
        // no Nextcloud session. The collector resolves the portal by HOST
        // first and accepts a slug only when the host resolves nothing.
        // Registered here, ahead of the SPA catch-all.
        // site-member-voting-record-and-confidential-papers: the anonymous reads behind the public records block.
        ['name' => 'publicRecord#list', 'url' => '/api/public-records/{app}/{list}', 'verb' => 'GET'],
        ['name' => 'publicRecord#record', 'url' => '/api/public-records/{app}/{list}/{id}', 'verb' => 'GET'],
        // search-assistant-from-public-content: the anonymous, tool-free assistant.
        ['name' => 'publicAssistant#ask', 'url' => '/api/assistant/ask', 'verb' => 'POST'],
        // search-sort-by-relevance REQ-SSR-005: the checked did-you-mean suggestion, public and rate limited.
        ['name' => 'searchSuggest#suggest', 'url' => '/api/site/search/suggest', 'verb' => 'GET'],
        ['name' => 'traffic#collect', 'url' => '/api/traffic', 'verb' => 'POST'],
        ['name' => 'traffic#pixel', 'url' => '/api/traffic/pixel.gif', 'verb' => 'GET'],
        ['name' => 'traffic#client', 'url' => '/api/traffic-client.js', 'verb' => 'GET'],
        // portal-traffic-reporting: a trusted backend reports on a
        // visitor's behalf with the portal's bearer token (public route,
        // token-guarded), and an admin downloads the daily records.
        ['name' => 'traffic#server', 'url' => '/api/traffic/server', 'verb' => 'POST'],
        ['name' => 'trafficReport#export', 'url' => '/api/traffic/export', 'verb' => 'GET'],
        // portal-traffic-kpi-cards: the four totals behind the KPI cards
        // on a portal's detail page. Admin only, like the export.
        ['name' => 'trafficReport#summary', 'url' => '/api/traffic/summary', 'verb' => 'GET'],
        // portal-traffic-path-explorer: the steps visitors took, counted
        // from the raw events. Admin only, like the summary.
        ['name' => 'trafficPath#paths', 'url' => '/api/traffic/paths', 'verb' => 'GET'],
        // portal-page-traffic: one page's figures behind the KPI cards and
        // the incoming and outgoing traffic on a page's detail page. Admin
        // only, like the summary.
        ['name' => 'trafficPage#page', 'url' => '/api/traffic/page', 'verb' => 'GET'],
        // portal-traffic-experiments: a session recording chunk, and the
        // recorder the client loads only for a portal that switched
        // recording on. Both public for the collector's reasons.
        ['name' => 'traffic#recording', 'url' => '/api/traffic/recording', 'verb' => 'POST'],
        ['name' => 'traffic#recorder', 'url' => '/api/traffic-recorder.js', 'verb' => 'GET'],

        // The editing-context probe (portal-page-designer). NOT part of the
        // headless content contract: it answers a question about the CALLER
        // (may this session edit this route's page), which a third-party
        // front-end has no equivalent of. Registered here so it sits ahead of
        // the SPA catch-all like the content routes above.
        ['name' => 'cmsEditor#editingContext', 'url' => '/api/cms/editing-context', 'verb' => 'GET'],
        // What would render broken if a portal's content went out as it is (portal-cms-admin-ui).
        ['name' => 'cmsEditor#publishCheck', 'url' => '/api/cms/publish-check', 'verb' => 'GET'],
        // The accounts a page editor may preview a Mijn page as (mijn-pages-on-grid REQ-MPG-009).
        ['name' => 'cmsPreview#previewAccounts', 'url' => '/api/cms/preview-accounts', 'verb' => 'GET'],
        // A Mijn page read as one of those accounts: read only, audited (REQ-MPG-009).
        ['name' => 'cmsPreview#preview', 'url' => '/api/cms/preview', 'verb' => 'GET'],
        // The TXT record a portal's domains publish, and the check that reads it (portal-cms-admin-ui).
        // The "New portal" dialog on the Portals page, instance admins only
        // (operate-portals-per-organisation T07).
        ['name' => 'portalProvision#provision', 'url' => '/api/portals/provision', 'verb' => 'POST'],
        ['name' => 'cmsDomain#records', 'url' => '/api/cms/domains', 'verb' => 'GET'],
        ['name' => 'cmsDomain#verify', 'url' => '/api/cms/domains/verify', 'verb' => 'POST'],
        // A page's published versions for the designer's History dialog
        // (site-page-seo-history-and-media REQ-SPH-003), page editors only.
        ['name' => 'pageHistory#index', 'url' => '/api/pages/{id}/history', 'verb' => 'GET'],
        // The pages that place a shared block, for its detail page
        // (site-shared-page-blocks REQ-SPB-005), page editors only.
        ['name' => 'sharedBlock#pages', 'url' => '/api/shared-blocks/{id}/pages', 'verb' => 'GET'],

        // Public portal SPA (external clients + suppliers) — served with public
        // chrome via #[PublicPage]. The portalPage#catchAll route handles
        // client-side deep links. Registered BEFORE the dashboard catch-all so
        // /portal is not swallowed by /{path}.
        ['name' => 'portalPage#index', 'url' => '/portal', 'verb' => 'GET'],

        // PWA installability (parent-pwa-installability, learniq round-1
        // finding 10.3): the manifest names whichever portal is being
        // installed; the service worker caches the app SHELL only, never
        // /portal/api/* (design.md D-1). Both public — a visitor installing
        // has no session yet.
        ['name' => 'portalManifest#manifest', 'url' => '/portal/manifest.webmanifest', 'verb' => 'GET'],
        ['name' => 'portalManifest#serviceWorker', 'url' => '/portal/sw.js', 'verb' => 'GET'],

        // The built-in SITE renderer (ADR-084) — the Vue replacement for the
        // React portal above. Served alongside it while parity is being
        // measured: a comparison against a portal that has already been
        // deleted is not a comparison. `/site` retires `/portal` once the
        // control pair is recorded, not before.
        ['name' => 'portalPage#site', 'url' => '/site', 'verb' => 'GET'],
        // The plain version of a site page, for a browser without JavaScript
        // (site-honest-without-javascript). Before sitePath, which would
        // otherwise read `plain` as a page route.
        ['name' => 'portalPage#plain', 'url' => '/site/plain', 'verb' => 'GET'],
        // The same site with the page in the path: /site/afval is the route
        // /afval. A proxy in front of Nextcloud rewrites the short address of
        // a portal's own host to this one (site-at-the-root-of-a-portal-host).
        // `.*`, not `.+`: the root of that host arrives as /site/.
        ['name' => 'portalPage#sitePath', 'url' => '/site/{path}', 'verb' => 'GET', 'requirements' => ['path' => '.*'], 'defaults' => ['path' => '']],

        // Portal auth-edge API (supplier-portal T02). session#index resolves the
        // caller's bearer (fail-closed); devLogin is debug-gated; logout ends the
        // client session. Registered before the /portal/{path} SPA catch-all.
        ['name' => 'session#index', 'url' => '/portal/api/session', 'verb' => 'GET'],
        ['name' => 'session#devLogin', 'url' => '/portal/api/session/dev-login', 'verb' => 'POST'],
        // Sign in with a Nextcloud account — the `nextcloud` authentication
        // mode. The SPA has always rendered a button pointing here; until now
        // no route answered it, so the button 404'd. Not public: the caller's
        // Nextcloud session IS the credential, and an anonymous visitor is
        // handed to Nextcloud's own login form.
        ['name' => 'session#nextcloud', 'url' => '/portal/api/session/nextcloud', 'verb' => 'GET'],
        // An employee in the portal's desk group fills a form in for a resident (resident-identity-in-forms T06).
        ['name' => 'deskSession#start', 'url' => '/portal/api/session/desk', 'verb' => 'GET'],
        // One click on a demo: the example resident's session, closed unless
        // an administrator sets example_resident_demo_login=yes
        // (example-resident-demo-login).
        ['name' => 'exampleResident#signIn', 'url' => '/portal/api/session/example-resident', 'verb' => 'GET'],
        ['name' => 'session#logout', 'url' => '/portal/api/session', 'verb' => 'DELETE'],
        // Sliding-window session refresh, capped by an absolute maximum
        // session lifetime (portal-session-hardening-v2 T03). Registered
        // before the /portal/{path} SPA catch-all.
        ['name' => 'session#refresh', 'url' => '/portal/api/session/refresh', 'verb' => 'POST'],
        // The branch choice of a whole-company business session (signin-eherkenning-branch T05).
        ['name' => 'sessionBranch#branches', 'url' => '/portal/api/session/branches', 'verb' => 'GET'],
        ['name' => 'sessionBranch#choose', 'url' => '/portal/api/session/branch', 'verb' => 'POST'],
        // Where the resident is signed in, one device out, out everywhere (board zuidwaard/PtAccount).
        ['name' => 'sessionDevices#index', 'url' => '/portal/api/session/devices', 'verb' => 'GET'],
        ['name' => 'sessionDevices#destroyAll', 'url' => '/portal/api/session/devices', 'verb' => 'DELETE'],
        ['name' => 'sessionDevices#destroy', 'url' => '/portal/api/session/devices/{id}', 'verb' => 'DELETE'],
        // Generic, broker-agnostic OIDC Relying Party (portal-oidc-broker-login,
        // T06/T07): start builds a state+nonce+PKCE authorization request and
        // 302s to the broker; callback validates the ID token and mints the
        // existing HS256 portal session. Registered before the /portal/{path}
        // SPA catch-all.
        ['name' => 'session#oidcStart', 'url' => '/portal/api/session/oidc/start', 'verb' => 'GET'],
        ['name' => 'session#oidcCallback', 'url' => '/portal/api/session/oidc/callback', 'verb' => 'GET'],
        // The integriq broker route beside it (signin-integriq-broker-login,
        // design D2): DigiD, eHerkenning or eIDAS through integriq's signed
        // subject envelope. Also before the /portal/{path} catch-all.
        ['name' => 'brokerSession#start', 'url' => '/portal/api/session/broker/start', 'verb' => 'GET'],
        ['name' => 'brokerSession#callback', 'url' => '/portal/api/session/broker/callback', 'verb' => 'GET'],

        // Admin-only incident response (portal-auth-edge-session-hardening):
        // revoke every active portal session for an Organisation.
        ['name' => 'sessionAdmin#revokeOrganisation', 'url' => '/api/session-admin/revoke-organisation', 'verb' => 'POST'],
        ['name' => 'sessionAdmin#revokeAccount', 'url' => '/api/session-admin/revoke-account', 'verb' => 'POST'],
        ['name' => 'sessionAdmin#revokeSession', 'url' => '/api/session-admin/revoke-session', 'verb' => 'POST'],

        // Aggregated portal contributions for the authenticated subject
        // (supplier-portal T04). Guarded by PortalAuthMiddleware (fail-closed).
        // The response also carries the subject's own unread inbox count
        // (portal-inbox-v2 T04).
        ['name' => 'contribution#index', 'url' => '/portal/api/contributions', 'verb' => 'GET'],
        // Unified inbox — merges every `kind: inbox` collection across the
        // subject's contributions, sorted by receivedAt desc, provenance-tagged
        // (portal-inbox-v2 T02). Registered before the /portal/{path} catch-all.
        ['name' => 'contribution#inbox', 'url' => '/portal/api/inbox', 'verb' => 'GET'],
        // Tamper-proof mark-read on ONE inbox message: ownership/tenant/trust
        // re-verified before any write; only `read` is ever set (portal-inbox-v2
        // T03). The {register}/{schema}/{id} segments distinguish it from the
        // plain GET above.
        // a-resident-opens-one-message: read ONE inbox message for its own page;
        // the same ownership, tenant and trust checks as mark-read, before any read.
        ['name' => 'contribution#message', 'url' => '/portal/api/inbox/{register}/{schema}/{id}', 'verb' => 'GET'],
        ['name' => 'contribution#markRead', 'url' => '/portal/api/inbox/{register}/{schema}/{id}/read', 'verb' => 'PATCH'],
        // inbox-mark-unread: the same guards, only `read` back to false.
        ['name' => 'contribution#markUnread', 'url' => '/portal/api/inbox/{register}/{schema}/{id}/read', 'verb' => 'DELETE'],
        // Archive ONE of the resident's own inbox messages (board conduction/PtMessages): the
        // same guards, only the collection's own `messageFields.archived` field is written.
        ['name' => 'contribution#archiveMessage', 'url' => '/portal/api/inbox/{register}/{schema}/{id}/archive', 'verb' => 'PUT'],
        ['name' => 'contribution#unarchiveMessage', 'url' => '/portal/api/inbox/{register}/{schema}/{id}/archive', 'verb' => 'DELETE'],
        // Delete ONE of the resident's own inbox messages: portaliq's own notices,
        // or an app's inbox that declares `deletable: true`; ownership and tenant
        // re-verified, a shared row refused (inbox-delete-own-messages).
        // inbox-reply-with-attachments: answer a message through the create action its collection declares.
        ['name' => 'contribution#reply', 'url' => '/portal/api/inbox/{register}/{schema}/{id}/reply', 'verb' => 'POST'],
        ['name' => 'contribution#deleteMessage', 'url' => '/portal/api/inbox/{register}/{schema}/{id}', 'verb' => 'DELETE'],
        // The embedded intake form (embedded-intake-form). The frame is served
        // from the portal's own origin with `frame-ancestors` built from that
        // form's own list, and its submit route is the ordinary anonymous
        // intake path with the origin recorded on the submission.
        ['name' => 'portalEmbed#frame', 'url' => '/portal/embed', 'verb' => 'GET'],
        ['name' => 'portalEmbed#submit', 'url' => '/portal/api/embed/submit', 'verb' => 'POST'],
        // The file of a landing-page form's file field, after the submit, with
        // the one-time token its create answer carried (anonymous-form-file-upload).
        ['name' => 'formUpload#upload', 'url' => '/portal/api/form-upload/{field}', 'verb' => 'POST'],

        // The intake form as an object (portal-intake-form-as-an-object): the
        // entry point over opencatalogi's published catalogue, the form a
        // binding resolves to at render time, the submission, and the
        // reference page that reads the submission's real state.
        // form-flow-repeating-groups-calculations-and-decisions: a step's decision, asked of the rule engine on the server.
        ['name' => 'portalIntake#decide', 'url' => '/portal/api/intake/decide', 'verb' => 'POST'],
        // A step's fetch, asked of integriq on the server (data-lookups-and-checks-in-forms).
        ['name' => 'formStepFetch#fetch', 'url' => '/portal/api/intake/fetch', 'verb' => 'POST'],
        ['name' => 'portalIntake#catalogue', 'url' => '/portal/api/intake/catalogue', 'verb' => 'GET'],
        // The site's featured subjects and counts on the site's own origin (site-reads-catalog-same-origin).
        ['name' => 'siteCatalogue#subjects', 'url' => '/portal/api/site/subjects', 'verb' => 'GET'],
        ['name' => 'siteCatalogue#subject', 'url' => '/portal/api/site/subjects/{slug}', 'verb' => 'GET', 'requirements' => ['slug' => '[A-Za-z0-9][A-Za-z0-9_-]*']],
        ['name' => 'siteCatalogue#publications', 'url' => '/portal/api/site/publications', 'verb' => 'GET'],
        ['name' => 'siteCatalogue#publication', 'url' => '/portal/api/site/publications/{id}', 'verb' => 'GET', 'requirements' => ['id' => '[A-Za-z0-9][A-Za-z0-9_-]*']],
        ['name' => 'siteCatalogue#attachments', 'url' => '/portal/api/site/publications/{id}/attachments', 'verb' => 'GET', 'requirements' => ['id' => '[A-Za-z0-9][A-Za-z0-9_-]*']],
        // Street and town for a postcode and house number (data-lookups-and-checks-in-forms).
        ['name' => 'portalIntake#address', 'url' => '/portal/api/intake/address', 'verb' => 'GET'],
        // Pay the fee of a submitted request (intake-pay-on-submit).
        ['name' => 'portalIntakeStatus#pay', 'url' => '/portal/api/intake/pay', 'verb' => 'POST'],
        ['name' => 'portalIntakeStatus#family', 'url' => '/portal/api/intake/family', 'verb' => 'GET'],
        ['name' => 'portalIntake#form', 'url' => '/portal/api/intake/form', 'verb' => 'GET'],
        ['name' => 'portalIntake#submit', 'url' => '/portal/api/intake/submit', 'verb' => 'POST'],
        ['name' => 'portalIntake#onBehalf', 'url' => '/portal/api/intake/on-behalf', 'verb' => 'POST'],
        // The code that proves a form's e-mail address is the resident's (resident-identity-in-forms).
        ['name' => 'portalFormEmailCode#send', 'url' => '/portal/api/intake/email-code', 'verb' => 'POST'],
        ['name' => 'portalFormEmailCode#check', 'url' => '/portal/api/intake/email-code/check', 'verb' => 'POST'],
        // The co-signer's side of a form that needs a second signature (resident-identity-in-forms).
        ['name' => 'portalCosign#open', 'url' => '/portal/api/cosign', 'verb' => 'GET'],
        ['name' => 'portalCosign#sign', 'url' => '/portal/api/cosign/sign', 'verb' => 'POST'],
        ['name' => 'portalCosign#refuse', 'url' => '/portal/api/cosign/refuse', 'verb' => 'POST'],
        ['name' => 'portalIntakeStatus#status', 'url' => '/portal/api/intake/status', 'verb' => 'GET'],
        // Save and continue later (intake-conditional-questions-and-drafts T06): the answers so far as an
        // OpenRegister journey run of the binding's journeyRef; saving creates no case.
        ['name' => 'portalIntakeDraft#save', 'url' => '/portal/api/intake/drafts', 'verb' => 'POST'],
        ['name' => 'portalIntakeDraft#own', 'url' => '/portal/api/intake/drafts', 'verb' => 'GET'],
        ['name' => 'portalIntakeDraft#resume', 'url' => '/portal/api/intake/drafts/resume', 'verb' => 'POST'],
        // A published journey run by a signed-in resident (leges-step-in-the-portal-journey 4): the
        // portal-session proxy of OpenRegister's journey-run API that a portal page mounts CnJourney on.
        ['name' => 'portalJourneyRun#journey', 'url' => '/portal/api/journeys/{journeyId}', 'verb' => 'GET'],
        ['name' => 'portalJourneyRun#answer', 'url' => '/portal/api/journeys/{journeyId}/runs/answer', 'verb' => 'POST'],
        ['name' => 'portalJourneyRun#save', 'url' => '/portal/api/journeys/{journeyId}/runs/save', 'verb' => 'POST'],
        ['name' => 'portalJourneyRun#resume', 'url' => '/portal/api/journeys/{journeyId}/runs/resume', 'verb' => 'GET'],

        // The citizen's own identity (portal-identity-and-the-organisations-cases):
        // the challenge this portal runs itself, the one-time reference link
        // for a case type that admits it, registration under the portal's
        // policy, and the account's own details.
        ['name' => 'portalIdentity#challenge', 'url' => '/portal/api/identity/challenge', 'verb' => 'GET'],
        ['name' => 'portalIdentity#requestReferenceLink', 'url' => '/portal/api/identity/reference-link', 'verb' => 'POST'],
        ['name' => 'portalIdentity#redeemReferenceLink', 'url' => '/portal/api/identity/reference-link/redeem', 'verb' => 'POST'],
        // sign-in-with-an-email-link: behind the instance switch, OFF by default.
        ['name' => 'emailLink#request', 'url' => '/portal/api/identity/email-link', 'verb' => 'POST'],
        ['name' => 'emailLink#describe', 'url' => '/portal/api/identity/email-link/describe', 'verb' => 'POST'],
        ['name' => 'emailLink#redeem', 'url' => '/portal/api/identity/email-link/redeem', 'verb' => 'POST'],
        // client-password-reset-in-the-portal: "Vergeten?" on the portal's own sign-in page.
        ['name' => 'passwordReset#request', 'url' => '/portal/api/identity/password-reset', 'verb' => 'POST'],
        // The one case a redeemed reference link opens, read only, for the
        // short reference session it started (identity-ways-in-screens D2).
        ['name' => 'portalIdentity#referenceCase', 'url' => '/portal/api/identity/reference-case', 'verb' => 'GET'],
        ['name' => 'portalIdentity#register', 'url' => '/portal/api/identity/register', 'verb' => 'POST'],
        // The address a resident's contact invitation went to (own-contacts-and-invitations T05).
        ['name' => 'portalIdentity#contactInvitation', 'url' => '/portal/api/identity/contact-invitation', 'verb' => 'POST'],
        // The activation link of a self-registration (identity-ways-in-screens T03).
        ['name' => 'portalIdentity#activate', 'url' => '/portal/api/identity/activate', 'verb' => 'POST'],
        ['name' => 'portalIdentity#acceptInvitation', 'url' => '/portal/api/identity/invitation/accept', 'verb' => 'POST'],
        // A guest's one act from a link a contributing app signed
        // (identity-guest-page-for-signed-links D3): public, rate limited, no session.
        ['name' => 'guestAction#preview', 'url' => '/portal/api/guest/{appId}/{actionId}/preview', 'verb' => 'POST'],
        // An error report on a publication, and its owner closing it
        // (publication-error-reports-and-withheld-notices REQ-PER-002).
        ['name' => 'publicationReport#create', 'url' => '/api/site/publication-reports', 'verb' => 'POST'],
        // A publication for signed-in readers, read with the portal's key for the signed-in resident
        // (opencatalogi publications-for-signed-in-readers REQ-PSR-003).
        ['name' => 'signedInPublication#show', 'url' => '/api/site/publications/{id}/signed-in', 'verb' => 'GET'],
        ['name' => 'publicationReport#close', 'url' => '/api/publication-reports/{id}/close', 'verb' => 'POST'],
        ['name' => 'guestAction#act', 'url' => '/portal/api/guest/{appId}/{actionId}', 'verb' => 'POST'],
        ['name' => 'portalAccountSelf#updateDetails', 'url' => '/portal/api/identity/details', 'verb' => 'PATCH'],
        ['name' => 'portalAccountSelf#details', 'url' => '/portal/api/identity/details', 'verb' => 'GET'],
        ['name' => 'portalAccountSecurity#security', 'url' => '/portal/api/identity/security', 'verb' => 'GET'],
        // The client administrator changes a role in, or withdraws access from, their own team (client-organisation-users REQ-COU-004).
        // Actor and organisation from the bearer only.
        ['name' => 'clientTeam#list', 'url' => '/portal/api/team', 'verb' => 'GET'],
        // How the client's organisation signs in, for its administrator only (client-organisation-users REQ-COU-006).
        ['name' => 'clientSignIn#show', 'url' => '/portal/api/team/sign-in', 'verb' => 'GET'],
        // The signed-in person's own read-only card (client-organisation-users REQ-COU-005).
        ['name' => 'clientOwnCard#show', 'url' => '/portal/api/team/me', 'verb' => 'GET'],
        ['name' => 'clientTeam#changeRole', 'url' => '/portal/api/team/{subjectRef}/role', 'verb' => 'PATCH'],
        ['name' => 'clientTeam#invite', 'url' => '/portal/api/team/invitations', 'verb' => 'POST'],
        ['name' => 'clientTeam#withdraw', 'url' => '/portal/api/team/{subjectRef}', 'verb' => 'DELETE'],
        // A person at several clients lists their organisations and switches the one they read
        // (client-organisation-switch REQ-CSW-002). Person from the bearer only; the choice is checked on the server.
        ['name' => 'clientOrganisation#list', 'url' => '/portal/api/organisations', 'verb' => 'GET'],
        ['name' => 'clientOrganisation#choose', 'url' => '/portal/api/organisations/active', 'verb' => 'PUT'],
        // The resident's saved draft of a create or endpoint action
        // (site-multi-step-forms T8). Subject from the bearer only.
        ['name' => 'portalDraft#index', 'url' => '/portal/api/drafts', 'verb' => 'GET'],
        ['name' => 'portalDraft#show', 'url' => '/portal/api/drafts/{appId}/{actionId}', 'verb' => 'GET'],
        ['name' => 'portalDraft#save', 'url' => '/portal/api/drafts/{appId}/{actionId}', 'verb' => 'PUT'],
        ['name' => 'portalDraft#discard', 'url' => '/portal/api/drafts/{appId}/{actionId}', 'verb' => 'DELETE'],
        // What the BRP or the KvK holds about the bearer (identity-registered-details).
        ['name' => 'portalRegisteredDetails#show', 'url' => '/portal/api/identity/registered-details', 'verb' => 'GET'],
        // The resident's own notice choices per kind and channel
        // (inbox-notifications-and-preferences).
        ['name' => 'portalAccountSelf#notificationPreferences', 'url' => '/portal/api/identity/notification-preferences', 'verb' => 'GET'],
        ['name' => 'portalAccountSelf#updateNotificationPreferences', 'url' => '/portal/api/identity/notification-preferences', 'verb' => 'PATCH'],
        ['name' => 'portalDisplayScheme#show', 'url' => '/portal/api/identity/display-scheme', 'verb' => 'GET'],
        ['name' => 'portalDisplayScheme#update', 'url' => '/portal/api/identity/display-scheme', 'verb' => 'PUT'],
        ['name' => 'portalAccountSelf#confirmEmail', 'url' => '/portal/api/identity/email/confirm', 'verb' => 'POST'],
        // The signed-in person hands back an invitation's one-time secret
        // (invitation-secret-joins-the-signed-in-account).
        ['name' => 'portalAccountClaim#redeem', 'url' => '/portal/api/identity/invitation/redeem', 'verb' => 'POST'],
        ['name' => 'portalContactAddress#add', 'url' => '/portal/api/identity/addresses', 'verb' => 'POST'],
        ['name' => 'portalContactAddress#prefer', 'url' => '/portal/api/identity/addresses/preferred', 'verb' => 'POST'],
        ['name' => 'portalContactAddress#remove', 'url' => '/portal/api/identity/addresses/remove', 'verb' => 'POST'],
        ['name' => 'portalContactAddress#channel', 'url' => '/portal/api/identity/contact-channel', 'verb' => 'PUT'],
        // A resident's own contacts and invitations (own-contacts-and-invitations).
        ['name' => 'portalContacts#index', 'url' => '/portal/api/contacts', 'verb' => 'GET'],
        ['name' => 'portalContacts#invite', 'url' => '/portal/api/contacts/invite', 'verb' => 'POST'],
        ['name' => 'portalContacts#acceptInvitation', 'url' => '/portal/api/contacts/accept-invitation', 'verb' => 'POST'],
        ['name' => 'portalContacts#respond', 'url' => '/portal/api/contacts/{id}/respond', 'verb' => 'POST'],
        ['name' => 'portalContacts#resend', 'url' => '/portal/api/contacts/{id}/resend', 'verb' => 'POST'],
        ['name' => 'portalContacts#withdraw', 'url' => '/portal/api/contacts/{id}/withdraw', 'verb' => 'POST'],
        ['name' => 'portalContacts#remove', 'url' => '/portal/api/contacts/{id}', 'verb' => 'DELETE'],
        // Shared plans with a caseworker (shared-plans-with-a-caseworker).
        ['name' => 'portalPlans#index', 'url' => '/portal/api/plans', 'verb' => 'GET'],
        ['name' => 'portalPlans#templates', 'url' => '/portal/api/plans/templates', 'verb' => 'GET'],
        ['name' => 'portalPlans#start', 'url' => '/portal/api/plans', 'verb' => 'POST'],
        ['name' => 'portalPlans#show', 'url' => '/portal/api/plans/{id}', 'verb' => 'GET'],
        ['name' => 'portalPlans#update', 'url' => '/portal/api/plans/{id}', 'verb' => 'PATCH'],
        ['name' => 'portalPlans#destroy', 'url' => '/portal/api/plans/{id}', 'verb' => 'DELETE'],
        ['name' => 'portalPlans#pdf', 'url' => '/portal/api/plans/{id}/pdf', 'verb' => 'GET'],
        // capability-rows-without-a-requirement (REQ-CRG-005): a receipt's answers as a PDF, for its own subject only.
        ['name' => 'submissionReceipt#pdf', 'url' => '/portal/api/receipts/{id}/pdf', 'verb' => 'GET'],
        ['name' => 'portalPlans#addFile', 'url' => '/portal/api/plans/{id}/files', 'verb' => 'POST'],
        ['name' => 'portalPlans#file', 'url' => '/portal/api/plans/{id}/files/{fileId}', 'verb' => 'GET'],
        ['name' => 'portalPlans#addParticipants', 'url' => '/portal/api/plans/{id}/participants', 'verb' => 'POST'],
        ['name' => 'portalPlans#removeParticipant', 'url' => '/portal/api/plans/{id}/participants/{ref}', 'verb' => 'DELETE'],
        ['name' => 'portalPlans#addAction', 'url' => '/portal/api/plans/{id}/actions', 'verb' => 'POST'],
        ['name' => 'portalPlans#updateAction', 'url' => '/portal/api/plans/{id}/actions/{actionId}', 'verb' => 'PATCH'],
        // Mijn acties (personal-action-list); `plan` names the plan for an action read through it.
        ['name' => 'portalActions#index', 'url' => '/portal/api/my-actions', 'verb' => 'GET'],
        ['name' => 'portalActions#create', 'url' => '/portal/api/my-actions', 'verb' => 'POST'],
        ['name' => 'portalActions#update', 'url' => '/portal/api/my-actions/{id}', 'verb' => 'PATCH'],
        ['name' => 'portalActions#destroy', 'url' => '/portal/api/my-actions/{id}', 'verb' => 'DELETE'],
        ['name' => 'portalActions#history', 'url' => '/portal/api/my-actions/{id}/history', 'verb' => 'GET'],
        ['name' => 'portalActions#attach', 'url' => '/portal/api/my-actions/{id}/file', 'verb' => 'POST'],
        ['name' => 'portalActions#file', 'url' => '/portal/api/my-actions/{id}/file', 'verb' => 'GET'],
        ['name' => 'portalAccountSelf#removeAccount', 'url' => '/portal/api/identity/remove', 'verb' => 'POST'],
        ['name' => 'portalAccountSelf#requestAccess', 'url' => '/portal/api/identity/access-requests', 'verb' => 'POST'],
        ['name' => 'portalAccountSelf#myAccessRequests', 'url' => '/portal/api/identity/access-requests', 'verb' => 'GET'],

        // Mijn zaken (portal-identity-space): every `kind: cases` collection
        // the subject's contributions declare, merged into one list, so a case
        // attached to the account before the first login is there on it.
        ['name' => 'myCases#index', 'url' => '/portal/api/my-cases', 'verb' => 'GET'],
        // Objects in one contribution collection, subject-scoped (T05).
        ['name' => 'contribution#collection', 'url' => '/portal/api/collections/{register}/{schema}', 'verb' => 'GET'],
        // Create an object in a collection, owned by the subject (T06).
        ['name' => 'contribution#create', 'url' => '/portal/api/collections/{register}/{schema}', 'verb' => 'POST'],
        // Read/update a SINGLE object, subject-scoped with per-row ownership
        // re-verification (portal-scoped-crud, ADR-062 Phase 1; closes #16).
        // Registered before the /portal/{path} SPA catch-all; the {id} segment
        // makes these distinct from the collection-level routes above.
        // cases-export-own-data-pdf: a list or one record the resident can see, as a PDF.
        // The list route is registered first: its `export.pdf` would otherwise read as an {id}.
        // download-everything-we-hold: one zip of everything the resident's screens read, by a mailed one-time link.
        ['name' => 'contribution#exportAll', 'url' => '/portal/api/account/export', 'verb' => 'POST'],
        ['name' => 'contribution#downloadExport', 'url' => '/portal/api/account/export/{token}', 'verb' => 'GET'],
        ['name' => 'contribution#exportCollectionPdf', 'url' => '/portal/api/collections/{register}/{schema}/export.pdf', 'verb' => 'GET'],
        ['name' => 'contribution#exportObjectPdf', 'url' => '/portal/api/collections/{register}/{schema}/{id}/export.pdf', 'verb' => 'GET'],
        // client-support-contract: the papers of one year of the subject's own collection as one zip, before the {id} route.
        ['name' => 'portalCollectionDocuments#year', 'url' => '/portal/api/collections/{register}/{schema}/documents-year/{year}', 'verb' => 'GET', 'requirements' => ['year' => '\\d{4}']],
        ['name' => 'contribution#object', 'url' => '/portal/api/collections/{register}/{schema}/{id}', 'verb' => 'GET'],
        // site-member-voting-record-and-confidential-papers: the papers of one object, on any collection that declares `documents`.
        ['name' => 'portalCollectionDocuments#list', 'url' => '/portal/api/collections/{register}/{schema}/{id}/documents', 'verb' => 'GET'],
        // A documents block's media group (documents-grouped-per-record), read through OpenRegister's own access checks.
        ['name' => 'portalAudienceMedia#list', 'url' => '/portal/api/media-groups/{register}/{schema}', 'verb' => 'GET'],
        ['name' => 'portalAudienceMedia#open', 'url' => '/portal/api/media-groups/{register}/{schema}/{id}', 'verb' => 'GET'],
        // The bundle the collection's `bundle` method answers (documents-grouped-per-record), before the {documentId} route.
        ['name' => 'portalCollectionDocuments#bundle', 'url' => '/portal/api/collections/{register}/{schema}/{id}/documents-bundle', 'verb' => 'GET'],
        // A listed paper's download conditions (document-download-terms): read, and accept.
        [
            'name' => 'portalCollectionDocuments#terms',
            'url' => '/portal/api/collections/{register}/{schema}/{id}/documents/{documentId}/terms',
            'verb' => 'GET',
        ],
        [
            'name' => 'portalCollectionDocuments#acceptTerms',
            'url' => '/portal/api/collections/{register}/{schema}/{id}/documents/{documentId}/terms',
            'verb' => 'POST',
        ],
        ['name' => 'portalCollectionDocuments#open', 'url' => '/portal/api/collections/{register}/{schema}/{id}/documents/{documentId}', 'verb' => 'GET'],
        // The declared history of one object the subject owns (portaliq#723).
        ['name' => 'portalTimeline#show', 'url' => '/portal/api/collections/{register}/{schema}/{id}/timeline', 'verb' => 'GET'],
        // Where one case stands, from its app's steps provider (site-mijn-omgeving-components REQ-SMO-022).
        ['name' => 'portalTimeline#steps', 'url' => '/portal/api/collections/{register}/{schema}/{id}/steps', 'verb' => 'GET'],
        // The appointments marked for the person one record is about (case-appointments-in-the-side-column).
        ['name' => 'portalTimeline#appointments', 'url' => '/portal/api/collections/{register}/{schema}/{id}/appointments', 'verb' => 'GET'],
        // How the operator did this month against one organisation's service levels (client-support-contract REQ-CSP-004).
        ['name' => 'portalServiceLevels#show', 'url' => '/portal/api/collections/{register}/{schema}/{id}/service-levels', 'verb' => 'GET'],
        // The messages about one case, both ways, from its app's messages provider (capability-rows-said-and-planned T07).
        ['name' => 'portalTimeline#messages', 'url' => '/portal/api/collections/{register}/{schema}/{id}/messages', 'verb' => 'GET'],
        // One object's items, e.g. a dossier's publications (my-dossiers).
        ['name' => 'portalTimeline#items', 'url' => '/portal/api/collections/{register}/{schema}/{id}/items', 'verb' => 'GET'],
        ['name' => 'contribution#update', 'url' => '/portal/api/collections/{register}/{schema}/{id}', 'verb' => 'PATCH'],
        // Attach an uploaded file to an owned object (the file-upload block,
        // ADR-063). Ownership re-verified via the scoped reader; the collection
        // must declare `filesUpload: true`.
        ['name' => 'contribution#uploadFile', 'url' => '/portal/api/collections/{register}/{schema}/{id}/files', 'verb' => 'POST'],
        // Upload one file into a declared file field of an owned object
        // (assignment-portal-file-upload): the action is named with ?action=,
        // ownership is proven the way that action writes, and the server
        // writes the file reference into the field. The {field} segment keeps
        // it apart from the files routes around it.
        ['name' => 'portalFieldFile#upload', 'url' => '/portal/api/collections/{register}/{schema}/{id}/fields/{field}', 'verb' => 'POST'],
        // Run an endpoint row action for one owned row (contribution-pay-screen):
        // a guardian pays one contribution. The row is read under the
        // collection's scope first; the proven id is stamped under the
        // action's rowField and forwarded. Before the /portal/{path} catch-all.
        ['name' => 'portalRowAction#forward', 'url' => '/portal/api/collections/{register}/{schema}/{id}/actions/{actionId}', 'verb' => 'POST'],
        // Who may act for the represented party, and the mandates a holder keeps (site-mandates-the-represented-manage).
        ['name' => 'mandate#given', 'url' => '/portal/api/mandates/given', 'verb' => 'GET'],
        ['name' => 'mandate#caseTypes', 'url' => '/portal/api/mandates/case-types', 'verb' => 'GET'],
        ['name' => 'mandate#invite', 'url' => '/portal/api/mandates/invitations', 'verb' => 'POST'],
        ['name' => 'mandate#accept', 'url' => '/portal/api/mandates/invitations/accept', 'verb' => 'POST'],
        ['name' => 'mandate#revokeInvitation', 'url' => '/portal/api/mandates/invitations/{id}', 'verb' => 'DELETE'],
        ['name' => 'mandate#revoke', 'url' => '/portal/api/mandates/{id}/revoke', 'verb' => 'POST'],
        ['name' => 'mandate#expiry', 'url' => '/portal/api/mandates/{id}/expiry', 'verb' => 'PUT'],
        ['name' => 'mandate#held', 'url' => '/portal/api/mandates/held', 'verb' => 'GET'],
        ['name' => 'mandate#stop', 'url' => '/portal/api/mandates/held/{id}/stop', 'verb' => 'POST'],
        // Stream a file attached to an owned object (portal-document-download,
        // the read-side counterpart of uploadFile). Ownership re-verified via
        // the scoped reader BEFORE the file is resolved; the collection must
        // declare `filesDownload: true`. Registered before the /portal/{path}
        // catch-all; the {fileId} segment makes this distinct from the upload route.
        ['name' => 'contribution#downloadFile', 'url' => '/portal/api/collections/{register}/{schema}/{id}/files/{fileId}', 'verb' => 'GET'],
        // Forward a declared endpoint action server-to-server with a signed
        // X-Portal-Subject assertion (contract-v2 T8, ADR-046 A6). Guarded by
        // PortalAuthMiddleware; registered before the /portal/{path} catch-all.
        ['name' => 'contribution#action', 'url' => '/portal/api/actions/{appId}/{actionId}', 'verb' => 'POST'],

        // The resident task leg (portal-task-delivery): bearer-guarded proxy
        // over openregister's portal task seam. Portaliq mints the
        // X-Portal-Subject assertion server-side; the browser never calls
        // openregister. Registered before the /portal/{path} SPA catch-all.
        // The change-proposal queue (change-proposal-queue). A proposal never
        // writes the record: only a reviewer accepting one does, with their
        // own rights. The staff routes are gated by `portal.review-proposal`.
        // Marketing articles, moved here from pipelinq (marketing-articles-from-pipelinq).
        ['name' => 'article#index', 'url' => '/api/articles', 'verb' => 'GET'],
        ['name' => 'article#create', 'url' => '/api/articles', 'verb' => 'POST'],
        ['name' => 'article#publish', 'url' => '/api/articles/{id}/publish', 'verb' => 'POST'],
        ['name' => 'article#archive', 'url' => '/api/articles/{id}/archive', 'verb' => 'POST'],
        ['name' => 'article#transition', 'url' => '/api/articles/{id}/transition', 'verb' => 'POST'],
        ['name' => 'article#usages', 'url' => '/api/articles/{id}/usages', 'verb' => 'GET'],
        ['name' => 'article#show', 'url' => '/api/articles/{id}', 'verb' => 'GET'],
        ['name' => 'article#update', 'url' => '/api/articles/{id}', 'verb' => 'PATCH'],
        ['name' => 'proposal#index', 'url' => '/api/proposals', 'verb' => 'GET'],
        ['name' => 'proposal#proposeAsColleague', 'url' => '/api/proposals', 'verb' => 'POST'],
        // change-proposals-reach-the-case-page: what the widget shows this
        // user on a record, their own proposals on it, and withdrawing one.
        ['name' => 'proposal#context', 'url' => '/api/proposals/context', 'verb' => 'GET'],
        ['name' => 'proposal#mineOnRecord', 'url' => '/api/proposals/mine', 'verb' => 'GET'],
        ['name' => 'proposal#withdrawAsColleague', 'url' => '/api/proposals/{id}/withdraw', 'verb' => 'POST'],
        ['name' => 'proposal#accept', 'url' => '/api/proposals/{id}/accept', 'verb' => 'POST'],
        ['name' => 'proposal#acceptConfirmingDrift', 'url' => '/api/proposals/{id}/accept-confirming-drift', 'verb' => 'POST'],
        ['name' => 'proposal#reject', 'url' => '/api/proposals/{id}/reject', 'verb' => 'POST'],
        ['name' => 'proposal#proposeFromPortal', 'url' => '/portal/api/proposals', 'verb' => 'POST'],
        // A proposer's own queue, any state (guardian-self-service-profile).
        // Filtered server-side by the bearer's own subjectRef, never a
        // client-supplied id — registered before the /portal/{path} catch-all.
        ['name' => 'proposal#mine', 'url' => '/portal/api/proposals/mine', 'verb' => 'GET'],
        ['name' => 'proposal#withdraw', 'url' => '/portal/api/proposals/{id}/withdraw', 'verb' => 'POST'],

        // Parent polls (parent-polls, learniq round-1 finding 9.9). A staff
        // route to create, two bearer-gated portal routes to list and answer.
        ['name' => 'poll#create', 'url' => '/api/polls', 'verb' => 'POST'],
        ['name' => 'poll#index', 'url' => '/portal/api/polls', 'verb' => 'GET'],
        ['name' => 'poll#respond', 'url' => '/portal/api/polls/{id}/respond', 'verb' => 'POST'],

        // A report of wrongdoing filed without an account
        // (a-report-without-an-account-and-a-custodian-who-may-reveal-it).
        // The three portal routes take no session and no address: the receipt
        // code is the whole identity, and a wrong one is throttled. The staff
        // routes never return a contact detail; only the reveal a custodian
        // allowed does, and that is its own recorded act.
        ['name' => 'report#file', 'url' => '/portal/api/reports', 'verb' => 'POST'],
        ['name' => 'report#thread', 'url' => '/portal/api/reports/thread', 'verb' => 'POST'],
        ['name' => 'report#answer', 'url' => '/portal/api/reports/thread/answer', 'verb' => 'POST'],
        ['name' => 'report#index', 'url' => '/api/reports', 'verb' => 'GET'],
        ['name' => 'report#revealRequests', 'url' => '/api/reveal-requests', 'verb' => 'GET'],
        ['name' => 'report#show', 'url' => '/api/reports/{id}', 'verb' => 'GET'],
        ['name' => 'report#reply', 'url' => '/api/reports/{id}/messages', 'verb' => 'POST'],
        ['name' => 'report#requestReveal', 'url' => '/api/reports/{id}/reveal-requests', 'verb' => 'POST'],
        ['name' => 'report#decideReveal', 'url' => '/api/reveal-requests/{id}/decide', 'verb' => 'POST'],

        // A handler asks an outside partner for something from the case
        // (partner-tasks-in-the-portal). Staff-facing and gated by the ADR-023
        // action `portal.ask-partner` plus a read of the case with RBAC on.
        ['name' => 'partnerTask#ask', 'url' => '/api/partner-tasks/ask', 'verb' => 'POST'],
        ['name' => 'portalTaskProxy#index', 'url' => '/portal/api/tasks', 'verb' => 'GET'],
        ['name' => 'portalTaskProxy#show', 'url' => '/portal/api/tasks/{uuid}', 'verb' => 'GET', 'requirements' => ['uuid' => '[^/]+']],
        ['name' => 'portalTaskProxy#complete', 'url' => '/portal/api/tasks/{uuid}/complete', 'verb' => 'POST', 'requirements' => ['uuid' => '[^/]+']],

        // What a citizen may write on their own case
        // (what-the-citizen-may-write-on-their-own-case). Three acts, three
        // routes, because an amendment, a document and a task answer are not
        // one write to a citizen or to the law (D2). The task answer is the
        // fourth act and stays on the task proxy above. Registered before the
        // /portal/{path} SPA catch-all.
        ['name' => 'citizenCase#show', 'url' => '/portal/api/citizen/cases/{register}/{schema}/{id}', 'verb' => 'GET'],
        ['name' => 'citizenCase#amend', 'url' => '/portal/api/citizen/cases/{register}/{schema}/{id}', 'verb' => 'PATCH'],
        ['name' => 'citizenCase#addDocument', 'url' => '/portal/api/citizen/cases/{register}/{schema}/{id}/documents', 'verb' => 'POST'],
        // cases-documents-on-the-case: open one document the case screen listed.
        ['name' => 'citizenCase#document', 'url' => '/portal/api/citizen/cases/{register}/{schema}/{id}/documents/{documentId}', 'verb' => 'GET'],
        // Ending your own request (withdrawing-your-own-case-from-the-portal).
        // Its own act, its own event: a withdrawal is not an amendment that
        // happens to change the status.
        ['name' => 'citizenCase#withdraw', 'url' => '/portal/api/citizen/cases/{register}/{schema}/{id}/withdraw', 'verb' => 'POST'],

        ['name' => 'portalPage#catchAll', 'url' => '/portal/{path}', 'verb' => 'GET', 'requirements' => ['path' => '.+'], 'defaults' => ['path' => '']],

        // The retired WOO bundle's addresses, public: residents bookmarked them,
        // so each redirects to its place on the authored site. Registered
        // BEFORE the greedy /{path} catch-all so /woo is not swallowed.
        ['name' => 'retiredBundle#redirect', 'url' => '/woo', 'verb' => 'GET', 'defaults' => ['path' => '']],
        [
            'name' => 'retiredBundle#redirect',
            'url' => '/woo/{path}',
            'verb' => 'GET',
            // '.*', not '.+': the bundle's own root '/woo/' (with its slash)
            // must redirect too, not fall through to the admin catch-all.
            'requirements' => ['path' => '.*'],
            'defaults' => ['path' => ''],
            'postfix' => 'path',
        ],

        // SPA catch-all — same controller as the index route; must use a distinct route name
        // (duplicate names replace the earlier route in Symfony, which breaks GET /).
        // `(?!api/)` mirrors OpenRegister's canonical table: the SPA never needs an
        // `api/` path, and without the lookahead an UNDECLARED API route is answered
        // with the app shell and HTTP 200 instead of a 404. That is exactly how the
        // store page read "The store registry did not answer" while nothing errored
        // (WOO-559). A missing `/api/…` route now fails loudly.
        ['name' => 'dashboard#catchAll', 'url' => '/{path}', 'verb' => 'GET', 'requirements' => ['path' => '(?!api/).+'], 'defaults' => ['path' => '']],
    ],
]);
