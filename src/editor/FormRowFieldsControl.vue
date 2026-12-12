<!--
  SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  SPDX-License-Identifier: EUPL-1.2
-->

<!--
  FormRowFieldsControl: the `form` widget's field list inside the shared
  configuration dialog (pages-on-shared-widget-gallery task 3).

  It is the inspector's field list, moved: a widget bound to a `form` row
  (`formId`) lists and edits that row's fields through the editor's
  `formRows` client, because the anonymous submit accepts only the row's
  field ids; an unbound widget keeps the list in its own props. A bound row
  is written the moment a field changes, as it was in the inspector, and the
  list is handed to the dialog only once OpenRegister stored it.

  "Veld toevoegen" opens a field type choice in the dialog itself: the
  palette sits behind the dialog, so it cannot be the place to choose.

  @spec openspec/changes/archive/2026-11-30-site-nlds-widget-palette/specs/portal-page-designer/spec.md#requirement-form-fields-must-be-added-inside-a-form-widget-req-snw-003
-->
<template>
	<div class="form-row-fields" data-testid="form-row-fields">
		<NcNoteCard
			v-if="formRowNotice"
			type="warning"
			data-testid="designer-form-row-notice">
			{{ formRowNotice }}
		</NcNoteCard>
		<FormFieldList
			:id="id"
			:idPrefix="idPrefix"
			:fields="formFieldsShown"
			:readonly="!formRowWritable"
			@update:fields="writeFormFields"
			@add="openFieldChoice" />
		<div
			v-if="addingInto !== null"
			class="form-row-fields__choice"
			data-testid="form-row-fields-choice">
			<label :for="`${idPrefix}-field-type`">{{
				t('portaliq', 'Field type')
			}}</label>
			<select
				:id="`${idPrefix}-field-type`"
				v-model="chosenType"
				class="form-row-fields__select"
				data-testid="form-row-fields-type">
				<option
					v-for="entry in fieldTypes"
					:key="entry.type"
					:value="entry.type">
					{{ entry.label }}
				</option>
			</select>
			<NcButton
				variant="secondary"
				:disabled="!formRowWritable"
				data-testid="form-row-fields-add"
				@click="addFormField(chosenType)">
				{{ t('portaliq', 'Add field') }}
			</NcButton>
		</div>
	</div>
</template>

<script>
import { translate } from '@nextcloud/l10n'
import { NcButton, NcNoteCard } from '@nextcloud/vue'
import FormFieldList from './FormFieldList.vue'
import { addField, FORM_FIELD_TYPES } from '../lib/formFieldTypes.js'
import { formRowEditable } from './formRowFields.js'

export default {
	name: 'FormRowFieldsControl',

	components: { FormFieldList, NcButton, NcNoteCard },

	props: {
		/** The control's id, for the dialog's label. */
		id: { type: String, default: '' },
		/** Prefix for the field controls' ids. */
		idPrefix: { type: String, default: 'form-row-fields' },
		/** The widget's own `fields` prop. */
		fields: { type: [Array, Object, String], default: () => [] },
		/** The id of the `form` row the widget is bound to, '' when unbound. */
		formId: { type: String, default: '' },
		/** The editor's client for a bound row (`createFormRowFields()`), or null. */
		formRows: { type: Object, default: null },
		/** A field type to add once the list is read, '' for none. */
		pendingType: { type: String, default: '' },
	},

	emits: ['update:fields', 'pendingDone'],

	data() {
		return {
			/**
			 * The bound row's state from `formRows`, or null while the widget
			 * is unbound or there is no client.
			 *
			 * @type {object|null}
			 */
			formRow: null,
			// The group the next field goes into: null while no choice is open.
			addingInto: null,
			chosenType: FORM_FIELD_TYPES[0].type,
			fieldTypes: FORM_FIELD_TYPES,
		}
	},

	computed: {
		/**
		 * @return {string} The bound row's id when a client can reach it, else ''.
		 */
		boundForm() {
			return this.formRows ? this.formId : ''
		},

		/**
		 * @return {Array<object>|object|string} The bound row's fields, else the widget's own.
		 */
		formFieldsShown() {
			return this.formRow ? this.formRow.fields : this.fields || []
		},

		/**
		 * @return {boolean} Whether the field list may be edited now.
		 */
		formRowWritable() {
			return formRowEditable(this.formRow)
		},

		/**
		 * @return {string} Why the bound row's fields cannot be edited, or ''.
		 */
		formRowNotice() {
			const notices = {
				loading: this.t('portaliq', 'Reading the fields of this form…'),
				forbidden: this.t(
					'portaliq',
					'Only someone who may change this form can change its fields. What an anonymous visitor may send is set on the form, not on the page.',
				),

				conflict: this.t(
					'portaliq',
					'Someone else changed this form in the meantime. Select the form again to read its latest fields.',
				),

				missing: this.t(
					'portaliq',
					'The form this widget is bound to no longer exists.',
				),

				failed: this.t(
					'portaliq',
					'The fields of this form could not be read or saved.',
				),
			}
			return this.formRow ? notices[this.formRow.state] || '' : ''
		},
	},

	watch: {
		boundForm: {
			immediate: true,
			/**
			 * Read the row the widget is bound to.
			 *
			 * @param {string} formId The bound row's id, or ''.
			 * @return {Promise<void>} Resolves when read.
			 */
			async handler(formId) {
				await this.readFormRow(formId)
				this.addPending()
			},
		},
	},

	methods: {
		/**
		 * Translate, locally: the portal edit mode mounts this on the public site.
		 *
		 * @param {string} app The app id.
		 * @param {string} text The source text.
		 * @param {object} [vars] The placeholders.
		 * @return {string} The translation.
		 */
		t(app, text, vars) {
			return translate(app, text, vars)
		},

		/**
		 * Add the field type the palette asked for, once.
		 *
		 * @return {void}
		 */
		addPending() {
			if (this.pendingType === '') {
				return
			}
			const type = this.pendingType
			this.$emit('pendingDone')
			this.addFormField(type)
		},

		/**
		 * Open the field type choice for the group INTO, or for the form itself.
		 *
		 * @param {string} into The group's name, or ''.
		 * @return {void}
		 */
		openFieldChoice(into) {
			this.addingInto = typeof into === 'string' ? into : ''
		},

		/**
		 * Add a field of TYPE at the end of the open group, or of the form.
		 *
		 * @param {string} type The field type.
		 * @return {void}
		 */
		addFormField(type) {
			this.writeFormFields(
				addField(this.formFieldsShown, type, this.addingInto || ''),
			)
			this.addingInto = null
		},

		/**
		 * Read the bound row, or forget it for an unbound widget. A read that
		 * comes back after the binding moved on is dropped.
		 *
		 * @param {string} formId The bound row's id, or ''.
		 * @return {Promise<void>} Resolves when read.
		 */
		async readFormRow(formId) {
			if (!formId) {
				this.formRow = null
				return
			}
			this.formRow = {
				state: 'loading',
				formId,
				row: null,
				version: '',
				fields: [],
			}
			const next = await this.formRows.load(formId)
			if (this.boundForm === formId) {
				this.formRow = next
			}
		},

		/**
		 * Store a new field list. A bound widget writes its form row first and
		 * hands the list on only when OpenRegister stored it, so the page never
		 * shows a field the submit refuses. An unbound widget hands it on at once.
		 *
		 * @param {Array<object>} list The new field list.
		 * @return {Promise<void>} Resolves when stored or refused.
		 */
		async writeFormFields(list) {
			if (!this.formRow) {
				this.$emit('update:fields', list)
				return
			}
			if (!this.formRowWritable) {
				return
			}
			const formId = this.formRow.formId
			const next = await this.formRows.save(this.formRow, list)
			if (this.boundForm !== formId) {
				return
			}
			this.formRow = next
			if (next.state === 'ready') {
				this.$emit('update:fields', next.fields)
			}
		},
	},
}
</script>

<style scoped>
.form-row-fields {
	display: flex;
	flex-direction: column;
	gap: 8px;
}

.form-row-fields__choice {
	display: flex;
	flex-wrap: wrap;
	align-items: center;
	gap: 8px;
}

.form-row-fields__select {
	min-width: 200px;
}
</style>
