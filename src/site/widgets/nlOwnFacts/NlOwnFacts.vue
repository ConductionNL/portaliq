<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	The facts of one of the visitor's own records, on a CMS page
	(client-environment-status task 2, REQ-CES-002): the row the route names,
	else the first of the rows the shell's subject-scoped read answered for
	the named collection, as a description list. A fact the placement marks
	with a link label opens its address. A fact with `from` reads the newest
	of the visitor's rows of a second collection, with an optional chip
	(fact-from-second-source, board commonground/PtStart "Laatste factuur"). A route naming a record that is not
	the visitor's finds nothing and shows nothing (REQ-CES-001). Signed out the
	widget shows a sign-in prompt and reads nothing (REQ-SNW-012).
-->
<template>
	<div
		class="nl-own-facts"
		:class="{ 'nl-own-facts--card': card }"
		data-testid="nl-own-facts">
		<SignInPrompt v-if="!signedIn" v-bind="promptProps" />
		<template v-else>
			<!-- The heading stands in every signed-in state, so an empty or
			     failed block still says what it is (board commonground/PtStart). -->
			<WidgetHeading
				:label="label"
				:labels="labels"
				:link="link"
				:language="language"
				@navigate="$emit('navigate', $event)" />
			<p
				v-if="badgeShown"
				class="nl-own-facts__badge"
				data-testid="nl-own-facts-badge">
				<span class="nl-own-facts__badge-hex" aria-hidden="true">{{
					badgeShown.value
				}}</span>
				<span class="nl-own-facts__badge-words">
					<strong class="nl-own-facts__badge-title">{{
						badgeShown.title
					}}</strong>
					<span v-if="badgeShown.text" class="nl-own-facts__badge-text">{{
						badgeShown.text
					}}</span>
				</span>
			</p>
			<DescriptionList
				v-if="items.length > 0"
				:items="items"
				itemTestid="nl-own-facts-item">
				<template
					v-for="item in linkItems"
					:key="item.key"
					#[`value-${item.key}`]>
					<span class="nl-own-facts__value">
						{{ item.value }}
						<a
							v-if="item.href"
							class="utrecht-link"
							:href="item.href"
							target="_blank"
							rel="noopener noreferrer"
							data-testid="nl-own-facts-link"
							>{{ item.linkLabel }}</a
						>
						<DataBadge
							v-if="item.chip"
							:text="item.chip.text"
							:state="item.chip.tone"
							data-testid="nl-own-facts-chip" />
					</span>
				</template>
			</DescriptionList>
			<p
				v-else-if="failed"
				class="utrecht-paragraph"
				data-testid="nl-own-facts-failed">
				{{ tr('Not available right now.') }}
			</p>
			<p
				v-else-if="!loading"
				class="utrecht-paragraph"
				data-testid="nl-own-facts-none">
				{{ tr('There is nothing to show here yet.') }}
			</p>
		</template>
	</div>
</template>

<script>
import DataBadge from '../../components/mijn/DataBadge.vue'
import DescriptionList from '../../components/mijn/DescriptionList.vue'
import SignInPrompt from '../../components/mijn/SignInPrompt.vue'
import WidgetHeading from '../WidgetHeading.vue'
import { textLanguage } from '../../../shared/readingLanguage.js'
import { MIJN_LANGUAGES } from '../../components/mijn/languages.js'
import { mijnTranslator } from '../../components/mijn/translator.js'
import { ownCollection, ownRows } from '../ownData.js'
import ownRowsMixin from '../ownRowsMixin.js'
import { factBadge } from './badge.js'
import {
	authoredFacts,
	factItems,
	factSources,
	factsRecord,
	sourceKey,
} from './facts.js'

import '@utrecht/link-css/dist/index.css'
import '@utrecht/paragraph-css/dist/index.css'

/**
 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-environment-page-states-the-facts-of-the-environment-req-ces-002
 */
export default {
	name: 'NlOwnFacts',

	components: { DataBadge, DescriptionList, SignInPrompt, WidgetHeading },

	mixins: [ownRowsMixin],

	props: {
		/** Whether a note beside a record page reads the record that is open there instead of the first row (board conduction/PtContractSign "Wie tekent"). */
		// eslint-disable-next-line vue/no-unused-properties -- read by GridFreeWidget, which hands the open record in as routeParam
		ofOpenRecord: { type: Boolean, default: false },
		/** The facts to show: `{field, label, labels?, link?, render?}`, link being the label of a link that opens the value, labels the label per language, render `currency`, `date`, `shortDate` or `month`; with `itemLabel` (and `itemCount`, `itemAmount`, `itemState`) a list value draws one row per item, `itemState` naming the item field written in the words of `valueLabels`; with `from` (`{app, collection}`) the fact reads the newest row of that collection, `chip` naming a field of it drawn as a chip toned by `chipTones`. */
		fields: { type: Array, default: () => [] },
		/**
		 * Whether the facts stand on a white card (board conduction/PtInvoices 'Betaalafspraken').
		 *
		 * @spec openspec/changes/invoices-board-columns/specs/client-documents-overview/spec.md#requirement-facts-may-stand-on-a-card-req-cdo-017
		 */
		card: { type: Boolean, default: false },
		/**
		 * A badge above the facts: `{field, title, titles?, text?, texts?}`, a hex holding the record's value of `field` with a title and a line beside it; `{value}` and `{<field>}` of a fact are filled in (board conduction/PtInvoices "30 dagen betaaltermijn").
		 *
		 * @spec openspec/changes/invoices-board-columns/specs/client-documents-overview/spec.md#requirement-facts-may-open-with-a-badge-req-cdo-020
		 */
		badge: { type: Object, default: null },
		/** The link beside the heading: `{label, labels?, href}`, a path in the site (board commonground/PtStart "Bekijken"). */
		link: { type: Object, default: null },
	},

	emits: ['navigate'],

	data() {
		return { sourceRows: {} }
	},

	computed: {
		/**
		 * @return {Array<object>} The facts the placement names, in the page language.
		 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-environment-page-states-the-facts-of-the-environment-req-ces-002
		 */
		facts() {
			return authoredFacts(this.fields, this.mijn?.locale || this.locale)
		},

		/**
		 * @return {object} The collections of the facts' second sources, by source key, as the visitor's contributions declare them.
		 * @spec openspec/changes/archive/2026-12-26-fact-from-second-source/specs/client-environment-status/spec.md#requirement-a-fact-may-be-read-from-the-newest-row-of-a-second-collection
		 */
		sourceCollections() {
			return Object.fromEntries(
				factSources(this.facts)
					.map((source) => [
						sourceKey(source),
						ownCollection(this.mijn, source.app, source.collection),
					])
					.filter(([, collection]) => collection !== null),
			)
		},

		/**
		 * @return {string} The page language the heading link is read in.
		 * @spec openspec/changes/archive/2026-12-26-widget-head-link/specs/client-environment-status/spec.md#requirement-a-mijn-omgeving-widget-may-draw-a-link-beside-its-heading
		 */
		language() {
			return textLanguage(this.mijn?.locale || this.locale, MIJN_LANGUAGES)
		},

		/**
		 * @return {object|null} The visitor's own row the facts are about.
		 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-a-client-sees-only-the-environments-of-the-organisation-they-act-for-req-ces-001
		 */
		record() {
			return factsRecord(this.rows, this.routeParam)
		},

		/**
		 * @return {Array<object>} The facts as description list items.
		 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-environment-page-states-the-facts-of-the-environment-req-ces-002
		 */
		items() {
			return factItems(
				this.record,
				this.facts,
				this.mijn?.locale || this.locale,
				{
					rows: this.sourceRows,
					collections: this.sourceCollections,
				},
			)
		},

		/**
		 * @return {{value: string, title: string, text: string}|null} The badge above the facts, or null.
		 * @spec openspec/changes/invoices-board-columns/specs/client-documents-overview/spec.md#requirement-facts-may-open-with-a-badge-req-cdo-020
		 */
		badgeShown() {
			return factBadge({
				badge: this.badge,
				record: this.record,
				items: this.items,
				language: this.mijn?.locale || this.locale,
			})
		},

		/**
		 * @return {Array<object>} The items that open their address.
		 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-environment-page-states-the-facts-of-the-environment-req-ces-002
		 */
		linkItems() {
			return this.items.filter((item) => item.slot)
		},

		/**
		 * @return {(key: string) => string} The translator.
		 * @spec openspec/changes/archive/2026-11-30-site-nlds-widget-palette/specs/portaliq-cms/spec.md#requirement-a-mijn-omgeving-widget-must-show-only-the-visitors-own-data-req-snw-012
		 */
		tr() {
			return mijnTranslator(
				this.mijn?.t || null,
				this.mijn?.locale || this.locale,
			)
		},
	},

	watch: {
		/**
		 * Read the second sources again when the shell's contributions arrive or change.
		 *
		 * @return {void}
		 * @spec openspec/changes/archive/2026-12-26-fact-from-second-source/specs/client-environment-status/spec.md#requirement-a-fact-may-be-read-from-the-newest-row-of-a-second-collection
		 */
		sourceCollections() {
			this.loadSources()
		},
	},

	mounted() {
		this.loadSources()
	},

	methods: {
		/**
		 * Read each second source the facts name once, through the shell's
		 * subject-scoped read; a source that cannot be read draws nothing.
		 *
		 * @return {Promise<void>}
		 * @spec openspec/changes/archive/2026-12-26-fact-from-second-source/specs/client-environment-status/spec.md#requirement-a-fact-may-be-read-from-the-newest-row-of-a-second-collection
		 */
		async loadSources() {
			if (!this.signedIn) {
				return
			}
			const entries = await Promise.all(
				Object.entries(this.sourceCollections).map(
					async ([key, collection]) => [
						key,
						(await ownRows(this.mijn, collection)) || [],
					],
				),
			)
			this.sourceRows = Object.fromEntries(entries)
		},
	},
}
</script>

<style scoped>
.nl-own-facts__badge {
	display: flex;
	gap: 14px;
	align-items: center;
	margin: 0 0 var(--utrecht-space-block-md, 1rem);
	padding: 14px;
	border-radius: var(--nldesign-border-radius-medium, 8px);
	background-color: var(--nldesign-website-own-facts-badge-background, Canvas);
}

.nl-own-facts__badge-hex {
	display: inline-flex;
	flex: none;
	align-items: center;
	justify-content: center;
	inline-size: 44px;
	block-size: 51px;
	font-size: 15px;
	font-weight: 700;
	color: var(--utrecht-document-background-color, Canvas);
	background-color: var(--utrecht-link-color, LinkText);
	clip-path: var(--nldesign-website-house-mark-clip-path, none);
}

.nl-own-facts__badge-words {
	display: flex;
	flex-direction: column;
	gap: 2px;
}

.nl-own-facts__badge-text {
	font-size: 13px;
}

.nl-own-facts__value {
	display: inline-flex;
	flex-wrap: wrap;
	gap: var(--utrecht-space-inline-sm, 0.5rem);
	align-items: center;
}
</style>
