<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<template>
	<nav class="pq-form-tasks" :aria-label="label" data-testid="form-tasks">
		<p
			class="utrecht-paragraph pq-form-tasks__count"
			data-testid="form-tasks-count">
			{{ count }}
		</p>
		<ol class="pq-form-tasks__list">
			<li
				v-for="task in list.tasks"
				:key="task.index"
				class="pq-form-tasks__item"
				:class="`pq-form-tasks__item--${task.state}`"
				:aria-current="task.state === 'now' ? 'step' : undefined"
				:data-testid="`form-task-${task.index}`">
				<button
					v-if="task.state === 'done' && task.index < current"
					type="button"
					class="pq-form-tasks__open"
					:data-testid="`form-task-open-${task.index}`"
					@click="$emit('open', task.index)">
					<span class="pq-form-tasks__title">{{ titleOf(task) }}</span>
					<span class="pq-form-tasks__tag pq-form-tasks__tag--done">{{
						tagOf(task)
					}}</span>
				</button>
				<span v-else class="pq-form-tasks__row">
					<span class="pq-form-tasks__title">{{ titleOf(task) }}</span>
					<span
						class="pq-form-tasks__tag"
						:class="`pq-form-tasks__tag--${task.state}`"
						>{{ tagOf(task) }}</span
					>
				</span>
			</li>
		</ol>
	</nav>
</template>

<script>
import { numbersLine, taskList } from './taskList.js'

/**
 * A form's parts as a task list beside the form (board frankendesk/PtForm):
 * "2 van 4 onderdelen klaar", then every part with its state as a tag in
 * words (Klaar, Bezig, Nog doen) and the review step last as "Daarna". A
 * finished part before the current one opens again with a click; the current one carries
 * `aria-current="step"`.
 *
 * @spec openspec/changes/archive/2026-12-05-form-task-list/specs/portal-intake-form/spec.md#requirement-a-form-in-parts-may-show-its-parts-as-a-task-list-beside-the-form
 */
export default {
	name: 'FormTaskList',

	props: {
		/** The steps, `[{id, title, review}]`. */
		steps: { type: Array, required: true },
		/** The current step's index. */
		current: { type: Number, required: true },
		/** The furthest step reached; parts before it stay done. */
		furthest: { type: Number, default: 0 },
		/** The landmark's name. */
		label: { type: String, default: 'Onderdelen van de aanvraag' },
		/** "{n} van {m} onderdelen klaar". */
		countPattern: { type: String, default: '{n} van {m} onderdelen klaar' },
		/** The tag words. */
		doneLabel: { type: String, default: 'Klaar' },
		nowLabel: { type: String, default: 'Bezig' },
		todoLabel: { type: String, default: 'Nog doen' },
		afterLabel: { type: String, default: 'Daarna' },
	},

	emits: ['open'],

	computed: {
		list() {
			return taskList(this.steps, this.current, this.furthest)
		},

		count() {
			return numbersLine(this.countPattern, this.list.done, this.list.total)
		},
	},

	methods: {
		titleOf(task) {
			return task.number === null
				? task.title
				: `${task.number}. ${task.title}`
		},

		tagOf(task) {
			return {
				done: this.doneLabel,
				now: this.nowLabel,
				todo: this.todoLabel,
				after: this.afterLabel,
			}[task.state]
		},
	},
}
</script>

<style scoped>
.pq-form-tasks {
	background: var(--utrecht-document-background-color, #fff);
	border: 1px solid var(--nldesign-color-border, #e2e2ea);
	border-radius: var(--nldesign-website-border-radius, 4px);
	box-sizing: border-box;
	padding: 20px;
}

.pq-form-tasks__count {
	color: var(
		--thematiq-website-text-muted,
		var(--nldesign-color-text-muted, inherit)
	);
	font-size: 0.8125rem;
	margin: 0;
	padding-block-end: 8px;
}

.pq-form-tasks__list {
	list-style: none;
	margin: 0;
	padding: 0;
}

.pq-form-tasks__item {
	border-block-start: 1px solid var(--nldesign-color-border, #e2e2ea);
}

.pq-form-tasks__row,
.pq-form-tasks__open {
	align-items: center;
	box-sizing: border-box;
	color: var(--nldesign-color-text, var(--utrecht-document-color, inherit));
	display: flex;
	font: inherit;
	font-size: 0.9375rem;
	gap: 12px;
	inline-size: 100%;
	justify-content: space-between;
	padding-block: 12px;
	text-align: start;
}

.pq-form-tasks__open {
	background: none;
	border: 0;
	cursor: pointer;
	padding-inline: 0;
}

.pq-form-tasks__open .pq-form-tasks__title {
	color: var(--utrecht-link-color, inherit);
	text-decoration: underline;
}

.pq-form-tasks__item--now .pq-form-tasks__row {
	color: var(
		--nldesign-website-step-current-color,
		var(--utrecht-link-hover-color, inherit)
	);
	font-weight: var(--utrecht-typography-weight-scale-bold, 700);
}

.pq-form-tasks__item--after .pq-form-tasks__row {
	color: var(
		--thematiq-website-text-muted,
		var(--nldesign-color-text-muted, inherit)
	);
}

.pq-form-tasks__tag {
	border-radius: 999px;
	flex: none;
	font-size: 0.75rem;
	font-weight: 600;
	padding: 3px 10px;
	white-space: nowrap;
}

.pq-form-tasks__tag--done {
	background: var(--nldesign-color-success-light, #e3f1e6);
	color: var(--nldesign-color-success-text, #1e6b34);
}

.pq-form-tasks__tag--now {
	background: var(--nldesign-color-primary-light, #eef1fa);
	color: var(--nldesign-website-step-current-color, #36347d);
}

.pq-form-tasks__tag--todo,
.pq-form-tasks__tag--after {
	background: var(--nldesign-color-background-subtle, #e6e6ee);
	color: var(--nldesign-color-text, #303040);
}
</style>
