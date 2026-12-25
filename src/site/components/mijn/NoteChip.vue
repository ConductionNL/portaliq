<!--
  SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  SPDX-License-Identifier: EUPL-1.2
-->
<template>
	<!-- A short word beside a note's title, read from a field of the
	     visitor's own first row (board conduction/PtTickets: "SLA Plus"
	     beside "Je afspraken"). Nothing draws until the word is known. -->
	<span
		v-if="word"
		class="pq-block-note__chip"
		data-testid="mijn-block-note-chip"
		>{{ word }}</span
	>
</template>

<script>
import { ownCollection, ownRows, ownShell } from '../../widgets/ownData.js'
import { chipWord } from './blockNotes.js'

/**
 * @spec openspec/changes/aside-note-chip/specs/portal-contribution-contract/spec.md#requirement-a-side-column-note-may-show-a-chip-from-the-visitors-own-row
 */
export default {
	name: 'NoteChip',

	props: {
		/** What the chip reads: `{app, collection, field}`. */
		chip: { type: Object, required: true },
		/** The shell's signed-in data; null signed out, then nothing is read. */
		mijn: { type: Object, default: null },
	},

	data() {
		return { rows: [] }
	},

	computed: {
		/**
		 * @return {string} The word the chip shows, or '' for none.
		 */
		word() {
			return chipWord(this.rows, this.chip.field)
		},
	},

	watch: {
		/**
		 * Read again when a sign-in or sign-out replaces the contributions.
		 *
		 * @return {void}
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
		 * Read the named collection through the visitor's own contributions.
		 *
		 * @return {Promise<void>}
		 */
		async load() {
			const collection = ownCollection(
				this.mijn,
				this.chip.app,
				this.chip.collection,
			)
			if (ownShell(this.mijn) === null || !collection) {
				this.rows = []
				return
			}
			this.rows = (await ownRows(this.mijn, collection)) || []
		},
	},
}
</script>
