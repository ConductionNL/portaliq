<!-- SPDX-License-Identifier: EUPL-1.2 -->
<!-- Copyright (C) 2026 Conduction B.V. -->

<!--
  PageGridEditor: the canvas and the inspector of the page editor.

  The ONE editing surface the admin designer and the portal edit mode mount.
  It renders an editor controller (createPageEditor() in ./pageEditor.js) and
  calls its actions; it holds no grid state of its own, so a host cannot drift
  from the other host by keeping a copy.

  THE GRID IS THE FLEET'S GRID. `CnDashboardGrid` carries the drag and resize
  engine, the collision handling and the keyboard repositioning every dashboard
  uses, and its item shape is the manifest-v2 widget entry a page stores.

  A MARKDOWN PAGE IS NOT A GRID. It is shown as markdown, with no grid actions,
  so nothing here can turn it into a grid page by accident (REQ-PIE-001).

  @spec openspec/specs/portal-page-designer/spec.md#requirement-the-admin-designer-and-the-portal-edit-mode-must-share-one-editor-core-req-pie-002
-->
<template>
	<div class="page-grid-editor">
		<!--
			A REPORTING PAGE IS NOT COUNTED. A visitor row on it records that
			somebody opened the form, so a page with a report widget belongs in
			the portal's `traffic.excludedPaths` before it is published.
		-->
		<NcNoteCard
			v-if="reportCounted"
			type="warning"
			data-testid="editor-report-counted">
			{{
				t(
					'portaliq',
					'This page is not excluded from visitor statistics. Add it before you publish.',
				)
			}}
		</NcNoteCard>
		<div
			v-if="state.kind === 'markdown'"
			class="page-grid-editor__markdown"
			data-testid="editor-markdown">
			<NcNoteCard type="info">
				{{
					t(
						'portaliq',
						'This is a markdown page. The layout editor places widgets, so it shows the markdown as it is and keeps it when you save or publish. Change the text in the page details.',
					)
				}}
			</NcNoteCard>
			<pre
				class="page-grid-editor__source"
				data-testid="editor-markdown-source"
				>{{ state.markdown }}</pre>
		</div>

		<div v-else class="page-grid-editor__panes">
			<!--
				THE PALETTE SITS IN THIS ROW, beside the canvas, which is why
				the editor mounts it and no host does. A palette that covers the
				grid cannot be dragged onto it: see WidgetPalettePanel.vue for
				what the modal version cost. A host that mounts it itself can
				put it back over the page, and both hosts did.

				The host still owns whether it is open, through
				`v-model:paletteOpen`, because the host owns the button and has
				to say so with `aria-expanded`. This component holds no state of
				its own.
			-->
			<WidgetPalettePanel
				:open="paletteOpen"
				:publicOnly="publicOnly"
				:formSelected="formSelected"
				@update:open="$emit('update:paletteOpen', $event)"
				@choose="editor.addWidget"
				@chooseField="addFormField" />

			<!--
				A DROP TARGET AROUND THE GRID, not on each cell: the fleet's
				grid owns what is inside it, and an empty page has no cell to
				drop on at all. The cell comes from the pointer against the
				canvas rectangle (`cellFromDrop`), so a drop near the right
				edge places in the last columns and a drop on an empty canvas
				places in the first (site-nlds-widget-palette REQ-SNW-002).
			-->
			<section
				class="page-grid-editor__canvas"
				:class="{ 'page-grid-editor__canvas--dropping': dropping }"
				data-testid="designer-canvas"
				@dragover="onDragOver"
				@dragleave="onDragLeave"
				@drop="onDrop">
				<CnDashboardGrid
					v-if="state.widgets.length"
					:layout="state.widgets"
					:editable="true"
					:columns="12"
					:itemLabel="itemLabel"
					@layoutChange="editor.applyLayout"
					@itemActivate="onActivate">
					<template #widget="{ item }">
						<!--
							A POINTER AFFORDANCE OVER AN ALREADY KEYBOARD-OPERABLE
							CONTROL. The grid item around this cell is the tab stop:
							`CnDashboardGrid` makes it focusable, moves it with the
							arrow keys and emits `item-activate` on Enter or Space,
							which selects it here. So this element is tabindex -1:
							a second tab stop per widget would double the stops.
						-->
						<div
							class="page-grid-editor__cell"
							:class="{
								'page-grid-editor__cell--selected':
									item.id === state.selectedId,
								'page-grid-editor__cell--warned': !isPublic(
									item.widgetKey,
								),
							}"
							role="button"
							tabindex="-1"
							:aria-pressed="item.id === state.selectedId"
							:aria-label="
								t('portaliq', 'Select the {key} widget', {
									key: labelOf(item.widgetKey),
								})
							"
							:data-testid="`designer-widget-${item.id}`"
							:data-widget-key="item.widgetKey"
							@click="editor.select(item.id)"
							@keydown.enter.prevent="editor.select(item.id)"
							@keydown.space.prevent="editor.select(item.id)">
							<header class="page-grid-editor__cell-bar">
								<span class="page-grid-editor__cell-name">
									<span class="page-grid-editor__cell-key">{{
										labelOf(item.widgetKey)
									}}</span>
									<span
										v-if="widthLineOf(item)"
										class="page-grid-editor__cell-width"
										:data-testid="`designer-width-${item.id}`"
										>{{ widthLineOf(item) }}</span
									>
								</span>
								<NcButton
									variant="tertiary"
									:aria-label="t('portaliq', 'Remove this widget')"
									:data-testid="`designer-remove-${item.id}`"
									@click.stop="editor.removeWidget(item.id)">
									✕
								</NcButton>
							</header>

							<!--
								Previewed with the SAME resolution the public renderer
								uses, so a placeholder here means a placeholder there.
							-->
							<div class="page-grid-editor__cell-body">
								<component
									:is="previewFor(item.widgetKey)"
									v-if="previewFor(item.widgetKey)"
									v-bind="previewProps(item)" />
								<p
									v-else
									class="page-grid-editor__placeholder"
									:data-testid="`designer-placeholder-${item.id}`">
									{{
										t(
											'portaliq',
											'This widget is not shown on a public page.',
										)
									}}
								</p>
							</div>
						</div>
					</template>
				</CnDashboardGrid>

				<p
					v-else
					class="page-grid-editor__hint"
					data-testid="designer-empty">
					{{
						t(
							'portaliq',
							'This page has no widgets yet. Add one to start.',
						)
					}}
				</p>
			</section>

			<aside
				class="page-grid-editor__inspector"
				data-testid="designer-inspector">
				<h3>{{ t('portaliq', 'Widget') }}</h3>
				<p v-if="!selected" class="page-grid-editor__hint">
					{{
						t(
							'portaliq',
							'Select a widget on the page to edit its content.',
						)
					}}
				</p>

				<template v-else>
					<p class="page-grid-editor__hint">
						{{ labelOf(selected.widgetKey) }}
					</p>

					<!-- The shared form, as every dashboard configures this widget. -->
					<component
						:is="sharedForm"
						v-if="mode === 'form'"
						:key="selected.id"
						:editingWidget="formWidget"
						data-testid="designer-shared-form"
						@update:content="onFormContent" />

					<template v-else-if="mode === 'fields'">
						<div
							v-for="field in fields"
							:key="field.name"
							class="page-grid-editor__field">
							<!-- A text block's markdown gets the toolbar, so an editor needs no markdown. -->
							<MarkdownField
								v-if="field.kind === 'markdown'"
								:id="`field-${field.name}`"
								:modelValue="fieldValue(field)"
								@update:modelValue="onFieldInput(field, $event)" />
							<!--
								A form's fields are a list an editor builds, not JSON
								to type (REQ-SNW-003): each field with its own
								settings, added from the palette's Formulieren group.
							-->
							<template v-else-if="isFormFieldList(field)">
								<label :for="`field-${field.name}`">{{
									field.label
								}}</label>
								<NcNoteCard
									v-if="formRowNotice"
									type="warning"
									data-testid="designer-form-row-notice">
									{{ formRowNotice }}
								</NcNoteCard>
								<FormFieldList
									:id="`field-${field.name}`"
									:idPrefix="`field-${selected.id}`"
									:fields="formFieldsShown"
									:readonly="!formRowWritable"
									@update:fields="writeFormFields"
									@add="openFieldPalette" />
							</template>
							<label v-else :for="`field-${field.name}`">{{
								field.label
							}}</label>
							<!-- The choices an app declares for a block that reads its public index. -->
							<PublicSourcePicker
								v-if="field.picker && catalogueKinds.length > 0"
								:picker="field.picker"
								:widgetKey="selected.widgetKey"
								:blockProps="selected.props || {}"
								:kinds="catalogueKinds"
								@set="
									(name, value) => editor.setProp(name, value)
								" />
							<textarea
								v-if="
									!isFormFieldList(field)
									&& (field.kind === 'text'
										|| field.kind === 'json')
								"
								:id="`field-${field.name}`"
								class="page-grid-editor__input"
								rows="6"
								:data-testid="`designer-field-${field.name}`"
								:value="fieldValue(field)"
								@input="onFieldInput(field, $event.target.value)" />
							<select
								v-else-if="
									field.kind === 'block' && blocks.length > 0
								"
								:id="`field-${field.name}`"
								class="page-grid-editor__input"
								:data-testid="`designer-field-${field.name}`"
								:value="fieldValue(field)"
								@change="onFieldInput(field, $event.target.value)">
								<option value="">
									{{ t('portaliq', 'Choose a shared block') }}
								</option>
								<option
									v-for="block in blocks"
									:key="block.id"
									:value="block.id">
									{{ block.title }}
								</option>
							</select>
							<select
								v-else-if="
									field.kind === 'recordList'
									&& recordLists.length > 0
								"
								:id="`field-${field.name}`"
								class="page-grid-editor__input"
								:data-testid="`designer-field-${field.name}`"
								:value="recordListValue()"
								@change="onRecordListInput($event.target.value)">
								<option value="">
									{{ t('portaliq', 'Choose a list') }}
								</option>
								<option
									v-for="recordList in recordLists"
									:key="`${recordList.app}/${recordList.id}`"
									:value="`${recordList.app}/${recordList.id}`">
									{{ recordList.label }} ({{ recordList.app }})
								</option>
							</select>
							<select
								v-else-if="
									field.kind === 'reportCaseType'
									&& reportCaseTypes.length > 0
								"
								:id="`field-${field.name}`"
								class="page-grid-editor__input"
								:data-testid="`designer-field-${field.name}`"
								:value="selected.props.caseType || ''"
								@change="onReportCaseTypeInput($event.target.value)">
								<option value="">
									{{ t('portaliq', 'Choose a case type') }}
								</option>
								<option
									v-for="caseType in reportCaseTypes"
									:key="`${caseType.app}/${caseType.id}`"
									:value="caseType.id">
									{{ caseType.label }} ({{ caseType.app }})
								</option>
							</select>
							<input
								v-else-if="field.kind === 'boolean'"
								:id="`field-${field.name}`"
								type="checkbox"
								:data-testid="`designer-field-${field.name}`"
								:checked="Boolean(selected.props[field.name])"
								@change="
									editor.setProp(field.name, $event.target.checked)
								" />
							<input
								v-else-if="
									field.kind !== 'markdown'
									&& !isFormFieldList(field)
								"
								:id="`field-${field.name}`"
								class="page-grid-editor__input"
								:type="field.kind === 'number' ? 'number' : 'text'"
								:data-testid="`designer-field-${field.name}`"
								:value="fieldValue(field)"
								@input="onFieldInput(field, $event.target.value)" />
						</div>
					</template>

					<div v-else class="page-grid-editor__field">
						<label for="field-props-json">{{
							t('portaliq', 'Settings (JSON)')
						}}</label>
						<textarea
							id="field-props-json"
							class="page-grid-editor__input"
							rows="10"
							data-testid="designer-field-json"
							:value="propsJson"
							@change="onJsonInput($event.target.value)" />
					</div>

					<p v-if="jsonError" class="page-grid-editor__error" role="alert">
						{{ jsonError }}
					</p>
				</template>
			</aside>
		</div>
	</div>
</template>

<script>
import { CnDashboardGrid, dashboardWidgetRegistry } from '@conduction/nextcloud-vue'
import { translate } from '@nextcloud/l10n'
import { NcButton, NcNoteCard } from '@nextcloud/vue'
import FormFieldList from './FormFieldList.vue'
import MarkdownField from './MarkdownField.vue'
import PublicSourcePicker from './PublicSourcePicker.vue'
import WidgetPalettePanel from './WidgetPalettePanel.vue'
import { addField } from '../lib/formFieldTypes.js'
import {
	fieldsFor,
	isPublicWidget,
	previewComponentFor,
} from '../lib/pageWidgetCatalogue.js'
import { widgetLabel, widgetWidthLine } from '../lib/widgetLabels.js'
import { historyIntent } from './editHistory.js'
import { boundFormId, formRowEditable } from './formRowFields.js'
import { cellFromDrop } from './geometry.js'
import { PALETTE_DRAG_TYPE } from './paletteDrag.js'
import { recordListChoice } from './recordLists.js'
import { reportCaseTypeChoice } from './reportCaseTypes.js'
import { reportPageIsCounted } from './reportExclusion.js'
import {
	formWidgetFor,
	inspectorModeFor,
	propsFromFormContent,
	sharedFormFor,
} from './widgetForms.js'

// Every public portal widget in the shared registry, with its form (REQ-PGW-001).
import './registerPortalWidgets.js'

export default {
	name: 'PageGridEditor',

	components: {
		CnDashboardGrid,
		FormFieldList,
		MarkdownField,
		NcButton,
		NcNoteCard,
		PublicSourcePicker,
		WidgetPalettePanel,
	},

	props: {
		/** The controller from createPageEditor(). */
		editor: {
			type: Object,
			required: true,
		},

		/**
		 * Whether the widget palette is open.
		 *
		 * The host owns it, because the host owns the button that toggles it
		 * and has to say so with `aria-expanded`. The editor owns only WHERE
		 * the palette is drawn, which is the part that went wrong.
		 */
		paletteOpen: {
			type: Boolean,
			default: false,
		},

		/**
		 * Offer only widgets the public renderer mounts. The portal edit mode
		 * sets it: on the portal a widget that renders as an empty place is
		 * never what the editor meant to add.
		 */
		publicOnly: {
			type: Boolean,
			default: false,
		},

		/**
		 * Lists the published shared blocks an author can place:
		 * `() => Promise<Array<{id, title}>>`. Without it the shared block
		 * field is a text input for the block's id.
		 *
		 * @type {(() => Promise<Array<{id: string, title: string}>>)|null}
		 */
		loadBlocks: {
			type: Function,
			default: null,
		},

		/**
		 * Lists the public record lists the installed apps contribute:
		 * `() => Promise<Array<{app, id, label}>>`. Without it the list field
		 * is a text input for the list's id.
		 *
		 * @type {(() => Promise<Array<{app: string, id: string, label: string}>>)|null}
		 */
		loadRecordLists: {
			type: Function,
			default: null,
		},

		/**
		 * Lists the case types the installed apps take a report on:
		 * `() => Promise<Array<{app, id, label, register, schema}>>`. Without
		 * it a report block's case type is a text input for its id.
		 *
		 * @type {(() => Promise<Array<{app: string, id: string, label: string, register: string, schema: string}>>)|null}
		 */
		loadReportCaseTypes: {
			type: Function,
			default: null,
		},

		/**
		 * Lists the kinds the installed apps declare for their public index:
		 * `() => Promise<Array<{app, type, label, categories, filters, columns}>>`.
		 * Without it a block that reads one is configured in JSON only.
		 *
		 * @type {(() => Promise<Array<object>>)|null}
		 */
		loadCatalogueKinds: {
			type: Function,
			default: null,
		},

		/**
		 * The portal's `traffic.excludedPaths`, or null when the host could not
		 * read them. With a list, a report widget on a page outside it shows
		 * a warning; without one, nothing is said.
		 *
		 * @type {Array<string>|null}
		 */
		excludedPaths: {
			type: Array,
			default: null,
		},

		/**
		 * Reads and writes the field list of the `form` row a form widget is
		 * bound to: the client from `createFormRowFields()`. With it, a bound
		 * widget's inspector edits that row, because the anonymous submit
		 * accepts only the row's field ids (decision 24 Nov 2026, T11b
		 * option b). Without it, the list is the widget's own.
		 *
		 * @type {object|null}
		 */
		formRows: {
			type: Object,
			default: null,
		},
	},

	emits: ['update:paletteOpen'],

	data() {
		return {
			jsonError: '',

			/**
			 * The bound form row's state from `formRows`, or null while the
			 * selection is no bound form widget.
			 *
			 * @type {object|null}
			 */
			formRow: null,
			// The group the palette's next field goes into; '' for the form.
			formFieldInto: '',

			/**
			 * Whether a palette drag is over the canvas right now, so the drop
			 * target can say so. A drop target an author cannot see is a drop
			 * they have to guess at.
			 *
			 * @type {boolean}
			 */
			dropping: false,

			/**
			 * The shared blocks an author can place, as `{id, title}`; empty
			 * until read, and when the host cannot list them (the field is then
			 * a plain text input for the block's id).
			 *
			 * @type {Array<{id: string, title: string}>}
			 */
			blocks: [],

			/**
			 * The public record lists an author can place, as `{app, id, label}`;
			 * empty until read, and when the host cannot list them.
			 *
			 * @type {Array<{app: string, id: string, label: string}>}
			 */
			recordLists: [],
			reportCaseTypes: [],

			/**
			 * The kinds the apps declare for their public index; empty until
			 * read, and when the host cannot list them.
			 *
			 * @type {Array<object>}
			 */
			catalogueKinds: [],
		}
	},

	computed: {
		/**
		 * @return {object} The editor's reactive state.
		 *
		 * @spec openspec/specs/portal-page-designer/spec.md#requirement-the-admin-designer-and-the-portal-edit-mode-must-share-one-editor-core-req-pie-002
		 */
		state() {
			return this.editor.state
		},

		/**
		 * Whether a report widget sits on a page visitor statistics still count.
		 *
		 * @return {boolean} True when the warning shows.
		 *
		 * @spec openspec/changes/intake-report-pages/specs/report-pages/spec.md#requirement-report-pages-stay-out-of-visitor-statistics-req-irp-003
		 */
		reportCounted() {
			return (
				this.state.kind !== 'markdown'
				&& reportPageIsCounted(
					this.state.widgets,
					this.state.page?.route,
					this.excludedPaths,
				)
			)
		},

		/**
		 * Whether the selected widget is a `form`, the one place the palette's
		 * Formulieren group adds a field to (REQ-SNW-003).
		 *
		 * @return {boolean} True for a selected form.
		 *
		 * @spec openspec/changes/archive/2026-11-30-site-nlds-widget-palette/specs/portal-page-designer/spec.md#requirement-form-fields-must-be-added-inside-a-form-widget-req-snw-003
		 */
		formSelected() {
			return this.selected?.widgetKey === 'form'
		},

		/**
		 * @return {string} The id of the form row the selected form widget is
		 *   bound to, or '' when there is none or no client to reach it.
		 *
		 * @spec openspec/changes/archive/2026-11-30-site-nlds-widget-palette/specs/portal-page-designer/spec.md#requirement-form-fields-must-be-added-inside-a-form-widget-req-snw-003
		 */
		boundForm() {
			return this.formSelected && this.formRows
				? boundFormId(this.selected?.props)
				: ''
		},

		/**
		 * @return {Array<object>|object|string} The fields the inspector lists:
		 *   the bound row's, else the widget's own.
		 *
		 * @spec openspec/changes/archive/2026-11-30-site-nlds-widget-palette/specs/portal-page-designer/spec.md#requirement-form-fields-must-be-added-inside-a-form-widget-req-snw-003
		 */
		formFieldsShown() {
			return this.formRow
				? this.formRow.fields
				: this.selected?.props?.fields || []
		},

		/**
		 * @return {boolean} Whether the field list may be edited now.
		 *
		 * @spec openspec/changes/archive/2026-11-30-site-nlds-widget-palette/specs/portal-page-designer/spec.md#requirement-form-fields-must-be-added-inside-a-form-widget-req-snw-003
		 */
		formRowWritable() {
			return formRowEditable(this.formRow)
		},

		/**
		 * @return {string} Why the bound row's fields cannot be edited, or ''.
		 *
		 * @spec openspec/changes/archive/2026-11-30-site-nlds-widget-palette/specs/portal-page-designer/spec.md#requirement-form-fields-must-be-added-inside-a-form-widget-req-snw-003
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

		/**
		 * @return {object|null} The selected placement.
		 *
		 * @spec openspec/specs/portal-page-designer/spec.md#requirement-the-admin-designer-and-the-portal-edit-mode-must-share-one-editor-core-req-pie-002
		 */
		selected() {
			return (
				this.state.widgets.find((w) => w.id === this.state.selectedId)
				|| null
			)
		},

		/**
		 * @return {Array<object>} The fields read from the selected widget's props.
		 *
		 * @spec openspec/specs/portal-page-designer/spec.md#requirement-the-admin-designer-and-the-portal-edit-mode-must-share-one-editor-core-req-pie-002
		 */
		fields() {
			return this.selected ? fieldsFor(this.selected.widgetKey) : []
		},

		/**
		 * How the selected widget is configured: shared form, fields or JSON.
		 *
		 * @return {string} The mode.
		 * @spec openspec/specs/portal-page-designer/spec.md#requirement-a-widget-with-a-shared-configuration-form-must-be-configured-through-it-req-pie-003
		 */
		mode() {
			if (!this.selected) {
				return 'fields'
			}
			return inspectorModeFor(this.selected.widgetKey, {
				registry: dashboardWidgetRegistry,
				isPublic: isPublicWidget,
				fields: this.fields,
			})
		},

		/**
		 * @return {object|null} The shared form component.
		 *
		 * @spec openspec/specs/portal-page-designer/spec.md#requirement-the-admin-designer-and-the-portal-edit-mode-must-share-one-editor-core-req-pie-002
		 */
		sharedForm() {
			return this.selected
				? sharedFormFor(this.selected.widgetKey, dashboardWidgetRegistry)
				: null
		},

		/**
		 * @return {object|null} The placement as the shared form reads it.
		 *
		 * @spec openspec/specs/portal-page-designer/spec.md#requirement-the-admin-designer-and-the-portal-edit-mode-must-share-one-editor-core-req-pie-002
		 */
		formWidget() {
			return this.selected ? formWidgetFor(this.selected) : null
		},

		/**
		 * @return {string} The selected widget's props as JSON.
		 *
		 * @spec openspec/specs/portal-page-designer/spec.md#requirement-the-admin-designer-and-the-portal-edit-mode-must-share-one-editor-core-req-pie-002
		 */
		propsJson() {
			return JSON.stringify(this.selected?.props || {}, null, 2)
		},
	},

	watch: {
		'state.selectedId': function () {
			this.jsonError = ''
			this.formFieldInto = ''
		},

		boundForm: {
			immediate: true,
			/**
			 * Read the row a newly selected form widget is bound to.
			 *
			 * @param {string} formId The bound row's id, or ''.
			 * @return {void}
			 *
			 * @spec openspec/changes/archive/2026-11-30-site-nlds-widget-palette/specs/portal-page-designer/spec.md#requirement-form-fields-must-be-added-inside-a-form-widget-req-snw-003
			 */
			handler(formId) {
				this.readFormRow(formId)
			},
		},
	},

	/**
	 * Listen for keys, and list the shared blocks an author can place.
	 *
	 * @spec openspec/changes/site-shared-page-blocks/tasks.md#t05
	 */
	async mounted() {
		window.addEventListener('keydown', this.onKeydown)
		if (this.loadBlocks) {
			try {
				this.blocks = await this.loadBlocks()
			} catch {
				this.blocks = []
			}
		}
		if (this.loadRecordLists) {
			try {
				this.recordLists = await this.loadRecordLists()
			} catch {
				this.recordLists = []
			}
		}
		if (this.loadReportCaseTypes) {
			try {
				this.reportCaseTypes = await this.loadReportCaseTypes()
			} catch {
				this.reportCaseTypes = []
			}
		}
		if (this.loadCatalogueKinds) {
			try {
				this.catalogueKinds = await this.loadCatalogueKinds()
			} catch {
				this.catalogueKinds = []
			}
		}
	},

	beforeUnmount() {
		window.removeEventListener('keydown', this.onKeydown)
	},

	methods: {
		/**
		 * Accept a palette drag over the canvas, and nothing else.
		 *
		 * The default has to be prevented for a drop to happen at all; it is
		 * prevented only for the palette's own media type, so dragging a file
		 * or a selection onto the canvas keeps the browser's behaviour.
		 *
		 * @param {DragEvent} event The drag.
		 * @return {void}
		 *
		 * @spec openspec/changes/archive/2026-11-30-site-nlds-widget-palette/specs/portal-page-designer/spec.md#requirement-an-editor-must-be-able-to-drag-a-widget-from-the-palette-onto-the-grid-req-snw-002
		 */
		onDragOver(event) {
			if (!event?.dataTransfer?.types?.includes(PALETTE_DRAG_TYPE)) {
				return
			}

			event.preventDefault()
			event.dataTransfer.dropEffect = 'copy'
			this.dropping = true
		},

		/**
		 * Stop saying the canvas is a drop target once the drag leaves it.
		 *
		 * `dragleave` fires for every child the pointer crosses, so a plain
		 * handler flickers the highlight off and on while the drag is still
		 * inside. It is only a leave when the drag went somewhere the canvas
		 * does not contain.
		 *
		 * @param {DragEvent} event The drag.
		 * @return {void}
		 *
		 * @spec openspec/changes/archive/2026-11-30-site-nlds-widget-palette/specs/portal-page-designer/spec.md#requirement-an-editor-must-be-able-to-drag-a-widget-from-the-palette-onto-the-grid-req-snw-002
		 */
		onDragLeave(event) {
			const canvas = event?.currentTarget
			const to = event?.relatedTarget
			if (to && canvas?.contains?.(to)) {
				return
			}
			this.dropping = false
		},

		/**
		 * Place the dragged widget where it was dropped.
		 *
		 * @param {DragEvent} event The drop.
		 * @return {void}
		 *
		 * @spec openspec/changes/archive/2026-11-30-site-nlds-widget-palette/specs/portal-page-designer/spec.md#requirement-an-editor-must-be-able-to-drag-a-widget-from-the-palette-onto-the-grid-req-snw-002
		 */
		onDrop(event) {
			this.dropping = false
			const key = event?.dataTransfer?.getData?.(PALETTE_DRAG_TYPE) || ''
			if (key === '') {
				return
			}

			event.preventDefault()
			const rect = event.currentTarget?.getBoundingClientRect?.() || {
				left: 0,
				top: 0,
				width: 0,
			}
			this.editor.addWidgetAt(
				key,
				cellFromDrop({
					x: event.clientX,
					y: event.clientY,
					left: rect.left,
					top: rect.top,
					width: rect.width,
				}),
			)
		},

		/**
		 * Translate. Imported rather than taken from the page's globals, so the
		 * editor works the same in the admin app and on the portal.
		 *
		 * @param {string} app The app id.
		 * @param {string} text The source text.
		 * @param {object} vars The placeholders.
		 * @return {string} The translation.
		 * @spec openspec/specs/portal-page-designer/spec.md#requirement-the-admin-designer-and-the-portal-edit-mode-must-share-one-editor-core-req-pie-002
		 */
		t(app, text, vars) {
			return translate(app, text, vars)
		},

		/**
		 * Ctrl+Z undoes, Ctrl+Shift+Z and Ctrl+Y redo, outside text fields.
		 *
		 * @param {KeyboardEvent} event The key event.
		 * @return {void}
		 * @spec openspec/specs/portal-page-designer/spec.md#requirement-editor-changes-must-be-undoable-and-redoable-req-pie-004
		 */
		onKeydown(event) {
			const intent = historyIntent(event)
			if (!intent || this.state.kind !== 'grid') {
				return
			}
			event.preventDefault()
			if (intent === 'undo') {
				this.editor.undo()
			} else {
				this.editor.redo()
			}
		},

		/**
		 * The name an author reads for a widget key ("Tekst",
		 * never "markdown").
		 *
		 * @param {string} key The widget key.
		 * @return {string} The name.
		 * @spec openspec/specs/portal-in-place-editing/spec.md#requirement-the-editor-names-a-block-by-its-widgets-name
		 */
		labelOf(key) {
			return widgetLabel(key, dashboardWidgetRegistry)
		},

		/**
		 * The width line under a block's name ("8 kolommen").
		 *
		 * @param {object} item The placement.
		 * @return {string} The line.
		 * @spec openspec/specs/portal-page-designer/spec.md#requirement-the-editor-toolbar-and-block-cards-read-as-the-board
		 */
		widthLineOf(item) {
			return widgetWidthLine(item?.gridWidth)
		},

		/**
		 * The grid item's accessible name.
		 *
		 * @param {object} item The placement.
		 * @return {string} The name.
		 * @spec openspec/specs/portal-page-designer/spec.md#requirement-the-admin-designer-and-the-portal-edit-mode-must-share-one-editor-core-req-pie-002
		 */
		itemLabel(item) {
			return this.t('portaliq', 'Widget {key}', {
				key: this.labelOf(item.widgetKey),
			})
		},

		/**
		 * Select a placement from a keyboard activation.
		 *
		 * @param {object} payload The grid's activate payload.
		 * @return {void}
		 * @spec openspec/specs/portal-page-designer/spec.md#requirement-the-admin-designer-and-the-portal-edit-mode-must-share-one-editor-core-req-pie-002
		 */
		onActivate(payload) {
			if (payload?.item?.id) {
				this.editor.select(payload.item.id)
			}
		},

		/**
		 * @param {string} key The widget key.
		 * @return {boolean} Whether the public site renders it.
		 * @spec openspec/specs/portal-page-designer/spec.md#requirement-the-admin-designer-and-the-portal-edit-mode-must-share-one-editor-core-req-pie-002
		 */
		isPublic(key) {
			return isPublicWidget(key)
		},

		/**
		 * @param {string} key The widget key.
		 * @return {object|null} The preview component.
		 * @spec openspec/specs/portal-page-designer/spec.md#requirement-the-admin-designer-and-the-portal-edit-mode-must-share-one-editor-core-req-pie-002
		 */
		previewFor(key) {
			return previewComponentFor(key)
		},

		/**
		 * The props a preview gets. `markdown` is remapped to `source`, as the
		 * site renderer does; data-backed props are left to the host.
		 *
		 * @param {object} widget The placement.
		 * @return {object} The props.
		 * @spec openspec/specs/portal-page-designer/spec.md#requirement-the-admin-designer-and-the-portal-edit-mode-must-share-one-editor-core-req-pie-002
		 */
		previewProps(widget) {
			const props = widget.props || {}
			if (widget.widgetKey === 'markdown') {
				return { source: props.markdown || '' }
			}
			return props
		},

		/**
		 * @param {object} field The field.
		 * @return {string} The value in the control.
		 * @spec openspec/specs/portal-page-designer/spec.md#requirement-the-admin-designer-and-the-portal-edit-mode-must-share-one-editor-core-req-pie-002
		 */
		fieldValue(field) {
			const value = this.selected?.props?.[field.name]
			if (field.kind === 'json') {
				return value === undefined ? '' : JSON.stringify(value, null, 2)
			}
			return value === undefined ? '' : String(value)
		},

		/**
		 * The chosen record list as `app/list`, '' when none is chosen.
		 *
		 * @return {string} The select's value.
		 * @spec openspec/changes/archive/2026-11-29-site-member-voting-record-and-confidential-papers/tasks.md#t3
		 */
		recordListValue() {
			const props = this.selected?.props || {}
			return props.app && props.list ? `${props.app}/${props.list}` : ''
		},

		/**
		 * Choose a record list: it sets both the app and the list, so the two
		 * can never point at different contributions.
		 *
		 * @param {string} value The option's `app/list`, or ''.
		 * @return {void}
		 * @spec openspec/changes/archive/2026-11-29-site-member-voting-record-and-confidential-papers/tasks.md#t3
		 */
		onRecordListInput(value) {
			const { app, list } = recordListChoice(this.recordLists, value)
			this.editor.setProp('app', app)
			this.editor.setProp('list', list)
		},

		/**
		 * Choose a report case type: it sets the case type with the register
		 * and schema it lives in, so the three never disagree.
		 *
		 * @param {string} value The option's case type id, or ''.
		 * @return {void}
		 * @spec openspec/specs/report-without-an-account/spec.md#requirement-a-report-block-offers-the-case-types-the-apps-declare-req-rwa-008
		 */
		onReportCaseTypeInput(value) {
			const { caseType, register, schema } = reportCaseTypeChoice(
				this.reportCaseTypes,
				value,
			)
			this.editor.setProp('caseType', caseType)
			this.editor.setProp('register', register)
			this.editor.setProp('schema', schema)
		},

		/**
		 * Take a typed value. A JSON field that does not parse is not written and
		 * says so: a broken string in `cards` renders as nothing on the page.
		 *
		 * @param {object} field The field.
		 * @param {string} raw The typed value.
		 * @return {void}
		 * @spec openspec/specs/portal-page-designer/spec.md#requirement-the-admin-designer-and-the-portal-edit-mode-must-share-one-editor-core-req-pie-002
		 */
		/**
		 * Whether this inspector field is a form's field list.
		 *
		 * @param {object} field The inspector field.
		 * @return {boolean} True for the `fields` of a `form` widget.
		 *
		 * @spec openspec/changes/archive/2026-11-30-site-nlds-widget-palette/specs/portal-page-designer/spec.md#requirement-form-fields-must-be-added-inside-a-form-widget-req-snw-003
		 */
		isFormFieldList(field) {
			return this.formSelected && field.name === 'fields'
		},

		/**
		 * Add a field of TYPE to the selected form, at the end of its list.
		 * Nothing happens without a selected form: a field never lands on the
		 * grid.
		 *
		 * @param {string} type The field type from the Formulieren group.
		 * @return {void}
		 *
		 * @spec openspec/changes/archive/2026-11-30-site-nlds-widget-palette/specs/portal-page-designer/spec.md#requirement-form-fields-must-be-added-inside-a-form-widget-req-snw-003
		 */
		addFormField(type) {
			if (!this.formSelected) {
				return
			}
			this.writeFormFields(
				addField(this.formFieldsShown, type, this.formFieldInto),
			)
		},

		/**
		 * Open the palette to add a field: to the group INTO, or to the form
		 * itself for ''. The palette's next field goes there.
		 *
		 * @param {string} into The group's name, or ''.
		 * @return {void}
		 *
		 * @spec openspec/changes/archive/2026-11-30-site-nlds-widget-palette/specs/portal-page-designer/spec.md#requirement-form-fields-must-be-added-inside-a-form-widget-req-snw-003
		 */
		openFieldPalette(into) {
			this.formFieldInto = typeof into === 'string' ? into : ''
			this.$emit('update:paletteOpen', true)
		},

		/**
		 * Read the bound form row, or forget it for an unbound selection. A
		 * read that comes back after the selection moved on is dropped.
		 *
		 * @param {string} formId The bound row's id, or ''.
		 * @return {Promise<void>} Resolves when read.
		 *
		 * @spec openspec/changes/archive/2026-11-30-site-nlds-widget-palette/specs/portal-page-designer/spec.md#requirement-form-fields-must-be-added-inside-a-form-widget-req-snw-003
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
		 * takes the list onto the widget only when OpenRegister stored it, so
		 * the page never shows a field the submit refuses. An unbound widget
		 * keeps the list on its own props.
		 *
		 * @param {Array<object>} list The new field list.
		 * @return {Promise<void>} Resolves when stored or refused.
		 *
		 * @spec openspec/changes/archive/2026-11-30-site-nlds-widget-palette/specs/portal-page-designer/spec.md#requirement-form-fields-must-be-added-inside-a-form-widget-req-snw-003
		 */
		async writeFormFields(list) {
			if (!this.formRow) {
				this.editor.setProp('fields', list)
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
				this.editor.setProp('fields', next.fields)
			}
		},

		onFieldInput(field, raw) {
			this.jsonError = ''
			if (field.kind === 'number') {
				this.editor.setProp(field.name, raw === '' ? undefined : Number(raw))
				return
			}
			if (field.kind !== 'json') {
				this.editor.setProp(field.name, raw)
				return
			}
			if (raw.trim() === '') {
				this.editor.setProp(field.name, undefined)
				return
			}
			try {
				this.editor.setProp(field.name, JSON.parse(raw))
			} catch {
				this.jsonError = this.t(
					'portaliq',
					'That value is not valid JSON, so it was not applied.',
				)
			}
		},

		/**
		 * Take the whole props object typed as JSON.
		 *
		 * @param {string} raw The typed JSON.
		 * @return {void}
		 * @spec openspec/specs/portal-page-designer/spec.md#requirement-the-admin-designer-and-the-portal-edit-mode-must-share-one-editor-core-req-pie-002
		 */
		onJsonInput(raw) {
			this.jsonError = ''
			try {
				const parsed = JSON.parse(raw || '{}')
				if (!parsed || typeof parsed !== 'object' || Array.isArray(parsed)) {
					throw new Error('not an object')
				}
				this.editor.replaceProps(parsed)
			} catch {
				this.jsonError = this.t(
					'portaliq',
					'That value is not valid JSON, so it was not applied.',
				)
			}
		},

		/**
		 * Take what a shared form emitted as the widget's props.
		 *
		 * @param {object} content The form content.
		 * @return {void}
		 * @spec openspec/specs/portal-page-designer/spec.md#requirement-a-widget-with-a-shared-configuration-form-must-be-configured-through-it-req-pie-003
		 */
		onFormContent(content) {
			this.editor.replaceProps(propsFromFormContent(content))
		},
	},
}
</script>

<style scoped>
.page-grid-editor__panes {
	display: flex;
	gap: 16px;
	align-items: flex-start;
}

/*
 * A HEIGHT AN EMPTY PAGE CAN BE DROPPED ON. Without a minimum the canvas of a
 * page with no widgets is one line of hint text tall, so there is barely
 * anything under the pointer to drop onto, and the drop lands on whatever sits
 * below the editor instead. The grid's own rows take over as soon as there is
 * one widget.
 */
/* The canvas is as tall as its grid plus two empty rows (GRID_ROW_HEIGHT),
   so a block can be dropped below the last one: without them the grid ends
   at the canvas edge and a drop under it lands outside the drop target. */
.page-grid-editor__canvas {
	flex: 1 1 auto;
	min-width: 0;
	min-height: 240px;
	padding-block-end: 112px;
	border-radius: var(--border-radius);
}

/* The drop target says it is one, for the length of the drag only. */
.page-grid-editor__canvas--dropping {
	outline: 2px dashed var(--color-primary-element);
	outline-offset: 4px;
}

.page-grid-editor__inspector {
	flex: 0 0 320px;
	max-width: 100%;
	border-inline-start: 1px solid var(--color-border);
	padding-inline-start: 16px;
}

.page-grid-editor__cell {
	height: 100%;
	display: flex;
	flex-direction: column;
	border: 1px solid var(--color-border);
	border-radius: var(--border-radius);
	background: var(--color-main-background);
	overflow: hidden;
}

.page-grid-editor__cell--selected {
	border-color: var(--color-primary-element);
	box-shadow: 0 0 0 2px var(--color-primary-element);
}

.page-grid-editor__cell--warned {
	border-style: dashed;
}

.page-grid-editor__cell-bar {
	display: flex;
	justify-content: space-between;
	align-items: center;
	gap: 8px;
	padding: 2px 4px 2px 8px;
	border-bottom: 1px solid var(--color-border);
	background: var(--color-background-hover);
}

/* A block card is named as the board names it: the block's name in the
   main ink, its width in a muted line under it (PtPage "Hero" over
   "12 kolommen"). */
.page-grid-editor__cell-name {
	display: flex;
	flex-direction: column;
	min-width: 0;
}

.page-grid-editor__cell-key {
	color: var(--color-main-text);
	font-size: 14px;
	font-weight: 600;
}

.page-grid-editor__cell-width {
	color: var(--color-text-maxcontrast);
	font-size: 12px;
}

.page-grid-editor__cell-body {
	flex: 1 1 auto;
	overflow: auto;
	padding: 8px;
}

.page-grid-editor__placeholder {
	color: var(--color-text-maxcontrast);
	font-style: italic;
	margin: 0;
}

.page-grid-editor__hint {
	color: var(--color-text-maxcontrast);
}

.page-grid-editor__error {
	color: var(--color-error-text, var(--color-error));
}

.page-grid-editor__field {
	display: flex;
	flex-direction: column;
	gap: 4px;
	margin-bottom: 12px;
}

.page-grid-editor__input {
	width: 100%;
}

.page-grid-editor__source {
	white-space: pre-wrap;
	padding: 12px;
	border: 1px solid var(--color-border);
	border-radius: var(--border-radius);
	background: var(--color-background-hover);
}

@media (max-width: 1024px) {
	.page-grid-editor__panes {
		flex-direction: column;
	}

	.page-grid-editor__inspector {
		border-inline-start: none;
		border-top: 1px solid var(--color-border);
		padding-inline-start: 0;
		padding-top: 16px;
		flex-basis: auto;
		width: 100%;
	}
}
</style>
