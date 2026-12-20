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

		<div
			v-else
			class="page-grid-editor__panes"
			@keydown.capture="onCanvasKeydown">
			<!--
				THE CANVAS IS THE KIT'S PAGE EDITOR (page-grid-on-the-shared-page-
				editor REQ-PIE-013, hydra shared-page-editor-kit 4.3). `CnPageEditor`
				runs embedded over the controller's widgets: it owns the grid, the
				shared widget picker and its drop outline (REQ-SNW-001..004), the
				widget menu (Configure, Duplicate, Remove) and the remove dialog.
				It keeps nothing of its own: every edit comes back as one page,
				which `applyEditPage` turns into the controller's actions, so the
				draft, undo and redo (REQ-PIE-004) and the newer-save check
				(REQ-PIE-005) stay the controller's. A picked card is placed by
				the host (`hostAdds`), so a widget that needs settings first opens
				its dialog; Configure opens portaliq's dialog (`hostConfigures`).
				The host still owns whether the picker is open, through
				`v-model:paletteOpen`, because the host owns the button and says
				so with `aria-expanded`; there is no edit bar (the hosts draw theirs).
			-->
			<section class="page-grid-editor__canvas" data-testid="designer-canvas">
				<CnPageEditor
					:ref="bindPageEditor"
					:page="editPage"
					:editing="true"
					:embedded="true"
					:hostAdds="true"
					:hostConfigures="true"
					:bar="false"
					:includeRegistry="false"
					:catalogue="pickerCards"
					:kinds="pickerKinds"
					:sections="pickerSections"
					:pageName="pageTitle"
					:columnChoices="[]"
					:gridProps="gridProps"
					data-testid="designer-page-editor"
					@add="onPickerAdd"
					@configure="onKitConfigure"
					@change="onEditPageChange">
					<template #widget="{ item: cell }">
						<!--
							The editor hands its cnPage widget; the cell renders the
							controller's placement. A POINTER AFFORDANCE OVER AN
							ALREADY KEYBOARD-OPERABLE CONTROL: the grid item around
							this cell is the tab stop, so the cell is tabindex -1.
						-->
						<template v-for="item in placementsOf(cell)" :key="item.id">
							<div
								class="page-grid-editor__cell"
								:class="{
									'page-grid-editor__cell--selected':
										item.id === state.selectedId,
									'page-grid-editor__cell--warned':
										!isPublic(item.widgetKey)
										&& !isMijnBlock(item.widgetKey),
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
								<!-- The block's name, its width and (Mijn) its old place, as the board names a block card. -->
								<header class="page-grid-editor__cell-name">
									<span class="page-grid-editor__cell-key">{{
										labelOf(item.widgetKey)
									}}</span>
									<span
										v-if="widthLineOf(item)"
										class="page-grid-editor__cell-width"
										:data-testid="`designer-width-${item.id}`"
										>{{ widthLineOf(item) }}</span
									>
									<!-- A converted Mijn widget names its block and old place (REQ-MPG-005). -->
									<span
										v-if="originLineOf(item)"
										class="page-grid-editor__cell-width"
										:data-testid="`designer-origin-${item.id}`"
										>{{ originLineOf(item) }}</span
									>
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
					</template>
				</CnPageEditor>

				<p
					v-if="!state.widgets.length"
					class="page-grid-editor__hint"
					data-testid="designer-empty">
					{{
						t(
							'portaliq',
							'This page has no widgets yet. Add one to start.',
						)
					}}
				</p>
				<!-- Configure on a block without a form: said, not silently ignored. -->
				<NcNoteCard
					v-if="noSettingsFor"
					type="info"
					data-testid="designer-no-settings">
					{{ t('portaliq', 'This block has no settings') }}
				</NcNoteCard>
			</section>
		</div>

		<!--
			ONE CONFIGURATION DIALOG, the kit's settings window (REQ-PGW-002,
			hydra shared-page-editor-kit 4.2). It reads the placement's props as
			the form's content and stores the saved content as its props; the
			id, the slot and the geometry never pass through it. Without
			Appearance (portal widgets are noChrome), nothing for chrome is
			offered or stored.
		-->
		<CnWidgetSettingsModal
			v-if="configuring && configuringWidget"
			:open="true"
			:widget="configuringWidget"
			:title="configuringTitle"
			:pageName="pageTitle"
			:appearance="false"
			:deletable="false"
			data-testid="designer-configure-dialog"
			@save="onConfigureSubmit"
			@close="onConfigureClose" />
	</div>
</template>

<script>
import {
	CnPageEditor,
	CnWidgetSettingsModal,
	dashboardWidgetRegistry,
	pushedBy,
	shiftedDownBy,
	widgetCatalogue,
} from '@conduction/nextcloud-vue'
import { getLanguage, translate } from '@nextcloud/l10n'
import { NcNoteCard } from '@nextcloud/vue'
import { publicWidgetKeys } from '../site/components/WidgetGrid.vue'
import MijnBlockSample from './MijnBlockSample.vue'
import {
	fieldsFor,
	isPublicWidget,
	previewComponentFor,
} from '../lib/pageWidgetCatalogue.js'
import { widgetLabel, widgetWidthLine } from '../lib/widgetLabels.js'
import { applyEditPage, toEditPage } from './editCanvas.js'
import { historyIntent } from './editHistory.js'
import { formLacksDestination, missingRequired } from './fieldListForm.js'
import { originLine } from './mijnGrid.js'
import {
	BLOCKS_SECTION,
	HIDDEN_SECTION,
	mijnBlockCards,
	mijnCatalogue,
	originOf,
} from './mijnPicker.js'
import { previewRowsFor } from './mijnPreview.js'
import {
	MIJN_BLOCK_TYPES,
	mijnWidgetEntry,
	mijnWidgetType,
} from './mijnWidgetEntries.js'
import { portalCatalogue, portalKinds } from './portalCatalogue.js'
import { reportPageIsCounted } from './reportExclusion.js'
import { configuresOnAdd, WIDGET_FORM_CONTEXT } from './widgetFormContext.js'
import { formWidgetFor, propsFromFormContent, sharedFormFor } from './widgetForms.js'
import { widgetWords } from './widgetNames.js'

// Every public portal widget in the shared registry, with its form (REQ-PGW-001).
import './registerPortalWidgets.js'
// Every contribution block type as a `mijn<Type>` widget (mijn-pages-on-grid REQ-MPG-001).
import './mijnWidgetRegistration.js'

export default {
	name: 'PageGridEditor',

	components: {
		CnPageEditor,
		CnWidgetSettingsModal,
		NcNoteCard,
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
		 * The editor's language, which the picker's cards read in. The portal
		 * edit mode hands in the signed-in editor's; inside Nextcloud it is
		 * Nextcloud's own.
		 */
		language: {
			type: String,
			default: '',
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
		 * Set by the portal edit mode. Kept for its hosts: the shared picker
		 * greys every widget the public renderer does not mount, with "Niet op
		 * een openbare pagina", in both hosts alike (pages-on-shared-widget-
		 * gallery D4), so it no longer filters anything.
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

		/**
		 * A Mijn page being edited (mijn-pages-on-grid REQ-MPG-005, REQ-MPG-006):
		 * `{app, first, titleOf, published}`, where `first` is its first grid
		 * (`mijnGrid.js firstGrid`), `titleOf(block)` names a block, and
		 * `published` says whether the grid is already live. Null on a public page.
		 */
		mijnPage: {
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
			 * The placement Configure was chosen on while it has no form, so
			 * "This block has no settings" shows; '' when none.
			 *
			 * @type {string}
			 */
			noSettingsFor: '',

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
		 * The controller's widgets as the kit editor's `cnPage` v1 page
		 * (REQ-PIE-013): read only, nothing is stored in this shape.
		 *
		 * @return {{version: number, columns: number, widgets: Array<object>}} The page.
		 * @spec openspec/changes/page-grid-on-the-shared-page-editor/specs/portal-page-designer/spec.md#requirement-the-layout-canvas-must-be-the-shared-page-editor-req-pie-013
		 */
		editPage() {
			return toEditPage(this.state.widgets, 12, (key) => this.labelOf(key))
		},

		/**
		 * The grid's look, passed on to the kit's grid: twelve columns and the
		 * grid items named by their widget (board PtPage).
		 *
		 * @return {object} The grid props.
		 */
		gridProps() {
			return { itemLabel: this.itemLabel }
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
		 * @spec openspec/specs/portal-page-designer/spec.md#requirement-a-shared-configuration-must-map-onto-the-stored-placement-and-back-req-pgw-002
		 */
		configuringWidget() {
			const id = this.configuring?.id
			const placement = id ? this.state.widgets.find((w) => w.id === id) : null
			return placement ? formWidgetFor(placement) : null
		},

		/**
		 * The dialog's title, with the widget's name as the canvas names it
		 * ("Widgetinstellingen: Kop"); the kit's own falls back to the
		 * registry's English name ("Heading").
		 *
		 * @return {string} The title, or '' when the dialog is closed.
		 * @spec openspec/specs/portal-in-place-editing/spec.md#requirement-the-editor-names-a-block-by-its-widgets-name
		 */
		configuringTitle() {
			const widget = this.configuringWidget
			if (!widget) {
				return ''
			}
			return this.t('portaliq', 'Widget settings: {name}', {
				name: this.labelOf(widget.type),
			})
		},

		/**
		 * @return {string} The page's title, the dialog's kicker.
		 */
		pageTitle() {
			return this.state.page?.title || ''
		},

		/**
		 * The picker's cards: the public widgets placeable, the rest greyed
		 * with "Niet op een openbare pagina" after them (REQ-SNW-001).
		 *
		 * @return {Array<object>} The cards.
		 * @spec openspec/specs/portal-page-designer/spec.md#requirement-the-palette-must-mark-widgets-that-cannot-render-on-a-public-page
		 * @spec openspec/specs/portal-in-place-editing/spec.md#requirement-the-widget-pickers-cards-read-in-the-editors-language
		 */
		pickerCards() {
			const cards = portalCatalogue({
				catalogue: widgetCatalogue,
				registry: dashboardWidgetRegistry,
				publicKeys: publicWidgetKeys(),
				translate: widgetWords(this.language || getLanguage()),
			})
			if (!this.mijnPage) {
				return cards
			}
			const blocks = mijnBlockCards({
				first: this.mijnPage.first,
				placements: this.state.widgets,
				titleOf: this.mijnPage.titleOf,
				hiddenLine: this.t('portaliq', 'Hidden in the standard layout'),
			})
			return mijnCatalogue(blocks, cards)
		},

		/**
		 * The picker's sections on a Mijn page: its blocks, then its hidden
		 * blocks (REQ-MPG-005); none on a public page.
		 *
		 * @return {Array<{id: string, label: string}>|null} The sections.
		 * @spec openspec/specs/portal-mijn-page-grid/spec.md#requirement-an-editor-must-be-able-to-convert-a-mijn-page-by-editing-it-req-mpg-005
		 */
		pickerSections() {
			if (!this.mijnPage) {
				return null
			}
			return [
				{
					id: BLOCKS_SECTION,
					label: this.t('portaliq', 'Blocks of this page'),
				},
				{ id: HIDDEN_SECTION, label: this.t('portaliq', 'Hidden blocks') },
			]
		},

		/**
		 * @return {Array<{id: string, label: string}>} The picker's kinds, in the board's order.
		 */
		pickerKinds() {
			return portalKinds()
		},
	},

	watch: {
		/**
		 * The host's Add widget button opens and closes the kit's picker.
		 *
		 * @param {boolean} open Whether the host wants it open.
		 * @return {void}
		 */
		paletteOpen(open) {
			this.syncPicker(open)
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
		this.unwatchPicker?.()
		clearTimeout(this.noSettingsTimer)
	},

	methods: {
		/**
		 * "Widget toevoegen", a double click or an Add at… choice: place the
		 * card at the spot the picker chose (REQ-SNW-002).
		 *
		 * @param {{card: object, spot: object}} add The picker's `add`.
		 * @return {void}
		 * @spec openspec/specs/portal-page-designer/spec.md#requirement-an-editor-must-be-able-to-drag-a-widget-from-the-palette-onto-the-grid-req-snw-002
		 */
		onPickerAdd({ card, spot }) {
			this.place(card, spot)
		},

		/**
		 * Place a card's widget at a spot, making room when the spot asks for
		 * it (taken cells push the widgets below down; the top moves every
		 * widget down), select it, and open its dialog when its defaults
		 * leave a required field empty. A greyed card is never placed.
		 *
		 * @param {object} card The picker card.
		 * @param {{x: number, y: number, w: number, h: number, makeRoom: (boolean|string)}} spot Where it goes.
		 * @return {void}
		 * @spec openspec/specs/portal-page-designer/spec.md#requirement-an-editor-must-be-able-to-drag-a-widget-from-the-palette-onto-the-grid-req-snw-002
		 */
		place(card, spot) {
			if (!card || card.unavailable || !spot) {
				return
			}
			let moves = []
			if (spot.makeRoom === 'all') {
				moves = shiftedDownBy(spot, this.state.widgets)
			} else if (spot.makeRoom) {
				moves = pushedBy(spot, this.state.widgets)
			}
			// A Mijn block card places its block's widget with its reference.
			this.editor.addWidgetAt(
				card.widgetKey || card.type,
				{ gridX: spot.x, gridY: spot.y },
				moves,
				card.props || null,
			)
			this.configureNewWidget()
		},

		/**
		 * Keep a handle on the kit editor, and tell the host when the picker
		 * closes itself (its x, Escape, or a card placed), so the host's
		 * button reads closed again.
		 *
		 * @param {object|null} instance The `CnPageEditor` instance.
		 * @return {void}
		 */
		bindPageEditor(instance) {
			if (instance === this.pageEditor) {
				return
			}
			this.unwatchPicker?.()
			this.unwatchPicker = null
			this.pageEditor = instance || null
			if (!instance || typeof instance.$watch !== 'function') {
				return
			}
			this.unwatchPicker = instance.$watch('pickerOpen', (open) => {
				this.moveFocusWithPicker(open)
				if (open !== this.paletteOpen) {
					this.$emit('update:paletteOpen', open)
				}
			})
			this.syncPicker(this.paletteOpen)
		},

		/**
		 * Open or close the kit's picker.
		 *
		 * @param {boolean} open Whether it should be open.
		 * @return {void}
		 */
		/**
		 * The picker is a panel without a focus trap, so the focus moves by
		 * hand: to its search when it opens, back to the control that opened
		 * it when it closes (REQ-SNW-004: Escape gives the focus back).
		 *
		 * @param {boolean} open Whether the picker is open now.
		 * @return {void}
		 * @spec openspec/specs/portal-page-designer/spec.md#requirement-the-palette-must-not-cover-the-grid-it-drops-onto-req-snw-004
		 */
		moveFocusWithPicker(open) {
			if (open) {
				const active = document.activeElement
				this.pickerOpener =
					active && active !== document.body ? active : null
				this.$nextTick(() => {
					const search = document.querySelector(
						'[data-testid="cn-widget-picker-search"] input, input[data-testid="cn-widget-picker-search"]',
					)
					search?.focus()
				})
				return
			}
			const opener = this.pickerOpener
			this.pickerOpener = null
			const active = document.activeElement
			const lost =
				!active
				|| active === document.body
				|| !active.isConnected
				|| Boolean(active.closest?.('[data-testid="cn-widget-picker"]'))
			if (opener?.isConnected && lost) {
				this.$nextTick(() => opener.focus())
			}
		},

		syncPicker(open) {
			const kit = this.pageEditor
			if (!kit || Boolean(kit.pickerOpen) === Boolean(open)) {
				return
			}
			if (open) {
				kit.openPicker()
			} else {
				kit.closePicker()
			}
		},

		/**
		 * The controller's placement for the editor's cell, as a list of one
		 * (none while the controller no longer has it), for the cell's v-for.
		 *
		 * @param {object} cell The cnPage widget.
		 * @return {Array<object>} The placement.
		 */
		placementsOf(cell) {
			const placement = this.state.widgets.find(
				(w) => String(w.id) === String(cell?.id),
			)
			return placement ? [placement] : []
		},

		/**
		 * A page the kit editor emitted (a move, a resize, a remove or a
		 * duplicate): the controller's own actions (REQ-PIE-013, D1).
		 *
		 * @param {object} page The `cnPage` v1 page.
		 * @return {void}
		 * @spec openspec/changes/page-grid-on-the-shared-page-editor/specs/portal-page-designer/spec.md#requirement-the-layout-canvas-must-be-the-shared-page-editor-req-pie-013
		 */
		onEditPageChange(page) {
			applyEditPage(this.editor, page)
		},

		/**
		 * Configure from the kit's widget menu: portaliq's dialog, or the
		 * notice that the block has none.
		 *
		 * @param {object} cell The cnPage widget.
		 * @return {void}
		 */
		onKitConfigure(cell) {
			const placement = this.placementsOf(cell)[0]
			if (!placement) {
				return
			}
			if (!this.formOf(placement.widgetKey)) {
				this.editor.select(placement.id)
				this.noSettingsFor = placement.id
				clearTimeout(this.noSettingsTimer)
				this.noSettingsTimer = setTimeout(() => {
					this.noSettingsFor = ''
				}, 4000)
				return
			}
			this.configure(placement.id)
		},

		/**
		 * Open the dialog on the widget just placed when its defaults leave a
		 * required field empty; Cancel there removes it (REQ-PGW-002).
		 *
		 * @return {void}
		 * @spec openspec/specs/portal-page-designer/spec.md#requirement-a-shared-configuration-must-map-onto-the-stored-placement-and-back-req-pgw-002
		 */
		configureNewWidget() {
			const placement = this.selected
			if (
				configuresOnAdd(placement, {
					formFor: this.formOf,
					fieldsFor,
					missingRequired,
					lacksDestination: formLacksDestination,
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
		 * @spec openspec/specs/portal-page-designer/spec.md#requirement-a-shared-configuration-must-map-onto-the-stored-placement-and-back-req-pgw-002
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
		 * Store the saved content as the widget's props. Only `content` is
		 * read: no chrome is stored for a portal widget.
		 *
		 * @param {{content: object}} payload The widget the settings window saved.
		 * @return {void}
		 * @spec openspec/specs/portal-page-designer/spec.md#requirement-a-shared-configuration-must-map-onto-the-stored-placement-and-back-req-pgw-002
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
		 * @spec openspec/specs/portal-page-designer/spec.md#requirement-a-shared-configuration-must-map-onto-the-stored-placement-and-back-req-pgw-002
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
			if (event.defaultPrevented) {
				return
			}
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
		 * Ctrl+Z inside the canvas: the controller's undo, before the kit's
		 * grid sees the key, so one press is one undo (REQ-PIE-004).
		 *
		 * @param {KeyboardEvent} event The key event.
		 * @return {void}
		 * @spec openspec/specs/portal-page-designer/spec.md#requirement-editor-changes-must-be-undoable-and-redoable-req-pie-004
		 */
		onCanvasKeydown(event) {
			if (!historyIntent(event) || this.state.kind !== 'grid') {
				return
			}
			this.onKeydown(event)
			event.stopPropagation()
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
				key: this.labelOf(item.widgetKey || item.type),
			})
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
		 * Whether a widget is a Mijn block, drawn in sample content on a Mijn page.
		 *
		 * @param {string} key The widget key.
		 * @return {boolean} True on a Mijn page for a `mijn<Type>` key.
		 */
		isMijnBlock(key) {
			return (
				Boolean(this.mijnPage)
				&& MIJN_BLOCK_TYPES.some((type) => mijnWidgetType(type) === key)
			)
		},

		/**
		 * A converted widget's strip until the grid is published: its block,
		 * its app and its old place ("Mijn zaken (dossiq) · was: hoofd, 2").
		 *
		 * @param {object} item The placement.
		 * @return {string} The line, or '' when there is none.
		 * @spec openspec/specs/portal-mijn-page-grid/spec.md#requirement-an-editor-must-be-able-to-convert-a-mijn-page-by-editing-it-req-mpg-005
		 */
		originLineOf(item) {
			if (!this.mijnPage || this.mijnPage.published) {
				return ''
			}
			const origin = originOf(
				item,
				this.mijnPage.first,
				this.mijnPage.first?.origins,
			)
			if (!origin) {
				return ''
			}
			return originLine(
				origin,
				this.mijnPage.titleOf(item.props.block),
				this.mijnPage.app,
				(text, vars) => this.t('portaliq', text, vars),
			)
		},

		/**
		 * @param {string} key The widget key.
		 * @return {object|null} The preview component.
		 * @spec openspec/specs/portal-page-designer/spec.md#requirement-the-admin-designer-and-the-portal-edit-mode-must-share-one-editor-core-req-pie-002
		 */
		previewFor(key) {
			if (this.isMijnBlock(key)) {
				return MijnBlockSample
			}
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
			if (this.isMijnBlock(widget.widgetKey)) {
				// Sample content in the block's real shape; no data request (REQ-MPG-006).
				return {
					block: props.block || {},
					label:
						typeof props.label === 'string' && props.label !== ''
							? props.label
							: this.mijnPage.titleOf(props.block || {}),

					// Previewed as an account: that account's rows (REQ-MPG-009).
					sample:
						previewRowsFor(this.mijnPage.preview, props.block)
						?? (mijnWidgetEntry(props.block?.type)?.sampleContent?.sample
							|| []),
				}
			}
			return props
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

/* A block card is named as the board names it: the block's name in the
   main ink, its width in a muted line under it (PtPage "Hero" over
   "12 kolommen"). */
.page-grid-editor__cell-name {
	display: flex;
	flex-direction: column;
	min-width: 0;
	/* Room on the right for the kit's widget menu, which sits over the cell. */
	padding: 4px 44px 4px 8px;
	border-bottom: 1px solid var(--color-border);
	background: var(--color-background-hover);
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
