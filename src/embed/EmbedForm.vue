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
	`t`; emits `submit(answers, honeypot)`.
-->
<template>
	<form class="pq-embed-form" data-testid="embed-form" @submit.prevent="submit">
		<!-- A code kept from an earlier visit (REQ-ICQ-005); the frame reads no session. -->
		<component
			:is="draftBlock"
			v-if="draftBlock"
			mode="resume"
			:conn="draftConnection"
			:route="route"
			:locale="locale"
			@restore="onDraftRestore" />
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
		<!-- Save and continue later: saving creates no case (REQ-ICQ-005). -->
		<component
			:is="draftBlock"
			v-if="draftBlock"
			:conn="draftConnection"
			:route="route"
			:values="shownAnswers"
			:initialCode="draftCode"
			:locale="locale" />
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
import { markRaw } from 'vue'
import { labelFor } from '../shared/embedCopy.js'
import { initialAnswers } from './frame.js'

export default {
	name: 'EmbedForm',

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

		/** The connection for "Save and continue later"; null when the form keeps no drafts. */
		draftConnection: {
			type: Object,
			default: null,
		},

		/** The form page being answered, for the draft routes. */
		route: {
			type: String,
			default: '',
		},

		/** The frame's language, for the kept-until date. */
		locale: {
			type: String,
			default: 'nl',
		},
	},

	emits: ['submit'],

	data() {
		return {
			answers: initialAnswers(this.fields),
			honeypot: '',
			draftCode: '',
			draftBlock: null,
		}
	},

	computed: {
		/**
		 * The fields whose condition holds for the answers so far.
		 *
		 * @return {Array<object>} The fields to show.
		 *
		 * @spec openspec/changes/archive/2026-11-30-intake-conditional-questions-and-drafts/specs/portal-intake-form/spec.md#requirement-a-fields-condition-decides-whether-the-resident-sees-it-req-icq-001
		 */
		shownFields() {
			return this.fields.filter(
				(field) =>
					!field.visibleWhen
					|| evaluateVisibleWhenLocal(field.visibleWhen, this.answers),
			)
		},

		/**
		 * The answers to the fields on screen: what a save keeps and a send sends.
		 *
		 * @return {object} Field name to answer.
		 *
		 * @spec openspec/changes/archive/2026-11-30-intake-conditional-questions-and-drafts/specs/portal-intake-form/spec.md#requirement-a-resident-can-save-and-continue-later-req-icq-005
		 */
		shownAnswers() {
			const shown = {}
			for (const field of this.shownFields) {
				shown[field.name] = this.answers[field.name]
			}
			return shown
		},
	},

	/**
	 * Only a form that keeps drafts downloads the draft block, so the frame's
	 * own entry stays inside its budget.
	 *
	 * @return {Promise<void>}
	 *
	 * @spec openspec/changes/archive/2026-11-30-intake-conditional-questions-and-drafts/specs/portal-intake-form/spec.md#requirement-a-resident-can-save-and-continue-later-req-icq-005
	 */
	async mounted() {
		if (this.draftConnection) {
			this.draftBlock = markRaw((await import('./EmbedDraft.vue')).default)
		}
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

			// A hidden field's answer is not sent.
			this.$emit('submit', this.shownAnswers, this.honeypot)
		},

		/**
		 * Put saved answers back into the form, for the fields it still has,
		 * and keep the code they came with so a later save updates that run.
		 *
		 * @param {{answers: object, code: string}} restored The saved answers and the code.
		 * @return {void}
		 *
		 * @spec openspec/changes/archive/2026-11-30-intake-conditional-questions-and-drafts/specs/portal-intake-form/spec.md#requirement-a-resident-can-save-and-continue-later-req-icq-005
		 */
		onDraftRestore({ answers, code }) {
			const restored = { ...this.answers }
			for (const field of this.fields) {
				if (Object.hasOwn(answers || {}, field.name)) {
					restored[field.name] = answers[field.name]
				}
			}
			this.answers = restored
			if (code) {
				this.draftCode = code
			}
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
