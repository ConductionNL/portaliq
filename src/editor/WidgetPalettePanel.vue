<!-- SPDX-License-Identifier: EUPL-1.2 -->
<!-- Copyright (C) 2026 Conduction B.V. -->

<!--
  WidgetPalettePanel — the page designer's widget palette, beside the canvas.

  🔴 IT WAS A MODAL DIALOG AND THAT MADE ITS OWN DROP TARGET UNREACHABLE. As an
  `aria-modal` NcDialog it painted a full-screen backdrop, so while it was open
  the canvas behind it took no pointer at ANY coordinate: a live run on 4 Oct
  2026 caught the dialog's own header intercepting the drop over
  `designer-canvas`, after 164 retries. The tiles already carried
  `draggable="true"` and the canvas already carried `@drop`; the gesture was
  wired and walled off. REQ-SNW-002 says "drag and key are the same act", and
  only the key half held.

  So this is a NON-MODAL PANEL: no backdrop, no focus trap, and the grid stays
  visible and reachable while it is open. It is a labelled region rather than a
  dialog, because `role="dialog"` without `aria-modal` buys an author nothing
  and invites the trap back. The button that opens it carries `aria-expanded`
  and `aria-controls`, which is the disclosure pattern a screen reader already
  knows.

  WHAT IT STILL OWES THE KEYBOARD, since a non-modal panel traps nothing:
  opening it moves focus to the search field, Escape closes it, and closing it
  returns focus to the control that opened it. Without that last step an author
  who presses Escape is left with focus nowhere.

  THE WHOLE CATALOGUE IS OFFERED, and the entries a published page will not
  mount are marked rather than removed. See src/lib/pageWidgetCatalogue.js for
  why marking beats hiding.

  SINCE hydra shared-page-editor-kit 4.1 THE PANEL IS THE KIT'S: the shared
  add-widget window (CnWidgetPickerModal) in its `panel` mode, which is this
  same non-modal region with no backdrop and no focus trap. This file only
  hands it portaliq's catalogue, groups and form fields, and keeps the focus
  and drag behaviour described above.

  @spec openspec/changes/archive/2026-11-30-site-nlds-widget-palette/specs/portal-page-designer/spec.md#requirement-an-editor-must-be-able-to-drag-a-widget-from-the-palette-onto-the-grid-req-snw-002
  @spec openspec/specs/portal-page-designer/spec.md#requirement-the-palette-must-mark-widgets-that-cannot-render-on-a-public-page
-->
<template>
	<!-- The kit's add-widget window as a region beside the canvas (`panel`):
	     a click places, a drag carries the key (REQ-SNW-002), Escape and Close
	     close it. The id and test id stay the palette's own. -->
	<CnWidgetPickerModal
		id="widget-palette"
		class="palette"
		data-testid="widget-palette"
		:open="open"
		panel
		placeOnClick
		draggable
		:includeRegistry="false"
		:title="t('portaliq', 'Add a widget')"
		:items="items"
		:kinds="kinds"
		@select="onSelect"
		@dragstart="onDragStart"
		@search="query = $event"
		@close="close">
		<template #before>
			<p class="palette__intro">
				{{
					t(
						'portaliq',
						'Pick a widget, or drag one onto the page. You can move and resize it afterwards.',
					)
				}}
			</p>
		</template>
	</CnWidgetPickerModal>
</template>

<script>
import { CnWidgetPickerModal } from '@conduction/nextcloud-vue'
import { translate } from '@nextcloud/l10n'
import { FORM_FIELD_TYPES } from '../lib/formFieldTypes.js'
import { widgetCatalogue } from '../lib/pageWidgetCatalogue.js'
import { paletteGroups } from '../lib/widgetPalette.js'
import { PALETTE_DRAG_TYPE } from './paletteDrag.js'

/** The kind that holds the form fields, apart from the widget groups. */
const FIELDS = 'form-fields'

export default {
	name: 'WidgetPalettePanel',

	components: {
		CnWidgetPickerModal,
	},

	props: {
		/** Whether the palette is open. */
		open: {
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
		 * Whether a `form` widget is selected on the grid: only then does the
		 * Formulieren group add a field (REQ-SNW-003).
		 */
		formSelected: {
			type: Boolean,
			default: false,
		},
	},

	emits: ['update:open', 'choose', 'chooseField', 'dragging'],

	data() {
		return {
			/** What the author typed in the kit's search field. */
			query: '',
			/**
			 * What had focus when the panel opened, to give it back on close.
			 *
			 * @type {HTMLElement|null}
			 */
			opener: null,
		}
	},

	computed: {
		/**
		 * The catalogue, the public entries only on the portal.
		 *
		 * @return {Array<object>} The entries.
		 * @spec openspec/specs/portal-page-designer/spec.md#requirement-the-palette-must-mark-widgets-that-cannot-render-on-a-public-page
		 */
		entries() {
			const entries = widgetCatalogue()
			return this.publicOnly
				? entries.filter((entry) => entry.publicSafe)
				: entries
		},

		/**
		 * The groups in palette order, the not-public group last.
		 *
		 * @return {Array<object>} The groups.
		 * @spec openspec/changes/archive/2026-11-30-site-nlds-widget-palette/specs/portal-page-designer/spec.md#requirement-the-palette-must-group-widgets-and-let-an-editor-search-them-req-snw-001
		 */
		groups() {
			return paletteGroups(this.entries, '')
		},

		/**
		 * The kit's kinds: each widget group, then the form fields. The fields
		 * are greyed with the reason while no form is selected (REQ-SNW-003).
		 *
		 * @return {Array<object>} The kinds.
		 * @spec openspec/changes/archive/2026-11-30-site-nlds-widget-palette/specs/portal-page-designer/spec.md#requirement-the-palette-must-group-widgets-and-let-an-editor-search-them-req-snw-001
		 */
		kinds() {
			return [
				...this.groups.map((group) => ({ id: group.group, label: group.label })),
				{
					id: FIELDS,
					label: this.t('portaliq', 'Form fields'),
					disabled: !this.formSelected,
					disabledReason: this.formSelected
						? ''
						: this.t('portaliq', 'Select a form on the page first. A field always goes in a form.'),
				},
			]
		},

		/**
		 * The kit's cards: every widget under its group, a widget a published
		 * page will not mount carrying its reason, then the form fields. The
		 * search matches the key, the NL Design System name and the synonyms.
		 *
		 * @return {Array<object>} The catalog items.
		 * @spec openspec/changes/archive/2026-11-30-site-nlds-widget-palette/specs/portal-page-designer/spec.md#requirement-the-palette-must-group-widgets-and-let-an-editor-search-them-req-snw-001
		 */
		items() {
			const widgets = this.groups.flatMap((group) => group.entries.map((entry) => ({
				type: entry.key,
				name: entry.label,
				description: entry.key,
				category: group.group,
				keywords: [entry.nlds || '', ...(Array.isArray(entry.synonyms) ? entry.synonyms : [])],
				badge: entry.publicSafe ? '' : (entry.reason || ''),
				testid: `widget-palette-tile-${entry.key}`,
				defaultSize: entry.defaultSize,
			})))
			const fields = FORM_FIELD_TYPES.map((field) => ({
				type: `field:${field.type}`,
				field: field.type,
				name: field.label,
				description: field.nlds || '',
				category: FIELDS,
				keywords: [field.type, ...(Array.isArray(field.synonyms) ? field.synonyms : [])],
				testid: `widget-palette-field-${field.type}`,
			}))
			return [...widgets, ...fields]
		},
	},

	watch: {
		open: {
			immediate: true,
			/**
			 * Move focus with the panel: into its search on open, back to the
			 * opener on close. `was` keeps the immediate first run on a closed
			 * panel from pulling focus away.
			 *
			 * @param {boolean} open Whether the panel is now open.
			 * @param {boolean} was Whether it was open before.
			 * @return {void}
			 * @spec openspec/changes/archive/2026-11-30-site-nlds-widget-palette/specs/portal-page-designer/spec.md#requirement-the-palette-must-not-cover-the-grid-it-drops-onto-req-snw-004
			 */
			handler(open, was) {
				if (open) {
					this.takeFocus()
					return
				}
				if (was) {
					this.giveFocusBack()
				}
			},
		},
	},

	methods: {
		/**
		 * Translate. Local rather than the admin app's global mixin, because
		 * the portal edit mode mounts this panel on the public site too.
		 *
		 * @param {string} app The app id.
		 * @param {string} text The source text.
		 * @param {object} vars The placeholders.
		 * @return {string} The translation.
		 * @spec openspec/specs/portal-in-place-editing/spec.md#requirement-an-editor-must-be-able-to-edit-a-page-in-place-on-the-portal-req-pie-006
		 */
		t(app, text, vars) {
			return translate(app, text, vars)
		},

		/**
		 * Remember the opener and put focus in the kit's search field.
		 *
		 * @return {void}
		 * @spec openspec/changes/archive/2026-11-30-site-nlds-widget-palette/specs/portal-page-designer/spec.md#requirement-the-palette-must-not-cover-the-grid-it-drops-onto-req-snw-004
		 */
		takeFocus() {
			const active = typeof document === 'undefined' ? null : document.activeElement
			this.opener = active && active !== document.body ? active : null
			this.$nextTick(() => {
				const root = this.$el && typeof this.$el.querySelector === 'function' ? this.$el : null
				root?.querySelector('[data-testid="cn-widget-picker-search"] input, input')?.focus?.()
			})
		},

		/**
		 * Give focus back to the control that opened the panel.
		 *
		 * @return {void}
		 * @spec openspec/changes/archive/2026-11-30-site-nlds-widget-palette/specs/portal-page-designer/spec.md#requirement-the-palette-must-not-cover-the-grid-it-drops-onto-req-snw-004
		 */
		giveFocusBack() {
			const opener = this.opener
			this.opener = null
			if (opener?.isConnected && typeof opener.focus === 'function') {
				opener.focus()
			}
		},

		/**
		 * Close the panel.
		 *
		 * @return {void}
		 * @spec openspec/changes/archive/2026-11-30-site-nlds-widget-palette/specs/portal-page-designer/spec.md#requirement-the-palette-must-not-cover-the-grid-it-drops-onto-req-snw-004
		 */
		close() {
			this.$emit('update:open', false)
		},

		/**
		 * A card was placed: a form field goes into the selected form, a widget
		 * onto the grid; the panel closes either way.
		 *
		 * @param {object} item The kit's catalog item.
		 * @return {void}
		 * @spec openspec/changes/archive/2026-11-30-site-nlds-widget-palette/specs/portal-page-designer/spec.md#requirement-an-editor-must-be-able-to-drag-a-widget-from-the-palette-onto-the-grid-req-snw-002
		 */
		onSelect(item) {
			if (!item) {
				return
			}
			if (item.category === FIELDS) {
				if (!this.formSelected) {
					return
				}
				this.$emit('chooseField', item.field)
			} else {
				this.$emit('choose', item.type)
			}
			this.close()
		},

		/**
		 * A widget card is dragged: it carries its key under the palette's own
		 * type. A form field has no cell to land on and is not dragged.
		 *
		 * @param {object} item The kit's catalog item.
		 * @param {DragEvent} event The drag start.
		 * @return {void}
		 * @spec openspec/changes/archive/2026-11-30-site-nlds-widget-palette/specs/portal-page-designer/spec.md#requirement-an-editor-must-be-able-to-drag-a-widget-from-the-palette-onto-the-grid-req-snw-002
		 */
		onDragStart(item, event) {
			if (!event?.dataTransfer || item.category === FIELDS) {
				event?.preventDefault?.()
				return
			}
			event.dataTransfer.setData(PALETTE_DRAG_TYPE, item.type)
			// `copy` rather than `move`: the palette keeps its entry.
			event.dataTransfer.effectAllowed = 'copy'
			this.$emit('dragging', item.type)
		},
	},
}
</script>

<style scoped>
/*
 * A COLUMN BESIDE THE CANVAS, not over it. It is a flex item of the editor's
 * pane row (PageGridEditor.vue), and it sticks so an author scrolling a long
 * page keeps the palette in view while the drop target scrolls past.
 */
.palette {
	flex: 0 0 320px;
	max-width: 100%;
	align-self: flex-start;
	position: sticky;
	top: 8px;
	max-height: calc(100vh - 120px);
	overflow-y: auto;
}

.palette__intro {
	margin: 0;
	color: var(--color-text-maxcontrast);
}
</style>
