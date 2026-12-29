<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<template>
	<SlotHost
		name="rowAction"
		:dialog="pending.dialog"
		:action="pending.action"
		:viewAction="viewAction"
		:collection="collection"
		:row="pending.row"
		:api="api"
		:t="t"
		:locale="locale"
		@done="$emit('done', $event)"
		@close="$emit('close')" />
</template>

<script>
import SlotHost from './SlotHost.vue'

/**
 * The step a pressed row action takes on a contribution page (sign, decline,
 * confirm or a form), wherever the row sits: a table, a dated list, a detail
 * card or the record head. The `rowAction` slot fills it.
 *
 * @spec openspec/specs/site-portal-parity/spec.md#requirement-a-contribution-page-must-render-its-blocks-req-srp-014
 */
export default {
	name: 'RowActionStep',

	components: { SlotHost },

	props: {
		/** The pending step: `{ action, row, dialog }`. */
		pending: { type: Object, required: true },
		/** The collection the row belongs to. */
		collection: { type: Object, required: true },
		/** The `viewDocument` row action when the page already found it. */
		viewAction: { type: Object, default: null },
		/** The portal api. */
		api: { type: Object, required: true },
		/** The translator `t(key, vars)`. */
		t: { type: Function, default: null },
		/** The page language. */
		locale: { type: String, default: '' },
	},

	emits: ['done', 'close'],
}
</script>
