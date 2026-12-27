<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	The pair at the foot of a resident's save form: keep it, or close the form.
-->
<template>
	<button
		type="submit"
		class="utrecht-button utrecht-button--primary-action"
		:disabled="busy"
		:data-testid="submitTestid || undefined">
		Bewaren
	</button>
	<button
		type="button"
		class="utrecht-button utrecht-button--subtle"
		@click="$emit('cancel')">
		Annuleren
	</button>
</template>

<script>
/**
 * Shared by SaveSearch and SaveToDossier.
 *
 * @spec openspec/specs/portal-federated-search/spec.md#requirement-a-resident-must-be-able-to-save-the-current-search-req-wje-003
 */
export default {
	name: 'SaveFormButtons',

	props: {
		/** Whether a save is on its way; the submit button waits. */
		busy: { type: Boolean, default: false },
		/** The submit button's test id. */
		submitTestid: { type: String, default: '' },
	},

	emits: ['cancel'],
}
</script>
