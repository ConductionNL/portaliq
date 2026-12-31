<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	A search field that narrows a list elsewhere on the page (board
	conduction/PtDocuments: 'Zoek op naam of factuurnummer' on the right of the
	head band narrows Alle documenten). The list names the same `target` in its
	`searchFrom`. A magnifier stands at the start of the field, as the board
	draws it.
-->
<template>
	<label v-if="target" class="nl-search-field" data-testid="nl-search-field">
		<span class="sr-only">{{ label || placeholder }}</span>
		<span class="nl-search-field__box">
			<svg
				class="nl-search-field__icon"
				data-testid="nl-search-field-icon"
				viewBox="0 0 24 24"
				aria-hidden="true"
				focusable="false">
				<path
					d="M9.5,3A6.5,6.5 0 0,1 16,9.5C16,11.11 15.41,12.59 14.44,13.73L14.71,14H15.5L20.5,19L19,20.5L14,15.5V14.71L13.73,14.44C12.59,15.41 11.11,16 9.5,16A6.5,6.5 0 0,1 3,9.5A6.5,6.5 0 0,1 9.5,3M9.5,5C7,5 5,7 5,9.5C5,12 7,14 9.5,14C12,14 14,12 14,9.5C14,7 12,5 9.5,5Z"
					fill="currentColor" />
			</svg>
			<input
				v-model="query"
				type="search"
				class="utrecht-textbox nl-own-record-list__search-field nl-search-field__input"
				:placeholder="placeholder"
				@input="announce" />
		</span>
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
		 * @spec openspec/changes/archive/2026-12-31-documents-head-band/specs/client-documents-overview/spec.md#requirement-a-search-field-elsewhere-on-the-page-may-narrow-the-table-req-cdo-013
		 */
		announce() {
			announceSearch({ widget: this.target, query: this.query })
		},
	},
}
</script>
