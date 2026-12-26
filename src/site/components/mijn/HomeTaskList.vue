<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<template>
	<Skeleton v-if="tasks === null && !failed" :label="t('Loading')" :rows="2" />
	<LoadError
		v-else-if="failed"
		:text="t('Your tasks could not be loaded.')"
		:retryLabel="t('Try again')"
		@retry="$emit('retry')" />
	<EmptyState
		v-else-if="tasks.length === 0"
		:text="t('You have nothing to do right now.')" />
	<ul v-else class="pq-mijn-home__list">
		<ActionRow
			v-for="task in tasks"
			:key="task.uuid"
			:title="task.displayTitle || task.title || ''"
			:route="route"
			:badges="badgesOf(task)"
			@open="$emit('open', task)" />
	</ul>
</template>

<script>
import ActionRow from './ActionRow.vue'
import EmptyState from './EmptyState.vue'
import LoadError from './LoadError.vue'
import Skeleton from './Skeleton.vue'

/**
 * The overview's "what you still have to do" list: loading, failed, empty
 * or the tasks as rows. The overview draws it in its own panel and in a
 * declared tasks block alike.
 *
 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-mijn-must-open-on-what-the-resident-still-has-to-do-req-smo-007
 */
export default {
	name: 'HomeTaskList',

	components: { ActionRow, EmptyState, LoadError, Skeleton },

	props: {
		/** The tasks, or null while loading. */
		tasks: { type: Array, default: null },
		/** Whether loading the tasks failed. */
		failed: { type: Boolean, default: false },
		/** The route a task row opens. */
		route: { type: String, default: '' },
		/** A task's badges. */
		badgesOf: { type: Function, required: true },
		/** The translator. */
		t: { type: Function, required: true },
	},

	emits: ['retry', 'open'],
}
</script>
