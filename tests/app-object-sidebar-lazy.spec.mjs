// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// The object sidebar is loaded the first time a detail page opens it, not
// with the app's first bundle: App.vue registers it as an async component
// over the library's own sidebar module (the one CnAppRoot also loads on
// demand), and does not import it from the library index.
import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'

const app = readFileSync(new URL('../src/App.vue', import.meta.url), 'utf8')
const script = app.slice(app.indexOf('<script>'))

test('App.vue does not import CnObjectSidebar from the library index', () => {
	const indexImports = [...script.matchAll(/import\s*\{([^}]*)\}\s*from '@conduction\/nextcloud-vue'/g)]
	assert.ok(indexImports.length > 0)
	for (const [, names] of indexImports) {
		assert.doesNotMatch(names, /\bCnObjectSidebar\b/)
	}
})

test('App.vue loads the library sidebar module on demand', () => {
	assert.match(script, /const CnObjectSidebar = defineAsyncComponent\(/)
	assert.match(script, /import\('@conduction\/nextcloud-vue\/dist\/esm\/components\/CnObjectSidebar\/CnObjectSidebar\.vue\.js'\)/)
	assert.match(script, /components: \{[^}]*\bCnObjectSidebar\b/)
})
