<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<template>
	<!--
		THE SIGNED-IN AREA (`/mijn/...`). Signed out it is the way in: the
		portal's sign-in routes, and the dev login only where the server accepts
		it. Signed in it renders the page the menu entry names, through
		pages/registry.js, so a section whose page is not built yet still shows
		up and says so.
	-->
	<section
		class="container pq-account"
		:class="{
			'pq-account--with-menu': withMenu,
			'pq-account--form': formPage,
		}"
		data-testid="site-account">
		<!-- The resident's own menu, beside the content on every page of this
		     area once signed in (site-resident-menu REQ-SRM-002). -->
		<ResidentMenu
			v-if="withMenu"
			class="pq-account__menu"
			:groups="menuGroups"
			:currentRoute="menuRoute"
			:label="(portal && portal.accountLabel) || t('My area')"
			:showLabel="(portal && portal.accountLabel) || t('Menu of my area')"
			:card="menuCard"
			:newLabel="t('{count} new')"
			:hideLabel="t('Close the menu')"
			@navigate="$emit('navigate', $event)" />
		<div class="pq-account__content">
			<!-- For whom the resident acts, on Mijn overzicht; Mijn zaken
			     shows its own (site-mijn-omgeving REQ-SMO-008). First in the
			     column, above the e-mail prompt, as board MyOverview draws it
			     (zuiddrecht-resident-pages-match-the-boards 5.1); left out when
			     the portal puts the chooser in the header (App.vue). -->
			<ActingForBar
				v-if="isHome && !actingForInHeader"
				:t="t"
				:locale="locale"
				:name="residentName"
				:href="mandatesHref" />
			<!-- The ask for an e-mail address, in the content column and above
			     the page heading, so it lines up with the page it is about. On
			     the overview MijnHome places it itself, under the greeting band
			     (board conduction/PtHome draws nothing above the band). -->
			<slot v-if="!promptInHome" name="prompt" />
			<p v-if="!sessionKnown" class="utrecht-paragraph" role="status">
				{{ t('Loading…') }}
			</p>

			<div v-else-if="!session" data-testid="site-account-signin">
				<!-- The sign-in page as role cards, for a portal that writes them
				     (site-chrome-follows-the-design, G-18); loaded on demand. -->
				<SignInPage
					v-if="signInDesigned"
					:routes="signInRoutes"
					:page="signInPageText"
					:welcomeLabel="t('Welcome')"
					:demoLabel="t('Only on this demo. No password is asked.')"
					:introLabel="t('Log in to view your information.')"
					:lostPasswordLabel="t('Forgot your password?')"
					:registerLabel="t('Create an account')"
					:followCaseHref="ways.reference ? '#pq-way-in-reference' : ''"
					:followCaseLabel="
						(waysT || t)('Follow a case with its case number')
					"
					:noWayLabel="
						t('No login method is configured for this organisation yet.')
					" />
				<template v-else>
					<h1 class="utrecht-heading-2">
						{{ t('Welcome') }}
					</h1>
					<p class="utrecht-paragraph">
						{{ t('Log in to view your information.') }}
					</p>
					<ul v-if="signInRoutes.length" class="pq-account__ways-in">
						<li v-for="way in signInRoutes" :key="way.key || way.mode">
							<EmailLinkForm
								v-if="way.form === 'email-link'"
								:authBase="way.authBase"
								:portal="way.portal"
								:label="way.label" />
							<a
								v-else
								class="utrecht-button-link utrecht-button-link--html-a utrecht-button-link--primary-action"
								:href="way.href"
								:data-mode="way.mode"
								data-testid="site-account-signin-route">
								{{ way.label }}
							</a>
							<a
								v-if="way.lostPasswordUrl"
								class="utrecht-link pq-account__lost-password"
								:href="way.lostPasswordUrl"
								data-testid="site-signin-lost-password">
								{{ t('Forgot your password?') }}
							</a>
							<a
								v-if="way.registerUrl"
								class="utrecht-link pq-account__lost-password"
								:href="way.registerUrl"
								data-testid="site-signin-register">
								{{ t('Create an account') }}
							</a>
						</li>
					</ul>
					<p v-else class="utrecht-paragraph">
						{{
							t(
								'No login method is configured for this organisation yet.',
							)
						}}
					</p>
				</template>
				<button
					v-if="devLogin"
					type="button"
					class="utrecht-button utrecht-button--secondary-action"
					data-testid="site-devlogin"
					@click="$emit('devlogin')">
					{{ t('Dev-login (test)') }}
				</button>
				<p v-if="devError" class="utrecht-paragraph" role="alert">
					{{ devError }}
				</p>
				<!-- The doors besides the sign-in buttons, only where they lead
			     somewhere (identity-ways-in-screens REQ-IWI-005). -->
				<WaysIn
					v-if="ways.register || ways.reference"
					:ways="ways"
					:authBase="authBase"
					:portal="portalSlug"
					:t="waysT || t" />
			</div>

			<p v-else-if="loading" class="utrecht-paragraph" role="status">
				{{ t('Loading…') }}
			</p>

			<p
				v-else-if="nav.length === 0"
				class="utrecht-paragraph"
				data-testid="site-account-empty">
				{{ t('No contributions to show yet.') }}
			</p>

			<!-- `/mijn` itself: the resident's home, loaded on demand
			     (site-mijn-omgeving-components REQ-SMO-007, design D4). -->
			<template v-else-if="isHome">
				<PageHelp v-if="sectionHelpText" :text="sectionHelpText" />
				<component
					:is="homeComponent"
					v-if="homeComponent"
					:session="session"
					:portal="portal"
					:nav="nav"
					:contributions="contributions"
					:api="api"
					:takeTasks="takeTasks"
					:t="t"
					:locale="locale"
					@navigate="$emit('navigate', $event)">
					<template #prompt>
						<slot name="prompt" />
					</template>
				</component>
				<p v-else class="utrecht-paragraph" role="status">
					{{ t('Loading…') }}
				</p>
			</template>

			<template v-else-if="entry">
				<!-- The portal's eyebrow and lede around the title (pageHeads,
				     boards conduction/PtDocuments, PtMessages), and its buttons
				     beside them (board commonground/PtTickets). Without buttons
				     the wrapper draws no box of its own. -->
				<div
					class="pq-account__head"
					:class="{ 'pq-account__head--actions': headButtons.length > 0 }">
					<div class="pq-account__head-words">
						<p
							v-if="!ownsHeading && !pageTitled && headEyebrow"
							class="pq-account__eyebrow"
							data-testid="site-account-eyebrow">
							{{ headEyebrow }}
						</p>
						<h1
							v-if="!ownsHeading && !pageTitled"
							id="site-account-title"
							class="utrecht-heading-2"
							data-testid="site-account-title">
							{{ headTitle }}
						</h1>
						<p
							v-if="!ownsHeading && !pageTitled && headLede"
							class="utrecht-paragraph pq-account__lede"
							data-testid="site-account-lede">
							{{ headLede }}
						</p>
					</div>
					<div
						v-if="headButtons.length > 0"
						class="pq-account__head-actions"
						data-testid="site-account-head-actions">
						<button
							v-for="button in headButtons"
							:key="
								(button.action || button.route || button.hostField)
								+ button.label
							"
							type="button"
							class="utrecht-button"
							:class="[
								button.tone === 'primary'
									? 'utrecht-button--primary-action'
									: 'utrecht-button--secondary-action',
								{
									'utrecht-button--danger':
										button.tone === 'danger',
								},
							]"
							@click="pressHeadButton(button)">
							<!-- The button's icon (pageHeads `icon`, board
							     conduction/PtTickets): decorative, the words
							     carry the meaning. -->
							<PathGlyph
								v-if="headIconPath(button)"
								class="pq-account__head-action-icon"
								data-testid="site-account-head-action-icon"
								:d="headIconPath(button)" />
							{{ button.label }}
						</button>
					</div>
				</div>
				<!-- The portal's tabs to the page's sibling pages (pageHeads
				     `tabs`, board commonground/PtInvoices "Facturen",
				     "Contract en afspraken"); the current one is marked. -->
				<nav
					v-if="headTabs.length > 0 && !ownsHeading && !pageTitled"
					class="pq-account__tabs"
					:aria-label="t('Pages')"
					data-testid="site-account-head-tabs">
					<a
						v-for="tab in headTabs"
						:key="tab.route"
						class="pq-account__tab"
						:class="{ 'pq-account__tab--current': tab.current }"
						:href="tabHref(tab.route)"
						:aria-current="tab.current ? 'page' : null"
						@click.prevent="$emit('navigate', tab.route)">
						{{ tab.label }}
						<span
							v-if="tab.number"
							class="pq-account__tab-count"
							data-testid="site-account-head-tab-count"
							>{{ tab.number }}</span
						>
					</a>
				</nav>
				<PageHelp
					v-if="sectionHelpText && !pageTitled"
					:text="sectionHelpText" />
				<!-- A page the login is too low for: which login reaches it
				     (site-member-voting-record-and-confidential-papers REQ-SCR-004). -->
				<StepUpPrompt
					v-if="entry.stepUp"
					:stepUp="entry.stepUp"
					:routes="signInRoutes"
					:t="t" />
				<p v-else-if="pageLoading" class="utrecht-paragraph" role="status">
					{{ t('Loading…') }}
				</p>
				<component
					:is="pageComponent"
					v-else-if="pageComponent"
					:key="entry.key"
					ref="page"
					v-bind="pageProps"
					@navigate="$emit('navigate', $event)"
					@unread="$emit('unread', $event)"
					@refresh="$emit('refresh')"
					@titled="pageTitled = $event === true"
					@claimed="$emit('claimed')"
					@removed="$emit('signout')" />
			</template>
		</div>
	</section>
</template>

<script>
import { defineAsyncComponent, markRaw } from 'vue'
import PlaceholderPage from '../pages/PlaceholderPage.vue'
import PathGlyph from './PathGlyph.vue'
import ResidentMenu from './ResidentMenu.vue'
import WaysIn from './WaysIn.vue'
import { navKeyFor, OPEN_STORAGE_KEY } from '../../shared/openRecord.js'
import {
	ACCOUNT_ROUTE,
	recordIdOfRoute,
	routeForNav,
} from '../../shared/portalNav.js'
import { sectionOf } from '../lib/help.js'
import {
	countedTabs,
	filledHead,
	headIconPath,
	hostHeadButtons,
	listHeadOf,
	pageHeadFor,
	tabRowMenuRoute,
	withHostButtons,
} from '../lib/pageHead.js'
import { menuCurrentRoute } from '../lib/residentMenu.js'
import { authenticationIn } from '../lib/signInText.js'
import { isFormPage, pageOwnsHeading, sitePageLoader } from '../pages/registry.js'
import { eyebrowLine } from '../widgets/nlHeading/eyebrow.js'
import { ownCollection, ownRows } from '../widgets/ownData.js'
import { personOf } from './chrome/person.js'
import { portalTextIn } from './mijn/greeting.js'
import { siteHref } from './mijn/siteHref.js'

// The sign-in links are button links. Without this stylesheet their classes
// name nothing and the browser draws its own blue link.
import '@utrecht/button-link-css/dist/index.css'

/**
 * The names a component declares as props, whether as an array or an object.
 *
 * @param {object} component The component.
 * @return {Array<string>} The prop names.
 */
function declaredProps(component) {
	const props = component && component.props
	if (Array.isArray(props)) {
		return props
	}
	return props ? Object.keys(props) : []
}

/**
 * The signed-in area of the site renderer.
 *
 * @spec openspec/changes/archive/2026-11-12-portal-shared-runtime/specs/portal-shared-runtime/spec.md#requirement-the-portal-must-boot-the-shared-runtime-and-ship-no-react
 */
export default {
	name: 'AccountArea',

	components: {
		PathGlyph,
		PageHelp: defineAsyncComponent(() => import('./PageHelp.vue')),
		// Loaded only while the resident acts for someone else.
		ActingForBar: defineAsyncComponent(() => import('./mijn/ActingForBar.vue')),
		// Loaded only on a portal that writes its sign-in cards.
		SignInPage: defineAsyncComponent(() => import('./chrome/SignInPage.vue')),
		ResidentMenu,
		WaysIn,
		// On demand: the form only shows when the instance switch is on.
		EmailLinkForm: defineAsyncComponent(() => import('./EmailLinkForm.vue')),
		// Only on a page the login is too low for.
		StepUpPrompt: defineAsyncComponent(() => import('./mijn/StepUpPrompt.vue')),
	},

	props: {
		/** Whether the session has been read; until then nothing is decided. */
		sessionKnown: { type: Boolean, default: false },
		/** The resident's session, or null. */
		session: { type: Object, default: null },
		/** Whether the contributions are still loading. */
		loading: { type: Boolean, default: false },
		/** The signed-in navigation. */
		nav: { type: Array, default: () => [] },
		/** The entry the route names, or null. */
		entry: { type: Object, default: null },
		/** The contributions aggregate, or null. */
		contributions: { type: Object, default: null },
		/** The shared portal API bound to the site's bearer. */
		api: { type: Object, default: null },
		/** Hands out the overview's tasks read once, started beside the account (or null). */
		takeTasks: { type: Function, default: null },
		/** The portal's sign-in routes. */
		signInRoutes: { type: Array, default: () => [] },
		/** The doors besides the sign-in buttons, from waysInFrom(). */
		ways: {
			type: Object,
			default: () => ({
				register: false,
				reference: false,
				emailSignIn: '',
				referenceCaseTypes: [],
			}),
		},

		/** The translator of the ways in, or null for the site's. */
		waysT: { type: Function, default: null },
		/** The portal API base (`.../portal/api`), for the ways in. */
		authBase: { type: String, default: '' },
		/** The serving portal's slug, or ''. */
		portalSlug: { type: String, default: '' },
		/** Whether the server accepts the dev login. */
		devLogin: { type: Boolean, default: false },
		/** Why the dev login did not work, or ''. */
		devError: { type: String, default: '' },
		/** The site translator. */
		t: { type: Function, required: true },
		/** The site language. */
		locale: { type: String, default: 'nl' },
		/** The portal record from the content API. */
		portal: { type: Object, default: null },
		/** The resident menu's groups, from residentMenuGroups(); empty shows none. */
		menuGroups: { type: Array, default: () => [] },
		/** The route on screen, to mark the current item in the menu. */
		currentRoute: { type: String, default: '' },
	},

	emits: ['devlogin', 'navigate', 'unread', 'refresh', 'claimed', 'signout'],

	data() {
		return {
			// The page module for the entry on screen, loaded on demand, and
			// whether it is still loading. Loaded here rather than through
			// defineAsyncComponent so the props it declares are known: a page
			// gets only those, and nothing lands on its DOM as an attribute.
			pageComponent: null,
			pageLoading: false,
			// The `/mijn` home, loaded the first time it is opened.
			homeComponent: null,
			// Whether the page on screen shows its own h1 (an open item's
			// title), so the area's heading and help stay out.
			pageTitled: false,
			// The visitor's own rows per collection a page head names
			// (pageHeads `rows`), read once per page and visitor.
			headRowsRead: [],
		}
	},

	computed: {
		/**
		 * The menu item to mark: the route's own, or on a page one level
		 * deeper (a case opened from "Mijn zaken") the item it belongs to.
		 *
		 * @return {string} The route.
		 * @spec openspec/specs/site-resident-menu/spec.md#requirement-a-portal-may-lay-out-the-resident-menu-and-its-cases-page
		 */
		menuRoute() {
			return menuCurrentRoute(
				tabRowMenuRoute(this.currentRoute, this.portal?.pageHeads),
				{
					groups: this.menuGroups,
					nav: this.nav,
					contributions: this.contributions,
				},
			)
		},

		/**
		 * The portal's head for a page that owns its heading (a record page
		 * whose record's name is the h1): the page draws these words and
		 * buttons around its list title itself, or null.
		 *
		 * @return {{eyebrow: string, lede: string, title: string, actions: Array<object>}|null} The head.
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-record-head-may-carry-buttons-that-open-a-call-to-action-of-the-page
		 */
		ownedListHead() {
			const owned = this.ownsHeading && !this.pageTitled ? this.pageHead : null
			const head = owned ? { ...owned, eyebrow: this.headEyebrow } : null
			return head
				? listHeadOf(
						withHostButtons(head, this.headRowsRead),
						this.headLede,
						this.headFilled.title,
					)
				: null
		},

		/**
		 * The portal's buttons beside the page title (pageHeads `actions`):
		 * none where the page draws its own heading.
		 *
		 * @return {Array<{action: string, label: string, tone: string}>} The buttons.
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-record-head-may-carry-buttons-that-open-a-call-to-action-of-the-page
		 */
		headButtons() {
			if (this.ownsHeading || this.pageTitled) {
				return []
			}
			// A button that opens a host of the visitor's own row (board
			// conduction/PtEnvironment "Open de omgeving") is left out until
			// that row holds one.
			return hostHeadButtons(this.pageHead?.actions, this.headRowsRead)
		},

		/**
		 * The portal's tabs under the page head (pageHeads `tabs`, board
		 * commonground/PtInvoices), or none.
		 *
		 * @return {Array<{route: string, label: string, current: boolean}>}
		 * @spec openspec/changes/page-head-tab-count/specs/portal-contribution-contract/spec.md#requirement-a-page-head-tab-may-show-a-count-of-the-visitors-own-rows
		 */
		headTabs() {
			return countedTabs(this.pageHead?.tabs || [], {
				head: this.pageHead,
				rows: this.headRowsRead,
			})
		},

		/**
		 * @return {{organisationName: string, personName: string}} What a page head's eyebrow may name.
		 * @spec openspec/changes/account-eyebrow-person-name/tasks.md#task-1
		 */
		eyebrowNames() {
			const session = this.session || {}
			return {
				organisationName: session.organisationName || '',
				personName: session.displayName || session.name || '',
			}
		},

		/**
		 * The portal's eyebrow and lede for the page on screen (pageHeads), or null.
		 *
		 * @return {{eyebrow: string, lede: string}|null} The words.
		 * @spec openspec/changes/account-eyebrow-person-name/tasks.md#task-1
		 */
		pageHead() {
			const head = pageHeadFor(this.portal?.pageHeads, this.entry, this.locale)
			// The eyebrow may name the signed-in organisation (board
			// conduction/PtMessages 'Berichten · Gemeente Zuiddrecht').
			return head && head.eyebrow
				? {
						...head,
						eyebrow: eyebrowLine(head.eyebrow, this.eyebrowNames),
					}
				: head
		},

		/**
		 * The page head's title and lede filled from the visitor's own rows
		 * (board commonground/PtInvoices "€ 1.340 per maand").
		 *
		 * @return {{title: string, lede: string}} The filled words, '' where nothing filled.
		 * @spec openspec/changes/page-head-from-rows/specs/portal-contribution-contract/spec.md#requirement-a-page-head-may-fill-its-title-and-lede-from-the-visitors-own-rows
		 */
		headFilled() {
			return filledHead(this.pageHead, this.headRowsRead, this.locale)
		},

		/**
		 * The page title: the head's filled title, else the entry's label.
		 *
		 * @return {string} The title.
		 * @spec openspec/changes/page-head-from-rows/specs/portal-contribution-contract/spec.md#requirement-a-page-head-may-fill-its-title-and-lede-from-the-visitors-own-rows
		 */
		headTitle() {
			return this.headFilled.title || this.entry?.label || ''
		},

		/**
		 * The eyebrow: the head's filled eyebrow (board conduction/PtEnvironment
		 * "Omgeving · zuiddrecht.conduction.cloud"), else its plain one, else ''.
		 *
		 * @return {string} The eyebrow.
		 * @spec openspec/changes/page-head-eyebrow-from-rows/specs/portal-contribution-contract/spec.md#requirement-a-page-head-may-fill-its-eyebrow-from-the-visitors-own-rows
		 */
		headEyebrow() {
			return this.headFilled.eyebrow || this.pageHead?.eyebrow || ''
		},

		/**
		 * The lede: the head's filled lede, else its plain lede, else ''.
		 *
		 * @return {string} The lede.
		 * @spec openspec/changes/page-head-from-rows/specs/portal-contribution-contract/spec.md#requirement-a-page-head-may-fill-its-title-and-lede-from-the-visitors-own-rows
		 */
		headLede() {
			return this.headFilled.lede || this.pageHead?.lede || ''
		},

		/**
		 * What reads the head's rows: the page key, the collections and
		 * whether the contributions are in, so a change reads again.
		 *
		 * @return {string} The key.
		 */
		headRowsKey() {
			const rows = this.pageHead?.rows || []
			return rows.length > 0 && this.api && this.contributions
				? JSON.stringify([this.entry?.key || '', rows])
				: ''
		},

		/**
		 * The help text of the part of Mijn omgeving on screen, or ''.
		 *
		 * @return {string} The text.
		 * @spec openspec/changes/archive/2026-11-25-help-texts-and-form-help/specs/site-help-texts/spec.md#requirement-a-page-and-each-part-of-mijn-omgeving-can-carry-a-help-text-req-htf-002
		 */
		sectionHelpText() {
			const section = sectionOf(this.entry, this.isHome)
			const texts = (this.portal && this.portal.sectionHelp) || {}
			return section && typeof texts[section] === 'string'
				? texts[section]
				: ''
		},

		/**
		 * The card at the top of the resident menu: whom the resident acts for,
		 * when the session acts for an organisation and the portal names the
		 * card's label (resident-menu-badges-and-cards, G-06).
		 *
		 * @return {object|null} `{label, title}`.
		 *
		 * @spec openspec/specs/site-resident-menu/spec.md#requirement-the-menu-may-open-with-whom-the-resident-acts-for
		 */
		menuCard() {
			const menu = this.portal?.residentMenu
			const label = portalTextIn(
				menu?.cardLabel,
				menu?.cardLabels,
				this.locale,
			)
			const title = this.session?.organisationName
			return label && title ? { label, title } : null
		},

		/**
		 * The portal's sign-in page text, or an empty object.
		 *
		 * @return {object} `authentication.signInPage`.
		 *
		 * @spec openspec/specs/site-chrome/spec.md#requirement-the-sign-in-page-must-offer-each-way-in-as-a-card-for-its-role
		 */
		signInPageText() {
			return (
				authenticationIn(this.portal?.authentication, this.locale).signInPage
				|| {}
			)
		},

		/**
		 * Whether the portal wrote its sign-in page: page text or a card for
		 * one of its ways in. Otherwise the plain list of buttons stays.
		 *
		 * @return {boolean}
		 *
		 * @spec openspec/specs/site-chrome/spec.md#requirement-the-sign-in-page-must-offer-each-way-in-as-a-card-for-its-role
		 */
		signInDesigned() {
			return (
				Object.keys(this.signInPageText).length > 0
				|| this.signInRoutes.some((way) => way.card)
			)
		},

		/**
		 * Whether the resident menu shows: signed in, with groups to show.
		 * Signed out this area is the way in and keeps its full width.
		 *
		 * @return {boolean} True when the menu shows.
		 *
		 * @spec openspec/specs/site-resident-menu/spec.md#requirement-the-residents-own-items-must-sit-in-a-menu-beside-the-content-req-srm-002
		 */
		withMenu() {
			return (
				Boolean(this.session) && this.menuGroups.length > 0 && !this.formPage
			)
		},

		/**
		 * Whether the page on screen is one form and nothing else.
		 *
		 * @return {boolean}
		 * @spec exclude layout of a page that is only a form, as the Mijn form boards draw it
		 */
		formPage() {
			return Boolean(this.session) && isFormPage(this.entry)
		},

		/**
		 * @return {string} The resident's name, '' when unknown.
		 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-the-resident-must-see-and-switch-for-whom-they-act-req-smo-008
		 */
		residentName() {
			return personOf(this.session)?.name || ''
		},

		/**
		 * @return {boolean} Whether the portal puts the acting-for chooser in the header instead.
		 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-the-resident-must-see-and-switch-for-whom-they-act-req-smo-008
		 */
		actingForInHeader() {
			return this.portal?.residentMenu?.actingForInHeader === true
		},

		/**
		 * @return {string} Where the resident arranges access to cases, '' when the portal names none.
		 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-the-resident-must-see-and-switch-for-whom-they-act-req-smo-008
		 */
		mandatesHref() {
			return String(this.portal?.myCases?.mandatesHref || '')
		},

		/**
		 * @return {boolean} Whether the page on screen shows its own h1.
		 *
		 * @spec openspec/changes/archive/2026-11-12-portal-shared-runtime/specs/portal-shared-runtime/spec.md#requirement-the-portal-must-boot-the-shared-runtime-and-ship-no-react
		 */
		/**
		 * Whether `/mijn` itself is on screen, signed in with something to
		 * show: then the home renders instead of a page.
		 *
		 * @return {boolean}
		 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-mijn-must-open-on-what-the-resident-still-has-to-do-req-smo-007
		 */
		isHome() {
			return (
				Boolean(this.session)
				&& this.nav.length > 0
				&& this.currentRoute === ACCOUNT_ROUTE
			)
		},

		/**
		 * Whether the overview places the e-mail prompt itself (MijnHome's
		 * `prompt` slot, under the greeting band). The placeholder a failed
		 * load falls back to has no such slot, so the prompt then stays on top.
		 *
		 * @return {boolean}
		 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-mijn-must-open-on-what-the-resident-still-has-to-do-req-smo-007
		 */
		promptInHome() {
			return this.isHome && this.homeComponent !== PlaceholderPage
		},

		ownsHeading() {
			return pageOwnsHeading(this.entry)
		},

		/**
		 * The page contract (pages/registry.js), narrowed to what the page
		 * on screen declares.
		 *
		 * @return {object} The props.
		 *
		 * @spec openspec/changes/archive/2026-11-12-portal-shared-runtime/specs/portal-shared-runtime/spec.md#requirement-the-portal-must-boot-the-shared-runtime-and-ship-no-react
		 */
		pageProps() {
			const contract = { ...this.pageData, ...this.pageRoutes }
			const wanted = declaredProps(this.pageComponent)
			return Object.fromEntries(
				Object.entries(contract).filter(([name]) => wanted.includes(name)),
			)
		},

		/**
		 * The data half of the page contract: the entry, the session and
		 * what the portal holds.
		 *
		 * @return {object} The data props.
		 * @spec openspec/changes/archive/2026-11-12-portal-shared-runtime/specs/portal-shared-runtime/spec.md#requirement-the-portal-must-boot-the-shared-runtime-and-ship-no-react
		 */
		pageData() {
			return {
				entry: this.entry,
				page: this.entry && this.entry.page,
				contribution: this.entry && this.entry.contribution,
				api: this.api,
				session: this.session,
				portal: this.portal,
				contributions: this.contributions,
				nav: this.nav,
				t: this.t,
				locale: this.locale,
				closedMarker: this.contributions?.cases?.closedMarker === true,
			}
		},

		/**
		 * The route half of the page contract: how the page navigates and
		 * what the route and the head hand it.
		 *
		 * @return {object} The route props.
		 * @spec openspec/changes/archive/2026-11-12-portal-shared-runtime/specs/portal-shared-runtime/spec.md#requirement-the-portal-must-boot-the-shared-runtime-and-ship-no-react
		 */
		pageRoutes() {
			return {
				navigate: (target) => this.$emit('navigate', target),
				canOpen: (target) => navKeyFor(this.nav, target) !== null,
				openCase: (target, row) => this.openCase(target, row),
				caseRoute: (target) => this.caseRoute(target),
				// The record a route chooses on a record page
				// (site-mijn-omgeving-components REQ-SMO-008).
				routeRecordId: recordIdOfRoute(this.currentRoute),
				// The route on screen, for a page with a list one segment
				// deeper (life-domain-theme-pages T05b).
				currentRoute: this.currentRoute,
				// The head's button actions: an 'export' there is the
				// table's export, drawn once (board conduction/PtTickets).
				headActions: this.headButtons
					.map((button) => button.action)
					.filter(Boolean),

				// A page that owns its heading draws the portal's head
				// itself while it lists (board conduction/PtTickets).
				listHead: this.ownedListHead,
			}
		},
	},

	watch: {
		isHome: {
			immediate: true,
			/**
			 * Load the home the first time `/mijn` itself is on screen.
			 *
			 * @param {boolean} home Whether `/mijn` itself is on screen.
			 * @return {void}
			 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-mijn-must-open-on-what-the-resident-still-has-to-do-req-smo-007
			 */
			handler(home) {
				if (home && !this.homeComponent) {
					import('./mijn/MijnHome.vue')
						.then((module) => {
							this.homeComponent = markRaw(module.default || module)
						})
						.catch(() => {
							this.homeComponent = markRaw(PlaceholderPage)
						})
				}
			},
		},

		entry: {
			immediate: true,
			handler() {
				this.loadPage()
			},
		},

		headRowsKey: {
			immediate: true,
			handler() {
				this.loadHeadRows()
			},
		},
	},

	methods: {
		/**
		 * Read the first own rows of each collection the page head names,
		 * through the subject-scoped api; a collection the visitor has no
		 * contribution for, or a failed read, gives no rows.
		 *
		 * @return {Promise<void>}
		 * @spec openspec/changes/page-head-from-rows/specs/portal-contribution-contract/spec.md#requirement-a-page-head-may-fill-its-title-and-lede-from-the-visitors-own-rows
		 */
		async loadHeadRows() {
			const key = this.headRowsKey
			this.headRowsRead = []
			if (key === '') {
				return
			}
			const all = this.contributions
			const mijn = {
				api: this.api,
				contributions: Array.isArray(all) ? all : all?.contributions || [],
			}
			const read = await Promise.all(
				this.pageHead.rows.map((one) => {
					const collection = ownCollection(mijn, one.app, one.collection)
					return collection ? ownRows(mijn, collection) : null
				}),
			)
			if (key === this.headRowsKey) {
				this.headRowsRead = read
			}
		},

		/**
		 * The path of a head button's icon, empty when it names none or one
		 * the portal does not know.
		 *
		 * @param {{icon?: string}} button The head button.
		 * @return {string} The SVG path data.
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-page-head-button-may-carry-an-icon
		 */
		headIconPath(button) {
			return headIconPath(button)
		},

		/**
		 * A head button: one with a call to action opens it, one with only a
		 * route opens that page of the site (board commonground/PtInvoices
		 * "Pakket wijzigen" opens the order page).
		 *
		 * @param {{action: string, route?: string}} button The head button.
		 * @return {void}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-page-head-button-may-open-a-page-of-the-site
		 */
		/**
		 * A tab's real address, so it opens in a new tab as well.
		 *
		 * @param {string} route The tab's route.
		 * @return {string} The address.
		 */
		tabHref(route) {
			return siteHref(route)
		},

		/**
		 * A button beside the title opens what it names: the host of the
		 * visitor's own row in a new tab (hostField), a call to action of the
		 * page, or a page of the site.
		 *
		 * @param {{href?: string, action?: string, route?: string}} button The button pressed.
		 * @return {void}
		 * @spec openspec/changes/page-head-eyebrow-from-rows/specs/portal-contribution-contract/spec.md#requirement-a-page-head-button-may-open-the-host-the-visitors-own-row-holds
		 */
		pressHeadButton(button) {
			if (button.href) {
				window.open(button.href, '_blank', 'noopener,noreferrer')
				return
			}
			if (button.action) {
				this.openHeadAction(button.action, button)
				return
			}
			if (button.route) {
				this.$emit('navigate', button.route)
			}
		},

		/**
		 * A button beside the title opens the call to action it names, as the
		 * page's own buttons for that action do (board commonground/PtTickets
		 * "Ticket aanmaken" opens the "Nieuw ticket" form).
		 *
		 * @param {string} action The call to action.
		 * @param {object|null} button The button pressed, whose `fromRow` may name the row an action opens on.
		 * @return {void}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-record-head-may-carry-buttons-that-open-a-call-to-action-of-the-page
		 */
		openHeadAction(action, button = null) {
			const page = this.$refs.page
			if (page && typeof page.openFromAction === 'function') {
				page.openFromAction(action, null, button)
			}
		},

		/**
		 * Load the component for the entry on screen: the registered page,
		 * else the placeholder.
		 *
		 * @return {Promise<void>} Resolves when the page is set.
		 *
		 * @spec openspec/changes/archive/2026-11-12-portal-shared-runtime/specs/portal-shared-runtime/spec.md#requirement-the-portal-must-boot-the-shared-runtime-and-ship-no-react
		 */
		async loadPage() {
			const entry = this.entry
			this.pageTitled = false
			if (entry && entry.stepUp) {
				// The step-up prompt is the page; nothing to load.
				this.pageComponent = null
				this.pageLoading = false
				return
			}
			const loader = sitePageLoader(entry)
			if (!loader) {
				this.pageComponent = markRaw(PlaceholderPage)
				this.pageLoading = false
				return
			}
			this.pageLoading = true
			let component = PlaceholderPage
			try {
				const module = await loader()
				component = module.default || module
			} catch {
				// A page that does not load says it is not available here.
			}
			if (entry !== this.entry) {
				return
			}
			this.pageComponent = markRaw(component)
			this.pageLoading = false
		},

		/**
		 * Open a case from my cases on the page of the app it belongs to,
		 * the way a record link does: kept for the page, then routed to.
		 *
		 * @param {{app: string, collection: string, id: string}} target The case.
		 * @param {object} [row] The case row, so a case read under a mandate opens.
		 * @return {void}
		 *
		 * @spec openspec/specs/site-portal-parity/spec.md#requirement-a-record-link-must-open-its-record-after-sign-in-req-srp-021
		 */
		openCase(target, row) {
			const route = this.caseRoute(target)
			if (!route) {
				return
			}
			try {
				window.sessionStorage.setItem(
					OPEN_STORAGE_KEY,
					JSON.stringify({
						app: target.app,
						collection: target.collection,
						id: target.id,
						row: row || null,
					}),
				)
			} catch {
				// Without storage the page opens without the case selected.
			}
			this.$emit('navigate', route)
		},

		/**
		 * The in-site route a case opens on, so my cases can render it as a
		 * real link (a new tab, a bookmark); '' when no page shows it. It is
		 * the case's own route on the page that shows it, so a reload or a
		 * shared link opens the case and not the list.
		 *
		 * @param {{app: string, collection: string, id: string}} target The case.
		 * @return {string} The route, or ''.
		 *
		 * @spec openspec/specs/site-portal-parity/spec.md#requirement-a-record-link-must-open-its-record-after-sign-in-req-srp-021
		 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-a-case-on-mijn-zaken-opens-on-its-own-address
		 */
		caseRoute(target) {
			const key = navKeyFor(this.nav, target)
			const entry = this.nav.find((candidate) => candidate.key === key)
			if (!entry) {
				return ''
			}
			return `${routeForNav(entry)}/${encodeURIComponent(target.id)}`
		},
	},
}
</script>

<style scoped>
/* The shell only: a page whose own root is a `.pq-account` (AccountPage)
   carries this component's scope too, and would be inset twice. */
.container.pq-account {
	padding-block: 24px;
	/* A set may name the room above the page title (board conduction/PtTickets:
	   32px under the header); unset it stays 24px. */
	padding-block-start: var(--nldesign-website-account-padding-block-start, 24px);
}

/* Below the designed layout's 1280px the shell keeps the page's side margin,
   so the title, head buttons, tabs and search field start where the header
   does and never touch the screen edge. From 1280px up the site theme sets it. */
@media (max-width: 1279px) {
	.container.pq-account {
		padding-inline: var(--nldesign-website-page-gutter, 16px);
	}
}

/* The menu beside the content from tablet width up; on a phone the menu
   stands above it and folds behind its button (ResidentMenu.vue). */
.pq-account--with-menu {
	display: grid;
	grid-template-columns: minmax(0, 1fr);
	gap: 16px;
}

.pq-account__content {
	min-inline-size: 0;
}

@media (min-width: 768px) {
	.pq-account--with-menu {
		grid-template-columns: minmax(180px, 260px) minmax(0, 1fr);
		gap: 40px;
		align-items: start;
	}
}

/* A page that is only a form: one centred reading column. */
.pq-account--form .pq-account__content {
	margin-inline: auto;
	max-inline-size: 55rem;
}

.pq-account__ways-in {
	display: flex;
	flex-wrap: wrap;
	gap: 8px;
	margin: 0 0 16px;
	padding: 0;
	list-style: none;
}
</style>
