<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	The pair under a field being edited in place: save, then cancel.
-->
<template>
	<button
		type="button"
		class="utrecht-button utrecht-button--primary-action"
		:data-testid="saveTestid || undefined"
		@click="$emit('save')">
		{{ saveLabel }}
	</button>
	<button
		type="button"
		class="utrecht-button utrecht-button--secondary-action"
		@click="$emit('cancel')">
		{{ cancelLabel }}
	</button>
</template>

<script>
/**
 * @spec openspec/changes/archive/2026-11-30-shared-plans-with-a-caseworker/tasks.md#t04
 */
export default {
	name: 'SaveCancel',
	props: {
		/** The save button's words. */
		saveLabel: { type: String, default: '' },
		/** The cancel button's words. */
		cancelLabel: { type: String, default: '' },
		/** The save button's test id. */
		saveTestid: { type: String, default: '' },
	},

	emits: ['save', 'cancel'],
}
</script>
