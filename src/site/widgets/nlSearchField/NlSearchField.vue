<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	A search field that narrows a list elsewhere on the page (board
	conduction/PtDocuments: 'Zoek op naam of factuurnummer' on the right of the
	head band narrows Alle documenten). The list names the same `target` in its
	`searchFrom`.
-->
<template>
	<label v-if="target" class="nl-search-field" data-testid="nl-search-field">
		<span class="sr-only">{{ label || placeholder }}</span>
		<input
			v-model="query"
			type="search"
			class="utrecht-textbox nl-own-record-list__search-field"
			:placeholder="placeholder"
			@input="announce" />
	</label>
</template>

<script>
import { announceSearch } from '../../lib/widgetSearch.js'

import '@utrecht/textbox-css/dist/index.css'

export default {
	name: 'NlSearchField',

	props: {
		/** The example text in the empty field, such as 'Zoek op naam of factuurnummer'. */
		placeholder: { type: String, default: '' },
		/** The field's name for screen readers; the placeholder when absent. */
		label: { type: String, default: '' },
		/** The name the list it narrows gives in its `searchFrom`; without it the field is not drawn. */
		target: { type: String, default: '' },
	},

	data() {
		return { query: '' }
	},

	methods: {
		/**
		 * Tell the list what the visitor typed.
		 *
		 * @return {void}
		 * @spec openspec/changes/documents-head-band/specs/client-documents-overview/spec.md#requirement-a-search-field-elsewhere-on-the-page-may-narrow-the-table-req-cdo-013
		 */
		announce() {
			announceSearch({ widget: this.target, query: this.query })
		},
	},
}
</script>
