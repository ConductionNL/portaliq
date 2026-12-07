<!-- SPDX-License-Identifier: EUPL-1.2 -->
<!-- Copyright (C) 2026 Conduction B.V. -->

<!--
  PageGridEditor: the canvas of the page editor, and its configuration dialog.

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
				@choose="addWidget"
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
									:disabled="!formOf(item.widgetKey)"
									:aria-label="
										formOf(item.widgetKey)
											? t('portaliq', 'Configure the {key} widget', {
												key: labelOf(item.widgetKey),
											})
											: t('portaliq', 'This block has no settings')
									"
									:title="
										formOf(item.widgetKey)
											? t('portaliq', 'Configure')
											: t('portaliq', 'This block has no settings')
									"
									:data-testid="`designer-configure-${item.id}`"
									@click.stop="configure(item.id)">
									{{ t('portaliq', 'Configure') }}
								</NcButton>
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

		</div>

		<!--
			ONE CONFIGURATION DIALOG, the fleet's (REQ-PGW-002). It reads the
			placement's props as the form's content and stores the submitted
			content as its props; the id, the slot and the geometry never pass
			through it, and nothing it adds for chrome is stored.
		-->
		<CnAddWidgetModal
			v-if="configuring && configuringWidget"
			:show="true"
			:editingWidget="configuringWidget"
			:kicker="pageTitle"
			data-testid="designer-configure-dialog"
			@submit="onConfigureSubmit"
			@close="onConfigureClose" />
	</div>
</template>

<script>
import {
	CnAddWidgetModal,
	CnDashboardGrid,
	dashboardWidgetRegistry,
} from '@conduction/nextcloud-vue'
import { translate } from '@nextcloud/l10n'
import { NcButton, NcNoteCard } from '@nextcloud/vue'
import WidgetPalettePanel from './WidgetPalettePanel.vue'
import {
	fieldsFor,
	isPublicWidget,
	previewComponentFor,
} from '../lib/pageWidgetCatalogue.js'
import { widgetLabel, widgetWidthLine } from '../lib/widgetLabels.js'
import { historyIntent } from './editHistory.js'
import { missingRequired } from './fieldListForm.js'
import { cellFromDrop } from './geometry.js'
import { PALETTE_DRAG_TYPE } from './paletteDrag.js'
import { reportPageIsCounted } from './reportExclusion.js'
import { configuresOnAdd, WIDGET_FORM_CONTEXT } from './widgetFormContext.js'
import {
	formWidgetFor,
	propsFromFormContent,
	sharedFormFor,
} from './widgetForms.js'

// Every public portal widget in the shared registry, with its form (REQ-PGW-001).
import './registerPortalWidgets.js'

export default {
	name: 'PageGridEditor',

	components: {
		CnAddWidgetModal,
		CnDashboardGrid,
		NcButton,
		NcNoteCard,
		WidgetPalettePanel,
	},

	/**
	 * Hand the registry forms in the dialog what the editor loaded: getters,
	 * so a form reads choices that arrive after it mounted.
	 *
	 * @return {object} The provided context.
	 */
	provide() {
		const context = {
			takePendingField: () => {
				this.pendingFieldType = ''
			},
		}
		Object.defineProperties(context, {
			choices: {
				get: () => ({
					blocks: this.blocks,
					recordLists: this.recordLists,
					reportCaseTypes: this.reportCaseTypes,
				}),
			},

			kinds: { get: () => this.catalogueKinds },
			formRows: { get: () => this.formRows },
			pendingFieldType: { get: () => this.pendingFieldType },
		})
		return { [WIDGET_FORM_CONTEXT]: context }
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
			/**
			 * The placement the configuration dialog is open on, as
			 * `{id, isNew}`, or null while it is closed. `isNew` is set when the
			 * dialog opened on placing it: Cancel then removes it again.
			 *
			 * @type {{id: string, isNew: boolean}|null}
			 */
			configuring: null,
			// A field type the palette asked to add to the form being configured.
			pendingFieldType: '',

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
		 * The placement the dialog is open on, as the dialog reads it; null
		 * when closed or when the placement is gone (an undo removed it).
		 *
		 * @return {{type: string, content: object}|null} The editing widget.
		 * @spec openspec/changes/pages-on-shared-widget-gallery/specs/portal-page-designer/spec.md#requirement-a-shared-configuration-must-map-onto-the-stored-placement-and-back-req-pgw-002
		 */
		configuringWidget() {
			const id = this.configuring?.id
			const placement = id
				? this.state.widgets.find((w) => w.id === id)
				: null
			return placement ? formWidgetFor(placement) : null
		},

		/**
		 * @return {string} The page's title, the dialog's kicker.
		 */
		pageTitle() {
			return this.state.page?.title || ''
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
			this.configureNewWidget()
		},

		/**
		 * Place a widget from the palette below everything.
		 *
		 * @param {string} key The widget key.
		 * @return {void}
		 */
		addWidget(key) {
			this.editor.addWidget(key)
			this.configureNewWidget()
		},

		/**
		 * Open the dialog on the widget just placed when its defaults leave a
		 * required field empty; Cancel there removes it (REQ-PGW-002).
		 *
		 * @return {void}
		 * @spec openspec/changes/pages-on-shared-widget-gallery/specs/portal-page-designer/spec.md#requirement-a-shared-configuration-must-map-onto-the-stored-placement-and-back-req-pgw-002
		 */
		configureNewWidget() {
			const placement = this.selected
			if (
				configuresOnAdd(placement, {
					formFor: this.formOf,
					fieldsFor,
					missingRequired,
				})
			) {
				this.configuring = { id: placement.id, isNew: true }
			}
		},

		/**
		 * The registry form a key is configured with, or null.
		 *
		 * @param {string} key The widget key.
		 * @return {object|null} The form component.
		 */
		formOf(key) {
			return sharedFormFor(key, dashboardWidgetRegistry)
		},

		/**
		 * Open the dialog on a placed widget.
		 *
		 * @param {string} id The placement id.
		 * @return {void}
		 * @spec openspec/changes/pages-on-shared-widget-gallery/specs/portal-page-designer/spec.md#requirement-a-shared-configuration-must-map-onto-the-stored-placement-and-back-req-pgw-002
		 */
		configure(id) {
			const placement = this.state.widgets.find((w) => w.id === id)
			if (!placement || !this.formOf(placement.widgetKey)) {
				return
			}
			this.editor.select(id)
			this.configuring = { id, isNew: false }
		},

		/**
		 * Store the dialog's content as the widget's props. Only `content` is
		 * read: the chrome the dialog carries is not stored for a portal widget.
		 *
		 * @param {{content: object}} payload The dialog's submit payload.
		 * @return {void}
		 * @spec openspec/changes/pages-on-shared-widget-gallery/specs/portal-page-designer/spec.md#requirement-a-shared-configuration-must-map-onto-the-stored-placement-and-back-req-pgw-002
		 */
		onConfigureSubmit(payload) {
			const id = this.configuring?.id
			if (id) {
				this.editor.select(id)
				this.editor.replaceProps(propsFromFormContent(payload?.content))
			}
			this.configuring = null
			this.pendingFieldType = ''
		},

		/**
		 * Close the dialog; a widget it opened on when placed is removed.
		 *
		 * @return {void}
		 * @spec openspec/changes/pages-on-shared-widget-gallery/specs/portal-page-designer/spec.md#requirement-a-shared-configuration-must-map-onto-the-stored-placement-and-back-req-pgw-002
		 */
		onConfigureClose() {
			const configuring = this.configuring
			this.configuring = null
			this.pendingFieldType = ''
			if (configuring?.isNew) {
				this.editor.removeWidget(configuring.id)
			}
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
		 * Add a field of TYPE from the palette's Formulieren group to the
		 * selected form: its dialog opens and adds the field there, where the
		 * field list lives now. Nothing happens without a selected form: a
		 * field never lands on the grid.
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
			this.pendingFieldType = type
			this.configure(this.selected.id)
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
}
</style>
