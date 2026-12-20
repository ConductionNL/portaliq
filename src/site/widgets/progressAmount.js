// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The amount the progress bar and the progress circle draw: a value and a
// maximum, both forgiving of what an editor typed, and the share as a
// rounded percentage. Imports nothing, so the node tests run it as is.

/**
 * @spec openspec/changes/archive/2026-11-30-site-nlds-widget-palette/specs/portaliq-cms/spec.md#requirement-every-nl-design-system-component-must-be-placeable-or-carry-a-reason-req-snw-010
 */
export const progressAmount = {
	props: {
		/** How far along, 0 up to the maximum. */
		value: { type: [Number, String], default: 0 },
		/** The maximum; 100 when not set. */
		max: { type: [Number, String], default: 100 },
	},

	computed: {
		/**
		 * @return {number} The maximum, at least 1.
		 *
		 * @spec openspec/changes/archive/2026-11-30-site-nlds-widget-palette/specs/portaliq-cms/spec.md#requirement-every-nl-design-system-component-must-be-placeable-or-carry-a-reason-req-snw-010
		 */
		safeMax() {
			return Math.max(Number(this.max) || 100, 1)
		},

		/**
		 * @return {number} The value, inside 0 and the maximum.
		 *
		 * @spec openspec/changes/archive/2026-11-30-site-nlds-widget-palette/specs/portaliq-cms/spec.md#requirement-every-nl-design-system-component-must-be-placeable-or-carry-a-reason-req-snw-010
		 */
		safeValue() {
			return Math.min(Math.max(Number(this.value) || 0, 0), this.safeMax)
		},

		/**
		 * @return {string} The share as a rounded percentage, "40%".
		 *
		 * @spec openspec/changes/archive/2026-11-30-site-nlds-widget-palette/specs/portaliq-cms/spec.md#requirement-every-nl-design-system-component-must-be-placeable-or-carry-a-reason-req-snw-010
		 */
		percentText() {
			return Math.round((this.safeValue / this.safeMax) * 100) + '%'
		},
	},
}
