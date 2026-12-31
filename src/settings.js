// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// Webpack entry-point for the Nextcloud admin app-settings panel
// (Admin > Administration settings > Portaliq). This is DISTINCT
// from the manifest's `type: "settings"` page, which lives inside
// the SPA at `/settings` and is rendered by CnSettingsPage.
//
// Nextcloud's admin app-settings is a tiny standalone Vue mount into
// `#portaliq-settings` (see `templates/settings/admin.php`). Most
// new apps drive the entire settings story from the manifest's
// CnSettingsPage with `version-info` / `register-mapping` widgets and
// can simplify or remove this entry-point. It stays in the template
// because the Nextcloud admin section is the canonical place for
// "before the app boots" config (e.g. an app's OR register binding).

import { registerTranslations } from '@conduction/nextcloud-vue'
import {
	loadTranslations,
	translatePlural as n,
	translate as t,
} from '@nextcloud/l10n'
import { createApp } from 'vue'
import AdminRoot from './views/AdminRoot.vue'
import pinia from './pinia.js'
import { whenLibraryTranslated } from './utils/whenLibraryTranslated.js'

// Library CSS, as in main.js: webpack tree-shakes the library's own style
// side effect from the aliased package, so without this import the admin
// page drew the board shell with none of its grid, cards or tokens.
// The library stylesheet is linked by templates/settings/admin.php
// (css/nextcloud-vue.css, copied by LibraryStylesheetCopy).

// The library's own catalogue (shell chrome). main.js registers it for the
// app pages; this entry is a separate bundle.
const libraryTranslationsReady = registerTranslations({ appId: 'portaliq' })

// @nextcloud/l10n 4 dropped the callback argument of loadTranslations: the
// page mounts once the returned promise settles. A failed load (a 404 for the
// catalogue) still mounts, and the strings fall back to their English source.
loadTranslations('portaliq')
	.catch(() => {})
	.then(() => {
		const app = createApp(AdminRoot)
		// Vue 3: global API is per-app. PiniaVuePlugin was the Vue-2-only shim;
		// in Vue 3 the pinia instance IS the plugin.
		app.mixin({ methods: { t, n } })
		app.use(pinia)
		whenLibraryTranslated(libraryTranslationsReady, () =>
			app.mount('#portaliq-settings'),
		)
	})
