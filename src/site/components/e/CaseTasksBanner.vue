<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	What the case still needs from the resident, above the steps
	(case-page-tasks-decision-dates-and-next-step; board Zaak): the sentence
	with the earliest due day and the decision day, and a link per open task.
	A failed read says so; it never reads as "nothing to do".

	Drawn by the case screen itself and, on a contributed case page that
	splits the case into blocks, by the block above its steps.
-->
<template>
	<div
		v-if="text"
		class="utrecht-alert utrecht-alert--warning pq-case-tasks"
		role="status"
		data-testid="case-tasks">
		<p class="utrecht-paragraph pq-case-tasks__text">
			{{ text }}
		</p>
		<ul class="pq-case-tasks__list">
			<li v-for="task in tasks" :key="task.id">
				<a
					:href="hrefOf(task)"
					data-testid="case-task"
					@click.prevent="$emit('open', task)"
					>{{ task.title }}</a
				>
			</li>
		</ul>
	</div>
	<p
		v-else-if="failed"
		class="utrecht-paragraph pq-e-error"
		role="alert"
		data-testid="case-tasks-failed">
		{{ failedText }}
	</p>
</template>

<script>
export default {
	name: 'CaseTasksBanner',

	props: {
		/** The banner sentence; '' when the case has no open task. */
		text: { type: String, default: '' },
		/** The open tasks of the case. */
		tasks: { type: Array, default: () => [] },
		/** Whether a task collection could not be read. */
		failed: { type: Boolean, default: false },
		/** The sentence for a failed read, in the page language. */
		failedText: { type: String, default: '' },
		/** A real address for a task's link. */
		hrefOf: { type: Function, default: () => '#' },
	},

	emits: ['open'],
}
</script>

<style scoped>
.pq-case-tasks {
	margin-block-end: var(--utrecht-space-block-md, 1rem);
}

.pq-case-tasks__list {
	margin: 0;
	padding-inline-start: 1.25rem;
}
</style>
