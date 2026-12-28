/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * Every widget portaliq's public renderer mounts, registered in the shared
 * widget registry with a real form (pages-on-shared-widget-gallery
 * REQ-PGW-001, design D1).
 *
 * Imported by the editor bundle and the admin bundle only. The visitor bundle
 * keeps rendering through `PUBLIC_WIDGETS` and the loaders, so its size and
 * its output stay as they are (REQ-PGW-003).
 *
 * Each entry carries the renderer the visitor mounts, so the editor shows what
 * the visitor sees, wrapped so the registry's `content` (a placement's
 * settings or a card's sample) reaches it as its props; `public: true` and `noChrome: true`, so nothing in the
 * shared dialog adds a style the visitor would not draw; the `portal-page`
 * surface; and the gallery fields from portalWidgetEntries.js. The form is a
 * FieldListForm bound to the key's fields.
 *
 * `markdown` is the one key the library registers too. Last registration
 * wins, and the override is deliberate: portaliq's markdown form carries the
 * text toolbar (design D5). It keeps the library's renderer and surfaces, so a
 * dashboard in the admin app draws and offers it as before; only the form and
 * the gallery fields change. The registry's development warning names it.
 */

import {
	getWidgetTypeEntry,
	registerDashboardWidget,
} from '@conduction/nextcloud-vue'
import { defineComponent, h } from 'vue'
import { publicWidgetFor, publicWidgetKeys } from '../site/components/WidgetGrid.vue'
import FieldListForm from './FieldListForm.vue'
import { defaultSizeFor, fieldsFor } from '../lib/pageWidgetCatalogue.js'
import { metas } from '../site/widgets/index.js'
import { PORTAL_PAGE_SURFACE, portalWidgetEntries } from './portalWidgetEntries.js'
import { portalWidgetRenderer } from './portalWidgetRenderer.js'

/**
 * A registry form for one key: FieldListForm bound to its fields.
 *
 * @param {string} key The widget key.
 * @param {Array<object>} fields The key's fields.
 * @return {object} The form component.
 */
export function fieldListFormFor(key, fields) {
	return defineComponent({
		name: `PortalWidgetForm-${key}`,
		props: {
			/** The placement being edited, `{type, content}`, or `null` when adding. */
			editingWidget: { type: Object, default: null },
			/** What the host loaded for select fields. */
			choices: { type: Object, default: () => ({}) },
			/** The public kinds the apps declare, for fields with a picker. */
			kinds: { type: Array, default: () => [] },
		},
		emits: ['update:content'],
		methods: {
			/**
			 * @return {Array<string>} The problems that keep the dialog from saving.
			 */
			validate() {
				return this.$refs.form ? this.$refs.form.validate() : []
			},
		},
		render() {
			return h(FieldListForm, {
				ref: 'form',
				fields,
				widgetKey: key,
				editingWidget: this.editingWidget,
				choices: this.choices,
				kinds: this.kinds,
				'onUpdate:content': (content) =>
					this.$emit('update:content', content),
			})
		},
	})
}

const registered = new Set()

/**
 * Register one portal widget with the dashboard, over its library entry.
 *
 * @param {object} entry The gallery entry.
 */
function registerEntry(entry) {
	const { type, fields, ...gallery } = entry
	const library = getWidgetTypeEntry(type)
	registerDashboardWidget(type, {
		...(library || {}),
		...gallery,
		renderer:
			library?.renderer || portalWidgetRenderer(type, publicWidgetFor(type)),
		form: fieldListFormFor(type, fields),
		defaultContent: library?.defaultContent || {},
		public: true,
		noChrome: library ? Boolean(library.noChrome) : true,
		surfaces: library ? library.surfaces : [PORTAL_PAGE_SURFACE],
	})
}

/**
 * Register every public portal widget, each once. Called again once a key
 * becomes public later (the assistant, when the designer has read that the
 * portal offers it), it registers only the keys not registered yet.
 *
 * @return {Array<string>} The keys registered.
 */
export function registerPortalWidgets() {
	const keys = publicWidgetKeys().filter((key) => !registered.has(key))
	if (keys.length === 0) {
		return [...registered]
	}

	const { entries } = portalWidgetEntries(keys, {
		metas,
		fieldsFor,
		defaultSizeFor,
	})

	entries.forEach(registerEntry)

	keys.forEach((key) => registered.add(key))
	return [...registered]
}

registerPortalWidgets()
