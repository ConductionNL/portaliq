<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	The visitor's own prepaid hours on a CMS page (board conduction/PtStripCards,
	client-documents-overview REQ-CDO-010): one card per strip card with its
	number, its state in a data badge whose text says it, the hours left of the
	hours bought, a bar of what is used and the term. The rows come from the
	named collection through the shell's subject-scoped read. A failed read says
	"Not available right now."; no strip card says the placement's sentence.
	Signed out the widget shows a sign-in prompt and reads nothing
	(REQ-SNW-012).
-->
<template>
	<div class="nl-own-prepaid" data-testid="nl-own-prepaid-hours">
		<SignInPrompt v-if="!signedIn" v-bind="promptProps" />
		<template v-else-if="cards.length > 0">
			<h2 v-if="label" class="utrecht-heading-2">
				{{ label }}
			</h2>
			<ul class="pq-prepaid">
				<li
					v-for="item in cards"
					:key="item.key"
					class="pq-prepaid__card"
					data-testid="nl-own-prepaid-hours-card">
					<p class="pq-prepaid__head">
						<span class="pq-prepaid__title">{{ item.title }}</span>
						<span
							v-if="item.number && item.number !== item.title"
							class="pq-prepaid__number"
							>{{ item.number }}</span
						>
						<DataBadge
							:text="item.badge.text"
							:state="item.badge.tone" />
					</p>
					<p class="pq-prepaid__figure">
						{{ item.figure }}
					</p>
					<span
						class="pq-prepaid__bar"
						role="img"
						:aria-label="item.usedText">
						<span
							class="pq-prepaid__fill"
							:style="{
								inlineSize: `${Math.round(item.usedShare * 100)}%`,
							}" />
					</span>
					<p v-if="item.term" class="pq-prepaid__term">
						{{ item.term }}
					</p>
				</li>
			</ul>
		</template>
		<p
			v-else-if="message"
			class="utrecht-paragraph"
			:data-testid="`nl-own-prepaid-hours-${failed ? 'failed' : 'none'}`">
			{{ message }}
		</p>
	</div>
</template>

<script>
import DataBadge from '../../components/mijn/DataBadge.vue'
import SignInPrompt from '../../components/mijn/SignInPrompt.vue'
import ownRowsMixin from '../ownRowsMixin.js'
import { ownSignedIn } from '../ownSignedIn.js'
import { prepaidCards } from './prepaidHours.js'

import '@utrecht/heading-2-css/dist/index.css'
import '@utrecht/paragraph-css/dist/index.css'

/**
 * @spec openspec/changes/client-documents-overview/specs/client-documents-overview/spec.md#requirement-the-strip-cards-folder-shows-each-strip-card-with-the-hours-left-req-cdo-010
 */
export default {
	name: 'NlOwnPrepaidHours',

	components: { DataBadge, SignInPrompt },

	// The translator (`tr`) comes from ownSignedIn; ownRowsMixin, listed
	// last, keeps its own read state.
	mixins: [ownSignedIn, ownRowsMixin],

	props: {
		/** The sentence when the visitor has no strip card yet. */
		empty: { type: String, default: '' },
		/** Field names over the defaults (numberField, titleField, boughtField, leftField, startField, endField). */
		fields: { type: Object, default: null },
	},

	computed: {
		/**
		 * @return {Array<object>} The cards, running first, at most the placement's limit.
		 * @spec openspec/changes/client-documents-overview/specs/client-documents-overview/spec.md#requirement-the-strip-cards-folder-shows-each-strip-card-with-the-hours-left-req-cdo-010
		 */
		cards() {
			return prepaidCards(this.rows, {
				tr: this.tr,
				locale: this.mijn?.locale || this.locale,
				fields: this.fields || {},
				limit: this.rowLimit,
			})
		},

		/**
		 * @return {string} What the block says without cards: a failed read, else the placement's sentence; '' while reading.
		 * @spec openspec/changes/client-documents-overview/specs/client-documents-overview/spec.md#requirement-the-strip-cards-folder-shows-each-strip-card-with-the-hours-left-req-cdo-010
		 */
		message() {
			if (this.failed) {
				return this.tr('Not available right now.')
			}
			return this.loading
				? ''
				: this.empty || this.tr('There is nothing to show here yet.')
		},
	},
}
</script>

<style scoped>
.pq-prepaid {
	display: grid;
	grid-template-columns: repeat(auto-fill, minmax(min(100%, 18rem), 1fr));
	gap: 1rem;
	margin: 0;
	padding: 0;
	list-style: none;
}

.pq-prepaid__card {
	display: flex;
	flex-direction: column;
	gap: 0.5rem;
	padding: 1rem;
	border: 1px solid var(--nldesign-website-record-pairs-rule-color, currentcolor);
	border-radius: var(--utrecht-card-border-radius, 0.25rem);
}

.pq-prepaid__head,
.pq-prepaid__figure,
.pq-prepaid__term {
	margin: 0;
}

.pq-prepaid__head {
	display: flex;
	flex-wrap: wrap;
	align-items: center;
	gap: 0.25rem 0.75rem;
}

.pq-prepaid__title {
	flex: 1 1 8rem;
	font-weight: bold;
}

.pq-prepaid__number,
.pq-prepaid__term {
	color: var(--utrecht-document-muted-color, inherit);
	font-size: 0.875rem;
}

.pq-prepaid__bar {
	display: block;
	block-size: 0.375rem;
	background: color-mix(in srgb, CanvasText 8%, Canvas);
}

.pq-prepaid__fill {
	display: block;
	block-size: 100%;
	background: var(--utrecht-link-color, CanvasText);
}
</style>
