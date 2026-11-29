<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	THE FORM MOUNT POINT OF THE EMBED FRAME (site-reaches-portal-parity
	REQ-SRP-047).

	For now this renders the same plain list of labelled text inputs the React
	frame (the React portal's EmbeddedForm.jsx) rendered, so a framed form
	works from the day the frame loads this entry. It is meant to be REPLACED
	by slice c's SchemaForm (src/site/components/c/SchemaForm.vue) once that
	lands, which knows field types, conditions and file fields. Keep this
	component's contract when swapping: props `fields`, `fieldErrors`, `busy`,
	`t`, `drafts`; emits `submit(answers, honeypot)`.

	With `drafts` the form offers "Save and continue later" (REQ-ICQ-005):
	the code entry above the questions and the save button under them. A
	frame reads no session, so a visitor always saves and resumes by code.
-->
<template>
	<form class="pq-embed-form" data-testid="embed-form" @submit.prevent="submit">
		<DraftResume
			v-if="drafts"
			:conn="drafts.conn"
			:route="drafts.route"
			:signedIn="false"
			:wordSet="drafts.words"
			@restore="restore" />
		<div
			v-for="field in shownFields"
			:key="field.name"
			class="utrecht-form-field utrecht-form-field--text">
			<div class="utrecht-form-field__label">
				<label class="utrecht-form-label" :for="`embed-${field.name}`">{{
					labelFor(field)
				}}</label>
			</div>
			<div
				v-if="fieldErrors[field.name]"
				:id="`embed-${field.name}-error`"
				class="utrecht-form-field-error-message">
				{{ fieldErrors[field.name] }}
			</div>
			<div class="utrecht-form-field__input">
				<input
					:id="`embed-${field.name}`"
					v-model="answers[field.name]"
					class="utrecht-textbox utrecht-textbox--html-input"
					:class="{
						'utrecht-textbox--invalid': Boolean(fieldErrors[field.name]),
					}"
					type="text"
					:name="field.name"
					:required="field.required === true"
					:aria-invalid="fieldErrors[field.name] ? 'true' : null"
					:aria-describedby="
						fieldErrors[field.name] ? `embed-${field.name}-error` : null
					"
					:data-testid="`embed-field-${field.name}`" />
			</div>
		</div>

		<button
			type="submit"
			class="utrecht-button utrecht-button--primary-action"
			data-testid="embed-submit"
			:disabled="busy">
			{{ busy ? t('Sending…') : t('Send') }}
		</button>
		<DraftSave
			v-if="drafts"
			:conn="drafts.conn"
			:route="drafts.route"
			:values="shownAnswers()"
			:signedIn="false"
			:wordSet="drafts.words"
			:initialCode="draftCode" />
		<!-- The honeypot: hidden from people and from assistive technology, so
			only a bot fills it (submit-creates-the-case-directly 2.2). -->
		<div class="pq-embed-form__hp" aria-hidden="true">
			<label for="embed-hp">Website</label>
			<input
				id="embed-hp"
				v-model="honeypot"
				name="_hp"
				type="text"
				tabindex="-1"
				autocomplete="off" />
		</div>
	</form>
</template>

<script>
import { evaluateVisibleWhenLocal } from '@conduction/nextcloud-vue/src/utils/visibleWhen.js'
import DraftResume from '../shared/forms/DraftResume.vue'
import DraftSave from '../shared/forms/DraftSave.vue'
import { labelFor } from '../shared/embedCopy.js'
import { initialAnswers, restoredAnswers } from './frame.js'

export default {
	name: 'EmbedForm',

	components: { DraftResume, DraftSave },

	props: {
		/** The form's fields from the frame payload: `{name, label, required, preset}`. */
		fields: {
			type: Array,
			default: () => [],
		},

		/** Field name to the server's message for it. */
		fieldErrors: {
			type: Object,
			default: () => ({}),
		},

		/** True while the answers are being sent. */
		busy: {
			type: Boolean,
			default: false,
		},

		/** The translator `t(key, vars)`. */
		t: {
			type: Function,
			required: true,
		},

		/** "Save and continue later": `{conn, route, words}`, or null when the form keeps no drafts. */
		drafts: {
			type: Object,
			default: null,
		},
	},

	emits: ['submit'],

	data() {
		return {
			answers: initialAnswers(this.fields),
			honeypot: '',
			draftCode: '',
		}
	},

	computed: {
		/**
		 * The fields whose condition holds for the answers so far.
		 *
		 * @return {Array<object>} The fields to show.
		 *
		 * @spec openspec/changes/intake-conditional-questions-and-drafts/specs/portal-intake-form/spec.md#requirement-a-fields-condition-decides-whether-the-resident-sees-it-req-icq-001
		 */
		shownFields() {
			return this.fields.filter(
				(field) =>
					!field.visibleWhen
					|| evaluateVisibleWhenLocal(field.visibleWhen, this.answers),
			)
		},
	},

	methods: {
		labelFor,

		/**
		 * Hand the answers to the frame.
		 *
		 * @return {void}
		 *
		 * @spec openspec/specs/site-portal-parity/spec.md#requirement-the-embed-frame-must-render-its-form-from-a-small-entry-req-srp-047
		 */
		submit() {
			if (this.busy) {
				return
			}

			this.$emit('submit', this.shownAnswers(), this.honeypot)
		},

		/**
		 * The answers of the fields shown: a hidden field's answer is neither
		 * sent nor saved.
		 *
		 * @return {object} Field name to answer.
		 *
		 * @spec openspec/specs/site-portal-parity/spec.md#requirement-the-embed-frame-must-render-its-form-from-a-small-entry-req-srp-047
		 * @spec openspec/changes/intake-conditional-questions-and-drafts/specs/portal-intake-form/spec.md#requirement-a-resident-can-save-and-continue-later-req-icq-005
		 */
		shownAnswers() {
			const shown = {}
			for (const field of this.shownFields) {
				shown[field.name] = this.answers[field.name]
			}
			return shown
		},

		/**
		 * Put the answers saved under a code back, and keep the code so a
		 * later save updates the same run.
		 *
		 * @param {{answers: object, code: string}} resumed The saved answers and their code.
		 * @return {void}
		 *
		 * @spec openspec/changes/intake-conditional-questions-and-drafts/specs/portal-intake-form/spec.md#requirement-a-resident-can-save-and-continue-later-req-icq-005
		 */
		restore({ answers, code }) {
			this.answers = restoredAnswers(this.fields, this.answers, answers)
			this.draftCode = code || this.draftCode
		},
	},
}
</script>

<style scoped>
.pq-embed-form__hp {
	position: absolute;
	inset-inline-start: -10000px;
	inline-size: 1px;
	block-size: 1px;
	overflow: hidden;
}

.pq-embed-form {
	display: flex;
	flex-direction: column;
	gap: var(--utrecht-space-block-md, 1rem);
	align-items: flex-start;
}

.pq-embed-form .utrecht-form-field {
	inline-size: 100%;
}
</style>
