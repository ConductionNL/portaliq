<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<template>
	<component
		:is="component"
		v-if="component"
		v-bind="props"
		:data-testid="`contribution-page-widget-${widget.id}`" />
</template>

<script>
import { publicWidgetFor, publicWidgetProps } from '../../components/WidgetGrid.vue'

/**
 * A widget of a Mijn page's grid that names no block, such as a paragraph
 * beside the cases, mounted as the public renderer mounts it; a key the
 * public renderer does not know draws nothing.
 *
 * @spec openspec/changes/mijn-pages-on-grid/specs/portal-mijn-page-grid/spec.md#requirement-an-unconverted-page-must-render-through-blocklayout-a-converted-one-through-its-grid-req-mpg-003
 */
export default {
	name: 'GridFreeWidget',

	props: {
		/** The placement: `{id, widgetKey, props}`. */
		widget: { type: Object, required: true },
		/** The serving portal's slug. */
		portal: { type: String, default: '' },
	},

	computed: {
		/** @return {object|null} The component, or null when the key is not public. */
		component() {
			return publicWidgetFor(this.widget.widgetKey)
		},

		/** @return {object} The props the public renderer hands it. */
		props() {
			return publicWidgetProps(this.widget, { portal: this.portal, signedIn: true })
		},
	},
}
</script>
