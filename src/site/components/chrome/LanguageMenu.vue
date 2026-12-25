<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<template>
	<!--
		THE LANGUAGES AS ONE BUTTON BESIDE THE BELL (board conduction/PtChrome):
		a globe and the current language's code; it opens the portal's
		languages as a list, the current one checked. Each entry is a link to
		this page in that language, so choosing one works without script too.
	-->
	<div
		class="pq-language-menu"
		data-testid="site-language-menu"
		@keydown.esc="close">
		<button
			type="button"
			class="pq-language-menu__button"
			aria-haspopup="menu"
			:aria-expanded="String(open)"
			aria-controls="pq-language-menu-list"
			:aria-label="buttonLabel"
			data-testid="site-language-menu-button"
			@click="open = !open">
			<svg
				class="pq-language-menu__globe"
				viewBox="0 0 24 24"
				aria-hidden="true"
				focusable="false">
				<path :d="GLOBE" fill="currentColor" />
			</svg>
			<span class="pq-language-menu__code" aria-hidden="true">{{
				currentCode
			}}</span>
			<svg
				class="pq-language-menu__chevron"
				viewBox="0 0 24 24"
				aria-hidden="true"
				focusable="false">
				<path :d="CHEVRON" fill="currentColor" />
			</svg>
		</button>
		<ul
			v-show="open"
			id="pq-language-menu-list"
			class="pq-header-tools__menu-list pq-language-menu__list"
			role="menu"
			:aria-label="label">
			<li
				v-for="entry in entries"
				:key="entry.locale"
				role="none"
				data-testid="site-language-menu-item">
				<a
					role="menuitemradio"
					:aria-checked="String(isCurrent(entry))"
					:href="entry.href"
					:hreflang="entry.locale"
					:lang="entry.locale">
					<span class="pq-language-menu__name">{{ entry.label }}</span>
					<svg
						v-if="isCurrent(entry)"
						class="pq-language-menu__check"
						viewBox="0 0 24 24"
						aria-hidden="true"
						focusable="false">
						<path :d="CHECK" fill="currentColor" />
					</svg>
				</a>
			</li>
		</ul>
	</div>
</template>

<script>
/**
 * The base of a locale (`nl` of `nl-NL`), lower case.
 *
 * @param {string} locale The locale.
 * @return {string} Its language.
 */
function baseOf(locale) {
	return String(locale || '')
		.toLowerCase()
		.split(/[-_]/)[0]
}

/**
 * The portal's languages as one button with a globe and the current code,
 * opening the list of languages (board conduction/PtChrome). Every string is
 * a prop, so it mounts at a public origin.
 *
 * @spec openspec/specs/site-chrome/spec.md#requirement-a-portal-may-offer-its-languages-as-one-button-beside-the-bell
 */
export default {
	name: 'LanguageMenu',

	props: {
		/** The portal's languages, `{locale, label, href}`, as the switch lists them. */
		entries: { type: Array, default: () => [] },
		/** The page's language. */
		current: { type: String, default: '' },
		/** The switch's accessible name, such as "Taal". */
		label: { type: String, default: 'Taal' },
	},

	data() {
		return {
			open: false,
			GLOBE: 'M17.9,17.39C17.64,16.59 16.89,16 16,16H15V13A1,1 0 0,0 14,12H8V10H10A1,1 0 0,0 11,9V7H13A2,2 0 0,0 15,5V4.59C17.93,5.77 20,8.64 20,12C20,14.08 19.2,15.97 17.9,17.39M11,19.93C7.05,19.44 4,16.08 4,12C4,11.38 4.08,10.78 4.21,10.21L9,15V16A2,2 0 0,0 11,18M12,2A10,10 0 0,0 2,12A10,10 0 0,0 12,22A10,10 0 0,0 22,12A10,10 0 0,0 12,2Z',
			CHEVRON: 'M7.41,8.58L12,13.17L16.59,8.58L18,10L12,16L6,10L7.41,8.58Z',
			CHECK: 'M21,7L9,19L3.5,13.5L4.91,12.09L9,16.17L19.59,5.59L21,7Z',
		}
	},

	computed: {
		/**
		 * @return {string} The current language as the button shows it: NL, EN.
		 * @spec openspec/specs/site-chrome/spec.md#requirement-a-portal-may-offer-its-languages-as-one-button-beside-the-bell
		 */
		currentCode() {
			return baseOf(this.current).toUpperCase()
		},

		/**
		 * The button's accessible name: the switch's name and the current
		 * language in full, so a screen reader hears more than "NL".
		 *
		 * @return {string}
		 * @spec openspec/specs/site-chrome/spec.md#requirement-a-portal-may-offer-its-languages-as-one-button-beside-the-bell
		 */
		buttonLabel() {
			const entry = this.entries.find((item) => this.isCurrent(item))
			return entry ? this.label + ': ' + entry.label : this.label
		},
	},

	methods: {
		/**
		 * @param {object} entry A language entry.
		 * @return {boolean} Whether it is the page's language.
		 * @spec openspec/specs/site-chrome/spec.md#requirement-a-portal-may-offer-its-languages-as-one-button-beside-the-bell
		 */
		isCurrent(entry) {
			return baseOf(entry?.locale) === baseOf(this.current)
		},

		/**
		 * Close the list.
		 *
		 * @return {void}
		 * @spec openspec/specs/site-chrome/spec.md#requirement-a-portal-may-offer-its-languages-as-one-button-beside-the-bell
		 */
		close() {
			this.open = false
		},
	},
}
</script>
