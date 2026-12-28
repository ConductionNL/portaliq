// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The Zuiddrecht example site's page "Hoe stemden de raadsleden" ships with
// its help text, and a page with that text draws it as the closed disclosure
// "Hulp bij deze pagina".
//
// @spec openspec/specs/site-public-records/spec.md#requirement-the-voting-record-page-carries-its-help
//
// Usage:
//   node --test tests/site-public-records-help.spec.mjs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { loadSfc, renderComponent } from './support/render-sfc.mjs'

const SITE = JSON.parse(
	readFileSync(new URL('../lib/Settings/sites/zuiddrecht.json', import.meta.url), 'utf8'),
)
const PAGE = SITE.pages.find((page) => page.title === 'Hoe stemden de raadsleden')

const PageHelp = await loadSfc('src/site/components/PageHelp.vue', {
	'@conduction/nextcloud-vue': 'export const cnRenderMarkdown = (source) => source\n',
	'@conduction/nextcloud-vue/dist/esm/composables/cnRenderMarkdown.js': 'export const cnRenderMarkdown = (source) => source\n',
})

globalThis.document = {
	createElement: () => ({ innerHTML: '', content: { querySelectorAll: () => [] } }),
}
globalThis.DOMParser = class {
	parseFromString(html) {
		return { body: { innerHTML: html, querySelectorAll: () => [] } }
	}
}

test('the seeded voting record page carries a help text that explains the record', () => {
	assert.ok(PAGE, 'the example site seeds the page')
	assert.equal(typeof PAGE.helpText, 'string')
	assert.match(PAGE.helpText, /hoe een raadslid stemde/)
	assert.match(PAGE.helpText, /Afwezig/)
})

test('the page shows that text under "Hulp bij deze pagina", closed until opened', async () => {
	const html = await renderComponent(PageHelp, { text: PAGE.helpText })
	assert.match(html, /<summary[^>]*>Hulp bij deze pagina<\/summary>/)
	assert.doesNotMatch(html, /<details[^>]*\sopen/)
	assert.match(html, /Kies een vergadering om alleen die stemmingen te zien/)
})
