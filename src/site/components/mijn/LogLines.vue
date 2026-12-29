<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	The merged log under a block note (board commonground/PtCredentials):
	time, who and what, newest first. Nothing is drawn while the log is
	unknown; an empty log says so in the note's own words.
-->
<template>
	<ol v-if="lines.length" class="pq-log-lines" data-testid="handover-log">
		<li v-for="(line, n) in lines" :key="n" class="pq-log-lines__line">
			<time class="pq-log-lines__time" :datetime="line.at">{{
				when(line.at)
			}}</time>
			<span v-if="line.actorName" class="pq-log-lines__who">{{
				line.actorName
			}}</span>
			<span class="pq-log-lines__text">{{ line.text }}</span>
		</li>
	</ol>
	<p
		v-else-if="empty"
		class="utrecht-paragraph pq-log-lines__empty"
		data-testid="handover-log-empty">
		{{ empty }}
	</p>
</template>

<script>
/**
 * @spec openspec/changes/handover-log-block/specs/portal-contribution-contract/spec.md#requirement-a-note-may-show-the-merged-log-of-a-blocks-rows
 */
export default {
	name: 'LogLines',
	props: {
		/** The merged lines, newest first: `{at, actorName, text}`. */
		lines: { type: Array, default: () => [] },
		/** What to say when the log has no line; '' says nothing. */
		empty: { type: String, default: '' },
		/** The page language, for the time of a line. */
		locale: { type: String, default: 'nl' },
	},

	methods: {
		/**
		 * @param {string} at The time of a line.
		 * @return {string} The time in words in the page language, or the text as it came.
		 * @spec openspec/changes/handover-log-block/specs/portal-contribution-contract/spec.md#requirement-a-note-may-show-the-merged-log-of-a-blocks-rows
		 */
		when(at) {
			const date = new Date(at)
			return Number.isNaN(date.getTime())
				? at
				: date.toLocaleString(this.locale, {
						day: 'numeric',
						month: 'long',
						hour: '2-digit',
						minute: '2-digit',
					})
		},
	},
}
</script>

<style>
.pq-log-lines {
	list-style: none;
	margin: 0 0 var(--utrecht-space-block-lg, 1.5rem);
	padding: 0;
}

.pq-log-lines__line {
	display: grid;
	grid-template-columns: 11rem 9rem 1fr;
	gap: 0 1rem;
	padding: 0.5rem 0;
	border-bottom: 1px solid var(--utrecht-border-color-subtle, #ddd);
}

.pq-log-lines__time {
	color: var(--utrecht-color-grey-600, #555);
}

@media (max-width: 40rem) {
	.pq-log-lines__line {
		grid-template-columns: 1fr;
	}
}
</style>
