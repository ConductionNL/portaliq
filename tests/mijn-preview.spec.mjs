import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
// SPDX-License-Identifier: EUPL-1.2
// The edit mode's preview of a Mijn page as an offered account
// (mijn-pages-on-grid REQ-MPG-006, REQ-MPG-009; board kvk/PtHomeEdit).
import { test } from 'node:test'
import {
	createPreviewReader,
	previewLine,
	previewRowsFor,
} from '../src/editor/mijnPreview.js'

const nl = JSON.parse(
	readFileSync(new URL('../l10n/source/nl.json', import.meta.url), 'utf8'),
).translations
function t(app, text, vars = {}) {
	return (nl[text] || text).replace(/\{(\w+)\}/g, (_, key) => vars[key] ?? '')
}

test('the line reads "Bekeken als {name}, {role}" as on the board', () => {
	assert.equal(
		previewLine({ name: 'Fenna Roelofs', role: 'eigenaar' }, t),
		'Bekeken als Fenna Roelofs, eigenaar',
	)
})

test('an account without a role is named alone, no account is no line', () => {
	assert.equal(
		previewLine({ name: 'Sanne de Vries', role: '' }, t),
		'Bekeken als Sanne de Vries',
	)
	assert.equal(previewLine(null, t), '')
	assert.equal(previewLine({ name: ' ' }, t), '')
})

test("a block draws the previewed account's rows of its collection", () => {
	const preview = {
		collections: { myCases: { id: 'myCases', titleField: 'zaaktype' } },
		rows: {
			myCases: [
				{ zaaktype: 'Omgevingsvergunning', title: 'x' },
				{ title: 'Parkeervergunning' },
				{ other: 1 },
			],
		},
	}
	assert.deepEqual(previewRowsFor(preview, { collection: 'myCases' }), [
		'Omgevingsvergunning',
		'Parkeervergunning',
	])
})

test('a case is named by its reference, as the case cards name it, before its id', () => {
	const preview = {
		collections: { zaken: {} },
		rows: { zaken: [{ id: 'b4d807a9', reference: 'MPE-1', omschrijving: 'Kapvergunning' }, { id: 'c5e9' }] },
	}
	assert.deepEqual(previewRowsFor(preview, { collection: 'zaken' }), ['MPE-1', 'c5e9'])
})

test('an empty collection draws no rows, a block the preview does not read keeps its sample', () => {
	const preview = { collections: { myCases: {} }, rows: { myCases: [] } }
	assert.deepEqual(previewRowsFor(preview, { collection: 'myCases' }), [])
	assert.equal(previewRowsFor(preview, { collection: 'inbox' }), null)
	assert.equal(previewRowsFor(preview, { type: 'richText' }), null)
	assert.equal(previewRowsFor(null, { collection: 'myCases' }), null)
})

test('the reader asks the preview endpoints with the portal, and a refused read is null', async () => {
	const asked = []
	const reader = createPreviewReader(
		async (url) => {
			asked.push(url)
			if (url.includes('preview-accounts')) {
				return {
					accounts: [
						{
							id: 'account:acc-fenna',
							name: 'Fenna Roelofs',
							role: 'eigenaar',
						},
					],
				}
			}
			throw Object.assign(new Error('404'), { response: { status: 404 } })
		},
		(path) => 'https://nc.test/apps/portaliq' + path,
		'kvk',
	)

	assert.equal((await reader.accounts()).length, 1)
	assert.equal(await reader.read('account:acc-fenna', 'dossiq', 'cases'), null)
	assert.deepEqual(asked, [
		'https://nc.test/apps/portaliq/api/cms/preview-accounts?portal=kvk',
		'https://nc.test/apps/portaliq/api/cms/preview?account=account%3Aacc-fenna&app=dossiq&page=cases&portal=kvk',
	])
})

test('the edit mode shows the choice and the line on a Mijn page only, and the grid editor draws the preview rows', () => {
	const mode = readFileSync(
		new URL('../src/editor/SiteEditMode.vue', import.meta.url),
		'utf8',
	)
	assert.match(mode, /v-if="mijn && previewAccounts.length > 0"/)
	assert.match(mode, /data-testid="site-edit-viewed-as"/)
	assert.match(mode, /preview: this.previewRead/)
	const grid = readFileSync(
		new URL('../src/editor/PageGridEditor.vue', import.meta.url),
		'utf8',
	)
	assert.match(grid, /previewRowsFor\(this\.mijnPage\.preview, props\.block\)/)
})
