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
		<component
			:is="isRadios(item) ? 'fieldset' : 'div'"
			v-for="item in checklist.items"
			:key="item.itemId"
			class="pq-task-checklist__item"
			:class="itemClass(item)"
			:aria-describedby="isRadios(item) ? describedBy(item) : null"
			:data-testid="`task-checklist-${item.itemId}`">
			<legend v-if="isRadios(item)" class="utrecht-form-fieldset__legend">
				{{ labelOf(item) }}
			</legend>
			<label v-else class="utrecht-form-label" :for="idOf(item)">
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
			<template v-if="isRadios(item)">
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
			</template>
			<select
				v-else-if="item.kind === 'choice'"
				:id="idOf(item)"
				class="utrecht-select"
				:aria-describedby="describedBy(item)"
				:aria-invalid="errorOf(item) ? 'true' : null"
				:value="answers[item.itemId] || ''"
				@change="$emit('answer', item.itemId, $event.target.value)">
				<option value="">{{ t('Choose') }}</option>
				<option v-for="choice in item.choices" :key="choice" :value="choice">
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
		</component>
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
		 * @return {boolean} Whether it is asked as yes / no / not applicable radios.
		 * @spec openspec/changes/archive/2026-12-02-a-task-opens-the-app-action-that-completes-it/specs/site-portal-parity/spec.md#requirement-a-task-that-carries-a-checklist-must-ask-one-answer-per-item
		 */
		isRadios(item) {
			return item.kind === 'yes_no_na'
		},

		/**
		 * @param {object} item The item.
		 * @return {object} The wrapper's NL Design classes.
		 * @spec openspec/changes/archive/2026-12-02-a-task-opens-the-app-action-that-completes-it/specs/site-portal-parity/spec.md#requirement-a-task-that-carries-a-checklist-must-ask-one-answer-per-item
		 */
		itemClass(item) {
			const invalid = Boolean(this.errorOf(item))
			return this.isRadios(item)
				? {
						'utrecht-form-fieldset': true,
						'utrecht-form-fieldset--invalid': invalid,
					}
				: {
						'utrecht-form-field': true,
						'utrecht-form-field--invalid': invalid,
					}
		},

		/**
		 * @param {object} item The item.
		 * @return {string} The element id.
		 * @spec openspec/changes/archive/2026-12-02-a-task-opens-the-app-action-that-completes-it/specs/site-portal-parity/spec.md#requirement-a-task-that-carries-a-checklist-must-ask-one-answer-per-item
		 */
		idOf(item) {
			return `pq-task-checklist-${item.itemId}`
		},

		/**
		 * The item's label, with "(optional)" when it need not be answered.
		 *
		 * @param {object} item The item.
		 * @return {string} The label.
		 * @spec openspec/changes/archive/2026-12-02-a-task-opens-the-app-action-that-completes-it/specs/site-portal-parity/spec.md#requirement-a-task-that-carries-a-checklist-must-ask-one-answer-per-item
		 */
		labelOf(item) {
			return item.required
				? item.label
				: `${item.label} ${this.t('(optional)')}`
		},

		/**
		 * @param {object} item The item.
		 * @return {string} The item's error in words, or ''.
		 * @spec openspec/changes/archive/2026-12-02-a-task-opens-the-app-action-that-completes-it/specs/site-portal-parity/spec.md#requirement-a-task-that-carries-a-checklist-must-ask-one-answer-per-item
		 */
		errorOf(item) {
			const key = this.errors[item.itemId]
			return key ? this.t(key) : ''
		},

		/**
		 * @param {object} item The item.
		 * @return {string|null} The ids of its help and error lines.
		 * @spec openspec/changes/archive/2026-12-02-a-task-opens-the-app-action-that-completes-it/specs/site-portal-parity/spec.md#requirement-a-task-that-carries-a-checklist-must-ask-one-answer-per-item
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
