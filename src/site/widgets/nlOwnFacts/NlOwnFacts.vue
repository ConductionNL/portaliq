<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	The facts of one of the visitor's own records, on a CMS page
	(client-environment-status task 2, REQ-CES-002): the row the route names,
	else the first of the rows the shell's subject-scoped read answered for
	the named collection, as a description list. A fact the placement marks
	with a link label opens its address. A route naming a record that is not
	the visitor's finds nothing and shows nothing (REQ-CES-001). Signed out the
	widget shows a sign-in prompt and reads nothing (REQ-SNW-012).
-->
<template>
	<div class="nl-own-facts" data-testid="nl-own-facts">
		<SignInPrompt v-if="!signedIn" v-bind="promptProps" />
		<template v-else-if="items.length > 0">
			<div v-if="headLink" class="pq-facts__head">
				<h2 v-if="label" class="utrecht-heading-2 pq-facts__label">
					{{ label }}
				</h2>
				<!-- Board commonground/PtStart "Contract en facturen": one link
				     beside the heading, a path in the site. -->
				<a
					class="utrecht-link pq-facts__link"
					:href="headLink.href"
					data-testid="nl-own-facts-head-link"
					@click="follow($event, headLink)"
					>{{ headLink.label }}</a
				>
			</div>
			<h2 v-else-if="label" class="utrecht-heading-2">
				{{ label }}
			</h2>
			<DescriptionList :items="items" itemTestid="nl-own-facts-item">
				<template
					v-for="item in linkItems"
					:key="item.key"
					#[`value-${item.key}`]>
					<span>
						{{ item.value }}
						<a
							class="utrecht-link"
							:href="item.href"
							target="_blank"
							rel="noopener noreferrer"
							data-testid="nl-own-facts-link"
							>{{ item.linkLabel }}</a
						>
					</span>
				</template>
			</DescriptionList>
		</template>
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
	</div>
</template>

<script>
import DescriptionList from '../../components/mijn/DescriptionList.vue'
import SignInPrompt from '../../components/mijn/SignInPrompt.vue'
import { textLanguage } from '../../../shared/readingLanguage.js'
import { MIJN_LANGUAGES } from '../../components/mijn/languages.js'
import { staysInSite } from '../../components/mijn/links.js'
import { mijnTranslator } from '../../components/mijn/translator.js'
import { cardLink } from '../nlOwnApps/apps.js'
import ownRows from '../ownRowsMixin.js'
import { authoredFacts, factItems, factsRecord } from './facts.js'

import '@utrecht/link-css/dist/index.css'
import '@utrecht/paragraph-css/dist/index.css'

/**
 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-environment-page-states-the-facts-of-the-environment-req-ces-002
 */
export default {
	name: 'NlOwnFacts',

	components: { DescriptionList, SignInPrompt },

	mixins: [ownRows],

	props: {
		/** The facts to show: `{field, label, labels?, link?, render?}`, link being the label of a link that opens the value, labels the label per language, render `currency` or `date`; with `itemLabel` (and `itemCount`, `itemAmount`) a list value draws one row per item. */
		fields: { type: Array, default: () => [] },
		/** The link beside the heading: `{label, labels?, href}`, href a path in the site; without it the heading stands alone. */
		link: { type: Object, default: null },
	},

	emits: ['navigate'],

	computed: {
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
			const locale = this.mijn?.locale || this.locale
			return factItems(this.record, authoredFacts(this.fields, locale), locale)
		},

		/**
		 * @return {Array<object>} The items that open their address.
		 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-environment-page-states-the-facts-of-the-environment-req-ces-002
		 */
		linkItems() {
			return this.items.filter((item) => item.slot)
		},

		/**
		 * @return {{label: string, href: string, route: string}|null} The link beside the heading.
		 * @spec openspec/changes/own-facts-head-link/specs/client-environment-status/spec.md#requirement-the-facts-block-may-carry-a-link-beside-its-heading
		 */
		headLink() {
			return cardLink(
				this.link,
				textLanguage(this.mijn?.locale || this.locale, MIJN_LANGUAGES),
			)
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

	methods: {
		/**
		 * Open a link in the site without reloading the page.
		 *
		 * @param {MouseEvent} event The click.
		 * @param {{route: string}} link The link.
		 * @return {void}
		 * @spec openspec/changes/own-facts-head-link/specs/client-environment-status/spec.md#requirement-the-facts-block-may-carry-a-link-beside-its-heading
		 */
		follow(event, link) {
			if (staysInSite(event, link)) {
				event.preventDefault()
				this.$emit('navigate', link.route)
			}
		},
	},
}
</script>

<style scoped>
.pq-facts__head {
	display: flex;
	flex-wrap: wrap;
	align-items: baseline;
	justify-content: space-between;
	gap: 0.5rem 1rem;
}

.pq-facts__label {
	margin: 0;
}

.pq-facts__link {
	font-size: 0.875rem;
}
</style>
