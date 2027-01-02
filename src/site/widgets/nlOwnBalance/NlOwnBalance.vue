<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	One balance of the visitor's own record as a card (overview-strip-card,
	board conduction/PtHome "Strippenkaart"): what is left over what was
	bought, a bar, what was used, until when it holds and an optional link.
	The fields are placement configuration. Without a row with a positive
	total the widget draws nothing, so the column closes up. A failed read
	says "Not available right now." Signed out the widget shows a sign-in
	prompt and reads nothing (REQ-SNW-012).
-->
<template>
	<div
		v-if="!signedIn || failed || card"
		class="nl-own-balance"
		data-testid="nl-own-balance">
		<SignInPrompt v-if="!signedIn" v-bind="promptProps" />
		<p
			v-else-if="failed"
			class="utrecht-paragraph"
			data-testid="nl-own-balance-failed">
			{{ tr('Not available right now.') }}
		</p>
		<template v-else>
			<h2 v-if="heading" class="pq-balance__eyebrow">
				{{ heading }}
			</h2>
			<p
				v-if="card.reference"
				class="pq-balance__reference"
				data-testid="nl-own-balance-reference">
				{{ card.reference }}
			</p>
			<p class="pq-balance__figure" data-testid="nl-own-balance-figure">
				{{ card.figure }}
			</p>
			<span class="pq-balance__bar" aria-hidden="true">
				<span
					class="pq-balance__fill"
					:style="{ inlineSize: `${Math.round(card.share * 100)}%` }" />
			</span>
			<p class="pq-balance__meta">
				<span v-if="card.used" data-testid="nl-own-balance-used">{{
					card.used
				}}</span>
				<span v-if="card.until" data-testid="nl-own-balance-until">{{
					card.until
				}}</span>
			</p>
			<p
				v-if="card.lastBooking"
				class="pq-balance__last-booking"
				data-testid="nl-own-balance-last-booking">
				{{ card.lastBooking }}
			</p>
			<a
				v-if="footLink"
				class="utrecht-link pq-balance__link"
				:href="footLink.href"
				data-testid="nl-own-balance-link"
				@click="follow"
				>{{ footLink.label }}</a
			>
		</template>
	</div>
</template>

<script>
import SignInPrompt from '../../components/mijn/SignInPrompt.vue'
import { staysInSite } from '../../components/mijn/links.js'
import { mijnTranslator } from '../../components/mijn/translator.js'
import { cardLink } from '../nlOwnApps/apps.js'
import ownRowsMixin from '../ownRowsMixin.js'
import { balanceCard, inLanguage, pageLanguage } from './balance.js'

import '@utrecht/link-css/dist/index.css'
import '@utrecht/paragraph-css/dist/index.css'

/**
 * @spec openspec/changes/overview-strip-card/specs/site-mijn-omgeving/spec.md#requirement-the-overview-may-show-a-balance-of-the-visitors-own-record
 */
export default {
	name: 'NlOwnBalance',

	components: { SignInPrompt },

	mixins: [ownRowsMixin],

	props: {
		/** The field with what is left (`remainingHours`). */
		valueField: { type: String, default: '' },
		/** The field with what was bought (`purchasedHours`); a row without a positive one is not shown. */
		totalField: { type: String, default: '' },
		/** The field with the date the balance holds until (`periodEnd`), or ''. */
		untilField: { type: String, default: '' },
		/** The field with the last day of the balance (`periodEnd`); the card says what is not used lapses the day after. Replaces `untilField` when set. */
		lapseField: { type: String, default: '' },
		/** `left` draws what is left over the total (`14,5 / 40 uur`); `used` draws what was used of it (`3 van 8 uur gebruikt`). */
		display: { type: String, default: 'left' },
		/** The field with the card's own reference (`poolId`), shown under the heading, or ''. */
		referenceField: { type: String, default: '' },
		/** The fields of the last booking, `{hoursField, dateField, noteField?}`; the line is left out when the row has none. */
		lastBooking: { type: Object, default: null },
		/** The unit after each figure (`uur`). */
		unit: { type: String, default: '' },
		/** The unit per language (`{en: 'hours'}`); `unit` stays the fallback. */
		units: { type: Object, default: null },
		/** The link under the card: `{label, labels?, href}`, a path in the site. */
		link: { type: Object, default: null },
	},

	emits: ['navigate'],

	computed: {
		/**
		 * @return {string} The page language.
		 * @spec openspec/changes/overview-strip-card/specs/site-mijn-omgeving/spec.md#requirement-the-overview-may-show-a-balance-of-the-visitors-own-record
		 */
		language() {
			return pageLanguage(this.mijn, this.locale)
		},

		/**
		 * @return {string} The heading in the page language.
		 * @spec openspec/changes/overview-strip-card/specs/site-mijn-omgeving/spec.md#requirement-the-overview-may-show-a-balance-of-the-visitors-own-record
		 */
		heading() {
			return inLanguage({ plain: this.label, all: this.labels }, this.language)
		},

		/**
		 * @return {string} The unit in the page language.
		 * @spec openspec/changes/overview-strip-card/specs/site-mijn-omgeving/spec.md#requirement-the-overview-may-show-a-balance-of-the-visitors-own-record
		 */
		unitText() {
			return inLanguage({ plain: this.unit, all: this.units }, this.language)
		},

		/**
		 * @return {{referenceField: string, lastBooking: object|null}} The placement's fields for the card's reference and last booking.
		 * @spec openspec/changes/overview-strip-card/specs/site-mijn-omgeving/spec.md#requirement-the-overview-may-show-a-balance-of-the-visitors-own-record
		 */
		identityView() {
			return {
				referenceField: this.referenceField,
				lastBooking: this.lastBooking,
			}
		},

		/**
		 * @return {object|null} The card's figures, or null without a balance.
		 * @spec openspec/changes/overview-strip-card/specs/site-mijn-omgeving/spec.md#requirement-the-overview-may-show-a-balance-of-the-visitors-own-record
		 */
		card() {
			return balanceCard(this.rows, {
				valueField: this.valueField,
				totalField: this.totalField,
				untilField: this.untilField,
				lapseField: this.lapseField,
				display: this.display,
				...this.identityView,
				unit: this.unitText,
				tr: this.tr,
				locale: this.mijn?.locale || this.locale,
			})
		},

		/**
		 * @return {{label: string, href: string, route: string}|null} The link under the card.
		 * @spec openspec/changes/overview-strip-card/specs/site-mijn-omgeving/spec.md#requirement-the-overview-may-show-a-balance-of-the-visitors-own-record
		 */
		footLink() {
			return cardLink(this.link, this.language)
		},

		/**
		 * @return {(key: string, vars?: object) => string} The translator.
		 * @spec openspec/changes/overview-strip-card/specs/site-mijn-omgeving/spec.md#requirement-the-overview-may-show-a-balance-of-the-visitors-own-record
		 */
		tr() {
			return mijnTranslator(
				this.mijn?.t || null,
				this.mijn?.locale || this.locale,
			)
		},
	},

	methods: {
		/**
		 * Follow the link inside the site; a modified click opens it as the browser would.
		 *
		 * @param {MouseEvent} event The click.
		 * @return {void}
		 * @spec openspec/changes/overview-strip-card/specs/site-mijn-omgeving/spec.md#requirement-the-overview-may-show-a-balance-of-the-visitors-own-record
		 */
		follow(event) {
			if (staysInSite(event, this.footLink)) {
				event.preventDefault()
				this.$emit('navigate', this.footLink.route)
			}
		},
	},
}
</script>

<style scoped>
.pq-balance__eyebrow {
	margin: 0 0 0.5rem;
	font-size: 0.875rem;
	font-weight: 600;
	text-transform: uppercase;
	letter-spacing: 0.04em;
	color: var(--utrecht-document-muted-color, inherit);
}

.pq-balance__reference {
	margin: 0 0 0.25rem;
	font-size: 0.875rem;
	color: var(--utrecht-document-muted-color, inherit);
}

.pq-balance__last-booking {
	margin: 0.75rem 0 0;
	font-size: 0.875rem;
}

.pq-balance__figure {
	margin: 0 0 0.5rem;
	font-size: 1.75rem;
	font-weight: 700;
	line-height: 1.2;
	overflow-wrap: anywhere;
}

.pq-balance__bar {
	display: block;
	block-size: 0.5rem;
	background: color-mix(in srgb, CanvasText 8%, Canvas);
}

.pq-balance__fill {
	display: block;
	block-size: 100%;
	background: var(--utrecht-link-color, CanvasText);
}

.pq-balance__meta {
	display: flex;
	flex-wrap: wrap;
	justify-content: space-between;
	gap: 0.25rem 1rem;
	margin: 0.5rem 0 0;
	font-size: 0.875rem;
	color: var(--utrecht-document-muted-color, inherit);
}

.pq-balance__link {
	display: inline-block;
	margin-block-start: 0.75rem;
}
</style>
