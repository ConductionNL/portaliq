<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	The languages this portal serves (design D1 row 52).

	IT ASKS NOBODY WHICH LANGUAGES TO OFFER. The locales come from the portal
	the page is served as, handed down by the shell, so a placement cannot
	advertise a language the portal does not have. An author has no field here
	for the same reason.
-->
<template>
	<section
		v-if="cards && listed.length > 1"
		class="nl-language-nav__card"
		data-testid="nl-language-cards">
		<fieldset class="utrecht-form-fieldset utrecht-form-fieldset--html-fieldset">
			<legend
				class="utrecht-form-fieldset__legend utrecht-form-fieldset__legend--html-legend">
				{{ heading || label }}
			</legend>
			<p
				v-if="intro"
				class="nl-language-nav__intro"
				data-testid="nl-language-intro">
				{{ intro }}
			</p>
			<ChoiceCards
				:id="cardsId"
				:options="cardOptions"
				:modelValue="current"
				@update:modelValue="choose" />
		</fieldset>
		<fieldset
			v-if="schemeShell"
			class="utrecht-form-fieldset utrecht-form-fieldset--html-fieldset"
			data-testid="nl-display-scheme">
			<legend
				class="utrecht-form-fieldset__legend utrecht-form-fieldset__legend--html-legend">
				{{ schemeTr('Display') }}
			</legend>
			<p class="nl-language-nav__intro">
				{{ schemeTr('Light, dark or follow your device.') }}
			</p>
			<ChoiceCards
				id="nl-display-scheme"
				:options="schemeChoices"
				:modelValue="scheme"
				@update:modelValue="chooseScheme" />
		</fieldset>
	</section>
	<nav
		v-else-if="listed.length > 1"
		class="utrecht-alternate-lang-nav"
		:aria-label="label"
		data-testid="nl-language-nav">
		<ul class="utrecht-alternate-lang-nav__list">
			<li
				v-for="entry in shown"
				:key="entry.locale"
				class="utrecht-alternate-lang-nav__item">
				<a
					class="utrecht-alternate-lang-nav__link"
					:href="entry.href"
					:hreflang="entry.locale"
					:lang="entry.locale"
					:aria-current="entry.locale === current ? 'true' : null"
					:aria-label="entry.name ? `${entry.label}, ${entry.name}` : null"
					:class="{ 'pq-language-nav__link--icon': icon }"
					:data-testid="`nl-language-nav-${entry.locale}`">
					<PathGlyph
						v-if="icon"
						class="pq-language-nav__icon"
						data-testid="nl-language-nav-icon"
						:d="GLOBE"
						fill="currentColor" />
					{{ entry.label }}
				</a>
			</li>
		</ul>
	</nav>
</template>

<script>
import ChoiceCards from '../../components/forms/ChoiceCards.vue'
import PathGlyph from '../../components/PathGlyph.vue'
import { mijnTranslator } from '../../components/mijn/translator.js'
import {
	applyScheme,
	DEVICE,
	fetchOwnScheme,
	saveOwnScheme,
	schemeOptions,
} from '../../displayScheme.js'
import { ownShell } from '../ownData.js'
import { addressOfChoice, languageCardOptions } from './cards.js'

import '@utrecht/alternate-lang-nav-css/dist/index.css'

// The globe before a language (board kvk/PtHeader draws it).
const GLOBE =
	'M17.9,17.39C17.64,16.59 16.89,16 16,16H15V13A1,1 0 0,0 14,12H8V10H10A1,1 0 0,0 11,9V7H13A2,2 0 0,0 15,5V4.59C17.93,5.77 20,8.64 20,12C20,14.08 19.2,15.97 17.9,17.39M11,19.93C7.05,19.44 4,16.08 4,12C4,11.38 4.08,10.78 4.21,10.21L9,15V16A2,2 0 0,0 11,18M12,2A10,10 0 0,0 2,12A10,10 0 0,0 12,22A10,10 0 0,0 22,12A10,10 0 0,0 12,2Z'

export default {
	name: 'NlLanguageNav',

	components: { ChoiceCards, PathGlyph },

	props: {
		/** The portal's locales, as the shell hands them: `{locale, label, href}`, with `name` when the label is a code. */
		locales: { type: Array, default: () => [] },
		/** Which one is in effect. */
		current: { type: String, default: '' },
		/** The name of the navigation, for a screen reader. */
		label: { type: String, default: 'Taal' },
		/**
		 * Names only the languages the page is not in ("English" on a Dutch
		 * page). The switch still shows only when the portal has two or more.
		 */
		otherOnly: { type: Boolean, default: false },
		/** Whether each language carries a small globe before its name (portal-header-lockup). */
		icon: { type: Boolean, default: false },
		/** Draws the languages as choice cards, one checked, as on an account page (board conduction/PtAccount). */
		cards: { type: Boolean, default: false },
		/** The cards' heading, such as "Taal en weergave". */
		heading: { type: String, default: '' },
		/** One line under the cards' heading, in the portal's own words (board conduction/PtAccount). */
		intro: { type: String, default: '' },
		/** A line under each card's language name, per language tag. */
		descriptions: { type: Object, default: null },
		/** Locales to draw in place of the shell's, shaped as `locales`. A gallery miniature hands them in. */
		sampleLocales: { type: Array, default: null },
		/** Also offers the Weergave choice under the cards: follow the device, light or dark, stored on the person's own account (board conduction/PtAccount). */
		showScheme: { type: Boolean, default: false },
		/** The shell's signed-in data, handed down only when `showScheme` is set; never authored. */
		mijn: { type: Object, default: null },
	},

	data() {
		return { GLOBE, scheme: DEVICE }
	},

	computed: {
		/**
		 * The signed-in shell when the Weergave choice is shown, else null.
		 *
		 * @return {object|null} The shell.
		 * @spec openspec/changes/portal-display-scheme/specs/portal-profile/spec.md#requirement-you-choose-light-dark-or-your-devices-scheme-req-ipp-009
		 */
		schemeShell() {
			return this.cards && this.showScheme ? ownShell(this.mijn) : null
		},

		/**
		 * @return {Array<object>} The Weergave choice's options, translated.
		 * @spec openspec/changes/portal-display-scheme/specs/portal-profile/spec.md#requirement-you-choose-light-dark-or-your-devices-scheme-req-ipp-009
		 */
		schemeChoices() {
			return schemeOptions(this.schemeTr)
		},

		/**
		 * @return {string} The cards' radio group name and id stem.
		 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-language-switch-offers-the-portals-locales-and-the-choice-reaches-the-content
		 */
		cardsId() {
			return 'nl-language-cards'
		},

		/**
		 * @return {Array<object>} The language cards.
		 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-language-switch-offers-the-portals-locales-and-the-choice-reaches-the-content
		 */
		cardOptions() {
			return languageCardOptions(this.listed, this.descriptions)
		},

		/**
		 * The portal's locales, or the sample's in a gallery miniature.
		 *
		 * @return {Array<object>} The locales.
		 * @spec openspec/specs/portal-page-designer/spec.md#requirement-a-picker-miniature-draws-sample-content-never-an-error-or-an-empty-state
		 */
		listed() {
			return this.sampleLocales || this.locales
		},

		/**
		 * The entries the switch lists.
		 *
		 * @return {Array<object>} All locales, or those other than the current one.
		 * @spec openspec/specs/portal-page-designer/spec.md#requirement-a-picker-miniature-draws-sample-content-never-an-error-or-an-empty-state
		 */
		shown() {
			if (!this.otherOnly) {
				return this.listed
			}
			const base = (code) =>
				String(code || '')
					.toLowerCase()
					.split(/[-_]/)[0]
			return this.listed.filter(
				(entry) => base(entry.locale) !== base(this.current),
			)
		},
	},

	/**
	 * Read the person's stored scheme when the Weergave choice is shown, so
	 * the card opens on their own choice and the page follows it.
	 *
	 * @return {Promise<void>}
	 * @spec openspec/changes/portal-display-scheme/specs/portal-profile/spec.md#requirement-you-choose-light-dark-or-your-devices-scheme-req-ipp-009
	 */
	async mounted() {
		if (!this.schemeShell) {
			return
		}
		const stored = await fetchOwnScheme(this.schemeShell.api)
		if (stored !== null) {
			this.scheme = stored
			applyScheme(
				typeof document === 'undefined' ? null : document.body,
				stored,
			)
		}
	},

	methods: {
		/**
		 * A Weergave string in the page's language.
		 *
		 * @param {string} text The English source.
		 * @return {string} The translation.
		 * @spec openspec/changes/portal-display-scheme/specs/portal-profile/spec.md#requirement-you-choose-light-dark-or-your-devices-scheme-req-ipp-009
		 */
		schemeTr(text) {
			return mijnTranslator(
				this.mijn?.t || null,
				this.mijn?.locale || this.current || 'nl',
			)(text)
		},

		/**
		 * Store the chosen scheme on the person's own account and apply it.
		 *
		 * @param {string} scheme The chosen scheme.
		 * @return {Promise<void>}
		 * @spec openspec/changes/portal-display-scheme/specs/portal-profile/spec.md#requirement-you-choose-light-dark-or-your-devices-scheme-req-ipp-009
		 */
		async chooseScheme(scheme) {
			const saved = await saveOwnScheme(this.schemeShell?.api, scheme)
			if (saved === null) {
				return
			}
			this.scheme = saved
			applyScheme(
				typeof document === 'undefined' ? null : document.body,
				saved,
			)
		},

		/**
		 * Open the page in the chosen language.
		 *
		 * @param {string} locale The chosen language.
		 * @return {void}
		 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-language-switch-offers-the-portals-locales-and-the-choice-reaches-the-content
		 */
		choose(locale) {
			if (locale === this.current) {
				return
			}
			const address = addressOfChoice(this.listed, locale)
			if (address && address !== '#' && typeof window !== 'undefined') {
				window.location.assign(address)
			}
		},
	},
}
</script>

<style scoped>
/* Board conduction/PtAccount draws "Taal en weergave" as a card, like the
   Beveiliging card beside it: layout and theme tokens only. */
.nl-language-nav__card {
	display: flex;
	flex-direction: column;
	gap: 16px;
	padding: 24px;
	background: var(--utrecht-document-background-color, Canvas);
	border: 1px solid var(--nldesign-color-border, currentcolor);
	border-radius: 10px;
}
</style>
