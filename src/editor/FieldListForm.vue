<!--
  SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  SPDX-License-Identifier: EUPL-1.2
-->
<template>
	<div class="field-list-form" data-testid="field-list-form">
		<p v-if="fields.length === 0" class="field-list-form__empty">
			{{ t('portaliq', 'This widget has nothing to set.') }}
		</p>
		<div
			v-for="field in fields"
			:key="field.name"
			class="field-list-form__field"
			:data-control="controlOf(field)">
			<!--
				A form's fields are a list an editor builds, not JSON to type
				(REQ-SNW-003): the inspector's field list, moved into the dialog.
			-->
			<template v-if="isFormFieldList(field)">
				<label :for="idOf(field)">{{ labelOf(field) }}</label>
				<FormRowFieldsControl
					:id="idOf(field)"
					:idPrefix="idOf(field)"
					:fields="content[field.name] || []"
					:formId="boundFormId(content)"
					:formRows="context ? context.formRows : null"
					:pendingType="context ? context.pendingFieldType : ''"
					@pendingDone="context && context.takePendingField()"
					@update:fields="setValue(field.name, $event)" />
			</template>
			<template v-else-if="controlOf(field) === 'checkbox'">
				<input
					:id="idOf(field)"
					type="checkbox"
					:data-testid="`field-list-form-${field.name}`"
					:checked="toControlValue(field, content[field.name])"
					@change="onInput(field, $event.target.checked)" />
				<label :for="idOf(field)">{{ labelOf(field) }}</label>
			</template>
			<template v-else>
				<label :id="`${idOf(field)}-label`" :for="idOf(field)">
					{{ labelOf(field) }}
					<span v-if="field.required" class="field-list-form__required">
						{{ t('portaliq', '(required)') }}
					</span>
				</label>
				<!-- The choices an app declares for a block that reads its public index. -->
				<PublicSourcePicker
					v-if="field.picker && kindsShown.length > 0"
					:picker="field.picker"
					:widgetKey="widgetKey"
					:blockProps="content"
					:kinds="kindsShown"
					@set="(name, value) => setValue(name, value)" />
				<select
					v-if="controlOf(field) === 'select'"
					:id="idOf(field)"
					class="field-list-form__input"
					:data-testid="`field-list-form-${field.name}`"
					:value="selectValue(field, content)"
					@change="onSelect(field, $event.target.value)">
					<option value="">
						{{ t('portaliq', 'Choose') }}
					</option>
					<option
						v-for="option in selectOptions(field, choicesShown)"
						:key="option.value"
						:value="option.value">
						{{ option.label }}
					</option>
				</select>
				<MarkdownField
					v-else-if="controlOf(field) === 'markdown'"
					:id="idOf(field)"
					:modelValue="toControlValue(field, content[field.name])"
					@update:modelValue="onInput(field, $event)" />
				<textarea
					v-else-if="
						controlOf(field) === 'textarea'
						|| controlOf(field) === 'json'
					"
					:id="idOf(field)"
					class="field-list-form__input"
					:rows="controlOf(field) === 'json' ? 6 : 4"
					:data-testid="`field-list-form-${field.name}`"
					:value="toControlValue(field, content[field.name])"
					@input="onInput(field, $event.target.value)" />
				<input
					v-else
					:id="idOf(field)"
					class="field-list-form__input"
					:type="controlOf(field) === 'number' ? 'number' : 'text'"
					:required="Boolean(field.required)"
					:data-testid="`field-list-form-${field.name}`"
					:value="toControlValue(field, content[field.name])"
					@input="onInput(field, $event.target.value)" />
			</template>
			<p v-if="errors[field.name]" class="field-list-form__error" role="alert">
				{{ errors[field.name] }}
			</p>
		</div>
	</div>
</template>

<script>
import { translate } from '@nextcloud/l10n'
import FormRowFieldsControl from './FormRowFieldsControl.vue'
import MarkdownField from './MarkdownField.vue'
import PublicSourcePicker from './PublicSourcePicker.vue'
import {
	controlOf,
	formLacksDestination,
	fromControlValue,
	missingRequired,
	selectOptions,
	selectValue,
	selectWrites,
	storedContent,
	toControlValue,
} from './fieldListForm.js'
import { boundFormId } from './formRowFields.js'
import { choicesFrom, kindsFrom, WIDGET_FORM_CONTEXT } from './widgetFormContext.js'

/**
 * A registry form built from a widget meta's `fields`
 * (pages-on-shared-widget-gallery REQ-PGW-001, design D2).
 *
 * It takes the placement `CnAddWidgetModal` hands every registry form
 * (`editingWidget`, `{type, content}`, or `null` when adding), emits
 * `update:content` with the whole content on every change, and offers
 * `validate()`, which answers the problems as sentences, empty when there
 * are none. `registerPortalWidgets.js` binds one per widget to its fields.
 */
export default {
	name: 'FieldListForm',

	components: { FormRowFieldsControl, MarkdownField, PublicSourcePicker },

	inject: {
		/**
		 * What the page editor hands the forms in its dialog (choices, kinds,
		 * the form row client); null outside the editor.
		 */
		context: { from: WIDGET_FORM_CONTEXT, default: null },
	},

	props: {
		/** The placement being edited, `{type, content}`, or `null` when adding. */
		editingWidget: { type: Object, default: null },
		/** The meta's fields: `{name, kind, label, required?, picker?}`. */
		fields: { type: Array, default: () => [] },
		/** The widget key, for the public source picker. */
		widgetKey: { type: String, default: '' },
		/** The public kinds the apps declare, for fields with a picker. */
		kinds: { type: Array, default: () => [] },
		/** What the host loaded for select fields: `{blocks, recordLists, reportCaseTypes}`. */
		choices: { type: Object, default: () => ({}) },
		/** The content a new widget starts with, when adding. */
		defaults: { type: Object, default: () => ({}) },
	},

	emits: ['update:content'],

	data() {
		const start = this.editingWidget?.content || this.defaults || {}
		return {
			content: { ...start },
			errors: {},
		}
	},

	computed: {
		/** @return {object} The select choices: the form's own, else the editor's. */
		choicesShown() {
			return choicesFrom(this.choices, this.context)
		},

		/** @return {Array<object>} The public kinds: the form's own, else the editor's. */
		kindsShown() {
			return kindsFrom(this.kinds, this.context)
		},
	},

	methods: {
		boundFormId,
		controlOf,
		selectOptions,
		selectValue,
		toControlValue,

		/**
		 * Translate, locally: the portal edit mode mounts this form on the
		 * public site too, where the admin app's global mixin is absent.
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
		 * @param {object} field The meta field.
		 * @return {boolean} True for the `fields` list of a `form` widget.
		 */
		isFormFieldList(field) {
			return this.widgetKey === 'form' && field.name === 'fields'
		},

		/**
		 * @param {object} field The meta field.
		 * @return {string} The control's id.
		 */
		idOf(field) {
			return `field-list-form-${this.widgetKey || 'widget'}-${field.name}`
		},

		/**
		 * The field's label in the editor's language. A label a widget's
		 * meta already wrote in Dutch has no key and comes back unchanged.
		 *
		 * @param {object} field The meta field.
		 * @return {string} The label.
		 * @spec openspec/specs/portal-in-place-editing/spec.md#requirement-the-portal-editor-speaks-the-editors-nextcloud-language
		 */
		labelOf(field) {
			return this.t('portaliq', String(field.label || field.name))
		},

		/**
		 * Store a typed value, or say why it cannot be stored.
		 *
		 * @param {object} field The meta field.
		 * @param {string|boolean} raw What the control holds.
		 * @return {void}
		 */
		onInput(field, raw) {
			const result = fromControlValue(field, raw)
			if ('error' in result) {
				this.errors = {
					...this.errors,
					[field.name]:
						result.error === 'not-json'
							? this.t(
									'portaliq',
									'That value is not valid JSON, so it was not applied.',
								)
							: this.t('portaliq', 'Type a number.'),
				}
				return
			}

			const { [field.name]: _dropped, ...rest } = this.errors
			this.errors = rest
			this.setValue(field.name, result.value)
		},

		/**
		 * Store a chosen option, with the props that belong to it.
		 *
		 * @param {object} field The meta field.
		 * @param {string} value The chosen option's value.
		 * @return {void}
		 */
		onSelect(field, value) {
			this.content = storedContent({
				...this.content,
				...selectWrites(field, this.choicesShown, value),
			})
			this.$emit('update:content', { ...this.content })
		},

		/**
		 * @param {string} name The prop to set.
		 * @param {unknown} value Its value; undefined leaves it out.
		 * @return {void}
		 */
		setValue(name, value) {
			this.content = storedContent({ ...this.content, [name]: value })
			this.$emit('update:content', { ...this.content })
		},

		/**
		 * The problems that keep the dialog from saving.
		 *
		 * @return {Array<string>} One sentence per problem, empty when there is none.
		 */
		validate() {
			const problems = Object.values(this.errors)
			for (const name of missingRequired(this.fields, this.content)) {
				const field = this.fields.find((entry) => entry.name === name)
				problems.push(
					this.t('portaliq', 'Fill in {field}.', {
						field: this.labelOf(field),
					}),
				)
			}

			if (formLacksDestination(this.widgetKey, this.content)) {
				problems.push(
					this.t(
						'portaliq',
						'Add a field, or enter the id of the form to send to.',
					),
				)
			}

			return problems
		},
	},
}
</script>

<style scoped>
.field-list-form {
	display: flex;
	flex-direction: column;
	gap: 12px;
}

.field-list-form__field {
	display: flex;
	flex-direction: column;
	gap: 4px;
}

.field-list-form__field[data-control='checkbox'] {
	flex-direction: row;
	align-items: center;
	gap: 8px;
}

.field-list-form__input {
	width: 100%;
}

.field-list-form__required {
	color: var(--color-text-maxcontrast);
	font-weight: normal;
}

.field-list-form__error {
	margin: 0;
	color: var(--color-error-text);
}

.field-list-form__empty {
	margin: 0;
	color: var(--color-text-maxcontrast);
}
</style>
