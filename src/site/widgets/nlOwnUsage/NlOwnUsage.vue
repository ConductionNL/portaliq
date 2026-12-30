<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	Storage and users in use in one of the visitor's own environments, against
	the contract, on a CMS page (client-environment-status task 2,
	REQ-CES-006). In use comes from the visitor's own `clientEnvironments` row
	(stackiq); contracted storage and licences from an optional second
	collection (the client's subscription, design.md Q4) with the field names
	the placement gives. Above 90% of the contract a line takes the warning
	tone, says "Almost full" and links to extending. Without a contracted
	figure a line shows the number in use only. A failed read says "Not
	available right now." (REQ-CES-011). Signed out the widget shows a sign-in
	prompt and reads nothing (REQ-SNW-012).
-->
<template>
	<div class="nl-own-usage" data-testid="nl-own-usage">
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
			<ul
				v-if="lines.length > 0"
				class="pq-usage"
				:class="{ 'pq-usage--columns': columns }"
				:data-display="columns ? 'columns' : 'list'">
				<li
					v-for="item in lines"
					:key="item.key"
					class="pq-usage__row"
					:class="{ 'pq-usage__row--warning': item.warning }"
					data-testid="nl-own-usage-row">
					<span class="pq-usage__title">{{ item.title }}</span>
					<span class="pq-usage__figure">{{ item.figure }}</span>
					<span v-if="item.percent && !columns" class="pq-usage__meta">{{
						item.percent
					}}</span>
					<DataBadge
						v-if="item.warning && !item.warningNoted"
						:text="tr('Almost full')"
						state="warning" />
					<a
						v-if="item.warning && extendLink"
						class="utrecht-link pq-usage__extend"
						:href="extendLink"
						data-testid="nl-own-usage-extend"
						>{{ tr('Extend') }}</a
					>
					<span
						v-if="item.share !== null"
						class="pq-usage__bar"
						aria-hidden="true">
						<span
							class="pq-usage__fill"
							:style="{
								inlineSize: `${Math.round(item.share * 100)}%`,
							}" />
					</span>
					<span
						v-if="item.note"
						class="pq-usage__note"
						data-testid="nl-own-usage-note"
						>{{ item.note }}</span
					>
				</li>
			</ul>
			<p
				v-else-if="failed"
				class="utrecht-paragraph"
				data-testid="nl-own-usage-failed">
				{{ tr('Not available right now.') }}
			</p>
			<p
				v-else-if="!loading"
				class="utrecht-paragraph"
				data-testid="nl-own-usage-none">
				{{ tr('There is nothing to show here yet.') }}
			</p>
		</template>
	</div>
</template>

<script>
import DataBadge from '../../components/mijn/DataBadge.vue'
import SignInPrompt from '../../components/mijn/SignInPrompt.vue'
import WidgetHeading from '../WidgetHeading.vue'
import { textLanguage } from '../../../shared/readingLanguage.js'
import { MIJN_LANGUAGES } from '../../components/mijn/languages.js'
import { mijnTranslator } from '../../components/mijn/translator.js'
import { ownCollection, ownRows } from '../ownData.js'
import ownRowsMixin from '../ownRowsMixin.js'
import {
	contractedFigures,
	extendHref,
	notedLines,
	usageDisplay,
	usageEnvironment,
	usageLines,
} from './usage.js'

import '@utrecht/paragraph-css/dist/index.css'

/**
 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-client-sees-storage-and-licences-in-use-against-the-contract-req-ces-006
 */
export default {
	name: 'NlOwnUsage',

	components: { DataBadge, SignInPrompt, WidgetHeading },

	mixins: [ownRowsMixin],

	props: {
		/** The app whose collection holds the client's subscription (contracted figures), or ''. */
		contractApp: { type: String, default: '' },
		/** That collection's id, or ''. */
		contractCollection: { type: String, default: '' },
		/** The subscription field with the contracted storage in bytes. */
		storageField: { type: String, default: '' },
		/** The subscription field with the contracted number of licences. */
		licencesField: { type: String, default: '' },
		/** Where "Extend" leads (`client-plan-order`): a path on this site or an http(s) address. */
		extendHref: { type: String, default: '' },
		/** The link beside the heading: `{label, labels?, href}`, a path in the site (board commonground/PtStart "Uitbreiden"). */
		link: { type: Object, default: null },
		/**
		 * A note under a line's bar, per line key (`storage`, `users`): `{note, notes?, warning?, warnings?}`,
		 * with `{used}`, `{contracted}`, `{left}` and `{percent}`; `warns: false` keeps the line out of the warning tone (board commonground/PtStart "8 licenties vrij").
		 */
		notes: { type: Object, default: null },
		/**
		 * `columns` draws the lines side by side, each with its figure beside its title and
		 * no percentage (board conduction/PtEnvironment); anything else draws one line under the other.
		 */
		display: { type: String, default: 'list' },
	},

	emits: ['navigate'],

	data() {
		return { contractRows: null }
	},

	computed: {
		/**
		 * @return {boolean} Whether the lines stand side by side.
		 * @spec openspec/changes/usage-line-columns/specs/client-environment-status/spec.md#requirement-the-usage-widget-may-draw-its-lines-side-by-side
		 */
		columns() {
			return usageDisplay(this.display) === 'columns'
		},

		/**
		 * @return {string} The page language the heading link is read in.
		 * @spec openspec/changes/archive/2026-12-26-widget-head-link/specs/client-environment-status/spec.md#requirement-a-mijn-omgeving-widget-may-draw-a-link-beside-its-heading
		 */
		language() {
			return textLanguage(this.mijn?.locale || this.locale, MIJN_LANGUAGES)
		},

		/**
		 * @return {Array<object>} The storage and users lines.
		 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-client-sees-storage-and-licences-in-use-against-the-contract-req-ces-006
		 * @spec openspec/changes/archive/2026-12-26-usage-line-notes/specs/client-environment-status/spec.md#requirement-a-usage-line-may-carry-a-note-under-its-bar
		 */
		lines() {
			const environment = usageEnvironment(this.rows, this.routeParam)
			const contracted = contractedFigures(this.contractRows, environment, {
				storageField: this.storageField,
				licencesField: this.licencesField,
			})
			const locale = this.mijn?.locale || this.locale
			return notedLines(usageLines(environment, contracted, this.tr, locale), {
				notes: this.notes,
				language: this.language,
			})
		},

		/**
		 * @return {string} The address "Extend" opens, or '' when none is safe.
		 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-client-sees-storage-and-licences-in-use-against-the-contract-req-ces-006
		 */
		extendLink() {
			return extendHref(this.extendHref)
		},

		/**
		 * @return {(key: string, vars?: object) => string} The translator.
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
		 * Read the contract again when the shell's contributions change.
		 *
		 * @return {void}
		 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-client-sees-storage-and-licences-in-use-against-the-contract-req-ces-006
		 */
		'mijn.contributions': function () {
			this.loadContract()
		},
	},

	mounted() {
		this.loadContract()
	},

	methods: {
		/**
		 * Read the client's subscription rows when the placement names them;
		 * a failed or absent read leaves the contracted figures out.
		 *
		 * @return {Promise<void>}
		 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-client-sees-storage-and-licences-in-use-against-the-contract-req-ces-006
		 */
		async loadContract() {
			const collection =
				this.signedIn && this.contractApp && this.contractCollection
					? ownCollection(
							this.mijn,
							this.contractApp,
							this.contractCollection,
						)
					: null
			this.contractRows = collection
				? await ownRows(this.mijn, collection)
				: null
		},
	},
}
</script>

<style scoped>
.pq-usage {
	margin: 0;
	padding: 0;
	list-style: none;
}

.pq-usage__row {
	display: flex;
	flex-wrap: wrap;
	align-items: center;
	gap: 0.25rem 0.75rem;
	padding-block: 0.5rem;
	border-block-end: 1px solid
		var(--nldesign-website-record-pairs-rule-color, currentcolor);
}

.pq-usage__title {
	flex: 1 1 8rem;
}

.pq-usage__meta {
	color: var(--utrecht-document-muted-color, inherit);
	font-size: 0.875rem;
}

.pq-usage__note {
	flex: 1 0 100%;
	color: var(--utrecht-document-muted-color, inherit);
	font-size: 0.875rem;
}

.pq-usage__bar {
	display: block;
	flex: 1 0 100%;
	block-size: 0.375rem;
	background: color-mix(in srgb, CanvasText 8%, Canvas);
}

.pq-usage__fill {
	display: block;
	block-size: 100%;
	background: var(--utrecht-link-color, CanvasText);
}

.pq-usage--columns {
	display: grid;
	grid-template-columns: repeat(auto-fit, minmax(14rem, 1fr));
	gap: 1.5rem;
}

.pq-usage--columns .pq-usage__row {
	gap: 0.5rem 0.75rem;
	padding-block: 0;
	border-block-end: 0;
}

.pq-usage--columns .pq-usage__title {
	font-weight: 600;
}

.pq-usage--columns .pq-usage__figure {
	font-family: var(--utrecht-code-font-family, inherit);
}

.pq-usage--columns .pq-usage__bar {
	block-size: 0.5rem;
}

.pq-usage__row--warning .pq-usage__fill {
	background: var(
		--denhaag-data-badge-warning-background-color,
		var(--utrecht-link-color, CanvasText)
	);
}
</style>
