<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	The papers of the visitor's own records in one collection, in one card, on
	a CMS page or in a block note (own-papers-widget, board
	commonground/PtInvoices 'Documenten'): the signed contract, the processing
	agreement and the appendices of the client's contracts. It draws the
	`documents` block a page draws with `eachRecord` and `together`, so each
	paper is read and opened through the collection's own route, only for a
	record that is the visitor's. A collection that declares no `documents`
	shows nothing. Signed out the card shows a sign-in prompt and reads
	nothing (REQ-SNW-012).
-->
<template>
	<div class="nl-own-papers" data-testid="nl-own-papers">
		<SignInPrompt v-if="!signedIn" v-bind="promptProps" />
		<DocumentsBlock
			v-else-if="papersCollection && rows.length > 0"
			:block="block"
			:collection="papersCollection"
			:records="rows"
			:api="mijn.api"
			:level="2"
			:t="mijn.t || null"
			:locale="mijn.locale || locale" />
		<p
			v-else-if="papersCollection && failed"
			class="utrecht-paragraph"
			data-testid="nl-own-papers-failed">
			{{ tr('Not available right now.') }}
		</p>
	</div>
</template>

<script>
import DocumentsBlock from '../../components/mijn/DocumentsBlock.vue'
import SignInPrompt from '../../components/mijn/SignInPrompt.vue'
import { mijnTranslator } from '../../components/mijn/translator.js'
import ownRows from '../ownRowsMixin.js'
import { listsPapers, papersBlock } from './papers.js'

import '@utrecht/paragraph-css/dist/index.css'

/**
 * @spec openspec/changes/own-papers-widget/specs/site-look/spec.md#requirement-a-cms-page-may-show-the-papers-of-the-visitors-own-records-in-one-card
 */
export default {
	name: 'NlOwnPapers',

	components: { DocumentsBlock, SignInPrompt },

	mixins: [ownRows],

	props: {
		/** The field the papers are grouped on, such as `group`; none lists them in one run. */
		groupBy: { type: String, default: '' },
		/** The sentence when the records carry no papers. */
		empty: { type: String, default: '' },
	},

	computed: {
		/**
		 * @return {object|null} The named collection, when it declares `documents`.
		 * @spec openspec/changes/own-papers-widget/specs/site-look/spec.md#requirement-a-cms-page-may-show-the-papers-of-the-visitors-own-records-in-one-card
		 */
		papersCollection() {
			return listsPapers(this.ownCollection) ? this.ownCollection : null
		},

		/**
		 * @return {object} The documents block the card draws.
		 * @spec openspec/changes/own-papers-widget/specs/site-look/spec.md#requirement-a-cms-page-may-show-the-papers-of-the-visitors-own-records-in-one-card
		 */
		block() {
			return papersBlock({
				collection: this.collection,
				label: this.headingText,
				groupBy: this.groupBy,
				empty: this.empty,
			})
		},

		/**
		 * @return {string} The heading in the page language, else `label`.
		 * @spec openspec/changes/own-papers-widget/specs/site-look/spec.md#requirement-a-cms-page-may-show-the-papers-of-the-visitors-own-records-in-one-card
		 */
		headingText() {
			const lang = String(this.mijn?.locale || this.locale || '')
			const all =
				this.labels && typeof this.labels === 'object' ? this.labels : {}
			return all[lang] || all[lang.split('-')[0]] || this.label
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
}
</script>
