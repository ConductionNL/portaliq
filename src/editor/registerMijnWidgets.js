/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * Every block type a contribution page may hold, registered in the shared
 * widget registry as `mijn<Type>` (mijn-pages-on-grid REQ-MPG-001, design D2).
 *
 * Imported by the editor and admin bundles only (through PageGridEditor),
 * never by the visitor's entry. Each entry is `public: true` and
 * `noChrome: true`, offered on the `portal-mijn` surface only, so a public
 * page's picker shows it greyed ("Niet op een openbare pagina") and cannot
 * place it. The form is a FieldListForm bound to the type's presentation
 * fields; it starts from the placement's whole props, so `block` is kept and
 * never offered for editing.
 */

import { registerDashboardWidget } from '@conduction/nextcloud-vue'
import MijnBlockSample from './MijnBlockSample.vue'
import { mijnWidgetEntries, PORTAL_MIJN_SURFACE } from './mijnWidgetEntries.js'
import { fieldListFormFor } from './registerPortalWidgets.js'

let registered = null

/**
 * Register every block type once.
 *
 * @return {Array<string>} The keys registered.
 */
export function registerMijnWidgets() {
	if (registered) {
		return registered
	}

	const { entries } = mijnWidgetEntries()
	for (const entry of entries) {
		const { type, fields, blockType, ...gallery } = entry
		registerDashboardWidget(type, {
			...gallery,
			blockType,
			renderer: MijnBlockSample,
			form: fieldListFormFor(type, fields),
			defaultContent: {},
			public: true,
			noChrome: true,
			surfaces: [PORTAL_MIJN_SURFACE],
		})
	}

	registered = entries.map((entry) => entry.type)
	return registered
}

registerMijnWidgets()
