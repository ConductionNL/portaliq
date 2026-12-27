<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<template>
	<component
		:is="component"
		v-if="component"
		v-bind="props"
		:data-testid="`contribution-page-widget-${widget.id}`"
		@navigate="$emit('navigate', $event)" />
</template>

<script>
import { publicWidgetFor, publicWidgetProps } from '../../components/WidgetGrid.vue'
import { SIGNED_IN_WIDGETS } from '../../widgets/loaders.js'

/**
 * A widget of a Mijn page's grid that names no block, such as a paragraph
 * beside the cases, mounted as the public renderer mounts it; a key the
 * public renderer does not know draws nothing.
 *
 * @spec openspec/specs/portal-mijn-page-grid/spec.md#requirement-an-unconverted-page-must-render-through-blocklayout-a-converted-one-through-its-grid-req-mpg-003
 */
export default {
	name: 'GridFreeWidget',

	props: {
		/** The placement: `{id, widgetKey, props}`. */
		widget: { type: Object, required: true },
		/** The serving portal's slug. */
		portal: { type: String, default: '' },
		/**
		 * The signed-in visitor's data (`{api, contributions, nav, t, locale}`),
		 * or null; a Mijn omgeving widget reads its own rows from it.
		 */
		mijn: { type: Object, default: null },
		/** The page language. */
		locale: { type: String, default: '' },
		/**
		 * The id of the record open on the page, '' when none: a Mijn omgeving
		 * widget that asks for it (`ofOpenRecord`) reads that row instead of the first
		 * (board conduction/PtContractSign "Wie tekent").
		 */
		record: { type: String, default: '' },
	},

	emits: ['navigate'],

	computed: {
		/** @return {object|null} The component, or null when the key is not public. */
		component() {
			return publicWidgetFor(this.widget.widgetKey)
		},

		/**
		 * @return {object} The props the public renderer hands it, with the signed-in data for a Mijn omgeving widget.
		 * @spec openspec/changes/aside-note-planned-maintenance/specs/portal-contribution-contract/spec.md#requirement-a-side-column-note-may-draw-several-live-widgets
		 */
		props() {
			const props = publicWidgetProps(this.widget, {
				portal: this.portal,
				signedIn: true,
			})
			// A Mijn omgeving widget, such as the maintenance line in a side
			// note, gets the shell's signed-in data as WidgetGrid hands it;
			// without it the widget shows a sign-in prompt to a signed-in visitor.
			const drawn = SIGNED_IN_WIDGETS.includes(this.widget.widgetKey)
				? { ...props, mijn: this.mijn, locale: this.locale || 'nl' }
				: props
			// A widget that asks for it reads the record open on the page.
			return this.record !== '' && props.ofOpenRecord === true
				? { ...drawn, routeParam: this.record }
				: drawn
		},
	},
}
</script>
