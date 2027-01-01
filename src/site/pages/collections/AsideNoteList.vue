<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<template>
	<BlockNote
		v-for="(note, n) in notes"
		:key="`${keyPrefix}-${n}`"
		:note="note"
		aside
		:level="level"
		:mijn="mijn"
		:actions="actions"
		@navigate="$emit('navigate', $event)"
		@action="(action, preset) => $emit('action', action, preset)">
		<GridFreeWidget
			v-for="widget in note.widgets || []"
			:key="widget.id"
			:widget="widget"
			:portal="portal"
			:mijn="mijn"
			:locale="locale"
			:record="record" />
	</BlockNote>
</template>

<script>
import { defineAsyncComponent } from 'vue'
import { blocks as mijnBlocks } from '../../components/mijn/index.js'

/**
 * The portal's notes in a contribution page's side column ("Uw rechten",
 * "Termijn"), each with the live widgets it draws. The page places one list
 * above the blocks there and one under them.
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-side-column-note-may-stand-above-the-blocks
 */
export default {
	name: 'AsideNoteList',

	components: {
		BlockNote: defineAsyncComponent(mijnBlocks.blockNote),
		GridFreeWidget: defineAsyncComponent(() => import('./GridFreeWidget.vue')),
	},

	props: {
		/** The notes, their actions already checked. */
		notes: { type: Array, required: true },
		/** Prefix of each note's key. */
		keyPrefix: { type: String, required: true },
		/** The heading level of the page's sections. */
		level: { type: Number, default: 2 },
		/** The calls to action a note's button may open. */
		actions: { type: Array, default: () => [] },
		/** The portal slug. */
		portal: { type: String, default: '' },
		/** The mijn context the notes and their widgets read. */
		mijn: { type: Object, default: null },
		/** The page language. */
		locale: { type: String, default: '' },
		/** The id of the record open on the page, '' when none. */
		record: { type: String, default: '' },
	},

	emits: ['navigate', 'action'],
}
</script>
