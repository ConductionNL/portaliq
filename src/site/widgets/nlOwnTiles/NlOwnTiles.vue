<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	The overview's row of tiles (client-environment-status task 8,
	REQ-CES-013): one tile per subject, each with a state label in a data
	badge, a number, a short note and a link to its page. Which tiles and in
	which order is the placement's configuration; each tile reads its number
	from the visitor's own rows of the app that owns it, so another
	organisation's rows never count (REQ-CES-001). A tile whose source does
	not answer keeps its label and link and says it is not available
	(REQ-CES-011). Signed out the widget shows a sign-in prompt and reads
	nothing (REQ-SNW-012).
-->
<template>
	<div class="nl-own-tiles" data-testid="nl-own-tiles">
		<SignInPrompt v-if="!signedIn" v-bind="promptProps" />
		<template v-else-if="items.length > 0">
			<h2 v-if="label" class="utrecht-heading-2">
				{{ label }}
			</h2>
			<ul class="pq-own-tiles">
				<li
					v-for="item in items"
					:key="item.key"
					class="pq-own-tiles__item"
					:class="{ 'pq-own-tiles__item--absent': item.absent }"
					data-testid="nl-own-tile">
					<component
						:is="item.href ? 'a' : 'div'"
						class="pq-own-tiles__card"
						:href="item.href || undefined"
						@click="open($event, item)">
						<span class="pq-own-tiles__label">{{ item.label }}</span>
						<DataBadge
							v-if="item.state"
							:text="item.state"
							state="neutral" />
						<span
							v-if="item.number !== ''"
							class="pq-own-tiles__number"
							data-testid="nl-own-tile-number"
							>{{ item.number }}</span
						>
						<span
							v-if="item.note"
							class="pq-own-tiles__note"
							data-testid="nl-own-tile-note"
							>{{ item.note }}</span
						>
					</component>
				</li>
			</ul>
		</template>
	</div>
</template>

<script>
import DataBadge from '../../components/mijn/DataBadge.vue'
import SignInPrompt from '../../components/mijn/SignInPrompt.vue'
import { dateLocale } from '../../components/mijn/dates.js'
import { staysInSite } from '../../components/mijn/links.js'
import { mijnTranslator } from '../../components/mijn/translator.js'
import { ownCollection, ownRows, ownShell } from '../ownData.js'
import { authoredTiles, tileItems, tileSources } from './tiles.js'

import '@utrecht/heading-2-css/dist/index.css'

/**
 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-overview-shows-one-tile-per-subject-each-from-its-own-source-req-ces-013
 */
export default {
	name: 'NlOwnTiles',

	components: { DataBadge, SignInPrompt },

	props: {
		/** The heading. */
		label: { type: String, default: '' },
		/** The tiles, in order: label, app, collection, value, where, stateField, state, note, href. */
		tiles: { type: Array, default: () => [] },
		/** The shell's signed-in data; handed down by the grid, never authored. */
		mijn: { type: Object, default: null },
		/** The portal's ways in, for the signed-out prompt. */
		signInRoutes: { type: Array, default: () => [] },
		/** The page language, for the signed-out prompt. */
		locale: { type: String, default: 'nl' },
	},

	emits: ['navigate'],

	data() {
		return { answers: {} }
	},

	computed: {
		/**
		 * @return {boolean} Whether the shell holds a signed-in visitor.
		 * @spec openspec/changes/archive/2026-11-30-site-nlds-widget-palette/specs/portaliq-cms/spec.md#requirement-a-mijn-omgeving-widget-must-show-only-the-visitors-own-data-req-snw-012
		 */
		signedIn() {
			return ownShell(this.mijn) !== null
		},

		/**
		 * @return {{label: string, signInRoutes: Array<object>, locale: string}} The signed-out prompt's props.
		 * @spec openspec/changes/archive/2026-11-30-site-nlds-widget-palette/specs/portaliq-cms/spec.md#requirement-a-mijn-omgeving-widget-must-show-only-the-visitors-own-data-req-snw-012
		 */
		promptProps() {
			return {
				label: this.label,
				signInRoutes: this.signInRoutes,
				locale: this.locale,
			}
		},

		/**
		 * @return {Array<object>} The placement's tiles, cleaned.
		 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-overview-shows-one-tile-per-subject-each-from-its-own-source-req-ces-013
		 */
		authored() {
			return authoredTiles(this.tiles)
		},

		/**
		 * @return {Array<object>} What each tile draws.
		 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-overview-shows-one-tile-per-subject-each-from-its-own-source-req-ces-013
		 */
		items() {
			return tileItems(
				this.authored,
				this.answers,
				this.tr,
				dateLocale(this.mijn?.locale || this.locale),
			)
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
		 * Read again once the shell's contributions arrive or change.
		 *
		 * @return {void}
		 * @spec openspec/changes/archive/2026-11-30-site-nlds-widget-palette/specs/portaliq-cms/spec.md#requirement-a-mijn-omgeving-widget-must-show-only-the-visitors-own-data-req-snw-012
		 */
		'mijn.contributions': function () {
			this.load()
		},
	},

	mounted() {
		this.load()
	},

	methods: {
		/**
		 * Read each source once; a collection the visitor's contribution does
		 * not declare, or a read that fails, stays unanswered.
		 *
		 * @return {Promise<void>}
		 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-overview-shows-one-tile-per-subject-each-from-its-own-source-req-ces-013
		 */
		async load() {
			if (!this.signedIn) {
				return
			}
			const answers = {}
			await Promise.all(
				tileSources(this.authored).map(async (source) => {
					const collection = ownCollection(
						this.mijn,
						source.app,
						source.collection,
					)
					answers[source.id] = collection
						? await ownRows(this.mijn, collection)
						: null
				}),
			)
			this.answers = answers
		},

		/**
		 * Follow a tile's link in the site, unless the visitor asked for a new tab.
		 *
		 * @param {MouseEvent} event The click.
		 * @param {{route: string}} item The tile.
		 * @return {void}
		 * @spec openspec/specs/site-navigation/spec.md#requirement-a-block-link-to-a-site-page-carries-the-sites-own-address
		 */
		open(event, item) {
			if (staysInSite(event, item)) {
				event.preventDefault()
				this.$emit('navigate', item.route)
			}
		},
	},
}
</script>

<style scoped>
.pq-own-tiles {
	display: grid;
	grid-template-columns: repeat(auto-fit, minmax(11rem, 1fr));
	gap: 1rem;
	margin: 0;
	padding: 0;
	list-style: none;
}

.pq-own-tiles__card {
	display: flex;
	flex-direction: column;
	gap: 0.375rem;
	block-size: 100%;
	padding: 1rem;
	border: 1px solid var(--nldesign-website-record-pairs-rule-color, currentcolor);
	color: inherit;
	text-decoration: none;
}

a.pq-own-tiles__card:hover .pq-own-tiles__label,
a.pq-own-tiles__card:focus-visible .pq-own-tiles__label {
	text-decoration: underline;
}

.pq-own-tiles__label {
	font-weight: 600;
}

.pq-own-tiles__number {
	font-size: 1.75rem;
	font-weight: 700;
	line-height: 1.2;
}

.pq-own-tiles__note {
	color: var(--utrecht-document-muted-color, inherit);
	font-size: 0.875rem;
}
</style>
