<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<template>
	<!--
		THE RIGHT HALF OF A DESIGNED HEADER (site-chrome-follows-the-design):
		the search box, then one button to the resident's own area while signed
		out, or the person chip and "Uitloggen" while signed in. On a phone the
		menu button opens the navigation bar and the search box.

		Loaded on demand by BrandHeader, only for a portal that declares an
		account label or a header search: the site's entry carries none of it.
	-->
	<div
		class="pq-header-tools"
		:class="{
			'pq-header-tools--compact-menu': compactMenu,
			'pq-header-tools--phone-account': session && phoneMenuHoldsAccount,
		}"
		data-testid="site-header-tools">
		<form
			v-if="searchBox.enabled"
			class="pq-header-tools__search"
			:class="{ 'pq-header-tools__search--open': menuOpen }"
			role="search"
			data-testid="site-header-search"
			@submit.prevent="$emit('search', term.trim())">
			<input
				v-model="term"
				type="search"
				class="utrecht-textbox pq-header-tools__input"
				:placeholder="hint"
				:aria-label="searchBox.label || hint"
				:role="searchBox.suggest ? 'combobox' : null"
				:aria-autocomplete="searchBox.suggest ? 'list' : null"
				:aria-expanded="
					searchBox.suggest ? String(suggestState.expanded) : null
				"
				:aria-controls="searchBox.suggest ? suggestListId : null"
				:aria-activedescendant="suggestState.activeId || null"
				data-testid="site-header-search-input"
				@keydown="onSuggestKey" />
			<SearchSuggestions
				v-if="searchBox.suggest"
				ref="suggestions"
				:query="term"
				:listId="suggestListId"
				@state="suggestState = $event"
				@choose="openSuggestion" />
			<button type="submit" class="pq-header-tools__submit">
				<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
					<path
						:d="SEARCH"
						fill="none"
						stroke="currentColor"
						stroke-width="2.4"
						stroke-linecap="round" />
				</svg>
				<span class="sr-only">{{ searchLabel }}</span>
			</button>
		</form>

		<!-- Signed out the globe button stands before the way in. -->
		<LanguageMenu
			v-if="!session && languageMenu.length > 1"
			:entries="languageMenu"
			:current="languageCurrent"
			:label="languageLabel" />

		<!-- One box for the signed-in controls: on a wide screen it adds
		     nothing (display: contents), on a phone it keeps the bell, the
		     help and the person on the logo row (board conduction/PtHeader). -->
		<div v-if="session" class="pq-header-tools__session">
			<!-- The languages as one globe button beside the bell, when the
			     portal asks for it (headerTools.languageMenu, board conduction/PtChrome). -->
			<LanguageMenu
				v-if="languageMenu.length > 1"
				:entries="languageMenu"
				:current="languageCurrent"
				:label="languageLabel" />
			<!-- The bell and help buttons the portal declares in headerTools
			     (boards conduction/PtHeader, commonground/PtHeader). -->
			<a
				v-for="action in actions"
				:key="action.kind"
				class="pq-header-tools__action"
				:class="'pq-header-tools__action--' + action.kind"
				:href="hrefFor(action.route)"
				:aria-label="action.label"
				data-testid="site-header-action"
				:data-kind="action.kind"
				@click.prevent="$emit('navigate', action.route)">
				<PathGlyph
					:d="action.kind === 'help' ? HELP : BELL"
					fill="currentColor" />
				<span
					v-if="action.count"
					class="pq-header-tools__count"
					aria-hidden="true"
					>{{ action.count }}</span
				>
			</a>
			<div
				v-if="accountMenu"
				class="pq-header-tools__account-menu"
				data-testid="site-account-menu"
				@keydown.esc="accountMenuOpen = false">
				<button
					type="button"
					class="pq-header-tools__chip"
					aria-haspopup="menu"
					:aria-expanded="String(accountMenuOpen)"
					aria-controls="pq-account-menu"
					data-testid="site-own-area"
					@click="accountMenuOpen = !accountMenuOpen">
					<span
						v-if="person"
						class="pq-header-tools__initials"
						aria-hidden="true"
						>{{ person.initials }}</span
					>
					<span class="pq-header-tools__who">
						<span
							class="pq-header-tools__name"
							data-testid="site-auth-subject"
							>{{ person ? person.name : signedInLabel }}</span
						>
						<span
							v-if="person && person.subline"
							class="pq-header-tools__subline"
							data-testid="site-auth-subline"
							>{{ person.subline }}</span
						>
					</span>
					<!-- The menu wording follows the visible name, so the
					accessible name starts with what is on screen (WCAG 2.5.3). -->
					<span
						v-if="person"
						class="pq-header-tools__hint"
						data-testid="site-own-area-hint"
						>,
						{{ accountMenuLabel.replace('{name}', person.name) }}</span
					>
					<PathGlyph
						class="pq-header-tools__chevron"
						:d="CHEVRON"
						fill="currentColor" />
				</button>
				<ul
					v-show="accountMenuOpen"
					id="pq-account-menu"
					class="pq-header-tools__menu-list"
					role="menu">
					<!-- The person's organisations, the one they read for checked,
					     when they read for more than one (headerTools.organisationSwitch,
					     board conduction/PtChrome). -->
					<template v-if="organisations.length > 1">
						<li
							role="none"
							data-testid="site-account-menu-organisations">
							<ul
								class="pq-header-tools__organisations"
								role="group"
								:aria-label="organisationLabel">
								<li
									v-for="organisation in organisations"
									:key="organisation.clientId"
									role="none"
									data-testid="site-account-menu-organisation">
									<button
										type="button"
										role="menuitemradio"
										class="pq-header-tools__organisation"
										:aria-checked="
											String(organisation.active === true)
										"
										@click="chooseOrganisation(organisation)">
										<span
											class="pq-header-tools__organisation-initials"
											aria-hidden="true"
											>{{
												initialsOf(
													organisation.organisationName,
												)
											}}</span
										>
										<span
											class="pq-header-tools__organisation-name"
											>{{
												organisation.organisationName
											}}</span
										>
										<svg
											v-if="organisation.active === true"
											class="pq-header-tools__organisation-check"
											viewBox="0 0 24 24"
											aria-hidden="true"
											focusable="false">
											<path :d="CHECK" fill="currentColor" />
										</svg>
									</button>
								</li>
							</ul>
						</li>
						<li role="separator" class="pq-header-tools__separator" />
					</template>
					<!-- The portal's own entries (headerTools.menuItems), such
					     as "Je gegevens" (board commonground/PtHeader), with the
					     own area before them when the portal asks for it
					     (headerTools.accountEntryFirst, board conduction/PtChrome). -->
					<li
						v-for="entry in leadingEntries"
						:key="entry.key"
						role="none"
						:data-testid="
							entry.own
								? 'site-account-menu-own-area'
								: 'site-account-menu-item'
						">
						<a
							role="menuitem"
							:href="entry.href"
							@click.prevent="openEntry(entry)"
							>{{ entry.label }}</a
						>
					</li>
					<!-- The other languages, when the portal lists them here
					     instead of in the header (headerTools.languagesInMenu). -->
					<li
						v-for="link in languageLinks"
						:key="'lang-' + link.locale"
						role="none"
						data-testid="site-account-menu-language">
						<a
							role="menuitem"
							:href="link.href"
							:hreflang="link.locale"
							:lang="link.locale"
							>{{ link.label }}</a
						>
					</li>
					<li v-if="accountLink && !accountEntryFirst" role="none">
						<a
							role="menuitem"
							:href="ownEntryHref"
							@click.prevent="openAccountLink"
							>{{ accountLink.label }}</a
						>
					</li>
					<li role="none">
						<button
							type="button"
							role="menuitem"
							data-testid="site-signout"
							@click="signOut">
							{{ signOutLabel }}
						</button>
					</li>
				</ul>
			</div>
			<a
				v-else-if="accountLink"
				class="pq-header-tools__chip"
				:href="accountLink.href"
				data-testid="site-own-area"
				@click.prevent="$emit('navigate', accountLink.route)">
				<span
					v-if="person"
					class="pq-header-tools__initials"
					aria-hidden="true"
					>{{ person.initials }}</span
				>
				<svg
					v-else
					class="pq-header-tools__initials"
					viewBox="0 0 24 24"
					aria-hidden="true"
					focusable="false"
					data-testid="site-auth-person-icon">
					<path
						:d="PERSON"
						fill="none"
						stroke="currentColor"
						stroke-width="2.4"
						stroke-linecap="round" />
				</svg>
				<span class="pq-header-tools__who">
					<span
						class="pq-header-tools__name"
						data-testid="site-auth-subject"
						>{{ person ? person.name : signedInLabel }}</span
					>
					<span
						v-if="person && person.subline"
						class="pq-header-tools__subline"
						data-testid="site-auth-subline">
						{{ person.subline }}
					</span>
				</span>
				<span
					v-if="pillLabel"
					class="pq-header-tools__hint"
					data-testid="site-own-area-hint"
					>, {{ pillLabel }}</span
				>
			</a>
			<button
				v-if="!accountMenu"
				type="button"
				class="pq-header-tools__signout"
				data-testid="site-signout"
				@click="$emit('signout')">
				{{ signOutLabel }}
			</button>
		</div>
		<a
			v-else-if="accountLabel"
			class="utrecht-button-link utrecht-button-link--html-a pq-header-tools__account"
			:class="
				signIn
					? 'pq-header-tools__sign-in'
					: 'utrecht-button-link--primary-action'
			"
			:href="accountHref"
			data-testid="site-account-button"
			@click.prevent="$emit('navigate', accountRoute)">
			<svg
				v-if="!signIn"
				viewBox="0 0 24 24"
				aria-hidden="true"
				focusable="false">
				<path
					:d="PERSON"
					fill="none"
					stroke="currentColor"
					stroke-width="2.4"
					stroke-linecap="round" />
			</svg>
			<!-- A portal that names a sign-in word (headerTools.signIn) draws
			     the way in as a plain link with that word, so the masthead's one
			     action stays the only filled button (board commonground/PtHeader:
			     "Inloggen"). -->
			{{ signIn || accountLabel }}
		</a>

		<!-- The account part of the one phone menu, under the nav while the
		     menu is open (headerTools.phoneMenuHoldsAccount, board
		     conduction/PtChromePhone): the person with their address, their
		     organisations, then the account menu's entries. Phones only. -->
		<div
			v-if="session && phoneMenuHoldsAccount && menuOpen"
			class="pq-header-tools__phone-account"
			data-testid="site-phone-account">
			<p v-if="person" class="pq-header-tools__phone-person">
				<span class="pq-header-tools__initials" aria-hidden="true">{{
					person.initials
				}}</span>
				<span class="pq-header-tools__who">
					<span class="pq-header-tools__name">{{ person.name }}</span>
					<span
						v-if="person.email"
						class="pq-header-tools__subline"
						data-testid="site-phone-account-email"
						>{{ person.email }}</span
					>
				</span>
			</p>
			<p
				v-if="organisations.length > 1"
				id="pq-phone-account-organisations"
				class="pq-header-tools__phone-label"
				data-testid="site-phone-account-organisations-label">
				{{ organisationLabel }}
			</p>
			<ul
				v-if="organisations.length > 1"
				class="pq-header-tools__organisations"
				aria-labelledby="pq-phone-account-organisations">
				<li
					v-for="organisation in organisations"
					:key="'phone-' + organisation.clientId"
					data-testid="site-phone-account-organisation">
					<button
						type="button"
						class="pq-header-tools__organisation"
						:aria-pressed="String(organisation.active === true)"
						@click="chooseOrganisation(organisation)">
						<span
							class="pq-header-tools__organisation-initials"
							aria-hidden="true"
							>{{ initialsOf(organisation.organisationName) }}</span
						>
						<span class="pq-header-tools__organisation-name">{{
							organisation.organisationName
						}}</span>
					</button>
				</li>
			</ul>
			<ul class="pq-header-tools__phone-entries">
				<li
					v-for="entry in leadingEntries"
					:key="'phone-' + entry.key"
					data-testid="site-phone-account-entry">
					<a :href="entry.href" @click.prevent="openEntry(entry)">{{
						entry.label
					}}</a>
				</li>
				<li v-if="accountLink && !accountEntryFirst">
					<a :href="ownEntryHref" @click.prevent="openAccountLink">{{
						accountLink.label
					}}</a>
				</li>
				<li>
					<button
						type="button"
						data-testid="site-phone-account-signout"
						@click="signOut">
						{{ signOutLabel }}
					</button>
				</li>
			</ul>
		</div>

		<button
			v-if="hasMenu"
			type="button"
			class="pq-header-tools__menu"
			:aria-expanded="String(menuOpen)"
			aria-controls="pq-site-navigation"
			data-testid="site-header-menu-toggle"
			@click="$emit('toggleMenu')">
			<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
				<path
					:d="MENU"
					fill="none"
					stroke="currentColor"
					stroke-width="2.4"
					stroke-linecap="round" />
			</svg>
			<span class="pq-header-tools__menu-label">{{ menuLabel }}</span>
		</button>
	</div>
</template>

<script>
import PathGlyph from '../PathGlyph.vue'
import SearchSuggestions from '../SearchSuggestions.vue'
import LanguageMenu from './LanguageMenu.vue'
import { suggestionRoute } from '../../lib/searchSuggestions.js'
import { personOf } from './person.js'

// The button links' classes need their stylesheet, or the browser draws its own blue link.
import '@utrecht/button-link-css/dist/index.css'

/**
 * The search box, the way to the own area and the phone menu button of a
 * designed header. Every string is a prop, so it mounts at a public origin.
 *
 * @spec openspec/specs/site-chrome/spec.md#requirement-the-header-must-carry-the-search-box-and-one-way-to-the-own-area
 */
export default {
	name: 'HeaderTools',

	components: { LanguageMenu, PathGlyph, SearchSuggestions },

	props: {
		/** `{enabled, placeholder}` from headerSearchOf(). */
		searchBox: { type: Object, default: () => ({ enabled: false }) },
		/** The search button's name, and the box's when the portal names no hint. */
		searchLabel: { type: String, default: 'Zoeken' },
		/** The signed-out button's text; empty shows no button. */
		accountLabel: { type: String, default: '' },
		/** The own area's route and address. */
		accountRoute: { type: String, default: '/mijn' },
		/** The signed-out way in as a plain link with this word; empty draws the account button with accountLabel. */
		signIn: { type: String, default: '' },
		accountHref: { type: String, default: '' },
		/** The visitor's portal session, or null. */
		session: { type: Object, default: null },
		/** `{route, href, label}` of the own area while signed in. */
		accountLink: { type: Object, default: null },
		/** The pill's accessible name, "Ingelogd als {name}, naar {own area}". */
		pillLabel: { type: String, default: '' },
		/** The pill's text without a name. */
		signedInLabel: { type: String, default: 'Ingelogd' },
		signOutLabel: { type: String, default: 'Uitloggen' },
		/** Whether there is a navigation bar to open on a phone. */
		hasMenu: { type: Boolean, default: false },
		menuOpen: { type: Boolean, default: false },
		menuLabel: { type: String, default: 'Menu' },
		/** Whether the phone's menu button is an icon on the logo row (headerTools.compactMenu, board conduction/PtHomePhone). */
		compactMenu: { type: Boolean, default: false },
		/** Whether the open phone menu holds the account part and the account button is hidden on a phone (headerTools.phoneMenuHoldsAccount, board conduction/PtChromePhone). */
		phoneMenuHoldsAccount: { type: Boolean, default: false },
		/** `[{kind, route, label, count}]` from headerToolsOf(): the bell and help buttons. */
		actions: { type: Array, default: () => [] },
		/** Whether the chip opens a menu holding the own area and signing out. */
		accountMenu: { type: Boolean, default: false },
		/** Whether the own area comes first in the menu, before the menu's own entries. */
		accountEntryFirst: { type: Boolean, default: false },

		/** The route the own-area entry opens instead of the own area (headerTools.accountEntryRoute); empty keeps the own area. */
		accountEntryRoute: { type: String, default: '' },

		/** `[{route, label}]` from headerToolsOf(): the menu's own entries before the own area. */
		menuItems: { type: Array, default: () => [] },
		/** The other languages as menu links (`{locale, label, href}`), when the account menu lists them. */
		languageLinks: { type: Array, default: () => [] },
		/** The portal's languages (`{locale, label, href}`) for the globe button beside the bell; fewer than two draws none. */
		languageMenu: { type: Array, default: () => [] },
		/** The page's language, which the globe button names and checks. */
		languageCurrent: { type: String, default: '' },
		/** The globe button's accessible name. */
		languageLabel: { type: String, default: 'Taal' },
		/** The person's organisations (`{clientId, organisationName, active}`); fewer than two draws no switch. */
		organisations: { type: Array, default: () => [] },
		/** The organisation switch's accessible name. */
		organisationLabel: { type: String, default: 'Organisatie' },
		/** The chip's accessible name when it opens the menu; {name} is the person. */
		accountMenuLabel: { type: String, default: 'Menu of {name}' },
		/** A route's address, for the action links. */
		hrefFor: { type: Function, default: (route) => '#' + route },
	},

	emits: ['search', 'navigate', 'signout', 'toggleMenu', 'chooseOrganisation'],

	data() {
		return {
			term: '',
			suggestListId: 'pq-header-suggest',
			suggestState: { expanded: false, activeId: '' },
			accountMenuOpen: false,
			// Filled, as boards conduction/PtHeader and commonground/PtHeader draw them.
			BELL: 'M10 21H14C14 22.1 13.1 23 12 23S10 22.1 10 21M21 19V20H3V19L5 17V11C5 7.9 7 5.2 10 4.3V4C10 2.9 10.9 2 12 2S14 2.9 14 4V4.3C17 5.2 19 7.9 19 11V17L21 19M17 11C17 8.2 14.8 6 12 6S7 8.2 7 11V18H17V11Z',
			HELP: 'M11,18H13V16H11V18M12,2A10,10 0 0,0 2,12A10,10 0 0,0 12,22A10,10 0 0,0 22,12A10,10 0 0,0 12,2M12,20C7.59,20 4,16.41 4,12C4,7.59 7.59,4 12,4C16.41,4 20,7.59 20,12C20,16.41 16.41,20 12,20M12,6A4,4 0 0,0 8,10H10A2,2 0 0,1 12,8A2,2 0 0,1 14,10C14,12 11,11.75 11,15H13C13,12.75 16,12.5 16,10A4,4 0 0,0 12,6Z',
			CHEVRON: 'M7.41,8.58L12,13.17L16.59,8.58L18,10L12,16L6,10L7.41,8.58Z',
			CHECK: 'M21,7L9,19L3.5,13.5L4.91,12.09L9,16.17L19.59,5.59L21,7Z',
			// Outlined, as the Zuiddrecht Kop and MobileHome boards draw them: a
			// magnifier, a person and three bars, stroked in the text colour.
			SEARCH: 'M4 11a7 7 0 1 0 14 0a7 7 0 1 0-14 0M20 20l-4-4',
			PERSON: 'M8 8a4 4 0 1 0 8 0a4 4 0 1 0-8 0M4 21c1.5-4 4.5-6 8-6s6.5 2 8 6',
			MENU: 'M4 7h16M4 12h16M4 17h16',
		}
	},

	computed: {
		/**
		 * @return {string} Where the own-area entry points: the portal's account route, else the own area.
		 * @spec openspec/specs/site-chrome/spec.md#requirement-a-portal-may-put-the-own-area-first-in-the-account-menu
		 */
		ownEntryHref() {
			return this.accountEntryRoute
				? this.hrefFor(this.accountEntryRoute)
				: this.accountLink?.href
		},

		/**
		 * The menu entries before the languages: the own area when it comes
		 * first, then the portal's own entries.
		 *
		 * @return {Array<object>} The entries.
		 * @spec openspec/specs/site-chrome/spec.md#requirement-a-portal-may-put-the-own-area-first-in-the-account-menu
		 */
		leadingEntries() {
			const own =
				this.accountLink && this.accountEntryFirst
					? [
							{
								key: 'own-area',
								own: true,
								href: this.ownEntryHref,
								label: this.accountLink.label,
							},
						]
					: []
			const items = this.menuItems.map((item) => ({
				key: item.route,
				own: false,
				route: item.route,
				href: this.hrefFor(item.route),
				label: item.label,
			}))
			return [...own, ...items]
		},

		/**
		 * @return {string} The box's hint and accessible name.
		 */
		hint() {
			return this.searchBox.placeholder || this.searchLabel
		},

		/**
		 * @return {object|null} The person the chip shows.
		 */
		person() {
			return personOf(this.session)
		},
	},

	methods: {
		/**
		 * Close the account menu and follow its account link.
		 *
		 * @return {void}
		 *
		 * @spec openspec/specs/site-chrome/spec.md#requirement-a-portal-may-put-the-own-area-first-in-the-account-menu
		 */
		openAccountLink() {
			this.accountMenuOpen = false
			this.$emit(
				'navigate',
				this.accountEntryRoute || this.accountLink.route,
			)
		},

		/**
		 * Open a leading menu entry: the own area or one of the portal's own entries.
		 *
		 * @param {{own: boolean, route?: string}} entry The entry.
		 * @return {void}
		 *
		 * @spec openspec/specs/site-chrome/spec.md#requirement-a-portal-may-put-the-own-area-first-in-the-account-menu
		 */
		openEntry(entry) {
			if (entry.own) {
				this.openAccountLink()
				return
			}
			this.openMenuItem(entry.route)
		},

		/**
		 * Close the account menu and open one of its entries.
		 *
		 * @param {string} route The entry's route.
		 * @return {void}
		 *
		 * @spec openspec/specs/site-chrome/spec.md#requirement-the-header-must-carry-the-search-box-and-one-way-to-the-own-area
		 */
		openMenuItem(route) {
			this.accountMenuOpen = false
			this.$emit('navigate', route)
		},

		/**
		 * Close the account menu and read for another organisation; the
		 * active one needs nothing.
		 *
		 * @param {{clientId: string, active: boolean}} organisation The chosen organisation.
		 * @return {void}
		 *
		 * @spec openspec/specs/site-chrome/spec.md#requirement-a-person-at-several-clients-switches-the-organisation-from-the-account-menu
		 */
		chooseOrganisation(organisation) {
			this.accountMenuOpen = false
			if (organisation.active !== true) {
				this.$emit('chooseOrganisation', organisation.clientId)
			}
		},

		/**
		 * The first letters of an organisation's first two words (CO, NW).
		 *
		 * @param {string} name The organisation's name.
		 * @return {string} Its initials.
		 *
		 * @spec openspec/specs/site-chrome/spec.md#requirement-a-person-at-several-clients-switches-the-organisation-from-the-account-menu
		 */
		initialsOf(name) {
			return String(name || '')
				.trim()
				.split(/\s+/)
				.slice(0, 2)
				.map((word) => word.charAt(0).toUpperCase())
				.join('')
		},

		/**
		 * Close the account menu and sign out.
		 *
		 * @return {void}
		 */
		signOut() {
			this.accountMenuOpen = false
			this.$emit('signout')
		},

		/**
		 * The search input's keys go to the suggestion list first.
		 *
		 * @param {KeyboardEvent} event The key event.
		 * @return {void}
		 *
		 * @spec openspec/changes/archive/2026-11-24-search-suggestions-while-typing/specs/portal-federated-search/spec.md#requirement-the-suggestion-list-works-by-keyboard-and-screen-reader-req-sst-002
		 */
		onSuggestKey(event) {
			const list = this.$refs.suggestions
			if (list && list.onKey(event)) {
				event.preventDefault()
			}
		},

		/**
		 * A suggestion opens its publication.
		 *
		 * @param {{id: string, kind: string}} item The suggestion.
		 * @return {void}
		 *
		 * @spec openspec/changes/archive/2026-11-24-search-suggestions-while-typing/specs/portal-federated-search/spec.md#requirement-the-search-box-suggests-publications-while-you-type-req-sst-001
		 */
		openSuggestion(item) {
			this.$emit('navigate', suggestionRoute(item))
		},
	},
}
</script>
