// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// What the dialog and the drawer widget share: a button that opens a native
// `<dialog>` (ref `dialog`) with a heading, a text and a close button (ref
// `closeButton`), focus on the way out once it is open, and focus back on the
// opening button (ref `openButton`) however it was dismissed. Each widget
// keeps its own `show()`: the dialog opens non-modally for its plain variant.
// Plain JavaScript, so the node tests run it as it is.

/**
 * @spec openspec/changes/archive/2026-11-30-site-nlds-widget-palette/specs/portaliq-cms/spec.md#requirement-every-nl-design-system-component-must-be-placeable-or-carry-a-reason-req-snw-010
 */
export const nativeDialog = {
	props: {
		/** The text on the button that opens it. */
		buttonLabel: { type: String, default: '' },
		/** The heading inside. */
		heading: { type: String, default: '' },
		/** The text inside. */
		text: { type: String, default: '' },
		/** The text on the close button. */
		closeLabel: { type: String, default: 'Sluiten' },
	},

	methods: {
		/**
		 * Once it is open, put focus on the close button, so the first thing
		 * a keyboard user meets inside is the way out.
		 *
		 * @return {void}
		 * @spec openspec/changes/archive/2026-11-30-site-nlds-widget-palette/specs/portaliq-cms/spec.md#requirement-every-nl-design-system-component-must-be-placeable-or-carry-a-reason-req-snw-010
		 */
		focusWayOut() {
			this.$nextTick(() => {
				this.$refs.closeButton?.focus?.()
			})
		},

		/**
		 * Close it from the button.
		 *
		 * @return {void}
		 * @spec openspec/changes/archive/2026-11-30-site-nlds-widget-palette/specs/portaliq-cms/spec.md#requirement-every-nl-design-system-component-must-be-placeable-or-carry-a-reason-req-snw-010
		 */
		hide() {
			this.$refs.dialog?.close?.()
		},

		/**
		 * Whichever way it was dismissed, including the Escape the browser
		 * handles itself, focus returns to the button that opened it: a
		 * keyboard user ends up where they were rather than at the top of the
		 * page.
		 *
		 * @return {void}
		 * @spec openspec/changes/archive/2026-11-30-site-nlds-widget-palette/specs/portaliq-cms/spec.md#requirement-every-nl-design-system-component-must-be-placeable-or-carry-a-reason-req-snw-010
		 */
		onClose() {
			this.$refs.openButton?.focus?.()
		},
	},
}
