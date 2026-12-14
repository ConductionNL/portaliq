/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * Entry of the portal editor bundle (`js/portaliq-site-editor.js`).
 *
 * The site loads this file only when an editor chooses "Deze pagina
 * bewerken" (`src/site/lib/loadSiteEditor.js`). It is its own Vue app with its
 * own Vue, mounted where the page was, so nothing it uses is shared with, and
 * so nothing is added to, the bundle every visitor downloads (see the editor
 * config in webpack.site.js for the measurement).
 *
 * @spec openspec/specs/portal-in-place-editing/spec.md#requirement-the-portal-editor-must-not-weigh-on-a-visitors-first-load-req-pie-007
 */

import { setRequestToken } from '@nextcloud/auth'
import { createApp, h, shallowRef } from 'vue'
import SiteEditMode from './SiteEditMode.vue'
import { instanceUrl } from './instanceUrl.js'
import { primeRequestToken } from './requestToken.js'

/**
 * Mount the editor for one page.
 *
 * The returned unmount function also carries `command(key)`: the site's
 * buildiq square sends its edit-mode choices through it (save, add, pages,
 * menu, cancel; pages-on-shared-widget-gallery REQ-PGW-004).
 *
 * @param {HTMLElement} element Where the page was rendered.
 * @param {{pageId: string, portal: string, onLeave: () => void, onSaved: () => void, panel?: string, mijn?: object, blockLayout?: Array<object>}} options The page, its portal, what to do on leaving, what to do after a publish, a panel to open at once (`pages` or `menu`), and on a Mijn page the context's `mijn` and the portal's blockLayout.
 * @return {(() => void) & {command: (key: string) => void}} Unmounts the editor; `command` runs a square choice.
 */
function mount(
	element,
	{
		pageId = '',
		portal,
		onLeave,
		onSaved,
		panel = '',
		mijn = null,
		blockLayout = [],
	},
) {
	const mode = shallowRef(null)
	primeRequestToken({
		fetch: window.fetch.bind(window),
		url: instanceUrl('/csrftoken'),
		set: setRequestToken,
	})
	const app = createApp({
		render: () =>
			h(SiteEditMode, {
				ref: mode,
				pageId: pageId || '',
				portal,
				onLeave,
				onSaved,
				initialPanel: panel,
				mijn,
				blockLayout,
			}),
	})
	app.mount(element)
	const unmount = () => app.unmount()
	unmount.command = (key) => {
		if (mode.value) {
			mode.value.command(key)
		}
	}
	return unmount
}

window.PortaliqSiteEditor = { mount }
