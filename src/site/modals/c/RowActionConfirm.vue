<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<template>
	<section
		class="pq-rowaction"
		:aria-label="label"
		data-testid="rowaction-confirm">
		<h3 ref="heading" class="utrecht-heading-3" tabindex="-1">
			{{ label }}
		</h3>
		<p
			v-if="notice !== ''"
			class="utrecht-paragraph pq-rowaction__notice"
			role="status">
			{{ notice }}
		</p>
		<!-- The contribution's own confirmation words, never reworded. -->
		<p
			v-if="action.confirmText && message === ''"
			class="utrecht-paragraph pq-rowaction__confirm-text"
			data-testid="rowaction-confirm-text">
			{{ action.confirmText }}
		</p>
		<!-- The fields the action declares (REQ-RAI-001), with the same
		     renderer as the schema form. -->
		<ActionFields
			v-if="shownFields.length > 0"
			:action="fieldAction"
			:values="fieldValues"
			:options="fieldOptions"
			:errors="errors"
			:idBase="`rowaction-field-${action.id}`"
			:t="t"
			@update="setField" />
		<div
			v-for="input in shownInputs"
			:key="input.name"
			class="pq-rowaction__input">
			<label
				class="utrecht-form-label"
				:for="`rowaction-input-${input.name}`"
				>{{ input.label }}</label
			>
			<input
				:id="`rowaction-input-${input.name}`"
				v-model="values[input.name]"
				:type="input.type"
				class="utrecht-textbox utrecht-textbox--html-input"
				:required="input.required"
				:aria-required="input.required ? 'true' : undefined"
				:aria-invalid="errors[input.name] ? 'true' : undefined"
				:aria-describedby="
					errors[input.name] ? `rowaction-error-${input.name}` : undefined
				"
				:data-testid="`rowaction-input-${input.name}`" />
			<p
				v-if="errors[input.name]"
				:id="`rowaction-error-${input.name}`"
				class="utrecht-form-field-error-message"
				role="alert"
				:data-testid="`rowaction-error-${input.name}`">
				{{ errors[input.name] }}
			</p>
		</div>
		<div
			v-if="fileSlot"
			class="pq-rowaction__input"
			data-testid="rowaction-files-field">
			<label
				class="utrecht-form-label"
				:for="`rowaction-files-${action.id}`"
				>{{ translate('Add files') }}</label
			>
			<p
				:id="`rowaction-files-hint-${action.id}`"
				class="utrecht-form-field-description">
				{{ translate('Add up to {max} files.', { max: fileSlot.max }) }}
			</p>
			<input
				:id="`rowaction-files-${action.id}`"
				type="file"
				multiple
				class="pq-rowaction__files"
				:aria-describedby="fileHintIds"
				:aria-invalid="fileError ? 'true' : undefined"
				data-testid="rowaction-files"
				@change="pickFiles" />
			<p
				v-if="fileError"
				:id="`rowaction-files-error-${action.id}`"
				class="utrecht-form-field-error-message"
				role="alert"
				data-testid="rowaction-files-error">
				{{ fileError }}
			</p>
		</div>
		<div class="pq-rowaction__buttons">
			<button
				v-if="message === '' && revealed === null"
				type="button"
				class="utrecht-button utrecht-button--primary-action"
				:disabled="busy"
				data-testid="rowaction-continue"
				@click="confirm">
				{{ busy ? translate('Please wait…') : translate('Continue') }}
			</button>
			<button
				type="button"
				class="utrecht-button utrecht-button--subtle"
				:disabled="busy"
				@click="$emit('close')">
				{{
					message === '' && revealed === null
						? translate('Cancel')
						: translate('Close')
				}}
			</button>
		</div>
		<SensitiveReveal
			v-if="revealed !== null"
			:fields="revealed.fields"
			:note="revealed.note"
			:trail="revealed.trail"
			:seconds="revealSeconds"
			:t="t"
			@hidden="revealed = { fields: [] }" />
		<p
			class="utrecht-paragraph pq-rowaction__status"
			role="status"
			data-testid="rowaction-status">
			{{ message }}
		</p>
		<p v-if="link !== ''" class="pq-rowaction__link">
			<label class="utrecht-form-label" :for="`rowaction-link-${action.id}`">{{
				translate('Link')
			}}</label>
			<input
				:id="`rowaction-link-${action.id}`"
				type="text"
				class="utrecht-textbox utrecht-textbox--html-input utrecht-textbox--read-only"
				readonly
				:value="link"
				data-testid="rowaction-link"
				@focus="$event.target.select()" />
			<button
				type="button"
				class="utrecht-button utrecht-button--secondary-action"
				@click="copyLink">
				{{ translate('Copy link') }}
			</button>
		</p>
	</section>
</template>

<script>
import ActionFields from '../../components/c/ActionFields.vue'
import SensitiveReveal from './SensitiveReveal.vue'
import { fileFields } from '../../../shared/fileFieldSubmit.js'
import {
	recordToOpenAfter,
	rowInputsOf,
	rowNotice,
	runRowAction,
} from '../../../shared/rowAction.js'
import { revealSeconds, revealState } from '../../../shared/sensitiveReveal.js'
import {
	fieldConfig,
	fieldErrors,
	formBody,
	formFields,
	staticOptions,
	translatorOr,
	withSingleOptions,
} from '../../components/c/forms.js'

/**
 * What the confirm step sends: the row, the action, the answers and, with a
 * file slot, the chosen files.
 *
 * @param {object} step The confirm step.
 * @return {object} The row action's request.
 */
function rowRequest(step) {
	return {
		collection: step.collection,
		row: step.row,
		action: step.action,
		answers: step.answers(),
		files: step.fileSlot ? step.files : [],
	}
}

/**
 * What the dialog hands up when its action is done: an action that says
 * `thenOpen: "record"` hands its row's id up, so the page opens that
 * record's page (credential-done-step); any other action hands up nothing.
 *
 * @param {object} vm The dialog.
 * @param {object} outcome What runRowAction answered.
 * @return {{openRecord: string}|undefined} The payload.
 * @spec openspec/changes/credential-done-step/specs/portal-contribution-contract/spec.md#requirement-an-endpoint-row-action-may-open-its-rows-record-page-when-it-succeeds
 */
function donePayload(vm, outcome) {
	const openRecord = recordToOpenAfter({ action: vm.action, row: vm.row, outcome })
	return openRecord !== '' ? { openRecord } : undefined
}

/**
 * The sentence once the action ran: the target's own, else the
 * contribution's success text, else ours.
 *
 * @param {object} step The confirm step.
 * @param {{messageKey: string, message?: string}} outcome The row action's outcome.
 * @return {string} The sentence.
 */
function doneMessage(step, outcome) {
	return (
		outcome.message
		|| (outcome.messageKey === 'Done.' ? step.action.successText : '')
		|| step.translate(outcome.messageKey)
	)
}

/**
 * The browser navigation, kept apart so a caller or test can pass its own.
 *
 * @param {string} url An absolute https URL, already checked by redirectTarget.
 */
function goTo(url) {
	window.location.assign(url)
}

/**
 * The confirm step of an endpoint row action (the Vue port of
 * RowActionConfirm.jsx). The resident reads what they are about to do and the
 * row's notice before anything is sent. On confirm the row-scoped forward
 * runs, and the browser follows a checked redirect or the answer shows in one
 * line, with any link the action answered.
 *
 * @spec openspec/specs/site-portal-parity/spec.md#requirement-an-endpoint-row-action-must-confirm-before-it-runs-req-srp-026
 */
export default {
	name: 'RowActionConfirm',

	components: { ActionFields, SensitiveReveal },

	props: {
		/** The resolved endpoint row action. */
		action: { type: Object, required: true },
		/** The collection the row belongs to. */
		collection: { type: Object, required: true },
		/** The row. */
		row: { type: Object, required: true },
		/** The portal api (`forwardRowAction`). */
		api: { type: Object, required: true },
		/** The translator `t(key, vars)`. */
		t: { type: Function, default: null },
		/** Where a checked redirect goes; the browser by default. */
		navigate: { type: Function, default: goTo },
	},

	emits: ['done', 'close'],

	data() {
		const options = staticOptions(this.action)
		return {
			fieldOptions: options,
			fieldValues: withSingleOptions(this.action, {}, options),
			busy: false,
			message: '',
			link: '',
			values: {},
			errors: {},
			files: [],
			fileError: '',
			revealed: null,
		}
	},

	computed: {
		translate() {
			return translatorOr(this.t)
		},

		label() {
			return this.action.label || this.action.id
		},

		revealSeconds() {
			return revealSeconds(this.action)
		},

		notice() {
			return rowNotice(this.collection, this.row)
		},

		/**
		 * @return {object} The action narrowed to the fields this dialog asks:
		 *                  its declared `fields` without file fields (a row
		 *                  action carries files through `files`), without
		 *                  hidden ones and without the fields the row and the
		 *                  signed-in resident fill in (`rowField`,
		 *                  `subjectField`): nobody types the row's own id.
		 * @spec openspec/changes/archive/2026-11-24-case-actions-row-inputs-and-conditions/specs/portal-row-action-inputs/spec.md#requirement-a-row-action-collects-the-fields-it-declares-req-rai-001
		 */
		fieldAction() {
			const files = fileFields(this.action)
			return {
				...this.action,
				fields: formFields(this.action).filter(
					(field) =>
						!files.includes(field)
						&& field !== this.action.rowField
						&& field !== this.action.subjectField
						&& fieldConfig(this.action, field).visible !== false,
				),
			}
		},

		/**
		 * @return {string[]} The declared fields on screen: none once the action has run.
		 * @spec openspec/changes/archive/2026-11-24-case-actions-row-inputs-and-conditions/specs/portal-row-action-inputs/spec.md#requirement-a-row-action-collects-the-fields-it-declares-req-rai-001
		 */
		shownFields() {
			return this.message === '' && this.revealed === null
				? this.fieldAction.fields
				: []
		},

		/**
		 * @return {Array<object>} The inputs the row declares for this action.
		 * @spec openspec/changes/archive/2026-11-24-case-actions-row-inputs-and-conditions/specs/portal-row-action-inputs/spec.md#requirement-a-row-action-collects-the-inputs-its-row-declares-req-rai-002
		 */
		inputs() {
			return rowInputsOf(this.action, this.row)
		},

		/**
		 * @return {Array<object>} The inputs on screen: none once the action has run.
		 * @spec openspec/changes/archive/2026-11-24-case-actions-row-inputs-and-conditions/specs/portal-row-action-inputs/spec.md#requirement-a-row-action-collects-the-inputs-its-row-declares-req-rai-002
		 */
		shownInputs() {
			return this.message === '' && this.revealed === null ? this.inputs : []
		},

		/**
		 * @return {object|null} The action's `files` declaration while the dialog asks, else null.
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-an-endpoint-row-action-may-carry-the-files-the-resident-adds-req-raf-001
		 */
		fileSlot() {
			const files = this.action.files
			return this.message === ''
				&& this.revealed === null
				&& files
				&& files.field
				? files
				: null
		},

		/**
		 * @return {string} The hint id, and the error id when there is an error.
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-an-endpoint-row-action-may-carry-the-files-the-resident-adds-req-raf-001
		 */
		fileHintIds() {
			const hint = `rowaction-files-hint-${this.action.id}`
			return this.fileError
				? `${hint} rowaction-files-error-${this.action.id}`
				: hint
		},
	},

	mounted() {
		if (this.$refs.heading) {
			this.$refs.heading.focus()
		}
	},

	methods: {
		/**
		 * Run the forward and handle its answer.
		 *
		 * @return {Promise<void>}
		 *
		 * @spec openspec/specs/site-portal-parity/spec.md#requirement-an-endpoint-row-action-must-confirm-before-it-runs-req-srp-026
		 */
		async confirm() {
			if (this.fileSlot && this.checkFiles() === false) {
				return
			}
			// A required declared field left empty is said under it, and
			// nothing is sent (REQ-RAI-001).
			const missing = fieldErrors(
				this.fieldAction,
				this.fieldValues,
				{},
				this.t,
			)
			if (Object.keys(missing).length > 0) {
				this.errors = missing
				return
			}
			this.busy = true
			this.errors = {}
			const outcome = await runRowAction(this.api, rowRequest(this))
			if (outcome.redirect) {
				this.navigate(outcome.redirect)
				return
			}
			this.busy = false
			// A refusal that names inputs shows under each and keeps the dialog
			// open (REQ-RAI-003).
			if (outcome.errors) {
				this.errors = this.said(outcome.errors)
				return
			}
			// A value shown once stays in the reveal block only (keepiq portal-handover).
			if (outcome.revealed) {
				this.revealed = revealState(outcome)
				this.$emit('done')
				return
			}
			this.message = doneMessage(this, outcome)
			this.link = outcome.link || ''
			this.$emit('done', donePayload(this, outcome))
		},

		/**
		 * Keep the files the resident chose.
		 *
		 * @param {Event} event The change event of the file input.
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-an-endpoint-row-action-may-carry-the-files-the-resident-adds-req-raf-001
		 */
		pickFiles(event) {
			this.files = Array.from(event?.target?.files || [])
			this.fileError = ''
		},

		/**
		 * Check the number and size of the chosen files before anything is sent.
		 *
		 * @return {boolean} True when the files may go.
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-an-endpoint-row-action-may-carry-the-files-the-resident-adds-req-raf-001
		 */
		checkFiles() {
			const { max, maxBytes } = this.fileSlot
			if (this.files.length > max) {
				this.fileError = this.translate('Add no more than {max} files.', {
					max,
				})
				return false
			}
			if (this.files.some((file) => file.size > maxBytes)) {
				this.fileError = this.translate('A file is larger than {size} MB.', {
					size: Math.floor(maxBytes / 1048576),
				})
				return false
			}
			this.fileError = ''
			return true
		},

		/**
		 * Keep one typed value of a declared field.
		 *
		 * @param {string} field The field.
		 * @param {string} value The value.
		 * @spec openspec/changes/archive/2026-11-24-case-actions-row-inputs-and-conditions/specs/portal-row-action-inputs/spec.md#requirement-a-row-action-collects-the-fields-it-declares-req-rai-001
		 */
		setField(field, value) {
			this.fieldValues = { ...this.fieldValues, [field]: value }
		},

		/**
		 * The declared fields the resident filled in, each in the type its
		 * field declares; a field left empty is absent, never sent as ''.
		 *
		 * @return {object} Field to value.
		 * @spec openspec/changes/archive/2026-11-24-case-actions-row-inputs-and-conditions/specs/portal-row-action-inputs/spec.md#requirement-a-row-action-collects-the-fields-it-declares-req-rai-001
		 */
		fieldAnswers() {
			const body = formBody(
				this.fieldAction,
				this.fieldValues,
				this.fieldOptions,
			)
			return Object.fromEntries(
				Object.entries(body).filter(
					([, value]) =>
						!(typeof value === 'string' && value.trim() === ''),
				),
			)
		},

		/**
		 * What the resident filled in: the declared fields, and what they
		 * typed into the row's inputs under the body key the action declares.
		 *
		 * @return {object} `{}` for an action without fields or row inputs.
		 * @spec openspec/changes/archive/2026-11-24-case-actions-row-inputs-and-conditions/specs/portal-row-action-inputs/spec.md#requirement-a-row-action-collects-the-inputs-its-row-declares-req-rai-002
		 */
		answers() {
			return { ...this.fieldAnswers(), ...this.rowInputAnswers() }
		},

		/**
		 * What the resident typed into the row's inputs, under the body key
		 * the action declares.
		 *
		 * @return {object} `{}` for an action without row inputs.
		 * @spec openspec/changes/archive/2026-11-24-case-actions-row-inputs-and-conditions/specs/portal-row-action-inputs/spec.md#requirement-a-row-action-collects-the-inputs-its-row-declares-req-rai-002
		 */
		rowInputAnswers() {
			const into = this.action.rowInputs?.into
			if (!into || this.inputs.length === 0) {
				return {}
			}
			const typed = {}
			for (const input of this.inputs) {
				const value = String(this.values[input.name] ?? '').trim()
				if (value !== '') {
					typed[input.name] = value
				}
			}
			return { [into]: typed }
		},

		/**
		 * The target's messages by input; the server's own `required` reads as
		 * a sentence.
		 *
		 * @param {object} errors Input name to message.
		 * @return {object} Input name to sentence.
		 * @spec openspec/changes/archive/2026-11-24-case-actions-row-inputs-and-conditions/specs/portal-row-action-inputs/spec.md#requirement-the-resident-sees-what-happened-req-rai-003
		 */
		said(errors) {
			const out = {}
			for (const [name, text] of Object.entries(errors)) {
				out[name] =
					text === 'required'
						? this.translate('This field is required.')
						: text
			}
			return out
		},

		copyLink() {
			if (typeof navigator !== 'undefined' && navigator.clipboard) {
				navigator.clipboard.writeText(this.link)
			}
		},
	},
}
</script>

<style scoped src="./rowActionDialog.css"></style>

<style scoped>
.pq-rowaction__status:empty {
	display: none;
}

.pq-rowaction__link {
	display: flex;
	flex-wrap: wrap;
	align-items: center;
	gap: var(--utrecht-space-inline-sm, 0.5rem);
}
</style>
