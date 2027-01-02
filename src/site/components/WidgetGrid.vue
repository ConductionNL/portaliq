<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<template>
	<!--
		BANDS ARE NOT LAID OUT IN THE GRID, and that is the whole reason this
		template has two arms.

		A band paints edge to edge and brings its own `.container`. Putting one
		in a grid cell inside the page's content column clamps it: measured
		against the reference, a hero rendered that way came out 1168px wide
		against the design's 1280, and nothing inside the hero could recover the
		width because the limit was an ancestor.

		The reference's own structure is the model — `main` is full-bleed, every
		`section` carries a container — so bands are emitted as direct children
		here and only the remaining widgets get grid geometry, inside a
		container of their own.
	-->
	<div data-testid="widget-grid">
		<template v-for="(run, runIndex) in runs" :key="`run-${runIndex}`">
			<!-- A BAND: full bleed, brings its own container. -->
			<component
				:is="componentFor(run.widget.widgetKey)"
				v-if="run.band && componentFor(run.widget.widgetKey)"
				:data-testid="`widget-${run.widget.id || run.widget.widgetKey}`"
				:data-widget-key="run.widget.widgetKey"
				v-bind="widgetProps(run.widget)"
				@subject="$emit('subject', $event)"
				@navigate="$emit('navigate', $event)"
				@search="forwardSearch" />

			<!-- A RUN of ordinary widgets: one grid, inside one container. The
			     container is here rather than around the whole component so a
			     band between two runs still reaches the viewport edge. -->
			<!-- A run on rows the page paints as a band (`bands`) carries the
			     band's tone; its ground reaches the viewport edge from CSS. -->
			<div
				v-else-if="!run.band"
				class="container"
				:class="
					run.tone ? ['pq-row-band', `pq-row-band--${run.tone}`] : null
				"
				:data-row-band="run.tone || null">
				<div class="pq-grid" :style="gridStyle(run)">
					<div
						v-for="(piece, pieceIndex) in piecesOf(run)"
						:key="`piece-${pieceIndex}`"
						class="pq-grid__stack"
						:class="{
							'pq-grid__stack--one': piece.widgets.length === 1,
						}"
						:style="{
							gridColumn: piece.gridColumn,
							gridRow: piece.gridRow,
						}">
						<div
							v-for="widget in piece.widgets"
							:id="widget.id || null"
							:key="widget.id || `${widget.gridX}-${widget.gridY}`"
							class="pq-grid__cell"
							:data-testid="`widget-${widget.id || widget.widgetKey}`"
							:data-widget-key="widget.widgetKey">
							<component
								:is="componentFor(widget.widgetKey)"
								v-if="componentFor(widget.widgetKey)"
								v-bind="widgetProps(widget)"
								@subject="$emit('subject', $event)"
								@navigate="$emit('navigate', $event)"
								@search="forwardSearch" />

							<!-- Anything not public, or not known, degrades to an inert
						     placeholder. It does NOT throw: a public page with one bad
						     widget must still show its other three, and a page that blanks
						     is a worse failure than a visibly missing tile. -->
							<p
								v-else
								class="pq-grid__placeholder"
								data-testid="widget-placeholder">
								{{ placeholderText(widget.widgetKey) }}
							</p>
						</div>
					</div>
				</div>
			</div>
		</template>
	</div>
</template>

<script>
import { siteBlockIsBand, siteBlockRegistry } from '@conduction/nextcloud-vue/public'
import { defineAsyncComponent } from 'vue'
import HeroBlock from './HeroBlock.vue'
import MarkdownBlock from './MarkdownBlock.vue'
import { assistantAvailable } from '../lib/assistantAvailable.js'
import {
	handsMijn,
	heroInnerBlocks,
	heroWithPortalImage,
	languageNavProps,
	withoutStyling,
} from '../lib/blockProps.js'
import {
	asideStacks,
	cellStyle,
	isAsideRun,
	liftHalvesRows,
	ownBand,
	runsFor,
} from '../lib/gridPlacement.js'
import { wayLinkHref } from '../lib/wayLink.js'
import {
	SIGNED_IN_WIDGETS,
	loaders as siteWidgetLoaders,
} from '../widgets/loaders.js'
import { sitePath } from './mijn/siteHref.js'

/**
 * LOADED ON DEMAND, and that is a budget decision rather than a style one.
 *
 * `webpack.site.js` sets `performance.hints: 'error'` at 400 KiB because this
 * bundle is downloaded by a first-time visitor on a phone before anything
 * renders. Bundling the detail block eagerly pushed the entrypoint to 445 KiB
 * and FAILED THE BUILD — which is the budget doing its job.
 *
 * The block is reachable from exactly one route (`/publicatie/<id>`), so every
 * visitor who only searches was paying for a page they never opened.
 */
const PublicationDetailBlock = defineAsyncComponent(
	() => import('./PublicationDetailBlock.vue'),
)

/**
 * Loaded on demand for the same reason, and it saves more.
 *
 * The search block is reachable from `/zoeken`, not from the landing page —
 * where the hero's box only collects a term and navigates. So the visitor who
 * arrives at `/` was downloading the entire search implementation, its
 * pagination, its facet handling and its date formatting before seeing a
 * heading.
 */
const FederatedSearchBlock = defineAsyncComponent(
	() => import('./FederatedSearchBlock.vue'),
)

/**
 * The site-wide search, loaded on demand like the federated search: only the
 * search page carries it (site-wide-search).
 */
const SiteSearchBlock = defineAsyncComponent(() => import('./SiteSearchBlock.vue'))

/**
 * Loaded on demand as well. A landing page's form is reachable only from the
 * page that carries it, and the block brings its submission client along;
 * the visitor who reads any other page paid for both, and the public
 * first-load budget (S18, 400 KiB) is what noticed.
 */
/**
 * The blocks whose props are the authored ones plus this portal's slug.
 *
 * @spec openspec/changes/archive/2026-11-30-site-nlds-widget-palette/specs/portaliq-cms/spec.md
 */
const PORTAL_ONLY_WIDGETS = new Set(['nlStartTiles', 'nlProductFinder', 'assistant'])

/**
 * The authored props with this portal named after them, so a placement
 * cannot point a block at another portal.
 *
 * @param {object} vm The grid.
 * @param {object} props The authored props.
 * @return {object} The props with `portal`.
 */
function withPortal(vm, props) {
	return { ...props, portal: vm.portal }
}

/**
 * The portal's ways in as a block lists them.
 *
 * @param {Array<object>} routes The grid's sign-in routes.
 * @return {Array<{id: string, label: string, href: string}>} The ways in.
 */
function waysIn(routes) {
	return routes.map((r) => ({
		id: r.key || r.mode,
		label: r.label,
		href: wayLinkHref(r, sitePath('/mijn')),
		// The kind, where the id does not say it (a demo way's id names its resident).
		...(r.key && r.mode && r.key !== r.mode ? { mode: r.mode } : {}),
		// What a card that lists the ways itself draws (board
		// zuidwaard/PtStart): the e-mail link's form, a demo card's lines.
		...(r.form ? { form: r.form, authBase: r.authBase, portal: r.portal } : {}),
		...(r.demo ? { demo: true } : {}),
		...(r.card && r.card.title ? { title: r.card.title } : {}),
		...(r.card && r.card.text ? { text: r.card.text } : {}),
	}))
}

/**
 * The authored props with the session and the portal's ways in after them.
 *
 * @param {object} vm The grid.
 * @param {object} props The authored props.
 * @return {object} The props with `signedIn` and `ways`.
 */
function withSignIn(vm, props) {
	return {
		...props,
		signedIn: vm.signedIn === true,
		ways: waysIn(vm.signInRoutes),
	}
}

/**
 * The news widgets read this portal's public news, and the article takes its
 * item from the route (site-school-blocks), after the authored props.
 *
 * @param {object} vm The grid.
 * @param {object} props The authored props.
 * @return {object} The props.
 */
function newsProps(vm, props) {
	return { ...props, portal: vm.portal, routeParam: vm.routeParam }
}

/**
 * The organisation filter reads the portal's organisation by name, not by
 * id (woo-search-names-the-organisation).
 *
 * @param {object|null} organisation The portal's organisation.
 * @return {object} The facet names.
 */
function organisationFacetNames(organisation) {
	if (!organisation?.id) {
		return {}
	}
	return { organization: { [organisation.id]: organisation.name } }
}

/**
 * What the host adds to a block's authored props, per widget key. Each entry
 * gets the grid and the authored props (without styling) and answers the
 * props the block mounts with. A key not listed here gets its authored props,
 * or `portal` too when it is in PORTAL_ONLY_WIDGETS.
 *
 * The rule throughout: what is data the host fetched, or a property of the
 * route or the site, comes from the host; the author supplies the wording.
 * Where the host value must not be overridable from page configuration it
 * comes AFTER the authored props.
 *
 * @spec openspec/changes/archive/2026-12-02-portal-theme-blocks-and-contributed-pages/specs/portaliq-cms/spec.md#requirement-blocks-must-take-their-data-as-props-and-nothing-else-req-ptb-007
 */
const HOST_PROPS = {
	markdown: (vm, props) => ({ source: props.markdown || '' }),

	// The menu block: the host supplies the groups and the route on screen,
	// after the authored props, so a placement can rename the landmark but
	// cannot change where the links lead (site-navigation-block).
	siteNavigation: (vm, props) => {
		const navigation = vm.navigation || {}
		return {
			label: navigation.label,
			toggleLabel: navigation.toggleLabel,
			...props,
			groups: navigation.groups || [],
			currentRoute: navigation.currentRoute || '/',
		}
	},

	// THE GLOSSARY'S ROWS ARE DATA, NOT PAGE CONFIGURATION. The terms live in
	// the portal's own store and this app already fetched them over the
	// public contract, so the host supplies the rows and the author the
	// wording; a block that fetched for itself could not render at a public
	// origin. Authored props win, so a page can override any label.
	glossary: (vm, props) => ({ terms: vm.glossary, ...props }),

	// SAME RULE, SECOND SUBJECT: the contributed surfaces are data the host
	// fetched over the public contract (ADR-046).
	contributions: (vm, props) => ({ contributions: vm.contributions, ...props }),

	// SAME RULE, THIRD SUBJECT. Which publication the detail block shows is a
	// property of the ROUTE, so `subjectId` comes after the authored props: a
	// placement cannot pin the page to one publication. Inline rather than
	// `withSignedIn()` from residentActions.js, which would pull that module
	// into the visitor's first-load entry (webpack.site.js budget). The two
	// opt-in publication features come from the site record, after the
	// authored props (publication-error-reports-and-withheld-notices).
	publicationDetail: (vm, props) => ({
		...props,
		subjectId: vm.routeParam,
		signedIn: vm.signedIn === true,
		publications: vm.publications,
		portal: vm.portal,
		organisationNames:
			organisationFacetNames(vm.organisation).organization || {},
	}),

	// A note learns whether someone is signed in and their name, after the
	// authored props, so a start card can say who is signed in (board
	// frankendesk/PtService) and a page cannot claim a session or a name.
	nlNote: (vm, props) => ({
		...props,
		signedIn: vm.signedIn === true,
		signedInName: vm.signedIn === true ? String(vm.signedInName || '') : '',
	}),

	// A records list opens the record its short path names
	// (`/bestuur/besluiten/<id>`), after the authored props
	// (short-paths-for-pages-and-records REQ-SRH-006).
	publicRecords: (vm, props) => ({ ...props, recordParam: vm.routeParam }),

	// The subject page takes its subject from the route, after the authored
	// props (home-and-theme-landing-pages REQ-HTL-002).
	nlSubjectLanding: (vm, props) => ({ ...props, routeParam: vm.routeParam }),

	// The search block learns the signed-in state the same way
	// (woo-journey-entry-points D1).
	federatedSearch: (vm, props) => ({
		...props,
		signedIn: vm.signedIn === true,
		searchInsideDocuments: vm.searchInsideDocuments !== false,
		facetNames: organisationFacetNames(vm.organisation),
	}),

	// SAME RULE, FOURTH SUBJECT. Which portal a form's UTM capture is scoped
	// to is a property of the SITE (see
	// LandingPageProvisioningService::buildBody()).
	form: (vm, props) => ({
		...props,
		portal: vm.portal,
		portalHelp: vm.portalHelp,
	}),

	// SAME RULE, FIFTH SUBJECT. The intake blocks ask this portal's
	// endpoints; the form block also takes the catalogue link's segment from
	// the route. Both after the authored props.
	intakeForm: (vm, props) => ({
		...props,
		portal: vm.portal,
		routeParam: vm.routeParam,
		portalHelp: vm.portalHelp,
	}),
	intakeCatalogue: withPortal,
	intakeStatus: withPortal,
	// The site search reads the content search of the portal shown
	// (site-wide-search).
	nlSiteSearch: withPortal,

	// SAME RULE, SIXTH SUBJECT. The languages on offer are the PORTAL's; see
	// languageNavProps().
	nlLanguageNav: (vm, props) => languageNavProps(props, vm.languages),

	// site-school-blocks: the news list reads this portal's news; the article
	// and the public detail also ask a visitor who is not signed in to sign
	// in first, and send them back.
	nlNewsList: newsProps,
	nlNewsArticle: (vm, props) => withSignIn(vm, newsProps(vm, props)),
	nlPublicDetail: (vm, props) => ({
		...withSignIn(vm, newsProps(vm, props)),
		audience: vm.audience || '',
	}),

	// portal-public-catalogue: the catalogue and a dated list that fills
	// itself from it read THIS portal's catalogue.
	nlCatalogue: withPortal,
	nlEventList: withPortal,
	nlPublicTable: withPortal,
	nlPlanCalculator: withPortal,
	// a-visitor-follows-a-job-by-reference-and-postcode: the answer asks THIS portal.
	nlLookupAnswer: withPortal,

	// site-shared-page-blocks: the nested grid gets the page's own props.
	sharedBlock: (vm, props) => ({
		...props,
		host: { ...vm.$props, widgets: undefined },
	}),

	// public-faq-and-product-finder: the FAQ reads this portal's entries for
	// the page on screen.
	nlFaqList: (vm, props) => ({
		...props,
		portal: vm.portal,
		currentRoute: (vm.navigation || {}).currentRoute || '',
	}),

	// The hero hands the portal on to the list beside it
	// (hero-on-the-school-boards); a hero without its own image shows the
	// portal's (portal-identity-from-the-admin REQ-PIA-002).
	// The blocks it stacks under its lead (board rijkshuisstijl/PtStart) and
	// the block beside it get what the host gives the same block on the page:
	// the sign-in its ways in.
	hero: (vm, props) => ({
		...heroWithPortalImage(props, vm.heroImage),
		...(Array.isArray(props.blocks)
			? {
					blocks: heroInnerBlocks(props.blocks).map((block) => ({
						widgetKey: block.widgetKey,
						props: Object.hasOwn(HOST_PROPS, block.widgetKey)
							? HOST_PROPS[block.widgetKey](
									vm,
									withoutStyling(block.props),
								)
							: withoutStyling(block.props),
					})),
				}
			: {}),
		// The block beside the text gets the same: a sign-in card there
		// (board frankendesk/PtStart) lists the portal's ways in.
		...(props.aside && Object.hasOwn(HOST_PROPS, props.aside.widgetKey)
			? {
					aside: {
						widgetKey: props.aside.widgetKey,
						props: HOST_PROPS[props.aside.widgetKey](
							vm,
							withoutStyling(props.aside.props || {}),
						),
					},
				}
			: {}),
		portal: vm.portal,
	}),

	// The host names the portal, the session and the ways in; the author
	// names the action and the wording (contactForm).
	// `attach` reads the visitor's own record, so a form that names one gets the
	// shell's signed-in data (client-environment-status REQ-CES-010); so does
	// `installed`, which disables the options the client already has (REQ-CPO-007).
	contactForm: (vm, props) => ({
		...withSignIn(vm, withPortal(vm, props)),
		mijn:
			(props?.attach || props?.installed) && vm.signedIn === true
				? vm.$props.mijn
				: null,
	}),

	// The report blocks file and read on THIS portal's report routes.
	report: withPortal,
	reportThread: withPortal,

	nlSignIn: withSignIn,
}

const FormBlock = defineAsyncComponent(() => import('./FormBlock.vue'))

/**
 * On demand too: the contributions list is one block on one kind of page,
 * and the same first-load budget applies.
 */
const ContributionsBlock = defineAsyncComponent(
	() => import('./ContributionsBlock.vue'),
)

/**
 * On demand as well: the three intake blocks live on the request pages only
 * (portal-intake-form-as-an-object, T09), and the first-load budget applies.
 */
const IntakeCatalogueBlock = defineAsyncComponent(
	() => import('./IntakeCatalogueBlock.vue'),
)
const ContactForm = defineAsyncComponent(() => import('./ContactForm.vue'))
const IntakeFormBlock = defineAsyncComponent(() => import('./IntakeFormBlock.vue'))
const ReportBlock = defineAsyncComponent(() => import('./ReportBlock.vue'))
const ReportThreadBlock = defineAsyncComponent(
	() => import('./ReportThreadBlock.vue'),
)
const PublicRecordsBlock = defineAsyncComponent(
	() => import('./PublicRecordsBlock.vue'),
)
const AssistantBlock = defineAsyncComponent(() => import('./AssistantBlock.vue'))
const IntakeStatusBlock = defineAsyncComponent(
	() => import('./IntakeStatusBlock.vue'),
)

/**
 * The widget keys this renderer will mount at a PUBLIC origin, mapped to the
 * component that renders each.
 *
 * ADR-084 §5: public exposure is opt-in and default-closed. It is an
 * allow-list, never a deny-list: a widget added to the shared catalog must not
 * become anonymously mountable simply by existing.
 *
 * THE MAP IS THE GATE. An earlier version of this component kept a separate
 * `Set` of allowed keys and then rendered on a hard-coded
 * `widgetKey === 'markdown'` check. The allow-list therefore decided nothing:
 * a mutation test that added `files` to it still passed, because the second
 * condition kept the placeholder in place. The gate looked like it was there
 * and was not. Keeping the decision and the rendering in ONE structure is what
 * makes it real — and what makes a mutation of it observable.
 *
 * CHAIN LINK 2 HAS LANDED. This file used to say the shared registry carried no
 * `public` flag, so a one-key map stood in for it. `@conduction/nextcloud-vue/public`
 * is that flag, expressed as a separate ENTRY POINT rather than a boolean:
 * everything reachable from it is verified — by a transitive import walk in the
 * library's own CI — to pull no `@nextcloud/*` runtime, which is precisely what
 * "safe to mount at a public origin" means here.
 *
 * That distinction is not academic. A DIRECT import check on the library's
 * existing widgets said 12 of 13 were clean; following relative imports through
 * the tree showed 12 of 13 reach `@nextcloud/l10n`, and one also reaches
 * `@nextcloud/vue`, `@nextcloud/auth` and `@nextcloud/event-bus`. A boolean
 * flag on the shared catalog would have been set from the first check.
 *
 * `markdown` stays owned here: it renders untrusted authored content and its
 * sanitisation posture is this app's decision, not a library default.
 *
 * `contributions` stays owned here for the same class of reason: a
 * contribution is portaliq's own contract (ADR-046), described by this app's
 * provider protocol rather than by the design system.
 *
 * `form` stays owned here too (landing-page-provisioning): it submits
 * through Portaliq's own anonymous contribution-create endpoint and is
 * described by this app's `form` schema, not the design system.
 */
/**
 * On demand as well: the menu block is placed on the pages of portals that
 * want a side menu (site-navigation-block), and the first-load budget applies.
 */
const SiteNavigationBlock = defineAsyncComponent(
	() => import('./SiteNavigationBlock.vue'),
)

/**
 * On demand too (site-shared-page-blocks): the nested grid of a shared block.
 */
const SharedBlock = defineAsyncComponent(() => import('./SharedBlock.vue'))

/**
 * THE NL DESIGN SYSTEM WIDGETS, one chunk each
 * (site-nlds-widget-palette REQ-SNW-011).
 *
 * Spread below under their own `nl`-prefixed keys, so the gate stays one
 * structure: a widget renders publicly if and only if it is in this map. The
 * loaders come from `src/site/widgets/index.js`, which is the only place a
 * widget is registered, and each import keeps its component and its CSS
 * package out of the site entry.
 *
 * @type {Record<string, object>}
 */
const nldsWidgets = Object.fromEntries(
	Object.entries(siteWidgetLoaders).map(([key, loader]) => [
		key,
		defineAsyncComponent(loader),
	]),
)

const PUBLIC_WIDGETS = {
	markdown: MarkdownBlock,
	// site-navigation-block: the portal's own navigation, which the shell
	// derives from the public menus and the signed-in navigation and hands
	// over as `navigation`; the block fetches nothing.
	siteNavigation: SiteNavigationBlock,
	// site-shared-page-blocks: the content API puts the block's widgets in the
	// placement; the block draws them as a nested grid. Lazy, like the menu.
	sharedBlock: SharedBlock,
	contributions: ContributionsBlock,
	// `federatedSearch` stays owned here rather than coming from the shared
	// registry, because what it is allowed to query is this app's decision.
	// It reads OpenCatalogi's `@PublicPage` federation endpoint and applies no
	// visibility rule of its own — the schema's authorization block, evaluated
	// by OpenRegister inside OpenCatalogi, is the only one. A block in the
	// shared catalog pointed at an arbitrary endpoint would make that
	// guarantee a property of page configuration instead of code.
	federatedSearch: FederatedSearchBlock,
	// Owned here for the same reason: it only calls this app's own public
	// reads and applies no visibility rule of its own (site-wide-search).
	nlSiteSearch: SiteSearchBlock,
	// Owned here for the same reason: it reads OpenCatalogi's public endpoint
	// and applies no visibility rule of its own.
	publicationDetail: PublicationDetailBlock,
	// landing-page-provisioning: submits through this app's OWN anonymous
	// contribution-create endpoint; see propsFor() for the portal it is
	// handed and buildBody() (LandingPageProvisioningService) for why its
	// fields/submitLabel/consentText arrive as authored props rather than a
	// second fetch.
	form: FormBlock,
	// portal-intake-form-as-an-object: the citizen's entry point. They call
	// this app's own intake endpoints, which apply the binding's sign-in level
	// and validate before anything is recorded; nothing here decides access.
	intakeCatalogue: IntakeCatalogueBlock,
	intakeForm: IntakeFormBlock,
	// A resident's question without a case (contact-page-question-form-and-not-found).
	contactForm: ContactForm,
	// search-assistant-from-public-content: only while the portal offers it, see
	// publicWidgetFor() and assistantAvailable().
	assistant: AssistantBlock,
	// site-member-voting-record-and-confidential-papers: a contributed public record list.
	publicRecords: PublicRecordsBlock,
	// intake-report-pages: a report without an account and its follow-up with
	// the receipt code. They call this app's own anonymous report routes and
	// send no traffic event.
	report: ReportBlock,
	reportThread: ReportThreadBlock,
	intakeStatus: IntakeStatusBlock,
	...nldsWidgets,
	...siteBlockRegistry,
	// After the spread, under the library's own key: `siteBlockIsBand('hero')`
	// still answers true, and the band keeps CnSiteHero's props while gaining
	// an eyebrow and capped calls to action (REQ-PTB-006, eed4c3b).
	hero: HeroBlock,
}

/**
 * The public vocabulary, as data.
 *
 * ONE STRUCTURE, TWO READERS. The map above is the gate — a widget renders at
 * a public origin if and only if it is in it — and the page designer has to
 * offer exactly that set as "safe to place here". Copying the key list into the
 * designer would create a second grammar that drifts from this one silently:
 * a block added here would go on rendering publicly while the designer went on
 * calling it unavailable, and neither side would be wrong on its own terms.
 *
 * So the designer reads THIS, derived from the same object the renderer
 * resolves against.
 *
 * @return {Array<string>} The widget keys that render at a public origin.
 */
export function publicWidgetKeys() {
	return Object.keys(PUBLIC_WIDGETS).filter(
		(key) => key !== 'assistant' || assistantAvailable(),
	)
}

/**
 * The component a public origin will mount for a widget key.
 *
 * @param {string} key The registry key.
 * @return {object|null} The component, or null when the key is not public.
 */
export function publicWidgetFor(key) {
	if (key === 'assistant' && !assistantAvailable()) {
		return null
	}

	return Object.hasOwn(PUBLIC_WIDGETS, key) ? PUBLIC_WIDGETS[key] : null
}

/**
 * The props a public origin hands a mounted widget, from its placement and the
 * host's context (`hostContext()` names the fields a host may give).
 *
 * @param {object} widget The placement.
 * @param {object} context The host's context; `portal` at least.
 * @return {object} The component props.
 * @spec openspec/changes/archive/2026-12-02-portal-theme-blocks-and-contributed-pages/specs/portaliq-cms/spec.md#requirement-blocks-must-take-their-data-as-props-and-nothing-else-req-ptb-007
 */
export function publicWidgetProps(widget, context) {
	// `style` and `class` never reach a block (REQ-PTB-007).
	const props = withoutStyling(widget.props)
	const key = widget.widgetKey

	if (Object.hasOwn(HOST_PROPS, key)) {
		return HOST_PROPS[key](context, props)
	}

	// The start tiles (site-nlds-widget-palette T10), the product
	// finder and the assistant read THIS portal and nothing else.
	if (PORTAL_ONLY_WIDGETS.has(key)) {
		return withPortal(context, props)
	}

	return props
}

export default {
	name: 'WidgetGrid',

	components: {
		ContributionsBlock,
		FormBlock,
		MarkdownBlock,
	},

	props: {
		/**
		 * The portal's hero image, resolved to its public address by the
		 * content API: a hero block without its own image shows it.
		 */
		heroImage: {
			type: String,
			default: '',
		},

		/**
		 * The page's aside column (`asideOf(page.body)`): a run of a main
		 * column beside an aside then gives the aside this fixed width.
		 */
		aside: {
			type: Object,
			default: null,
		},

		/**
		 * The room between the columns in pixels (`columnGapOf(page.body)`),
		 * or null for the set's own gap; an aside run keeps the aside's gap.
		 */
		columnGap: {
			type: Number,
			default: null,
		},

		/**
		 * The page's row bands (`rowBandsOf(page.body)`): rows painted edge
		 * to edge on a tone of the theme.
		 */
		rowBands: {
			type: Array,
			default: () => [],
		},

		/** Widget placements in the canonical manifest-v2 widgetEntry shape. */
		widgets: {
			type: Array,
			default: () => [],
		},

		/**
		 * The serving portal's slug, for a page that places a `form` block —
		 * scopes its UTM capture to this portal. Supplied by the host for the
		 * same reason `routeParam` is; see `propsFor()`.
		 */
		portal: {
			type: String,
			default: '',
		},

		/**
		 * The portal's glossary rows, for a page that places a `glossary`
		 * block. Fetched once by the host over the public contract; see
		 * `propsFor()` for why the block does not fetch its own.
		 */
		glossary: {
			type: Array,
			default: () => [],
		},

		/**
		 * The portal's contributed surfaces, for a page that places a
		 * `contributions` block. Supplied by the host for the same reason the
		 * glossary rows are; see `propsFor()`.
		 */
		contributions: {
			type: Array,
			default: () => [],
		},

		/**
		 * The trailing route segment when the route resolved to this page's
		 * PARENT — the publication id in `/publicatie/<id>`.
		 *
		 * Supplied by the host for the same reason the glossary rows are: a
		 * block that read `window.location` itself would work only at the one
		 * route an author happened to place it on.
		 */
		routeParam: {
			type: String,
			default: '',
		},

		/**
		 * Whether the shell holds a portal session. Handed to the search and
		 * publication blocks AFTER their authored props, so a page cannot
		 * switch the save actions on (woo-journey-entry-points D1).
		 */
		signedIn: {
			type: Boolean,
			default: false,
		},

		/** The session's audience, '' without a session; handed after the authored props. */
		audience: {
			type: String,
			default: '',
		},

		/** The signed-in visitor's name, '' without a session; handed to a note after the authored props. */
		signedInName: {
			type: String,
			default: '',
		},

		/**
		 * The site record's `publications`, `{errorReports, withheldNotices}`
		 * (publication-error-reports-and-withheld-notices).
		 */
		publications: {
			type: Object,
			default: null,
		},

		/** The portal's help details, offered as "Hulp nodig?" on a form. */
		portalHelp: {
			type: Object,
			default: null,
		},

		/**
		 * Whether the portal lets a search read inside public documents. Handed
		 * to the search block AFTER its authored props, so a page cannot
		 * switch it back on (portal-federated-search REQ-PFS-CONTENT-001).
		 */
		searchInsideDocuments: {
			type: Boolean,
			default: true,
		},

		/**
		 * The portal's organisation, `{id, name}`, from the site record.
		 * Handed to the search block AFTER its authored props.
		 */
		organisation: {
			type: Object,
			default: null,
		},

		/**
		 * The menu block's data: `{groups, currentRoute, label, toggleLabel}`,
		 * derived by the host from the menus and the signed-in navigation
		 * (src/site/lib/siteNavigation.js). Supplied by the host for the same
		 * reason the glossary rows are.
		 */
		navigation: {
			type: Object,
			default: () => ({}),
		},

		/**
		 * The language switch's data: `{locales, current}`, where `locales`
		 * are the portal's own, as `{locale, label, href}` entries
		 * (src/site/lib/languageNav.js). Supplied by the host for the same
		 * reason the glossary rows are: a placement must not offer a
		 * language the portal does not have.
		 */
		languages: {
			type: Object,
			default: () => ({}),
		},

		/**
		 * The portal's sign-in routes, `{mode, label, href}` as the shell
		 * derives them from `authentication.modes` (authApi.js
		 * signInRoutes). Handed to `nlSignIn` AFTER its authored props, so a
		 * page words the card but cannot add or change a way in
		 * (site-school-blocks).
		 */
		signInRoutes: {
			type: Array,
			default: () => [],
		},

		/**
		 * The signed-in shell's data for the Mijn omgeving widgets: `{api,
		 * contributions, nav, t, locale}`, null when signed out. Handed to
		 * those widgets AFTER their authored props, so a placement can name an
		 * app and a collection but never bring data, an endpoint or a subject
		 * of its own (site-nlds-widget-palette REQ-SNW-012).
		 */
		mijn: {
			type: Object,
			default: null,
		},
	},

	// `search` comes from the shared hero block, which renders a search box and
	// emits the term. Without this forward the box is INERT — it submits, the
	// event reaches this component, and nothing above ever hears it. Which route
	// a search goes to is the host's decision, not a block's.
	emits: ['navigate', 'search', 'subject'],

	computed: {
		/**
		 * The widget list split into alternating BANDS and RUNS.
		 *
		 * A band is emitted on its own so it can paint edge to edge; the
		 * widgets between bands are grouped into one grid inside one
		 * `.container`. Grouping matters: wrapping each cell in its own
		 * container would put every widget in a separate grid and destroy the
		 * 12-column placement they were authored against.
		 *
		 * Order is preserved exactly as authored — a band does not float to the
		 * top, it splits the page where the author put it.
		 *
		 * Each run carries its `rowOffset`, so a run below a band does not
		 * reserve rows for it (REQ-PTB-006).
		 *
		 * @return {Array} Alternating `{band: true, widget}` / `{band: false, widgets, rowOffset}` entries.
		 *
		 * @spec openspec/changes/archive/2026-12-02-portal-theme-blocks-and-contributed-pages/specs/portaliq-cms/spec.md#requirement-the-hero-must-cap-its-calls-to-action-and-keep-one-outline-entry-req-ptb-006
		 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-melding-may-be-an-amber-notice-and-two-meldingen-may-stand-as-halves
		 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-page-may-paint-rows-on-a-band-of-the-theme-req-rob-001
		 */
		runs() {
			const runs = runsFor(
				this.widgets,
				(key, widget) => this.isBand(key, widget),
				this.rowBands,
			)
			// Beside an aside, a row of two halves stands across the page.
			return this.aside === null ? runs : liftHalvesRows(runs)
		},
	},

	methods: {
		/**
		 * Hand a widget's search to the host, only when it is the typed
		 * words. A widget that does not declare `search` among its emits gets
		 * this listener on its root element, where the browser's own `search`
		 * event of an `<input type="search">` (fired on Enter) reached it and
		 * the site searched for "[object Event]".
		 *
		 * @param {*} query The words, or a browser event.
		 * @return {void}
		 * @spec openspec/specs/site-search/spec.md#requirement-enter-in-a-search-field-must-search-for-the-typed-words
		 */
		forwardSearch(query) {
			if (typeof query === 'string') {
				this.$emit('search', query)
			}
		},

		/**
		 * Whether a block is a full-bleed band that owns its own container.
		 *
		 * Answered by the LIBRARY rather than by a list here, so a block added
		 * upstream arrives with its layout contract instead of needing this app
		 * to learn about it separately.
		 *
		 * This app's own bands (ownBand) are answered here as well.
		 *
		 * @param {string} key The registry key.
		 * @param {object} [widget] The placement, for a band that is one on request.
		 * @return {boolean} True when it must not be wrapped in a grid cell.
		 *
		 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-page-body-must-be-either-a-widget-grid-or-markdown
		 * @spec openspec/specs/portaliq-cms/spec.md#requirement-link-columns-draw-a-heading-over-columns-of-links-on-a-band
		 */
		isBand(key, widget) {
			return siteBlockIsBand(key) || ownBand(key, widget)
		},

		/**
		 * The component that renders a widget key at a public origin.
		 *
		 * @param {string} key The registry key.
		 * @return {object|null} The component, or null when the key is not public.
		 *
		 * @spec openspec/specs/portaliq-cms/spec.md#requirement-only-explicitly-public-widgets-must-render-at-a-public-origin
		 */
		componentFor(key) {
			return publicWidgetFor(key)
		},

		/**
		 * The props handed to a mounted widget: a Mijn omgeving widget's own
		 * (site-nlds-widget-palette T9), every other widget's from `propsFor()`.
		 *
		 * @param {object} widget The placement.
		 * @return {object} The component props.
		 *
		 * @spec openspec/changes/archive/2026-11-30-site-nlds-widget-palette/specs/portaliq-cms/spec.md#requirement-a-mijn-omgeving-widget-must-show-only-the-visitors-own-data-req-snw-012
		 */
		widgetProps(widget) {
			if (SIGNED_IN_WIDGETS.includes(widget.widgetKey)) {
				return this.signedInProps(withoutStyling(widget.props))
			}
			return handsMijn(widget)
				? {
						...this.propsFor(widget),
						mijn: this.signedIn === true ? this.mijn : null,
					}
				: this.propsFor(widget)
		},

		/**
		 * The props of a Mijn omgeving widget: the authored ones, then the
		 * shell's signed-in data, the ways in, the page language and the
		 * route's record id, so none of those can be authored.
		 *
		 * @param {object} props The authored props.
		 * @return {object} The component props.
		 *
		 * @spec openspec/changes/archive/2026-11-30-site-nlds-widget-palette/specs/portaliq-cms/spec.md#requirement-a-mijn-omgeving-widget-must-show-only-the-visitors-own-data-req-snw-012
		 */
		signedInProps(props) {
			return {
				...props,
				mijn: this.signedIn === true ? this.mijn : null,
				signInRoutes: this.signInRoutes,
				locale: this.languages?.current || 'nl',
				routeParam: this.routeParam,
			}
		},

		/**
		 * The props handed to a mounted widget.
		 *
		 * Only the placement's declared `props` are passed through, never the
		 * placement itself: a widget has no business reading its own grid
		 * coordinates, and forwarding the whole entry would hand it whatever
		 * else an author happened to put there.
		 *
		 * @param {object} widget The placement.
		 * @return {object} The component props.
		 *
		 * @spec openspec/changes/archive/2026-12-02-portal-theme-blocks-and-contributed-pages/specs/portaliq-cms/spec.md#requirement-blocks-must-take-their-data-as-props-and-nothing-else-req-ptb-007
		 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-language-switch-offers-the-portals-locales-and-the-choice-reaches-the-content
		 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-sign-in-card-offers-the-portals-own-ways-in
		 * @spec openspec/specs/portal-federated-search/spec.md
		 */
		propsFor(widget) {
			return publicWidgetProps(
				widget,
				Object.hasOwn(HOST_PROPS, widget.widgetKey)
					? this.hostContext()
					: this,
			)
		},

		/**
		 * What the grid knows that a block may be handed: the HOST_PROPS
		 * builders read only this.
		 *
		 * @return {object} The grid's host values.
		 *
		 * @spec openspec/changes/archive/2026-12-02-portal-theme-blocks-and-contributed-pages/specs/portaliq-cms/spec.md#requirement-blocks-must-take-their-data-as-props-and-nothing-else-req-ptb-007
		 */
		hostContext() {
			return {
				portal: this.portal,
				signedIn: this.signedIn,
				signedInName: this.signedInName,
				audience: this.audience,
				signInRoutes: this.signInRoutes,
				routeParam: this.routeParam,
				navigation: this.navigation,
				glossary: this.glossary,
				contributions: this.contributions,
				publications: this.publications,
				portalHelp: this.portalHelp,
				searchInsideDocuments: this.searchInsideDocuments,
				organisation: this.organisation,
				languages: this.languages,
				heroImage: this.heroImage,
				$props: this.$props,
			}
		},

		/**
		 * Placeholder text for a widget that will not be mounted.
		 *
		 * @param {string} key The registry key.
		 * @return {string} The placeholder text.
		 *
		 * @spec openspec/specs/portaliq-cms/spec.md#requirement-only-explicitly-public-widgets-must-render-at-a-public-origin
		 */
		placeholderText(key) {
			return `Widget "${key}" is niet beschikbaar op een openbare pagina.`
		},

		/**
		 * Whether this run draws as main column and fixed aside.
		 *
		 * @param {object} run A run of ordinary widgets.
		 * @return {boolean}
		 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-page-may-give-its-aside-a-fixed-width
		 */
		asideRun(run) {
			return this.aside !== null && isAsideRun(run.widgets)
		},

		/**
		 * The run's grid columns: twelve, or the main column and the aside.
		 *
		 * @param {object} run A run of ordinary widgets.
		 * @return {object|null} The style bindings.
		 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-page-may-give-its-aside-a-fixed-width
		 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-page-may-name-the-room-between-its-columns
		 */
		gridStyle(run) {
			if (!this.asideRun(run)) {
				return this.columnGap === null
					? null
					: { columnGap: `${this.columnGap}px` }
			}
			return {
				gridTemplateColumns: `minmax(0, 1fr) ${this.aside.width}px`,
				columnGap: `${this.aside.gap}px`,
			}
		},

		/**
		 * The run's grid items: each widget in its own cell, or, beside an
		 * aside, each column between two full-width rows as one stack.
		 *
		 * @param {object} run A run of ordinary widgets.
		 * @return {Array<{gridColumn: string, gridRow: string, widgets: Array}>} The pieces.
		 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-page-may-give-its-aside-a-fixed-width
		 */
		piecesOf(run) {
			if (this.asideRun(run)) {
				return asideStacks(run.widgets)
			}
			return run.widgets.map((widget) => ({
				...cellStyle(widget, run.rowOffset),
				widgets: [widget],
			}))
		},
	},
}
</script>

<style scoped>
/* Rows on a band (rows-on-a-band): the run keeps its container, and its
   ground is drawn out to the viewport edge by a spread shadow clipped to the
   run's own height. */
.pq-row-band {
	/* A set may name the band's room above and under its rows (board kvk/PtStart: 48 and 56). */
	padding-block: var(--nldesign-website-band-padding-block-start, 40px)
		var(--nldesign-website-band-padding-block-end, 40px);
}

.pq-row-band--primary-light {
	background: var(--nldesign-color-primary-light, #e8edf6);
	box-shadow: 0 0 0 100vmax var(--nldesign-color-primary-light, #e8edf6);
	clip-path: inset(0 -100vmax);
}

/* A head on the page's surface (board conduction/PtDocuments): the band is
   white against the grey page ground and closes with a rule under it. */
.pq-row-band--surface {
	background: var(
		--nldesign-website-band-surface,
		var(--color-main-background, #ffffff)
	);
	box-shadow: 0 0 0 100vmax
		var(--nldesign-website-band-surface, var(--color-main-background, #ffffff));
	clip-path: inset(0 -100vmax -1px);
	position: relative;
}

/* The rule under the band, as wide as the window; the band's clip keeps its
   pixel. The layer is only as wide as the band and reaches the window edges
   with its shadow, clipped to its own pixel row: a layer set 100vmax past the
   band would widen the page's scroll area and scroll it sideways. */
.pq-row-band--surface::after {
	content: '';
	position: absolute;
	inset-inline: 0;
	inset-block-end: -1px;
	block-size: 1px;
	background: var(
		--nldesign-website-band-surface-rule,
		var(--color-border, #b6c2dd)
	);
	box-shadow: 0 0 0 100vmax
		var(--nldesign-website-band-surface-rule, var(--color-border, #b6c2dd));
	clip-path: inset(0 -100vmax);
}

/* Two halves (board commonground/PtSignIn): the ground is a layer as wide as
   the window behind the run, its left half one tone and its right half the
   other, split at the middle of the window. */
.pq-row-band--split {
	position: relative;
	isolation: isolate;
	clip-path: inset(0 -100vmax);
}

.pq-row-band--split::before {
	content: '';
	position: absolute;
	inset: 0 -100vmax;
	z-index: -1;
	background: linear-gradient(
		90deg,
		var(
				--nldesign-website-band-split-start,
				var(--nldesign-color-primary-light, #e8edf6)
			)
			50%,
		var(
				--nldesign-website-band-split-end,
				var(--nldesign-color-primary-light, #e8edf6)
			)
			50%
	);
}

.pq-grid {
	display: grid;
	grid-template-columns: repeat(12, 1fr);
	/* Matches the shared dashboard grid's row unit so a page authored against
	   that geometry is the same height here. */
	grid-auto-rows: minmax(20px, auto);
	/* A set may name the gap between cells (board kvk/PtStart: 20 between two blocks). */
	gap: var(--nldesign-website-grid-gap, 8px);
}

.pq-grid__stack {
	display: flex;
	flex-direction: column;
	gap: var(--nldesign-website-stack-gap, 1rem);
	min-width: 0;
}

/* One widget fills its grid area, so cards in a row stand equally tall. */
.pq-grid__stack--one > .pq-grid__cell {
	flex: 1 1 auto;
}

.pq-grid__cell {
	min-width: 0;
}

.pq-grid__placeholder {
	color: var(--pq-muted-color, #6b6b6b);
	font-style: italic;
	margin: 0;
}

@media (max-width: 768px) {
	/* Below the manifest grid's narrow breakpoint every cell is full width;
	   a 12-column layout on a phone is unreadable, and this is a public,
	   mobile-visited surface. */
	.pq-grid,
	.pq-grid__stack {
		display: block;
	}

	.pq-grid__cell {
		margin-bottom: 1rem;
	}
}
</style>
