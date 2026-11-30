<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	The checklist a task carries (`metadata.checklist`), one answer per item:
	radio buttons for yes / no / not applicable, a number box for a number,
	a select for a choice, a text box for anything else. The page sends the
	answers in the action's checklist field (a-task-opens-the-app-action-
	that-completes-it 2.1); the app checks them again on submit.
-->
<template>
	<div class="pq-task-checklist" data-testid="task-checklist">
		<template v-for="item in checklist.items" :key="item.itemId">
			<fieldset
				v-if="item.kind === 'yes_no_na'"
				class="utrecht-form-fieldset pq-task-checklist__item"
				:class="{ 'utrecht-form-fieldset--invalid': Boolean(errorOf(item)) }"
				:aria-describedby="describedBy(item)"
				:data-testid="`task-checklist-${item.itemId}`">
				<legend class="utrecht-form-fieldset__legend">
					{{ labelOf(item) }}
				</legend>
				<p
					v-if="item.helpText"
					:id="`${idOf(item)}-help`"
					class="utrecht-form-field-description">
					{{ item.helpText }}
				</p>
				<p
					v-if="errorOf(item)"
					:id="`${idOf(item)}-error`"
					class="utrecht-form-field-error-message">
					{{ errorOf(item) }}
				</p>
				<label
					v-for="option in yesNoNa"
					:key="option.value"
					class="utrecht-form-label utrecht-form-label--radio pq-task-checklist__option">
					<input
						type="radio"
						class="utrecht-radio-button"
						:name="idOf(item)"
						:value="option.value"
						:checked="answers[item.itemId] === option.value"
						@change="$emit('answer', item.itemId, option.value)" />
					{{ t(option.label) }}
				</label>
			</fieldset>

			<div
				v-else
				class="utrecht-form-field pq-task-checklist__item"
				:class="{ 'utrecht-form-field--invalid': Boolean(errorOf(item)) }"
				:data-testid="`task-checklist-${item.itemId}`">
				<label class="utrecht-form-label" :for="idOf(item)">
					{{ labelOf(item) }}
				</label>
				<p
					v-if="item.helpText"
					:id="`${idOf(item)}-help`"
					class="utrecht-form-field-description">
					{{ item.helpText }}
				</p>
				<p
					v-if="errorOf(item)"
					:id="`${idOf(item)}-error`"
					class="utrecht-form-field-error-message">
					{{ errorOf(item) }}
				</p>
				<select
					v-if="item.kind === 'choice'"
					:id="idOf(item)"
					class="utrecht-select"
					:aria-describedby="describedBy(item)"
					:aria-invalid="errorOf(item) ? 'true' : null"
					:value="answers[item.itemId] || ''"
					@change="$emit('answer', item.itemId, $event.target.value)">
					<option value="">{{ t('Choose') }}</option>
					<option
						v-for="choice in item.choices"
						:key="choice"
						:value="choice">
						{{ choice }}
					</option>
				</select>
				<input
					v-else
					:id="idOf(item)"
					type="text"
					class="utrecht-textbox"
					:inputmode="item.kind === 'number' ? 'decimal' : null"
					:aria-describedby="describedBy(item)"
					:aria-invalid="errorOf(item) ? 'true' : null"
					:value="answers[item.itemId] || ''"
					@input="$emit('answer', item.itemId, $event.target.value)" />
			</div>
		</template>
	</div>
</template>

<script>
import { YES_NO_NA } from '../../pages/inbox/checklist.js'

export default {
	name: 'ChecklistAnswers',

	props: {
		/** The task's checklist (`taskChecklist`). */
		checklist: { type: Object, required: true },
		/** The answer per item id, as typed. */
		answers: { type: Object, default: () => ({}) },
		/** The message key per item id that may not be sent yet. */
		errors: { type: Object, default: () => ({}) },
		/** The translator `t(key, vars)`. */
		t: { type: Function, required: true },
	},

	emits: ['answer'],

	data() {
		return { yesNoNa: YES_NO_NA }
	},

	methods: {
		/**
		 * @param {object} item The item.
		 * @return {string} The element id.
		 */
		idOf(item) {
			return `pq-task-checklist-${item.itemId}`
		},

		/**
		 * The item's label, with "(optional)" when it need not be answered.
		 *
		 * @param {object} item The item.
		 * @return {string} The label.
		 */
		labelOf(item) {
			return item.required
				? item.label
				: `${item.label} ${this.t('(optional)')}`
		},

		/**
		 * @param {object} item The item.
		 * @return {string} The item's error in words, or ''.
		 */
		errorOf(item) {
			const key = this.errors[item.itemId]
			return key ? this.t(key) : ''
		},

		/**
		 * @param {object} item The item.
		 * @return {string|null} The ids of its help and error lines.
		 */
		describedBy(item) {
			const ids = []
			if (item.helpText) {
				ids.push(`${this.idOf(item)}-help`)
			}
			if (this.errorOf(item)) {
				ids.push(`${this.idOf(item)}-error`)
			}
			return ids.length > 0 ? ids.join(' ') : null
		},
	},
}
</script>

<style scoped>
.pq-task-checklist {
	display: flex;
	flex-direction: column;
	gap: 16px;
	margin-block-end: 16px;
}

.pq-task-checklist__option {
	display: flex;
	gap: 8px;
	align-items: center;
}
</style>
