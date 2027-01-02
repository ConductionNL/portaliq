<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<template>
	<!--
		The masthead as a block. The markup is the header `App.vue` hard-coded
		before this change, with one deliberate difference: the site name is a
		`span`, so the page's own content owns the one `h1`.

		`double` (the default) keeps the navigation in its own bar below the
		masthead. `single` puts it on the masthead's row and renders no second
		bar, so each link is in the accessibility tree once.
	-->
	<header
		class="ac-header pq-site__header"
		:class="{
			'pq-site__header--designed': designed && !emblem,
			'pq-site__header--emblem': emblem,
			'pq-site__header--stripe-top': stripePlacement === 'top',
			'pq-site__header--lockup': lockup && !emblem,
		}"
		data-testid="site-header">
		<!-- THE UTILITY BAR (header-utility-bar), only when the block names a
		     line: the line at the left, the languages and the way in at the
		     right, as a company start board draws them above the masthead. -->
		<div
			v-if="utilityBar"
			class="pq-site__utility"
			data-testid="site-header-utility">
			<div class="container pq-site__utility-row">
				<p v-if="utilityText" class="pq-site__utility-line">
					<strong
						v-if="utilityLabelText"
						class="pq-site__utility-label"
						data-testid="site-header-utility-label"
						>{{ utilityLabelText }}</strong
					>
					{{ utilityText }}
				</p>
				<div v-if="designed && !emblem" class="pq-site__utility-tools">
					<p
						v-if="signinFailedMessage && !session"
						role="alert"
						data-testid="site-signin-failed">
						{{ signinFailedMessage }}
					</p>
					<!-- The signed-in organisation, left of the languages (board
					     commonground/PtHeader). -->
					<OrganisationChip
						v-if="session && headerTools.organisation"
						v-bind="organisationChipProps"
						@navigate="$emit('navigate', $event)" />
					<NlLanguageNav
						v-if="headerShowsLanguages"
						class="pq-site__header-languages"
						:locales="headerLanguageEntries"
						:otherOnly="otherLanguagesOnly"
						:icon="languageIcon"
						:current="languages.current || ''"
						:label="languageLabel" />
					<!-- What the shell adds beside the signed-in name, such as
					     whom the resident acts for (board frankendesk/PtHeader). -->
					<slot v-if="session" name="account" />
					<HeaderTools
						v-bind="{ ...headerToolsAccount, ...headerToolsMenu }"
						v-on="headerToolsListeners" />
					<!-- The buildiq square beside the signed-in pill, for an
					     editor only (REQ-PGW-004). -->
					<slot v-if="$slots.beheer" name="beheer" />
				</div>
			</div>
		</div>
		<!-- THE EMBLEM MASTHEAD (`emblem`): the logo hangs from the top of
		     the page on a band in the primary colour. A visitor sees it in the
		     middle; a signed-in resident sees it at the start beside the
		     portal's name, with their name and the sign-out at the end
		     (board rijkshuisstijl/PtHeader). -->
		<div
			v-if="emblem"
			class="container pq-site__emblem-row"
			:class="{ 'pq-site__emblem-row--signed-in': Boolean(session) }"
			data-testid="site-header-emblem">
			<div class="pq-site__emblem-start">
				<a
					v-if="session"
					class="pq-site__emblem-home"
					:href="homeHref"
					data-testid="site-header-emblem-home"
					@click.prevent="$emit('navigate', homeRoute)">
					<span
						class="pq-site__emblem-band pq-site__emblem-band--small"
						aria-hidden="true">
						<span class="con-logo-container header" />
					</span>
					<!-- With a subtitle the masthead name stands over it on two
					     lines, "MijnOverheid" over "voorbeeld" (board rijkshuisstijl/PtHeader). -->
					<span v-if="subtitleText" class="pq-site__emblem-stack">
						<span
							class="pq-site__emblem-name"
							data-testid="site-title"
							>{{ mastheadText }}</span
						>
						<span
							class="pq-site__emblem-subtitle"
							data-testid="site-header-subtitle"
							>{{ subtitleText }}</span
						>
					</span>
					<span
						v-else
						class="pq-site__emblem-name"
						data-testid="site-title"
						>{{ title || '…' }}</span
					>
				</a>
			</div>
			<div class="pq-site__emblem-middle">
				<a
					v-if="!session"
					class="pq-site__emblem-band"
					:href="homeHref"
					:aria-label="title || logoLabel"
					data-testid="site-header-emblem-home"
					@click.prevent="$emit('navigate', homeRoute)">
					<span class="con-logo-container header" aria-hidden="true" />
					<span class="sr-only" data-testid="site-title">{{
						title || '…'
					}}</span>
				</a>
			</div>
			<div class="pq-site__emblem-end">
				<a
					v-for="entry in otherLanguages"
					:key="entry.locale"
					class="pq-site__emblem-language"
					:href="entry.href"
					:hreflang="entry.locale"
					:lang="entry.locale"
					:data-testid="`site-header-language-${entry.locale}`">
					{{ entry.label }}
				</a>
				<p
					v-if="signinFailedMessage && !session"
					role="alert"
					data-testid="site-signin-failed">
					{{ signinFailedMessage }}
				</p>
				<template v-if="session">
					<slot name="account" />
					<span
						class="pq-site__emblem-person"
						data-testid="site-auth-subject">
						<span class="pq-site__emblem-initials" aria-hidden="true">{{
							initials
						}}</span>
						<NoTranslate :value="personName" />
					</span>
					<button
						type="button"
						class="pq-site__emblem-signout"
						data-testid="site-signout"
						@click="$emit('signout')">
						{{ signOutLabel }}
					</button>
				</template>
				<slot v-if="$slots.beheer" name="beheer" />
			</div>
		</div>

		<div v-else class="ac-header__navigation-main">
			<div class="ac-header__logo">
				<div>
					<div class="con-logo-container header" />
					<span class="sr-only">{{ logoLabel }}</span>
					<!-- A product lockup (board kvk/PtHeader): a thin rule between
					     the logo and the portal's name, the name set as a label. -->
					<span
						v-if="lockup && !lockupWithoutRule"
						class="pq-site__lockup-rule"
						aria-hidden="true"
						data-testid="site-header-lockup-rule" />
					<!-- With a subtitle the name stands over it, such as the
					     ministry under the portal's name (board frankendesk/PtHeader). -->
					<!-- A small label over the name, such as the organisation over
					     "Mijn Conduction" (board conduction/PtHeader). -->
					<span
						v-if="subtitleText || eyebrowText"
						class="pq-site__title-stack"
						:class="{
							'pq-site__title-stack--eyebrow': Boolean(eyebrowText),
						}">
						<span
							v-if="eyebrowText"
							class="pq-site__eyebrow"
							data-testid="site-header-eyebrow"
							>{{ eyebrowText }}</span
						>
						<span class="logo-text" data-testid="site-title">
							{{ mastheadText }}
						</span>
						<span
							v-if="subtitleText"
							class="pq-site__subtitle"
							data-testid="site-header-subtitle"
							>{{ subtitleText }}</span
						>
					</span>
					<span
						v-else
						class="logo-text"
						:class="{ 'sr-only': logoOnly }"
						data-testid="site-title">
						{{ title || '…' }}
					</span>
				</div>
			</div>

			<div
				v-if="single && showNavigation"
				:id="designed ? 'pq-site-navigation' : undefined"
				class="ac-c-navigation__container pq-site__header-nav"
				:class="{
					'pq-site__nav--open': designed && menuOpen,
					'pq-site__nav--lists-items': listsItemsOnPhone,
				}"
				data-testid="site-header-nav">
				<SiteMenu
					v-for="menu in menus"
					:key="menu.title"
					v-bind="menuProps(menu)"
					@navigate="$emit('navigate', $event)" />
			</div>

			<!-- The sign-in controls appear only when the portal declares a
			     mode other than `public`: an inert login button is a support
			     ticket from every visitor who presses it. A failed sign-in is
			     said even without them: it is about the attempt that came
			     back, not about the ways in. -->
			<div class="ac-header__right-section">
				<!-- A designed header (site-chrome-follows-the-design): search,
				     one way to the own area, the person chip, loaded on demand. -->
				<!-- The block's one action, outlined, at the end of the masthead
				     (header-utility-bar), such as a company's "Offerte aanvragen". -->
				<!-- An action to another site (`href`) is a plain link; one in
				     the site navigates in place. `appearance: primary` fills it
				     (board commonground/PtHeader: "Omgeving aanvragen"). -->
				<a
					v-if="actionLink"
					class="utrecht-button-link utrecht-button-link--html-a pq-site__header-action"
					:class="
						actionLink.primary
							? 'utrecht-button-link--primary-action'
							: 'utrecht-button-link--secondary-action'
					"
					:href="actionLink.href"
					data-testid="site-header-action"
					@click="onAction">
					{{ actionLink.label }}
				</a>
				<template v-if="designed && !utilityBar">
					<!-- The portal's languages before the search, as board
					     zuiddrecht/Header draws them; only with two or more. -->
					<!-- The signed-in organisation again, for a header without a utility line. -->
					<OrganisationChip
						v-if="session && headerTools.organisation"
						v-bind="organisationChipProps"
						@navigate="$emit('navigate', $event)" />
					<NlLanguageNav
						v-if="headerShowsLanguages"
						class="pq-site__header-languages"
						:locales="headerLanguageEntries"
						:current="languages.current || ''"
						:label="languageLabel" />
					<p
						v-if="signinFailedMessage && !session"
						role="alert"
						data-testid="site-signin-failed">
						{{ signinFailedMessage }}
					</p>
					<!-- The same beside the tools of a designed header without a
					     utility line (board frankendesk/PtHeader: 'Handelend voor'). -->
					<slot v-if="session" name="account" />
					<HeaderTools
						v-bind="{ ...headerToolsAccount, ...headerToolsMenu }"
						v-on="headerToolsListeners" />
				</template>
				<div
					v-else-if="
						!designed
						&& (session || signInRoutes.length || signinFailedMessage)
					"
					class="ac-navigation pq-site__auth"
					data-testid="site-auth">
					<template v-if="session">
						<!-- What the shell adds beside the signed-in name, such as
						     whom the resident acts for. -->
						<slot name="account" />
						<span data-testid="site-auth-subject"
							><template v-if="sessionParts"
								>{{ sessionParts.before
								}}<NoTranslate :value="sessionParts.value" />{{
									sessionParts.after
								}}</template
							><template v-else>{{ sessionLabel }}</template></span
						>
						<!-- The way to the resident's own area, on every page
						     (site-resident-menu REQ-SRM-003). -->
						<a
							v-if="accountLink"
							class="utrecht-link pq-site__own-area"
							:href="accountLink.href"
							data-testid="site-own-area"
							@click.prevent="$emit('navigate', accountLink.route)">
							{{ accountLink.label }}
						</a>
						<button
							type="button"
							class="utrecht-button utrecht-button--secondary-action pq-site__signout"
							data-testid="site-signout"
							@click="$emit('signout')">
							{{ signOutLabel }}
						</button>
					</template>
					<nav v-else-if="signInRoutes.length" :aria-label="userMenuLabel">
						<!-- A failed sign-in the edge sent back (REQ-BEL-006). -->
						<p
							v-if="signinFailedMessage"
							role="alert"
							data-testid="site-signin-failed">
							{{ signinFailedMessage }}
						</p>
						<ul>
							<li v-if="registerRoute">
								<a
									:href="registerRoute.href"
									data-testid="site-register">
									{{ registerRoute.label || registerLabel }}
								</a>
							</li>
							<li
								v-for="entry in signInRoutes"
								:key="entry.key || entry.mode">
								<a
									:href="entryHref(entry)"
									:data-mode="entry.mode"
									data-testid="site-signin">
									{{ entry.label }}
								</a>
							</li>
						</ul>
					</nav>
					<p v-else role="alert" data-testid="site-signin-failed">
						{{ signinFailedMessage }}
					</p>
				</div>
				<!-- The buildiq square, here when the header has no utility row. -->
				<slot v-if="$slots.beheer && !beheerInUtilityRow" name="beheer" />
			</div>
		</div>

		<!-- No navigation bar when the page carries a menu block, so every
		     link is on the page once (site-navigation-block). -->
		<div
			v-if="!single && showNavigation && (!emblem || session)"
			:id="designed ? 'pq-site-navigation' : undefined"
			class="ac-header__navigation-secondary"
			:class="{
				'pq-site__nav--open': designed && menuOpen,
				'pq-site__nav--lists-items': listsItemsOnPhone,
			}">
			<div class="container">
				<div class="ac-c-navigation__container">
					<SiteMenu
						v-for="menu in menus"
						:key="menu.title"
						v-bind="menuProps(menu)"
						@navigate="$emit('navigate', $event)" />
				</div>
			</div>
		</div>

		<!-- The trail renders only below the home route, and its last crumb
		     is the current page, not a link. -->
		<div class="ac-header__navigation-breadcrumb">
			<div class="container">
				<nav
					v-if="breadcrumbs.length > 1"
					class="ac-breadcrumb"
					:aria-label="breadcrumbLabel"
					data-testid="site-breadcrumb">
					<ul class="ac-breadcrumb__list">
						<li
							v-for="(crumb, index) in breadcrumbs"
							:key="`${index}-${crumb.route}`"
							class="ac-breadcrumb__item">
							<a
								v-if="index < breadcrumbs.length - 1"
								class="utrecht-link"
								:href="crumb.href"
								@click.prevent="$emit('navigate', crumb.route)">
								{{ crumb.label }}
							</a>
							<span v-else aria-current="page">{{ crumb.label }}</span>
							<span
								v-if="index < breadcrumbs.length - 1"
								class="ac-breadcrumb__separator"
								aria-hidden="true">
								›
							</span>
						</li>
					</ul>
				</nav>
			</div>
		</div>
	</header>
</template>

<script>
import { defineAsyncComponent } from 'vue'
import NoTranslate from './NoTranslate.vue'
import SiteMenu from './SiteMenu.vue'
import { inLanguage } from '../lib/inLanguage.js'
import { markAround } from '../lib/markAround.js'
import { wayLinkHref } from '../lib/wayLink.js'
import { brandActionLink } from './chrome/brandAction.js'

// The action's button-link classes need their stylesheet, or the browser draws its own blue link.
import '@utrecht/button-link-css/dist/index.css'

/**
 * The portal's header block (`brandHeader`).
 *
 * Every visible string is a prop whose default is the Dutch the shell shipped,
 * navigation and sign-out are emitted, and nothing here reads a router, a
 * translation function or a Nextcloud global, so the block mounts at a public
 * origin and in an editor canvas alike.
 *
 * @spec openspec/changes/archive/2026-12-02-portal-theme-blocks-and-contributed-pages/specs/portaliq-cms/spec.md#requirement-the-header-must-be-a-block-whose-shape-the-portal-chooses-req-ptb-004
 */
export default {
	name: 'BrandHeader',

	components: {
		// Loaded only for a portal with two or more languages.
		NlLanguageNav: defineAsyncComponent(
			() => import('../widgets/nlLanguageNav/NlLanguageNav.vue'),
		),

		NoTranslate,
		SiteMenu,
		// Only a designed header loads it (site-chrome-follows-the-design).
		HeaderTools: defineAsyncComponent(() => import('./chrome/HeaderTools.vue')),
		// Only a portal that names headerTools.organisation draws it.
		OrganisationChip: defineAsyncComponent(
			() => import('./chrome/OrganisationChip.vue'),
		),
	},

	props: {
		/** The portal's name, beside the mark. */
		title: { type: String, default: '' },
		/** `double` or `single`; anything else renders `double`. */
		variant: { type: String, default: 'double' },
		/** The header menus. */
		menus: { type: Array, default: () => [] },
		/** False when the page carries a menu block: the header shows no menu. */
		showNavigation: { type: Boolean, default: true },
		/** The route on screen, to mark the current menu item. */
		currentRoute: { type: String, default: '/' },
		/** `{route, label, href}` crumbs, home first. */
		breadcrumbs: { type: Array, default: () => [] },
		/** The visitor's portal session, or null. */
		session: { type: Object, default: null },
		/** How to name the signed-in visitor. */
		sessionLabel: { type: String, default: '' },
		/** The account pill's accessible name (designed header). */
		pillLabel: { type: String, default: '' },
		/** The account pill's text without a name (designed header). */
		signedInLabel: { type: String, default: '' },
		/** `{route, href, label}` of the resident's own area, or null. */
		accountLink: { type: Object, default: null },
		/** The sign-in routes the portal declares. */
		signInRoutes: { type: Array, default: () => [] },
		/** The message for a sign-in the edge refused; empty shows nothing. */
		signinFailedMessage: { type: String, default: '' },
		/** `{href, label}` when the portal declares a register destination. */
		registerRoute: { type: Object, default: null },
		/** The register control's label when the portal names none. */
		registerLabel: { type: String, default: 'Registreren' },
		/** The sign-out control's label. */
		signOutLabel: { type: String, default: 'Uitloggen' },
		/** `{accountMenu, actions}` from headerToolsOf(): the bell, help and account menu. */
		headerTools: {
			type: Object,
			default: () => ({ accountMenu: false, actions: [] }),
		},

		/** The account menu button's accessible name; {name} is the person. */
		accountMenuLabel: { type: String, default: 'Menu van {name}' },
		/** The account navigation's accessible name. */
		userMenuLabel: { type: String, default: 'Gebruikersmenu' },
		/** The breadcrumb landmark's accessible name. */
		breadcrumbLabel: { type: String, default: 'Kruimelpad' },
		/** The screen-reader text beside the logo mark. */
		logoLabel: { type: String, default: 'Logo' },
		/** `{enabled, placeholder}`: the search box (site-chrome-follows-the-design). */
		searchBox: { type: Object, default: () => ({ enabled: false }) },
		/** The search button's accessible name. */
		searchLabel: { type: String, default: 'Zoeken' },
		/** The one button to the own area while signed out; empty keeps the sign-in links. */
		accountLabel: { type: String, default: '' },
		/** The own area's real address. */
		accountHref: { type: String, default: '' },
		/** The phone menu button's text. */
		menuLabel: { type: String, default: 'Menu' },
		/** `{locales, current}` from the shell: the portal's languages as links; a designed header shows two or more. */
		languages: { type: Object, default: () => ({ locales: [], current: '' }) },
		/** The language switch's accessible name. */
		languageLabel: { type: String, default: 'Taal' },
		/** The person's organisations (`{clientId, organisationName, active}`) for the account menu's switch; fewer than two draws none. */
		organisations: { type: Array, default: () => [] },
		/** The organisation switch's accessible name. */
		organisationLabel: { type: String, default: 'Organisatie' },
		/**
		 * The utility bar's line, as text or per language (`{nl, en}`); empty
		 * draws no utility bar (header-utility-bar).
		 */
		utilityLine: { type: [String, Object], default: '' },
		/**
		 * The masthead's one action: `{label, route}` in this site or
		 * `{label, href}` to another site over https, the label as text or per
		 * language, `appearance: 'primary'` to fill it, `signedOutOnly` to draw
		 * it for visitors only; without a label and a place, none
		 * (header-utility-bar).
		 */
		action: { type: Object, default: null },
		/**
		 * The utility bar's bold first word, such as "Voorbeeld", as text or
		 * per language (`{nl, en}`); empty shows none.
		 */
		utilityLabel: { type: [String, Object], default: '' },
		/**
		 * A line under the portal's name in the masthead, such as the
		 * organisation that runs it, per language ({nl, en}) or one text;
		 * none with a wordmark logo (logoOnly). Board frankendesk/PtHeader.
		 */
		subtitle: { type: [String, Object], default: '' },
		/**
		 * The name over the subtitle in the emblem masthead when it differs
		 * from the portal's name, as text or per language ({nl, en}): the
		 * wordmark "MijnOverheid" over "voorbeeld" for the portal
		 * "MijnOverheid (voorbeeld)". Empty shows the portal's name. Board
		 * rijkshuisstijl/PtHeader. The lockup's name over its subtitle uses
		 * it too: "commonground.nu" over "DAWO, zelf gehost" for the portal
		 * "Mijn commonground.nu" (board commonground/PtHeader).
		 */
		mastheadName: { type: [String, Object], default: '' },
		/** Whether the masthead shows the logo alone, the name for screen readers only. */
		logoOnly: { type: Boolean, default: false },
		/**
		 * The utility bar with the languages and the way in even without a
		 * line (board kvk/PtHeader); false keeps the bar to a block that names
		 * a line.
		 */
		utilityTools: { type: Boolean, default: false },
		/**
		 * Where the set's brand stripe runs: `top` above the whole header
		 * (board kvk/PtHeader), anything else under the menu bar as before.
		 */
		stripePlacement: { type: String, default: '' },
		/** The logo, a thin rule and the portal's name as a label (board kvk/PtHeader). */
		lockup: { type: Boolean, default: false },
		/** The lockup without its rule: the name right beside the logo (board conduction/PtHeader). */
		lockupWithoutRule: { type: Boolean, default: false },
		/**
		 * A small label over the portal's name, per language ({nl, en}) or one
		 * text, such as the organisation over "Mijn Conduction" (board
		 * conduction/PtHeader). None with a wordmark logo (logoOnly).
		 */
		eyebrow: { type: [String, Object], default: '' },
		/** The utility bar names only the languages the page is not in ("English" on a Dutch page). */
		otherLanguagesOnly: { type: Boolean, default: false },
		/** A small globe before each language in the utility bar (board kvk/PtHeader). */
		languageIcon: { type: Boolean, default: false },
		/** Turns a route into its address on this host; the shell passes its own. */
		hrefFor: { type: Function, default: (route) => route },
	},

	emits: ['navigate', 'signout', 'search', 'chooseOrganisation'],

	data() {
		return { menuOpen: false }
	},

	computed: {
		/**
		 * What the signed-in organisation chip is given.
		 *
		 * @spec openspec/changes/archive/2026-12-02-portal-theme-blocks-and-contributed-pages/specs/portaliq-cms/spec.md#requirement-the-header-must-be-a-block-whose-shape-the-portal-chooses-req-ptb-004
		 */
		organisationChipProps() {
			return {
				organisation: this.headerTools.organisation,
				hrefFor: this.hrefFor,
			}
		},

		/**
		 * What the header tools tell the shell.
		 *
		 * @spec openspec/changes/archive/2026-12-02-portal-theme-blocks-and-contributed-pages/specs/portaliq-cms/spec.md#requirement-the-header-must-be-a-block-whose-shape-the-portal-chooses-req-ptb-004
		 */
		headerToolsListeners() {
			return {
				search: (term) => this.$emit('search', term),
				navigate: (target) => this.$emit('navigate', target),
				signout: () => this.$emit('signout'),
				chooseOrganisation: (organisation) =>
					this.$emit('chooseOrganisation', organisation),
				toggleMenu: () => {
					this.menuOpen = !this.menuOpen
				},
			}
		},

		/**
		 * The signed-in line split around the resident's name, so the name stays
		 * untranslated and "Ingelogd als" does not.
		 *
		 * @return {{before: string, value: string, after: string}|null}
		 *
		 * @spec openspec/changes/personal-data-left-untranslated/specs/site-chrome/spec.md#requirement-browser-translation-leaves-names-and-personal-data-alone-req-pdu-001
		 */
		sessionParts() {
			const name = String(
				this.session?.displayName || this.session?.name || '',
			).trim()
			return markAround(this.sessionLabel, name)
		},

		/**
		 * Whether the navigation shares the masthead's row.
		 *
		 * @return {boolean} True for the `single` variant only.
		 *
		 * @spec openspec/changes/archive/2026-12-02-portal-theme-blocks-and-contributed-pages/specs/portaliq-cms/spec.md#requirement-the-header-must-be-a-block-whose-shape-the-portal-chooses-req-ptb-004
		 */
		single() {
			return this.variant === 'single'
		},

		/**
		 * Whether the logo hangs on a band in the primary colour.
		 *
		 * @return {boolean} True for the `emblem` variant only.
		 *
		 * @spec openspec/specs/site-chrome/spec.md#requirement-a-portal-may-hang-its-logo-on-a-band-in-the-primary-colour
		 */
		emblem() {
			return this.variant === 'emblem'
		},

		/**
		 * Where the emblem leads: the own area for a signed-in resident, else home.
		 *
		 * @return {string} The route.
		 */
		homeRoute() {
			return this.session && this.accountLink?.route
				? this.accountLink.route
				: '/'
		},

		/**
		 * The emblem's address.
		 *
		 * @return {string} The href.
		 */
		homeHref() {
			return this.session && this.accountLink?.href
				? this.accountLink.href
				: this.hrefFor('/')
		},

		/**
		 * The languages the page is not in, each a link (the emblem masthead
		 * names only the other language, as "English" on a Dutch page).
		 *
		 * @return {Array<object>} `{locale, label, href}` entries.
		 */
		otherLanguages() {
			const current = String(this.languages?.current || '')
				.toLowerCase()
				.split(/[-_]/)[0]
			return this.languageEntries.filter(
				(entry) =>
					String(entry.locale || '')
						.toLowerCase()
						.split(/[-_]/)[0] !== current,
			)
		},

		/**
		 * The signed-in resident's name.
		 *
		 * @return {string}
		 */
		personName() {
			return String(
				this.session?.displayName || this.session?.name || '',
			).trim()
		},

		/**
		 * The first letters of the first and last word of the name.
		 *
		 * @return {string} Such as `ED` for Esther van Dam, or an empty string.
		 */
		initials() {
			const words = this.personName.split(/\s+/).filter(Boolean)
			if (words.length === 0) {
				return ''
			}
			const last = words.length > 1 ? words[words.length - 1][0] : ''
			return (words[0][0] + last).toUpperCase()
		},

		/**
		 * Whether the buildiq square sits in the utility row (REQ-PGW-004).
		 *
		 * @return {boolean} True when the utility row draws the tools.
		 */
		beheerInUtilityRow() {
			return Boolean(this.utilityBar && this.designed && !this.emblem)
		},

		/**
		 * The utility bar's bold first word in the page's language.
		 *
		 * @return {string}
		 */
		utilityLabelText() {
			return inLanguage(this.utilityLabel, this.languages?.current)
		},

		/**
		 * The portal's languages as the switch lists them.
		 *
		 * @return {Array<object>} `{locale, label, href}` entries.
		 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-document-language-follows-the-portal
		 */
		languageEntries() {
			const locales = this.languages?.locales
			return Array.isArray(locales) ? locales : []
		},

		/**
		 * The switch's entries as the header shows them: by code (NL, EN, FR)
		 * when the portal asks for codes, each still named in full for a
		 * screen reader; else as the switch lists them.
		 *
		 * @return {Array<object>} `{locale, label, href, name?}` entries.
		 * @spec openspec/specs/site-chrome/spec.md#requirement-mijn-lindenmark-offers-french-and-german-req-sfg-004
		 */
		/**
		 * Whether the account menu lists the other languages instead of the
		 * header (headerTools.languagesInMenu, board conduction/PtHeader: no
		 * language switch beside the bell). Only for a signed-in person with the
		 * account menu; signed out the header keeps the switch.
		 *
		 * @return {boolean}
		 * @spec openspec/specs/site-chrome/spec.md#requirement-a-portal-may-list-its-languages-in-the-account-menu
		 */
		languagesInMenu() {
			return Boolean(
				this.session
				&& this.headerTools.accountMenu
				&& this.headerTools.languagesInMenu === true,
			)
		},

		/**
		 * Whether the phone's open menu lists every menu's items under its title
		 * instead of in a dropdown (headerTools.phoneMenuHoldsAccount, board
		 * conduction/PtChromePhone).
		 *
		 * @return {boolean}
		 * @spec openspec/changes/mijn-conduction-one-phone-menu/specs/site-chrome/spec.md#requirement-a-portal-may-hold-the-account-menu-in-its-phone-menu
		 */
		listsItemsOnPhone() {
			// Without a menu button the account part could not be opened, so
			// the account button stays (no way to sign out otherwise).
			return (
				this.designed
				&& this.headerTools.phoneMenuHoldsAccount === true
				&& this.showNavigation
				&& this.menus.length > 0
			)
		},

		/**
		 * What HeaderTools gets about the account and the search, the same in
		 * the utility line and in a designed header without one.
		 *
		 * @return {object}
		 * @spec openspec/specs/site-chrome/spec.md#requirement-a-portal-may-list-its-languages-in-the-account-menu
		 */
		headerToolsAccount() {
			return {
				searchBox: this.searchBox,
				searchLabel: this.searchLabel,
				accountLabel: this.accountLabel,
				accountHref: this.accountHref,
				session: this.session,
				accountLink: this.accountLink,
				pillLabel: this.pillLabel,
				signedInLabel: this.signedInLabel,
				signOutLabel: this.signOutLabel,
				signIn: this.headerTools.signIn || '',
			}
		},

		/**
		 * The switches in the account menu: its language links and its organisations.
		 *
		 * @return {object}
		 * @spec openspec/specs/site-chrome/spec.md#requirement-a-portal-may-list-its-languages-in-the-account-menu
		 */
		headerToolsSwitches() {
			return {
				languageLinks: this.menuLanguageLinks,
				languageMenu: this.languageMenuEntries,
				languageCurrent: this.languages.current || '',
				languageLabel: this.languageLabel,
				organisations: this.switchOrganisations,
				organisationLabel: this.organisationLabel,
				compactMenu: this.headerTools.compactMenu === true,
				phoneMenuHoldsAccount: this.listsItemsOnPhone,
			}
		},

		/**
		 * What HeaderTools gets about its menus: the account menu, its
		 * language links and the site menu button.
		 *
		 * @return {object}
		 * @spec openspec/specs/site-chrome/spec.md#requirement-a-portal-may-list-its-languages-in-the-account-menu
		 */
		headerToolsMenu() {
			return {
				actions: this.headerTools.actions,
				accountMenu: this.headerTools.accountMenu,
				accountEntryFirst: this.headerTools.accountEntryFirst === true,
				accountEntryRoute: this.headerTools.accountEntryRoute || '',
				...this.headerToolsSwitches,
				menuItems: this.headerTools.menuItems || [],
				accountMenuLabel: this.accountMenuLabel,
				hrefFor: this.hrefFor,
				hasMenu: this.showNavigation && this.menus.length > 0,
				menuOpen: this.menuOpen,
				menuLabel: this.menuLabel,
			}
		},

		/**
		 * Whether the header draws the language switch: two or more languages,
		 * unless the account menu or the globe button beside the bell lists them.
		 *
		 * @return {boolean}
		 * @spec openspec/specs/site-chrome/spec.md#requirement-a-portal-may-list-its-languages-in-the-account-menu
		 */
		headerShowsLanguages() {
			return (
				this.languageEntries.length > 1
				&& !this.languagesInMenu
				&& this.headerTools.languageMenu !== true
			)
		},

		/**
		 * The person's organisations for the account menu's switch, when the
		 * portal asks for it (headerTools.organisationSwitch); none otherwise.
		 *
		 * @return {Array<object>} `{clientId, organisationName, active}` entries.
		 * @spec openspec/specs/site-chrome/spec.md#requirement-a-person-at-several-clients-switches-the-organisation-from-the-account-menu
		 */
		switchOrganisations() {
			return this.headerTools.organisationSwitch === true
				? this.organisations
				: []
		},

		/**
		 * The portal's languages for the globe button beside the bell, when
		 * the portal asks for it (headerTools.languageMenu, board
		 * conduction/PtChrome); none otherwise.
		 *
		 * @return {Array<object>} `{locale, label, href}` entries.
		 * @spec openspec/specs/site-chrome/spec.md#requirement-a-portal-may-offer-its-languages-as-one-button-beside-the-bell
		 */
		languageMenuEntries() {
			return this.headerTools.languageMenu === true ? this.languageEntries : []
		},

		/**
		 * The other languages as account menu links, when the menu lists them.
		 *
		 * @return {Array<object>} `{locale, label, href}` entries.
		 * @spec openspec/specs/site-chrome/spec.md#requirement-a-portal-may-list-its-languages-in-the-account-menu
		 */
		menuLanguageLinks() {
			return this.languagesInMenu ? this.otherLanguages : []
		},

		headerLanguageEntries() {
			if (this.languages?.codes !== true) {
				return this.languageEntries
			}
			return this.languageEntries.map((entry) => ({
				...entry,
				label: String(entry.locale || '')
					.split(/[-_]/)[0]
					.toUpperCase(),
				name: entry.label,
			}))
		},

		/**
		 * Whether the portal asked for the designed header: a search box or one
		 * button to its own area. A portal that asks for neither keeps the
		 * header it has, markup and all.
		 *
		 * @return {boolean}
		 *
		 * @spec openspec/specs/site-chrome/spec.md#requirement-the-header-must-carry-the-search-box-and-one-way-to-the-own-area
		 */
		designed() {
			return Boolean(this.accountLabel) || this.searchBox.enabled === true
		},

		/**
		 * The line under the portal's name in the page's language, '' with a
		 * wordmark logo or without one.
		 *
		 * @return {string}
		 *
		 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-header-may-carry-a-utility-bar-and-one-action-req-hub-001
		 */
		subtitleText() {
			return this.logoOnly
				? ''
				: inLanguage(this.subtitle, this.languages?.current)
		},

		/**
		 * The label over the portal's name in the current language, none with
		 * a wordmark logo.
		 *
		 * @return {string}
		 */
		eyebrowText() {
			return this.logoOnly
				? ''
				: inLanguage(this.eyebrow, this.languages?.current)
		},

		/**
		 * The masthead's name in the page's language (emblem, or a name over
		 * a subtitle or eyebrow): the authored
		 * `mastheadName`, else the portal's name.
		 *
		 * @return {string}
		 *
		 * @spec openspec/specs/site-chrome/spec.md#requirement-a-portal-may-hang-its-logo-on-a-band-in-the-primary-colour
		 */
		mastheadText() {
			return (
				inLanguage(this.mastheadName, this.languages?.current)
				|| this.title
				|| '…'
			)
		},

		/**
		 * The utility bar's line in the page's language: the text, or the
		 * entry of the current language, else Dutch, else ''.
		 *
		 * @return {string}
		 *
		 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-header-may-carry-a-utility-bar-and-one-action-req-hub-001
		 */
		utilityText() {
			return inLanguage(this.utilityLine, this.languages?.current)
		},

		/**
		 * Whether the utility bar shows: for a line, or for the tools alone
		 * when the block asks for them.
		 *
		 * @return {boolean}
		 *
		 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-utility-bar-may-carry-the-tools-without-a-line
		 */
		utilityBar() {
			return (
				this.utilityText !== ''
				|| (this.utilityTools && this.designed && !this.emblem)
			)
		},

		/**
		 * The action as a link: `{route, href, label}`, or null when it names
		 * no site route or no label.
		 *
		 * @return {object|null}
		 *
		 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-header-may-carry-a-utility-bar-and-one-action-req-hub-001
		 */
		actionLink() {
			return brandActionLink(this.action, {
				locale: this.languages?.current,
				session: this.session,
				hrefFor: (route) => this.hrefFor(route),
			})
		},
	},

	methods: {
		/**
		 * What a menu is given.
		 *
		 * @param {object} menu The menu.
		 * @return {object} The props of SiteMenu.
		 *
		 * @spec openspec/changes/archive/2026-12-02-portal-theme-blocks-and-contributed-pages/specs/portaliq-cms/spec.md#requirement-the-header-must-be-a-block-whose-shape-the-portal-chooses-req-ptb-004
		 */
		menuProps(menu) {
			return { menu, currentRoute: this.currentRoute }
		},

		/**
		 * A way in's link: a way whose fields sit in the portal's sign-in
		 * page leads to that page, never to the platform's staff login.
		 *
		 * @param {object} entry The way in.
		 * @return {string} The address.
		 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-account-way-in-may-ask-for-its-fields-in-the-page
		 */
		entryHref(entry) {
			return wayLinkHref(entry, this.accountHref)
		},

		/**
		 * Opens the action: in place for a route of this site, as an ordinary
		 * link for another site.
		 *
		 * @param {MouseEvent} event The click.
		 * @return {void}
		 *
		 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-header-may-carry-a-utility-bar-and-one-action-req-hub-001
		 */
		onAction(event) {
			if (this.actionLink?.route) {
				event.preventDefault()
				this.$emit('navigate', this.actionLink.route)
			}
		},
	},
}
</script>

<style scoped>
/* The utility bar (header-utility-bar): a quiet band above the masthead. */
.pq-site__utility {
	background: var(
		--nldesign-color-background-subtle,
		var(--utrecht-color-grey-95, #f4f5f7)
	);
	font-size: 0.875rem;
}

.pq-site__utility-row {
	display: flex;
	flex-wrap: wrap;
	align-items: center;
	justify-content: space-between;
	gap: 4px 16px;
	min-block-size: 36px;
}

.pq-site__utility-line {
	margin: 0;
}

.pq-site__utility-tools {
	display: flex;
	flex-wrap: wrap;
	align-items: center;
	gap: 8px;
}

.pq-site__header-action {
	white-space: nowrap;
}
/* In the utility bar the way in is a quiet link with its icon, as the board
   draws "Inloggen" there; the filled button stays on the masthead. */
.pq-site__utility-tools :deep(.pq-header-tools__account) {
	min-block-size: 36px;
	padding-inline: 4px;
	border: 0;
	background: transparent;
	color: var(--utrecht-document-color, CanvasText);
	font-size: inherit;
	font-weight: 700;
}

.pq-site__utility-tools
	:deep(.pq-site__header-languages .utrecht-alternate-lang-nav__link) {
	min-block-size: 36px;
}

.pq-site__utility-tools :deep(.pq-header-tools__menu) {
	border: 0;
	background: transparent;
}
/*
 * THE SIGN-OUT BUTTON WAS IN THE DOM AND NOWHERE ON SCREEN.
 *
 * `nlds-app.css` carries `.ac-navigation button { display: none }`, a rule for
 * the reference's mobile menu toggle, and this block's auth controls sit in an
 * `.ac-navigation`. Measured on :8090 signed in as a guardian: the button had
 * `display: none`, a 0x0 box, and was absent from the accessibility tree, so a
 * resident could sign in and had no way to sign out. Two classes outrank the
 * vendored rule's one class and one element.
 */
.pq-site__auth {
	display: flex;
	flex-wrap: wrap;
	align-items: center;
	gap: 12px;
}

.pq-site__auth .pq-site__signout {
	display: inline-flex;
}

/*
 * ON A PHONE THE MASTHEAD WRAPS. Its height is fixed by the design system,
 * and signed in it holds the name, "Mijn omgeving" and "Uitloggen" beside
 * the logo. Measured at 390 px: the site name was cut to "N TILB" and the
 * sign-out button sat over the blue bar. Below tablet width the controls
 * take their own row under the logo instead.
 */
/* The language switch sits on the masthead row, before the search. */
/*
 * A MENU OPENS OVER THE PAGE, AT ITS OWN WIDTH (board conduction/PtChrome:
 * a 340 px flyout at z-index 5). The dropdown had no width, so it shrank to
 * its 130 px menu item and wrapped every line, and the header had no level of
 * its own, so the figures row below (z-index 1, later on the page) painted
 * over the open menu. Measured on mijn-conduction at 1440 px.
 */
@media (min-width: 768px) {
	.pq-site__header {
		position: relative;
		z-index: 5;
	}

	.pq-site__header :deep(.ac-c-navigation__dropdown) {
		box-sizing: border-box;
		inline-size: 340px;
		max-inline-size: calc(100vw - 32px);
	}
}

@media (min-width: 768px) {
	.pq-site__header--designed .ac-header__right-section {
		display: flex;
		align-items: center;
		flex-wrap: wrap;
		gap: 12px;
	}
}

.pq-site__header-languages :deep(.utrecht-alternate-lang-nav__list) {
	display: flex;
	gap: 2px;
	margin: 0;
	padding: 0;
	list-style: none;
}

.pq-site__header-languages :deep(.utrecht-alternate-lang-nav__link) {
	display: inline-flex;
	align-items: center;
	min-block-size: 44px;
	padding-inline: 10px;
	font-weight: 500;
	/* The theme's link colour, light and dark; without it the browser draws its own blue. */
	color: var(--utrecht-link-color, LinkText);
}

.pq-site__header-languages
	:deep(.utrecht-alternate-lang-nav__link[aria-current='true']) {
	font-weight: 700;
	/* The page's text colour: the header sets none, so inherit gave black on the dark header. */
	color: var(--utrecht-document-color, CanvasText);
	text-decoration: none;
	box-shadow: inset 0 -3px 0 var(--utrecht-link-color, currentColor);
}

@media (max-width: 767px) {
	.pq-site__header .ac-header__navigation-main {
		flex-wrap: wrap;
		block-size: auto;
		min-block-size: var(--navigation-bar-height, 72px);
		row-gap: 8px;
		padding-block-end: 8px;
	}

	.pq-site__header .ac-header__right-section {
		margin-inline: 16px;
	}

	/* Board zuiddrecht/MobileHome draws no language switch on a phone. */
	.pq-site__header-languages {
		display: none;
	}

	/* A designed single bar folds its menu behind the Menu button, as the
	   two-bar header does (header-utility-bar): the logo and the action
	   keep the row, the open menu takes a row of its own below them. */
	.pq-site__header--designed .pq-site__header-nav {
		display: none;
	}
	.pq-site__header--designed .pq-site__header-nav.pq-site__nav--open {
		display: block;
		flex-basis: 100%;
		order: 3;
	}
	.pq-site__header--designed
		.pq-site__header-nav.pq-site__nav--open
		:deep(.ac-c-navigation__ul) {
		flex-direction: column;
		align-items: stretch;
	}
	/* One phone menu (board conduction/PtChromePhone): each menu's items
	   stand under its title in the flow, not in a dropdown beside it. */
	.pq-site__header--designed
		.pq-site__header-nav.pq-site__nav--open.pq-site__nav--lists-items
		:deep(.ac-c-navigation__dropdown) {
		display: block;
		position: static;
		box-shadow: none;
		box-sizing: border-box;
		inline-size: auto;
		min-inline-size: 0;
		padding-inline-start: 16px;
	}
	/* The titles stand in one column that fits the screen, not two. */
	.pq-site__header--designed
		.pq-site__header-nav.pq-site__nav--open.pq-site__nav--lists-items
		:deep(.ac-c-navigation__ul) {
		flex-direction: column;
		flex-wrap: nowrap;
		align-items: stretch;
		max-block-size: none;
	}
	.pq-site__header--designed
		.pq-site__header-nav.pq-site__nav--open.pq-site__nav--lists-items
		:deep(.ac-c-navigation__li) {
		box-sizing: border-box;
		flex: 0 0 auto;
		inline-size: 100%;
		max-inline-size: 100%;
		min-inline-size: 0;
	}
	.pq-site__header-action {
		flex: 0 0 auto;
	}
	/* The logo keeps the row but may give way: a portal name wider than the
	   phone (a two-word name at 36px beside its logo measured 377px at 360) wraps
	   between its words instead of making the whole page scroll sideways
	   (site-accessibility S17, WCAG 1.4.10 reflow). */
	.pq-site__header .ac-header__logo {
		flex: 0 1 auto;
		min-inline-size: 0;
	}
	.pq-site__header-action {
		margin-inline-end: 16px;
	}
}

/*
 * THE BREADCRUMB IS ONE LINE. App.vue carried this rule scoped, and a scoped
 * rule never reaches a child component's elements, so the trail rendered as
 * three stacked lines on every page. It belongs with the markup it styles.
 */
.ac-breadcrumb__list {
	display: flex;
	align-items: center;
	flex-wrap: wrap;
	gap: 8px;
	list-style: none;
	margin: 0;
	padding: 0;
}

.ac-breadcrumb__item {
	display: flex;
	align-items: center;
	gap: 8px;
}

/*
 * A crumb link is a 24px target. As bare text it was 19px high, and WCAG 2.2
 * SC 2.5.8 (target size, minimum) asks 24 by 24 CSS pixels or that much space;
 * axe flagged it on every page with a trail (site-accessibility S13b, S13d,
 * S13e and the statement case). The link keeps its text and line, only its
 * box grows to the minimum.
 * @spec openspec/changes/archive/2026-11-25-public-site-meets-wcag-aa/tasks.md#t03
 */
.ac-breadcrumb__item > .utrecht-link {
	display: inline-flex;
	align-items: center;
	min-block-size: 24px;
	min-inline-size: 24px;
}
</style>
