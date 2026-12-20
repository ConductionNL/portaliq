<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	The foot of a page-choice widget: the note that the choice is saved, then
	the save button, which waits until something changed.
-->
<template>
	<NcNoteCard v-if="notice" type="success">
		{{ notice }}
	</NcNoteCard>

	<NcButton
		v-if="!empty"
		variant="primary"
		:disabled="saving || !dirty"
		:data-testid="testid"
		@click="$emit('save')">
		{{ t('portaliq', 'Save') }}
	</NcButton>
</template>

<script>
import { translate as t } from '@nextcloud/l10n'
import { NcButton, NcNoteCard } from '@nextcloud/vue'

/**
 * Shared by PortalNavigation, PortalAccountPages and PortalCaseTypes.
 *
 * @spec openspec/specs/portal-page-choice/spec.md#requirement-the-administrator-makes-the-portal-choice-on-the-portals-page-req-pgc-003
 */
export default {
	name: 'SaveChoiceFooter',

	components: { NcButton, NcNoteCard },

	props: {
		/** The saved note, or ''. */
		notice: { type: String, default: '' },
		/** Whether there is nothing to save at all; then no button. */
		empty: { type: Boolean, default: false },
		/** Whether a save is on its way. */
		saving: { type: Boolean, default: false },
		/** Whether the choice differs from what is stored. */
		dirty: { type: Boolean, default: false },
		/** The button's test id. */
		testid: { type: String, default: '' },
	},

	emits: ['save'],

	methods: { t },
}
</script>
