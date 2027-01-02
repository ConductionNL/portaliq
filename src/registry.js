// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// v2 component registry for the manifest-driven app shell.
//
// This file is the v2 replacement for customComponents.js. Where
// customComponents.js only supported `type: "custom"` page components,
// this registry supports all five kinds defined in hydra ADR-036:
//
//   - widget       — placeable in any allowed slot via grid coords
//   - modal        — opened by action reference; not gridded externally
//   - page         — full-page custom component (escape hatch; keep near-zero)
//   - form-field   — custom property editor (auto-bound by format/property)
//   - cell-renderer — custom table-cell rendering (auto-bound by schema/property)
//
// Each entry: { kind, component, ...kindMetadata }
//
// Resolution at runtime:
//   1. Built-in widgets    (object-table, form-renderer, wiki-renderer, …)
//   2. This registry       ← consumer-injected components
//
// How to add a new widget:
//   1. Create src/widgets/<YourWidget>.vue.
//   2. Add an entry here with kind: "widget" + required metadata.
//   3. Reference it in src/manifest.json via widgetKey: "<your-key>".
//
// How to add a new modal:
//   1. Create src/modals/<YourModal>.vue.
//   2. Add an entry here with kind: "modal" + propsSchema.
//   3. Trigger it in manifest actions via type: "open-modal", target: "<your-key>".
//
// How to add a custom page:
//   1. Create src/views/<YourPage>.vue.
//   2. Add an entry here with kind: "page".
//   3. Add a manifest page entry with type: "custom", component: "<your-key>",
//      and a _note explaining why a standard page type was not feasible.
//
// See: https://github.com/ConductionNL/hydra → openspec/architecture/adr-036-universal-widget-manifest.md

import { lazyComponent } from '@conduction/nextcloud-vue'
import StatusBadge from './cellRenderers/StatusBadge.vue'
import EmailField from './formFields/EmailField.vue'
import ExampleModal from './modals/ExampleModal.vue'
import FlowDetailSidebar from './views/flows/FlowDetailSidebar.vue'

// Loaded when first drawn: the admin entry carried these, and through the page
// designer the whole public site renderer, on every admin page (speed budget).
const ArticleContentSection = lazyComponent(
	() => import('./components/articles/ArticleContentSection.vue'),
	'ArticleContentSection',
)
const ArticleUsageSection = lazyComponent(
	() => import('./components/articles/ArticleUsageSection.vue'),
	'ArticleUsageSection',
)
const ArticleEditModal = lazyComponent(
	() => import('./modals/ArticleEditModal.vue'),
	'ArticleEditModal',
)
const RecordConversationsView = lazyComponent(
	() => import('./views/conversations/RecordConversationsView.vue'),
	'RecordConversationsView',
)
const PageLayoutDesigner = lazyComponent(
	() => import('./views/PageLayoutDesigner.vue'),
	'PageLayoutDesigner',
)
const PageLayoutEditor = lazyComponent(
	() => import('./widgets/PageLayoutEditor.vue'),
	'PageLayoutEditor',
)
const PageTrafficFlow = lazyComponent(
	() => import('./widgets/PageTrafficFlow.vue'),
	'PageTrafficFlow',
)
const PortalAccessibility = lazyComponent(
	() => import('./widgets/PortalAccessibility.vue'),
	'PortalAccessibility',
)
const PortalAccountPages = lazyComponent(
	() => import('./widgets/PortalAccountPages.vue'),
	'PortalAccountPages',
)
const PortalAccountWithdraw = lazyComponent(
	() => import('./widgets/PortalAccountWithdraw.vue'),
	'PortalAccountWithdraw',
)
const PortalCaseTypes = lazyComponent(
	() => import('./widgets/PortalCaseTypes.vue'),
	'PortalCaseTypes',
)
const PortalHomePage = lazyComponent(
	() => import('./widgets/PortalHomePage.vue'),
	'PortalHomePage',
)
const PortalNavigation = lazyComponent(
	() => import('./widgets/PortalNavigation.vue'),
	'PortalNavigation',
)
const PortalRegistration = lazyComponent(
	() => import('./widgets/PortalRegistration.vue'),
	'PortalRegistration',
)
const PortalSearchRanking = lazyComponent(
	() => import('./widgets/PortalSearchRanking.vue'),
	'PortalSearchRanking',
)
const PortalClientSignin = lazyComponent(
	() => import('./widgets/PortalClientSignin.vue'),
	'PortalClientSignin',
)
const PortalSignin = lazyComponent(
	() => import('./widgets/PortalSignin.vue'),
	'PortalSignin',
)
const PortalSummaryCard = lazyComponent(
	() => import('./widgets/PortalSummaryCard.vue'),
	'PortalSummaryCard',
)
const PortalTheme = lazyComponent(
	() => import('./widgets/PortalTheme.vue'),
	'PortalTheme',
)
const PortalTrafficKpi = lazyComponent(
	() => import('./widgets/PortalTrafficKpi.vue'),
	'PortalTrafficKpi',
)
const TrafficDaily = lazyComponent(
	() => import('./widgets/TrafficDaily.vue'),
	'TrafficDaily',
)
const TrafficDimensions = lazyComponent(
	() => import('./widgets/TrafficDimensions.vue'),
	'TrafficDimensions',
)
const TrafficErrors = lazyComponent(
	() => import('./widgets/TrafficErrors.vue'),
	'TrafficErrors',
)
const TrafficExperiments = lazyComponent(
	() => import('./widgets/TrafficExperiments.vue'),
	'TrafficExperiments',
)
const TrafficForms = lazyComponent(
	() => import('./widgets/TrafficForms.vue'),
	'TrafficForms',
)
const TrafficFunnels = lazyComponent(
	() => import('./widgets/TrafficFunnels.vue'),
	'TrafficFunnels',
)
const TrafficGoals = lazyComponent(
	() => import('./widgets/TrafficGoals.vue'),
	'TrafficGoals',
)
const TrafficHeatmap = lazyComponent(
	() => import('./widgets/TrafficHeatmap.vue'),
	'TrafficHeatmap',
)
const TrafficKpi = lazyComponent(
	() => import('./widgets/TrafficKpi.vue'),
	'TrafficKpi',
)
const TrafficOverview = lazyComponent(
	() => import('./widgets/TrafficOverview.vue'),
	'TrafficOverview',
)
const TrafficPages = lazyComponent(
	() => import('./widgets/TrafficPages.vue'),
	'TrafficPages',
)
const TrafficPathExplorer = lazyComponent(
	() => import('./widgets/TrafficPathExplorer.vue'),
	'TrafficPathExplorer',
)
const TrafficRecordings = lazyComponent(
	() => import('./widgets/TrafficRecordings.vue'),
	'TrafficRecordings',
)
const TrafficSources = lazyComponent(
	() => import('./widgets/TrafficSources.vue'),
	'TrafficSources',
)
const TrafficVisitors = lazyComponent(
	() => import('./widgets/TrafficVisitors.vue'),
	'TrafficVisitors',
)

// The Traffic page's widgets share one shape: a full-width panel on the
// dashboard body. See the kind: "widget" block below for why they are
// custom at all.
const TRAFFIC_WIDGET_META = {
	defaultSize: { w: 12, h: 3 },
	minSize: { w: 6, h: 2 },
	maxSize: { w: 12, h: 8 },
	allowedSlots: ['body'],
	propsSchema: null,
}

// The traffic KPI cards (portal-traffic-kpi-cards): a quarter of a row,
// four side by side.
const TRAFFIC_KPI_META = {
	defaultSize: { w: 3, h: 2 },
	minSize: { w: 2, h: 1 },
	maxSize: { w: 6, h: 3 },
	allowedSlots: ['body'],
	propsSchema: null,
}

export default {
	// --- Flows (ADR-110 Decision 4). Only the SIDEBAR is an app component;
	//     the list and the canvas are the shared `flows` / `flow-detail`
	//     manifest page types. CnFlowSidebar has to mount in the NC app
	//     sidebar for the canvas to keep full width. ---
	FlowDetailSidebar: { kind: 'page', component: FlowDetailSidebar },

	// -------------------------------------------------------------------------
	// kind: "widget" — placeable in any allowed slot via grid coordinates
	//
	// The five Traffic widgets (portal-traffic-analytics). They are custom
	// because no built-in widget can say "not measured": a stats-block or a
	// chart over `portalTrafficDaily` renders a ZERO for a portal whose
	// operator never switched measurement on, and a zero and an unmeasured
	// are different facts. They also share one portal selector through a
	// store, which a dataSource-driven widget has no way to do.
	// -------------------------------------------------------------------------

	TrafficOverview: {
		kind: 'widget',
		component: TrafficOverview,
		...TRAFFIC_WIDGET_META,
		_note: 'Portal, period and segment selectors, the Export button, and the notes: roll-up, sensitive switches, and "Not measured for this portal" versus "No traffic recorded yet". Custom because a stats-block dataSource shows a zero for both. Its four headline numbers moved to TrafficKpi cards (portal-traffic-kpi-cards).',
	},
	// @custom-widget-ratchet exclude no built-in widget can read the Traffic page's report store, so a built-in card cannot follow the overview's portal, period and segment
	TrafficKpi: {
		kind: 'widget',
		component: TrafficKpi,
		...TRAFFIC_KPI_META,
		_note: 'One headline number of the Traffic page (content.metric: pageViews, sessions, visitors or engagedSessions) as a CnStatsBlock KPI card, read from the report store so it follows the overview\'s portal, period and segment (portal-traffic-kpi-cards). Custom for the same reason as TrafficOverview: an unmeasured portal must read "Not measured", not zero.',
	},
	// @custom-widget-ratchet exclude a built-in stat card cannot resolve @object tokens in its link nor pass its own picked period to its endpoint in nc-vue 2.56.0
	PortalTrafficKpi: {
		kind: 'widget',
		component: PortalTrafficKpi,
		...TRAFFIC_KPI_META,
		_note: 'One traffic KPI card on a portal\'s detail page (portal-traffic-kpi-cards): nc-vue\'s CnStatWidget over /api/traffic/summary with its own period picker. The wrapper exists for three things a manifest stat widget cannot do: say "Not measured" without asking, link to the Traffic page with the portal selected (route tokens cannot read @object), and pass the picked period, because nc-vue 2.56.0 never resolves the @range tokens it documents. With content.scope \'page\' (portal-page-traffic) the same card shows one portal page from /api/traffic/page, and reads "Not measured" or "Not available for this period" from that answer.',
	},
	// @custom-widget-ratchet exclude no built-in widget renders ranked lists from an app endpoint and says "Not measured" or "Not available for this period" instead of an empty table
	PageTrafficFlow: {
		kind: 'widget',
		component: PageTrafficFlow,
		...TRAFFIC_WIDGET_META,
		_note: "Incoming or outgoing traffic of one portal page (portal-page-traffic), content.direction 'incoming' or 'outgoing': the previous or next pages, the entrances or exits, and the referrers or outbound links, from /api/traffic/page with its own period. One component for both directions so the registry grows by one entry, not two.",
	},
	TrafficDaily: {
		kind: 'widget',
		component: TrafficDaily,
		...TRAFFIC_WIDGET_META,
		_note: 'CnChartWidget area chart of page views, sessions and visitors per day. Custom because a chart dataSource would draw an empty chart for an unmeasured portal, which the spec forbids, and because it follows the portal selected on TrafficOverview.',
	},
	TrafficPages: {
		kind: 'widget',
		component: TrafficPages,
		...TRAFFIC_WIDGET_META,
		_note: 'Top pages with entrances and exits, merged across the daily rollups of the selected portal. Custom because the rows live inside each rollup object (pages[]), which object-table cannot unfold or sum across objects.',
	},
	TrafficPathExplorer: {
		kind: 'widget',
		component: TrafficPathExplorer,
		...TRAFFIC_WIDGET_META,
		_note: 'The steps visitors took from a starting point or to an ending point, with the top pages per step, "+N more", drop-offs and flow bands, drawn in SVG (portal-traffic-path-explorer). Replaces TrafficJourneys. Custom because no built-in widget draws a flow diagram or reads /api/traffic/paths, and because its nodes are buttons that re-ask the endpoint with the chosen trail.',
	},
	TrafficSources: {
		kind: 'widget',
		component: TrafficSources,
		...TRAFFIC_WIDGET_META,
		_note: 'Referrers grouped by channel with the busiest hosts, merged across the daily rollups. Custom for the same reason as TrafficPages: referrers[] is nested per rollup.',
	},
	TrafficVisitors: {
		kind: 'widget',
		component: TrafficVisitors,
		...TRAFFIC_WIDGET_META,
		_note: 'Visitors, new versus returning, signed-in accounts, and the device, browser, OS, language and region breakdowns merged across the daily rollups (portal-traffic-visitors-and-geo). Custom because a cookieless portal must read "not available" for new versus returning rather than a zero, and a dimension the portal never enabled must read "not measured" rather than an empty list.',
	},
	TrafficGoals: {
		kind: 'widget',
		component: TrafficGoals,
		...TRAFFIC_WIDGET_META,
		_note: 'The portal\'s goals with conversions, completions, rate and value merged across the daily rollups (portal-traffic-outcomes). Custom because a portal without goals must say so and link to where they are declared, not show an empty table that reads as "nothing converted".',
	},
	TrafficFunnels: {
		kind: 'widget',
		component: TrafficFunnels,
		...TRAFFIC_WIDGET_META,
		_note: 'One CSS bar per funnel step with sessions and drop-off, merged across the daily rollups (portal-traffic-outcomes). Custom because funnels[] is nested per rollup and the drop-off has to be re-derived from the summed sessions, not averaged.',
	},
	TrafficForms: {
		kind: 'widget',
		component: TrafficForms,
		...TRAFFIC_WIDGET_META,
		_note: 'Per form: starts, submits, abandons, completion rate and the field most people left on (portal-traffic-outcomes). Ids and times only; no value is collected, so none can be shown.',
	},
	TrafficErrors: {
		kind: 'widget',
		component: TrafficErrors,
		...TRAFFIC_WIDGET_META,
		_note: 'The script errors visitors\' browsers reported, by message and file, with the pages they happened on (portal-traffic-reporting). Custom because errors[] is nested per rollup and a portal that did not enable js_error must read "not measured" rather than "no errors".',
	},
	TrafficDimensions: {
		kind: 'widget',
		component: TrafficDimensions,
		...TRAFFIC_WIDGET_META,
		_note: 'The portal\'s custom dimensions with their values ranked (portal-traffic-outcomes). Custom because a declared dimension with nothing recorded must still be listed, so "declared but never set" is visible.',
	},
	TrafficExperiments: {
		kind: 'widget',
		component: TrafficExperiments,
		...TRAFFIC_WIDGET_META,
		_note: 'Per page experiment the variants with visits, conversions and rate, and the verdict re-derived from the summed counts (portal-traffic-experiments). Custom because "not enough data" must be a state of its own, shown before any winner, and because experiments[] is nested per rollup.',
	},
	TrafficHeatmap: {
		kind: 'widget',
		component: TrafficHeatmap,
		...TRAFFIC_WIDGET_META,
		_note: 'A page picker, the click grid on a canvas over a plain rectangle, and the scroll deciles as bars (portal-traffic-experiments). Custom because no built-in widget draws a grid, and because a portal with the switch off must read "off" rather than "no clicks".',
	},
	// @custom-widget-ratchet exclude the switches write the portal's hiddenCaseTypes through an admin controller that lists case types from three sources, which no built-in widget reads or writes
	PortalCaseTypes: {
		kind: 'widget',
		component: PortalCaseTypes,
		defaultSize: { w: 12, h: 5 },
		minSize: { w: 6, h: 3 },
		maxSize: { w: 12, h: 10 },
		allowedSlots: ['body'],
		propsSchema: null,
		_note: "The portal's case types, each with a \"Show in this portal\" switch (operate-show-per-case-type). Custom because the list is the union of the portal's published forms, the case apps' caseTypeSource and its own hidden list, read and saved through PortalCaseTypesController, and because hiding must warn before it saves.",
	},
	// @custom-widget-ratchet exclude per audience a show switch and up and down buttons over the pages the installed apps contribute, saved into the portal's navigation through an admin controller, which no built-in widget reads or reorders
	PortalNavigation: {
		kind: 'widget',
		component: PortalNavigation,
		defaultSize: { w: 12, h: 6 },
		minSize: { w: 6, h: 3 },
		maxSize: { w: 12, h: 12 },
		allowedSlots: ['body'],
		propsSchema: null,
		_note: "The pages one portal's menu shows, per audience and in order (operate-pages-per-portal-and-client REQ-PGC-003). Custom because the list is the installed apps' contributed pages merged with the portal's stored navigation, read and saved through PortalNavigationController, and because the order is set with up and down buttons.",
	},
	// @custom-widget-ratchet exclude a hide switch per contributed page of the account's audience, saved into the account's hiddenPages through a staff-guarded controller, which no built-in widget reads
	PortalAccountPages: {
		kind: 'widget',
		component: PortalAccountPages,
		defaultSize: { w: 12, h: 5 },
		minSize: { w: 6, h: 3 },
		maxSize: { w: 12, h: 10 },
		allowedSlots: ['body'],
		propsSchema: null,
		_note: "The pages hidden for one client account (operate-pages-per-portal-and-client REQ-PGC-002). Custom because the list is the contributed pages of the account's audience, read and saved through PortalAccountPagesController behind portal.provision.",
	},
	// @custom-widget-ratchet exclude the button shows only on a pending account and asks a required reason before posting the guarded void route, which no built-in widget or detail header action can do in nc-vue 2.57
	PortalAccountWithdraw: {
		kind: 'widget',
		component: PortalAccountWithdraw,
		defaultSize: { w: 12, h: 2 },
		minSize: { w: 4, h: 2 },
		maxSize: { w: 12, h: 4 },
		allowedSlots: ['body'],
		propsSchema: null,
		_note: 'Withdraw this account, on a pending account only (identity-staff-account-screens T06). Custom because the reason comes from VoidAccountDialog and the withdrawal posts /api/accounts/void behind portal.provision.',
	},
	// @custom-widget-ratchet exclude the policy is written into the portal record's authentication block, and the waiting list answers each registration through the guarded approve and refuse routes, which no built-in widget does
	PortalRegistration: {
		kind: 'widget',
		component: PortalRegistration,
		defaultSize: { w: 12, h: 7 },
		minSize: { w: 6, h: 4 },
		maxSize: { w: 12, h: 12 },
		allowedSlots: ['body'],
		propsSchema: null,
		_note: "Who may make an account on the portal and the registrations waiting for approval (identity-staff-account-screens T07). Custom because the policy is saved inside the portal's authentication block and Approve and Refuse post the guarded account routes.",
	},
	// @custom-widget-ratchet exclude a read-only summary of the portal record in the side column (domains, house style, status) with the portal's own computed values, which no built-in widget draws without a data source
	PortalSummaryCard: {
		kind: 'widget',
		component: PortalSummaryCard,
		defaultSize: { w: 4, h: 3 },
		minSize: { w: 3, h: 2 },
		maxSize: { w: 12, h: 6 },
		allowedSlots: ['body'],
		propsSchema: null,
		_note: 'A summary card on the portal page: content.kind is domain, theme, status or editors. Reads the portal the page shows.',
	},
	// @custom-widget-ratchet exclude a list of per-client sign-in links in the operator organisation's override, each set or removed through an admin controller that validates the client key, domain and date, which no built-in widget writes
	PortalClientSignin: {
		kind: 'widget',
		component: PortalClientSignin,
		defaultSize: { w: 12, h: 6 },
		minSize: { w: 6, h: 4 },
		maxSize: { w: 12, h: 12 },
		allowedSlots: ['body'],
		propsSchema: null,
		_note: "How each client organisation of the portal's operator signs in: its identity provider, e-mail domain and since when, as the client's team page reads it (portaliq#5772). Custom because each link is stored in the operator organisation's override through an admin controller.",
	},
	// @custom-widget-ratchet exclude per provider a route choice, the broker settings and a write-only secret, saved through an admin controller that refuses a broker route whose settings are incomplete, which no built-in widget does
	PortalSignin: {
		kind: 'widget',
		component: PortalSignin,
		defaultSize: { w: 12, h: 6 },
		minSize: { w: 6, h: 4 },
		maxSize: { w: 12, h: 12 },
		allowedSlots: ['body'],
		propsSchema: null,
		_note: "How residents sign in to the portal's organisation: per provider its own OIDC broker or integriq, and the integriq broker settings (signin-integriq-broker-login T11). Custom because the secret is write-only and the server refuses a broker route whose settings are incomplete.",
	},
	// @custom-widget-ratchet exclude the text is rendered in the browser from the ranking declaration the public search block builds its request from, and a built-in widget can only show stored data, so it could not follow that declaration
	PortalSearchRanking: {
		kind: 'widget',
		component: PortalSearchRanking,
		defaultSize: { w: 12, h: 4 },
		minSize: { w: 6, h: 3 },
		maxSize: { w: 12, h: 8 },
		allowedSlots: ['body'],
		propsSchema: null,
		_note: 'How search ranks (search-sort-by-relevance REQ-SSR-006). Custom because the sentences are rendered from RANKING in src/site/lib/federatedSearch.js, the declaration buildRequestUrl() reads, so the explanation and the request cannot drift apart.',
	},
	// @custom-widget-ratchet exclude the measurement frames each page in this browser and runs axe-core inside it, then posts the run to a guarded controller, which no built-in widget does
	PortalAccessibility: {
		kind: 'widget',
		component: PortalAccessibility,
		defaultSize: { w: 12, h: 10 },
		minSize: { w: 6, h: 6 },
		maxSize: { w: 12, h: 14 },
		allowedSlots: ['body'],
		propsSchema: null,
		_note: "The accessibility measurement and the audit the public statement rests on (site-accessibility-statement). Custom because axe-core runs in a frame of each page in the administrator's browser and the server refuses an A or B claim without an audit.",
	},
	// @custom-widget-ratchet exclude the page designer is a drag-and-resize editor over OpenRegister with undo, drafts and a block inspector, which no built-in widget is
	PageLayoutEditor: {
		kind: 'widget',
		component: PageLayoutEditor,
		defaultSize: { w: 12, h: 12 },
		minSize: { w: 12, h: 8 },
		maxSize: { w: 12, h: 40 },
		allowedSlots: ['body'],
		propsSchema: null,
		_note: 'The page layout editor as the Indeling tab of a page (page-editor-in-the-page, PtPage). The same PageLayoutDesigner the standalone /pages/:id/layout route shows, embedded: the page header above it names the page, so it draws no title line.',
	},
	// @custom-widget-ratchet exclude the body renders as formatted markdown with its hero image and agent mark, and every lifecycle move goes through ArticleController, which a data or text widget cannot do
	ArticleContentSection: {
		kind: 'widget',
		component: ArticleContentSection,
		defaultSize: { w: 12, h: 10 },
		minSize: { w: 6, h: 4 },
		maxSize: { w: 12, h: 40 },
		allowedSlots: ['body'],
		propsSchema: null,
		_note: 'One article: its rendered body, hero image, agent mark, Edit and the lifecycle moves (marketing-articles-from-pipelinq). Custom because the moves go through ArticleController (first-publish moment, the agent mark), not the object form.',
	},
	// @custom-widget-ratchet exclude the usages come from several apps through ArticleUsagesRequestedEvent, which no object list over one schema can show
	ArticleUsageSection: {
		kind: 'widget',
		component: ArticleUsageSection,
		defaultSize: { w: 12, h: 4 },
		minSize: { w: 6, h: 2 },
		maxSize: { w: 12, h: 12 },
		allowedSlots: ['body'],
		propsSchema: null,
		_note: 'Where an article is used, asked from every app at read time (marketing-articles-from-pipelinq): portaliq answers for its pages, pipelinq for its templates and mailings.',
	},
	// @custom-widget-ratchet exclude the three states are a classification over the portal's pages read through an admin controller, and a built-in widget has no way to say "no page at the root" rather than show an empty list
	PortalHomePage: {
		kind: 'widget',
		component: PortalHomePage,
		defaultSize: { w: 12, h: 2 },
		minSize: { w: 6, h: 2 },
		maxSize: { w: 12, h: 4 },
		allowedSlots: ['body'],
		propsSchema: null,
		_note: 'Whether this portal has a published page at its root, and what to do when it has not (portaliq-cms). Custom because the three states come from PortalHomePageController, because an absent page and a draft at the root are different errors with different remedies, and because an object-list over the pages shows rows rather than a verdict about one route.',
	},
	// @custom-widget-ratchet exclude the radio list reads the theme app's catalogue and a contrast verdict per set through an admin controller, and a failing set must show its findings and ask again before it saves, which no built-in widget does
	PortalTheme: {
		kind: 'widget',
		component: PortalTheme,
		defaultSize: { w: 12, h: 5 },
		minSize: { w: 6, h: 3 },
		maxSize: { w: 12, h: 10 },
		allowedSlots: ['body'],
		propsSchema: null,
		_note: "The portal's house style, picked from the sets the theme app offers, each with its contrast verdict (nldesign-theme-integration). Custom because the sets and verdicts come from PortalThemeController, and a hard-to-read set must list its findings and be confirmed before it saves.",
	},
	TrafficRecordings: {
		kind: 'widget',
		component: TrafficRecordings,
		...TRAFFIC_WIDGET_META,
		_note: 'The newest session recordings of the portal with a player in its own modal (portal-traffic-experiments). Custom because the rows are read only for a portal that records, and a portal that does not must say so rather than show an empty table.',
	},

	// -------------------------------------------------------------------------
	// kind: "modal" — opened via actions[].type: "open-modal"
	// -------------------------------------------------------------------------

	/**
	 * Example confirm-action modal. Keep or delete when scaffolding.
	 * Trigger via manifest action: { type: "open-modal", target: "example-modal" }.
	 */
	'example-modal': {
		kind: 'modal',
		component: ExampleModal,
		propsSchema: {
			type: 'object',
			properties: {
				title: { type: 'string' },
				message: { type: 'string' },
			},
		},
	},

	/**
	 * New article (marketing-articles-from-pipelinq): the one article editor in
	 * create mode, opened by the Articles page's New article header action. Its
	 * markdown editor and Files picker are modal-only and the create goes
	 * through ArticleController; on save the reader lands on the new article.
	 */
	'article-create-modal': {
		kind: 'modal',
		component: ArticleEditModal,
		navigateOn: {
			event: 'saved',
			route: 'ArticleDetail',
			params: { id: '@payload.id' },
		},
		propsSchema: {
			type: 'object',
			properties: {
				article: { type: ['object', 'null'] },
			},
		},
	},

	// -------------------------------------------------------------------------
	// kind: "page" — full-page custom components (escape hatch; keep near-zero)
	//
	// PascalCase keys match the manifest's `component` field so the v1
	// customComponents.js entries work unchanged during the v1 → v2 transition.
	// -------------------------------------------------------------------------

	/**
	 * The page layout designer — direct-manipulation editing of a portal
	 * page's widget grid, reached from `/pages/:id/layout` and from the
	 * floating editing control on the site itself.
	 *
	 * A custom page rather than a page type: what it edits is one schema's
	 * `body.widgets`, on a grid whose geometry belongs to this app's CMS, and
	 * the escape hatch is what ADR-036 offers for exactly that.
	 */
	PageLayoutDesigner: {
		kind: 'page',
		component: PageLayoutDesigner,
	},

	/**
	 * The staff member's conversations with residents about their records
	 * (staff-screen-for-record-messages): the threads come from portaliq's
	 * staff messaging endpoints, not from an OpenRegister list.
	 */
	RecordConversationsView: {
		kind: 'page',
		component: RecordConversationsView,
	},

	// -------------------------------------------------------------------------
	// kind: "form-field" — custom property editors
	// -------------------------------------------------------------------------

	/**
	 * Email address input. Auto-bound by the form renderer to any JSON Schema
	 * property with format: "email". Replace or extend for your app's fields.
	 */
	'email-field': {
		kind: 'form-field',
		component: EmailField,
		appliesTo: {
			format: 'email',
		},
	},

	// -------------------------------------------------------------------------
	// kind: "cell-renderer" — custom table-cell rendering
	// -------------------------------------------------------------------------

	/**
	 * Status badge renderer. Auto-bound by the object table to the "status"
	 * property column on "example" schema rows. Adjust appliesTo for your schema.
	 */
	'status-badge': {
		kind: 'cell-renderer',
		component: StatusBadge,
		appliesTo: {
			schema: 'example',
			property: 'status',
		},
	},
}
