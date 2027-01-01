<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<template>
	<!--
		THE SIGN-IN PAGE AS ROLE CARDS (site-chrome-follows-the-design, G-18).

		One card per way in, in the order the portal declares its modes: who it
		is for, what it opens, one button and a hint. The first card's button is
		the primary one. Under the cards a notice and a line for staff; beside
		them, when the portal writes one, a panel of what waits after signing
		in, with the theme's motif along its top.

		Loaded on demand by AccountArea, only for a portal that writes cards or
		page text: every other portal keeps its plain list of buttons.
	-->
	<div
		class="pq-signin"
		:class="{
			'pq-signin--with-panel': panel,
			'pq-signin--split': split,
			'pq-signin--full-bleed': fullBleed,
			'pq-signin--holds-help': holdsHelp,
			'pq-signin--with-blocks': blocks.length > 0,
			'pq-signin--ground': page.ground === 'primary-light',
		}"
		data-testid="site-signin-page">
		<!-- Full bleed (panel.layout "fullBleed", board conduction/PtSignIn):
		     the set's light wordmark top left, beside the hex wave's origin
		     cell, which holds the set's light emblem (as on the workplace
		     login). -->
		<span
			v-if="fullBleed"
			class="pq-signin__lockup"
			role="img"
			:aria-label="panel.wordmark || undefined"
			:aria-hidden="panel.wordmark ? undefined : 'true'"
			data-testid="site-signin-lockup" />
		<div class="pq-signin__main">
			<!-- A small label over the title, inside the form card
			     (board commonground/PtSignIn .g-eyebrow): only when the portal writes one. -->
			<p
				v-if="page.eyebrow"
				class="pq-signin__eyebrow"
				data-testid="site-signin-eyebrow">
				{{ page.eyebrow }}
			</p>
			<h1
				class="utrecht-heading-1 pq-signin__title"
				data-testid="site-signin-title">
				{{ page.title || welcomeLabel }}
			</h1>
			<p class="utrecht-paragraph pq-signin__intro">
				{{ page.intro || introLabel }}
			</p>

			<ul v-if="routes.length" class="pq-signin__cards">
				<li
					v-for="(way, index) in routes"
					:key="way.key || way.mode"
					class="pq-signin__card"
					data-testid="site-signin-card">
					<!-- A full-bleed sign-in with one way in keeps the card as plain as
					     the workplace login (sign-in-workplace-card): the page title is
					     the card's heading, the form follows without a head of its own. -->
					<div v-if="!plainCard" class="pq-signin__card-head">
						<span
							v-if="hasMark(way)"
							class="pq-signin__mark"
							:class="'pq-signin__mark--' + way.mode"
							aria-hidden="true">
							<template v-if="markText(way)">{{
								markText(way)
							}}</template>
							<svg
								v-else-if="iconPath(way)"
								viewBox="0 0 24 24"
								focusable="false">
								<path :d="iconPath(way)" fill="currentColor" />
							</svg>
						</span>
						<div>
							<h2 class="utrecht-heading-3 pq-signin__card-title">
								{{ (way.card && way.card.title) || way.label }}
							</h2>
							<p
								v-if="way.card && way.card.text && !textOwnRow(way)"
								class="utrecht-paragraph pq-signin__card-text">
								{{ way.card.text }}
							</p>
						</div>
					</div>
					<!-- Beside blocks and without a mark the card's line is its own row (sign-in-card-text-own-row). -->
					<p
						v-if="
							way.card
							&& way.card.text
							&& textOwnRow(way)
							&& !plainCard
						"
						class="utrecht-paragraph pq-signin__card-text">
						{{ way.card.text }}
					</p>
					<!-- The account's fields in the page (portal-sign-in-in-page). -->
					<PasswordSignIn
						v-if="passwordForm(way)"
						:href="way.href"
						:userLabel="way.card.userLabel || userLabel"
						:userPlaceholder="way.card.userPlaceholder || ''"
						:passwordLabel="way.card.passwordLabel || passwordLabel"
						:buttonLabel="way.label"
						:lostPasswordUrl="way.lostPasswordUrl || ''"
						:lostPasswordLabel="
							way.card.lostPasswordLabel || lostPasswordLabel
						"
						:resetButtonLabel="way.card.resetButtonLabel || undefined"
						:resetSentLabel="way.card.resetSentLabel || undefined"
						:wrongPasswordLabel="way.card.wrongPasswordLabel || undefined"
						:passkeyLabel="way.card.passkey || ''"
						:failedLabel="failedLabel" />
					<!-- The e-mail link is a form on its card (sign-in-with-an-email-link). -->
					<EmailLinkForm
						v-else-if="way.form === 'email-link'"
						:authBase="way.authBase"
						:portal="way.portal"
						:label="way.label"
						:secondary="index !== 0" />
					<a
						v-else
						class="utrecht-button-link utrecht-button-link--html-a pq-signin__button"
						:class="
							index === 0
								? 'utrecht-button-link--primary-action'
								: 'utrecht-button-link--secondary-action'
						"
						:href="way.href"
						:data-mode="way.mode"
						data-testid="site-account-signin-route">
						{{ way.label }}
					</a>
					<p
						v-if="way.lostPasswordUrl && !passwordForm(way)"
						class="pq-signin__hint">
						<a
							class="utrecht-link"
							:href="way.lostPasswordUrl"
							data-testid="site-signin-lost-password">
							{{ lostPasswordLabel }}
						</a>
					</p>
					<p v-if="way.registerUrl" class="pq-signin__hint">
						<a
							class="utrecht-link"
							:href="way.registerUrl"
							data-testid="site-signin-register">
							{{ registerLabel }}
						</a>
					</p>
					<!-- The case-number way in, rendered under the cards when the
					     portal offers it, linked from the account card as on board
					     portaliq/SignIn (signin-card-matches-board). -->
					<p
						v-if="followCaseHref && way.mode === 'nextcloud'"
						class="pq-signin__hint">
						<a
							class="utrecht-link"
							:href="followCaseHref"
							data-testid="site-signin-follow-case">
							{{ followCaseLabel }}
						</a>
					</p>
					<p v-if="way.card && way.card.hint" class="pq-signin__hint">
						{{ way.card.hint }}
					</p>
					<!-- The one-click demo sign-in says so under its button
					     (example-resident-demo-login). -->
					<p
						v-if="way.demo"
						class="pq-signin__hint pq-signin__demo"
						data-testid="site-account-signin-demo">
						{{ demoLabel }}
					</p>
				</li>
			</ul>
			<p v-else class="utrecht-paragraph">
				{{ noWayLabel }}
			</p>

			<!-- Ways in shown but not offered here (portal-sign-in-in-page),
			     such as DigiD on a demo: buttons that do nothing, and a note. -->
			<section
				v-if="unavailable"
				class="pq-signin__card pq-signin__unavailable"
				:aria-labelledby="
					unavailable.title ? 'pq-signin-unavailable' : undefined
				"
				data-testid="site-signin-unavailable">
				<h2
					v-if="unavailable.title"
					id="pq-signin-unavailable"
					class="utrecht-heading-3 pq-signin__card-title">
					{{ unavailable.title }}
				</h2>
				<p
					v-if="unavailable.text"
					class="utrecht-paragraph pq-signin__card-text">
					{{ unavailable.text }}
				</p>
				<div
					v-if="unavailableButtons.length"
					class="pq-signin__unavailable-buttons">
					<button
						v-for="button in unavailableButtons"
						:key="button.label"
						type="button"
						class="pq-signin__unavailable-button"
						aria-disabled="true"
						data-testid="site-signin-unavailable-button">
						<span
							v-if="icons[button.icon]"
							class="pq-signin__unavailable-mark"
							aria-hidden="true">
							<svg viewBox="0 0 24 24" focusable="false">
								<path :d="icons[button.icon]" fill="currentColor" />
							</svg>
						</span>
						{{ button.label }}
					</button>
				</div>
				<p
					v-if="unavailable.note"
					class="pq-signin__hint pq-signin__unavailable-note">
					{{ unavailable.note }}
				</p>
			</section>

			<div
				v-if="page.notice"
				class="pq-signin__notice"
				role="note"
				data-testid="site-signin-notice">
				<PathGlyph :d="INFO" fill="currentColor" />
				<div>
					<p v-if="page.notice.title" class="pq-signin__notice-title">
						{{ page.notice.title }}
					</p>
					<p>{{ page.notice.text }}</p>
					<p v-if="noticeLink">
						<a
							class="utrecht-link"
							:href="noticeLink.href"
							data-testid="site-signin-notice-link">{{ noticeLink.label }}</a>
					</p>
				</div>
			</div>

			<!-- How to get an account (signInPage.accountHelp, board
			     conduction/PtSignIn "Nog geen account?"). -->
			<section
				v-if="accountHelp && !helpInPanel"
				class="pq-signin__account-help"
				aria-labelledby="pq-signin-account-help"
				data-testid="site-signin-account-help">
				<h2
					id="pq-signin-account-help"
					class="utrecht-heading-3 pq-signin__account-help-title">
					{{ accountHelp.title }}
				</h2>
				<p
					v-if="accountHelp.text"
					class="utrecht-paragraph pq-signin__account-help-text">
					{{ accountHelp.text }}
				</p>
				<p
					v-if="accountHelp.link"
					class="utrecht-paragraph pq-signin__account-help-text">
					{{ accountHelp.link.text }}
					<a
						class="utrecht-link"
						:href="accountHelp.link.href"
						data-testid="site-signin-account-help-link"
						>{{ accountHelp.link.label }}</a
					>
				</p>
			</section>

			<p
				v-if="page.staffLink && blocks.length === 0"
				class="utrecht-paragraph pq-signin__staff">
				{{ page.staffLink.text }}
				<a class="utrecht-link" :href="page.staffLink.href">{{
					page.staffLink.label
				}}</a>
			</p>
		</div>

		<!-- Blocks beside the cards (portal-sign-in-in-page): help on the
		     primary colour, a card with one link, the line for staff. -->
		<div
			v-if="blocks.length > 0"
			class="pq-signin__aside"
			data-testid="site-signin-blocks">
			<section
				v-for="(block, index) in blocks"
				:key="`${index}-${block.title}`"
				class="pq-signin__block"
				:class="`pq-signin__block--${block.tone === 'inverse' ? 'inverse' : 'card'}`"
				data-testid="site-signin-block">
				<h2 class="utrecht-heading-3 pq-signin__block-title">
					{{ block.title }}
				</h2>
				<p v-if="block.text" class="utrecht-paragraph pq-signin__block-text">
					{{ block.text }}
				</p>
				<div
					v-if="(block.buttons || []).length"
					class="pq-signin__block-buttons">
					<a
						v-for="button in block.buttons"
						:key="button.label"
						class="pq-signin__block-button"
						:href="button.href">
						{{ button.label }}
					</a>
				</div>
				<a
					v-if="block.link"
					class="utrecht-link pq-signin__block-link"
					:href="block.link.href">
					<PathGlyph :d="CHEVRON" fill="currentColor" />
					{{ block.link.label }}
				</a>
			</section>
			<p v-if="page.staffLink" class="utrecht-paragraph pq-signin__staff">
				{{ page.staffLink.text }}
				<a class="utrecht-link" :href="page.staffLink.href">{{
					page.staffLink.label
				}}</a>
			</p>
		</div>

		<!-- In the split layout (signInPage.layout "split") the panel is the
		     brand half of the page, before the form, with a label over its
		     title, a lead, the points, and a line of marks at its foot
		     (boards conduction/PtSignIn, commonground/PtSignIn). -->
		<aside
			v-else-if="panel"
			ref="panelHost"
			class="pq-signin__panel"
			:class="[
				panel.tone ? 'pq-signin__panel--' + panel.tone : '',
				{ 'pq-signin__panel--hex-wave': waveWanted },
			]"
			:aria-label="panel.title || undefined"
			data-testid="site-signin-panel">
			<!-- The portal's light logo over the panel's words (panel.logo
			     "inverse", board commonground/PtSignIn). -->
			<span
				v-if="panel.logo === 'inverse'"
				class="pq-signin__panel-logo"
				role="img"
				:aria-label="panel.wordmark || undefined"
				:aria-hidden="panel.wordmark ? undefined : 'true'"
				data-testid="site-signin-panel-logo" />
			<p
				v-if="panel.eyebrow"
				class="pq-signin__panel-eyebrow"
				data-testid="site-signin-panel-eyebrow">
				<span class="pq-signin__panel-hex" aria-hidden="true" />
				{{ panel.eyebrow }}
			</p>
			<h2 v-if="panel.title" class="utrecht-heading-3 pq-signin__panel-title">
				{{ panel.title }}
			</h2>
			<p
				v-if="panel.text"
				class="pq-signin__panel-text"
				data-testid="site-signin-panel-text">
				{{ panel.text }}
			</p>
			<ul class="pq-signin__points">
				<li
					v-for="point in panel.items"
					:key="point.title"
					class="pq-signin__point">
					<span class="pq-signin__point-mark" aria-hidden="true">
						<svg viewBox="0 0 24 24" focusable="false">
							<path
								:d="icons[point.icon] || CHECK"
								fill="currentColor" />
						</svg>
					</span>
					<span>
						<span class="pq-signin__point-title">{{ point.title }}</span>
						<span v-if="point.text" class="pq-signin__point-text">{{
							point.text
						}}</span>
					</span>
				</li>
			</ul>
			<!-- A panel that holds the help (panel.holds "help", board
			     commonground/PtSignIn) also says who the one way in is for,
			     under the points; the card keeps only the form
			     (sign-in-panel-holds-help). -->
			<section
				v-if="routeInPanel"
				class="pq-signin__account-help pq-signin__account-help--panel"
				aria-labelledby="pq-signin-route-help"
				data-testid="site-signin-route-help">
				<h2
					id="pq-signin-route-help"
					class="utrecht-heading-3 pq-signin__account-help-title">
					{{ routeInPanel.title }}
				</h2>
				<p
					v-if="routeInPanel.text"
					class="utrecht-paragraph pq-signin__account-help-text">
					{{ routeInPanel.text }}
				</p>
			</section>
			<!-- In the full-bleed layout the explaining text stands in the left
			     column, under the points, in the panel's light type; the card on
			     the right keeps only the form (sign-in-workplace-card). -->
			<section
				v-if="helpInPanel"
				class="pq-signin__account-help pq-signin__account-help--panel"
				aria-labelledby="pq-signin-account-help"
				data-testid="site-signin-account-help">
				<h2
					id="pq-signin-account-help"
					class="utrecht-heading-3 pq-signin__account-help-title">
					{{ accountHelp.title }}
				</h2>
				<p
					v-if="accountHelp.text"
					class="utrecht-paragraph pq-signin__account-help-text">
					{{ accountHelp.text }}
				</p>
				<p
					v-if="accountHelp.link"
					class="utrecht-paragraph pq-signin__account-help-text">
					{{ accountHelp.link.text }}
					<a
						class="utrecht-link"
						:href="accountHelp.link.href"
						data-testid="site-signin-account-help-link"
						>{{ accountHelp.link.label }}</a
					>
				</p>
			</section>
			<ul
				v-if="badges.length"
				class="pq-signin__badges"
				data-testid="site-signin-panel-badges">
				<li v-for="badge in badges" :key="badge" class="pq-signin__badge">
					<span class="pq-signin__panel-hex" aria-hidden="true" />
					{{ badge }}
				</li>
			</ul>
			<p
				v-if="panel.poweredBy"
				class="pq-signin__powered"
				data-testid="site-signin-panel-powered">
				{{ panel.poweredBy }}
			</p>
		</aside>
	</div>
</template>

<script>
import { defineAsyncComponent } from 'vue'
import PathGlyph from '../PathGlyph.vue'
import { signInNoticeLink } from '../../lib/blockProps.js'
import icons from '../../lib/menuIcons.js'
import { NARROW, waveOptions } from '../../lib/signInWave.js'

// The button links' classes need their stylesheet, or the browser draws its own blue link.
import '@utrecht/button-link-css/dist/index.css'

/**
 * Load nextcloud-vue's framework-free hex wave and its stylesheet, in one
 * chunk of their own, so no other sign-in pays for them.
 *
 * @return {Promise<Function>} mountHexWave.
 *
 * @spec openspec/specs/portal-scoping-and-auth/spec.md#requirement-the-conduction-sign-in-panel-may-carry-the-hex-wave
 */
async function loadHexWave() {
	const [{ mountHexWave }] = await Promise.all([
		import(
			/* webpackChunkName: "hex-wave" */ '@conduction/nextcloud-vue/src/utils/hexWave.js'
		),
		import(
			/* webpackChunkName: "hex-wave" */ '@conduction/nextcloud-vue/src/css/hex-wave.css'
		),
	])
	return mountHexWave
}

/**
 * The sign-in page of a portal that writes its cards (`authentication.modeLabels`)
 * or its page text (`authentication.signInPage`). Strings come in as props.
 *
 * @spec openspec/specs/site-chrome/spec.md#requirement-the-sign-in-page-must-offer-each-way-in-as-a-card-for-its-role
 */
export default {
	name: 'SignInPage',

	// On demand: the form only shows when the instance switch is on.
	components: {
		PathGlyph,
		EmailLinkForm: defineAsyncComponent(() => import('../EmailLinkForm.vue')),
		PasswordSignIn: defineAsyncComponent(() => import('./PasswordSignIn.vue')),
	},

	props: {
		/** The sign-in routes, each with its `card` (authApi signInRoutes). */
		routes: { type: Array, default: () => [] },
		/** The portal's `authentication.signInPage`. */
		page: { type: Object, default: () => ({}) },
		welcomeLabel: { type: String, default: 'Welkom' },
		/** The note under a one-click demo way in. */
		demoLabel: {
			type: String,
			default: 'Alleen op deze demo. Er wordt geen wachtwoord gevraagd.',
		},

		introLabel: { type: String, default: 'Log in om uw gegevens te bekijken.' },
		/** The link to Nextcloud's own password reset. */
		lostPasswordLabel: { type: String, default: 'Wachtwoord vergeten' },
		/** The link to Nextcloud's own registration (REQ-NCL-005). */
		registerLabel: { type: String, default: 'Account aanmaken' },
		/**
		 * Where the case-number way in sits on this page; empty when the portal offers none.
		 */
		followCaseHref: { type: String, default: '' },
		/** The label of the case-number link on the account card. */
		followCaseLabel: {
			type: String,
			default: 'Een zaak volgen met het zaaknummer',
		},

		noWayLabel: {
			type: String,
			default: 'Er is nog geen manier van inloggen ingesteld.',
		},

		/** The user field's label when the card names none. */
		userLabel: { type: String, default: 'E-mailadres' },
		/** The password field's label when the card names none. */
		passwordLabel: { type: String, default: 'Wachtwoord' },
		/** What the form says when the platform cannot be reached. */
		failedLabel: {
			type: String,
			default: 'Inloggen lukt nu niet. Probeer het later opnieuw.',
		},
	},

	data() {
		return {
			// The mounted hex wave's handle, or null.
			wave: null,
			// The narrow-width query the wave's origin follows, while a wave is up.
			narrow: null,
			icons,
			// Material Design Icons (Apache 2.0): information-outline, check.
			INFO: 'M11 9h2V7h-2m1 13c-4.41 0-8-3.59-8-8s3.59-8 8-8 8 3.59 8 8-3.59 8-8 8m0-18A10 10 0 0 0 2 12a10 10 0 0 0 10 10 10 10 0 0 0 10-10A10 10 0 0 0 12 2m-1 15h2v-6h-2v6Z',
			CHECK: 'M21 7 9 19l-5.5-5.5 1.41-1.41L9 16.17 19.59 5.59 21 7Z',
			// chevron-right.
			CHEVRON: 'M8.59,16.58L13.17,12L8.59,7.41L10,6L16,12L10,18L8.59,16.58Z',
		}
	},

	computed: {
		/**
		 * The notice's link (`notice.linkLabel` and `linkHref`), or null.
		 *
		 * @return {{label: string, href: string}|null}
		 *
		 * @spec openspec/changes/site-form-posts-to-an-allowed-remote-endpoint/specs/landing-page-provisioning/spec.md#scenario-the-visitor-asks-for-access
		 */
		noticeLink() {
			return this.page.notice ? signInNoticeLink(this.page.notice) : null
		},

		/**
		 * Whether the split panel carries the beating hex grid (board
		 * conduction/SignInAnimated): only when the portal writes
		 * `panel.motif: "hex-wave"`, so only the set that draws hexes gets them.
		 *
		 * @return {boolean}
		 *
		 * @spec openspec/specs/portal-scoping-and-auth/spec.md#requirement-the-conduction-sign-in-panel-may-carry-the-hex-wave
		 */
		waveWanted() {
			return this.split && this.panel?.motif === 'hex-wave'
		},

		/**
		 * The full-bleed split (board conduction/PtSignIn, on the layout of
		 * conduction/SignInAnimated): the panel's ground fills the whole page,
		 * its words sit low on the left and the form card stands on it at the
		 * right, with the set's light logo top left. Only in the split layout,
		 * when the panel writes `layout: "fullBleed"`.
		 *
		 * @return {boolean}
		 *
		 * @spec openspec/changes/sign-in-full-bleed/specs/portaliq-cms/spec.md#requirement-the-split-sign-in-may-fill-the-page-with-its-panel
		 */
		fullBleed() {
			return this.split && this.panel?.layout === 'fullBleed'
		},

		/**
		 * The block on how to get an account, when it has a title.
		 *
		 * @return {object|null} `{title, text?, link?}`.
		 *
		 * @spec openspec/changes/sign-in-full-bleed/specs/portaliq-cms/spec.md#requirement-the-sign-in-may-say-how-to-get-an-account
		 */
		accountHelp() {
			const help = this.page.accountHelp
			return help && typeof help === 'object' && help.title ? help : null
		},

		/**
		 * Whether the account help stands in the panel's left column rather
		 * than under the form: in the full-bleed layout, so the card stays as
		 * small as the workplace login's.
		 *
		 * @return {boolean}
		 *
		 * @spec openspec/changes/sign-in-workplace-card/specs/portaliq-cms/spec.md#requirement-a-full-bleed-sign-in-keeps-its-card-as-plain-as-the-workplace-login
		 */
		helpInPanel() {
			return (this.fullBleed || this.holdsHelp) && this.accountHelp !== null
		},

		/**
		 * Whether the split panel holds the explaining text (`panel.holds:
		 * "help"`, board commonground/PtSignIn): the card keeps only the form,
		 * as in the full-bleed layout, and the panel's column also says who
		 * the one way in is for.
		 *
		 * @return {boolean}
		 *
		 * @spec openspec/changes/sign-in-panel-holds-help/specs/portaliq-cms/spec.md#requirement-a-split-sign-in-panel-may-hold-the-explaining-text
		 */
		holdsHelp() {
			return this.split && this.panel?.holds === 'help'
		},

		/**
		 * The one way in's card title and line, shown in the panel when the
		 * panel holds the help and the card is plain.
		 *
		 * @return {object|null} `{title, text?}`.
		 *
		 * @spec openspec/changes/sign-in-panel-holds-help/specs/portaliq-cms/spec.md#requirement-a-split-sign-in-panel-may-hold-the-explaining-text
		 */
		routeInPanel() {
			if (!this.holdsHelp || !this.plainCard) {
				return null
			}
			const card = this.routes[0].card || {}
			return card.title ? { title: card.title, text: card.text } : null
		},

		/**
		 * Whether the one way in is drawn without a card head of its own: in
		 * the full-bleed layout with a single route, where the page's eyebrow,
		 * title and line already head the card; likewise when the split panel
		 * holds the help. With more ways in each keeps its title, so a visitor
		 * can tell them apart.
		 *
		 * @return {boolean}
		 *
		 * @spec openspec/changes/sign-in-workplace-card/specs/portaliq-cms/spec.md#requirement-a-full-bleed-sign-in-keeps-its-card-as-plain-as-the-workplace-login
		 */
		plainCard() {
			return (this.fullBleed || this.holdsHelp) && this.routes.length === 1
		},

		/**
		 * @return {Array<object>} The blocks beside the cards.
		 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-sign-in-page-may-carry-blocks-beside-its-cards
		 */
		blocks() {
			return Array.isArray(this.page.blocks) ? this.page.blocks : []
		},

		/**
		 * @return {object|null} The card of ways in this instance does not offer.
		 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-sign-in-page-may-show-ways-in-this-instance-does-not-offer
		 */
		unavailable() {
			const card = this.page.unavailable
			return card && typeof card === 'object' ? card : null
		},

		/** @return {Array<object>} Its buttons. */
		unavailableButtons() {
			return Array.isArray(this.unavailable?.buttons)
				? this.unavailable.buttons
				: []
		},

		/**
		 * @return {object|null} The side panel, when it holds a point.
		 */
		panel() {
			const panel = this.page.panel
			return panel && Array.isArray(panel.items) && panel.items.length > 0
				? panel
				: null
		},

		/**
		 * The split layout: the panel as the brand half of the page and the
		 * ways in on a card beside it. Only with a panel to show.
		 *
		 * @return {boolean}
		 */
		split() {
			return (
				this.page.layout === 'split'
				&& this.panel !== null
				&& this.blocks.length === 0
			)
		},

		/** @return {Array<string>} The marks at the panel's foot. */
		badges() {
			const badges = this.panel?.badges
			return Array.isArray(badges)
				? badges.filter((badge) => typeof badge === 'string' && badge !== '')
				: []
		},
	},

	watch: {
		/**
		 * Draw or drop the wave when the panel starts or stops asking for it.
		 *
		 * @spec openspec/specs/portal-scoping-and-auth/spec.md#requirement-the-conduction-sign-in-panel-may-carry-the-hex-wave
		 */
		waveWanted() {
			this.$nextTick(() => this.syncWave())
		},
	},

	mounted() {
		this.syncWave()
	},

	/**
	 * Take the wave away with the page.
	 *
	 * @spec openspec/specs/portal-scoping-and-auth/spec.md#requirement-the-conduction-sign-in-panel-may-carry-the-hex-wave
	 */
	beforeUnmount() {
		this.dropWave()
	},

	methods: {
		/**
		 * Draw the hex wave into the panel, or take it away. The grid is
		 * nextcloud-vue's framework-free mountHexWave with its stylesheet, the
		 * same source thematiq's Nextcloud login draws (change
		 * login-hex-wave), loaded on demand so no other sign-in pays for it.
		 * Its own stylesheet shows the still grid under prefers-reduced-motion.
		 *
		 * @return {Promise<void>}
		 *
		 * @spec openspec/specs/portal-scoping-and-auth/spec.md#requirement-the-conduction-sign-in-panel-may-carry-the-hex-wave
		 */
		async syncWave() {
			if (!this.waveWanted) {
				this.dropWave()
				return
			}
			if (this.wave || !this.waveHost()) {
				return
			}
			this.mountWave(await loadHexWave())
		},

		/**
		 * Mount the wave in the panel, unless the panel went or already has one.
		 *
		 * @param {Function} mountHexWave nextcloud-vue's mountHexWave.
		 * @return {void}
		 *
		 * @spec openspec/specs/portal-scoping-and-auth/spec.md#requirement-the-conduction-sign-in-panel-may-carry-the-hex-wave
		 */
		mountWave(mountHexWave) {
			const host = this.waveHost()
			if (!host || this.wave || !this.waveWanted) {
				return
			}
			this.wave = mountHexWave(host, this.waveOrigin())
			this.followNarrow()
		},

		/**
		 * Lay the wave out again when the page crosses the narrow width, so the
		 * origin cell (and the emblem in it) moves with the wordmark beside it.
		 *
		 * @return {void}
		 *
		 * @spec openspec/changes/sign-in-full-bleed/specs/portaliq-cms/spec.md#requirement-the-split-sign-in-may-fill-the-page-with-its-panel
		 */
		followNarrow() {
			const win = this.$el?.ownerDocument?.defaultView
			if (this.narrow || !win || typeof win.matchMedia !== 'function') {
				return
			}
			const query = win.matchMedia(NARROW)
			const onChange = () => this.wave?.update(this.waveOrigin())
			query.addEventListener?.('change', onChange)
			this.narrow = () => query.removeEventListener?.('change', onChange)
		},

		/**
		 * Where the wave draws: the whole page in the full-bleed layout,
		 * else the panel.
		 *
		 * @return {HTMLElement|undefined}
		 *
		 * @spec openspec/changes/sign-in-full-bleed/specs/portaliq-cms/spec.md#requirement-the-split-sign-in-may-fill-the-page-with-its-panel
		 */
		waveHost() {
			return this.fullBleed ? this.$el : this.$refs.panelHost
		},

		/**
		 * The wave's origin cell: in the full-bleed layout the set's light
		 * emblem takes that cell top left, as on the workplace login (board
		 * conduction/SignInAnimated), at the origin the stylesheet names;
		 * else the cell sits high in the panel.
		 *
		 * @return {{originX: string, originY: string, emblem?: string}}
		 *
		 * @spec openspec/changes/sign-in-full-bleed/specs/portaliq-cms/spec.md#requirement-the-split-sign-in-may-fill-the-page-with-its-panel
		 */
		waveOrigin() {
			const el = this.$el
			const win = el?.ownerDocument?.defaultView
			const style =
				this.fullBleed && win && typeof win.getComputedStyle === 'function'
					? win.getComputedStyle(el)
					: null
			return waveOptions(style, this.fullBleed)
		},

		/**
		 * Take the wave away, when there is one.
		 *
		 * @return {void}
		 *
		 * @spec openspec/specs/portal-scoping-and-auth/spec.md#requirement-the-conduction-sign-in-panel-may-carry-the-hex-wave
		 */
		dropWave() {
			this.narrow?.()
			this.narrow = null
			this.wave?.destroy()
			this.wave = null
		},

		/**
		 * Whether the account way in asks for its fields in the page.
		 *
		 * @param {object} way The route.
		 * @return {boolean}
		 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-account-way-in-may-ask-for-its-fields-in-the-page
		 */
		passwordForm(way) {
			return (
				way.mode === 'nextcloud'
				&& way.card?.form === 'password'
				&& Boolean(way.href)
			)
		},

		/**
		 * Whether the card carries a mark: not when the portal names the icon `none`.
		 *
		 * @param {object} way The route.
		 * @return {boolean}
		 */
		hasMark(way) {
			return way.card?.icon !== 'none'
		},

		/**
		 * Whether a card's line stands as the card's own row, after its title,
		 * rather than inside the title's block: on a page with blocks a card
		 * without a mark lays its title and line out as the card's rows
		 * already (`display: contents`), so the line belongs there in the
		 * document too.
		 *
		 * @param {object} way The route.
		 * @return {boolean} True to set the line after the card's head.
		 * @spec openspec/changes/archive/2026-12-06-sign-in-card-text-own-row/specs/portaliq-cms/spec.md
		 */
		textOwnRow(way) {
			return this.blocks.length > 0 && !this.hasMark(way)
		},

		/**
		 * The mark a government way in carries as text: DigiD and eHerkenning
		 * are known by their name on a dark tile, as their own sites show it.
		 * A card that names an icon draws that icon instead, as the board of
		 * Mijn Zuiddrecht draws a lock on its eHerkenning card
		 * (signin-card-matches-board).
		 *
		 * @param {object} way The route.
		 * @return {string} The text, or '' to draw an icon.
		 * @spec openspec/changes/signin-card-matches-board/specs/portal-sign-in-in-page/spec.md#scenario-the-eherkenning-card-carries-the-boards-icon
		 */
		markText(way) {
			if (icons[way.card && way.card.icon]) {
				return ''
			}
			return (
				{ digid: 'DigiD', eherkenning: 'eH', eidas: 'eIDAS' }[way.mode] || ''
			)
		},

		/**
		 * The card's icon: the one the portal names, else a person.
		 *
		 * @param {object} way The route.
		 * @return {string} SVG path data.
		 */
		iconPath(way) {
			return icons[way.card && way.card.icon] || icons.AccountOutline
		},
	},
}
</script>
